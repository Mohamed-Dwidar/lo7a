# 03 — Layouts and views

> State of the code on 2026-12-17. All layouts and shared partials live in `Modules/LayoutModule/resources/views` (`layoutmodule::`).
> Design, language and responsive *rules* are in `01-overview.md`; this file covers how they are built.

---

## 1. Assets

- **Template:** the HighPoint menus and pages were dropped.
- **Brand colors:**
  - The template blue was recoloured in place in our copies of `public/assets/admin/css/style.css` and `style-preset.css`. Re-copying the template CSS would undo this.
  - The dark text colors are set through `--lo7a-*` variables in `custom.css`.
  - The Cairo `@font-face` rules are in `custom.css`.
- **Logo:** always `@include('layoutmodule::partials.logo', ['height' => '64px'])` (student: `logo.png`) or with `'horizontal' => true` (admin: `logo-h.png`), optional `class`. `.brand-logo` / `.brand-logo--h` crop the files' empty margins: a new logo file needs new numbers there (how: the comment in `custom.css`). The URL is versioned by file time. `favicon.png` is separate.
- **All assets are local** (no CDN):
  - `public/assets/admin/` — template CSS, fonts (phosphor, tabler, feather, fontawesome, material, Cairo) and JS plugins (Bootstrap, Popper, SimpleBar, DataTables 2, SweetAlert2)
  - `public/assets/vendor/jquery`
  - `public/assets/css/custom.css` — **all** custom CSS
  - `public/assets/js/custom.js` — popup, ajax forms, confirms, toggles, dynamic forms
  - `public/assets/js/datatables.js` — lists plus the `window.dataTables` row API
  - `public/assets/js/orders.js` — the New order screen only (see §4)
  - `public/assets/js/order-alerts.js` — new-order alerts, every admin page with `can:orders` (see §4); sound `public/assets/sounds/new-order.wav`
  - `public/assets/js/dashboard.js` + `public/assets/vendor/chartjs/` (Chart.js 4.6.3 UMD + LICENSE) — the admin dashboard only
  - `public/assets/vendor/pdfjs/` — pdf.js 4.10.38 legacy build (`pdf.min.js`, `pdf.worker.min.js` + LICENSE; renamed from `.mjs` so shared hosting serves them as JavaScript), loaded by `orders.js` with `import()` on the first upload
- **RTL:** `custom_rtl.css` loads only for locales in `config('layoutmodule.rtl_locales')` (`['ar']`).

---

## 2. Layout files

| View | Use |
|---|---|
| `main` | Shell of the logged-in areas: `<html lang dir>`, sidebar, header, page title and `actions`, flash, a single `.card` around `content`, footer, `#app-modal`, `#field-error-template` |
| `admin.main` | `@extends('layoutmodule::main')` with the admin header, sidebar `admin.sidebar` and `admin.logout` |
| `account.main` / `account.sidebar` | **Not used any more** (student pages moved to `student.main`); kept until their deletion is confirmed |
| `auth.main` | Admin login page (template look): centred card with the logo. Sections: `title`, `subtitle`, `content`, `below` |
| `student.main` | Student area (Student theme): sticky top navbar (logo 64px → `account.dashboard`, "New order" (`.st-nav__new`, active on `account.orders.create`), account dropdown: Profile / My orders (active on `account.orders.index` / `show`) / Referrals (when `account.referrals.index` exists) / Password / Logout; the address page is reached from the profile's address section), page title (+ optional `title_extra` inside the h1, e.g. the order status badge; not in `<title>`) + `actions`, flash, `content`, footer. No sidebar, no card wrapper: pages put blocks in `.st-panel`. Below `lg` the menu collapses behind the toggler |
| `student.auth` | Student guest pages (login / register / forgot / reset): logo, `.st-panel` with `title`, `subtitle`, `success` flash, `content`, then `below`. `auth-size`: `sm` (default, 460px) / `lg` (720px, register) |
| `student.partials.head` / `student.partials.scripts` | `<head>` (reuses `head-assets`) and JS of the student layouts: Popper, Bootstrap, jQuery, SweetAlert2, `custom.js` (not the template's `script.js` / `theme.js`) |
| `modal` | Content of the popup. Sections: `title`, `actions`, `content`, `modal-size` (`md` default, `lg`, `xl`) |
| `header` | Top bar. Params: `userName`, `userSubtitle`, `logoutUrl`, `accountUrl` (optional "My account" link of the account menu). The welcome text is hidden below `md` |
| `sidebar` | Shell. Params: `homeUrl`, `menu` (the view that holds the `<li>` items) |
| `admin.sidebar` / `account.sidebar` | Menu items. Admin items go inside `@can('<permission>')`; Group "System" (`@role('super-admin')`): Admins, Roles, Order files. Group "Orders" (`@canany(['orders', 'students'])`): Orders (`orders`), Students (`students`). Group "Pricing & settings" (`@canany(['pricing', 'zones', 'pickup_points'])`): Paper types, Sizes, Price matrix, Extras (`pricing`), Zones (`zones`), Pickup points (`pickup_points`), Settings (`@role('super-admin')`). Group "Discounts" (`@can('coupons')`): Coupons. Group "Referrals" (`@can('referrals')`): Code owners (the referrers list), Payouts, Referral settings |
| `flash`, `footer` | Validation errors and `success` alert; footer line |
| `partials.head-assets` / `partials.body-scripts` | CSS and JS tags. `body-scripts` prints `window.lo7a = {lang: …}` from `lang/{locale}/js.php` |

**Sections a page fills:** `banner` (`main` only, above the title; `admin.main` puts the alerts banner there), `title`, `actions` (buttons next to the title), `content`, `title_extra` (optional, after the title text, e.g. a status badge; `student.main` and the admin layout). A Delete button in the admin `actions` can sit apart: `.page-actions__danger` on its form + `btn btn-sm btn-outline-danger`. Extra CSS / JS goes in `@push('styles')` / `@push('scripts')`.

---

## 3. Shared partials (`layoutmodule::partials.*`)

| Partial | Params |
|---|---|
| `field` | `name`, `label`, `type` (text / email / password / tel / number / date / textarea / select / file), `value`, `required`, `options` (`[value => label]` or `[value => ['name', 'data' => [...]]]`), `placeholder` (empty first option of a select), `hint`, `attrs` (raw attributes, e.g. `'dir=ltr autofocus'`), `size` (`lg`), `wrapperClass` (default `col-12`), `money` (true = the `ui.currency` addon), `addon` (a unit after the input, e.g. `ui.units.percent` / `mb` / `mm`; or `[text => attributes]` for several addons, e.g. % / EGP each with a `data-show-if`), `wrapperAttrs` (attributes of the field box, e.g. `data-show-if="type=percent"`), `humanize` (select: true runs `Str::humanize` on the labels, only for raw keys; default off, labels are shown as written), `narrow` (select: a short list of choices, `.field-number` width), `rows` (textarea, default 4). Every `number` / `money` / `addon` field is narrow: `.field-number` (max 220px), an input group when it has an addon |
| `checkbox` | `name`, `label`, `checked`, `hint`, `wrapperClass` (sends `0` when unticked) |
| `checkbox-list` | `name`, `label`, `options`, `checked` (array), `wrapperClass`; has "select all" |
| `form-actions` | `cancel` (URL used on a full page; inside the popup, Cancel closes it or goes back) |
| `row-menu` | `links` (`label`, `icon`, `url`, `modal`, `blank`, `can`), `actions` (`view`, `data`, `can`; rendered with `menu => true`) |
| `row-toggle` | `url`, `row`, `name`, `checked`, `on` / `off`, `method` (default PATCH), `onLabel` / `offLabel`, `title` |
| `status-badge` | `status` (`active` → green (`.badge.bg-light-success`, darkened in `custom.css`), anything else → red; text from `ui.status.*`) |
| `menu-item` | `route`, `icon` (phosphor `ph-*`), `label`, `active` (route pattern, or an array of patterns), `badge` (an attribute name: adds an empty hidden counter that JS fills, e.g. `data-orders-badge`) |
| `datatable-assets` | Include once on a list page (DataTables CSS / JS + `datatables.js`). `reorder` (true = also loads `Sortable.min.js`, for `data-reorder`) |
| `datatable-clear` | No params. The Clear button of a filters form |
| `filter-options` | `options` (`[id => ['name', 'active']]`), `prefix`; inactive options are greyed; names shown as written |
| `choice-cards` | Radios shown as cards (pick one). `name`, `label`, `required`, `value`, `options` (`[value => ['title', 'subtitle', 'icon', 'aside']]`; `aside` = short text at the card's end, e.g. a pickup point's delivery fee or "Free"), `columns` (each card, default `col-12 col-sm-6`), `wrapperClass`, `hint`, `empty`. Used for the college on register / profile |
| `address` | A delivery address as written: label tag, street + building / floor / apartment, zone, landmark (muted). `address` (StudentAddress or Order), `zone` (name), `label`, `class` (`st-address` = the bigger block of the student profile). Every full address uses it; one-line addresses follow the same order (street, then zone) |

Module partials used by more than one page:
- `settingmodule::admin.settings.partials.groups` — `groups` (`SettingService::groups($page)`), `values` (`[key => value]`): the sections + fields of a settings page (site and referral settings). Each field box is its definition's `'col'` (default `col-12`; pairs `col-md-6`, triples `col-md-4`). Its `options` selects are `narrow`.
- `ordermodule::partials.status-badge` — `status` (an `OrderStatus` row, e.g. `$order->orderStatus`): the one order status badge for student pages and admin (soft background of the status color, solid border, darker text, icon + label). The color goes in `style="--status-color: …"` through `OrderStatus::cssColor()` (only a 6-digit hex, else grey).
- `ordermodule::account.partials.{tracker (order, steps = `OrderStatusService::trackerSteps()`: done + current steps in the current status color, current = its icon + ring + bold label, future grey; a status without `student_step` shows its own colored message), destination (order: one line, "street · zone" or "Pick up at X"), order-card (order, whatsapp: no file names; Files | Date and time, destination on its own full row, header = 2-row grid (code | status badge; date | "Contact us"): a not collected order gets a small outline green WhatsApp button as tall as the badge on the date's row, which always keeps a badge's height so every header (and body) lines up; foot = total + "Track" `btn-primary` while the status isn't final / "View" `btn-outline-dark` once it is), payment-badge (order: soft like the status badge: Paid green (any method), unpaid cash "Pay on delivery" grey, unpaid InstaPay / wallet "Unpaid" amber `#fef3c7` / `#92400e`; a total changed after the payment: "Paid X · Due Y" amber / "Paid X · Refund Y" blue, two parts that wrap between them; every payment status display uses it)}`.
- Order page (`account/show`): light summary card `.order-overview` (accent top border; Date and time (biggest) | Delivery | Total | Payment; 2 × 2 on phones), Delivery panel first row labelled "Pickup point" (the point's name) or "Address", totals with "Discount" + its source (`.order-totals__sub`: "Coupon CODE" / "Friend's code"), InstaPay / wallet box while something is left to pay (the total, or the rest: `amountDue()`; `#payment`, `data-pay-box`, hidden once the order is not collected / cancelled; while the status isn't final the summary card shows a small "Pay now" `[data-pay-now]` next to the Unpaid badge: smooth scroll + `.order-pay-box.is-flash`, a 2s outline) with a compact WhatsApp "Send screenshot" button (text `orders.show.pay_whatsapp_text`: "Payment for order <code> — <total>"); the tracker partial takes `whatsapp` and puts a "Contact us" button in the not collected / cancelled message (`orders.whatsapp_status_text.*`).
- Admin order page (`admin/orders/show`): title row = Orders (back) + Cancel order. Top card: badges, placed date, Change status + Mark as paid (solid green `.btn-green`, unpaid or due; "Mark as unpaid" grey once fully paid; + Mark as refunded while a refund is owed) at the end; summary row `.order-overview--admin` (delivery date and time, delivery address, boards, total, payment method); page review banner. Then the notes bar (only with notes, with Edit), then one card per subject: Files + Log ("Add note" in its header while there are no notes) | Student, Delivery, Totals, Payment. The "Edit pages" button of verified files is hidden for now (user, 2026-12-17); "Check pages" of unverified files stays, the popup / routes still work.
- File icons: `OrderFile::iconClass()` (and `fileIcon()` in `orders.js`): images `ti-photo`, everything else `ti-file-text` (`ti-file-type-pdf` isn't in our local tabler font: check that an icon exists before using it); used on the upload rows, spec cards and order lines.
- Dates on student pages are always human: `Str::dateTime()` ("Thu, 10 Dec 2026 · 1:30 PM"), `Str::date()`, `Str::shortDate()` ("Thu, 10 Dec"); time options "1:30 PM" (value `HH:MM`). Counts use `trans_choice` (`pages_count`, `copies_count`, `boards_count`, `files_count`; `orders.line_boards` takes the already pluralised parts).
- `referralmodule::partials.{referred-table, rewards-table, payouts-table}` — the tables of the student referrals page and the admin referrer page (`admin => true`: full referee name + order id, payout notes + paid by); `reward-status` / `referee-status` badges.

- `ordermodule::admin.orders.partials.{code (link + review flag), when (at: date over time), payment (method over the payment badge), file (one file of the order page), log (the timeline), ledger (`payments`: the payments and refunds in the Payment card, `.order-ledger`), table (the whole DataTable: `url`, `order` (JSON), optional `filters` and `showStudent => false`; used by the orders list and the admin student page)}`.

**Form layouts** (rule: `01-overview` → Conventions → "Forms"; checked at 375 / 768 / 1024 on 2026-12-11):

| Form | Rows |
|---|---|
| Admin (popup lg) | Name · Email · Phone · Password + Confirm · Role + Status (narrow) |
| My account (admin page) | Profile: Name · Phone · Email · Current password \| Password: Current · New + Confirm \| Order alerts |
| Role (popup lg) | Name · Permissions |
| Student, admin (popup) | Name · Mobile · Email · College (select) · Friend's code (only when adding) |
| Students list filters | Search + Filters + Clear · collapsed: College + Status + Orders · Balance + Registered from / to (3 a row from `lg`, 2 from `md`) |
| Paper type / Zone (popup) | Name · Active |
| Paper size (popup) | Name · Width + Height (mm) · Active |
| Extra (popup) | Name · Price + Applies to · Delivery fee · Active (a `pricing` admin: the locked fields as text · Price · Active) |
| Pickup point (popup lg) | Name · Address · Delivery fee · Lat + Lng · Notes · Active |
| Payout (popup) | Amount (read only) · Method (narrow) + Reference · Notes |
| Coupon (popup lg) | Code + Generate button · Type + Value (% / EGP addon) + Max discount (percent only) · Min order + Usage limit + Per student limit · Starts + Expires · Notes · First order only + Active (with uses: code + discount as text, then Max discount (percent) …) |
| Site settings | one field a row, InstaPay number + name |
| Referral settings | Enable · Discount type + value + max · Reward type + value + min · Balance toggle |
| Register | Name · Mobile · Email · College cards · Password + Confirm · Friend's code |
| Login / Forgot / Reset | one field a row; Reset: Email · Password + Confirm |
| Profile edit | Name · Email · Mobile · College cards |
| Password | Current · New + Confirm |
| Address | Label · Zone + Street · Building + Floor + Apartment · Landmark |
| New order (student page) | 1 Upload (drop zone) · 2 per file: Paper type + Size + Color · Copies (narrow) · File extras; then order extras · 3 Delivery cards · pickup point cards or the address rows (as Address) · Date + Time · Recipient name + mobile · Notes · 4 Payment cards (3 columns) · summary: coupon + totals + Confirm |
| Order status (popup) | Status (narrow) · Date + Time (only not collected → out for delivery) · Note |
| Order cancel (popup) | Reason |
| Order refund (popup) | the amount as text · Note |
| Order delivery (popup) | Date + Time · Recipient name + mobile |
| Order pages / notes (popup) | Pages (narrow) / Notes |
| Orders list filters | Search + Filters + Clear · collapsed: Placed from / to + Delivery from / to · Pickup point + Zone + Paper type + Size · Payment method + status + Page review + Delivery status + Delivery time (next 12 hours) (all the same width: 4 a row from `lg`, 2 from `md`, 1 on phones) |
| Settings: Delivery group | Zone delivery fee · Minimum time before delivery (hours) |

CSS classes for form elements and menus come from `config('layoutmodule.form.*')` / `config('layoutmodule.menu.*')`. Don't hard-code them.
`partials/gallery` and `partials/images-input` are **not ported yet**; port them with the first upload screen.

---

## 4. JS data attributes

**Popup (`custom.js`)**
- `a[data-modal]` — opens the URL in `#app-modal`. Opened from inside the popup, it is stacked, and Cancel goes back to the previous page.
- `data-modal-replace` — replace the popup page instead of stacking.
- `[data-modal-back]` — a button shown only when there is a page to go back to.

**Forms**
- `form[data-ajax]` — sent by fetch; the JSON answer is handled as follows:

  | Key | Effect |
  |---|---|
  | `message` | toast (SweetAlert2, top end: right in English, left in Arabic) |
  | `row` | update the row (`null` removes it) |
  | `reload` | reload the lists on the page |
  | `redirect` | go there when the list isn't on the page |
  | `counts` | update `[data-counter=…]` |
  | `modal` | show that page in the popup |
  | status 422 | errors appear under `[data-field="name"]` |

- `data-row="{id}"` — the list row the form changes; the list's filters are sent as `list[...]`.
- `data-confirm`, `data-confirm-title`, `data-confirm-button`, `data-confirm-variant` (`success` / `warning` / `danger`) — SweetAlert2 prompt before sending.
- `form[data-toggle-form]` — a switch that saves on click (the `row-toggle` partial).
- `[data-show-if="checkbox"]`, `"!checkbox"`, `"field=value other"` — show / hide; `[data-disable-if]` + `data-default-from` — disable / empty.
- `[data-checkbox-list] [data-check-all]` — select all.
- `[data-copy="#input-id"]` — a button that copies the input's value (or element text) and shows a `copied` toast.
- `[data-generate-code="#input-id"]` (+ `data-length`, default 8) — a button that fills the input with random characters without look-alikes (`23456789ABCDEFGHJKLMNPQRSTUVWXYZ`, like the referral codes); the server still checks the code is free. Used by the coupon form with `data-length="5"`.
- `input[data-no-spaces]` — the space key does nothing and spaces in pasted / dropped text are removed (caret kept); the server still validates. Used by the coupon code.

**New order (`orders.js`, data in `<script type="application/json" id="order-config">`: urls, options (types, sizes, prices `"typeId-sizeId" => {bw, color}`, file / order extras), maxFileMb, maxFiles, earliest, locale, texts)**
- `[data-dropzone]` (label for `#order-file-input`, multiple): drag & drop or click; each file: type / size checked, pages counted with pdf.js (images 1), sent alone by XHR with a progress bar (`[data-upload-list]`), then a card cloned from `<template id="order-file-template">` (`__KEY__` = the file's key in `files[...]`) into `[data-spec-list]`. A new card copies the last card's specs.
- Card: `[data-spec=paper_type_id|paper_size_id|copies]`, color radios `[data-color-mode]` (B&W | Color segmented `.order-seg`; colors without a price for the type / size are hidden, a single one is chosen), `[data-spec-extra]` (bottom row, start), `[data-apply-all]` ("Copy these specs to all", shown with 2+ files), `[data-file-remove]` (DELETE the upload), `[data-file-boards]` ("6 pages × 1 copy = 6 boards · 375.00 EGP / board", the price / board from the quote while the specs match) / `[data-file-price]` (bottom row, end). Sizes without a price for the chosen type are disabled. `[data-specs-count]` = "· 2 files" in the section title.
- `[data-destination-panel="pickup_point|address"]`: shown for the checked `destination_type` radio, its inputs disabled otherwise (custom.js `data-show-if` reads the first radio, not the checked one, so it isn't used here). Times before `earliest` are disabled on that date (a disabled choice moves to the first allowed time); the date field's hint shows the day ("Thu, 10 Dec", `Intl` in `locale`).
- Coupon: `[data-coupon-input]` + `[data-coupon-apply]` fill the hidden `[data-coupon-value]` (`coupon_code`); the quote answer shows `[data-coupon-applied]` / `[data-coupon-error]` (a refused code is cleared).
- Summary order: `[data-pick=destination|when|payment]` (filled from the form, "Not chosen yet" otherwise), totals (a discount = "Discount" with the source as a sub-line), coupon, Confirm. Every change → debounced `POST quote` → `[data-summary-rows]` (sidebar and phone bar: files, printing, extras, discount, one Delivery line ("Free" at 0) with `delivery_extras` sub-lines `.order-totals__sub` in its `dt`, total), `[data-summary-messages]`, `[data-total]`. `[data-bar-toggle]` opens the phone bar's details.
- Confirm gate: `[data-submit]` stays disabled until uploads finished, every card complete, a destination (point / zone + street), date + time and recipient; `[data-missing]` (summary and phone bar) shows the first missing thing (`orders.summary.missing.*`). Enter in a field does nothing while something is missing.
- Side column `.order-side` (sticky below the navbar from `lg` when the window is ≥ 760px tall): the summary only (no recent orders panel since 2026-12-16).
- Submit by fetch (uploads stay on errors): 422 errors go under `[data-field]` = the error key with dots or brackets (`address[zone_id]`), else its parent key (`files.3.extras.0` → `files.3.extras` → `files.3` …), else a summary in `[data-form-errors]`; success → `toastAfterRedirect()` + the order page.

**New-order alerts (`order-alerts.js`; `admin.main` adds it with `@can('orders')`, its urls are `data-*` on the script tag)**
- What the admin wants is in the DB (`data-alert-sound` / `data-alert-desktop` on the script tag, saved to `data-save`); what the browser allows is asked from it each time, never saved.
- `[data-alert-switch="sound|desktop"]` (`alert-switch` partial, only on My account) + `[data-alert-state]`: On / Off / Blocked by browser / Not allowed yet / Needs HTTPS / Not supported. Turning sound on plays the chime, turning desktop on asks the permission.
- My account (`alert-card`): `[data-alert-test]`, `[data-alert-permission]` (the permission in words), `[data-alert-allow]` (only while the browser can still be asked).
- `[data-alerts-banner]`: only while a wanted alert needs an action here: notifications not allowed (not for HTTPS / no support), or sound blocked in a browser where it never worked or when a new order came without its sound (a plain reload blocks it until the first click: no banner, user 2026-12-11); `[data-alerts-enable]`, `[data-alerts-dismiss]` (sessionStorage `lo7a.orders.banner`, one tab). Any click on the page unlocks the sound too. `[data-orders-badge]` = orders in Files received.
- localStorage `lo7a.orders.{last, alerted, switched, sound_worked}`: last id seen (a reload doesn't alert again), last id that made a sound (several tabs: every tab shows the message, one makes the sound and the notification), the last switch change (tells the other tabs). A worker keeps the 15s pace in hidden tabs; the poll stops after a logout / 403.
- Messages: `.order-alerts > .order-alert`, at most 4 + "N more", gone 20s after the tab is visible.

**Lists (`datatables.js`)**
- `table[data-datatable]` — attributes: `data-url`, `data-filters="#form-id"`, `data-order='[[0,"asc"]]'`, `data-empty`.
- Per `<th>`: `data-data` (the JSON key), `data-name` (the column to order by), `data-orderable="false"`, `data-class`, `data-visible-if`, `data-fit` (the column is as narrow as its content and keeps that width: class `col-fit` + width 1%; the switch label gets room for "Inactive" so clicking doesn't move the column). Every Active / status column and every actions column uses `data-fit`.
- A list without rows (empty or filtered) hides its page length / info / paging (`.dt-no-rows`, set on each draw).
- Empty list: the body shows `data-empty` (or `js.table.empty`) when the list has no rows at all, `js.table.zero` when filters hide them. `emptyMessage()` sets it after each answer, because DataTables 2.0.0 (our local copy) keeps "Loading..." after its first empty server side answer.
- Drag and drop order: `data-reorder="{{ route(...reorder) }}"` on the table + a first `<th data-reorder-handle></th>` + `datatable-assets` with `['reorder' => true]`.
  - The handle (40px, works with touch) drags a row; on drop it sends `PATCH {ids: [the page's row ids in the new order]}` (JSON, CSRF header) and toasts the answer's `message`. A failed save redraws the page.
  - Only while no column order is chosen: the handle column hides otherwise. DataTables 2 leaves `[[col, ""]]` after the 3rd header click; that counts as no order (in JS and on the server).
  - No `data-order` on such a table: the server orders by `sort_order` when no column order is sent (yajra `->order()` callback, because yajra reads an empty direction as `desc`).
- Clickable rows: `data-row-link` on the table + `a[data-row-link]` in the row: a click anywhere on the row follows that link (Ctrl / Cmd / middle click = new tab); links, buttons and inputs inside keep working.
- Filters form:
  - `input[name=search]` searches while typing.
  - Other inputs and selects apply on change.
  - `[data-filter-tab]` buttons fill a hidden filter input. `[data-default-tab]` on one = the tab Clear goes back to, not counted as a filter (default: the tab with an empty value); the page renders the hidden value and `.active` itself.
  - `button[data-filters-panel][data-bs-target]` + a `[data-panel-count]` badge: the number of filters applied inside the collapsed panel, shown while it is closed.
  - `[data-initial]` gives a filter its starting value.
  - `form[data-url-filters]`: the list opens with the filters of its address, by field name (`?status=` = the tab with the empty value); Clear removes them. Orders, students and referrers lists.
  - `[data-filter-keep]` marks a view choice: it is sent but not cleared.
  - `[data-clear-button]` clears all the filters.

---

## 5. Page templates to copy

| Need | Copy from |
|---|---|
| List page (filters + DataTable + "Add" button in `actions`) | `adminmodule::admin/admins/index` (with a status filter) or `admin/roles/index` (search only) |
| Create / edit (popup or full page) | `admin/admins/{create,edit}` + `partials/form` (fields with `col-md-6`) |
| Row actions / delete | `admin/admins/partials/{row-actions,delete-form}` |
| List controller (`data` / `table` / `row`, JSON answers) | `AdminAdminModuleController` |
| Admin list with an active toggle + drag and drop order | `zonemodule::admin/zones/*` + `ZoneAdminModuleController` (smallest), or `pickuppointmodule::admin/pickup-points/index` |
| A form whose fields depend on who edits | `extramodule::admin/extras/partials/form` (`$canEditAll`: locked fields shown as a `<dl>`) |
| A grid of inputs saved in one ajax submit | `papermodule::admin/paper-prices/edit` (`.price-matrix`) |
| A grouped settings page built from definitions | `settingmodule::admin/settings/edit` (`.settings-group`, fields from `partials/groups`); another page of keys: `referralmodule::admin/settings/edit` |
| A read-only admin log (DataTables, joined table, no actions) | `referralmodule::admin/payouts/index` + `ReferralPayoutAdminModuleController` |
| An admin detail page (summary + several plain tables + a popup action with confirm) | `referralmodule::admin/referrers/{show,payout}`; with Edit / Delete in `actions`: `couponmodule::admin/coupons/show` |
| A form whose fields lock after the record is used (shown as text) | `couponmodule::admin/coupons/partials/form` (`$locked` from the service) |
| An admin page of number cards, charts and short link lists | `dashboardmodule::admin/index` (`.dash-cards` with `--cards`, whole-card link + info tooltip above it, `.dash-chart`, `.dash-order`) |
| A list with status tabs + counts and collapsed extra filters | `ordermodule::admin/orders/index` (`.status-tabs`, `data-counter` from the `counts` of the data answer) |
| An admin detail page with many popup actions and a timeline | `ordermodule::admin/orders/show` (`.order-page`: several cards on one page, `.order-log`) |
| A detail page with cards and another module's filtered DataTable | `studentmodule::admin/students/show`: give its own forms a `data-row` that can't match the table's `row-{id}` ids (`student-{id}`) |
| Student guest page | `studentmodule::auth/{login,register}` (extends `layoutmodule::student.auth`) |
| Student page with panels | `studentmodule::account/profile/show` (`.st-panel` + `.st-panel__header` / `__body`, `.st-details` label / value list, `address` partial with `st-address`) |
| Student form page | `studentmodule::account/{profile/edit,password,address}` (normal POST form in a `.st-panel`, `form-actions` with `cancel`) |
| Student list of cards + pagination | `ordermodule::account/index` (`order-card`, `links('pagination::bootstrap-5')`) |
| Student detail page with actions (confirm form in `actions`, panels + side totals) | `ordermodule::account/show` |
| Student multi-step form with ajax uploads and a live server summary | `ordermodule::account/create` + `orders.js` |

Views that open in the popup extend `request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main'`.

---

## 6. Responsive implementation

The rules are in `01-overview.md`. Already built — in `custom.css` (section "Responsive") and the layouts:
- **Viewport** allows pinch zoom (`width=device-width, initial-scale=1, viewport-fit=cover`).
- **Breakpoints** are Bootstrap's (sm 576, md 768, lg 992, xl 1200). The template turns the sidebar into a slide-in menu below 1025px.
- **List cells** use `nowrap` and scroll sideways; `td.text-wrap` opts a cell out.
- **Phones:**
  - Inputs are 16px, so iOS doesn't zoom in on focus.
  - These stack full width: page title and actions, filters, Save / Cancel, and the DataTables length / info / paging.
- **Popup:** `modal-fullscreen-sm-down`.
- **Row "⋮" menu:** Popper `strategy: fixed`, so `.table-responsive` doesn't clip it. Items have 6px top / bottom padding (`.row-menu`), at least 40px high on touch screens.
- **Student theme** (`custom.css` section "Student theme"): inputs / buttons at least 44px; the navbar collapses below 992px and the account dropdown opens inline at full width; on phones the page actions go full width and `.st-details` stacks label over value.

## 7. Student theme (CSS)

Admin-only classes (section "Forms" of `custom.css`): `.price-matrix` (+ `__corner`, `__size`: sticky first column; `__option`: the B&W / Color sub-header; `__cell`: one small 84px input; the table scrolls sideways) and `.settings-group` (+ `__title`).

Section "Orders, admin side": `.status-tabs` (`__tab`, `__count` in the `--status-color`; scrolls sideways on phones), `.orders-table` (tighter cells, long names wrap through `data-class="align-middle text-wrap"` so the status column fits at 1440px; `tr.order-late` = soft red row), `.order-due` (+ `--late`, `__relative`: the delivery time cell), `.order-review-flag`, `.order-head` (+ `__actions`), `.order-page` (the layout's single card around it becomes a plain box through `.card:has(> .order-page)`, so the page has its own cards without changing the layout), `.order-overview--admin` (one row from `xl`, the date on its own row below), `.order-note-bar`, `.order-columns` (+ `__side`, `__log`: two columns from `xl`; below it one column with the log last, side cards 2 a row from `md`), `.order-section` (a card: `__head`, `__title` 16px), `.order-overview--stats` (4 numbers in a top card, values `.is-zero` / `.is-due` / `.is-refund`), `.order-facts` (110px label column), `.student-referrals` (admin student page: scrolls inside its card), `.admin-file` (+ `__actions`, `__printed`, `__unverified`), `.order-log` (+ `__item`, `__change`, `__note`).

All in `custom.css`, section "Student theme", scoped to `body.student-theme`:
- Background: CSS-only grid of 20px squares with a stronger line every 100px.
- `--bs-border-radius*: 0` plus explicit `border-radius: 0` on buttons, inputs, dropdowns, alerts, badges.
- Inputs: soft dark border, dark border + accent offset shadow on focus. `.btn-primary` = accent, hover dark; `.btn-outline-dark` for secondary actions.
- `.btn-outline-dark` keeps a white background but turns dark with white text on hover / active (fixed 2026-12-13).
- `.btn-whatsapp`: deep WhatsApp green (`#168a42`, hover `#117035`, active `#0d5a2a`), white text; for WhatsApp links (the order page's "Message us on WhatsApp", 2026-12-14).
- Section "Orders" (after the student theme): `.order-step__num`, `.order-drop` (`.is-over`), `.order-upload*` (`.is-failed`), `.order-file*` (`__foot` = `__extras` + `__calc`), `.order-seg` (B&W | Color), `.order-step__count`, `.order-extras`, `.order-side` (sticky), `.order-picks` (`dd.is-empty`), `.order-missing` (+ `.order-bar__missing`), `.order-coupon*` (`__input`: typed in capitals, placeholder as written), `.order-totals` (`__discount`, `__total`, `__sub`), `.order-bar*` (fixed bottom bar below `lg`; `body.has-order-bar` adds room under the page), `.order-status` / `.order-tracker` / `.order-state-message` (all from `--status-color`: `--status-soft` 12% background, `--status-text` darkened text), `.order-file__specs` / `__copies` (one row from `md`), `.order-card*` (`__wide`, `__total`, `__state`, `__contact`), `.order-overview*` (light summary card of the order page, `__item--main` = date and time), `.order-placed`, `.order-pay-status` (`--unpaid` / `--pay_on_delivery` / `--paid` / `--due` / `--refund`, `__part`), `.order-pay-box__note`, `.order-pay-box.is-flash`, `.order-overview__pay` / `.order-pay-now`, `.order-totals__discount` (green `#15803d`), `.st-nav__new.active`, `.choice-card__aside`, `.order-line__download` (icon-only 26px button after the file name, 40px touch area through `::after`), `.order-line*`, `.order-pay-box`.
- Classes: `.st-nav*`, `.st-main`, `.st-page-header` / `.st-page-title` (accent bar) / `.st-page-actions`, `.st-panel` (+ `__header`, `__title`, `__body`), `.st-details`, `.st-code`, `.st-stat__*`, `.st-footer`, `.st-auth*`, `.choice-card*`.
