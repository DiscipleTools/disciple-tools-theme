# Accordion, AccordionMenu and Tabs test checklist (DtUI phase 2)

Manual test list for the Foundation Accordion / AccordionMenu / Tabs / ResponsiveAccordionTabs → `DtUI.accordion` / `DtUI.accordionMenu` / `DtUI.tabs` replacement. See [foundation-js-removal.md](foundation-js-removal.md).

Grouped by page. Each entry: what to do, what to check, source file:line.

## Before you start

- Set `DtUI.debug = true` in the console to see which legacy calls each page makes (optional).
- Keep the console open. Any error is a failure.
- Do one pass on desktop (≥ 1024px). Spot-check the list page at **medium width (640–1023px)** and on mobile (< 640px); see the ResponsiveAccordionTabs note below.
- Quick sanity check on any page: `DtUI.accordion`, `DtUI.accordionMenu`, `DtUI.tabs` exist, and `typeof Foundation.Accordion`, `Foundation.AccordionMenu`, `Foundation.Tabs` are `"function"`.

## Check on every accordion / tabs component

- [x] It looks the same as before on load: the same item/tab is open, and the closed ones are hidden.
- [x] Clicking a title opens it with a short slide. With single-expand accordions the previously open item closes.
- [x] Keyboard: Tab to a title, **Enter/Space** toggles it. Accordions: **↑/↓** move between titles (and open them). Tabs: **←/→/↑/↓** switch tabs and wrap around.
- [x] ARIA: open titles have `aria-expanded="true"` (accordions) or `aria-selected="true"` (tabs); closed panels have `aria-hidden="true"`.

---

## List page: `/contacts`, `/groups` (any post type list)

**List filter accordion** (`#list-filter-tabs`). Built in JS by `setup_filters()` and initialized with `new Foundation.Accordion(…, { slideSpeed: 100, allowAllClosed: true })`. It also carries `data-responsive-accordion-tabs`, which DtUI now treats as a plain accordion.

- [x] On load, the tab of the last-used filter is open and its filter is checked. `modular-list.js:186-205`, `modular-list.js:728-740`
- [x] Click each tab title (Default, custom post-type tabs, **Split By**, **Custom Filters**): it opens, the others close, and the first filter of that tab loads records (theme handler on `.accordion-title`). `modular-list.js:225-234`
- [x] Click the open tab's title again: it closes (allowAllClosed). Then open another.
- [x] Refresh-triggered rebuild: change a record so counts refresh, or save a custom filter (filter modal → **Save**). The accordion is rebuilt and the same tab stays open (`selected_tab` click after `new Foundation.Accordion`). `modular-list.js:621`, `modular-list.js:2346-2360`
- [x] Save a new custom filter while another tab is open: the **Custom Filters** tab opens and the new filter is checked. `modular-list.js:2357-2360`, `modular-list.js:2388`
- [x] Delete and edit icons on a saved filter still work (inside the accordion content). `modular-list.js:694-712`
- [x] **Split By** tab: choose a field, click **Go**. The "Summary" box (a nested `.split-by-current-filter-accordion`, opened by the outer accordion's init) shows the per-option counts; clicking an option filters the list. `archive-template.php:325-335`, `modular-list.js:2642-2724`
- [x] **Medium width (640–1023px)**, reload the page there: the filters render as an accordion (not as horizontal tabs). Resize across 640px and 1024px: the filter list is not rearranged or broken. (Foundation used to convert it to tabs at medium width, see the doc.) `archive-template.php:216`
- [x] Mobile (< 640px): the filters panel still opens and works.

**Filter modal tabs** (`#filter-tabs`, vertical tabs). Open with **Filter** / "Create custom filter".

- [x] The first field is selected on open; clicking another field on the left shows its panel on the right and hides the previous one. `archive-template.php:934-955`
- [x] Only one panel is visible at a time, including for fields whose key also appears elsewhere on the page (e.g. `assigned_to`, `tags`, `location_grid`). The theme's `change.zf.tabs` handler still runs. `modular-list.js:2289-2294`
- [x] Type in the field search box: the field list filters and the first visible field is selected (`.trigger('click')` on its link). `modular-list.js:277-300`
- [x] Field link ids are `<field>-label` (the search relies on them): `$('#filter-tabs a').first().attr('id')`. `modular-list.js:241-249`
- [x] Add a filter value in two different fields, then **Filter**: the query includes both.

## Record page: `/contacts/{id}` (dispatcher or user with `dt_all_access_contacts`, access module on)

**Assign-to tabs** (`#assign-role-tabs`, horizontal tabs without panels) in `#assigned_to_user_modal`.

- [x] Open the modal from the **Assigned To** field's dispatcher button. "Multipliers" tab is active. `module-access.js:128`
- [x] Click each role tab (Multipliers, Dispatchers, Digital Responders…): the active tab changes, the user list reloads for that role and the search placeholder updates. `module-access.php:564-570`, `module-access.js:156-160`
- [x] No other element on the page gets `is-active` / `aria-hidden` toggled by the tabs (they have no `[data-tabs-content]`).

## Metrics: `/metrics/...`

**Side menu** (`#metrics-sidemenu`, `data-accordion-menu`). Every metrics page opens its section with `$('#metrics-sidemenu').foundation('down', $('#<section>-menu'))`.

- [x] On each page below, the matching section is expanded on load, and the parent's arrow points down (`aria-expanded="true"` on the parent `<li>`).
- [x] Click a section title (e.g. **Personal**, **Project**): it toggles open/closed, other open sections stay open (multiOpen). Clicking a child link navigates.
- [x] Keyboard: **↓/↑** move between visible links, **→** opens a section, **←** closes it, **Escape** closes all.
- [x] Mobile: the "Menu" chevron still shows/hides the menu (`template-metrics.php:27-38`).

Pages (each calls `foundation('down', …)`):

- [x] Personal → Overview `dt-metrics/personal/overview.js:20`, Activity Highlights `activity-highlights.js:16`, Activity Log `activity-log.js:18`
- [x] Project → Time charts `dt-metrics/records/time-charts.js:50`, Date range activity `date-range-activity.js:40`, Tags/select charts `select-tags-charts.js:40`, Generation map `genmap.js:19`, Dynamic map `dynamic-records-map.js:2266`
- [x] Access → Sources `dt-metrics/contacts/sources.js:2`, Critical path `dt-metrics/combined/critical-path.js:22`, Site links `combined/site-links.js:7` (all open `#access-menu`)
- [x] Project → Hover map `dt-metrics/combined/hover-map.js:4`, Locations list `combined/locations-list.js:5`

Switched off in `dt-metrics/metrics.php`, so not testable in the UI: Contacts overview (`contacts/overview.js:11`), Groups overview (`groups/overview.js:11`), Daily activity (`combined/daily-activity.js:7`) and the contacts, groups and combined Mapbox maps. `dt-metrics/common/maps_library.js:847` is reached only from the Coverage map (User management below).
- [x] Mapping (`/metrics/mapping/`): the **Mapping** section (parent link `href=""`) toggles instead of reloading. `dt-mapping/mapping.php:144-151`

**Maps hierarchy accordion** (built in JS, then `list.foundation()`):

Only the **Coverage map** reaches it from the UI today; see the User management section. The other copies of this code are on pages that are switched off:

- `dt-metrics/common/maps_library.js:707-756` (its own area-map click handler): the contacts, groups and combined Mapbox maps are commented out in `dt-metrics/metrics.php`. The Coverage map uses this library but replaces the handler with its own.
- `dt-metrics/records/dynamic-records-map.js:2128-2177`: the Dynamic map's **Area** button is commented out (`dynamic-records-map.js:129`), so it never calls this.

## User management: `/user-management/...` (user with `manage_dt` / list users)

- [x] **Side menu** (`data-accordion-menu data-multi-expand="true"`): sections expand/collapse as on metrics pages. `dt-users/template-user-management.php:28`
- [x] **Users list → click a user**: in `#user_modal`, the **General / DMM** tabs switch panels; the first click on **DMM** loads its data (`#dmm-label` click handler relies on the tab link id). `template-user-management.php:67-79, 373`, `dt-users/user-management.js:24, 217`
- [x] **Coverage map**, hierarchy accordion. Needs a Mapbox key (WP Admin → Mapping → Geocoding); without one, **Coverage Map** isn't in the side menu. `dt-users/mapbox-coverage-map.js:79-180`
  1. Open **User Management → Coverage Map** (`/user-management/mapbox-map/`). The map opens in the **Area** view.
  2. Zoom in a little and click a spot on the map. The details panel on the right lists the levels for that spot, for example **France / Hauts-de-France / Nord**, each with a count. Check that the **deepest level (Nord) is open** and the others are closed.
  3. Click the top level (**France**). It opens and Nord closes.
  4. Click **France** again. It stays open: this accordion doesn't allow all items to be closed.
  5. Click another spot on the map. The list is rebuilt, the new deepest level is open, and the console shows no errors.
  - The user-management side menu has no sections, so nothing expands; **Coverage Map** is highlighted as the current page.
- [x] **Add user** (`/user-management/add-user`): side menu works. `dt-users/template-new-user.php:53`

## Plugins

- [x] **disciple-tools-plugin-starter-template** (and any metrics plugin built from it): its metrics page expands its own section: `charts/one-page-chart-template.js:6`. (`charts/charts-base.js:5` makes the same call but no PHP in the plugin loads it.)
- [x] **dt-journeys**: same, `charts/one-page-chart-template.js:6` (`charts/charts-base.js` isn't loaded here either).
- [x] Other plugins scanned (autolink, bulk-magic-link-sender, maarifa, data-reporting, family-groups, team-module, multisite, palm, freemium, outline-vpn, demo-content, demo-reset) use none of these components; no plugin-specific check.

## Console spot checks

```js
// Legacy constructor returns the DtUI instance, and $el.data('zfPlugin') is set
new Foundation.Accordion($('#list-filter-tabs')) === $('#list-filter-tabs').data('zfPlugin'); // true

// Legacy method calls are routed
$('#metrics-sidemenu').foundation('up', $('#records-menu'));
$('#metrics-sidemenu').foundation('down', $('#records-menu'));
$('#filter-tabs').foundation('selectTab', 'tags');

// Events: legacy jQuery and native
$('#filter-tabs').on('change.zf.tabs', (e, $tab, $panel) => console.log($tab.data('field'), $panel.attr('id')));
document.getElementById('filter-tabs').addEventListener('dt:tabs:change', (e) => console.log(e.detail));
$('#list-filter-tabs').on('down.zf.accordion', (e, $content) => console.log('down', $content[0]));
```
