# Modal test checklist (DtUI phase 1)

Manual test list for the Foundation Reveal → `DtUI.modal` replacement. See [foundation-js-removal.md](foundation-js-removal.md).

Grouped by page, in the order you'd naturally click through. Each entry: **modal id** — how to open it — source file. Some modals only appear with certain data, settings or permissions; those conditions are noted.

## Before you start

- Set `DtUI.debug = true` in the console to see which legacy calls each page makes (optional).
- Keep the console open. Any error is a failure.
- Do one pass on desktop and spot-check on mobile (≤ 640px, where modals go full-screen).

## Check on every modal

- [ ] Opens, and appears in the same position and size as before.
- [ ] The **×** button closes it, and so does the footer **Cancel/Close** button (both usually `data-close`).
- [ ] **Escape** closes it.
- [ ] Clicking the dark overlay does **not** close it (DT has always disabled that).
- [ ] The page behind doesn't scroll while it's open, and the scroll position is unchanged after closing.
- [ ] **Tab** cycles inside the modal. After closing, focus returns to the button that opened it.
- [ ] Its main action still works (save, submit, delete, …), and the modal closes or updates as it did before.
- [ ] Opening it a second time works and shows fresh content.

---

## List page: `/contacts`, `/groups` (any post type list)

- [ ] **filter-modal**: **Filter** button (desktop) or the "+ add filter" link in the filter sidebar. Also opens when you **edit a saved custom filter**. Inside, check that switching tabs works (Foundation Tabs is still in use there) and that date-range pickers open and are clickable. `archive-template.php`, `modular-list.js:2121`
- [ ] **save-filter-modal**: apply a filter, then click **Save** next to it in the sidebar. `modal-filters.php`, `modular-list.js:1360`
- [ ] **delete-filter-modal**: trash icon on a saved custom filter. `modal-filters.php`, `modular-list.js:693`
- [ ] **export_help_text**: the **?** next to "List Exports". Its markup has an inline `style="display: none;"`, which the first shim build didn't override (overlay showed, modal didn't); fixed. `archive-template.php:227`
- [ ] **placeholder_help_text_*:** only rendered when a plugin adds a placeholder with a `help` key through the `dt_post_messaging_message_placeholders` filter. Nothing in the theme or local plugins does, so there is nothing to click by default. The **?** would appear next to a placeholder in the bulk **Send message** panel of the list page. It uses the same inline `display: none` markup as export_help_text. `archive-template.php:817, 832`
- [ ] **modal-large** (list exports): Exports → **CSV**, **BCC email** or **Phone numbers**. `modular-list-exports.js:40`
- [ ] **modal-full** (list exports): Exports → **Map**. It's full-screen with no visible overlay, so check that its close button works. `modular-list-exports.js:48, 926`
- [ ] **advanced-search-modal**: top-bar 🔍 search icon. `modal-advanced-search.php`, `advanced-search.js:10`

## Record page: `/contacts/{id}` (and groups and other post types)

Several of these sit in the **admin actions** dropdown in the record's top bar.

- [ ] **delete-record-modal**: Admin actions → **Delete**. `single-template.php`, `details-bar.php:72`
- [ ] **record_history_modal**: Admin actions → **View record history**. `modal-record-history.php`, `details-bar.php:77`
- [ ] **revert-modal**: in the **Comments/Activity** feed, the undo arrow on an activity logged by a **quick action button** (e.g. "Contact attempted", `quick_button_*` fields). Those are the only activities with that arrow, so log a quick action first. The revert button in **record history** is a different flow: it uses the browser's `confirm()` dialog, not a modal. This id is defined **twice** on the page; check that the right one opens. `modal-revert.php`, `comments.js:94, 707`
- [ ] **contact-type-modal**: Admin actions → **contact type**, or click the type label in the details bar. Contacts only. `base-setup.php:451`, `details-bar.php:146, 327`
- [ ] **archive-record-modal**: Admin actions → **Archive**. Contacts only. `dt-contacts/base-setup.php:444`
- [ ] **merge-dupe-edit-modal**: Admin actions → **Merge with duplicates**, or the **duplicates detected** notice. Also opens automatically with `?open-duplicates=1` in the URL. `merge-details.php`, `contacts.js:112, 297`
- [ ] **merge-with-post-modal**: Admin actions → **Merge with another {record}** (any post type). The modal markup sits inside the admin-actions dropdown, so check that it shows above the page rather than clipped inside the menu. `merge-details.php` (included at `details-bar.php:90`), `details.js:1084, 1128`
- [ ] **link-to-user-modal**: Admin actions → **Link to an existing user**. Contacts, admin only. `dt-contacts/user-module.php:113`
- [ ] **share-contact-modal**: **Share** button. Also check the mobile layout. `modal-share.php`, `details.js:625`
- [ ] **tasks-modal**: **Tasks** / set-task button. **Pick a date in the date picker while the modal is open.** That picker attaches to the page body, which is why we don't use `showModal()`. `modal-tasks.php`, `details.js:696`
- [ ] **create-record-modal**: **Create new** in a connection field's "add new", or `dt-connection` "add new". `modal-new-contact.php`, `details.js:483, 501, 517`
- [ ] **create-tag-modal**: type a new tag in a tags field and choose **add new**. `modal-new-tag.php`, `details.js:464`
- [ ] **edit-comment-modal**: edit (pencil) on one of your own comments. `loop-activity-comment.php`, `comments.js:353`
- [ ] **delete-comment-modal**: delete on one of your own comments. `loop-activity-comment.php`, `comments.js:297`
- [ ] **help-modal**: the **?** in the **Comments/Activity** tile header shows the comments help section. `loop-activity-comment.php:25`
- [ ] **help-modal-field**: **?** in a tile header (`.help-button-tile`: Status, Details, and each custom tile; `single-template.php:129, 176, 331`). Also the **?** next to the type field on new / bulk-new record (`.help-button-field`). `modal-help.php`, `shared-functions.js:273, 353`
- [ ] **dt_storage_upload_modal**: on a record with **no picture**, click the placeholder person icon in the record header, left of the name. Also the **image comment** button in the comment box. Requires DT Storage to be configured. The markup is created when you click, so open it, close it and **open it again**. (A `file_upload` field opening the system file picker is a web component and unrelated.) `details-bar.php:132`, `loop-activity-comment.php:84`, `dt-storage.js:5, 245`
- [ ] **dt-storage-picture**: upload a record picture first (previous item), then click that picture in the **record header**. Images in comments open in a new tab instead, so they aren't this. Same open/close/reopen test, then **Replace** inside it, which closes this modal and opens the upload modal. `details-bar.php:119`, `dt-storage.js:25, 299`

### Contacts only (status- and assignment-driven)

- [ ] **paused-contact-modal**: change status to **Paused**. `module-access.php:421`, `module-access.js:14`
- [ ] **closed-contact-modal**: change status to **Closed**. `module-access.js:16`
- [ ] **unassignable-contact-modal**: change status to **Unassignable**. `module-access.js:18`
- [ ] **assigned_to_user_modal**: on "Assigned to", the **advanced user select** button. In the modal, check that **switching tabs** works (Foundation Tabs is still in use) and the **dropdown menu** inside it. `module-access.php:559`, `module-access.js:128`
- [ ] **baptism-modal**: set a **baptism date** or the "baptized" milestone on a contact. `module-baptisms.php:151`

### Groups only

- [ ] **add-new-group-member-modal**: **Add new member** in the members tile. `dt-groups/base-setup.php:521`, `groups.js:140`
- [ ] **group-genmap-full-modal**: generation map tile → **expand/full-screen**. Check that the D3 chart renders and that it cleans up on close (the `closed.zf.reveal` handler). `genmap-tile.js:2008`
- [ ] **genmap node popover** (not a modal): open the full-screen genmap, then click a node. The popover is appended to `<body>` with a high z-index, so check that it shows **above** the modal and its links/buttons can be clicked and reached with Tab. (`group-genmap-details-modal` exists in markup, but its opener `openGenmapDetails()` is never called, so there's nothing to test.) `genmap-tile.js:562`, `dt-groups/base-setup.php:582`
- [ ] **template_metrics_modal** (genmap "add child"): genmap tile → add a child group. `genmap-tile.js:2301` (also listens for `open.zf.reveal` to focus the title field)

### Magic link apps tile (record page)

`dt-reports/magic-url-setup.php`, shown on records with magic-link apps enabled.

- [ ] **modal-large**: an app's **preview / link** button. `magic-url-setup.php:270`
- [ ] **modal-small**: **send link**, **reset link** and other confirmations, plus their close/confirm buttons. `magic-url-setup.php:308, 358, 368`

## New record: `/contacts/new`

- [ ] **create-tag-modal**: add a new tag in a tags field. `new-record.js:77`

## Bulk new records: `/contacts/new-bulk`

- [ ] **create-tag-modal**: a second definition with the same id on this page. `template-new-bulk-post.php:275`
- [ ] **altered_mapbox_search_modal**: click an edited Mapbox location input. `new-bulk-record.js:972`

## Metrics: `/metrics/...`

- [ ] **template_metrics_modal**: Records → **time charts** or **select/tags charts**, then click a bar or point to list its records. `time-charts.js:972`, `select-tags-charts.js:707`
- [ ] **post_details_modal**: Records → time charts, record detail view. `time-charts.js:110`
- [ ] **modal** (genmap metrics): Records → **Generation map**, click a node. `genmap.js:1155`
- [ ] Personal / Contacts **overview** legend (`.dt-project-legend`): created with `new Foundation.Reveal()`. I found no opener in the theme, so just confirm the page loads with no console errors. `personal/overview.js:291`, `contacts/overview.js:226`

## Settings: `/settings`

- [ ] **help-modal**: the **?** `.help-button` on the **Profile** and **Notifications** sections. Check that the right help section shows each time. `template-settings.php:164, 489`, `modal-help.php`, `shared-functions.js:267`
- [ ] **edit-profile-modal**: **Edit** (pencil) on the profile section, and the pencil next to notification endpoints. `template-settings.php:170, 507`

## User management: `/user-management/users`, `/user-management/add-user`

- [ ] **user_modal**: click a user in the list. Inside, check that the **tabs** and the **date-range picker** work (the picker is set to attach inside the modal). `template-user-management.php:59`, `user-management.js:24`
- [ ] **confirm-user-upgrade**: add-user page → choose an existing contact → submit. `template-new-user.php:276`, `user-management.js:1080`
- [ ] **merge-contact-details**: defined in `template-new-user.php:296`, but I found no opener in the theme. Check the page loads cleanly.

## Notifications: `/notifications`

- [ ] **help-modal**: the **?** in the page header shows the notifications help section. `template-notifications.php:33`

## Global and one-off

- [ ] **release-modal**: click the **NEW** release-notification icon in the top bar. Uses `new Foundation.Reveal()` and `.data('zfPlugin')`. Test it on a **list, record or metrics page**. The modal is only added on list pages, record pages and pages in the main nav menu, but the icon shows everywhere; elsewhere (e.g. `/settings`) clicking it does nothing. That's an existing bug, not the shim. Clicking also marks the release read **before** opening, so you get one try. To retry, delete your `dt_release_notification` user meta. `release-notifications.php:37-46`, `notifications.js:85-104`
- [ ] **user_notify_modal**: shown on first login after a user is created, if they get the setup notice. `user-initial-setup.php:92`
- [ ] **request-record-access-modal**: open a record you don't have access to (403 page) → **Request access**. `403.php`, `request-record-access.js:12`
- [ ] **off-canvas** (mobile nav, **not** a modal): on mobile, the ☰ menu button. Since phase 3 this is a `DtUI.drawer` (see [foundation-js-removal-mobile-nav-tests.md](foundation-js-removal-mobile-nav-tests.md)); check that DtUI.modal doesn't claim it. `nav-topbar.php`, `nav-mobile.php`

## Plugins (the ones checked out locally)

- [ ] **Autolink**: magic-link page → location **map** modal (`mapping-modal`, uses `new Foundation.Reveal()`). `disciple-tools-autolink/magic-link/js/mapbox-search-widget.js`
- [ ] **Bulk Magic Link Sender**: magic-link user-posts page, single-record and create-record templates → a location's map button opens `mapping-modal`. This is the **theme's** legacy jQuery widget, loaded by the plugin through `DT_Mapbox_API::load_mapbox_search_widget()`. It is **not** the `dt-location-map` web component on theme record pages, which uses its own `dt-map-modal`. Requires a Mapbox key. `dt-mapping/geocode-api/mapbox-search-widget.js:29, 83, 152`, `magic-link-user-posts-base.php:153, 542`, `templates/single-record.php:134, 363`
- [ ] **Maarifa**: Maarifa tile on a contact → **Request info** (`data-open`). Submit it (closes via `.foundation('close')`). `dt-maarifa/tile/maarifa-tile.php:251-319`
- [ ] **Demo Content**: admin → demo content → install / hide modals (created with `new Foundation.Reveal()`). `disciple-tools-demo-content/includes/ui-modal.php`, `includes/demo.js`
- [ ] **Plugin starter template / Journeys**: metrics pages. These call `.foundation('down')` on the side menu, which is **still Foundation** (phase 2). Just confirm the menu still expands to the current page and there are no errors.

## Edge cases worth one try each

- [ ] Open a modal, then trigger another from inside it (e.g. merge → merge-with). The first should close (Foundation's `multipleOpened: false`), unless the flow reopens it.
- [ ] Browser back/forward while a modal is open: nothing should break.
- [ ] An RTL language (e.g. Arabic): modal placement and the close button position.
