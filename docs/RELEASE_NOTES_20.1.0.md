# pH7Builder 20.1.0

16 December 2026

Try the site with two accounts before inviting your first members. The
[local Docker setup](https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/v20.1.0/README.md#local-evaluation-with-docker)
fills in the database settings. The admin **Launch readiness** page checks
the server and database, then walks you through signup, discovery, messaging,
reporting and recovery.

## What changed

- Signup shows the correct number of steps when a photo is required. Password
  managers can distinguish a new account from an existing login.
- Members can swipe a profile in HotOrNot or use the buttons and arrow keys.
  Swiping right opens a message draft. Nothing is sent automatically.
- Membership pages explain the one-time price and duration before checkout.
  A private calendar download records the expiry date without naming the site
  or the member. Admins can see whether checkout is in sandbox or live mode.
- Module Manager shows installation instructions and links to official extensions.
  Sample profile imports handle network failures and limit the batch size.
- Profile pages, browse links and maps handle special characters in locations.
  The login API returns only the authenticated member's ID, email and status.

## Upgrading

PHP 8.3 through 8.5 and MySQL 8.0 or newer remain supported. No database
migration is required from 20.0.x. Review the
[upgrade steps](https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/v20.1.0/docs/UPGRADING.md#2010-from-200x)
before deploying. For a new site, download the versioned ZIP and checksum
and follow the [Quick Start](https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/v20.1.0/docs/QUICK_START.md).
