# Mobile nav and sticky test checklist (DtUI phase 3)

Manual test list for replacing Foundation OffCanvas (mobile nav) and Sticky. See [foundation-js-removal.md](foundation-js-removal.md#phase-3-mobile-nav-offcanvas-and-sticky--branch-foundation-js-removal-mobile-nav-sticky).

Keep the console open. Any error is a failure. "Mobile" means a viewport under 640px wide; "desktop" means 640px or wider.

## Mobile nav drawer

Open any page on mobile and tap the ☰ button in the top bar. `dt-assets/parts/nav-mobile.php`, `dt-assets/js/dt-ui/drawer.js`

- [x] The drawer slides in from the left over a dimmed page. Its header shows the site logo (or the custom logo set in settings) and a × button, in the top nav's color and at the same height as the title bar, on every page including the Dashboard.
- [x] Your name is in a boxed card at the top ("Profile and settings"), set apart from the menu.
- [x] Contents match the old menu: your name (links to Settings), every main nav item with its submenu items indented below it, then Notifications, the Settings menu items (Settings, Admin if allowed, Users, Help, plugin items, ...) and Log Out.
- [x] Items hidden with the `dt_nav` filter don't appear (e.g. Admin for a user without `manage_dt`).
- [x] The current page's item is highlighted (side bar and a light background), and so is the parent item on a sub-page (e.g. Disciples on `/contacts/123`).
- [x] The notification badge shows the unread count when you have unread notifications.
- [x] Each link navigates to the right page.
- [x] Closing: the × button, tapping the dimmed page, and Escape (with a keyboard) all close it with a slide-out.
- [x] The page behind can't be scrolled or tapped while the drawer is open, and its scroll position is unchanged after closing.
- [x] A long menu (many plugins) scrolls inside the drawer.
- [x] Keyboard: Tab moves through the drawer items only (and to the browser toolbar). Focus returns to ☰ after closing.
- [ ] Screen reader: ☰ is announced as "Menu" with expanded/collapsed state; the drawer is announced as a dialog named "Menu".
- [x] Rotate a tablet (or widen the window) to the desktop layout with the drawer open: it closes and the page scrolls again.
- [x] RTL language (e.g. Arabic): the drawer slides in from the right, and the highlight bar and icons are mirrored.
- [ ] `prefers-reduced-motion` (OS setting): the drawer opens and closes without animation.

## Sticky (desktop)

`dt-assets/scss/_dt-ui-layout.scss`

- [x] **Every page:** scroll down. The top nav stays at the top.
- [x] **Record page** (`/contacts/{id}`): the top nav and the record details bar (name, Admin Actions, Follow, Share) stay at the top together.
- [x] **List page** (`/contacts`): the list actions bar (Create, Filters, search) sticks right below the top nav when you scroll, as before. The notification dropdown opens over it.
- [x] **Settings** (`/settings`): the left side menu stays in view about 4em from the top while the right column scrolls. On mobile it doesn't stick.
- [x] Top nav dropdowns open in the right place both at the top of the page and after scrolling: the notification bell dropdown, the "More" menu, the + (add new) menu, settings (⚙).
- [x] Record page: Admin Actions dropdown in the sticky details bar opens correctly after scrolling.
- [x] Scroll down, then open a modal (advanced search, or Filters on the list page): the header stays at the top, the page doesn't jump or shift sideways, the page behind doesn't scroll, and you're at the same spot after closing.

## Mobile layout (unchanged)

- [x] On mobile the title bar and record details bar scroll away with the page, as before (nothing is sticky on mobile).
- [x] The mobile + (add new) dropdown and the advanced search button in the title bar still work.

## Page wrapper and compatibility

- [x] No horizontal scrollbar on any page (wide content used to be clipped by the off-canvas wrapper; it's now clipped with `overflow-x: clip`). Check the list page, a record page, metrics and the settings page on desktop and mobile.
- [x] **Release notification modal** (NEW icon on a list or record page) and the **first-login setup modal** still open. Both are appended to `.off-canvas-content`.
- [x] **Demo Content** plugin modals still open (also appended to `.off-canvas-content`).
- [x] **Share App** magic link (with its `replace-offcanvas-menu-with-tabs` branch): the Share / My Map tabs at the top switch views.
- [x] **Plugin off-canvas menus still work** (Foundation OffCanvas is kept, deprecated): on a Saturation Map pray map, a Streams report or a Reporting App portal magic link, the ☰ menu or panel opens and closes, and the console shows one "Foundation OffCanvas … is deprecated" warning. Theme pages show no such warning.
- [ ] **Plugin sticky title bar still works** (Foundation Sticky is kept, deprecated): on a Prayer List daily magic link, the title bar sticks to the top when scrolling, and the console shows one "Foundation Sticky … is deprecated" warning.
- [x] Modals on mobile still open full-screen above the page (e.g. Filters on the list page).
- [x] Plugins that add main nav items (`desktop_navbar_menu_options`) show them in both the desktop nav and the drawer, e.g. Autolink, Dashboard.
- [ ] Plugins that hook `dt_nav_add_before` / `dt_nav_add_after` (banners above or below the nav) still show, and stick with the header on desktop.
