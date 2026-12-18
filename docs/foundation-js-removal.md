# Removing Foundation JS (DtUI)

Status: **Phase 1 (Modal) implemented, not yet released.** Foundation's **CSS** is out of scope: classes like `grid-x`, `cell`, `button`, `reveal`, `dropdown-pane` stay. Only the JavaScript plugins are being replaced.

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
  foundation-compat.js  $.fn.foundation wrapper + window.Foundation.Reveal shim
  modal.js              Reveal replacement
dt-assets/scss/_dt-ui.scss
```

New components register with `registerTriggerTarget()` in `triggers.js`. Each component should expose `open/close/toggle` controllers and add a branch in `foundation-compat.js`.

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
| **AccordionMenu** | `data-accordion-menu` ×4 (off-canvas nav, metrics + user-management side menus); `.foundation('down', $el)` ×12 (every metrics page) | **plugin-starter-template, journeys**: `$('#metrics-sidemenu').foundation('down', …)` (copied by every metrics plugin built from the starter) | `data-multi-expand` | Nested `<ul>` + toggle buttons, or `<details>`; compat for `'down'`/`'up'` | 2 |
| **Accordion** | `data-accordion` ×18 / `data-accordion-item` ×11 (list filters, maps legends built in JS, user templates); code reads/writes `.accordion-item.is-active` | none seen | `data-multi-expand`, `data-allow-all-closed` | Keep `.accordion-item`/`is-active` classes, vanilla toggle | 2 |
| **Tabs** | `data-tabs` ×6 (filter modal, user management, assign-role); `change.zf.tabs` listener in modular-list.js; modular-list toggles `.tabs-panel.is-active` itself | none seen | `data-tabs-target` | ~60-line vanilla tabs with ARIA; fire `change.zf.tabs` | 2 |
| **ResponsiveAccordionTabs** | archive-template.php ×2 (list filter tabs: `accordion medium-tabs large-accordion`) | none seen | | Probably just the accordion (the config is accordion at every size *except* medium); confirm with design | 2 |
| **Dropdown** (pane) | `data-dropdown` ×3 (notifications pane, mobile add-new, comment reactions built in comments.js); `data-toggle` ×4 | none seen | `data-position`, `data-alignment`, `data-hover`, `data-hover-pane`, `data-close-on-click`; `.foundation('close')` on mobile add-new | Popover API (`popover` + anchor positioning, with a JS position fallback) | 3 |
| **DropdownMenu** | `data-dropdown-menu` ×6 (top nav "More", list bulk-actions, details bar, module-access) | none seen | `data-click-open`, `dropdownmenu-arrow-color` | CSS `:hover`/`:focus-within` + a small click/keyboard script | 3 |
| **OffCanvas** | header.php + nav-offcanvas.php (mobile nav) | none seen | | `<dialog>` drawer (could reuse modal internals) | 3 |
| **ResponsiveToggle** | nav-topbar.php ×1 (`data-responsive-toggle='top-bar-menu'`) | none seen | | Few lines of JS plus a media query | 3 |
| **Sticky** | top bar, list page header, settings side nav (×3) | none seen | `data-margin-top`, `data-top-anchor`, `data-sticky-on`, `data-options` | `position: sticky` (CSS only) | 4 |
| **Magellan** | template-settings.php ×6 targets | **plugin-starter-template** profile-settings tile. `template-settings.php:601` **documents `data-magellan-target` for plugins**, so treat it as a public contract | | `scroll-margin-top` + `IntersectionObserver` for active-link highlighting; keep reading `data-magellan-target` | 4 |
| **SmoothScroll** | template-settings.php ×1 | none seen | `data-offset` | `scroll-behavior: smooth` + `scroll-margin-top` | 4 |
| **MediaQuery** util | `Foundation.MediaQuery.only('small')` ×2 (modular-list.js), `.current` ×1 (footer-scripts.js) | none seen | | `DtUI.media.is('small')` on top of `matchMedia`, using the same breakpoints as `_settings.scss` | 4 |
| Drilldown, Equalizer, Toggler, ResponsiveMenu | **Registered but no markup anywhere** | none seen | | Unregister; leave a no-op compat stub with a warning | 4 |
| Tooltip | `data-tooltip` ×12 (settings, details bar, magic-url setup, admin tabs) | none seen | | **Already broken: Tooltip isn't imported**, so these show nothing. Fix with `title`, or a small popover-based tooltip | 5 (optional fix) |
| Abide (form validation) | `data-abide` ×5 (login, new user) | none seen | | **Already inert: not imported.** Native constraint validation is what actually runs. Remove the attributes | 5 (cleanup) |

### Things to know

- **Bare `data-reset-on-close` has never done anything.** jQuery's `.data()` reads an empty attribute as `""`, which is falsy, so Foundation skipped the reset. DtUI uses the same parsing to keep behavior identical. Only `data-reset-on-close="true"` resets, and that rewrites the modal's `innerHTML` (dropping event handlers), just like Foundation did.
- **Modals don't use `showModal()` by default.** A top-layer modal dialog makes everything outside it inert. Widgets that append to `<body>` would sit underneath and stop responding: daterangepicker (task modal, filter modal, user modal), the genmap popover, and unknown plugin widgets. DtUI uses `dialog.show()` with Foundation's z-index, focus trap and Escape handling. `data-native-modal="true"` opts in per modal. Flip the default once body-appended widgets are gone (e.g. replaced by `dt-*` web components).
- **Duplicate modal ids exist** (`revert-modal` appears twice on the contact record page). This was already the case and is harmless, but worth cleaning up.
- The theme's own JS never triggers `*.zf.trigger` events manually, so DtUI doesn't listen for them. It uses its own click delegation instead. Listening as well would double-fire with Foundation's still-loaded Triggers util and cancel out `data-toggle`.

---

## Phases

Each phase is one PR and ships in a theme release. Every phase follows the same pattern:

1. Add `dt-ui/<component>.js`, register it with `triggers.js` / `foundation-compat.js`, and add any CSS to `_dt-ui.scss`.
2. Unregister the Foundation plugin in `init-foundation.js`.
3. Test every theme usage from the inventory, plus the plugins above, in the browser.
4. Release notes: say what changed and which legacy API keeps working.

The theme's own call sites (`.foundation('open')` → `DtUI.modal.open()`) can be migrated in any later PR. Nothing depends on that happening first.

### Phase 1: Modal ✅ (this change)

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

### Phase 2: Accordion, AccordionMenu, Tabs

- Keep classes `accordion-item`, `is-active`, `tabs-title`, `tabs-panel`. The theme JS reads and writes them directly.
- Compat: `.foundation('down', $target)` / `'up'` / `'toggle'` on accordion menus. **Plugins built from the starter template call this.** Fire `change.zf.tabs`. `$(container).foundation()` must initialize accordions built in JS (the maps libraries do this).
- Decide what ResponsiveAccordionTabs should become (see the inventory).

### Phase 3: Dropdown, DropdownMenu, OffCanvas, ResponsiveToggle

- Dropdown panes → Popover API. `data-toggle="id"` goes through `triggers.js`. Leave non-DtUI `data-toggle` values alone; some plugins use Bootstrap-style `data-toggle="dropdown"`.
- Keep `.foundation('close')` working on panes (footer-scripts.js and others use it).
- The top nav and off-canvas are on every page, so test them on mobile and with an RTL language.

### Phase 4: Sticky, Magellan, SmoothScroll, MediaQuery; drop unused plugins

- These are mostly CSS. Keep honoring `data-magellan-target`, because the settings page documents it for plugins.
- Provide `DtUI.media` and a `Foundation.MediaQuery` shim (`current`, `only`, `atLeast`, `is`).
- Remove Drilldown, Equalizer, Toggler and ResponsiveMenu.

### Phase 5: Remove `foundation-sites` JS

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

Set `DtUI.debug = true` in the console to see which legacy calls your plugin makes.
