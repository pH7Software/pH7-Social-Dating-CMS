# 🚀 pH7Builder CLI

## Installation guidance

- [Good to Know](#-good-to-know)
- [How pH7Builder CLI installation can be useful](#-how-ph7builder-cli-installation-can-be-useful)
- [Troubleshooting](#-troubleshooting)
- [How this library was built. Backstage)](#-how-i-built-this-backstage-full-video)
- [Contact. Say Hi](#-contact--say-hello)

The legacy interactive CLI installer is disabled because it could leave a partial installation.
Use the supported browser installer documented in the root [README](../../README.md#quick-start).
Running `php ph7cms setup:install` prints that guidance without changing the site or database.

## Operator health report

The web server can use different PHP settings from the command line.
If the admin sign-in form keeps returning,
[check browser sessions](../../docs/QUICK_START.md#if-admin-sign-in-keeps-looping).

After installation, run the read-only operator report from the project root:

```console
php _tools/cli/ph7cms health:report
php _tools/cli/ph7cms health:report --json
```

The report checks whether the CLI user can read the site's `_constants.php`
without executing it. It reads `_protected/app/configs/config.ini` for the
database checks. For a failed first visit, see the
[recovery steps](../../docs/QUICK_START.md#if-the-homepage-or-admin-page-fails-to-open).

It checks PHP and MySQL compatibility, required extensions, schema version,
runtime paths, production mode, installer removal, cron-secret configuration,
mail-transport configuration, and old cache files. It does not send email, run
cron, alter configuration, or change the database. External delivery,
schedulers, backups, and providers still require the launch checklist.

## Prepare a module for installation

From an installed pH7Builder project, run as the site deployment user:

```console
php _tools/cli/ph7cms module:stage /path/to/downloaded-module.zip SHA256_FROM_RECEIPT
```

Use the actual SHA-256 shown on the trusted download's receipt or release page.
The command verifies the ZIP and places its single module folder in
`_repository/module/`. Then open your admin panel, select Modules and install
the module. Check the product's supported core and PHP versions first and
back up the site's files and database.

If you use a hosting file manager, extract the ZIP outside your site and move
the module folder into `_repository/module/` for a first installation.
Use a trusted source and check the folder name before moving it.

If the same folder is already installed or staged, the command leaves
your files in place. [Check the update instructions](../../docs/UPGRADING.md#updating-an-optional-module)
before opening Module Manager.

## Data migration

The CLI can validate UNA 14.0.0's public account and Persons schema, then
export members to pH7Builder's canonical CSV without changing the source:

```console
php ph7cms migration:una:export
php ph7cms migration:una:export --output=/secure/private/path/una-members.csv
```

The preview is the default. Connection details come from
`PH7_MIGRATION_SOURCE_DSN`, `PH7_MIGRATION_SOURCE_USER`, and
`PH7_MIGRATION_SOURCE_PASSWORD`. Use a source database account with `SELECT`
permission only. See [Data migration](../../docs/DATA_MIGRATION.md) for the
supported fields, security model, limitations, and administration-panel import
steps.

For GitHub issue maintenance, you can also run:

`php ph7cms github:issues:resolve 1202 1201 --dry-run`

Useful options:

- `--comment-file=/path/to/comment.md` to post the same comment on every issue
- `--comment-dir=/path/to/comments` to load one Markdown file per issue number, such as `1202.md`
- `--close` to close the issues after commenting
- `--dry-run` to inspect the planned actions without modifying GitHub

The command uses `GITHUB_TOKEN` or `GH_TOKEN` from the environment for authenticated comment and close operations.
Prefer environment variables over `--token` so the secret does not end up in shell history.


## 🤕 Troubleshooting

If you encounter an issue, please report
them [by raising an issue on GitHub](https://github.com/pH7Software/pH7-Social-Dating-CMS/issues).


## 🎥 How I built this? Backstage. Full video

[![Watch the video](https://i1.ytimg.com/vi/qFJrezJ2X8s/sddefault.jpg)](https://www.youtube.com/watch?v=qFJrezJ2X8s)

👉 **[Click here to watch on YouTube](https://www.youtube.com/watch?v=qFJrezJ2X8s)**


## Creator and project

pH7Builder was created by [Pierre-Henry Soria](https://ph7.me)
([GitHub](https://github.com/pH-7)) and is maintained in the
[pH7Software organization](https://github.com/pH7Software).
