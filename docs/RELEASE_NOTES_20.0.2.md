# pH7Builder 20.0.2

pH7Builder 20.0.2 restores installation and removal of optional modules from
the administration panel. The installer also updates Smarty to 5.9.1 for
upstream security fixes.

- Optional modules without a custom XML route now generate working links and
  form destinations through the existing module router.
- The module manager validates folder identifiers before building paths to module
  configuration, setup SQL, routes and installation instructions.
- The release feed is verified over HTTPS against the file in the published tag.

## Upgrading from 20.0.1

There is no database migration. The schema remains `1.6.7`, and PHP 8.3 through
8.5 remain supported. Follow the [upgrade guide](UPGRADING.md#2002-maintenance-and-security-patch)
and deploy the complete package to staging before upgrading a live site.
