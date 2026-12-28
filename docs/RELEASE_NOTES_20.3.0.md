# pH7Builder 20.3.0

With pH7Builder 20.3.0 you can change your homepage colours and wording while
keeping the layout. The admin dashboard also shows how many new members sent
a first message and heard back within their first week.

## What changed

- Edit the homepage headings and sign-in and signup labels for each language
  in **General → Visitor headings**. Set button colours in **Customisation**.
  The preview and published design use the same readable button colours.
- Try a different layout, logo or cover in [Smart Design Studio](SMART_DESIGN_STUDIO.md).
  Save a private draft, preview it on a phone or desktop, then publish or
  restore the previous appearance. The editor is optional.
- Compare two complete signup weeks, see which members still need approval
  and check first-week replies when Mail is enabled. The report uses local
  counts and leaves message contents private.
- Review upcoming membership expiries and check the starting plan’s message
  permissions before inviting members. [Membership payments](PAYMENT_INTEGRATIONS.md)
  are one-time purchases. PayPal is the supported checkout. Stripe stays disabled.
- Launch readiness reports email delivery settings and interrupted scheduled
  jobs. Members can keep an unsent draft when a send fails.
- This release includes profile privacy fixes, account activation corrections
  and a safeguard against deleting saved module data when staging a second copy.

## Upgrading

The supported PHP range is 8.3 through 8.5. Use MySQL 8.4 LTS for a new site.
Upgrading from 20.2.0 needs no schema migration. Restore a backup on staging,
check your theme and optional modules, and follow the
[upgrade guide](UPGRADING.md#2030-from-202x). For a fresh installation, use
the versioned ZIP and its checksum in the [Quick Start](QUICK_START.md).

Release date: 28 December 2026.
