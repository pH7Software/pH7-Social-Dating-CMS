#!/usr/bin/env php
<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$sBaseUrl = rtrim(requiredEnvironment('PH7_INSTALLER_BASE_URL'), '/') . '/';
$sInstallToken = requiredEnvironment('PH7_INSTALL_TOKEN');
$sPackageRoot = rtrim(requiredEnvironment('PH7_INSTALLER_PACKAGE_ROOT'), '/');
$sDatabaseHost = requiredEnvironment('PH7_RELEASE_DB_HOST');
$sDatabaseUser = requiredEnvironment('PH7_RELEASE_DB_USER');
$sDatabasePassword = requiredEnvironment('PH7_RELEASE_DB_PASSWORD');
$sDatabaseName = requiredEnvironment('PH7_RELEASE_INSTALL_DB_NAME');
$sDatabasePort = getenv('PH7_RELEASE_DB_PORT') ?: '3306';
$sDatabasePrefix = getenv('PH7_RELEASE_DB_PREFIX') ?: 'ph7_';
$sAdminPassword = getenv('PH7_RELEASE_ADMIN_PASSWORD') ?: 'Gate-Smoke!72-Blue-Quartz';
$sMemberPassword = getenv('PH7_RELEASE_MEMBER_PASSWORD') ?: 'Member-Smoke!72-Blue-Quartz';
$sCookiePath = tempnam(sys_get_temp_dir(), 'ph7-installer-cookie-');
if (!is_string($sCookiePath)) {
    fail('Could not create the installer cookie jar.');
}

try {
    $aResponse = request($sBaseUrl . '_install/?a=index', $sCookiePath);
    postStep(
        $sBaseUrl . '_install/?a=index',
        $sCookiePath,
        $aResponse['body'],
        [
            'install_access_token' => $sInstallToken,
            'install_access_submit' => '1'
        ],
        '?a=license'
    );

    $aResponse = request($sBaseUrl . '_install/?a=license', $sCookiePath);
    postStep(
        $sBaseUrl . '_install/?a=license',
        $sCookiePath,
        $aResponse['body'],
        [
            'license_agreed' => 'on',
            'conform_laws_agreed' => 'on',
            'responsibilities_agreed' => 'on',
            'license_agreements_submit' => '1'
        ],
        'name="path_protected"'
    );

    $aResponse = request($sBaseUrl . '_install/?a=config_path', $sCookiePath);
    postStep(
        $sBaseUrl . '_install/?a=config_path',
        $sCookiePath,
        $aResponse['body'],
        ['path_protected' => $sPackageRoot . '/_protected/'],
        'name="db_hostname"'
    );

    $aResponse = request($sBaseUrl . '_install/?a=config_system', $sCookiePath);
    postStep(
        $sBaseUrl . '_install/?a=config_system',
        $sCookiePath,
        $aResponse['body'],
        [
            'db_hostname' => $sDatabaseHost,
            'db_username' => $sDatabaseUser,
            'db_password' => $sDatabasePassword,
            'db_name' => $sDatabaseName,
            'db_prefix' => $sDatabasePrefix,
            'db_charset' => 'utf8mb4',
            'db_port' => $sDatabasePort,
            'ffmpeg_path' => '',
            'bug_report_email' => 'errors@ph7builder.test',
            'config_system_submit' => '1'
        ],
        'name="site_name"'
    );

    $aResponse = request($sBaseUrl . '_install/?a=config_site', $sCookiePath);
    $aLanguage = parse_ini_file($sPackageRoot . '/_protected/app/langs/en_US/config/config.ini', true, INI_SCANNER_RAW);
    $oZone = new DateTimeZone($aLanguage['language.application']['timezone']);
    $sBeforeSignup = (new DateTimeImmutable('now', $oZone))->format('Y-m-d H:i:s');
    postStep(
        $sBaseUrl . '_install/?a=config_site',
        $sCookiePath,
        $aResponse['body'],
        [
            'site_name' => 'pH7Builder Release Gate',
            'admin_username' => 'releasegate',
            'admin_login_email' => 'login@ph7builder.test',
            'admin_password' => $sAdminPassword,
            'admin_passwords' => $sAdminPassword,
            'admin_first_name' => 'Release',
            'admin_last_name' => 'Verifier',
            'admin_email' => 'admin@ph7builder.test',
            'admin_feedback_email' => 'feedback@ph7builder.test',
            'admin_return_email' => 'noreply@ph7builder.test',
            'sample_data_request' => '1',
            'config_site_submit' => '1'
        ],
        'name="niche_submit"'
    );
    $sAfterSignup = (new DateTimeImmutable('now', $oZone))->format('Y-m-d H:i:s');

    $aResponse = request($sBaseUrl . '_install/?a=niche', $sCookiePath);
    postStep(
        $sBaseUrl . '_install/?a=niche',
        $sCookiePath,
        $aResponse['body'],
        ['niche_submit' => 'base'],
        'name="confirm_remove_install"'
    );

    $aResponse = request($sBaseUrl . '_install/?a=finish', $sCookiePath);
    $aFinishResponse = request(
        $sBaseUrl . '_install/?a=finish',
        $sCookiePath,
        [
            'confirm_remove_install' => '1',
            'action_token' => actionToken($aResponse['body'])
        ]
    );
    if ($aFinishResponse['status'] !== 200
        || rtrim($aFinishResponse['url'], '/') !== rtrim($sBaseUrl, '/')
        || is_dir($sPackageRoot . '/_install')
    ) {
        fail('The installer did not remove itself and redirect to the installed site.');
    }

    $aHomeResponse = request($sBaseUrl, $sCookiePath);
    if ($aHomeResponse['status'] !== 200
        || stripos($aHomeResponse['body'], 'Fatal error') !== false
        || is_dir($sPackageRoot . '/_install')
    ) {
        fail('The installed homepage did not render successfully.');
    }

    if (!str_contains($aHomeResponse['body'], '/static/img/welcome.webp') || str_contains($aHomeResponse['body'], '_vid.jpg')) {
        fail('The fresh welcome page should use the still photograph without a video poster.');
    }

    $oDatabase = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $sDatabaseHost, $sDatabasePort, $sDatabaseName),
        $sDatabaseUser,
        $sDatabasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $sSchemaVersion = $oDatabase->query(
        sprintf(
            "SELECT version FROM %smodules WHERE vendorName = 'pH7Builder' AND moduleName = 'SQL System Schema' LIMIT 1",
            $sDatabasePrefix
        )
    )->fetchColumn();
    $oInitialAdmin = $oDatabase->query(
        sprintf("SELECT joinDate, lastActivity FROM %sadmins WHERE username = 'releasegate'", $sDatabasePrefix)
    )->fetch(PDO::FETCH_OBJ);
    if (!$oInitialAdmin || $oInitialAdmin->joinDate < $sBeforeSignup || $oInitialAdmin->joinDate > $sAfterSignup
        || $oInitialAdmin->lastActivity !== $oInitialAdmin->joinDate) {
        fail('Expected the first administrator’s registration and initial activity in the site time zone.');
    }
    $aMemberIds = $oDatabase->query(
        sprintf('SELECT profileId FROM %smembers WHERE profileId > 1 ORDER BY profileId', $sDatabasePrefix)
    )->fetchAll(PDO::FETCH_COLUMN);

    // The first six profiles also drive the checkout fixtures below. The final
    // ten supply today's signups, empty days and the two complete weeks.
    // Optional activation status: 2 for email, 3 for manual review, 4 for SMS.
    $aRegistrations = [
        [18, 'female'], [90, 'male'], [11, 'couple'], [12, 'couple', 3], [90, 'male'], [90, 'male'],
        [0, 'female', 2], [1, 'male', 2], [1, 'male', 3], [2, 'couple'], [2, 'female'],
        [3, 'male'], [6, 'male'], [7, 'male', 2], [7, 'couple', 4], [7, 'couple']
    ];
    if ($sSchemaVersion !== '1.6.7' || count($aMemberIds) !== count($aRegistrations)) {
        fail('The installer did not persist the expected schema, administrator, and sample profiles.');
    }

    // Synthetic local records for the admin report. No payment provider is contacted.
    // Use the installed site's local calendar even when MySQL runs in UTC.
    $oToday = new DateTimeImmutable('today', $oZone);
    $oJoin = $oDatabase->prepare(
        "UPDATE {$sDatabasePrefix}members
         SET joinDate = :joined, lastActivity = :seen, sex = :gender, active = :activation, ban = 0
         WHERE profileId = :id"
    );
    // Of the two older signups, only the 11-day-old account was active again in the next week.
    foreach ($aRegistrations as $iMember => [$iDays, $sGender]) {
        $oJoin->execute([
            'joined' => $oToday->modify("-$iDays days")->format('Y-m-d H:i:s'),
            'seen' => $oToday->modify($iDays === 11 ? '-7 days' : "-$iDays days")->format('Y-m-d H:i:s'),
            'gender' => $sGender,
            'activation' => $aRegistrations[$iMember][2] ?? 1,
            'id' => $aMemberIds[$iMember]
        ]);
    }
    // One earlier signup writes twice to the same member. The later response counts only once.
    $oMail = $oDatabase->prepare(
        "INSERT INTO {$sDatabasePrefix}messages (sender, recipient, message, sendDate) VALUES (?, ?, ?, ?)"
    );
    foreach ([[2, 4, 11], [4, 2, 10], [2, 4, 9]] as [$iFrom, $iTo, $iDays]) {
        $oMail->execute([
            $aMemberIds[$iFrom], $aMemberIds[$iTo], 'Local report fixture', $oToday->modify("-$iDays days")->format('Y-m-d H:i:s')
        ]);
    }

    $oPayment = $oDatabase->prepare(
        "INSERT INTO {$sDatabasePrefix}payment_transactions
            (checkout_reference_hash, provider, profile_id, membership_id, membership_amount, expected_amount,
             expected_currency, merchant_account, sandbox, status, created_at, completed_at)
         SELECT :reference, :provider, profileId, 6, 20, 20, 'USD', 'fixture@ph7builder.test',
             :sandbox, :status, joinDate, joinDate + INTERVAL :seconds SECOND
         FROM {$sDatabasePrefix}members WHERE profileId = :id"
    );
    foreach ([
        [0, 'paypal', 0, 'completed', 1],
        [0, 'paypal', 0, 'completed', 604799], // Same member pays twice.
        [1, 'paypal', 0, 'completed', 604800], // Exactly seven days is outside the window.
        [1, 'paypal', 1, 'completed', 60],
        [2, 'other', 0, 'completed', 60],
        [2, 'paypal', 0, 'pending', null]
    ] as $iRow => [$iMember, $sProvider, $iSandbox, $sStatus, $iSeconds]) {
        $oPayment->execute([
            'reference' => hash('sha256', 'check-' . $iRow),
            'provider' => $sProvider,
            'sandbox' => $iSandbox,
            'status' => $sStatus,
            'seconds' => $iSeconds,
            'id' => $aMemberIds[$iMember]
        ]);
    }

    // Both months have two payers. Only one paid in both, twice in the later month.
    // MySQL can already be in the next month while the site is still on the last day.
    $sMonthStart = $oToday->format('Y-m-01');
    $oMonthly = $oDatabase->prepare(
        "INSERT INTO {$sDatabasePrefix}payment_transactions
            (checkout_reference_hash, provider, profile_id, membership_id, membership_amount, expected_amount,
             expected_currency, merchant_account, sandbox, status, created_at, completed_at)
         SELECT :reference, 'paypal', profileId, 6, 20, 20, 'EUR', 'fixture@ph7builder.test',
             0, 'completed', paid - INTERVAL 1 HOUR, paid
         FROM (SELECT profileId, CAST(:monthStart AS DATE) - INTERVAL :months MONTH + INTERVAL :days DAY AS paid
               FROM {$sDatabasePrefix}members WHERE profileId = :id) AS fixture"
    );
    foreach ([[3, 2, 8], [4, 2, 9], [3, 1, 7], [3, 1, 18], [5, 1, 8]] as $iRow => [$iMember, $iMonths, $iDays]) {
        $oMonthly->execute([
            'reference' => hash('sha256', 'monthly-' . $iRow),
            'monthStart' => $sMonthStart,
            'months' => $iMonths,
            'days' => $iDays,
            'id' => $aMemberIds[$iMember]
        ]);
    }

    $sMemberPasswordHash = password_hash($sMemberPassword, PASSWORD_BCRYPT, ['cost' => 10]);
    if (!is_string($sMemberPasswordHash)) {
        fail('The release member password could not be hashed.');
    }

    $oMemberUpdate = $oDatabase->prepare(
        sprintf(
            'UPDATE %smembers SET email = :email, username = :username, password = :password, active = 1 WHERE profileId = :profile_id',
            $sDatabasePrefix
        )
    );
    $oMemberUpdate->execute(
        [
            'email' => 'release-member@ph7builder.test',
            'username' => 'release-member',
            'password' => $sMemberPasswordHash,
            'profile_id' => (int)$aMemberIds[0]
        ]
    );
    $oMemberUpdate->execute(
        [
            'email' => 'release-profile@ph7builder.test',
            'username' => 'release-profile',
            'password' => $sMemberPasswordHash,
            'profile_id' => (int)$aMemberIds[1]
        ]
    );

    $oMemberUpdate->execute(
        [
            'email' => 'release-outsider@ph7builder.test',
            'username' => 'release-outsider',
            'password' => $sMemberPasswordHash,
            'profile_id' => (int)$aMemberIds[2]
        ]
    );

    // Both synthetic profiles match the same search. Only one opts into discovery.
    $oDatabase->exec(
        "UPDATE {$sDatabasePrefix}members_privacy SET searchProfile = 'yes' WHERE profileId = " . (int)$aMemberIds[1]
    );
    $oDatabase->exec(
        "UPDATE {$sDatabasePrefix}members_privacy SET searchProfile = 'no' WHERE profileId = " . (int)$aMemberIds[2]
    );

    // Gold lasts 30 days. Only the first two memberships expire in the coming week.
    $oDatabase->exec(sprintf(
        "INSERT INTO %smembers (email, username, password, groupId, membershipDate, active, ban) VALUES
            ('soon1@ph7builder.test', 'soon1', '!', 6, NOW() - INTERVAL 27 DAY, 1, 0),
            ('soon2@ph7builder.test', 'soon2', '!', 6, NOW() - INTERVAL 25 DAY, 1, 0),
            ('ended@ph7builder.test', 'ended', '!', 6, NOW() - INTERVAL 33 DAY, 1, 0),
            ('renewed@ph7builder.test', 'renewed', '!', 6, NOW() - INTERVAL 1 DAY, 1, 0),
            ('paused@ph7builder.test', 'paused', '!', 6, NOW() - INTERVAL 27 DAY, 0, 0),
            ('banned@ph7builder.test', 'banned', '!', 6, NOW() - INTERVAL 27 DAY, 1, 1),
            ('pending@ph7builder.test', 'pending-test', '!', 9, NOW() - INTERVAL 12 DAY, 1, 0)",
        $sDatabasePrefix
    ));

    // Only soon1 has a live confirmation for this exact membership period.
    $oExpiryPayment = $oDatabase->prepare(
        "INSERT INTO {$sDatabasePrefix}payment_transactions
            (checkout_reference_hash, provider, profile_id, membership_id, membership_amount, expected_amount,
             expected_currency, merchant_account, sandbox, status, created_at, completed_at)
         SELECT :reference, :provider, profileId, :plan, 20, 20, 'NZD', 'fixture@ph7builder.test',
             :sandbox, :status, membershipDate - INTERVAL 1 DAY, membershipDate - INTERVAL :days DAY
         FROM {$sDatabasePrefix}members WHERE username = :username"
    );
    foreach ([
        ['soon1', 'paypal', 6, 0, 'completed', 0],
        ['soon1', 'paypal', 6, 0, 'completed', 0], // Same account counts once.
        ['soon2', 'paypal', 6, 1, 'completed', 0],
        ['soon2', 'other', 6, 0, 'completed', 0],
        ['soon2', 'paypal', 6, 0, 'pending', null],
        ['soon2', 'paypal', 5, 0, 'completed', 0],
        ['soon2', 'paypal', 6, 0, 'completed', 1]
    ] as $iRow => [$sUsername, $sProvider, $iPlan, $iSandbox, $sStatus, $iDays]) {
        $oExpiryPayment->execute([
            'reference' => hash('sha256', 'expiry-' . $iRow),
            'username' => $sUsername,
            'provider' => $sProvider,
            'plan' => $iPlan,
            'sandbox' => $iSandbox,
            'status' => $sStatus,
            'days' => $iDays
        ]);
    }

    fwrite(STDOUT, "Fresh installation smoke check passed.\n");
} finally {
    @unlink($sCookiePath);
}

function postStep(
    string $sUrl,
    string $sCookiePath,
    string $sPageBody,
    array $aFields,
    string $sExpectedMarker
): void {
    $aFields['action_token'] = actionToken($sPageBody);
    $aResponse = request($sUrl, $sCookiePath, $aFields);
    if ($aResponse['status'] !== 200 || !str_contains($aResponse['body'], $sExpectedMarker)) {
        fail(sprintf('Installer step failed at %s with HTTP %d.', $sUrl, $aResponse['status']));
    }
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
            CURLOPT_TIMEOUT => 120,
            CURLOPT_COOKIEFILE => $sCookiePath,
            CURLOPT_COOKIEJAR => $sCookiePath,
            CURLOPT_USERAGENT => 'pH7Builder release gate'
        ]
    );
    if ($aFields !== null) {
        curl_setopt($oCurl, CURLOPT_POST, true);
        curl_setopt($oCurl, CURLOPT_POSTFIELDS, http_build_query($aFields));
    }

    $sBody = curl_exec($oCurl);
    $iStatus = (int)curl_getinfo($oCurl, CURLINFO_RESPONSE_CODE);
    $sEffectiveUrl = (string)curl_getinfo($oCurl, CURLINFO_EFFECTIVE_URL);
    $sError = curl_error($oCurl);

    if (!is_string($sBody)) {
        fail('Installer request failed: ' . $sError);
    }

    return ['status' => $iStatus, 'body' => $sBody, 'url' => $sEffectiveUrl];
}

function actionToken(string $sHtml): string
{
    $oDocument = new DOMDocument();
    $bPreviousErrorMode = libxml_use_internal_errors(true);
    $bLoaded = $oDocument->loadHTML($sHtml);
    libxml_clear_errors();
    libxml_use_internal_errors($bPreviousErrorMode);
    if (!$bLoaded) {
        fail('Could not parse an installer response.');
    }

    $oXPath = new DOMXPath($oDocument);
    $oToken = $oXPath->query('//input[@name="action_token"]')->item(0);
    if (!$oToken instanceof DOMElement) {
        fail('The installer action token is missing.');
    }

    $sToken = $oToken->getAttribute('value');
    if (preg_match('/^[a-f0-9]{64}$/D', $sToken) !== 1) {
        fail('The installer action token is invalid.');
    }

    return $sToken;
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
    fwrite(STDERR, $sMessage . PHP_EOL);
    exit(1);
}
