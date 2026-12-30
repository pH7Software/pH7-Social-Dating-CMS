# pH7Builder Release Process

Use this process for pH7Builder 20.0.0 and later releases. A release candidate
is not publishable until its exact commit passes the automated gate and the
deployment-specific checks below.

## Reliability freeze

Once a release candidate is declared, accept only fixes that improve
installation, upgrades, recovery, packaging, security, compatibility,
documentation, or a confirmed regression. Defer unrelated features to the
next development cycle. Restart the complete gate after every accepted change.

## Theme assets

When updating Bootstrap, install the locked dependencies and run
`_tools/build-bootstrap.sh` in the source checkout with Node and npm.
This compiles the selected components from the installed Sass sources.
Composer copies the JavaScript bundle with Popper. Commit both generated
assets with the lock. Site owners use the compiled files directly.
Test phone menus and form widgets with `_tools/browser-audit.sh`.

## Weekly PHP readiness

From a source checkout with development dependencies installed, run:

~~~sh
git fetch origin refs/heads/20.x:refs/remotes/origin/20.x refs/heads/21.x:refs/remotes/origin/21.x
php _tools/php-readiness.php origin/20.x origin/21.x
~~~

The report reads each commit without switching branches. It checks the first PHP
minor outside each locked support range, separately for the application and
installer. It lists package requirements and conflicts for runtime and development
packages. A listed blocker is a finding. An unreadable revision, missing lock or
unknown ceiling stops the report. Without arguments the command checks HEAD.

Follow up with Composer validation and advisory checks on both locks in each
branch. Check pending dependency pull requests before opening new ones.
The report reads declared constraints only. A clean result still needs the release
matrix on the actual PHP runtime before changing the supported range.

## Automated release gate

The reference package job uses PHP 8.3, Composer 2, MySQL 8.4 LTS, Chrome, Git,
Zip and the MySQL client tools. The candidate matrix also pairs PHP 8.3 with
MySQL 8.0.46, PHP 8.4 with MySQL 8.4, PHP 8.5 with MySQL 9.7 and PHP 8.6
with MySQL 8.4. A matrix entry is a requirement to test that runtime.
The support range in the installer and both production locks remains binding.
Every job must succeed on the final commit. Never substitute a development
dependency, a simulated platform or an ignored requirement for that proof.

Only the PHP 8.3 / MySQL 8.4 reference job uploads candidate artefacts.
All five jobs must pass on the final commit before promotion.

Run the gate from a clean checkout with the v19.4.0, v20.2.0 and v20.3.0 tags available:

```console
PH7_RELEASE_DB_ADMIN_USER=root \
PH7_RELEASE_DB_ADMIN_PASSWORD='local-root-password' \
composer release-gate
```

The command performs the following checks against one commit:

1. Validates and audits both Composer dependency locks, and checks the actual PHP runtime against them.
2. Runs PHPStan and the deterministic PHPUnit suite.
3. Runs the responsive browser smoke journeys.
4. Loads the fresh schema.
5. Applies the 19.4.0-to-20.0.0 migration twice and checks preserved data.
6. Restores the pre-upgrade dump into a separate database and verifies it.
7. Builds the production ZIP from the committed tree.
8. Verifies archive exclusions, the SHA-256 checksum, and release metadata.
9. Installs the packaged ZIP through the complete browser wizard and verifies
   the resulting schema, administrator, sample profiles, homepage, and
   installer removal.
10. Signs in through the packaged member form and enforces query-count and
    warm-cache round-trip budgets on discovery, profile, dashboard, and inbox
    pages. The first request also verifies each journey while compiling caches.
    A sender composes a message with a 30-character subject before the inbox
    check. The recipient opens it and replies using the prefilled recipient
    and full subject. The sender opens the reply. Separate sessions check access
    for both participants, an unrelated member and a guest. The gate also
    checks that the recipient can report it once and a moderator can review it.

The gate uses isolated temporary databases and removes them on exit. Set
`PH7_RELEASE_OUTPUT_DIRECTORY` to retain artefacts at a specific location. The
GitHub `Validate Release Candidate` workflow runs the same command and retains
successful candidate artefacts for 14 days.

## Automated stable publication

Use the matching maintenance branch, for example `21.x` for 21.0.0.
Only publish a commit whose latest push run of Validate Release Candidate
on that branch was successful. The publication workflow checks the major
version against the branch and checks the push result for the exact commit.
A successful pull request run alone does not qualify. Review all five matrix
results and the deployment checklist before dispatch. Confirm that the release notes and installer
match the date of actual publication. Mark the release available only then.
The feed workflow is dispatched from that same branch after publication.

Once the selected maintenance branch commit contains the final version metadata, dated
release notes, download references, and reviewed update feed, run the
`Publish Stable Release` workflow with that exact semantic version. The workflow
refuses a mismatched, existing, or undocumented version before it performs any
publication action.

The workflow then reruns the complete release gate, creates the tag and a draft
GitHub release from the verified commit, uploads the ZIP, checksum, SPDX SBOM,
and build metadata, and publishes the release only after every artefact is
available. It finally dispatches the release-feed deployment explicitly. This
explicit dispatch is required because GitHub does not start another workflow
from most events created with a repository's `GITHUB_TOKEN`.

The workflow dispatch is the deliberate release decision. Do not automate that
decision from every merge to the maintenance branch; routine pushes already build a candidate,
while a stable public release is irreversible for package consumers.

## Published artefacts

Publish these files together from the successful workflow run:

- `pH7Builder-vX.Y.Z.zip`
- `pH7Builder-vX.Y.Z.zip.sha256`
- `pH7Builder-vX.Y.Z.spdx.json`
- `pH7Builder-vX.Y.Z.build.json`

The SPDX document inventories locked production dependencies. The build
metadata records the commit, commit time, dependency-lock hashes, archive
hash, and SBOM filename. Artefact signing can be added after key custody and a
documented verification path exist; it must not replace checksum publication.

Before tagging, update the release date, release notes, Quick Start download
references, and `_tools/software-info.xml`. Keep `upd-alert` set to `false`
until the release and its upgrade instructions are publicly available. The
repository tests enforce runtime, installer, schema, build, and feed
consistency.

Publishing a stable GitHub release runs the `Publish Release Feed` workflow.
It checks out the published tag, refuses any tag that is not GitHub's latest
stable release, verifies that the feed version matches the tag, and deploys the
reviewed file to `xml.ph7builder.com` through GitHub Pages. After deploying, it
checks the public HTTPS endpoint and compares the response with the exact
released XML. Dispatch the workflow with the same latest stable tag to recover
or repeat a deployment. It rejects prereleases and older tags.

The one-time Pages configuration belongs to this repository. Set its custom
domain to `xml.ph7builder.com`, point that subdomain directly to
`pH7Software.github.io` with a DNS-only CNAME record, and enable HTTPS after
GitHub provisions the certificate. Keep the existing endpoint and filename so
released installations do not need a compatibility redirect.

## Restore rehearsal

The 20.2.0 and 20.3.0 tags share an identical installer SQL file. The gate
loads the tagged and candidate installers separately and compares their table
definitions. A file-only upgrade must preserve site settings, even when fresh
installs use different defaults. The gate restores a tagged database with
a custom theme, a disabled module, member profiles, a private message, a photo
record and completed and pending sandbox payments. It checks that the original
theme, splash video setting and 44-profile limit survive. The restored dump must match
the original with rows ordered by primary key and timestamps in dump headers
excluded. The rehearsal uses synthetic data and does not contact a provider.

The automated gate proves that the stock 19.4.0 database dump can be restored.
Every real upgrade must also rehearse the operator's complete backup because
uploads, configuration, custom modules, themes, and database size are unique.

On an isolated staging environment:

1. Record the current application version, schema version, PHP/MySQL versions,
   enabled modules, and backup timestamp.
2. Restore the database, uploaded media, configuration, custom modules, custom
   themes, language packs, and credentials from the same backup set.
3. Keep external email, SMS, payment, and scheduled jobs disabled or sandboxed.
4. Verify administrator and member sign-in, representative profiles and media,
   search, messaging, module settings, and record counts.
5. Record the restore duration, failures, corrective steps, and the person who
   approved the rehearsal.
6. Apply the upgrade to this restored copy and complete the launch checklist.

Do not treat the presence of a backup file as recovery evidence. If the restore
or upgraded staging copy cannot be verified, stop the production deployment.

## Checks that remain deployment-specific

The repository gate cannot prove production DNS, TLS, reverse-proxy headers,
mail delivery, cron execution, object storage, custom code, live payment
providers, or production-scale performance. Complete
[the launch checklist](LAUNCH_CHECKLIST.md) on the target environment before
opening it to members or payments.
