#!/usr/bin/env php
<?php

/**
 * Audits representative pages from a freshly installed release package.
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

const MAX_ROUND_TRIP_SECONDS = 4.0;
const MEMBER_EMAIL = 'release-member@ph7builder.test';
const COMPOSE_FORM = '//form[@id="form_compose_mail"]';
const TEST_SUBJECT = 'saturday walking group at noon';
const TEST_MESSAGE = 'A private test message.';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$sBaseUrl = rtrim(requiredEnvironment('PH7_PERFORMANCE_BASE_URL'), '/');
$sPackageRoot = rtrim(requiredEnvironment('PH7_PERFORMANCE_PACKAGE_ROOT'), '/');
$sMemberPassword = requiredEnvironment('PH7_RELEASE_MEMBER_PASSWORD');
$sConfigPath = $sPackageRoot . '/_protected/app/configs/config.ini';
$sOriginalConfig = file_get_contents($sConfigPath);
$sCookiePath = tempnam(sys_get_temp_dir(), 'ph7-performance-cookie-');

if (!is_string($sOriginalConfig) || !is_string($sCookiePath)) {
    fwrite(STDERR, "The installed application audit could not initialise its configuration or cookie jar.\n");
    exit(1);
}

$aJourneys = [
    'homepage' => ['path' => '/', 'max_queries' => null, 'marker' => null],
    'member login' => ['path' => '/login', 'max_queries' => null, 'marker' => null],
    'affiliate login' => ['path' => '/affiliate/home/login', 'max_queries' => null, 'marker' => null],
    'public signup' => ['path' => '/signup', 'max_queries' => null, 'marker' => 'form_join_user']
];
$aAuthenticatedJourneys = [
    'member discovery' => ['path' => '/meet-people', 'max_queries' => 100, 'marker' => null],
    'member rating' => ['path' => '/hot-or-not', 'max_queries' => 100, 'marker' => 'HotOrNot Party'],
    'member profile' => ['path' => '/@release-profile', 'max_queries' => 120, 'marker' => 'release-profile'],
    'member dashboard' => ['path' => '/user/account/index', 'max_queries' => 120, 'marker' => 'release-member'],
    'member inbox' => ['path' => '/mail', 'max_queries' => 100, 'marker' => TEST_MESSAGE]
];

$iExitCode = 0;
$sSenderCookie = null;
try {
    enableDevelopmentMode($sConfigPath, $sOriginalConfig);

    foreach ($aJourneys as $sName => $aJourney) {
        auditPage($sName, $sBaseUrl, $sCookiePath, $aJourney);
    }

    assertCheckoutReportHidden($sBaseUrl, $sCookiePath);
    auditEmptyMemberSearch($sBaseUrl, $sCookiePath);
    signIn($sBaseUrl, $sCookiePath, $sMemberPassword);

    $sSenderCookie = tempnam(sys_get_temp_dir(), 'ph7-report-sender-');
    if (!is_string($sSenderCookie)) {
        fail('Could not initialise the test sender session.');
    }
    sendFirstMessage($sBaseUrl, $sSenderCookie, $sMemberPassword);

    foreach ($aAuthenticatedJourneys as $sName => $aJourney) {
        warmPage($sName, $sBaseUrl, $sCookiePath, $aJourney);
    }

    foreach ($aAuthenticatedJourneys as $sName => $aJourney) {
        auditPage($sName, $sBaseUrl, $sCookiePath, $aJourney, true);
    }

    $aSearch = request($sBaseUrl . '/meet-people?submit_search=form_search&keyword=release-', $sCookiePath);
    assertJourneyResponse('member search visibility', $aSearch, ['marker' => 'release-profile'], true);
    if (str_contains($aSearch['body'], 'release-outsider')) {
        fail('A member who opted out appeared in member search.');
    }
    fwrite(STDOUT, "PASS: member search respects discovery preferences.\n");

    assertCheckoutReportHidden($sBaseUrl, $sCookiePath);

    [$sInboxUrl, $sReceived] = openTestMessage($sBaseUrl, $sCookiePath, '/mail', TEST_MESSAGE);
    [$sOutboxUrl] = openTestMessage($sBaseUrl, $sSenderCookie, '/mail/main/outbox', TEST_MESSAGE);
    auditMemberReply($sBaseUrl, $sCookiePath, $sSenderCookie, $sReceived);
    auditMessagePrivacy($sBaseUrl, $sInboxUrl, $sOutboxUrl, $sMemberPassword);
    auditMessageReport($sBaseUrl, $sCookiePath, $sSenderCookie, $sReceived);
    fwrite(STDOUT, "PASS: members exchanged messages and only the recipient could report the original once.\n");

    auditAdminJourneys($sBaseUrl);
    auditMemberPreferences($sBaseUrl, $sSenderCookie, $sCookiePath);

    fwrite(STDOUT, "Installed application performance audit passed.\n");
} catch (RuntimeException $oException) {
    fwrite(STDERR, $oException->getMessage() . PHP_EOL);
    $iExitCode = 1;
} finally {
    if (file_put_contents($sConfigPath, $sOriginalConfig) === false) {
        fwrite(STDERR, "The installed application audit could not restore production mode.\n");
        $iExitCode = 1;
    }
    if (is_string($sSenderCookie)) {
        @unlink($sSenderCookie);
    }
    @unlink($sCookiePath);
}

exit($iExitCode);

function warmPage(string $sName, string $sBaseUrl, string $sCookiePath, array $aJourney): void
{
    assertJourneyResponse($sName, request($sBaseUrl . $aJourney['path'], $sCookiePath), $aJourney, true);
}

function assertSignupTerms(DOMXPath $oPage, string $sBaseUrl): void
{
    $sForm = '//form[@id="form_join_user"]';
    if ($oPage->evaluate('count(' . $sForm . '//a[@href="' . $sBaseUrl . '/legal/privacy" and @target="_blank"])') !== 1.0) {
        fail('Show the site privacy notice separately from the signup agreement.');
    }

    $sCheckbox = $sForm . '//input[@type="checkbox" and @required]';
    $sLink = $sForm . '//label[@for=' . $sCheckbox . '/@id]/a[@target="_blank"]';
    if ($oPage->evaluate('count(' . $sLink . ')') !== 1.0
        || $oPage->evaluate('string(' . $sLink . '/@href)') !== $sBaseUrl . '/legal/tos'
        || $oPage->evaluate('normalize-space(' . $sLink . ')') !== 'Terms of Service') {
        fail('The required signup checkbox must link directly to the site terms in a new tab.');
    }
}

function auditPage(
    string $sName,
    string $sBaseUrl,
    string $sCookiePath,
    array $aJourney,
    bool $bRequiresAuthentication = false
): void {
    $aResponse = request($sBaseUrl . $aJourney['path'], $sCookiePath);
    assertJourneyResponse($sName, $aResponse, $aJourney, $bRequiresAuthentication);

    if ($sName === 'homepage') {
        $oHome = htmlXPath($aResponse['body']);
        $sMajor = explode('.', requiredEnvironment('PH7_RELEASE_VERSION'), 2)[0];
        $sGenerator = '/html/head/meta[@name="generator"]';
        if ($oHome->query($sGenerator)->length !== 1
            || $oHome->evaluate('string(' . $sGenerator . '/@content)') !== "pH7Builder $sMajor (https://ph7builder.com/)"
        ) {
            fail('The homepage must identify pH7Builder and its project URL exactly once in the head.');
        }
        assertSignupTerms($oHome, $sBaseUrl);
        foreach (['form_login_user', 'form_join_user'] as $sFormId) {
            $sForm = '//form[@id="' . $sFormId . '"]';
            $sAnimated = '/ancestor-or-self::*[contains(concat(" ", normalize-space(@class), " "), " animated ")]';
            if ($oHome->query($sForm)->length !== 1 || $oHome->query($sForm . $sAnimated)->length > 0) {
                fail('The homepage must show ' . $sFormId . ' without waiting for an entrance animation.');
            }
        }
        foreach (['first_name', 'username', 'mail', 'password'] as $sField) {
            $sInput = '//form[@id="form_join_user"]//input[@name="' . $sField . '" and @required and @type!="hidden"]';
            if ($oHome->query($sInput)->length !== 1) {
                fail('The homepage is missing a required signup field: ' . $sField);
            }
        }
    } elseif ($sName === 'public signup') {
        assertSignupTerms(htmlXPath($aResponse['body']), $sBaseUrl);
    }

    if (in_array($sName, ['member login', 'affiliate login'], true)) {
        $oLogin = htmlXPath($aResponse['body']);
        $sEmail = '//input[@name="mail" and @type="email" and @required and @autocomplete="username"]';
        $sPassword = '//input[@name="password" and @type="password" and @required and @autocomplete="current-password"]';
        if ($oLogin->query($sEmail . '[not(@onblur)]')->length !== 1 || $oLogin->query($sPassword)->length !== 1) {
            fail(ucfirst($sName) . ' must allow password managers to fill both fields without checking an account on blur.');
        }
    }

    $aMetrics = null;
    if (is_int($aJourney['max_queries'])) {
        $aMetrics = performanceMetrics($aResponse['body']);
    }
    if (is_array($aMetrics) && $aMetrics['queries'] > $aJourney['max_queries']) {
        fail(
            sprintf(
                '%s used %d queries, above its %d-query budget.',
                ucfirst($sName),
                $aMetrics['queries'],
                $aJourney['max_queries']
            )
        );
    }
    if ($aResponse['seconds'] > MAX_ROUND_TRIP_SECONDS) {
        fail(
            sprintf(
                '%s took %.3f seconds, above its %.1f-second round-trip budget.',
                ucfirst($sName),
                $aResponse['seconds'],
                MAX_ROUND_TRIP_SECONDS
            )
        );
    }

    $sApplicationMetrics = is_array($aMetrics)
        ? sprintf('%d queries, %s application time, ', $aMetrics['queries'], $aMetrics['application_time'])
        : '';
    fwrite(
        STDOUT,
        sprintf("PASS: %s (%s%.3fs round trip)\n", $sName, $sApplicationMetrics, $aResponse['seconds'])
    );
}

function assertJourneyResponse(
    string $sName,
    array $aResponse,
    array $aJourney,
    bool $bRequiresAuthentication
): void {
    if ($aResponse['status'] !== 200) {
        $sResponseExcerpt = trim(substr(strip_tags($aResponse['body']), 0, 500));
        $sResponseDetail = $sResponseExcerpt !== '' ? ': ' . $sResponseExcerpt : '';
        fail(sprintf('%s returned HTTP %d%s.', ucfirst($sName), $aResponse['status'], $sResponseDetail));
    }
    if (containsPhpFailure($aResponse['body'])) {
        fail(sprintf('%s exposed a PHP failure.', ucfirst($sName)));
    }
    if ($bRequiresAuthentication && str_contains($aResponse['body'], 'form_login_user')) {
        fail(sprintf('%s redirected the authenticated member to sign in.', ucfirst($sName)));
    }
    if (is_string($aJourney['marker']) && !str_contains($aResponse['body'], $aJourney['marker'])) {
        fail(sprintf('%s did not render its expected content.', ucfirst($sName)));
    }
}

function signIn(
    string $sBaseUrl,
    string $sCookiePath,
    string $sMemberPassword,
    string $sEmail = MEMBER_EMAIL
): void {
    $aLoginPage = request($sBaseUrl . '/login', $sCookiePath);
    $aFields = hiddenFormFields($aLoginPage['body'], '//input[@name="submit_login_user"]/ancestor::form[1]');
    $aFields['mail'] = $sEmail;
    $aFields['password'] = $sMemberPassword;

    $aLoginResponse = request($sBaseUrl . '/login', $sCookiePath, $aFields);
    if ($aLoginResponse['status'] !== 200 || containsPhpFailure($aLoginResponse['body'])) {
        fail('The release member could not submit the sign-in form.');
    }
}

function sendFirstMessage(string $sBaseUrl, string $sSenderCookie, string $sMemberPassword): void
{
    signIn($sBaseUrl, $sSenderCookie, $sMemberPassword, 'release-profile@ph7builder.test');
    $aPage = request($sBaseUrl . '/user/account/index', $sSenderCookie);
    assertJourneyResponse('first message sender', $aPage, ['marker' => 'release-profile'], true);

    $sComposeUrl = $sBaseUrl . '/mail/compose';
    $aCompose = request($sComposeUrl, $sSenderCookie);
    $sMaxLength = htmlXPath($aCompose['body'])->evaluate(
        'string(' . COMPOSE_FORM . '//input[@name="title"]/@maxlength)'
    );
    if ($sMaxLength !== '30') {
        fail('Compose must limit the subject to the 30 characters the mailbox can store.');
    }

    // A valid form can still be rejected by the message handler. Correct only the recipient.
    $aDraft = ['recipient' => 'release-profile', 'title' => TEST_SUBJECT, 'message' => TEST_MESSAGE];
    $aFields = hiddenFormFields($aCompose['body'], COMPOSE_FORM) + $aDraft;
    $aRejected = request($sComposeUrl, $sSenderCookie, $aFields);
    assertJourneyResponse('self-addressed message', $aRejected, ['marker' => 'send a message to yourself'], true);
    $aRetained = composeValues($aRejected['body']);
    if ($aRetained !== $aDraft) {
        fail('A sending error erased the draft before the member could correct it.');
    }

    $aFields = hiddenFormFields($aRejected['body'], COMPOSE_FORM) + $aRetained;
    $aFields['recipient'] = 'release-member';
    $aSent = request($sComposeUrl, $sSenderCookie, $aFields);
    assertJourneyResponse('send message', $aSent, ['marker' => null], true);

    $aFresh = request($sComposeUrl, $sSenderCookie);
    assertJourneyResponse('new conversation', $aFresh, ['marker' => 'form_compose_mail'], true);
    if (composeValues($aFresh['body']) !== ['recipient' => '', 'title' => '', 'message' => '']) {
        fail('A sent message reappeared in a new conversation.');
    }
}

/** @return array{recipient: string, title: string, message: string} */
function composeValues(string $sHtml): array
{
    $oForm = htmlXPath($sHtml);
    if ($oForm->evaluate('count(' . COMPOSE_FORM . ')') !== 1.0) {
        fail('Expected one message composer.');
    }

    return [
        'recipient' => $oForm->evaluate('string(' . COMPOSE_FORM . '//input[@name="recipient"]/@value)'),
        'title' => $oForm->evaluate('string(' . COMPOSE_FORM . '//input[@name="title"]/@value)'),
        'message' => $oForm->evaluate('string(' . COMPOSE_FORM . '//textarea[@name="message"])')
    ];
}

function openTestMessage(
    string $sBaseUrl,
    string $sCookiePath,
    string $sFolder,
    string $sBody
): array {
    $aList = request($sBaseUrl . $sFolder, $sCookiePath);
    $sLink = htmlXPath($aList['body'])->evaluate(
        sprintf('string(//a[div[@class="subject" and normalize-space()="%s"]]/@href)', TEST_SUBJECT)
    );
    if (!is_string($sLink) || !str_starts_with($sLink, $sBaseUrl . '/')) {
        fail(sprintf('Could not find the test message in %s.', $sFolder));
    }

    $aMessage = request($sLink, $sCookiePath);
    assertJourneyResponse('private message in ' . $sFolder, $aMessage, ['marker' => $sBody], true);
    if (!str_contains($aMessage['body'], TEST_SUBJECT)) {
        fail('The open message did not show the full subject.');
    }

    return [$sLink, $aMessage['body']];
}

function auditMemberReply(string $sBaseUrl, string $sCookiePath, string $sSenderCookie, string $sReceived): void
{
    $sReplyUrl = htmlXPath($sReceived)->evaluate('string(//a[normalize-space()="Reply"]/@href)');
    if (!is_string($sReplyUrl) || !str_starts_with($sReplyUrl, $sBaseUrl . '/')) {
        fail('The recipient could not open a reply from the received message.');
    }

    $aForm = request($sReplyUrl, $sCookiePath);
    $aFields = hiddenFormFields($aForm['body'], COMPOSE_FORM) + composeValues($aForm['body']);
    if ($aFields['recipient'] !== 'release-profile' || $aFields['title'] !== TEST_SUBJECT) {
        fail('Reply did not fill in the original sender and subject.');
    }

    $aFields['message'] = 'Thanks for your invitation.';
    $aReply = request($sReplyUrl, $sCookiePath, $aFields);
    assertJourneyResponse('reply to a message', $aReply, ['marker' => null], true);
    openTestMessage($sBaseUrl, $sSenderCookie, '/mail', $aFields['message']);
}

function auditMessageReport(string $sBaseUrl, string $sCookiePath, string $sSenderCookie, string $sReceived): void
{
    $sReportUrl = htmlXPath($sReceived)->evaluate('string(//a[normalize-space()="Report message"]/@href)');
    if (!is_string($sReportUrl) || !str_starts_with($sReportUrl, $sBaseUrl . '/')) {
        fail('The received message did not link to its report form.');
    }

    $aRejected = request($sReportUrl, $sCookiePath, ['description' => 'Missing security token']);
    if (!str_contains($aRejected['body'], 'security token does not exist')) {
        fail('The report form accepted a submission without a security token.');
    }

    $aPage = request($sReportUrl, $sCookiePath);
    foreach (['Your report has been submitted for review.', 'You already submitted a report.'] as $sExpected) {
        $aFields = hiddenFormFields($aPage['body'], '//form[@id="report-message-form"]');
        $aFields['description'] = 'Please review this test message.';
        $aResult = request($sReportUrl, $sCookiePath, $aFields);
        if ($aResult['status'] !== 200 || !str_contains($aResult['body'], $sExpected)) {
            fail('The message report did not return its expected result.');
        }
        $aPage = request($sReportUrl, $sCookiePath);
    }

    $aDenied = request($sReportUrl, $sSenderCookie);
    if ($aDenied['status'] !== 404 || str_contains($aDenied['body'], 'id="report-message-form"')) {
        fail('A sender could open the recipient’s message report form.');
    }
}

function auditMessagePrivacy(
    string $sBaseUrl,
    string $sInboxMessageUrl,
    string $sOutboxMessageUrl,
    string $sMemberPassword
): void {
    $sOutsiderCookie = tempnam(sys_get_temp_dir(), 'ph7-mail-outsider-');
    $sGuestCookie = tempnam(sys_get_temp_dir(), 'ph7-mail-guest-');
    if (!is_string($sOutsiderCookie) || !is_string($sGuestCookie)) {
        foreach ([$sOutsiderCookie, $sGuestCookie] as $sCookie) {
            if (is_string($sCookie)) {
                @unlink($sCookie);
            }
        }
        fail('Could not initialise independent private-message test sessions.');
    }

    try {
        signIn($sBaseUrl, $sOutsiderCookie, $sMemberPassword, 'release-outsider@ph7builder.test');
        $aAccount = request($sBaseUrl . '/user/account/index', $sOutsiderCookie);
        assertJourneyResponse('unrelated member', $aAccount, ['marker' => 'release-outsider'], true);

        foreach ([$sInboxMessageUrl, $sOutboxMessageUrl] as $sUrl) {
            $aDenied = request($sUrl, $sOutsiderCookie);
            if (str_contains($aDenied['body'], TEST_SUBJECT) || str_contains($aDenied['body'], TEST_MESSAGE)) {
                fail('An unrelated member could read a private message.');
            }
            assertJourneyResponse('unrelated member message denial', $aDenied, ['marker' => 'That message was not found.'], true);

            $aGuest = request($sUrl, $sGuestCookie);
            if (str_contains($aGuest['body'], TEST_SUBJECT) || str_contains($aGuest['body'], TEST_MESSAGE)) {
                fail('An unauthenticated visitor could read a private message.');
            }
            assertJourneyResponse('anonymous message denial', $aGuest, ['marker' => 'form_login_user'], false);
        }
    } finally {
        @unlink($sOutsiderCookie);
        @unlink($sGuestCookie);
    }

    fwrite(STDOUT, "PASS: private message access for recipient, sender, unrelated member and guest.\n");
}

function auditMemberPreferences(string $sBaseUrl, string $sOwnerCookie, string $sViewerCookie): void
{
    $sPrivacyUrl = $sBaseUrl . '/user/setting/privacy';
    $aNotice = request($sBaseUrl . '/legal/privacy', $sOwnerCookie);
    $oNotice = htmlXPath($aNotice['body']);
    if ($oNotice->evaluate('count(//a[@href="' . $sPrivacyUrl . '"])') < 1.0) {
        fail('Members should be able to reach their privacy settings from the notice.');
    }
    $sSearchUrl = $sBaseUrl . '/meet-people?submit_search=form_search&keyword=release-';
    $sForm = '//form[@id="form_privacy_account"]';
    $aPrivacy = request($sPrivacyUrl, $sOwnerCookie);
    $aFields = hiddenFormFields($aPrivacy['body'], $sForm);
    $aFields['privacy_profile'] = 'only_me';
    $aFields['search_profile'] = 'no';
    $aFields['user_save_views'] = 'no';
    $aFields['user_status'] = '1';
    request($sPrivacyUrl, $sOwnerCookie, $aFields);

    $aSaved = request($sPrivacyUrl, $sOwnerCookie);
    assertJourneyResponse('saved privacy form', $aSaved, ['marker' => 'form_privacy_account'], true);
    $oForm = htmlXPath($aSaved['body']);
    foreach (['privacy_profile' => 'only_me', 'search_profile' => 'no', 'user_save_views' => 'no'] as $sField => $sChoice) {
        if ($oForm->query($sForm . "//input[@name='$sField' and @checked and @value='$sChoice']")->length !== 1) {
            fail('The profile owner could not save the privacy choice for ' . $sField . '.');
        }
    }

    $aOwner = request($sBaseUrl . '/@release-profile', $sOwnerCookie);
    assertJourneyResponse('private profile owner', $aOwner, ['marker' => 'release-profile'], true);

    $aSearch = request($sSearchUrl, $sViewerCookie);
    assertJourneyResponse('discovery after opt-out', $aSearch, ['marker' => null], true);
    if (str_contains($aSearch['body'], 'release-profile')) {
        fail('Discovery retained a member after they opted out.');
    }

    $sNotificationUrl = $sBaseUrl . '/user/setting/notification';
    $sForm = '//form[@id="form_notification"]';
    $aOptions = ['enable_newsletters' => '0', 'new_msg' => '0', 'friend_request' => '1'];
    $aPage = request($sNotificationUrl, $sOwnerCookie);
    request($sNotificationUrl, $sOwnerCookie, hiddenFormFields($aPage['body'], $sForm) + $aOptions);
    $aPage = request($sNotificationUrl, $sOwnerCookie);
    assertJourneyResponse('saved notification form', $aPage, ['marker' => 'form_notification'], true);
    $oForm = htmlXPath($aPage['body']);
    foreach ($aOptions as $sChannel => $sChoice) {
        if ($oForm->query($sForm . "//select[@name='$sChannel']/option[@selected and @value='$sChoice']")->length !== 1) {
            fail('The saved notification choice changed for ' . $sChannel . '.');
        }
    }

    fwrite(STDOUT, "PASS: profile preferences, discovery opt-out and independent notification choices persisted.\n");
}

function auditEmptyMemberSearch(string $sBaseUrl, string $sCookiePath): void
{
    $sCity = 'ReleaseGateNoSuchCity';
    $aResponse = request($sBaseUrl . '/meet-people?submit_search=form_search&city=' . $sCity, $sCookiePath);
    assertJourneyResponse('empty member search', $aResponse, ['marker' => 'No members match your search'], false);

    $sRenderedCity = htmlXPath($aResponse['body'])->evaluate('string(//input[@id="str_city"]/@value)');
    if ($sRenderedCity !== $sCity) {
        fail('An empty member search did not keep the city in the search form.');
    }

    fwrite(STDOUT, "PASS: an empty member search keeps its filters available to edit.\n");
}

function assertCheckoutReportHidden(string $sBaseUrl, string $sCookiePath): void
{
    $aPage = request($sBaseUrl . '/payment/admin/membershiplist?days=30&expiry_plan=6', $sCookiePath);
    if (str_contains($aPage['body'], 'first-week-payments') || str_contains($aPage['body'], 'Paying members')
        || str_contains($aPage['body'], 'membership-expiries') || str_contains($aPage['body'], 'id="expiry-review"')) {
        fail('Membership payment counts were visible without an administrator session.');
    }
    $aPage = request($sBaseUrl . '/payment/admin/membershiplist?period=months', $sCookiePath);
    if (str_contains($aPage['body'], 'Live PayPal payments in the last two full months')) {
        fail('The monthly comparison requires an administrator session.');
    }
}

function auditAnalyticsChoice(string $sBaseUrl, string $sAdminCookie): void
{
    $sAdminUrl = $sBaseUrl . '/admin123/setting/analyticsapi';
    $sPrivacyUrl = $sBaseUrl . '/legal/privacy';
    $sCookie = tempnam(sys_get_temp_dir(), 'ph7-analytics-');
    if (!is_string($sCookie)) {
        fail('Could not initialise the visitor preference test.');
    }

    $sForm = '//form[@id="form_analytics"]';
    $sSettings = '//form[@id="analytics-choice"]';
    $aSettings = request($sAdminUrl, $sAdminCookie);
    $oSettings = htmlXPath($aSettings['body']);
    $sCodeField = $sForm . '//textarea[@name="code"]';
    if ($oSettings->evaluate('count(' . $sCodeField . ')') !== 1.0) {
        fail('The analytics settings form is missing.');
    }
    $sOriginal = $oSettings->evaluate('string(' . $sCodeField . ')');
    $sMarker = '<meta name="ph7-audit-analytics" content="test" />';
    $fSave = static function (string $sCode) use ($sAdminUrl, $sAdminCookie, $sForm): void {
        $aForm = request($sAdminUrl, $sAdminCookie);
        $aFields = hiddenFormFields($aForm['body'], $sForm);
        request($sAdminUrl, $sAdminCookie, ['code' => $sCode] + $aFields);
    };

    try {
        $fSave($sMarker);
        $aSignup = request($sBaseUrl . '/signup', $sCookie);
        if (str_contains($aSignup['body'], 'ph7-audit-analytics') || str_contains($aSignup['body'], 'cookie-bar@')) {
            fail('Optional analytics must be absent before a choice.');
        }
        $aInvalid = request($sPrivacyUrl, $sCookie, ['analytics_choice' => 'allow', 'security_token' => 'invalid']);
        if (str_contains($aInvalid['body'], 'ph7-audit-analytics')) {
            fail('An invalid cookie preference form must leave analytics off.');
        }
        $aCurrent = request($sPrivacyUrl, $sCookie);
        $oNotice = htmlXPath($aCurrent['body']);
        if (!$oNotice->evaluate('boolean(//a[starts-with(@href,"mailto:") and string-length(@href)>7])')
            || str_contains($aCurrent['body'], 'DART cookie')) {
            fail('The starter privacy notice must show how to contact the operator about data rights.');
        }
        foreach (['decline', 'allow', 'decline', 'allow'] as $sChoice) {
            $aFields = hiddenFormFields($aCurrent['body'], $sSettings);
            $aCurrent = request($sPrivacyUrl, $sCookie, ['analytics_choice' => $sChoice] + $aFields);
            $aPage = request($sBaseUrl . '/signup', $sCookie);
            if (str_contains($aPage['body'], 'ph7-audit-analytics') !== ($sChoice === 'allow')) {
                fail('The next signup page did not respect the visitor analytics choice: ' . $sChoice);
            }
        }
        $aFresh = request($sBaseUrl . '/signup', '');
        if (str_contains($aFresh['body'], 'ph7-audit-analytics')) {
            fail('One visitor cannot opt in another browser.');
        }
        $aOldFields = hiddenFormFields($aCurrent['body'], $sSettings);
        $fSave(str_replace('test', 'revised', $sMarker));
        request($sPrivacyUrl, $sCookie, ['analytics_choice' => 'allow'] + $aOldFields);
        $aChanged = request($sBaseUrl . '/', $sCookie);
        if (str_contains($aChanged['body'], 'ph7-audit-analytics') || !str_contains($aChanged['body'], 'analytics-choice')) {
            fail('Changing the analytics code must require a new opt-in.');
        }
    } finally {
        $fSave($sOriginal);
        @unlink($sCookie);
        $aRestored = request($sAdminUrl, $sAdminCookie);
        if (htmlXPath($aRestored['body'])->evaluate('string(' . $sCodeField . ')') !== $sOriginal) {
            fail('The original analytics setting was not restored.');
        }
    }

    fwrite(STDOUT, "PASS: analytics requires opt-in and respects rejection, withdrawal and a changed snippet.\n");
}

function auditAdminJourneys(string $sBaseUrl): void
{
    $sAdminCookie = tempnam(sys_get_temp_dir(), 'ph7-release-admin-');
    if (!is_string($sAdminCookie)) {
        fail('Could not initialise the test admin session.');
    }

    try {
        $sAdminUrl = $sBaseUrl . '/admin123/main/login';
        $aPage = request($sAdminUrl, $sAdminCookie);
        $aFields = hiddenFormFields($aPage['body'], '//input[@name="submit_admin_login"]/ancestor::form[1]');
        $aCaptcha = request(
            $sBaseUrl . '/asset/file/captcha/?r=' . rawurlencode((string)microtime(true)),
            $sAdminCookie
        );
        if ($aCaptcha['status'] !== 200 || !str_starts_with($aCaptcha['body'], "\x89PNG")) {
            fail('The admin login CAPTCHA image could not be generated.');
        }
        $aFields['mail'] = 'login@ph7builder.test';
        $aFields['username'] = 'releasegate';
        $aFields['password'] = getenv('PH7_RELEASE_ADMIN_PASSWORD') ?: 'Gate-Smoke!72-Blue-Quartz';
        $aFields['captcha'] = captchaAnswerFromSession($sAdminCookie);
        request($sAdminUrl, $sAdminCookie, $aFields);

        auditAnalyticsChoice($sBaseUrl, $sAdminCookie);
        $aWeek = request($sBaseUrl . '/payment/admin/membershiplist', $sAdminCookie);
        assertJourneyResponse('weekly checkout activity', $aWeek, ['marker' => 'Live PayPal checkouts started in the last 7 days'], false);
        if (str_contains($aWeek['body'], 'first-week-payments') || str_contains($aWeek['body'], 'Live PayPal payments in the last two full months')) {
            fail('The default view must show only the weekly checkout report.');
        }
        $aThirtyDays = request($sBaseUrl . '/payment/admin/membershiplist?days=30', $sAdminCookie);
        assertJourneyResponse('first-week payments', $aThirtyDays, ['marker' => 'first-week-payments'], false);
        $oPlans = htmlXPath($aThirtyDays['body']);
        $sWeeks = '//section[@id="first-week-payments"]//p[contains(., "paid through PayPal")]';
        if ($oPlans->evaluate('count(' . $sWeeks . ')') !== 2.0
            || $oPlans->evaluate('normalize-space((' . $sWeeks . ')[1])') !== '100.0% 1 of 1 new accounts paid through PayPal'
            || $oPlans->evaluate('normalize-space((' . $sWeeks . ')[2])') !== '0.0% 0 of 2 new accounts paid through PayPal'
            || !str_contains($aThirtyDays['body'], 'To reach the earlier rate, the later group needed at least 2 of 2 to pay.')
        ) {
            fail('Expected distinct live PayPal payers within seven days of joining, grouped by signup week.');
        }
        $aMonths = request($sBaseUrl . '/payment/admin/membershiplist?period=months', $sAdminCookie);
        assertJourneyResponse('monthly payments', $aMonths, ['marker' => 'Live PayPal payments in the last two full months'], false);
        $sReport = htmlXPath($aMonths['body'])->evaluate('normalize-space(//section[@id="checkout-activity"])');
        if (!is_string($sReport)
            || !str_contains($sReport, 'EUR')
            || !str_contains($sReport, 'First-time payers: 2')
            || !str_contains($sReport, 'First-time payers: 1')
            || !str_contains($sReport, '1 of 2 members who paid in ')
            || !str_contains($sReport, 'They paid 40.00 of the second month')
            || !str_contains($sReport, 'Gross: 60.00')
            || str_contains($aMonths['body'], 'first-week-payments')
        ) {
            fail('The monthly comparison must separate repeat payers from repeated charges.');
        }
        fwrite(STDOUT, "PASS: only admins can compare full months with repeat payments grouped by member and currency.\n");
        fwrite(STDOUT, "PASS: only admins can compare weeks, excluding repeat payments, late confirmations, pending, other providers and sandbox.\n");

        foreach (['index', 'stat'] as $sAction) {
            $aReport = request($sBaseUrl . '/admin123/main/' . $sAction, $sAdminCookie);
            assertJourneyResponse('admin ' . $sAction, $aReport, ['marker' => 'site-statistics-title'], false);
            $oReport = htmlXPath($aReport['body']);
            $oToday = assertRegistrationCounts($oReport, $sAction);
            $iReviews = $oReport->evaluate('count(//section[@id="owner-review"]//a[contains(@href, "#pending-activations")])');
            if ($iReviews !== ($sAction === 'index' ? 1.0 : 0.0)) {
                fail('The owner check should link to pending applications only on the dashboard.');
            }
            if ($sAction === 'stat') {
                assertApprovalWeeks($oReport, $oToday, $sBaseUrl, $sAdminCookie);
            }
        }
        fwrite(STDOUT, "PASS: both admin reports match installed member counts by day, week, month, year and gender.\n");

        $aSettings = request($sBaseUrl . '/admin123/setting/general', $sAdminCookie);
        assertJourneyResponse('general settings', $aSettings, ['marker' => 'form_setting'], false);
        $oSettings = htmlXPath($aSettings['body']);
        $sHeadingSection = '//form[@id="form_setting"]//*[@id="general"]';
        if ($oSettings->evaluate('count(' . $sHeadingSection . '//*[@id="visitor-headings"])') !== 1.0) {
            fail('Visitor headings must be in the General Settings tab.');
        }
        foreach (['headline', 'slogan', 'promo_heading', 'members_heading', 'signup_title', 'signup_heading', 'login_button_label', 'signup_button_label'] as $sField) {
            $sInput = sprintf($sHeadingSection . '//input[@name="%s" and not(@disabled)]', $sField);
            if ($oSettings->evaluate('count(' . $sInput . ')') !== 1.0) {
                fail('Missing or duplicate visitor heading field: ' . $sField);
            }
        }
        fwrite(STDOUT, "PASS: General Settings exposes the visitor headings.\n");

        $sDesignSection = '//form[@id="form_setting"]//*[@id="design"]';
        foreach (['button_style', 'button_color', 'button_text_color', 'button_hover_color'] as $sField) {
            $sControl = sprintf($sDesignSection . '//*[@name="%s" and not(@disabled)]', $sField);
            if ($oSettings->evaluate('count(' . $sControl . ')') !== 1.0) {
                fail('Missing or duplicate button color control: ' . $sField);
            }
        }
        fwrite(STDOUT, "PASS: button colors are available in the design settings.\n");

        auditOwnerAppearance($sBaseUrl, $sAdminCookie, $oSettings);
        auditDesignStudio($sBaseUrl, $sAdminCookie);

        $aReadiness = request($sBaseUrl . '/admin123/info/launchreadiness', $sAdminCookie);
        assertJourneyResponse('launch readiness', $aReadiness, ['marker' => 'Public signup link'], false);
        $oLaunch = htmlXPath($aReadiness['body']);
        $sMessageHelp = $oLaunch->evaluate('normalize-space(//*[@id="launch-message-help"])');
        if (!str_contains($sMessageHelp, 'can compose a message and open the inbox')) {
            fail('Expected the default plan to allow a new member to compose and open the inbox.');
        }
        $sSignupUrl = $oLaunch->evaluate('string(//input[@id="launch-signup-url" and @readonly]/@value)');
        if ($sSignupUrl !== $sBaseUrl . '/signup') {
            fail('Launch readiness did not show the public signup URL.');
        }
        fwrite(STDOUT, "PASS: launch readiness shows the public signup URL.\n");

        $aPlans = request($sBaseUrl . '/payment/admin/membershiplist', $sAdminCookie);
        assertJourneyResponse('membership expiries', $aPlans, ['marker' => 'Memberships expiring in the next 7 days'], false);
        $oPlans = htmlXPath($aPlans['body']);
        $sCounts = '//section[@id="membership-expiries"]//li';
        if ($oPlans->evaluate('count(' . $sCounts . ')') !== 1.0
            || $oPlans->evaluate('normalize-space(' . $sCounts . ')') !== 'Gold: 2 With a matching live PayPal payment: 1 Review accounts'
        ) {
            fail('Expected two expiring Gold accounts and one matching live PayPal payer for the current plan term.');
        }
        fwrite(STDOUT, "PASS: membership expiries exclude past, renewed, inactive and banned accounts.\n");

        $sReviewUrl = $oPlans->evaluate('string(' . $sCounts . '/a/@href)');
        if (!is_string($sReviewUrl) || !str_starts_with($sReviewUrl, $sBaseUrl . '/')
            || !str_ends_with($sReviewUrl, '?expiry_plan=6#expiry-review')
            || str_contains($aPlans['body'], 'id="expiry-review"')) {
            fail('Expected a plan review link without member rows on the summary page.');
        }
        $aUnknown = request($sBaseUrl . '/payment/admin/membershiplist?expiry_plan=999999', $sAdminCookie);
        assertJourneyResponse('unknown expiry plan', $aUnknown, ['marker' => 'membership-expiries'], false);
        if (str_contains($aUnknown['body'], 'id="expiry-review"')) {
            fail('An unknown plan must not open an account review.');
        }
        $oReview = htmlXPath(request($sReviewUrl, $sAdminCookie)['body']);
        $sAccounts = '//div[@id="expiry-review"]//li';
        if ($oReview->evaluate('count(' . $sAccounts . ')') !== 2.0
            || !str_starts_with($oReview->evaluate('normalize-space(' . $sAccounts . '[1]/strong)'), 'soon1 (#')
            || !str_starts_with($oReview->evaluate('normalize-space(' . $sAccounts . '[2]/strong)'), 'soon2 (#')
            || $oReview->evaluate('normalize-space(' . $sAccounts . '[1]/small)') !== 'Matching live PayPal payment'
            || $oReview->evaluate('normalize-space(' . $sAccounts . '[2]/small)') !== 'No matching live PayPal payment') {
            fail('The selected plan must show the same two accounts in expiry order with one live PayPal match.');
        }
        fwrite(STDOUT, "PASS: the expiry review shows each selected account once, earliest first.\n");

        $aList = request($sBaseUrl . '/report/admin/index', $sAdminCookie);
        $oXPath = htmlXPath($aList['body']);
        $sReportLink = '//a[normalize-space()="View Report"]';
        $sReportUrl = $oXPath->evaluate('string(' . $sReportLink . '/@href)');
        if ($oXPath->evaluate('count(' . $sReportLink . ')') !== 1.0
            || !is_string($sReportUrl)
            || !str_starts_with($sReportUrl, $sBaseUrl . '/')
        ) {
            fail('The moderator queue did not contain exactly one message report.');
        }

        $aReport = request($sReportUrl, $sAdminCookie);
        assertJourneyResponse('moderator message report', $aReport, ['marker' => 'Reported message'], false);
        if (!str_contains($aReport['body'], 'Please review this test message.')
            || !str_contains($aReport['body'], TEST_MESSAGE)
        ) {
            fail('The moderator report did not show the reason and the selected message.');
        }
    } finally {
        @unlink($sAdminCookie);
    }

    fwrite(STDOUT, "PASS: the moderator queue shows the single report and its message.\n");
}

function assertApprovalWeeks(DOMXPath $oReport, DateTimeImmutable $oToday, string $sBaseUrl, string $sAdminCookie): void
{
    $sBrowse = $sBaseUrl . '/admin123/user/browse';
    $aProfiles = [];
    foreach ([7, 14] as $iDays) {
        $sStart = $oToday->modify("-$iDays days")->format('Y-m-d');
        $sUrl = $sBrowse . '?approval_week=' . $sStart;
        if ($oReport->query("//div[@id='pending-activations']//a[@href='$sUrl']")->length !== 1) {
            fail("Missing approval link for the week of $sStart.");
        }
        $aPage = request($sUrl, $sAdminCookie);
        assertJourneyResponse('weekly approvals', $aPage, ['marker' => 'Awaiting admin approval: 1'], false);
        $oMembers = htmlXPath($aPage['body'])->query('//tbody//input[@name="action[]"]/@value');
        if ($oMembers->length !== 1 || in_array($oMembers->item(0)->nodeValue, $aProfiles, true)) {
            fail("Expected one distinct member for the week of $sStart.");
        }
        $aProfiles[] = $oMembers->item(0)->nodeValue;
    }
    $sEmptyWeek = $oToday->modify('-21 days')->format('Y-m-d');
    $aEmpty = request($sBrowse . '?approval_week=' . $sEmptyWeek, $sAdminCookie);
    assertJourneyResponse('empty approval week', $aEmpty, ['marker' => 'No members to review on this page.'], false);
    if (str_contains($aEmpty['body'], 'name="action[]"')) {
        fail('An empty approval week displayed unrelated members.');
    }
    $aAll = request($sBrowse, $sAdminCookie);
    assertJourneyResponse('all members', $aAll, ['marker' => 'Browse Users'], false);
    if (htmlXPath($aAll['body'])->query('//tbody//input[@name="action[]"]')->length < 2) {
        fail('The approval filter persisted when browsing all members.');
    }
    fwrite(STDOUT, "PASS: each approval link opens its own pending members and the full list remains available.\n");
}

/** Verify the rendered cells, including their order, against the installer smoke profiles. */
function assertRegistrationCounts(DOMXPath $oReport, string $sAction): DateTimeImmutable
{
    $sSection = '//section[@aria-labelledby="site-statistics-title"]';
    $aDays = $oReport->query($sSection . '//tr[th/time]');
    $aWeeks = $oReport->query($sSection . '//tbody[@class="registration-weeks"]/tr[td]');
    $aAccounts = $oReport->query($sSection . '//tbody[tr/th[@scope="rowgroup" and normalize-space(.)="Registrations"]]/tr[td]');
    if ($aDays->length !== 7 || $aWeeks->length !== 2 || $aAccounts->length < 4) {
        fail("Missing registration rows on admin $sAction: $aDays->length days, $aWeeks->length weeks, $aAccounts->length accounts.");
    }

    $sToday = $oReport->evaluate('string(.//time/@datetime)', $aDays->item(0));
    if (!is_string($sToday) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $sToday)) {
        fail("Missing site date on admin $sAction.");
    }
    $oToday = new DateTimeImmutable($sToday, new DateTimeZone('UTC'));
    // Each row is total, women, men, couples. Only the live chart includes today.
    $aDaily = [[1, 1, 0, 0], [2, 0, 2, 0], [2, 1, 0, 1], [1, 0, 1, 0], [0, 0, 0, 0], [0, 0, 0, 0], [1, 0, 1, 0]];
    foreach ($aDays as $iDay => $oRow) {
        $sDate = $oToday->modify("-$iDay days")->format('Y-m-d');
        if ($oReport->evaluate('string(.//time/@datetime)', $oRow) !== $sDate) {
            fail("Unexpected registration date on admin $sAction for $sDate.");
        }
        if ($oReport->evaluate('string(.//meter/@value)', $oRow) !== (string)$aDaily[$iDay][0]
            || $oReport->evaluate('string(.//meter/@max)', $oRow) !== '2'
        ) {
            fail("The registration chart does not match the totals on $sAction for $sDate.");
        }
        assertReportCells($oReport, $oRow, $aDaily[$iDay], "$sAction $sDate");
    }
    assertReportCells($oReport, $aWeeks->item(0), [9, 1, 5, 3], "$sAction last seven full days");
    assertReportCells($oReport, $aWeeks->item(1), [2, 0, 0, 2], "$sAction preceding seven days");

    $sPending = $sSection . '//div[@id="pending-activations"]/div';
    $sLatest = $sPending . '[1]';
    $sEarlier = $sPending . '[2]';
    $sRange = $oToday->modify('-7 days')->format('Y-m-d') . ' to ' . $oToday->modify('-1 day')->format('Y-m-d');
    $sEarlierRange = $oToday->modify('-14 days')->format('Y-m-d') . ' to ' . $oToday->modify('-8 days')->format('Y-m-d');
    $sActivity = $sSection . '//div[@id="signup-activity"]';
    $sActivityText = $oReport->evaluate("normalize-space($sActivity/p[1])");
    if (!str_contains($sActivityText, $sEarlierRange)
        || !str_contains($sActivityText, 'Activity since ' . $oToday->modify('-7 days')->format('Y-m-d'))
        || $oReport->evaluate("normalize-space($sActivity//strong)") !== '1 of 2'
    ) {
        fail("Expected later activity for one of the two earlier signups on admin $sAction.");
    }

    $sMail = $oReport->evaluate("normalize-space($sActivity/p[@id='first-week-mail'])");
    if ($sAction === 'stat') {
        if ($sMail !== '1 of 2 new accounts sent a message. Of those senders, 1 heard back from someone they contacted.') {
            fail('Expected one of two new accounts to send messages and hear back from the recipient.');
        }
    } elseif ($sMail !== '' || $oReport->evaluate("count($sActivity//a[contains(@href, '#signup-activity')])") !== 1.0) {
        fail('The dashboard should link to the first-week report without showing the counts.');
    }

    if ($oReport->query($sPending)->length !== 2
        || !str_contains($oReport->evaluate("normalize-space($sLatest/p[1])"), $sRange)
        || $oReport->evaluate("normalize-space(($sLatest//strong)[1])") !== 'Awaiting email confirmation: 2'
        || $oReport->evaluate("normalize-space(($sLatest//strong)[2])") !== 'Awaiting admin approval: 1'
        || $oReport->evaluate("normalize-space(($sLatest//strong)[3])") !== 'Awaiting SMS verification: 1'
        || !str_contains($oReport->evaluate("normalize-space($sEarlier/p[1])"), $sEarlierRange)
        || $oReport->query("$sEarlier//strong")->length !== 1
        || $oReport->evaluate("normalize-space($sEarlier//strong)") !== 'Awaiting admin approval: 1'
    ) {
        fail("Unexpected pending activation counts or signup period on admin $sAction.");
    }

    // Calendar cutoffs as days ago, including day zero. The seven membership
    // fixtures have no signup date and default to female, so count only for all time.
    $aCutoffs = [0, (int)$oToday->format('N') - 1, (int)$oToday->format('j') - 1, (int)$oToday->format('z')];
    $aMemberAges = [
        'Women' => [0, 2, 18],
        'Men' => [1, 1, 3, 6, 7, 90, 90, 90],
        'Couples' => [2, 7, 7, 11, 12]
    ];
    $aMissing = $oReport->query($sSection . '//table[thead/tr/th[normalize-space(.)="Date"]]/tfoot/tr');
    if ($aMissing->length !== 1) {
        fail("Expected a breakdown of members with no signup date on admin $sAction.");
    }
    assertReportCells($oReport, $aMissing->item(0), [7, 7, 0, 0], "$sAction undated members");
    $aTotals = [0, 0, 0, 0, 0];
    $iRow = 1;
    foreach ($aMemberAges as $sLabel => $aAges) {
        $oRow = $aAccounts->item($iRow++);
        if (!str_ends_with($oReport->evaluate('normalize-space(./th)', $oRow), $sLabel)) {
            fail("Expected the $sLabel registration row on admin $sAction.");
        }
        $aCounts = [];
        foreach ($aCutoffs as $iDays) {
            $aCounts[] = count(array_filter($aAges, static fn(int $iAge): bool => $iAge <= $iDays));
        }
        $aCounts[] = count($aAges) + ($sLabel === 'Women' ? 7 : 0);
        foreach ($aCounts as $iPeriod => $iCount) {
            $aTotals[$iPeriod] += $iCount;
        }
        assertReportCells($oReport, $oRow, $aCounts, "$sAction $sLabel");
    }
    assertReportCells($oReport, $aAccounts->item(0), $aTotals, "$sAction members");

    return $oToday;
}

/** @param list<int> $aExpected */
function assertReportCells(DOMXPath $oReport, DOMNode $oRow, array $aExpected, string $sLabel): void
{
    $aActual = [];
    foreach ($oReport->query('./td', $oRow) as $oCell) {
        $aActual[] = trim($oCell->textContent);
    }
    if ($aActual !== array_map('strval', $aExpected)) {
        fail("Wrong registration counts on $sLabel. Expected " . implode('/', $aExpected) . ', got ' . implode('/', $aActual));
    }
}

/**
 * Submit the original settings form as a browser would on this disposable installation.
 * General Settings saves the whole page, so keep unrelated inputs at their rendered values.
 */
function saveOwnerAppearance(string $sUrl, string $sAdminCookie, DOMXPath $oForm, array $aOverrides): void
{
    $aPost = [];
    $oControls = $oForm->query('//form[@id="form_setting"]//*[self::input or self::textarea or self::select][@name and not(@disabled)]');
    if ($oControls === false || !$oControls->length) {
        fail('Missing owner settings form.');
    }
    foreach ($oControls as $oControl) {
        if (!$oControl instanceof DOMElement) {
            continue;
        }
        $sType = $oControl->getAttribute('type');
        if (in_array($sType, ['file', 'reset', 'button'], true)
            || (in_array($sType, ['radio', 'checkbox'], true) && !$oControl->hasAttribute('checked'))
        ) {
            continue;
        }
        $sName = $oControl->getAttribute('name');
        $sValue = match ($oControl->tagName) {
            'textarea' => $oControl->textContent,
            'select' => $oForm->evaluate('string((option[@selected]|option[1][not(../option[@selected])])[1]/@value)', $oControl),
            default => $oControl->getAttribute('value')
        };
        // Native colour inputs default to black for an empty or invalid value.
        $aPost[$sName] = $sType === 'color' && !preg_match('/^#[0-9a-f]{6}$/iD', $sValue) ? '#000000' : $sValue;
    }
    if (array_diff_key($aOverrides, $aPost)) {
        fail('The appearance controls must submit with General Settings.');
    }
    $aReply = request($sUrl, $sAdminCookie, $aOverrides + $aPost);
    assertJourneyResponse('save appearance', $aReply, ['marker' => 'form_setting'], false);
}

function auditOwnerAppearance(string $sBaseUrl, string $sAdminCookie, DOMXPath $oSettings): void
{
    $sSettings = $sBaseUrl . '/admin123/setting/general';
    $sButtonStyle = 'string(//select[@name="button_style"]/option[@selected]/@value)';
    $aRestore = [
        'bg_splash_vid' => $oSettings->evaluate('string(//select[@name="bg_splash_vid"]/option[@selected]/@value)'),
        'button_style' => $oSettings->evaluate($sButtonStyle) ?: 'theme',
        'owner_approval_threshold' => $oSettings->evaluate('string(//select[@name="owner_approval_threshold"]/option[@selected]/@value)') ?: '1'
    ];
    foreach (['headline', 'signup_title', 'login_button_label', 'signup_button_label', 'button_color', 'button_text_color', 'button_hover_color'] as $sField) {
        $aRestore[$sField] = $oSettings->evaluate(sprintf('string(//input[@name="%s"]/@value)', $sField));
    }
    $aChanges = [
        'bg_splash_vid' => '1',
        'headline' => 'Join the neighbourhood photo club',
        'signup_title' => 'Create your photo club profile',
        'login_button_label' => 'Sign in & post',
        'signup_button_label' => 'Join the photo club',
        'button_style' => 'custom',
        'owner_approval_threshold' => 'off',
        'button_color' => '#185049',
        'button_text_color' => '#fff9eb',
        'button_hover_color' => '#153a48'
    ];
    $sGuest = tempnam(sys_get_temp_dir(), 'design-home-');
    if (!$sGuest) {
        fail('Could not initialise the appearance test.');
    }
    try {
        $sPalette = 'string(//link[contains(@href,"asset/css/color.css")]/@href)';
        $aBefore = request($sBaseUrl . '/', $sGuest);
        $sBefore = htmlXPath($aBefore['body'])->evaluate($sPalette);
        $sPhoto = '//img[@class="splash-photo" and @alt="" and contains(@src, "/static/img/welcome.webp")]';
        $bUsesPhoto = $aRestore['bg_splash_vid'] === '2';
        if ($bUsesPhoto !== (htmlXPath($aBefore['body'])->query($sPhoto)->length === 1)) {
            fail('The welcome photo must follow the saved background setting.');
        }
        saveOwnerAppearance($sSettings, $sAdminCookie, $oSettings, $aChanges);
        $aHome = request($sBaseUrl . '/', $sGuest);
        assertJourneyResponse('owner homepage', $aHome, ['marker' => $aChanges['headline']], false);
        $aSignup = request($sBaseUrl . '/signup', $sGuest);
        assertJourneyResponse('custom signup title', $aSignup, ['marker' => $aChanges['signup_title']], false);
        $aLogin = request($sBaseUrl . '/login', $sGuest);
        assertJourneyResponse('custom login', $aLogin, ['marker' => 'form_login_user'], false);
        if (htmlXPath($aHome['body'])->query($sPhoto)->length !== 0 || !str_contains($aHome['body'], '_vid.jpg')) {
            fail('Selecting video must replace the welcome photograph.');
        }
        $sLink = htmlXPath($aHome['body'])->evaluate('normalize-space(//div[contains(@class,"login_button")]/a)');
        if ($sLink !== $aChanges['login_button_label']) {
            fail('The compact login link lost its saved label.');
        }
        foreach ([[$aHome, 'signup'], [$aSignup, 'signup'], [$aHome, 'login'], [$aLogin, 'login']] as [$aPage, $sAction]) {
            $sForm = $sAction === 'signup' ? 'form_join_user' : 'form_login_user';
            $sLabel = htmlXPath($aPage['body'])->evaluate("normalize-space(//form[@id='$sForm']//button[@type='submit'])");
            if ($sLabel !== $aChanges[$sAction . '_button_label']) {
                fail("The $sAction button did not display its saved label.");
            }
        }
        $sHref = htmlXPath($aHome['body'])->evaluate($sPalette);
        if ($sHref === $sBefore || !str_starts_with($sHref, '/asset/css/color.css?v=')) {
            fail('The custom palette did not refresh the public stylesheet.');
        }
        $aCss = request($sBaseUrl . $sHref, $sGuest);
        assertJourneyResponse('primary button background', $aCss, ['marker' => $aChanges['button_color']], false);
        if (!str_contains($aCss['body'], $aChanges['button_hover_color'])) {
            fail('The primary button hover colour was lost.');
        }

        $aFresh = request($sSettings, $sAdminCookie);
        $oFresh = htmlXPath($aFresh['body']);
        if ($oFresh->evaluate($sButtonStyle) !== 'custom') {
            fail('General Settings lost the custom button mode after saving.');
        }
        foreach (['button_color', 'button_text_color', 'button_hover_color'] as $sField) {
            $sValue = $oFresh->evaluate(sprintf('string(//input[@name="%s"]/@value)', $sField));
            if ($sValue !== $aChanges[$sField]) {
                fail("General Settings lost the saved $sField after reloading.");
            }
        }
        $sReminder = 'string(//select[@name="owner_approval_threshold"]/option[@selected]/@value)';
        if ($oFresh->evaluate($sReminder) !== 'off') {
            fail('The owner could not pause the dashboard approval reminder.');
        }
        $aDashboard = request($sBaseUrl . '/admin123/main/index', $sAdminCookie);
        assertJourneyResponse('custom dashboard', $aDashboard, ['marker' => 'site-statistics-title'], false);
        if (str_contains($aDashboard['body'], '#pending-activations')) {
            fail('The paused approval reminder still appears on the dashboard.');
        }
        saveOwnerAppearance($sSettings, $sAdminCookie, $oFresh, $aRestore);
        if ($aRestore['owner_approval_threshold'] === '1') {
            $aRestoredDashboard = request($sBaseUrl . '/admin123/main/index', $sAdminCookie);
            assertJourneyResponse('restored approval reminder', $aRestoredDashboard, ['marker' => '#pending-activations'], false);
        }
        $aAfter = request($sBaseUrl . '/', $sGuest);
        $aSignup = request($sBaseUrl . '/signup', $sGuest);
        assertJourneyResponse('restored homepage', $aAfter, ['marker' => $sBefore], false);
        if ($bUsesPhoto !== (htmlXPath($aAfter['body'])->query($sPhoto)->length === 1)) {
            fail('Restore the original welcome background after testing video.');
        }
        assertJourneyResponse('restored signup', $aSignup, ['marker' => 'form_join_user'], false);
        if (str_contains($aAfter['body'], $aChanges['headline'])
            || str_contains($aAfter['body'], $aChanges['signup_button_label'])
            || str_contains(html_entity_decode($aAfter['body']), $aChanges['login_button_label'])
            || str_contains($aSignup['body'], $aChanges['signup_title'])
        ) {
            fail('The public headings or button labels were not restored.');
        }
    } finally {
        unlink($sGuest);
    }
    fwrite(STDOUT, "PASS: visitor headings, member button labels and primary button colours reach signed-out pages and reset.\n");
}

function auditDesignStudio(string $sBaseUrl, string $sAdminCookie): void
{
    $sUrl = $sBaseUrl . '/admin123/setting/studio';
    $aPage = request($sUrl, $sAdminCookie);
    $sForm = '//form[@id="studio"]';
    $oPage = htmlXPath($aPage['body']);
    if ($oPage->evaluate('count(' . $sForm . '//button[@id="studio-auto-palette" and @type="button"])') !== 1.0) {
        fail('Studio must let owners restore automatic palette colours without submitting the form.');
    }
    $sSample = $oPage->evaluate('string(' . $sForm . '/@data-preview)');
    if (!str_starts_with($sSample, $sBaseUrl . '/')) {
        fail('Missing local design preview.');
    }
    $aDesign = json_decode($oPage->evaluate('string(' . $sForm . '/@data-defaults)'), true, 8, JSON_THROW_ON_ERROR);
    if ($aDesign['sections'] !== '' || $aDesign['hero'] !== 'classic') {
        fail('The default design must keep the original homepage.');
    }
    $sTheme = $sForm . '//select[@name="design[theme]"]';
    if (!$oPage->evaluate('count(' . $sTheme . '[@required])')) {
        fail('Studio must require a theme before publishing.');
    }
    if (!$oPage->evaluate('count(' . $sTheme . '/option[@value="current"])')) {
        if (!$oPage->evaluate('count(' . $sTheme . '/option[@selected and @disabled and @value=""])')) {
            fail('Studio silently replaced an unsupported theme.');
        }
        $aDesign['theme'] = 'base';
    }
    unset($aDesign['icon'], $aDesign['cover']);
    $aDesign['name'] = 'Release gate studio';
    $aDesign['contrast'] = 'solid';
    $aDesign['reading'] = 'large';
    foreach (['page' => '#fcf8e3', 'card' => '#fff8f0', 'ink' => '#29182c', 'link' => '#133749'] as $sKey => $sColor) {
        if (!$oPage->evaluate('count(' . $sForm . '//input[@name="design[' . $sKey . ']"])')) {
            fail('Missing design colour control: ' . $sKey);
        }
        $aDesign[$sKey] = $sColor;
    }
    // Site-wide button colours can override the design. The brand always comes from the draft.
    $aDesign['primary'] = '#123456';
    $aDesign['label'] = '#ffffff';
    $aDesign['hover'] = '#001122';
    $aDesign['mode'] = 'light';
    $aDesign['sections'] = 'profiles,intro';
    $aSample = [
        'preview_token' => $oPage->evaluate('string(' . $sForm . '/@data-preview-token)'),
        'design' => $aDesign
    ];
    $aInvalid = request($sSample, $sAdminCookie, ['screen' => 'home', 'preview_token' => 'missing'] + $aSample);
    if (str_contains($aInvalid['body'], '--ph7-brand:#123456')) {
        fail('Design preview accepted a missing preview token.');
    }
    // Checking a dark device should affect only the preview, even when the app follows the device.
    $aDevice = $aSample;
    $aDevice['design']['mode'] = 'system';
    $aDevice['lighting'] = 'dark';
    $aDark = request($sSample, $sAdminCookie, ['screen' => 'home'] + $aDevice);
    assertJourneyResponse('dark device simulation', $aDark, ['marker' => 'color-scheme:dark'], false);

    $oScreens = $oPage->query('//select[@id="studio-page"]/option');
    if ($oScreens->length < 5) {
        fail('Missing core design previews.');
    }
    $aExamples = [
        'signup' => 'aria-valuenow="',
        'profile' => 'itemprop="description"',
        'browse' => 'Wellington',
        'mail' => '<dl>',
        'payment' => 'USD 12.00',
        'forum' => '10 am'
    ];
    foreach ($oScreens as $oScreen) {
        $sScreen = $oScreen->getAttribute('value');
        $aPreview = request($sSample, $sAdminCookie, ['screen' => $sScreen] + $aSample);
        assertJourneyResponse('design preview ' . $sScreen, $aPreview, ['marker' => '--ph7-brand:#123456'], false);
        if ($sScreen === 'home' || $sScreen === 'signup') {
            $oSample = htmlXPath($aPreview['body']);
            assertSignupTerms($oSample, $sBaseUrl);
            $sFields = '//form[@id="form_join_user"]//div[contains(@class,"pfbc-element")]/input[@required and @id=//label/@for]';
            if ($oSample->evaluate('count(' . $sFields . ')') !== 4.0) {
                fail('The registration preview must show all four labelled signup fields.');
            }
        }
        if (in_array($sScreen, ['login', 'signup'], true)) {
            $sExpected = $sScreen === 'login' ? 'Login' : 'Join for free!';
            $sLabel = htmlXPath($aPreview['body'])->evaluate('normalize-space(//form[.//input[@id="sample-email"]]//button)');
            if ($sLabel !== $sExpected) {
                fail("The $sScreen preview did not show the default member button label after reset.");
            }
        }
        if (!str_contains($aPreview['body'], 'studio-contrast-solid')
            || !str_contains($aPreview['body'], 'studio-reading-large')
            || !str_contains($aPreview['body'], '--ph7-bg:#fcf8e3;')
            || !str_contains($aPreview['body'], '--ph7-surface:#fff8f0;')
            || !str_contains($aPreview['body'], '--ph7-text:#29182c;')
            || !str_contains($aPreview['body'], '--ph7-link:#133749;')
            || !str_contains($aPreview['body'], '</html>')
            || (isset($aExamples[$sScreen]) && !str_contains($aPreview['body'], $aExamples[$sScreen]))
        ) {
            fail('Incomplete design preview for ' . $sScreen);
        }
        if (str_contains($aPreview['body'], 'name="submit_join_user"')
            || str_contains($aPreview['body'], 'name="mail_action"')
            || str_contains($aPreview['body'], 'name="submit_login_user"')
            || str_contains($aPreview['body'], '<script')
            || str_contains($aPreview['body'], 'studio.css?v="')
            || str_contains($aPreview['body'], '{url_relative}')
        ) {
            fail('Preview exposed a submission handler or script.');
        }
    }

    foreach (['base', 'cartoon', 'datelove', 'premium', 'zendate'] as $sTheme) {
        $aSample['design']['theme'] = $sTheme;
        $aResult = request($sSample, $sAdminCookie, ['screen' => 'home', 'device' => '390'] + $aSample);
        assertJourneyResponse('mobile theme ' . $sTheme, $aResult, ['marker' => 'themes/' . $sTheme . '/css/'], false);
        if (!str_contains($aResult['body'], 'sample-login-email')) {
            fail('The mobile homepage did not show the welcome layout for ' . $sTheme);
        }
        // A single PHP worker must serve the inherited assets without waiting for another HTTP request.
        foreach (['css' => 'common.css', 'js' => 'global.js'] as $sType => $sFile) {
            $sAssetUrl = $sBaseUrl . '/asset/gzip/?t=' . $sType . '&d=templates/themes/' . $sTheme . '/' . $sType . '/&f=' . $sFile;
            $aAsset = request($sAssetUrl, $sAdminCookie);
            $sMarker = $sType === 'css' ? 'font-family' : 'showField';
            if ($aAsset['status'] !== 200 || !str_contains($aAsset['body'], $sMarker)) {
                fail('The bundled asset did not load for ' . $sTheme . ': ' . $sFile);
            }
        }
        $aBrowse = request($sSample, $sAdminCookie, ['screen' => 'browse'] + $aSample);
        assertJourneyResponse('member search theme ' . $sTheme, $aBrowse, ['marker' => 'Wellington'], false);
    }

    $sGuest = tempnam(sys_get_temp_dir(), 'studio-visitor-');
    if (!$sGuest) {
        fail('Could not create the visitor fixture.');
    }
    try {
        $fnCheckHome = static function (bool $bPublished) use ($sBaseUrl, $sGuest): void {
            $aHome = request($sBaseUrl . '/', $sGuest);
            if ($aHome['status'] !== 200 || containsPhpFailure($aHome['body'])
                || str_contains($aHome['body'], 'css/studio.css') !== $bPublished
                || str_contains($aHome['body'], 'Release gate studio') !== $bPublished
                || str_contains($aHome['body'], 'studio-reading-large') !== $bPublished
                || str_contains($aHome['body'], '--ph7-bg:#fcf8e3;') !== $bPublished
            ) {
                fail('Unexpected design on the public homepage.');
            }
        };
        $fnCheckHome(false);
        $aHidden = hiddenFormFields($aPage['body'], $sForm);
        $aPost = ['intent' => 'publish', 'design' => $aDesign] + $aHidden;
        request($sUrl, $sAdminCookie, ['security_token' => 'missing'] + $aPost);
        $fnCheckHome(false);
        $aSteps = [
            'draft' => false, 'invalid' => false, 'publish' => true, 'reset' => false,
            'restore' => true, 'original' => false
        ];
        foreach ($aSteps as $sStep => $bLive) {
            $aPage = request($sUrl, $sAdminCookie);
            $aFields = hiddenFormFields($aPage['body'], $sForm);
            $aFields['intent'] = ['invalid' => 'publish', 'original' => 'reset'][$sStep] ?? $sStep;
            $aFields['design'] = $aDesign;
            if ($sStep === 'invalid') {
                $aFields['design']['primary'] = 'bad-colour';
            }
            request($sUrl, $sAdminCookie, $aFields);
            $fnCheckHome($bLive);
            if ($sStep === 'draft') {
                $aDraft = request($sUrl, $sAdminCookie);
                // Reuse the current form token with the old revision to simulate an open tab.
                if (!str_contains($aDraft['body'], 'Release gate studio')) {
                    fail('Saved draft was lost.');
                }
                $aPost['security_token'] = hiddenFormFields($aDraft['body'], $sForm)['security_token'];
                request($sUrl, $sAdminCookie, $aPost);
                $fnCheckHome(false);
            }
        }
    } finally {
        unlink($sGuest);
    }
    fwrite(STDOUT, "PASS: studio previews, draft isolation, publication and rollback.\n");
}

function htmlXPath(string $sHtml): DOMXPath
{
    $oDocument = new DOMDocument();
    $bPreviousErrorMode = libxml_use_internal_errors(true);
    $bLoaded = $oDocument->loadHTML($sHtml);
    libxml_clear_errors();
    libxml_use_internal_errors($bPreviousErrorMode);
    if (!$bLoaded) {
        fail('The installed application audit could not parse the page.');
    }

    return new DOMXPath($oDocument);
}

function hiddenFormFields(string $sHtml, string $sFormXPath): array
{
    $oInputs = htmlXPath($sHtml)->query($sFormXPath . '//input[@type="hidden" and @name]');
    if ($oInputs === false || $oInputs->length === 0) {
        fail('The installed application form has no hidden security fields.');
    }

    $aFields = [];
    foreach ($oInputs as $oInput) {
        if ($oInput instanceof DOMElement) {
            $aFields[$oInput->getAttribute('name')] = $oInput->getAttribute('value');
        }
    }

    return $aFields;
}

function captchaAnswerFromSession(string $sCookiePath): string
{
    $sCookieContents = file_get_contents($sCookiePath);
    if (!is_string($sCookieContents)) {
        fail('The release-gate audit could not read the admin session cookie jar.');
    }

    $sSessionId = '';
    foreach (preg_split('/\R/', $sCookieContents) ?: [] as $sLine) {
        $sLine = trim($sLine);
        if (str_starts_with($sLine, '#HttpOnly_')) {
            $sLine = substr($sLine, 1);
        } elseif ($sLine === '' || str_starts_with($sLine, '#')) {
            continue;
        }

        $aParts = preg_split('/\s+/', $sLine);
        if (is_array($aParts) && count($aParts) >= 7 && $aParts[5] === 'PHS7SESS') {
            $sSessionId = $aParts[6];
        }
    }

    if ($sSessionId === '') {
        fail('The release-gate audit could not identify the admin session.');
    }

    $sConfiguredPath = (string)session_save_path();
    $aConfiguredPath = explode(';', $sConfiguredPath);
    $sSessionPath = (string)(end($aConfiguredPath) ?: sys_get_temp_dir());
    $sSessionFile = rtrim($sSessionPath, '/\\') . '/sess_' . $sSessionId;

    for ($iAttempt = 0; $iAttempt < 20; ++$iAttempt) {
        $sSessionContents = @file_get_contents($sSessionFile);
        if (is_string($sSessionContents)
            && preg_match('/(?:^|;)[^;]*rand_code\|s:\d+:"([a-f0-9]{5,14})";/', $sSessionContents, $aMatches) === 1
        ) {
            return $aMatches[1];
        }
        usleep(25000);
    }

    fail('The release-gate audit could not read the generated admin CAPTCHA answer.');
}

function performanceMetrics(string $sHtml): array
{
    if (preg_match(
        '/Queries time\s+[^|]*\|\s*(\d+)\s+Quer(?:y|ies)\s*\|\s*Generated in\s+([0-9]+(?:\.[0-9]+)?(?:ms|s))/i',
        $sHtml,
        $aMatches
    ) !== 1) {
        fail('The installed page did not expose development performance metrics.');
    }

    return ['queries' => (int)$aMatches[1], 'application_time' => $aMatches[2]];
}

function request(string $sUrl, string $sCookiePath, ?array $aFields = null): array
{
    $oCurl = curl_init($sUrl);
    if ($oCurl === false) {
        fail('Could not initialise cURL.');
    }

    curl_setopt_array(
        $oCurl,
        [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 8,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_COOKIEFILE => $sCookiePath,
            CURLOPT_COOKIEJAR => $sCookiePath,
            CURLOPT_USERAGENT => 'pH7Builder installed application audit'
        ]
    );
    if ($aFields !== null) {
        curl_setopt($oCurl, CURLOPT_POST, true);
        curl_setopt($oCurl, CURLOPT_POSTFIELDS, http_build_query($aFields));
    }

    $sBody = curl_exec($oCurl);
    $iStatus = (int)curl_getinfo($oCurl, CURLINFO_RESPONSE_CODE);
    $fSeconds = (float)curl_getinfo($oCurl, CURLINFO_TOTAL_TIME);
    $sError = curl_error($oCurl);

    if (!is_string($sBody)) {
        fail('Installed application request failed: ' . $sError);
    }

    return ['status' => $iStatus, 'body' => $sBody, 'seconds' => $fSeconds];
}

function enableDevelopmentMode(string $sConfigPath, string $sConfig): void
{
    $sDevelopmentConfig = preg_replace(
        '/^environment\s*=\s*production\s*$/m',
        'environment = development',
        $sConfig,
        1,
        $iReplacementCount
    );
    if (!is_string($sDevelopmentConfig) || $iReplacementCount !== 1) {
        fail('The installed application was not in the expected production mode.');
    }
    if (file_put_contents($sConfigPath, $sDevelopmentConfig) === false) {
        fail('The installed application could not enter development mode for performance measurement.');
    }
}

function containsPhpFailure(string $sHtml): bool
{
    return preg_match('/(?:Fatal error|Parse error|Uncaught (?:Error|Exception))/i', $sHtml) === 1;
}

function requiredEnvironment(string $sName): string
{
    $sValue = getenv($sName);
    if (!is_string($sValue) || trim($sValue) === '') {
        fail(sprintf('Required environment variable is missing: %s', $sName));
    }

    return trim($sValue);
}

function fail(string $sMessage): never
{
    throw new RuntimeException($sMessage);
}
