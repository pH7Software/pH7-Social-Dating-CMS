# Upgrading pH7Builder

Automatic in-place upgrades are currently unavailable. Upgrade a staging copy
manually, verify it, and only then repeat the reviewed procedure in production.

## Privacy notice and analytics

Back up your customised page templates. Merge the starter notice changes into
your own policy after reviewing the [launch checklist](LAUNCH_CHECKLIST.md#eu-privacy-checks-before-opening-registration).
Remove any language that treats browsing as consent. Check the signup links
and your privacy contact before reopening registration.

Built-in themes now withhold the Analytics API snippet until the visitor opts
in, even when the cookie information setting is off. A changed snippet needs a
fresh opt-in. Rejection persists across snippet changes. The first-party
preference lasts up to 180 days. Clear compiled templates and purge
shared page caches during the upgrade. Never share personalised HTML across
visitors. Custom layouts need both the standard analytics output and the
cookie-settings include from the base layout. Remove duplicate tracking tags.
The setting does not control other scripts, remove existing provider cookies
or erase previously collected data. Check those integrations separately.

## Updating an optional module

Back up the files and database together. Restore that backup to a private
staging site. Check the author’s update instructions and the supported core,
PHP and database versions for the exact ZIP.

**Keep the installed module in place when preparing an update.** Clicking
**Uninstall** can delete saved events, reservations and other module data.

If Module Manager lists the same folder twice, leave the live copy in
`_protected/app/modules/` alone. Compare both copies with your backups.
Move only the extra copy out of `_repository/module/` to a private folder
outside the web root. Reload Modules to confirm that only one copy is listed.
You can now follow the update instructions.

On staging, follow the module’s update steps and clear the application
and template caches. Test an existing member’s saved data and a new action.
For example, check that a booked event keeps its attendees and seat limit.
Rehearse rollback before repeating the procedure in production.

## 21.0.0 from 20.3.0 or 20.2.0

Stage this upgrade on an isolated copy. Keep the entire current deployment
and its database dump together. Verify that you can restore both before
replacing any files. The SQL schema stays at `1.6.7`. Do not replay the
19.4.0 migration on either 20.x database. Follow the intermediate instructions
below first for older sites.

1. Record active modules, profile and message totals, paid access end dates,
   transaction counts by currency, current theme, Studio selection, and cron
   configuration. Disable outbound mail, scheduled sends and live payment
   processing on staging. Use synthetic or anonymised records for tests.
2. Unpack the dependency-inclusive build in a separate directory. Remove
   `_install/` and keep private directories inaccessible. Restore persistent
   data, uploads, locale overrides, custom modules and themes from the same
   backup. Reapply local core changes selectively.
3. Restore both files below **before opening the homepage**. The installer
   creates them for each site, so the release ZIP omits them.

   - `_constants.php` in the site root. Set the staging domain and protocol.
     Check that `$sProtectedPath` points to the staging copy of `_protected/`
     and PHP can read `app/Bootstrap.php` there. If the original directory
     still exists, the new site can silently load the old code.
   - `_protected/app/configs/config.ini` in the restored protected directory.
     Verify the host, port, database name, credentials and table prefix against
     the staging database.

4. Clear compiled templates and application caches. Compare the recorded
   values and check registration, sign-in, mail, media, private messages,
   profile visibility, moderation, member access and permission boundaries.
   Check extensions against their exact supported releases. Use only sandbox
   provider accounts for checkout and duplicate notification checks.
5. Rehearse restoring the old tree, member files and database into a second
   empty target. For the real cutover, pause writes, take a new matched
   backup and repeat verification before reopening. If a check fails, keep
   writes paused and restore that complete snapshot together.

See the [21.0.0 release notes](RELEASE_NOTES_21.0.0.md) for dependency
changes and release blockers.

### Theme navigation

Compare custom overrides with the bundled `top_menu.inc.tpl` before switching.
Use `data-bs-toggle` for first-level dropdowns and `data-bs-target` for
collapse buttons. Use `data-submenu` for nested toggles. Use `.show` for an
expanded navigation panel. Check opening, closing, keyboard access and
long lists on both a phone and a desktop.
Add `data-bs-no-jquery` to the body so jQuery UI keeps control of form buttons.
Review scripts that rely on retired plugins.

## Check PHP before changing hosts

Use PHP 8.3 through 8.5 while running 20.3.0. For the 21.0.0 staging copy,
use PHP 8.3 through 8.6 for both web requests and scheduled tasks. If you
switch to 8.6, restore the earlier PHP runtime before returning to 20.3.0.

On staging, save copies of formatted profiles and articles twice. Check long
posts, photos and internal links after each save. Link addresses can use
different HTML entities while pointing to the same destination. Check themes
that rely on CSS classes in saved posts. The sanitiser can remove those
classes. Keep the originals until you have compared the previews.

Review custom modules that call HTML Purifier directly. For rich text, use
`(new \PH7\Framework\Security\Validate\Purifier())->xssClean($sHtml)`.
Keep platform checks enabled.

For a source installation, run `composer check-platform-reqs --lock --no-dev`
from the project root using the same PHP version as your web server. Check the
installer separately with `composer --working-dir=_install check-platform-reqs --lock --no-dev`
when preparing a fresh installation.

## 20.3.0 from 20.2.x

The database schema stays at `1.6.7`. No SQL migration is required from 20.2.0.
Restore a complete backup on a private staging site first. Install the
[20.3.0 package](RELEASE_NOTES_20.3.0.md) there with `_install/` removed or blocked.

Before you open the homepage, check both files from the staging installation.
The ZIP leaves them out because the installer creates them for each site.

- `_constants.php` in the site root tells PHP where to find the protected directory.
  If you moved the site, check that `PH7_PATH_PROTECTED` points to the staging copy.
- `_protected/app/configs/config.ini` holds the site configuration. Verify that
  it uses the staging database before signing in.

Keep the uploaded files, custom theme and local module settings from the same
backup. Clear application and compiled template caches. If the homepage reports
a missing `_constants.php`, restore it from that backup and check PHP can read
it. Keep the installer disabled.

Check the signed-out homepage **before** opening Smart Design Studio. Compare
your translated headings, sign-in and signup buttons, and footer with the
original on a phone and a desktop. You can keep your current layout. Follow
the [staging design checks](SMART_DESIGN_STUDIO.md#keeping-a-customised-2020-homepage)
to try a draft and restore the previous design.

Review any overrides of the shared layout, visitor forms, profiles, mail,
discussion and membership views. Check activation, a first message and reply,
moderation and plan permissions using separate test accounts. Confirm support
for 20.3.0 with each optional module author before upgrading a site that depends
on that module. To roll back the upgrade, restore the matching application,
database and files together.

## 20.2.0 from 20.1.x

The database schema remains `1.6.7`. Back up the application, configuration,
uploaded files and database together and restore them on staging before
installing the complete [20.2.0 package](RELEASE_NOTES_20.2.0.md). Clear the
application and template caches. Keep the installer removed or blocked on
existing sites.

If you customise messaging, profile, comment or payment templates, compare
them with the new package. Verify independent member sessions, inbox and sent
message actions, reporting, comments and membership access. Check the
published compatibility of optional modules before updating production.

## 20.1.0 from 20.0.x

There is no database migration. The schema stays at `1.6.7`. Back up the
database, configuration, uploaded files and customisations together. Restore
that backup on staging before deploying the [20.1.0 package](RELEASE_NOTES_20.1.0.md).
Keep the installer blocked or removed on existing sites.

Clear the application and template caches. If you override the signup,
profile, HotOrNot or payment templates, compare them with the packaged versions.
Test signup, messaging and reporting with two accounts, then open **Launch
readiness** in the admin panel. If you sell memberships, verify a sandbox
purchase and the resulting access on staging.

API clients should read `status`, `profile_id` and `email` from a successful
member login. Additional request fields are no longer echoed in the response.

## 20.0.2 maintenance and security patch

pH7Builder 20.0.2 restores optional module installation and removal and updates
the installer to Smarty 5.9.1. There is no database migration from 20.0.1. The
schema remains `1.6.7`.

Deploy the complete [20.0.2 package](RELEASE_NOTES_20.0.2.md), preserve your
configuration and data, and clear application and template caches. Leave the
installer removed or blocked on an existing site. On staging, check that your
optional modules appear in the module manager and that their routes still work.

## 20.0.1 security patch

pH7Builder 20.0.1 updates Symfony Mailer and MIME to 7.4.24. The Mailer update
closes CVE-2026-133751 and CVE-2026-133755, which could allow a network attacker
to bypass mandatory TLS or inject a reply during a STARTTLS negotiation. There
is no database migration from 20.0.0 and the SQL schema remains `1.6.7`.

Deploy the complete 20.0.1 package, preserve configuration and user data,
remove or block the installer, and clear application, template, and browser/CDN
caches. Source deployments should install the updated lock file with
`composer install`.

## 20.0.0 major release

pH7Builder 20.0.0 supports PHP 8.3 through 8.5; 19.4.0 is the final PHP 8.2
compatible release. Use a supported PHP runtime before deploying 20.0.0. The
20.0.0 release bundled Smarty 5.9.0 for the installation wizard. Source
checkouts use the version pinned in `_install/composer.lock`. Site themes
continue to use PH7Tpl.

The profile generator now uses Xefi Faker and retains all 29 existing locale
choices. Member, affiliate, and subscriber profile generation remains
owner-controlled and can be enabled in production. The SQL schema advances to
`1.6.7` so existing installations can enable or disable the profile generator
and milestone celebration modules. The migration also widens the stored module
folder identifier to fit the milestone module's full name. Apply the idempotent
migration before deploying the v20 application files. The committed SQL uses
the default `ph7_` table prefix; installations with a custom prefix must use a
reviewed copy containing that exact prefix.

```console
mysql -u ph7builder -p ph7builder < _repository/upgrade/19.4.0-20.0.0/data/sql/MySQL/upgrade.sql
```

Replace the example database user and name, then verify that the `pH7Builder`
row in `ph7_modules` reports version `1.6.7`. See the
[20.0.0 release notes](RELEASE_NOTES_20.0.0.md).

Deploy the complete 20.0.0 package to a staging copy, preserve configuration
and user data, remove the installer on existing sites, and clear application,
template, and browser/CDN caches. Source deployments should run
`composer install` from the tagged tree. Before production, restore the actual
database, uploaded media, configuration, custom modules, themes, and language
packs into a separate environment and verify that restored copy. Follow the
[release restore rehearsal](RELEASE_PROCESS.md#restore-rehearsal); an untested
backup alone is not a recovery plan.

## 19.4.0 security and maintenance release

pH7Builder 19.4.0 restricts mail search to messages belonging to the signed-in
member, rejects malformed array input in scalar form validators, and trusts
forwarded client IP headers only when proxy-header trust is enabled and the
direct peer matches an explicitly configured proxy IP. The release keeps the
existing 1.6.6 schema and requires no database migration from 19.3.3.

Deploy the complete 19.4.0 package as described for 19.3.0 below, preserve
configuration and user data, remove the installer on existing sites, and clear
application, template and browser/CDN caches. Deployments behind a reverse
proxy must configure `PH7_TRUST_PROXY_HEADERS=1` and
`PH7_TRUSTED_PROXIES` with the exact comma-separated IP addresses of proxies
that connect directly to PHP. Ensure those proxies remove client-supplied
forwarded headers and set their own. CIDR ranges are not supported. See the
[Quick Start](QUICK_START.md#5-configure-the-canonical-host-https-and-web-server) for the PHP-FPM
environment example.

## 19.3.3 security and maintenance patch

pH7Builder 19.3.3 updates Symfony MIME to close CVE-2026-45070 and prevents
custom GeoIP databases from being installed with licence notices from a
different MaxMind release. The bundled 24 December 2019 GeoLite2 database and
its CC BY-SA 4.0 terms are unchanged. There is no database migration from
19.3.2.

Deploy the complete 19.3.3 package as described for 19.3.0 below, preserve
configuration and user data, remove the installer on existing sites, and clear
application, template and browser/CDN caches. No application configuration or
custom-theme changes are needed. Source checkouts should run `composer install`
from the tagged tree so the fixed dependency lock is applied.

## 19.3.2 patch release

pH7Builder 19.3.2 refreshes the README's project description and directs
production installation instructions to the Production Quick Start. There are
no runtime behavior, database schema, or dependency changes, and no database
migration is needed from 19.3.1.

If deploying the 19.3.2 package, follow the deployment procedure for 19.3.0
below, then clear application, template and browser/CDN caches. No application
configuration or custom-theme changes are needed.

## 19.3.1 patch release

pH7Builder 19.3.1 fixes form, comment and affiliate issues found while
verifying 19.3.0. PHP 8.2+, MySQL 8.0+, schema `1.6.6` and the locked Composer
dependencies are unchanged. No database migration is needed from 19.3.0.

Select, radio and checkbox values must now be among the options the form
rendered. Custom forms that add options in the browser with JavaScript must add
them on the server too. A failed submission's input and errors are shown once,
on the page the visitor returns to, so a page that renders the same form twice
shows them only in the first copy. Custom themes that override the newsletter
message mail template or the affiliate `login.inc.tpl` should apply the same
changes.

Deploy the complete 19.3.1 package as described for 19.3.0 below, then clear
application, template and browser/CDN caches. Test a failed and a successful
edit, a newsletter sent to a test subscriber and the affiliate pages while
signed in as a member. See the [19.3.1 release notes](RELEASE_NOTES_19.3.1.md).

## 19.3.0 security and maintenance release

pH7Builder 19.3.0 hardens form validation, password recovery, two-factor and SMS
sign-in, bundles MaxMind's last Creative Commons GeoLite2 build and fixes admin
and search errors. PHP 8.2+, MySQL 8.0+, schema `1.6.6` and the locked Composer
dependencies are unchanged. No database migration is needed from 19.2.0.

Bundled forms are now validated against their own ID. Previously, the submitted
form name chose which form's rules, including its CSRF check, were applied.
Custom modules that call `\PFBC\Form::isValid($_POST['submit_…'])` must pass
the form's literal ID instead, for example `\PFBC\Form::isValid('form_login')`.
Submitted values must be strings, or flat lists of strings for `name[]` fields;
any other shape fails validation. An expired form now shows the security-token
message instead of silently reloading. CAPTCHA answers are rejected unless the
CAPTCHA image generated a code in the same session.

Password reset links now open a form to choose a new password. They expire within
one hour, work once and become invalid after any password change. Passwords are
no longer generated or emailed. After deployment, request a new link: previously
issued reset links are intentionally rejected. Successful resets return to normal
sign-in, including any configured two-factor authentication. No schema change is
required; only a password-bound digest of the reset token is stored.

SMS activation now uses numeric, single-use codes valid for five minutes, with
five attempts per code. Requests in the same session are limited to one per minute
and five per 15 minutes. New installations use six digits; existing configurations
may retain a length from four to eight. Pending SMS verification sessions must
restart after deployment. Successful phone activation returns to the normal login
page, where account restrictions and two-factor authentication still apply.
Gateway failures leave no usable code; check the configured SMS provider if
delivery continues to fail.

No database migration is required. Deploy the matching application and framework
files together. A sign-in waiting for a two-factor code during deployment must
restart from the login page. New verification sessions expire after ten minutes
and are tied to their account type; completing verification clears them.

The two-factor setup page now offers an **authenticator setup-key backup**, not
a one-time recovery code. Previously downloaded six-digit files are temporary
codes and must not be relied on for recovery. While signed in, use **Back up
authenticator setup key** and keep the new file offline in a secure place. To
restore access, import the key into an authenticator app, then sign in normally
with your password and its current code. Never share this key: it can generate
your sign-in codes. No existing authenticator enrolment changes.

19.3.0 replaces the bundled 3 December 2019 GeoLite2 database with MaxMind's
last Creative Commons build (24 December 2019) and its original notices. The
data is still historical; this is not a current-location-data update. Preserve
any newer GeoLite2 database you maintain yourself.

In a Git checkout, `install geoip db` in `_tools/pH7.sh` verifies or restores the
pinned build without MaxMind credentials. Custom imports require PHP and
Composer dependencies for validation; archives must include their notice files.
Failed installations preserve the previous database and notices. See the
[GeoIP database instructions](../_protected/framework/Geo/Ip/update-geo-database-version.txt).

An unreadable or missing GeoIP file no longer interrupts ordinary login or
signup; PHP's error log records a restoration message. Configured country
restrictions still fail closed when the database is unavailable; the admin
panel remains accessible for recovery. Country and city suggestions remain
unavailable until the database is restored. Search location fields also keep
apostrophes and ampersands intact and allow owners and members to clear a filter.

Module Manager opens again, so modules can be installed and uninstalled, and
`/video/admin` now opens the YouTube API key settings. CSV member imports read
each member from its own row. Search and admin list pages no longer fail when a
request sends a list where a single value is expected. Custom code that asks
`get()` or `post()` for `Type::ARRAY` now receives an empty array for an absent
field, and an array sent for a scalar type becomes that type's empty value.

Back up and test a staging copy. Deploy the complete 19.3.0 package while
preserving local configuration, uploads, custom modules/themes, language packs
and credentials. Source deployments must run `composer install --no-dev
--prefer-dist --optimize-autoloader`. Do not rerun the installer on an existing
site; remove `_install` before reopening it. Clear application and browser/CDN
caches, then test signup, login, password reset, two-factor and SMS sign-in if
enabled, a CAPTCHA-protected form, Module Manager and a CSV import. Compare
custom overrides of the lost-password and two-factor setup templates with the
bundled versions. See the [19.3.0 release notes](RELEASE_NOTES_19.3.0.md).
Earlier installations must also follow the applicable guidance below.

## 19.2.0 dependency-maintenance release

pH7Builder 19.2.0 updates the locked PHP dependencies and adds offline SDK
compatibility checks. PHP 8.2+, MySQL 8.0+ and schema `1.6.6` are unchanged.
No database migration is needed from 19.1.0. Bootstrap, jQuery, jQuery UI and
the installer dependency are unchanged.

Before upgrading, check `php --ri maxminddb` using the PHP installation that
serves your site. If the optional compiled `ext-maxminddb` extension is present,
upgrade it to `>=1.14.0 <2.0.0`; older versions conflict with the updated reader.
The bundled pure-PHP reader does not require installing this extension.

The 19.2.0 reader update does not refresh its bundled GeoLite2 location data
(3 December 2019). The later 24 December build and credential-free restore
command described above ship in 19.3.0. The
[GeoIP database instructions](../_protected/framework/Geo/Ip/update-geo-database-version.txt)
explain how to restore data from a matching release package and why newer GeoLite
data cannot be bundled. Preserve any newer database you installed yourself when
replacing application files.

The base and premium footers now show a plain, versioned pH7Builder link to
GitHub instead of the site name and GeoLite2 line. The existing branding
visibility setting still applies. MaxMind attribution is on the Legal Notice
page and in `COPYRIGHT.md`; retain it when merging customised legal pages.

Back up and test a staging copy. Deploy the complete 19.2.0 package while
preserving local configuration, uploads, custom modules/themes, language packs
and credentials. Source deployments must run `composer install --no-dev
--prefer-dist --optimize-autoloader` from the new lock file. Do not run
`composer update` on the live site or reuse an older vendor directory. Do not
rerun the installer on an existing site; remove `_install` before reopening it.

Clear application and browser/CDN caches. Check signup, login, admin navigation,
email delivery, SMS, storage and a sandbox payment for the providers you use.
Custom Twilio integrations should review its upstream changes, including the
retired WhatsApp Senders v1 endpoints and changes to preview APIs; the bundled
SMS provider uses the 2010 Messages API, not those endpoints. See the
[19.2.0 release notes](RELEASE_NOTES_19.2.0.md) for dependency versions and sources.
Earlier installations must also follow the applicable guidance below.

## 19.1.0 maintenance release

pH7Builder 19.1.0 fixes member-login errors for invalid credentials, restores
nested admin menus, and improves dialog and tooltip contrast. It also avoids a
PHP deprecation when a profile has no birth date. PHP 8.2+ and MySQL 8.0+
requirements are unchanged. The SQL schema remains `1.6.6`; no database
migration is needed from 19.0.1.

Back up and upgrade a staging copy first. Deploy the complete tagged 19.1.0
package while preserving local configuration, uploads, custom modules/themes,
language packs, and credentials. The release ZIP includes production
dependencies; source deployments must run `composer install --no-dev
--prefer-dist --optimize-autoloader`. Do not rerun the installer on an existing
site; remove the deployed `_install` directory before reopening it.

Clear application caches in Admin → Tools → Caches, purge any CDN asset cache,
and refresh browser assets. Deploy PHP, CSS and JavaScript together. Test valid and invalid
member logins, signup, Stay signed in, and the nested Mod and Tools → Info menus
on desktop and mobile. Review custom overrides of login processing or shared
theme CSS, navigation templates and JavaScript. Earlier installations must also
follow the applicable guidance below.

## 19.0.1 patch release

pH7Builder 19.0.1 fixes form rendering, Ajax retries, age sliders, and recipient
and city autocomplete. PHP 8.2+ and MySQL 8.0+ requirements are unchanged. The
SQL schema remains `1.6.6`; no database migration is needed from 19.0.0.

Back up and upgrade a staging copy first. Deploy the complete tagged 19.0.1
package, preserving local configuration, uploads, custom modules and themes,
language packs, and gateway credentials. The release ZIP includes production
dependencies; source deployments must run `composer install --no-dev
--prefer-dist --optimize-autoloader` to install the updated locked Symfony
patches. Do not rerun the installer on an existing site; remove the deployed
`_install` directory before reopening it.

Clear application caches in Admin → Tools → Caches, purge any CDN asset cache,
and refresh browser assets. Deploy the PHP, CSS, and JavaScript files together.
Review custom themes that override the bundled form styles or password-toggle
markup. Test signup, login, agreement checkboxes, age sliders, Ajax form retry,
recipient suggestions, and city/state/postcode selection on desktop and mobile.
External SMTP, GeoNames, and payment services still require deployment-specific
checks. Sites older than 19.0.0 must also follow the applicable guidance below.

## 19.0.0 major release

pH7Builder 19.0.0 is a code-only security, compatibility, and usability release
over 18.6.2. The SQL schema remains `1.6.6`, so an installation already running
18.6.0, 18.6.1, or 18.6.2 needs no database migration. Deploy the tagged 19.0.0
package without overwriting local configuration, uploaded data, custom modules,
custom themes, language packs, or gateway credentials. Reinstall dependencies
from the committed lock file when deploying from source, clear application
caches, and complete the post-upgrade checks below before reopening the site.

Sites older than 18.6.0 must still apply every applicable intermediate migration
in order. In particular, an 18.5.1 database requires the reviewed
`18.5.1-18.6.0` migration before the 19.0.0 application is used.

This release tightens installer access, request authorization, output escaping,
template-path validation, and ownership checks. Do not restore older copies of
the changed application or framework files after deployment. Review custom
themes and modules for the same output-encoding and ownership boundaries before
re-enabling them.

## 18.6.2 patch release

pH7Builder 18.6.2 is a code-only security-hardening patch over 18.6.1. It does
not change the SQL schema, so an installation already running 18.6.0 or 18.6.1
needs no database migration. Deploy the 18.6.2 files without overwriting local
configuration, uploaded data, custom modules, custom themes, or gateway
credentials. Reinstall dependencies from the committed lock file when
deploying from source, clear application caches, and verify every installed
language before reopening the site.

Sites older than 18.6.0 must still follow every applicable intermediate path
below. In particular, an 18.5.1 database still requires the reviewed
`18.5.1-18.6.0` migration before the 18.6.2 application is used.

## 18.6.1 patch release

pH7Builder 18.6.1 is a code-only patch over 18.6.0. It does not change the SQL
schema, so an installation already running 18.6.0 needs no database migration.
Deploy the 18.6.1 files without overwriting local configuration, uploaded data,
custom modules, custom themes, or gateway credentials. Reinstall dependencies
from the committed lock file when deploying from source, clear application
caches, and test signup through login before reopening the site.

Sites older than 18.6.0 must still follow every applicable intermediate path
below. In particular, an 18.5.1 database still requires the reviewed
`18.5.1-18.6.0` migration before the 18.6.1 application is used.

## 18.6.0 compatibility change

pH7Builder 18.6.0 requires MySQL 8.0 or newer. Older MySQL versions and MariaDB
are unverified and unsupported for this release. Check before deploying code:

```sql
SELECT VERSION();
```

If the result is not MySQL 8.0+, stop. Migrate and test the database server
first, or remain on the current deployment. This requirement applies to
upgrades as well as fresh installations.

The stale PostgreSQL installer schema has been removed because this release has
no audited PostgreSQL installation or upgrade path. Existing PostgreSQL
deployments are uncertain and must not be upgraded with the MySQL migration.

## Before every upgrade

1. Read the release notes for the target and every intermediate version.
2. Put the site in maintenance mode.
3. Record the current Git tag, PHP version, MySQL version, database prefix,
   enabled modules, theme, cron entries, and payment mode.
4. Back up the database, `_constants.php`, `_protected/app/configs/`, `data/`,
   custom modules/themes, every locally edited module `config/config.ini`, and
   any other local changes. In particular, preserve payment, affiliate, SMS,
   and video service settings and credentials.
5. Restore those backups into a separate staging environment. An untested
   backup is not a rollback plan.

A MySQL backup example is:

```console
sudo install -d -m 0700 -o deploy -g deploy /var/backups/ph7builder
mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF --default-character-set=utf8mb4 -u ph7builder -p ph7builder > /var/backups/ph7builder/ph7builder-before-upgrade.sql
```

Replace the example account names as needed. Keep the dump outside the public
web root and protect it as production data. This application-only dump omits
server-wide GTID history so it can be restored to a separate database. For a
replication or point-in-time recovery backup, follow your MySQL server
administrator’s backup procedure.

## Direct 18.5.1 → 18.6.x path

1. Deploy the tagged 18.6.2 source without overwriting local configuration,
   uploads, custom modules, custom themes, or gateway credentials. Merge the
   safer payment defaults deliberately; do not replace a live payment config
   with the release template.
2. The versioned release ZIP already includes its locked production
   dependencies. If you deploy from the tagged source checkout instead, install
   them from the release root:

   ```console
   composer install --no-dev --prefer-dist --optimize-autoloader
   ```

3. Review
   `_repository/upgrade/18.5.1-18.6.0/data/sql/MySQL/upgrade.sql` before running
   it. The committed migration uses the default `ph7_` table prefix. If the
   installed configuration uses another prefix, create and review a copy with
   the exact installed prefix; do not run the default-prefix SQL unchanged.
4. For an installation that uses the default prefix, apply the migration once:

   ```console
   mysql -u ph7builder -p ph7builder < _repository/upgrade/18.5.1-18.6.0/data/sql/MySQL/upgrade.sql
   ```

   This migration creates the persisted, replay-protected payment transaction
   table required by the 18.6.0 PayPal IPN flow. Apply it before re-enabling
   PayPal, then start a new sandbox checkout; a checkout opened on 18.5.1 does
   not contain the new persisted reference and must not be reused.
   Stripe is fail-closed in 18.6.0 even when an existing config has it enabled.
   Keep it disabled until the legacy token/Charges flow is migrated to Stripe
   Checkout Sessions or Payment Intents.
   The bundled legacy 2Checkout flow is also fail-closed until it is migrated
   to the 2Checkout API 6.0.

5. Ensure the web virtual host has the exact canonical domain. On upgraded
   installations, `index.php` normalizes the legacy generated URL logic to
   `SERVER_NAME`. If the public hostname differs from that server value, set
   `PH7_CANONICAL_HOST=example.com` in the PHP web-process environment. Set
   `PH7_TRUST_PROXY_HEADERS=1` only behind a trusted proxy that strips incoming
   forwarded headers and supplies its own.
6. Cookies are host-only by default in 18.6.0. If the existing deployment
   intentionally shares authentication across subdomains, set the validated
   parent `PH7_COOKIE_DOMAIN=example.com` before rollout and test login/logout
   on every host. Otherwise remove any legacy parent-domain setting and clear
   old browser cookies during the maintenance window.
7. Reapply group-write access to the application config plus the payment,
   affiliate, SMS, and video module config files when those admin editors are
   used. If the built-in File/Page editors are used, grant group write only to
   their existing mail, static-page, theme, banned-list, suggestion-list, and
   route target files as shown in the [Quick Start](QUICK_START.md#4-set-narrow-filesystem-permissions).
   Keep their directories and executable configuration PHP read-only to PHP.
8. Remove the newly deployed installer tree before reopening the site:

   ```console
   sudo rm -rf -- /var/www/ph7builder/_install
   ```

   Replace the example document root first, then verify that exact `_install`
   path is absent. Do not run the command against a variable or broader path.
9. Clear application caches in Admin → Tools → Caches.
10. Confirm the site and admin panel report the deployed target version, then
    test signup, login, Notes, profile editing, uploads, password reset, email,
    cron, memberships, and payment callbacks.
11. Inspect application, PHP-FPM, and web-server logs before taking the site out
   of maintenance mode.

Metacafe is retired and is no longer accepted as a video provider. Replace any
existing Metacafe entries with a supported YouTube, Vimeo, or Dailymotion source
before reopening the site. There is no automatic content migration.

The bundled CKEditor 3 and TinyMCE 3 integrations are retired. Forum and custom
editor fields render as plain textareas in 18.6.0, and the existing
`wysiwygEditorForum` database setting is retained but ignored. Stored content is
unchanged. The legacy public editor assets have been removed; use a maintained
editor and preserve the server-side HTML sanitization if rich editing is needed.

Sites older than 18.5.1 must apply every documented intermediate migration in
order. Do not skip schema versions or run the 18.5.1 migration against an
unknown schema.

The former `setup:install` CLI path is disabled in 18.6.0 because it did not
provide the browser installer's validation and transactional safeguards. Fresh
installation is supported through `/_install/` after creating its out-of-band
access token with `php _install/create-install-token.php`.

## Rollback

If verification fails, keep the site closed, restore the previous application
files and database together, restore the previous dependency set, clear
caches, and confirm the recorded previous version. Do not combine old code
with a partially migrated database.

The maintained manual upgrade guide is also linked from the admin update
notice: <https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/docs/UPGRADING.md>.
