# Removing Foundation JS (DtUI)

Status: **Phases 1 (Modal) and 3 (mobile nav and sticky) released in v1.84.0. Phase 2 (Accordion, AccordionMenu, Tabs) implemented on branch `foundation-js-removal-p2-accordion-tabs`.** Foundation's **CSS** is out of scope: classes like `grid-x`, `cell`, `button`, `reveal`, `dropdown-pane` stay. Only the JavaScript plugins are being replaced.

## Why

Foundation 6's JS (`foundation-sites`, bundled into `scripts.min.js`) depends on jQuery and is effectively unmaintained. It also blocks UI modernization. Modern browsers now provide most of what it does natively: `<dialog>`, `<details>`, the Popover API, `position: sticky`, and `IntersectionObserver`.

## Strategy

1. **Keep the markup contract.** Plugins (and the theme) write Foundation markup and call `$(el).foundation('open')`. DtUI reads the **same** data attributes and keeps the jQuery API working, so plugins don't need to change on release day.
2. **One component per release.** Each Foundation plugin is unregistered in `dt-assets/js/init-foundation.js` as its DtUI replacement lands. Foundation and DtUI run side by side until the last one is gone.
3. **Fire both old and new events.** Legacy jQuery events (`open.zf.reveal`) and new native events (`dt:modal:open`) are fired together.
4. **Deprecate quietly, then loudly.** Legacy API use is logged only when `DtUI.debug = true` (or `localStorage.dtUiDebug = '1'`). Once the theme's own code is migrated, warnings turn on by default for a deprecation window. Then the compat layer gets slimmed.
5. **Use no framework.** Vanilla modules live in `dt-assets/js/dt-ui/` and are bundled into `scripts.min.js` (`site-js`). They therefore load everywhere Foundation did, including magic-link pages, which allow-list `site-js`.

### Code layout

```
dt-assets/js/dt-ui/
  index.js              window.DtUI public API; wires everything up
  util.js               element resolution, Foundation-compatible data-option parsing, events, deprecation
  triggers.js           click delegation for data-open / data-close / data-toggle (shared by all components)
  foundation-compat.js  $.fn.foundation wrapper; components register a resolver + legacy constructors
  modal.js              Reveal replacement
  accordion.js          Accordion + AccordionMenu replacement (also takes ResponsiveAccordionTabs markup)
  tabs.js               Tabs replacement
dt-assets/scss/_dt-ui.scss
```

New components that respond to `data-open`/`data-close`/`data-toggle` register with `registerTriggerTarget()` in `triggers.js` (accordions and tabs don't: Foundation's didn't either). Every component calls `registerFoundationComponent()` (from `foundation-compat.js`, done in `index.js`) with an `init(roots)` for `$(root).foundation()`, a `resolve(element)` returning the element's instance for `$(el).foundation('method', …)`, and the legacy constructors to put on `window.Foundation`.

### Why a `<dialog>` wrapper instead of the `<dt-modal>` web component

The web components library already has `<dt-modal>`, so using it for every modal was the obvious first idea. We didn't, because this phase is about **replacing Foundation's JS without changing what plugins and the theme already depend on**. `<dt-modal>` is a different contract:

1. **Different markup.** `<dt-modal>` takes content through named shadow-DOM slots (`<div slot="content">`). The theme has 54 `<div class="reveal" data-reveal>` modals and plugins have more, including ones built as JS strings. Every one would have to be rewritten, and plugins we can't see would break on release day. DtUI keeps the existing markup and wraps it in a `<dialog>` at runtime, which is what Foundation did with its overlay `<div>`.
2. **It always calls `showModal()`.** That puts the dialog in the browser's top layer and makes everything outside it inert. Widgets that append themselves to `<body>` stop working inside modals: daterangepicker (task, filter and user modals), the genmap popover, and unknown plugin widgets. DtUI uses `dialog.show()` by default to keep Foundation's stacking. The top-layer behavior is available per modal with `data-native-modal="true"`.
3. **No Foundation API compatibility.** `<dt-modal>` opens and closes through its own `open`/`close` events and an `isOpen` property. It doesn't support `$(el).foundation('open')`, `new Foundation.Reveal()`, `$el.data('zfPlugin')`, the `open.zf.reveal`/`closed.zf.reveal` events, or `data-open`/`data-close` triggers that point at it from elsewhere on the page. Adding all of that to a Lit component would pull jQuery-era behavior into the components library, which is meant to stay framework-neutral.
4. **The look would change.** Header, padding, width and the close button are styled inside its shadow root. Foundation's `.reveal` styles and size classes (`tiny`/`small`/`large`/`full`) wouldn't apply, so every modal would change appearance at once. That belongs to the design refresh, not to a behavior-preserving infrastructure change. DtUI reuses the existing `.reveal`/`.reveal-overlay` CSS, and the modals look the same.
5. **It doesn't load everywhere modals are used.** Magic-link pages allow `site-js` by default but not `web-components` (`dt_magic_url_base_allowed_js` in `dt-reports/magic-url-base.php`). Several modals run on those pages (autolink, bulk-magic-link-sender, magic-url-setup). DtUI ships inside `site-js`, so it's available wherever Foundation was.
6. **Page-level coordination.** `<dt-modal>` sets `body.style.overflow` on its own. It doesn't do the rest of what DT modals have always done: close the other open modal (`multipleOpened: false`), keep the scroll position, return focus to the trigger, or toggle `.is-reveal-open`, which existing CSS relies on.

### Decision: which modal to use where

**Theme and plugin code uses `DtUI.modal`. `<dt-modal>` is internal to the web components library.**

- **Theme and plugins:** write `<div class="reveal" data-reveal>` markup and open it with `data-open`, `DtUI.modal.open()` or the legacy jQuery API. This applies to new modals too, not just migrated ones. The reasons above hold for new code as well: the API stays the same when the theme and plugins update at different times, the content stays in the page's normal DOM so theme CSS, forms and jQuery widgets work, and modals coordinate across the whole page.
- **Web components:** a component that needs a modal as part of how it works (for example `dt-location-map` and its `dt-map-modal`) keeps using `<dt-modal>` inside its shadow DOM. The components library must not depend on the theme, so it shouldn't call DtUI.
- **Plugins shouldn't use `<dt-modal>` directly** for their own UI. It isn't on magic-link pages by default, and it doesn't take part in DtUI's page-level coordination.

**Living with two modal systems:**

- **Look.** Both should read the same CSS custom properties: overlay colour, radius, padding, close button. Then a component's modal and a theme modal look alike. That's part of the CSS tokens and design track.
- **Keyboard.** A `<dt-modal>` opened from inside a DtUI modal (for example a location field in a form modal) is in the top layer, above the DtUI modal. DtUI ignores keydown events that come from inside any open `<dialog>` it doesn't manage. It finds them with `event.composedPath()`, which sees into shadow roots. So Escape closes only the component's modal, and Tab isn't pulled back into the DtUI modal.
- **Stacking.** The reverse case, a DtUI modal opened from inside a `<dt-modal>`, would sit under the top layer. Avoid it. A component that needs a nested modal should use `<dt-modal>` for both.

**Possible later addition:** a thin light-DOM `<dt-dialog>` element that wraps `DtUI.modal`, with no shadow DOM, if plugin authors want a tag-based API. Only build it if someone asks. The two systems may also converge during the design refresh, for example `DtUI.modal` rendering through a shared style layer. Decide that together with the design work, not as part of removing Foundation.

---

## Inventory

Counts are occurrences in the theme (excluding `vendor`, `node_modules`, `build`). The plugins scanned were the locally checked-out ones: autolink, data-reporting, family-groups, journeys, maarifa, bulk-magic-link-sender, team-module, plugin-starter-template, multisite, palm, freemium, outline-vpn, demo-content. **Community plugins we can't see will use more of this.** Treat the plugin column as a minimum.

| Foundation plugin | Theme usage | Plugin usage seen | Options in use | Replacement | Phase |
|---|---|---|---|---|---|
| **Reveal** (modals) | `data-reveal` ×54 in 34 files; `data-open` ×16; `data-close` ×93; `.foundation('open')` ×46, `'close'` ×24; `new Foundation.Reveal()` ×6; `open/closed.zf.reveal` listeners ×13; `$(document).foundation()` re-init after injecting markup ×2 (dt-storage.js) | autolink, bulk-magic-link-sender, maarifa, demo-content: markup, `.foundation('open'/'close')`, `new Foundation.Reveal()` | `data-reset-on-close` ×17, `data-v-offset` ×11, `data-close-on-click="false"`; sizes `tiny/small/medium/large/full`; global `Reveal.defaults.closeOnClick = false` | `<dialog>`-backed `DtUI.modal` | **1 ✅** |
| **Triggers** util (`data-open/close/toggle`) | Used by Reveal, Dropdown, OffCanvas | (via the above) | n/a | `dt-ui/triggers.js` | 1 ✅ (shared) |
| **AccordionMenu** | `data-accordion-menu` ×3 (metrics, user-management and add-user side menus; the old off-canvas nav had a fourth, removed in phase 3); `.foundation('down', $el)` ×17 (every metrics page) | **plugin-starter-template, journeys**: `$('#metrics-sidemenu').foundation('down', …)` (copied by every metrics plugin built from the starter) | `data-multi-expand` (ignored by Foundation's AccordionMenu, whose option is `multiOpen`, default true) | `dt-ui/accordion.js` `AccordionMenu`; compat for `'down'`/`'up'`/`'toggle'`/`'hideAll'`/`'showAll'` | **2 ✅** |
| **Accordion** | `data-accordion` ×3 + `data-accordion-item` ×11, built in JS (maps hierarchy lists in maps_library.js, dynamic-records-map.js, mapbox-coverage-map.js, then `list.foundation()`); list filters (modular-list.js, `new Foundation.Accordion()`); code reads/writes `.accordion-item.is-active` | none seen | `allowAllClosed: true` + `slideSpeed: 100` passed to `new Foundation.Accordion()` (list filters) | `dt-ui/accordion.js` `Accordion`, same classes | **2 ✅** |
| **Tabs** | `data-tabs` ×3 (list filter modal `#filter-tabs`, user modal `#example-tabs`, dispatcher `#assign-role-tabs`); `change.zf.tabs` listener in modular-list.js; modular-list toggles `.tabs-panel.is-active` itself; user-management.js binds to the generated link id `#dmm-label` | none seen | `data-tabs-target` | `dt-ui/tabs.js`; fires `change.zf.tabs` with `($tab, $panel)` | **2 ✅** |
| **ResponsiveAccordionTabs** | archive-template.php ×2 (list filter tabs: `accordion medium-tabs large-accordion`) | none seen | | Plain accordion (see below) | **2 ✅** |
| **Dropdown** (pane) | `data-dropdown` ×3 (notifications pane, mobile add-new, comment reactions built in comments.js); `data-toggle` ×4 | none seen | `data-position`, `data-alignment`, `data-hover`, `data-hover-pane`, `data-close-on-click`; `.foundation('close')` on mobile add-new | Popover API (`popover` + anchor positioning, with a JS position fallback) | 4 |
| **DropdownMenu** | `data-dropdown-menu` ×6 (top nav "More", list bulk-actions, details bar, module-access) | none seen | `data-click-open`, `dropdownmenu-arrow-color` | CSS `:hover`/`:focus-within` + a small click/keyboard script | 4 |
| **OffCanvas** | header.php + nav-offcanvas.php (mobile nav). The `.off-canvas-wrapper` (`overflow: hidden`) wrapped the whole page and broke CSS `position: sticky` everywhere. | demo-content appends modals to `.off-canvas-content`. **share-app**, **streams** (`magic/magic-reports.php`), **reporting-app** (`magic/portal.php`), **prayer-list** (`magic-link/prayer-list-daily.html`) and **saturation-map** (`pages/pray/action-global-map.php`, `action-custom-map.php`, `pages/race/big-map.php`) have their own `data-off-canvas` menus and panels on magic link pages, which load the theme's `site-js`. dt-learn sets `height: 100%` on `.off-canvas-wrapper` / `.off-canvas-content`. autolink and dashboard hook `off_canvas_menu_options`, which the theme stopped reading in #1203 (both navs use `dt_nav` / `desktop_navbar_menu_options`). | | `<dialog>` drawer (`DtUI.drawer`) | 3 ✅ theme. Plugin use deprecated (console warning); removed in 6 |
| **ResponsiveToggle** | nav-topbar.php ×1 (`data-responsive-toggle='top-bar-menu'`). Never registered in `init-foundation.js`, so it did nothing. | none seen | | Removed (the mobile and desktop bars already use `show-for-small-only` / `hide-for-small-only`) | 3 ✅ |
| **Sticky** | top bar, list page header, settings side nav (×3) | **prayer-list**: `data-sticky` title bar on its daily magic link page (`magic-link/prayer-list-daily.html`), inside its own `.off-canvas-wrapper` | `data-margin-top`, `data-top-anchor`, `data-sticky-on`, `data-options` | `position: sticky` (CSS only, `_dt-ui-layout.scss`) | 3 ✅ theme (moved up from 4: it depends on removing the off-canvas wrapper). Plugin use deprecated (console warning); removed in 6 |
| **Magellan** | template-settings.php ×6 targets | **plugin-starter-template** profile-settings tile. `template-settings.php:601` **documents `data-magellan-target` for plugins**, so treat it as a public contract | | `scroll-margin-top` + `IntersectionObserver` for active-link highlighting; keep reading `data-magellan-target` | 5 |
| **SmoothScroll** | template-settings.php ×1 | none seen | `data-offset` | `scroll-behavior: smooth` + `scroll-margin-top` | 5 |
| **MediaQuery** util | `Foundation.MediaQuery.only('small')` ×2 (modular-list.js), `.current` ×1 (footer-scripts.js) | none seen | | `DtUI.media.is('small')` on top of `matchMedia`, using the same breakpoints as `_settings.scss` | 5 |
| Drilldown, Equalizer, Toggler, ResponsiveMenu | **Registered but no markup anywhere** | none seen | | Unregister; leave a no-op compat stub with a warning | 5 |
| Tooltip | `data-tooltip` ×12 (settings, details bar, magic-url setup, admin tabs) | none seen | | **Already broken: Tooltip isn't imported**, so these show nothing. Fix with `title`, or a small popover-based tooltip | 6 (optional fix) |
| Abide (form validation) | `data-abide` ×5 (login, new user) | none seen | | **Already inert: not imported.** Native constraint validation is what actually runs. Remove the attributes | 6 (cleanup) |

### Things to know

- **Bare `data-reset-on-close` has never done anything.** jQuery's `.data()` reads an empty attribute as `""`, which is falsy, so Foundation skipped the reset. DtUI uses the same parsing to keep behavior identical. Only `data-reset-on-close="true"` resets, and that rewrites the modal's `innerHTML` (dropping event handlers), just like Foundation did.
- **Modals don't use `showModal()` by default.** A top-layer modal dialog makes everything outside it inert. Widgets that append to `<body>` would sit underneath and stop responding: daterangepicker (task modal, filter modal, user modal), the genmap popover, and unknown plugin widgets. DtUI uses `dialog.show()` with Foundation's z-index, focus trap and Escape handling. `data-native-modal="true"` opts in per modal. Flip the default once body-appended widgets are gone (e.g. replaced by `dt-*` web components).
- **Duplicate modal ids exist** (`revert-modal` appears twice on the contact record page). This was already the case and is harmless, but worth cleaning up.
- **ResponsiveAccordionTabs is gone; its elements are plain accordions.** Both uses (`#list-filter-tabs` and the split-by summary, archive-template.php) say `accordion medium-tabs large-accordion`. With Foundation, at 640–1023px the list filter `<ul>` got the `tabs` class instead of `accordion` (a 1px border, otherwise still the accordion modular-list.js builds), and **resizing across 640px after load rearranged the already-built filter markup into a tabs layout**, which broke the filter list. Nobody asked for tabs there, so DtUI uses the base (small-screen) rule at every width. A `[data-responsive-accordion-tabs]` whose base rule is `tabs` would become DtUI tabs. `Foundation.ResponsiveAccordionTabs` returns the matching instance.
- **jQuery event binding.** jQuery's `.click()` / `.trigger('click')` on an `<a>` runs jQuery handlers but never dispatches a native click (jQuery skips the native default for links). The theme opens list-filter tabs and filter-modal tabs that way, so DtUI binds accordion and tabs listeners through jQuery when it's loaded (`listen()` in util.js) and falls back to `addEventListener` without it.
- The theme's own JS never triggers `*.zf.trigger` events manually, so DtUI doesn't listen for them. It uses its own click delegation instead. Listening as well would double-fire with Foundation's still-loaded Triggers util and cancel out `data-toggle`.

---

## Phases

Each phase is one PR and ships in a theme release. Every phase follows the same pattern:

1. Add `dt-ui/<component>.js`, register it with `triggers.js` / `foundation-compat.js`, and add any CSS to `_dt-ui.scss`.
2. Unregister the Foundation plugin in `init-foundation.js`.
3. Test every theme usage from the inventory, plus the plugins above, in the browser.
4. Release notes: say what changed and which legacy API keeps working.

The theme's own call sites (`.foundation('open')` → `DtUI.modal.open()`) can be migrated in any later PR. Nothing depends on that happening first.

### Phase 1: Modal ✅ (merged, #2949)

- `DtUI.modal.open/close/toggle/get/init`, and the `Modal` class.
- Compat: `$(el).foundation('open'|'close'|'toggle'|'_destroy')`, `$(document).foundation()` re-init, `new Foundation.Reveal($el)`, `Foundation.Reveal.defaults`, `$el.data('zfPlugin')`, `open.zf.reveal`/`closed.zf.reveal`, `.is-reveal-open`/`.zf-has-scroll` on `<html>`, `aria-hidden` updates, Foundation's `vOffset` positioning, multipleOpened=false behavior, focus restore, `data-options="key:value;"` parsing, `closed.zf.reveal` fired after the content reset and focus restore, and a bare `data-close` closing the modal unless it's inside a `[data-closable]` (it passes through accordions, tabs and dropdowns, as with Foundation).
- Verified on dtplayground (list page + contact record, desktop + 390px mobile):
  - All 11 list-page and 27 record-page reveals initialize.
  - The filter modal opens via `data-open`, via `.foundation('open')` and via a real click.
  - It closes via Escape, via bare `data-close` and via `.foundation('close')`.
  - Opening a second modal closes the first. Scroll position is preserved.
  - Tab focus is trapped and focus returns to the trigger.
  - Markup injected at runtime + `$(document).foundation()` works, with no leftover overlays.
  - `new Foundation.Reveal()` returns the same instance.
  - Choosing a date in the body-appended daterangepicker inside the task modal works.
  - The page looks visually identical to the Foundation build and produces no console errors.
- Full manual checklist: [foundation-js-removal-modal-tests.md](foundation-js-removal-modal-tests.md).
- Still to test before release: magic-link pages (autolink and bulk-magic-link-sender mapbox modal), dt-storage upload modal, release-notification modal, genmap modals, user-initial-setup, maarifa tile, demo-content install modal.

### Phase 2: Accordion, AccordionMenu, Tabs ✅ (branch `foundation-js-removal-p2-accordion-tabs`)

- `DtUI.accordion.open/close/toggle(pane)` (pane = `.accordion-content`, its `.accordion-item`, id, selector or jQuery), `.get`, `.init`; `DtUI.accordionMenu.open/close/toggle(menu, submenu)`, `.get`, `.init`; `DtUI.tabs.select(panel)` or `select(tabs, panel)`, `.get`, `.init`; classes `Accordion`, `AccordionMenu`, `Tabs`.
- Markup and classes unchanged: `accordion-item`, `is-active` (items, submenus, tab titles and panels), `accordion-content` shown with an inline `display` (Foundation's CSS hides it), `tabs-title`, `tabs-panel`, and the Nest classes AccordionMenu adds (`is-accordion-submenu`, `is-accordion-submenu-parent`, `submenu`, `is-submenu-item`, `data-submenu`), which Foundation's accordion-menu CSS uses. ARIA attributes match Foundation's. Ids derived from existing markup match too, including `<hash>-label` tab link ids, which theme code selects (`#dmm-label`, the filter field search); ids generated for elements without one use a different pattern (`accordion-…`, `acc-menu-…`) than Foundation's random `xxxxxx-accordion`, and nothing selects those.
- Compat:
  - `$(el).foundation('down'|'up'|'toggle', $target)` on accordions and accordion menus, `'hideAll'`/`'showAll'` on menus, `'selectTab'` on tabs, `'_destroy'` on all. Calls on elements with no instance yet create it from the markup. A call on an empty collection still throws Foundation's ReferenceError, as before.
  - `$(root).foundation()` initializes `[data-accordion]`, `[data-accordion-menu]`, `[data-tabs]` and `[data-responsive-accordion-tabs]` inside and including the root. Each element is wrapped in its own try/catch and existing instances are skipped, like Foundation's reflow.
  - `new Foundation.Accordion/AccordionMenu/Tabs/ResponsiveAccordionTabs($el, options)` returns the DtUI instance. On an existing instance it merges the options and re-scans the items, because modular-list.js rebuilds the filter accordion and calls the constructor again. `.defaults` objects are exposed. `$el.data('zfPlugin')` is set.
  - Events: `down.zf.accordion`/`up.zf.accordion` (argument: the content pane), `down.zf.accordionMenu`/`up.zf.accordionMenu`, `change.zf.tabs` (`$tab, $panel`), `collapse.zf.tabs`. Native: `dt:accordion:down|up`, `dt:accordion-menu:down|up`, `dt:tabs:change|collapse`, all bubbling, with the instance and elements in `detail`.
  - Options: Accordion `slideSpeed`, `multiExpand`, `allowAllClosed`; AccordionMenu `slideSpeed`, `multiOpen`; Tabs `activeCollapse`, `wrapOnKeys`, `linkClass`, `linkActiveClass`, `panelClass`, `panelActiveClass`. Read from `data-*` / `data-options` like Foundation.
  - Keyboard: Accordion Enter/Space/↑/↓/Home/End; AccordionMenu Enter/Space/↑/↓/←/→/Escape; Tabs Enter/Space/arrows (with wrap).
- Deliberate differences:
  - **ResponsiveAccordionTabs** is a plain accordion at every width (see "Things to know").
  - Items marked `.is-active` in the markup open **instantly on init** instead of sliding open on page load.
  - Tabs look up panels **only inside the `[data-tabs-content]` container**. Foundation closed panels and set their ARIA through a page-wide id lookup, which hit the wrong element when a field key was also an id elsewhere on the page (the list page's `change.zf.tabs` handler works around that, and still runs).
  - Slides use the Web Animations API (height, vertical padding and margins, like jQuery's slideDown/slideUp) and are skipped with `prefers-reduced-motion`.
  - Not implemented, because nothing in DT or the scanned plugins uses them: `deepLink`/`updateHistory`/`deepLinkSmudge`, Tabs `matchHeight`/`autoFocus`, AccordionMenu `submenuToggle`/`parentLink`, the `mutateme.zf.trigger` Tabs fired on `[data-mutate]` children. Tabs' destroy no longer hides the titles and panels.
- Removed from `init-foundation.js`: Accordion, AccordionMenu, Tabs, ResponsiveAccordionTabs. (Foundation's ResponsiveMenu still imports its own AccordionMenu; it has no markup in DT and goes in phase 5.)
- Verified: lint, Prettier, build, and a jsdom run of the bundle with jQuery (menu `down` routing, list-filter rebuild through `new Foundation.Accordion` + jQuery `.click()`, nested split-by opening, `change.zf.tabs` arguments, duplicate-id panels, maps `list.foundation()`, the DtUI API, keyboard). Manual browser testing done against [foundation-js-removal-phase2-tests.md](foundation-js-removal-phase2-tests.md).

### Phase 3: Mobile nav (OffCanvas) and Sticky ✅ (merged, #2951, released in v1.84.0)

OffCanvas and Sticky are done together because one blocked the other: the off-canvas layout wrapped the whole page in `.off-canvas-wrapper`, whose `overflow: hidden` makes CSS `position: sticky` impossible. That is why the theme needed Foundation's JS Sticky.

- **Page wrapper.** `.off-canvas-wrapper` is gone. The content wrapper keeps the `off-canvas-content` class (plus `dt-page-content`), because release notifications, user initial setup and demo-content append modals to it. It uses `overflow-x: clip`, which clips wide content like before without breaking sticky.
- **Mobile nav.** A new slide-in drawer, `dt-assets/parts/nav-mobile.php` (was `nav-offcanvas.php`), driven by `DtUI.drawer` (`dt-ui/drawer.js`):
  - A `<dialog>` opened with `showModal()`, so the page behind is inert, focus stays inside (or goes to the browser's own toolbar) and Escape closes it. A backdrop click or the × button also closes it, and it closes when the window widens to the desktop layout (`data-close-media`).
  - It keeps `id="off-canvas"`, so `data-open="off-canvas"` and `$('#off-canvas').foundation('open'|'close'|'toggle')` keep working (via `$el.data('zfPlugin')`).
  - The same menu data as the desktop nav (`dt_default_menu_array()`). It marks the current page with `aria-current="page"`, shows each settings item's own icon, and slides in from the right in RTL.
  - The menu button gets `aria-label`, `aria-controls` and `aria-expanded`.
  - The drawer has no `data-accordion-menu` any more. Its submenus were always expanded.
- **Sticky (CSS).** Desktop: the main `header.header` (`.dt-page-content > header.header`, not the `<noscript>` and outdated-browser notices that reuse the class) is `position: sticky` (CSS sticky only works within the parent, so the whole header sticks, including the record details bar and anything hooked into `dt_nav_add_before`/`after`). The list actions bar (`.dt-sticky-list-actions`) sticks right below the header, and the settings side nav (`.dt-sticky-settings-nav`) 1rem below it. The header's height comes from `dt-ui/layout.js`, which publishes `--dt-header-height` and `--dt-title-bar-height` on `<html>` (kept current with a `ResizeObserver`), so a taller header (a plugin banner, wrapping nav items) doesn't cover them. The header has `z-index: 10`, above the actions bar (9), so its dropdowns open over it. All three use `--wp-admin--admin-bar--height`, so they sit below the WordPress admin bar when it shows. Mobile is unchanged: nothing sticks.
- **Nav color.** The drawer header and highlights use the Sass `$primary-color`, like the top nav, not `var(--primary-color)`: plugins redefine that custom property for their own pages (Dashboard sets it to `#2c2c2c`).
- **Plugins: OffCanvas and Sticky stay registered, deprecated.** Several plugins' magic link pages have their own Foundation off-canvas menus and panels: share-app, streams, reporting-app, prayer-list and saturation-map. prayer-list's daily page also has a `data-sticky` title bar (see the inventory). Magic links load the theme's `site-js`, so both plugins stay registered for them until they migrate. Each is registered as a subclass (`DeprecatedOffCanvas`, `DeprecatedSticky` in `init-foundation.js`) that logs one `console.warn` per page, naming the element, the first time one starts. The theme itself uses neither (no `data-off-canvas` or `data-sticky` in its markup), so theme pages log nothing. The `div.sticky-container { z-index: 1 }` rule in `_main.scss` is kept for the same reason. share-app already has a PR (branch `replace-offcanvas-menu-with-tabs`) that replaces its menu with two plain links at the top (Share / My Map).
- **Wrapper audit.** Everything found that referenced the wrapper: modals appended to `.off-canvas-content` (theme release notifications and initial setup, demo-content), which is kept; dt-learn's `height: 100%` on `.off-canvas-wrapper, .off-canvas-content`, which still works because `.off-canvas-content` is now a direct child of `<body>`; share-app's own `.off-canvas-wrapper` on a magic link page, which doesn't use `header.php`. Foundation's remaining `.off-canvas-content` CSS only applies with the state classes OffCanvas JS adds when it is used, so it does nothing to the theme's wrapper.
- **Removed:** the theme's `data-off-canvas` and `data-sticky` markup, the `data-responsive-toggle` attribute (ResponsiveToggle was never registered), the `footer-scripts.js` workaround that stripped sticky from the mobile title bar, and the unused `#wpadminbar.add` line.
- **Notes for plugin authors** (for the PR description and release notes):
  - On desktop, the whole page header now sticks, not just the top nav. That includes the record details bar and anything a plugin hooks into `dt_nav_add_before` / `dt_nav_add_after` (banners, notices). Keep those short, or hide them once read: on short screens the header, details bar and list actions bar together take up more of the screen. Mobile is unchanged.
  - Foundation OffCanvas (`data-off-canvas`) and Sticky (`data-sticky`) are deprecated. They still work, but log a console warning. See the migration notes below.
  - The page no longer has the `.off-canvas-wrapper` element. `.off-canvas-content` is still there, so appending modals to it keeps working.
- **Migrating a plugin off OffCanvas and Sticky** (what the console warnings point to):
  - For a menu of a few links, use plain links or buttons on the page (what share-app did). This works with any theme version.
  - For a slide-in panel, use `<dialog id="my-panel" class="dt-drawer" data-dt-drawer>` with a `.dt-drawer__panel` inside, and open it with `data-open="my-panel"` / `data-close` or `DtUI.drawer.open('my-panel')`. Copy the structure of `dt-assets/parts/nav-mobile.php`. This needs a theme version that has `DtUI.drawer`.
  - For Sticky, use CSS `position: sticky; top: 0` on the element. CSS sticky doesn't work inside an ancestor with `overflow: hidden`, such as Foundation's `.off-canvas-wrapper`, so remove the off-canvas layout first (or use `overflow-x: clip` instead). This works with any theme version.
- Manual checklist: [foundation-js-removal-mobile-nav-tests.md](foundation-js-removal-mobile-nav-tests.md).
- **Later:** a bottom tab bar for mobile (the top 3–4 nav items, with the rest in a "More" sheet) is a candidate for the design refresh. `DtUI.drawer` can be reused for the "More" sheet.

### Phase 4: Dropdown, DropdownMenu

- Dropdown panes → Popover API. `data-toggle="id"` goes through `triggers.js`. Leave non-DtUI `data-toggle` values alone; some plugins use Bootstrap-style `data-toggle="dropdown"`.
- Keep `.foundation('close')` working on panes (footer-scripts.js and others use it).
- The top nav is on every page, so test it on mobile and with an RTL language. The notification dropdown is positioned inside the sticky `<header>` since phase 3; check its position when scrolled.

### Phase 5: Magellan, SmoothScroll, MediaQuery; drop unused plugins

- These are mostly CSS. Keep honoring `data-magellan-target`, because the settings page documents it for plugins.
- Provide `DtUI.media` and a `Foundation.MediaQuery` shim (`current`, `only`, `atLeast`, `is`).
- Remove Drilldown, Equalizer, Toggler and ResponsiveMenu.

### Phase 6: Remove `foundation-sites` JS

- Delete `init-foundation.js`. `foundation-compat.js` becomes a stand-alone stub providing `window.Foundation` + `$.fn.foundation`. It routes to DtUI and warns for anything else instead of throwing.
- Optional: fix `data-tooltip` (currently broken) and delete inert `data-abide` attributes.
- Turn deprecation warnings on by default. Publish a plugin migration note (see below) on the developer docs and in release notes.
- Later, after a deprecation window: decide how much of the compat layer to keep permanently. It's small, so keeping it for a long time is cheap.

---

## Plugin author guide (draft)

Existing Foundation markup and calls keep working. For new code, use `DtUI.modal` for your plugin's modals rather than the `<dt-modal>` web component (see [Decision: which modal to use where](#decision-which-modal-to-use-where)):

```html
<div class="reveal" id="my-modal" data-reveal>
  <h3>Title</h3>
  <button class="close-button" data-close type="button" aria-label="Close">&times;</button>
</div>
<button data-open="my-modal" class="button">Open</button>
```

```js
DtUI.modal.open('my-modal');          // id, selector, element or jQuery object
DtUI.modal.close('#my-modal');
document.getElementById('my-modal')
  .addEventListener('dt:modal:closed', () => { /* ... */ });
```

| Instead of | Use |
|---|---|
| `$('#m').foundation('open')` | `DtUI.modal.open('m')` |
| `new Foundation.Reveal($el)` | nothing (any `[data-reveal]` is picked up), or `DtUI.modal.init(el)` for markup injected later |
| `$(document).foundation()` after injecting a modal | nothing needed (opening initializes it on demand), or `DtUI.modal.init(container)` |
| `.on('closed.zf.reveal', …)` | `addEventListener('dt:modal:closed', …)` |

Accordions, accordion menus and tabs keep their Foundation markup too:

| Instead of | Use |
|---|---|
| `$('#metrics-sidemenu').foundation('down', $('#my-menu'))` | `DtUI.accordionMenu.open('metrics-sidemenu', 'my-menu')` |
| `$('#acc').foundation('down', $pane)` / `'up'` / `'toggle'` | `DtUI.accordion.open(pane)` / `.close(pane)` / `.toggle(pane)` (the pane or its `.accordion-item`) |
| `$('#tabs').foundation('selectTab', 'panel-id')` | `DtUI.tabs.select('tabs', 'panel-id')` |
| `new Foundation.Accordion($el, opts)` / `$(container).foundation()` after building markup | `DtUI.accordion.init(container)` (and `DtUI.tabs.init`, `DtUI.accordionMenu.init`) |
| `.on('change.zf.tabs', (e, $tab, $panel) => …)` | `addEventListener('dt:tabs:change', (e) => e.detail.tab / e.detail.panel)` |
| `.on('down.zf.accordion', …)` | `addEventListener('dt:accordion:down', …)` |

Set `DtUI.debug = true` in the console to see which legacy calls your plugin makes.
