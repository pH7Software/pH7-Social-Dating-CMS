# pH7Builder 20.4.0

Try a new look for your community without rearranging the homepage.
[Smart Design Studio](SMART_DESIGN_STUDIO.md) now keeps your welcome layout
and sections unless you explicitly choose to replace them. **Undo unsaved
changes** takes you back to the design you opened.

## What changed

- On the classic splash homepage, a compact sign-in form sits beside the
  four signup fields at widths of 768 pixels and above. On smaller screens,
  visitors see signup first with a **Sign in** shortcut beside the heading.
  [Check your homepage layout](SMART_DESIGN_STUDIO.md#check-the-signed-out-homepage).
- In Studio, adjust the page background and card colours, then check the
  contrast of text and links before publishing.
- Choose a larger reading size or keep your theme’s typography. Compare
  light and dark contrast ratios for buttons, links, text and form controls.
  Check text over photos and gradients manually.
- Preview your app name, icon and launch colours when the PWA module is
  enabled. Simulating a dark screen leaves the manifest defaults intact.
- The admin dashboard flags issues with approvals and paid plans using local
  data. Registration reports explain how undated accounts affect the total.
- Members can change individual notification preferences without another
  preference taking precedence.

## Upgrading

From 20.3.0, the database schema stays at 1.6.7. Existing Studio designs keep
the theme’s reading size. Rehearse the [upgrade and rollback](UPGRADING.md#2040-from-203x)
with a backup and check compatibility with every optional module you use.
For a new site, follow the [Quick Start](QUICK_START.md).

Release date: 29 December 2026.
