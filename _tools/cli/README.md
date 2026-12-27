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

### Detect missed scheduled jobs

The admin dashboard names jobs without a recent recorded start. Select
**Review start times** to see the last start in UTC or a suggested check.
A new installation can show this notice until the first scheduled runs.
The setup checklist tracks site configuration separately.

Open **Admin → Launch readiness** or run the report on the server that handles
the cron requests. Check the UTC start times for `24h/Birthday` and the three
96-hour jobs, `BannedIp`, `Database` and `General`. A start means the request
passed the delay check. Verify job output separately, especially before relying
on a backup or email delivery.

On a new site, allow the [documented jobs](../../docs/QUICK_START.md#7-configure-cron)
to start once. Missing, unreadable, invalid, future or overdue times produce
warnings by default. To have your monitoring service alert on a non-zero exit
code after setup, schedule this read-only command independently of the web jobs:

```console
php _tools/cli/ph7cms health:report --require-recent-cron --json
```

This mode treats missing or unreliable start evidence as a failure. The
threshold is 49 hours for Birthday and 193 hours for each four-day job. This
allows a missed interval and one hour for clock changes. Other warnings keep
their normal severity. On a cluster, inspect the server or shared filesystem
that holds the scheduler's delay files. After a restore, check the first new
run. If a time is stale, inspect the scheduler, the HTTP response and write
permissions before running the job again. Keep the secret out of shared logs.

### Check that jobs reached the end

After all four jobs have run once on the updated code, schedule this check
outside their usual run times. It includes the same start-time limits.

```console
php _tools/cli/ph7cms health:report --require-completed-cron --json
```

Each standard job records its start time again in a local `.txt.done` file
when it reaches the end. A missing or mismatched record returns a non-zero
exit code. Check whether the job is still running before investigating logs
and write permissions. An interrupted run keeps its normal delay. Avoid
retrying a job until you know which steps already ran.

A job can finish after logging individual errors. Verify delivery separately
and add `--require-scheduled-backup` to check the database archive.

### Verify the scheduled database archive

If you use `option=backup` on the 96-hour Database job, run this on the
same host after the first backup finishes.

```console
php _tools/cli/ph7cms health:report --require-scheduled-backup --json
```

The command returns a nonzero exit code if the database job lacks a recent
start or its newest local archive fails verification. It compares the file’s
modification time with the latest job start. An older dump or a new manual
backup cannot cover a missed run.

It reads the compressed archive in chunks, checks the gzip checksum and
looks for the beginning and end of a pH7Builder dump. The output omits
paths, archive names and SQL. Reading the whole file takes time. Schedule the
check after the job finishes and before moving the archive off the server.

If it fails, check the scheduler response, available space and backup folder
permissions. A backup may still be running. If you need a copy now, use
**Backup Manager**. Avoid clearing the scheduler’s delay file.

Sites using only external backups can leave this option off. Keep independent
off-server copies and test restores on an isolated site. A readable archive
alone cannot tell you whether every table will restore.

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
