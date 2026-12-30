# Smart Design Studio

## Keep your homepage and change the buttons

Sign in with the original administrator account. Open **Setting → Customisation** (also under
**General → Customisation**) and choose **Use custom colors** for primary buttons. Pick the background, text
and hover colours, then save. Check sign-in, signup and the footer credit.
This works with your existing homepage, including a published Studio design.
For example, you can use gold for signup and keep your navigation and links blue.
The stylesheet address changes with the palette, so visitors can see the new
colours on their next page load. If the label is difficult to read, the
renderer adjusts its colour and, when needed, the hover shade to maintain
4.5:1 against both backgrounds. Your original settings remain editable. Choose theme colours to remove this override.

To edit the welcome headline or signup text, open **General → Visitor headings**
in the language you want to change. The Studio has a shortcut to those fields.
A Studio display name or tagline overrides the public name or translated slogan.
Leave these fields empty to retain the existing text for each language.

### Check the signed-out homepage

Open the homepage in a private window after saving. On the classic splash
layout, sign-in sits directly above signup in the right column at widths of
768 pixels and above. On narrower screens, look for **Sign in** above the signup
form. The centred and signup-first Studio layouts have their own order.

Try your longest translated heading. Check that the password field has room
for the visibility button. Scroll until the whole signup button is above the
footer. Check both buttons with a mouse and keyboard.

## Publish a design

1. Open **Settings → Smart Design Studio** as the site owner. The original theme
   stays in use until you publish. Choose a bundled theme and a brand colour.
   Try a preset to change the colours, type, spacing and shape. Tick the layout
   box first if you also want its welcome layout and section order. Your name,
   artwork, reading size and app settings carry over. **Undo unsaved changes**
   returns to the design you opened, including any saved draft.
2. Keep the theme layout and leave extra sections unchecked for the existing
   homepage structure. On the splash layout you can also centre the welcome
   area or put signup first. Check a section to show it and use the arrows
   to change its order. Membership links depend on the payment module.
3. Open **Colours and typography** to set page, card, text and link colours.
   Leave any field blank for a generated colour or choose **Auto** beside it
   to remove just that override. **Use automatic colours for this palette**
   returns all editable palette colours to Auto in one preview. It keeps your
   brand, accent, artwork, app colours and site-wide button overrides.
   Switch the preview between light and dark. Each field shows the hex
   value used in the preview, including any contrast adjustment. The original
   choices stay in your draft. **Auto-Fix Contrast** copies adjusted colours
   from the current preview into the fields. Site-wide button settings take
   precedence. If the preview shows low contrast on the page, Auto-Fix Contrast
   can also apply solid text backgrounds and stronger form edges. Review
   the new measurements. Return **Text backgrounds** to **Theme surfaces** to
   undo that option. Use **Reading size** for more comfortable body text,
   labels and controls. The theme size stays selected on existing designs.
   Older settings files import with that same default.

   Open **Compare light and dark colours** to see each generated pair, its
   target and both ratios. The preview measures rendered text and form edges.
   It uses 4.5:1 for normal text and 3:1 for large text and control edges.
   Review photos, gradients and translucent effects manually. Check keyboard
   focus and hover states on the site as well as both device appearances.
4. Review the desktop, tablet and phone previews. Use the page selector to
   check registration, member search and other enabled modules. The templates
   use illustrative content and inactive forms. Some signed-in pages show
   representative components. The member, message, forum and membership
   examples are fictional. The amounts in this preview are sample USD prices.
   No test account, subscription or message is created.
5. Save a draft to keep your work private. Preview it again before publishing.
   A later save in another tab invalidates an older editor. Reload and review
   the saved version before continuing.
6. Publish, then open the homepage as a signed-out visitor. Check the real
   forms, mobile navigation and keyboard focus, especially with custom CSS,
   ads, extensions, photos or video. Empty, hidden or animated content may
   escape the preview's measurements.

## Rollback and upgrades

**Restore previous design** swaps the last two published appearances. **Restore
original theme** returns control to the existing owner settings. Both discard
the draft. The editor keeps one previous version. Export an extra copy before
experimenting. Importing a settings file changes only the editor until saved.
Files, translated copy, site-wide colours and custom CSS stay on the site.

The existing settings table holds individual validated values under
`studio.live.`, `studio.draft.` and `studio.previous.`. No schema migration is
required. Back up the database together with `data/system/studio/`. Use a
transactional settings table. Older installations can keep their original
theme files and colour settings. Publishing clears the configuration cache.
Refresh separately cached public pages or a CDN after publishing or rolling back.

The five shipped themes share layouts and design tokens. A member's explicit
template choice can still apply. Third-party themes keep their own styles.
For a custom theme, test a bundled base in a draft before switching. The editor
uses the selected theme's CSS with shared templates. Theme-specific overrides,
third-party scripts, video and real member data require a staging check.

### Keeping a customised 20.2.0 homepage

Rehearse on a [restored staging copy](RELEASE_PROCESS.md#restore-rehearsal).
Keep your custom theme in its own directory. Record the current template, a
translated heading, a signup button and the footer before replacing core files.
Keep your existing configuration, database and uploads together. Clear compiled
templates and application caches so the new files take effect.

1. Before opening Studio, compare the signed-out homepage with the original.
   Changing a heading or a button in General Settings does not require a preset.
2. Layouts using `$design->externalCssFile()` automatically refresh the local
   `asset/css/color.css` URL when button colours change. If your theme hardcodes
   its own link, version it with `DesignStudioCore::colourVersion()` or clear
   the stylesheet cache. Verify the new colour as a returning visitor.
3. With a custom default and no existing Studio design, the theme picker should
   ask you to choose a bundled theme. Select one and save a draft. Visitors
   should still see the custom template. Publish on staging, then choose **Restore previous design**.
   Check the original template, translated text, custom CSS and uploaded logo.
4. Before a release, back up every design slot and the artwork together.
   Restoring a Studio design changes the appearance only. To reverse a software
   upgrade, restore the matching application files, database and media.

## Images and installed apps

Upload a square icon of at least 512 pixels and a welcome cover as PNG or JPEG,
up to 2 MB, 6 megapixels and 4096 pixels per side. Image processing requires GD.
The editor previews your selected files locally. Check the space beside the
site name and the centre crop on the welcome screen at each device width.
Review text over photos manually. The report flags image backgrounds it
cannot measure. Files reach your server when you save a draft or publish.
A saved image is re-encoded as PNG. Public artwork uses random file names.
Only use images you can publish. Removing an image from a draft does not erase
the file needed by another revision. Include these files in storage planning.

Enable the PWA module to set the short name, browser bar and launch background.
The sample shows the short name, icon, browser bar and launch background.
Simulating a dark device in the editor leaves the app defaults alone. Set an
explicit launch colour if you need a particular background across devices.
Check the manifest and the 192 and 512 pixel icons after publishing. The device
decides how to present the launch screen. Existing installs may require a
refresh or reinstall.

## Extending the design

Opted-in public pages carry the `.ph7-studio` class. Use the CSS variables in
[studio.css](../static/css/studio.css) for extension surfaces, links, focus,
spacing, radii and states. Give controls a theme fallback. Keep the foreground
and background together, including hover states. Run the palette and image
tests in [DesignStudioTest.php](../_tests/Unit/Root/DesignStudioTest.php).
The installed application audit exercises drafts, publishing and rollback
on a disposable installation.


## Verify a change

On a fresh disposable installation, follow the existing installed application
audit in [the release tools](../_tools/installed-app-audit.php). It temporarily
publishes sample branding, exercises the previous design and resets the theme.
Run it only on test data. Run unit tests from a separate, uninstalled checkout
so the local domain and cookie settings come from the unit test fixture.

For a manual check, sign out in another browser window before editing. Verify
the classic homepage stays familiar, then change the button background, text
and hover colour. Check sign-in, signup and the project credit with a mouse
and keyboard. Use the device menu at 1280, 768 and 390 pixels. Check the
published homepage separately with a phone and a keyboard. Verify hover,
focus, errors, disabled controls, application icons and dark mode after
publishing, then restore the original appearance. Confirm that the other
window never showed the draft.
