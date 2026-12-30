# pH7Builder 21.0.0

Unpublished prerelease for staging only. Candidate review started 27 December 2026.
Use [the latest stable version](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases/latest)
until this release is published.

## Changes since 20.3.0

The installer has its own stylesheet. The application moves to Guzzle 8
and replaces HTML Purifier with Symfony HTML Sanitizer 7.4.

The built-in themes wait for visitors to allow optional analytics. Visitors
can change their choice in Cookie settings. Review custom layouts and clear
shared page caches using the [privacy upgrade steps](UPGRADING.md#privacy-notice-and-analytics).

See the [20.3.0 notes](RELEASE_NOTES_20.3.0.md)
for changes already available on the stable branch.

## Compatibility and upgrade

Test stored articles, formatting, relative links and media on a private copy. Check the
output before saving. Custom modules calling HTML Purifier directly need review.
Rich text over 1 MiB raises a length exception before saving. Check large posts.
The [release matrix](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/runs/52407009933)
passed on PHP 8.3 through 8.6, including installation from the ZIP on PHP 8.6
and MySQL 8.4. Keep PHP 8.3–8.5 available for a rollback to 20.3.0.

The built-in themes use Bootstrap 5.3. Custom themes must migrate collapse
and dropdown controls to the Bootstrap 5 data attributes. Check the
[theme upgrade notes](UPGRADING.md#theme-navigation) before switching.
The database target is MySQL 8.4 LTS. The matrix also exercises MySQL 8.0.46
for legacy deployments and 9.7 LTS. See the [release process](RELEASE_PROCESS.md)
for the exact publication requirements.

There is no SQL change from 20.3.0 or 20.2.0. Schema 1.6.7 stays in place. Follow the
[staging and rollback procedure](UPGRADING.md#2100-from-2030-or-2020) before touching
a live site. Check custom themes that replace the splash page, account menus,
manifest or checkout. Keep the site configuration, uploaded files, translations
and private modules. Restore the entire previous deployment on failure.

Review custom HTTP clients for Guzzle 8 compatibility. Stripe checkout
stays disabled. PHPUnit 12.5 is for development only. Recheck local tests
that configure logging in setup or pass unused provider arguments.
The MIT core remains self-hosted. No recurring entitlement is required.

## Verification and installation

Passing unit tests alone cannot authorise this release. Check the workflow on
the exact release commit for the installer, database restoration, application
journeys, browser checks and final package. Release-signoff evidence belongs
with the final published commit. A development dependency experiment is
excluded. See the [quick start](QUICK_START.md) for package and checksum
instructions after GitHub publication.
