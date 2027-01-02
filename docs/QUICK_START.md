# Production Quick Start

This guide takes a prepared Linux server from a clean checkout to a working
pH7Builder site. It assumes PHP, MySQL, the web server, and DNS are already
available. Under those conditions, dependency installation and the guided
installer should take about 20–30 minutes. DNS propagation, TLS certificate
issuance, and mail-provider approval can take longer.

For a local evaluation instead, use the Docker procedure in the
[README](../README.md#local-evaluation-with-docker).

This guide covers pH7Builder 20.4.0. Read the
[release notes](RELEASE_NOTES_20.4.0.md) and [upgrade guide](UPGRADING.md)
before updating an existing installation.

## 1. Confirm the requirements

- PHP 8.3, 8.4, or 8.5. PHP 8.6 support awaits a compatible HTML Purifier release
  and verification of the complete application.
- MySQL 8.4 LTS is recommended for new installations. The release gate also
  exercises MySQL 9.7 LTS and the final MySQL 8.0.46 release for compatibility.
  [MySQL 8.0 reached end of life in April 2026](https://dev.mysql.com/doc/relnotes/mysql/8.0/en/);
  existing operators should plan an upgrade to 8.4 LTS. Other MySQL series and MariaDB are unverified.
- PHP extensions: cURL, DOM, EXIF, Fileinfo, GD with FreeType and WebP, hash,
  iconv, JSON, mbstring, OpenSSL, PDO MySQL, SimpleXML, XML, XMLWriter, ZIP,
  and zlib.
- nginx or Apache, URL rewriting, and HTTPS for production. Composer 2 is
  needed only when deploying from a source checkout.
- A working server/hosting sendmail transport, or SMTP credentials supplied as
  `PH7_MAILER_DSN` to the PHP web process.

Before buying hosting, confirm that you can run PHP from a private terminal
in the site folder. Even with the complete ZIP, you need this access to
[open the installer](#open-the-installer-for-a-new-site).

Check these values before downloading the application:

```console
php -v
php -m
mysql --version
php -r '$g=gd_info(); printf("upload=%s post=%s freetype=%s webp=%s\n", ini_get("upload_max_filesize"), ini_get("post_max_size"), !empty($g["FreeType Support"])?"yes":"no", !empty($g["WebP Support"])?"yes":"no");'
```

The browser installer repeats its PHP, extension, permission, MySQL-version,
and database checks before it writes the schema.

## 2. Download the verified release package

The versioned release ZIP includes locked production dependencies. Download
the archive and its checksum from the same GitHub release:

```console
sudo mkdir -p /var/www/ph7builder
sudo chown deploy:www-data /var/www/ph7builder
cd /tmp
curl -LO https://github.com/pH7Software/pH7-Social-Dating-CMS/releases/download/v20.4.0/pH7Builder-v20.4.0.zip
curl -LO https://github.com/pH7Software/pH7-Social-Dating-CMS/releases/download/v20.4.0/pH7Builder-v20.4.0.zip.sha256
sha256sum -c pH7Builder-v20.4.0.zip.sha256
unzip pH7Builder-v20.4.0.zip
cp -a pH7Builder-v20.4.0/. /var/www/ph7builder/
```

Run these commands as the `deploy` account, or replace that example account
with your normal non-root deployment user.

For a source checkout instead, clone the release tag, `v20.4.0`, and
run:

```console
git clone --branch v20.4.0 --depth 1 https://github.com/pH7Software/pH7-Social-Dating-CMS.git pH7Builder-v20.4.0
cd pH7Builder-v20.4.0
composer install --no-dev --prefer-dist --optimize-autoloader
```

As another verified path, Composer can create the project directly from the
tagged Packagist release. Run this from the parent of the intended deployment
directory:

```console
composer create-project ph7software/ph7builder:20.4.0 ph7builder --no-dev --prefer-dist
```

Softaculous and SourceForge also list pH7Builder, but their available archive
may lag behind the current GitHub and Packagist release. Confirm the exact
version before using either channel.

If Composer warns about running as root, stop and correct the directory owner
before continuing.

## 3. Create the MySQL database

Choose a unique password and keep it outside the repository. The following is
for a local MySQL server:

```sql
CREATE DATABASE ph7builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ph7builder'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';
GRANT ALL PRIVILEGES ON ph7builder.* TO 'ph7builder'@'localhost';
FLUSH PRIVILEGES;
```

Run it with an administrative MySQL account:

```console
sudo mysql
```

For a managed database, use its hostname, port, database name, TLS policy, and
credentials. Do not reuse the database administrator account in pH7Builder.

## 4. Set narrow filesystem permissions

The deployment account should own the source, and the PHP-FPM/Apache group
must write only the paths used for configuration and runtime data. This
Debian/Ubuntu example assumes deployment user `deploy` and web group
`www-data`; adapt both names to your server:

```console
sudo chown -R deploy:www-data /var/www/ph7builder
sudo find /var/www/ph7builder -type d -exec chmod 0755 {} +
sudo find /var/www/ph7builder -type f -exec chmod 0644 {} +
sudo chgrp www-data /var/www/ph7builder
sudo chmod 0775 /var/www/ph7builder
sudo chgrp www-data /var/www/ph7builder/_protected/app/configs
sudo chmod 0775 /var/www/ph7builder/_protected/app/configs
sudo chgrp -R www-data /var/www/ph7builder/_install/data/caches /var/www/ph7builder/_install/data/logs /var/www/ph7builder/_protected/data/cache /var/www/ph7builder/_protected/data/log /var/www/ph7builder/_protected/data/tmp /var/www/ph7builder/_protected/data/backup /var/www/ph7builder/data /var/www/ph7builder/_repository/module
sudo chgrp -R www-data /var/www/ph7builder/_install
sudo find /var/www/ph7builder/_install/data/caches /var/www/ph7builder/_install/data/logs /var/www/ph7builder/_protected/data/cache /var/www/ph7builder/_protected/data/log /var/www/ph7builder/_protected/data/tmp /var/www/ph7builder/_protected/data/backup /var/www/ph7builder/data /var/www/ph7builder/_repository/module -type d -exec chmod 0775 {} +
sudo find /var/www/ph7builder/_install/data/caches /var/www/ph7builder/_install/data/logs /var/www/ph7builder/_protected/data/cache /var/www/ph7builder/_protected/data/log /var/www/ph7builder/_protected/data/tmp /var/www/ph7builder/_protected/data/backup /var/www/ph7builder/data /var/www/ph7builder/_repository/module -type f -exec chmod 0664 {} +
sudo find /var/www/ph7builder/_install -type d -exec chmod 0775 {} +
sudo chmod 2775 /var/www/ph7builder/_install/data/caches
sudo find /var/www/ph7builder/_protected/app/configs/banned /var/www/ph7builder/_protected/app/configs/suggestions -type f -name '*.txt' -exec chmod 0660 {} +
sudo find /var/www/ph7builder/_protected/app/configs/routes -type f -name '*.xml' -exec chmod 0660 {} +
sudo find /var/www/ph7builder/_protected/app/system/global/views/base/tpl/mail /var/www/ph7builder/_protected/app/system/modules/page/views/base -type f -name '*.tpl' -exec chmod 0660 {} +
sudo find /var/www/ph7builder/templates/themes -type f \( -name '*.tpl' -o -name '*.css' -o -name '*.js' \) -exec chmod 0660 {} +
sudo chgrp www-data /var/www/ph7builder/_protected/app/system/modules/affiliate/config/config.ini /var/www/ph7builder/_protected/app/system/modules/payment/config/config.ini /var/www/ph7builder/_protected/app/system/modules/sms-verification/config/config.ini /var/www/ph7builder/_protected/app/system/modules/video/config/config.ini
sudo chmod 0660 /var/www/ph7builder/_protected/app/system/modules/affiliate/config/config.ini /var/www/ph7builder/_protected/app/system/modules/payment/config/config.ini /var/www/ph7builder/_protected/app/system/modules/sms-verification/config/config.ini /var/www/ph7builder/_protected/app/system/modules/video/config/config.ini
```

Do not use `chmod 777`. The installer temporarily needs group write access to
the application root and `_protected/app/configs` so it can create
`_constants.php` and atomically install `config.ini`; remove that directory
access during the lockdown step below.

## 5. Configure the canonical host, HTTPS, and web server

### nginx

Start from the tracked [`nginx.conf`](../nginx.conf). Replace its example
domain, document root, log paths, and PHP-FPM socket. Keep every protected-path
rule, reject unknown hostnames, and allow only `/index.php` and
`/_install/index.php` to execute.

```console
sudo nginx -t
sudo systemctl reload nginx
```

### Apache

Enable URL rewriting, make the site root the document root, and allow the
tracked `.htaccess` rules for that directory:

```console
sudo a2enmod rewrite headers
sudo apachectl configtest
sudo systemctl reload apache2
```

The tracked nginx examples accept requests up to 50 MB, while the fresh video
setting is 45 MB. Set PHP-FPM `upload_max_filesize` to at least `50M` and
`post_max_size` slightly higher (for example `52M`), then restart PHP-FPM.
If you choose another limit, keep the web server, PHP, and Admin video setting
consistent and test both an accepted file and an oversized rejection.

Set the virtual host's canonical `ServerName`/`server_name`, point DNS to the
server, and issue the TLS certificate **before** installation. For example,
after the nginx HTTP virtual host resolves correctly:

```console
sudo certbot --nginx -d example.com -d www.example.com
```

The installer persists its canonical scheme, hostname, optional port, and
protected-directory path in `_constants.php`. The safest path is therefore to
install once on the final HTTPS hostname.

When PHP runs behind a trusted reverse proxy, set the external authority in the
PHP-FPM environment before installing:

```ini
env[PH7_CANONICAL_HOST] = "example.com"
env[PH7_TRUST_PROXY_HEADERS] = "1"
env[PH7_TRUSTED_PROXIES] = "127.0.0.1,10.0.0.2"
```

Enable `PH7_TRUST_PROXY_HEADERS` only when the proxy removes client-supplied
forwarded headers and writes its own. Set `PH7_TRUSTED_PROXIES` to the exact
comma-separated IP addresses of the proxies that connect directly to PHP; the
example addresses must be replaced with the actual proxy addresses. CIDR ranges
are not supported. Include the external port in `PH7_CANONICAL_HOST` when it is
non-standard. Direct nginx/Apache deployments normally need neither proxy
variable.

### Open the installer for a new site

In a private terminal, run the following as the deployment user. Save the
token in a password manager until setup finishes. The command prints it once.

```console
cd /var/www/ph7builder
php _install/create-install-token.php
```

If you see **An installer token already exists**, use your saved token to
resume. If you lost it during a fresh installation, run
`php _install/create-install-token.php --rotate` from the same directory.
This replaces the old token. Reload the installer and enter the new one.

The generator stores only a one-way hash and makes it readable by the web
server. If an existing v18.6.1 deployment still reports that installer access
is locked after the command succeeds, repair that hash file and reload:

```console
chmod 0644 _install/data/caches/install-token.hash
```

Open `https://example.com/_install/`, enter that token, and complete every step.
The installer records non-secret progress so the same token can resume after a
browser close or session expiry. Use the MySQL
credentials from step 3. Leave the FFmpeg path blank unless a real executable
is installed and the video module will process local uploads.

### If the homepage or admin page fails to open

Keep the files and database together. Back up both before changing the installation.
Keep the installer offline on an existing site. A fresh setup needs a separate empty database.

1. **Before the first setup screen**, check the web server and PHP logs at the
   time of the failed request. Confirm the PHP version used by your website
   and that the complete release reached the server. With a source checkout,
   finish [dependency installation](#2-download-the-verified-release-package)
   before opening the installer.
2. **After setup or a move**, check that the web process can read the site's
   original `_constants.php` in the public root. Restore a missing file from
   the same site's backup. Verify the protected folder location there and
   check that PHP can read `app/Bootstrap.php` and `app/configs/config.ini`
   inside it.
3. Complete [step 6](#6-lock-the-installation-down) and run its health report.
   The report uses the command-line PHP account. Ask your host to confirm
   the website has read access too. Keep logs and configuration files private.

## 6. Lock the installation down

On the final screen, save the admin URL and choose **Remove the installer**.
Confirm that the `_install` folder is gone and remove temporary root write access:

```console
test ! -d /var/www/ph7builder/_install
sudo chmod 0755 /var/www/ph7builder
sudo chmod 0755 /var/www/ph7builder/_protected/app/configs
sudo chown deploy:www-data /var/www/ph7builder/_constants.php
sudo chmod 0640 /var/www/ph7builder/_constants.php
sudo chown deploy:www-data /var/www/ph7builder/_protected/app/configs/config.ini
sudo chmod 0660 /var/www/ph7builder/_protected/app/configs/config.ini
sudo chmod 0660 /var/www/ph7builder/_protected/app/system/modules/affiliate/config/config.ini /var/www/ph7builder/_protected/app/system/modules/payment/config/config.ini /var/www/ph7builder/_protected/app/system/modules/sms-verification/config/config.ini /var/www/ph7builder/_protected/app/system/modules/video/config/config.ini
```

Only the explicitly listed configuration and editor target files remain
group-writable because their admin screens update them. Their directories stay
read-only to the web process after installation. Executable configuration PHP
files remain `0644`; `_constants.php` remains readable but not writable by the
web-server group.

If automatic removal fails, delete only the exact
`/var/www/ph7builder/_install` directory after confirming installation
completed and the path is correct. Do not leave the installer web-accessible.

Keep production error display disabled. Application logs belong under
`_protected/data/log/`, outside direct web access.

Run the packaged read-only health report after locking down the installer and
again after configuration changes:

```console
php _tools/cli/ph7cms health:report
```

Resolve failed compatibility, schema, permission, installer, cron, and
production-mode checks before launch. A passing report does not prove external
email delivery, scheduler execution, backups, or payment providers; complete
the checks below and the [launch checklist](LAUNCH_CHECKLIST.md).

### If admin sign-in keeps looping

Open the admin URL you saved during installation in a private window.
Allow cookies for your site. Sign in, open **Settings → General** and reload.
If you can still see your settings, the session carried over to the next page.
Sign out when you finish.

If you return to the sign-in form, follow the matching step below.

1. **An error on the form.** Check the admin email, username and password
   you chose during setup. Complete any CAPTCHA or second sign-in step.
   If the site shows a waiting period, let it expire before trying again.
2. **A different hostname, protocol or port.** Check the
   [public site address](#5-configure-the-canonical-host-https-and-web-server)
   and any redirects. After a move,
   [check the saved address](#10-move-an-evaluation-installation-to-production).
   By default, the browser keeps separate cookies for `example.com` and
   `www.example.com`.
3. **The same address with no error.** Ask your host this question:
   “Can the PHP process serving this site save a session and read it on the
   next request?” For file sessions, have them check `session.save_path`,
   write permissions and free space. If traffic goes to several servers,
   check that each one can read the session.

Repeat the settings check after any fix. If you still need help,
[ask in Discussions](https://github.com/pH7Software/pH7-Social-Dating-CMS/discussions).
Include the pH7Builder version, PHP version used by the website, hosting type
and the step that failed. Keep your admin URL, passwords, cookies and raw
logs private.

## 7. Configure cron

In Admin → Settings → Automation, replace the default cron secret with a long,
random value. Store it only in the server scheduler, then add the four jobs
below with your real HTTPS domain and URL-encoded secret:

```cron
5 2 * * * curl --fail --silent --show-error 'https://example.com/asset/cron/24h/Birthday/?secret_word=REPLACE_WITH_CRON_SECRET'
15 2 */4 * * curl --fail --silent --show-error 'https://example.com/asset/cron/96h/BannedIp/?secret_word=REPLACE_WITH_CRON_SECRET'
25 2 */4 * * curl --fail --silent --show-error 'https://example.com/asset/cron/96h/Database/?secret_word=REPLACE_WITH_CRON_SECRET'
35 2 */4 * * curl --fail --silent --show-error 'https://example.com/asset/cron/96h/General/?secret_word=REPLACE_WITH_CRON_SECRET'
```

After installation or upgrade, let each job run once. Open **Admin → Launch
readiness** to check when each job started and whether it reached the end.
If a finish is missing, check whether the job is still running and review the
logs before retrying. You can also [monitor completion from the command
line](../_tools/cli/README.md#check-that-jobs-reached-the-end). If you enabled
scheduled local database backups with
`option=backup`, [verify the resulting archive](../_tools/cli/README.md#verify-the-scheduled-database-archive)
after the job finishes.

The URL declares and enforces the minimum interval. Because calendar day
fields reset each month, an early `*/4` call can receive “already executed”;
the job will not run twice. Monitor cron output and application logs rather
than discarding errors.

The Database job runs maintenance by default. To save a local SQL archive
before maintenance, append `&option=backup` inside the quotes on the existing
Database line. Both modes share the same 96-hour interval. Check for a new
`Periodic-database-update.<date>.sql.gz` in Backup Manager and monitor free
space as dated files accumulate. A failed save returns HTTP 500. Check the
backup folder permissions and disk space. The 96-hour delay starts when the
job starts, even on failure. Use Backup Manager for an immediate manual copy.

## 8. Configure mail delivery

Admin → Settings → Email sets the sender name, admin address, feedback address,
and return address. It does **not** store an SMTP hostname, username, or
password.

For SMTP, set `PH7_MAILER_DSN` in the PHP web process environment. Use the DSN
given by the mail provider, with the username and password percent-encoded when
they contain reserved URL characters. Typical shapes are:

```text
smtp://SMTP_USER:SMTP_PASSWORD@smtp.example.com:587
smtps://SMTP_USER:SMTP_PASSWORD@smtp.example.com:465
```

For PHP-FPM, add the variable to the site pool configuration, not to source
control. A Debian/Ubuntu pool entry looks like this:

```ini
env[PH7_MAILER_DSN] = "smtp://SMTP_USER:SMTP_PASSWORD@smtp.example.com:587"
```

Reload the actual PHP-FPM service after changing its pool configuration; for
example, when the service is PHP 8.3:

```console
sudo systemctl reload php8.3-fpm
```

On shared hosting, ask the host to set `PH7_MAILER_DSN` for the site's PHP web
process or use its supported environment-variable panel. A shell `export`
does not configure PHP-FPM, and pH7Builder does not automatically load a `.env`
file. Do not put SMTP passwords in public files or support posts. If the host
cannot expose this variable, ask whether it provides a working local mail
transport before choosing the fallback below.

If `PH7_MAILER_DSN` is present but invalid or the SMTP connection fails,
pH7Builder records a transport error and does not silently send through another
transport. Correct the DSN or provider access before launch.

When `PH7_MAILER_DSN` is unset, pH7Builder uses the server/hosting sendmail
transport and can fall back to PHP `mail()`. Confirm that a local transport
exists:

```console
command -v sendmail
```

If you use this path, a direct sendmail test is:

```console
printf 'From: noreply@example.com\nTo: you@example.com\nSubject: pH7Builder mail test\n\nMail transport test.\n' | /usr/sbin/sendmail -t
```

### Check mail before opening signup

Open **Launch readiness** from your admin dashboard and find **Email
transport**. If scheduled messages behave differently, compare the result
with `php _tools/cli/ph7cms health:report`. Web and command-line PHP can use
different settings.

- **Needs attention** — fix an invalid `PH7_MAILER_DSN` in the affected PHP
  process. Check the provider, URL format and installed mailer support. A bad
  override disables the local fallback.
- **Warning** — a test transport such as `null://null` discards messages.
  Remove it before launch. If the report cannot verify the local command,
  check the executable in PHP’s `sendmail_path` on the affected host. PHP can
  list a default path even when the program is missing. Relative commands,
  quoted paths and wrappers may need manual verification.
- **Passed** — the configured transport loaded or PHP lists an executable file
  at the start of the local mail command.
  The report sends nothing and cannot confirm inbox delivery.

Whichever transport you choose, enable email activation temporarily, register
a test member, and verify delivery, links, SPF, DKIM, DMARC, and spam-folder
placement. A successful SMTP response or `sendmail` exit status alone does not
prove inbox delivery.

## 9. Configure the business basics

1. Admin → Settings → General: site name, theme, homepage behavior, language,
   registration, security, spam, and moderation defaults.
   Set **Welcome page background** to **Photo**, **Video** or **Theme default**.
   New sites start with a still photo and show up to six member profiles.
   Upgrades keep the saved background, profile count and visitor copy.
   A published Design Studio cover takes priority over the built-in media.
   Under **Visitor headings**, edit the homepage headline, slogan and signup
   headings and member login and signup button labels for the language shown.
   Use up to 16 characters for login and 36 for signup, for example “Join the
   photo club”. Clear an optional override to restore the
   translated default. A blank promotional heading restores the localised
   location text. Personal invitations keep their own greeting.
   In **Customisation**, leave **Primary buttons** on **Use theme colors**
   to keep the original gradient. Choose **Use custom colors** to set the
   background, text and hover background for login, signup and other primary
   buttons. Check the text against both backgrounds before saving. Switch back
   to **Use theme colors** to restore just the buttons. **Reset Colors** clears
   the original colour overrides. To try a full palette, open
   [Smart Design Studio](SMART_DESIGN_STUDIO.md) from Settings. Use the theme
   layout and leave extra sections unchecked to keep the homepage familiar.
2. Admin → Settings → Meta Tags/Homepage Texts: replace every placeholder with
   the actual brand and proposition.
3. Admin → Billing → Memberships List: verify the free and paid groups,
   permissions, prices, currencies, and expiry periods.
4. Admin → Billing → Gateways Configuration: keep unused gateways disabled,
   enter sandbox/test credentials first, and never commit credentials.
   Stripe is intentionally unavailable because its bundled legacy
   flow is not SCA-ready; use another supported gateway until Stripe is
   migrated to Checkout Sessions or Payment Intents.
   The bundled 2Checkout flow is also unavailable until it is migrated to the
   2Checkout API 6.0.
5. Complete one test purchase end to end before replacing sandbox credentials
   with live credentials.
   For PayPal, keep the generated `/payment/main/notify/paypal` HTTPS callback
   publicly reachable: pH7Builder supplies it as `notify_url`, verifies the IPN
   with PayPal, and fulfills the persisted checkout exactly once. Confirm that
   a duplicate sandbox IPN does not grant or commission the membership twice.
6. Admin → Tools → Backup Manager: save a backup and test its restore
   on an isolated installation. Saving the same format twice on the same day
   replaces that day's manual copy. Keep independent off-server backups.

## 10. Move an evaluation installation to production

Installing directly on the final HTTPS host is safer. If an evaluation copy
must move, copy the files and database together, then edit only the generated
`_constants.php` values for the protocol, domain (including any non-standard
port), and protected absolute path. Never restore the old request-derived Host
logic. For example, the resulting values should describe the real deployment:

```php
$sUrlProtocol = 'https://';
$sDomain = 'example.com';
$sProtectedPath = '/var/www/ph7builder/_protected/';
```

After the move, make `_constants.php` read-only to the web process, clear caches
in Admin → Tools → Caches, and test redirects, cookies, password-reset and
activation links, uploads, email, and payment callbacks.

Cookies are host-only by default. Only sites that deliberately share login
state across subdomains should set a validated parent domain such as
`PH7_COOKIE_DOMAIN=example.com` in the PHP-FPM environment. Do not set this for
a single-host site.

Finally, run the complete [Launch Checklist](LAUNCH_CHECKLIST.md) before
accepting real registrations or payments.


## Troubleshoot a blank page, loading screen, or HTTP 500

A successful Softaculous installation does not verify that the website can run
with the domain's current PHP settings. Before inviting members, open the public
homepage, register a test member and sign in to the admin panel.

If the site does not load:

1. Record the installed pH7Builder version shown by your installer and the PHP
   version selected **for that domain** in cPanel or your hosting panel. A
   terminal's `php -v` can describe a different PHP installation. Check the
   requirements for your installed release before changing PHP versions.
2. If pH7Builder lists missing extensions, ask your host to enable those exact
   extensions for the domain's selected PHP version. Changing PHP versions can
   change the enabled extensions. Reload the page after the change.
3. For HTTP 500 or a blank page, reload once and ask your host for the matching
   PHP and web-server error-log entry at that time. cPanel often exposes these
   under **Metrics → Errors**; PHP-FPM logs may require the host's assistance.
   Keep public error display disabled. Do not send passwords, database
   credentials, access tokens, or unredacted logs in a public issue.
4. For a persistent loading indicator, open the browser's Developer Tools,
   reload, and record the first Console error and any failed Network request's
   URL and status. A loading indicator alone does not identify the cause.
5. If installation stops while creating `smarty_compile` directories, ask your
   host to check ownership and write/traverse permissions for the PHP web-server
   user under `_install/data/caches`, along with free disk space, storage quota
   and free inodes (file-count limits). The installer tests subdirectory and file
   creation before rendering templates. Do not use `chmod 777` or remove
   protected-directory rules. For a Softaculous progress bar stuck at 95%, ask
   your host for its installer log too; the percentage alone is not a diagnosis.
6. Keep the shipped `.htaccess` in place on Apache: it contains routing and
   protected-directory rules. Ask your host to check URL rewriting, allowed
   directives, and the error log. For nginx, use the supplied routing and
   protected-path configuration.

Do not delete the database or reinstall to diagnose a loading error. Back up
files and the database before an upgrade or configuration change. For help,
include the installed version, domain's PHP version, hosting/web-server type,
steps to reproduce, and a redacted error excerpt in a
[setup discussion](https://github.com/pH7Software/pH7-Social-Dating-CMS/discussions).
