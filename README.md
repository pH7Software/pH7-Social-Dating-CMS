# pH7Builder — Open-Source Dating Site & Social Network Builder in PHP

pH7Builder (formerly pH7CMS) is a self-hosted PHP application for dating sites, matchmaking communities and social networks. You can change the source code and choose where your members’ data lives.

## Start here

**First time?** [Run pH7Builder locally with Docker](#local-evaluation-with-docker).
Once the installer finishes, [try the site as a member and an administrator](#try-both-sides-of-your-community):
send a private message between two test accounts, then report a profile and find it in the admin queue.

- **Ready to host a public site?** [Install the stable release](#production) on your server.
- **Already running pH7Builder?** [Follow the upgrade guide](docs/UPGRADING.md) for your existing installation.
- **Want a look before installing?** [Browse the product gallery](#product-gallery).

[About me and why I built pH7Builder](#about-me)

## Why start with pH7Builder?

Say you’re building a dating site for people who love hiking. You probably want
to spend your time on what makes a good hiking match. You also need to decide
who can message whom, what happens when someone reports a profile and who
reviews it.

With pH7Builder, profiles, search, private messages, membership permissions
and the reports queue already work together. You can try that whole flow
before writing a line of PHP. Change the rules in the admin panel, then use
your favourite coding tools to build the parts that make your community yours.

Self-hosting means you’re responsible for updates, backups, email delivery
and moderation. [Try the member experience](#try-both-sides-of-your-community)
before you decide.

[![Tests](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/test.yml/badge.svg?branch=20.x)](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/test.yml)
[![PHPStan](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/phpstan.yml/badge.svg?branch=20.x)](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/phpstan.yml)
[![Composer](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/composer.yml/badge.svg?branch=20.x)](https://github.com/pH7Software/pH7-Social-Dating-CMS/actions/workflows/composer.yml)
[![PHP 8.3–8.5](https://img.shields.io/badge/PHP-8.3--8.5-777BB4?logo=php&logoColor=white)](composer.json)
[![MIT License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)
[![Latest release](https://img.shields.io/github/v/release/pH7Software/pH7-Social-Dating-CMS)](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases)

[Quick Start](docs/QUICK_START.md) ·
[Upgrade Guide](docs/UPGRADING.md) ·
[Data Migration](docs/DATA_MIGRATION.md) ·
[Launch Checklist](docs/LAUNCH_CHECKLIST.md) ·
[Release guides](docs/) ·
[Releases](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases)

<p align="center">
  <img
    src="https://cloud.githubusercontent.com/assets/1325411/19419476/5475b32c-93d0-11e6-9756-8e7db8df129f.png"
    width="760"
    alt="Build a self-hosted social dating community with pH7Builder"
  >
</p>

## Built for ownership

You can use your own domain, branding and hosting. There’s no required public
“Powered by” link. Keep the MIT licence notice with copies or substantial
portions of the software.

Self-hosting also lets an owner choose energy-conscious infrastructure and
control how media, caching, and server resources are used. The actual footprint
depends on the host, traffic, content, and configuration.

<p align="center">
  <img
    src="static/img/love-nature.svg"
    width="150"
    alt="Love nature and operate pH7Builder responsibly"
  >
</p>

## What is included

- Member profiles, search, matchmaking, nearby people, friends, and activity
  streams.
- Private messages, instant chat, notifications, comments, forums, blogs,
  photos, and videos.
- Membership groups, paid plans, advertisements, affiliates, and supported
  payment-gateway integrations.
- Account approval, reporting, moderation queues, registration throttling,
  blocking tools, and optional image screening.
- Multilingual routes and content, translated interface packs, multiple themes,
  an administration panel, and PWA support when served over HTTPS.
- A modular MVC application built on the project-specific pH7Framework and
  PH7Tpl template engine.

Features depend on the modules you enable and the external services you
configure. Before accepting real users or payments, complete the
[Launch Checklist](docs/LAUNCH_CHECKLIST.md) and test the exact production
configuration.

<details>
  <summary><strong>Explore the feature set</strong></summary>

- **Discovery and matching:** advanced member search, behavioral matchmaking,
  related profiles, nearby people, Hot or Not, profile ratings, mutual friends,
  visits, likes, profile backgrounds, and privacy controls.
- **Publishing and conversation:** private mail, instant messaging, chat,
  notifications, comments, blogs, notes, forums, pages, photo albums, videos,
  newsletters, invitations, and activity streams.
- **Business tools:** membership groups and permissions, paid plans,
  advertisements, an affiliate programme, payment integrations, basic
  analytics, database backups, file management, dynamic profile fields, and
  CSV user import.
- **Trust and moderation:** member and content approval queues, abuse reports,
  blocking tools, country restrictions, login-attempt protection, registration
  throttling, duplicate-content checks, optional image screening, two-factor
  authentication, and optional SMS verification through configured providers.
- **Platform and reach:** multilingual routes and interface packs, responsive
  themes, SEO controls, sitemap and RSS support, a REST API module, PWA support,
  cron automation, maintenance mode, and owner-controlled sample-profile
  generation.

</details>

## Requirements

- PHP 8.3 through 8.5 with `curl`, `dom`, `exif`, `fileinfo`, GD with FreeType and
  WebP, `hash`, `iconv`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `simplexml`,
  `xmlwriter`, `xml`, `zip`, and `zlib`.
- MySQL 8.4 LTS recommended, with `utf8mb4` support. The release gate also covers
  MySQL 9.7 LTS and MySQL 8.0.46 for existing installations. MySQL 8.0 is no
  longer maintained upstream. Other MySQL series and MariaDB are unverified.
- Apache with URL rewriting, or nginx with equivalent routing and protected
  path rules.
- Composer 2 and outbound Internet access when installing from a source
  checkout instead of the versioned release ZIP.
- A server/hosting sendmail transport, or SMTP credentials supplied through
  the server environment as `PH7_MAILER_DSN`. The application does not store
  SMTP credentials in its admin form.
- HTTPS for production.
- FFmpeg only when locally uploaded video processing is enabled.

The browser installer checks the runtime, extensions, writable paths, MySQL
version, and database connection before importing the schema.

## Quick start

### Local evaluation with Docker

Try the development branch on your computer with two fictional accounts.
For a public site, follow the [production instructions](#production).

You’ll need Git and Docker Compose v2 or newer. Start Docker and check that
port 8080 is free. Run the following in Bash or Zsh. Git downloads the latest
source into a new `ph7-trial` folder and skips the older revisions.

```sh
git clone --depth 1 https://github.com/pH7Software/pH7-Social-Dating-CMS.git ph7-trial &&
cd ph7-trial &&
docker compose up --build --wait &&
docker compose exec php php _install/create-install-token.php
```

Open <http://localhost:8080> and paste the token printed by the last command.
Keep the detected folder path. Docker supplies the database settings. Enter
an address for error reports and leave FFmpeg blank for this trial.

Choose **Generate sample profiles** if you want to explore search on a
private test site. Pick a preset, save your admin URL, username and sign-in
email, then remove the installer. The default Docker stack has no outgoing
mail service. You can still sign in if the welcome email fails.

- **Lost the token?** Run `docker compose exec php php _install/create-install-token.php --rotate` and reload. This invalidates the previous token.
- **Taking a break?** Run `docker compose stop` and resume with `docker compose start`. Your site and database stay in their volumes.
- **Testing a fresh checkout?** Compose snapshots the source on first use. Use a different project name with `docker compose -p trial2` for a separate trial and stop the first one to free port 8080. Keep the same project name for all commands in that trial.

### Try both sides of your community

1. **Register one test member** through the public sign-up page. Complete
   any required approval or activation. In the admin panel, use **User/Admin →
   Users → Add User** for a second account you control. This keeps the
   same-IP registration limit in place. Use separate browser sessions or
   sign out between accounts.
2. **Check the signup offer.** Sign in as the member who used the public
   form. Open **Settings → Membership Details** and check the plan and
   expiration date. Does that match your offer? In **Messages → Compose**,
   send a test message to the other member’s username. Switch to the
   recipient’s account, open the message in **Messages → Inbox** and select
   **Reply**. Send a response and check that it reaches the first member’s
   inbox. Stop if either account sees an upgrade prompt.
3. **Check the permissions** if either result surprises you. In the admin
   panel, open **User/Admin → Users → Browse** and note each member’s group
   ID. Match the IDs under **Billing → Memberships List**. Choose **Edit**
   and check **Send Mails** for the sender and **Read Mails** for the
   recipient. For an unexpected starting plan, open the **Billing** menu
   and check **Default Membership Group**. Try blocking the sender and
   see what changes.
4. **Test moderation** by reporting a test profile. As an administrator,
   open **User/Admin → Users → Reports** and check that the report points
   to the right profile.
5. **As the owner**, open **Launch readiness** in the admin dashboard. Review
   the server checks and record the steps you tried. Check mail delivery and
   restore a backup on staging before inviting anyone.

If you’re building from scratch or with an AI app builder, run the same test
on your prototype. It’s a practical way to see what you’ll need to build and
maintain yourself.

### Production

Download the **pH7Builder versioned ZIP** and its checksum from the
[latest stable release](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases/latest).
The ZIP includes production dependencies. Follow the [Production Quick Start](docs/QUICK_START.md)
to verify it, set permissions, create your installer token and secure the site.

pH7Builder is also listed on
[Softaculous](https://www.softaculous.com/apps/socialnetworking/pH7Builder) and
[SourceForge](https://sourceforge.net/projects/ph7socialdating/). Those
catalogues can lag behind GitHub and Packagist, so compare the offered version
with the [latest GitHub release](https://github.com/pH7Software/pH7-Social-Dating-CMS/releases)
before installing or upgrading.

> [!IMPORTANT]
> Never expose `_protected`, `_repository`, `_tests`, `_tools`, `.git`, or
> installer-private directories. The tracked [`nginx.conf`](nginx.conf) shows
> the required production protections; replace its example domain, document
> root, log paths, and PHP-FPM socket for your server.

## From install to launch

Sign in at the admin URL saved during installation (by default `/admin123/`).
[If the sign-in form keeps returning](docs/QUICK_START.md#if-admin-sign-in-keeps-looping),
check the site address and browser session.

1. **Branding:** Settings → General, Meta Tags/Homepage Texts, and your theme.
2. **Registration:** Settings → Registration; choose activation and moderation
   rules deliberately.
3. **Memberships:** Billing → Memberships List; verify every limit and price.
4. **Payments:** Billing → Gateways Configuration; begin with test credentials
   and keep unused gateways disabled.
5. **Email:** Settings → Email controls sender details. Configure SMTP through
   `PH7_MAILER_DSN` or provide a server sendmail relay, then test delivery and
   spam placement.
6. **Automation:** Settings → Automation contains the secret used by cron URLs;
   see the exact jobs in the [Quick Start](docs/QUICK_START.md#7-configure-cron).
7. **Go live:** complete the security, legal, moderation, backup, email, and
   payment checks in the [Launch Checklist](docs/LAUNCH_CHECKLIST.md).

## Upgrading

Back up the database and application files before every upgrade. Read the
release notes for version-specific migrations, preserve local configuration,
run the [manual Upgrade Guide](docs/UPGRADING.md), clear application caches,
and test on a staging copy before production. Do not overwrite a live
installation with an unreviewed branch archive.

## Translations

Language packs live in the separate
[pH7 Internationalization repository](https://github.com/pH7Software/pH7-Internationalization).
Keep application code and community translations in their respective
repositories.

## Product gallery

The bundled themes are responsive and can be adapted to match a dating brand
or community niche. The exact screens and modules shown depend on the selected
theme and enabled configuration.

<p align="center">
  <img
    src="templates/themes/base/img/preview.png"
    width="760"
    alt="Bundled pH7Builder base-theme preview"
  >
</p>

<p align="center">
  <img
    src="https://user-images.githubusercontent.com/1325411/35779585-68f0d5fc-09c7-11e8-91eb-bf793fcfab6e.png"
    width="49%"
    alt="pH7Builder member profile page"
  >
  <img
    src="https://cloud.githubusercontent.com/assets/1325411/14080251/b476e5c6-f4fb-11e5-825e-ddc992ba1055.png"
    width="49%"
    alt="pH7Builder administration panel user list"
  >
</p>

<p align="center">
  <img
    src="https://cloud.githubusercontent.com/assets/1325411/19419481/657386a4-93d0-11e6-8eee-95deba2d30a0.png"
    width="760"
    alt="Create a social dating web application with pH7Builder"
  >
</p>

## Documentation and support

- [Official website](https://ph7builder.com)
- [Release guides](docs/)
- [Data migration from supported platforms](docs/DATA_MIGRATION.md)
- [Official documentation](https://ph7builder.com/doc/) for installation, upgrades, extensions and AI-assisted customization.
- [Issue tracker](https://github.com/pH7Software/pH7-Social-Dating-CMS/issues)
- [Discussions](https://github.com/pH7Software/pH7-Social-Dating-CMS/discussions)
- [Security policy](SECURITY.md)

Search existing issues before opening a bug report. Use Discussions for setup
questions and ideas. Report vulnerabilities privately as described in
`SECURITY.md`.

**Running a community?** What took the most work last month?
[Email me one example](mailto:hello@ph7builder.com?subject=pH7Builder%20operator%20review)
if you’d like to help shape pH7Builder. What happened last time, how did you
handle it and how often did it come up? Leave out member details, logs and
payment references. Let me know if you’re open to a follow-up question.

## Contributing

Bug fixes, tests, documentation, modules, themes, and translations are welcome.
Please read [CONTRIBUTING.md](CONTRIBUTING.md), keep pull requests focused, and
run the test and static-analysis commands listed there.

<a id="creator"></a>

## About Me

<table>
  <tr>
    <td width="180" align="center" valign="top">
      <a href="https://ph7.me">
        <img
          src="https://avatars0.githubusercontent.com/u/1325411?s=200"
          width="144"
          height="144"
          alt="Pierre-Henry Soria"
        >
      </a>
      <br>
      <strong>Pierre-Henry Soria</strong>
    </td>
    <td valign="top">
      I’m <a href="https://ph7.me"><strong>Pierre-Henry Soria</strong></a>, a Belgian software engineer.
      I built pH7Builder and its PHP framework, pH7Framework, so you can start a
      community on your own server and change how it works. If your members need
      different profile fields or messaging rules, you have the source code.
      <br><br>
      I develop pH7Builder in the open with the
      <a href="https://github.com/pH7Software">pH7Software community</a>.
      You can find me on <a href="https://github.com/pH-7">GitHub</a>,
      <a href="https://bsky.app/profile/pierrehenry.dev">Bluesky</a>,
      <a href="https://x.com/phenrysay">X</a> and
      <a href="https://www.linkedin.com/in/ph7enry/">LinkedIn</a>.
    </td>
  </tr>
</table>

<details>
  <summary><strong>A moment from the project history</strong></summary>
  <br>
  <img
    src="https://user-images.githubusercontent.com/1325411/78962138-32ffa100-7ae3-11ea-8d35-83d78f3cbc48.jpg"
    width="760"
    alt="Pierre-Henry Soria working on pH7Software at a Costa Coffee shop on February 4, 2017"
  >
  <br>
  <em>Pierre-Henry working on pH7Software at a Costa Coffee shop on February 4, 2017.</em>
  <p>
    Early versions were crafted with a deliberately practical toolset: LAMP,
    Geany, Sublime Text, PhpStorm, GIMP, ImageOptim, Poedit, and Git.
  </p>
</details>

If pH7Builder helps your business, you can support continued open-source
maintenance through
[![Ko-fi](static/img/kofi-logo.png)](https://ko-fi.com/phenry)
[![Buy Me a Coffee](static/img/buymeacoffee-logo.svg)](https://www.buymeacoffee.com/ph7cms).

## License

pH7Builder is distributed under the [MIT License](LICENSE.md). See
[COPYRIGHT.md](COPYRIGHT.md) for project and third-party notice guidance.
