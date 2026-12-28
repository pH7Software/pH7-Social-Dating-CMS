# pH7Builder 21.0.0

Unpublished prerelease for staging only. Candidate review started 27 December 2026.
Use [the latest stable version](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases/latest)
until this release is published.

## Changes since 20.2.0

- Chat keeps an unsent message available for retry until the server confirms
  sending. Members can install the web app from the footer when their browser
  offers installation.
- The [optional completion check](../_tools/cli/README.md) shows whether
  the latest scheduled run reached its last step. Allow each job to finish
  once after upgrading. Verify the actual backup or delivery separately.
  The upgrade rehearsal compares the restored database with its backup,
  including member plans, payment history, private messages and photo records.
- Edit the guest homepage and primary button colours in Smart Design Studio.
  Preview changes against your theme. The PWA manifest follows the site's
  branding. Preview your icon and cover before saving a draft. Edit visitor
  headings and sign-in and signup button labels by language in General Settings.
- Members see what happens to unused membership days before they pay.
  Administrators can [review the accounts behind each plan’s seven-day
  expiry count](PAYMENT_INTEGRATIONS.md#review-memberships-expiring-this-week),
  distinguish first-time buyers from repeat buyers and compare live PayPal
  receipts by currency. A reminder appears when checkout is live. Existing
  one-time purchases continue to use the installed provider settings.
- Registration depends less on profile photo loading. Long account menus stay
  reachable on small screens. Profile fields rendered as text avoid a favicon
  request. Launch checks help owners diagnose repeated admin sign-in prompts.
- Database backups keep the last complete server copy if saving a replacement
  fails. Batch comment deletion checks permissions together.
- This tree includes the security work merged after 20.2.0. Follow the
  project's [security process](../SECURITY.md) for verified public details.
  The translation reader now stops on invalid input without returning a
  value from a constructor. The profile generator can reuse its cached
  locale providers without a missing Composer file warning.
- Guest sign-in and registration share a column on desktop. The public
  footer spans the viewport on the splash and missing-page layouts.
  A missing page offers return actions. Account activation links now
  lead to the correct member or affiliate flow.
- The admin dashboard flags email setup problems before you invite members.
  [Launch readiness](LAUNCH_CHECKLIST.md) shows how to activate a test
  account and whether the starting plan allows messages. Verify email
  delivery and exchange a message between two eligible test accounts.
  Review pending approvals by signup week and see how many accounts from
  the earlier week showed later activity. An open tab can count as activity.
  In [the first-week report](LAUNCH_CHECKLIST.md), compare how many new
  members sent a message with how many heard back from someone they contacted.
  The report counts senders once and leaves message content private.
- Members with two-factor authentication use the interactive sign-in page.
  After upgrading, test a fresh sign-in and a return visit with Remember Me.
- Module Manager protects saved data when a duplicate module is staged.
- A site with an unreadable configuration now directs the owner to check
  their files and permissions. Keep the installer offline during recovery.

## Compatibility and upgrade

This trial replaces HTML Purifier with Symfony HTML Sanitizer 7.4. Test stored
articles, formatting, relative links and media on a private copy. Check the
output before saving. Custom modules calling HTML Purifier directly need review.
Rich text over 1 MiB raises a length exception before saving. Check large posts.
PHP 8.6 remains a candidate pending the full application and installer matrix.
Keep production on the supported PHP 8.3–8.5 range during evaluation.
Setup now loads its own stylesheet. Shared themes still use Bootstrap.
Bootstrap 3.4.1 needs a maintained replacement or supported fixes for
its [published advisories](https://github.com/advisories/GHSA-q58r-hwc8-rm9j).
Retest the installer and custom themes before approving any migration.
The database target is MySQL 8.4 LTS. The matrix also exercises MySQL 8.0.46
for legacy deployments and 9.7 LTS. See the [release process](RELEASE_PROCESS.md)
for the exact publication requirements.

There is no SQL change from 20.2.0. Schema 1.6.7 stays in place. Follow the
[staging and rollback procedure](UPGRADING.md#2100-from-2020) before touching
a live site. Check custom themes that replace the splash page, account menus,
manifest or checkout. Keep the site configuration, uploaded files, translations
and private modules. Restore the entire previous deployment on failure.

The production dependency locks change the HTTP client and Stripe SDK major
versions. Review custom callers before upgrading. The Stripe SDK does not
enable the disabled checkout. PHPUnit 12.5 is for development only. Recheck
local tests that configure logging in setup or pass unused provider arguments.
The MIT core remains self-hosted. No recurring entitlement is required.

## Verification and installation

Passing unit tests alone cannot authorise this release. Check the workflow on
the exact release commit for the installer, database restoration, application
journeys, browser checks and final package. Release-signoff evidence belongs
with the final published commit. A development dependency experiment is
excluded. See the [quick start](QUICK_START.md) for package and checksum
instructions after GitHub publication.
