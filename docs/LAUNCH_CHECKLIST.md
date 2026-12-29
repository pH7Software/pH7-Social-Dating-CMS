# pH7Builder Launch Checklist

Use this checklist on the real production domain before accepting members or
payments. A successful installer run is the beginning of launch preparation,
not the end.

The admin dashboard shows a launch-readiness checklist for HTTPS, installer
removal, production mode, site status, and the cron secret. It also summarizes
the server checks for PHP compatibility, required extensions, and installer
removal. If **Check email setup** appears, open the **Email transport** result
and check the PHP settings on the web server. Test registration and password
reset delivery even when the check passes.

Open **Tool → Info → Launch readiness** for the full automated report
and links to Email settings, Automation settings, and Backup Manager. Manual
confirmations on that page are saved in the current browser.
Record evidence in your launch log and complete the remaining checks below.

## Hosting and security

- [ ] The server runs supported PHP and MySQL versions, with production error
      display disabled and security updates enabled.
- [ ] HTTPS is valid on every public and admin URL; HTTP redirects to HTTPS.
- [ ] `_install` is removed.
- [ ] `_protected`, `_repository`, `_tests`, `_tools`, `docker`, `.git`,
      configuration, logs, database dumps, and source templates cannot be
      downloaded over HTTP.
- [ ] Only the required runtime/configuration directories are writable by the
      web-server account; nothing is world-writable.
- [ ] The database uses a unique least-privilege account, and no credentials or
      real user data are committed to Git.
- [ ] The admin password is unique and strong; additional admin accounts,
      admin IP restrictions, and two-factor authentication have been reviewed.
- [ ] Session cookies are inspected over HTTPS and the reverse proxy forwards
      the original protocol safely.
- [ ] File-upload size, image/video types, storage limits, and moderation
      behavior have been tested with valid and invalid files.
- [ ] A private vulnerability-reporting contact is monitored.

## Brand and first impression

- [ ] Site name, logo, favicon, colors, homepage headline, metadata, and default
      images match the business.
- [ ] Placeholder copy, sample accounts, generated profiles, test media, and
      test payments are removed or clearly isolated.
- [ ] If seeding sample profiles, choose the local FakerPHP generator (up to
      100 profiles per request) or RandomUser.me (up to 25 per request). The
      latter needs outbound HTTPS access. Keep sample accounts separate from
      real members.
- [ ] Mobile and desktop pages have been checked while signed out, signed in,
      and signed in as an administrator.
- [ ] Registration, login, password reset, member search, messaging, report,
      block, account deletion, and logout all complete without an error page.
- [ ] Disabled or unconfigured modules do not appear in navigation.

## Legal and privacy

- [ ] Terms, Privacy, Cookie, Acceptable Use, Safety, Refund, and Contact pages
      identify the actual operator and jurisdiction.
- [ ] The privacy notice explains collected profile data, location, media,
      cookies, analytics, payments, retention, processors, and user rights.
- [ ] Consent and age/eligibility flows match the launch countries and niche.
- [ ] GDPR/UK GDPR or other applicable access, correction, export, objection,
      and deletion requests have an owned process and response contact.
- [ ] Cookie consent and analytics behavior have been tested before consent
      where local law requires it.
- [ ] Copyright/reporting, law-enforcement, and emergency escalation processes
      are documented for the operating team.

This is an operational checklist, not legal advice. Have qualified counsel
review obligations for the countries, age groups, content, and payment model
you serve.

### EU privacy checks before opening registration

- Replace the starter Privacy Policy in the page module in every supported
  language. Give the controller's identity, contact details and DPO contact
  where applicable. Test the published address from outside the site.
- For each purpose, including matching, moderation and marketing, explain the
  data involved, lawful basis, legitimate interests if relevant, required
  fields and consequences of withholding them, recipients, international
  transfers and safeguards, and retention period or criteria. Cover backups,
  profiling and significant automated decisions where applicable.
- Review dating preferences and inferred data that can reveal sexual orientation
  or sex life **before** collecting them. Establish an Article 9 condition
  alongside the Article 6 basis. If relying on explicit consent, record a
  separate, specific choice with an equally easy withdrawal path. Keep those
  fields and uses disabled until ready. Assess whether a DPIA is required.
- Keep Analytics API empty until the notice identifies the provider, purpose,
  data, cookie lifetimes and withdrawal process. Test in a fresh browser,
  reject, allow, then reject again. Check network requests and stored cookies
  on the next page each time. Configure provider cleanup and consent records.
  Review ads, embeds, custom scripts and plugins separately.
- Rehearse an access and erasure request, including messages, media and service
  providers. Verify identity proportionately, protect other members' data and
  track the response deadline (normally one month). Explain any exceptions
  and how to complain to a supervisory authority. Test marketing opt-out.

See the [GDPR, especially Articles 5–9, 12–22, 25 and 35](https://eur-lex.europa.eu/eli/reg/2016/679/oj/eng)
and [ePrivacy Directive, Article 5(3)](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:02002L0058-20091219)
as implemented in your launch countries.

## Trust, moderation, and anti-abuse

- [ ] Member activation, profile approval, photo moderation, report queues, and
      moderator permissions are configured and tested.
- [ ] With two test accounts, report a received private message from the inbox.
      Confirm that the selected message and reason appear under Reports.
- [ ] At least two people know how to respond to harassment, impersonation,
      scams, minors, non-consensual imagery, and credible safety threats.
- [ ] Registration throttling, CAPTCHA, blocked usernames/emails/IPs/countries,
      duplicate-content checks, and login protection use intentional values.
- [ ] Fake/generated profiles are disabled or clearly disclosed and never
      presented as real people.
- [ ] Reports and moderation queues have owners, coverage hours, response
      targets, evidence retention, and an appeal route.
- [ ] A test moderator can suspend an account, remove media, preserve evidence,
      and restore a mistaken action.

## Email and deliverability

- [ ] SMTP is configured as `PH7_MAILER_DSN` in the PHP web-process environment,
      or the server/hosting sendmail relay works. No credential is stored in
      source control.
- [ ] pH7Builder's Email settings contain the correct sender, admin, feedback,
      and return address.
- [ ] SPF, DKIM, and DMARC pass for the production domain.
- [ ] Registration activation, password reset, moderation, billing, and admin
      notifications arrive at major mailbox providers and render correctly.
- [ ] Open **Member registrations** in the admin dashboard. The daily chart
      includes today. The weekly rows cover the last 14 complete days, ending
      yesterday. Check the date ranges in your site’s time zone.
- [ ] In **Registrations**, compare the member total with each gender row
      for today, the week starting Monday, this month, this year and all time.
      A couple counts as one account. If the chart shows **No signup date**,
      those members are already in the all-time total. Leave them out of dated
      comparisons. This row disappears when all members have a signup date.
- [ ] Check **Activity after signup** against the earlier signup week. On
      15 May, the report counts accounts created from 1 to 7 May whose latest
      activity falls between midnight on 8 May and the report time on 15 May.
      An open tab can update that timestamp. A low count is a reason to check
      pending approvals and test a first message and reply. Imports, test
      accounts, deleted profiles and missing activity dates affect the count.
- [ ] With Mail enabled, open **Check first-week messages and replies** under
      **Activity after signup**. For the same earlier signup group, count how
      many accounts sent a member message and how many received a later
      message from a person they contacted. For someone who joined at 9 am on
      1 May, both events must fall before 9 am on 8 May. Each sender counts
      once, even after several exchanges.
- [ ] If nobody wrote, check discovery and the starting plan with a test
      account. If members wrote and heard nothing back, test inbox delivery
      and the reply path with two accounts you control. A different subject
      can count. Deleted records, test accounts and imports can
      change the counts. The report uses local totals and skips messages marked
      for deletion. It reads no subjects or message bodies.

- [ ] On a fresh install, check **Registrations → Administrators** before
      adding another admin. The first account should count once on its signup
      date, even when the server and site use different time zones.
- [ ] Check **Pending account activation** for each signup week. A week appears
      only if members still need to confirm their email, verify their phone or
      receive admin approval. Banned accounts are excluded. Someone approved on
      day nine disappears from the count, so you cannot use it to measure how
      many people activated within seven days.
- [ ] Test a missing code or link with an account you control. For manual
      approvals, open **Review members** for each week. The list should include
      only members from that week who still need your approval. Return to the
      report after approval and check that the count dropped by one.
- [ ] Open **Revenue and reliability check** on the admin dashboard. It only
      appears when there is something to review. Under **Setting → General →
      Registration**, set **Dashboard approval reminder** to 1, 5, 10 or 25
      pending applications, or hide the reminder. The default is 1. Only manual
      approvals from the two reporting weeks count. This changes the reminder
      alone. Confirm the statistics and checkout warnings still work when paused.
- [ ] On a paid site, follow **Review upcoming expiries by plan**. Pick a plan
      and compare the next seven days with confirmed renewals and cancellations.
      Expiring access can include manual assignments. Record a payment only
      once its status and amount are confirmed by the provider.
- [ ] Bounces and abuse complaints go to monitored mailboxes.
- [ ] Unsubscribe behavior is tested for promotional/newsletter messages.

## Cron, backups, and operations

- [ ] All four documented cron URLs use HTTPS, a unique secret, and a monitored
      scheduler; the secret is not in source control.
- [ ] Birthday, blocked-IP, database-maintenance, and general jobs have each
      completed successfully at least once.
- [ ] Automated database, uploaded-media, and configuration backups are stored
      off-server, encrypted where appropriate, and retained by policy.
- [ ] A restore has been completed on a separate environment and its time was
      recorded.
- [ ] Disk, database, PHP-FPM, web-server, queue/cron, certificate, backup, and
      application-error monitoring alert a real person.
- [ ] A rollback plan and maintenance message are ready for the first release.

## Memberships and payments

Check the payment mode in **Admin → Launch readiness** before a test. The
dashboard counts local settings. A full bar cannot confirm delivery or access.
Use sandbox accounts on staging. A live checkout can charge real money.

- [ ] Join with a new test account before checkout. Check which plan the
      account gets. If a priced plan is intentional at signup, confirm the
      offer explains why members would pay. Otherwise choose the starting
      plan in **General Settings → Registration → Default Membership Group**.

- [ ] Every membership name, permission, price, currency, duration, renewal,
      cancellation, and refund statement matches what the checkout promises.
- [ ] Unused gateways are disabled and no example keys remain.
- [ ] Stripe stays disabled; the bundled legacy flow must be migrated
      to Checkout Sessions or Payment Intents before it is offered to members.
- [ ] 2Checkout stays disabled until its bundled legacy flow is migrated to the
      2Checkout API 6.0.
- [ ] Sandbox/test mode covers success, decline, cancellation, callback/webhook,
      duplicate notification, refund, and expired membership behavior.
- [ ] The PayPal IPN URL is reachable over public HTTPS and a repeated verified
      notification leaves one completed transaction and one membership update.
- [ ] Live keys are stored only in production and the intended gateway is
      explicitly switched to live mode.
- [ ] A low-value live purchase and refund have been reconciled against the
      gateway dashboard and the member's access.
- [ ] Tax, invoice/receipt, chargeback, and support responsibilities have named
      owners.

## Final go-live test

- [ ] Copy the public signup link from **Launch readiness**. Open it in a
      private browser window and create a member with a real external mailbox.
- [ ] Check the member activation step shown beside the link. For email, open
      the activation link from the test inbox. For manual review, approve the
      test account in Admin. For SMS, sign in and enter the code on your test
      phone. With immediate activation, try signing in directly. If the step
      differs from your plan, open **Registration** under the signup link and
      check **Account activation type for Members**.
- [ ] Complete the profile, upload media, search, block/report another test
      account and reset the password.
- [ ] With Mail enabled, compare the starting plan in **Launch readiness** with
      the access you promised. Use **Add User** for the second test account
      if registration limits prevent another signup. Check both plans and
      leave the signup limits in place.
- [ ] In separate sessions, send a message, open the other inbox, reply and
      read the reply as the original sender. If a plan limits messaging, check
      the restriction first. Test the exchange with eligible accounts on staging.
      Use sandbox mode for any test checkout.
- [ ] If the PWA module is enabled, open **Account → Edit Profile** on HTTPS
      as a member. When the browser offers **Install this app**, dismiss it and
      check that the page still works. In Safari on iPhone, expand **Add to
      Home Screen** for manual steps. Use a private device for the installation
      check. The site name and icon are visible to anyone using that device.
      Launch from the icon and confirm the installation hint is gone. Go offline,
      open a page, then reconnect and confirm the page loads again.
- [ ] Complete the expected free or paid membership journey.
- [ ] Delete the account and verify the documented retention/deletion outcome.
- [ ] Review browser console/network errors, application logs, email delivery,
      cron output, payment events, mobile layout, and accessibility basics.
- [ ] Remove all remaining test data, take a final backup, and record the
      deployed Git tag and rollback point.
