# Security Policy

## Supported versions

Only the latest stable release and the current development branch receive security fixes. Please keep your installation up to date.

## Reporting a vulnerability

Please do **not** report security vulnerabilities through public GitHub issues, discussions, or pull requests.

Instead, use one of these private channels:

1. **GitHub private vulnerability reporting** (preferred): [Report a vulnerability](https://github.com/pH7Software/pH7-Social-Dating-CMS/security/advisories/new)
2. **Email**: hello@ph7builder.com — include "SECURITY" in the subject line.

Please include: the affected version/branch, steps to reproduce (or a proof of concept), and the impact you believe it has. You will receive an acknowledgement within a few days. Please allow a reasonable disclosure window for a fix to be released before any public disclosure — coordinated disclosure is always honored with credit in the release notes (unless you prefer to stay anonymous).

## Scope notes

- pH7Builder is self-hosted software; server/hosting misconfiguration is out of scope, but insecure *defaults* shipped by pH7Builder are firmly in scope.
- Dependency vulnerabilities are monitored via `composer audit` in CI; still, reports about vulnerable bundled assets (JS libraries under `static/`) are very welcome.

## Verifying a private fix

Use a draft repository security advisory and its temporary private fork for
the fix. GitHub does not run status checks on pull requests in these forks.
Install the locked dependencies with `composer install`, then run
`COMPOSER_PROCESS_TIMEOUT=0 composer test`, `composer analyse`, and
`git diff --check` in the private checkout. Record the results in the private
pull request.

Merge from the advisory once the fix is verified. If branch rules block the
merge, an authorized maintainer with the required bypass permission must handle
it. Keep the advisory private until the fix is ready for coordinated release.
See [GitHub's private fork guide](https://docs.github.com/code-security/security-advisories/collaborating-in-a-temporary-private-fork-to-resolve-a-security-vulnerability).
