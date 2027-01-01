# Calling CRM

Lead calling module of the platform admin portal (`/administrator/crm/*`, guard `web`). The sales team uses it on phones and desktops to call library owners, log every call with its result, set follow-ups, send WhatsApp / SMS reminders and track performance.

## Screens

| Screen | Route | What it is for |
|---|---|---|
| Lead Dashboard | `crm.dashboard` | KPIs, top 5 performers (week / month), calls per day, leads by stage, call results, best time to call, sources, team table |
| Call Queue | `crm.queue` | Leads to call now. Tabs: Due now, Never called, Registered – not paid, Hot, All open |
| All Leads | `crm.leads.*` | Search, filters, bulk assign, CSV export, add / edit, lead page with timeline |
| Follow-ups | `crm.reminders.index` | Overdue / Today / Upcoming / Done |
| Call Log | `crm.calls.index` | Every call with result, duration, notes |
| Import Leads | `crm.import` | CSV upload or pasted list; "Sync registrations" |
| CRM Settings | `crm.settings.index` | Stages + sub-stages, dispositions, WhatsApp / SMS templates |

## Rules

| Rule | Detail |
|---|---|
| Queue | Only leads in open stages. Enrolled, Not Interested and Invalid (`crm_stages.is_closed`) never show in the queue. |
| Order | Lists open with the leads to call: follow-ups due today or overdue, then never called (hot, warm, cold; newest first), then follow-ups on a later day, then leads already called with nothing planned, closed last (`CrmLead::scopeToCallFirst`, headings from `callGroup`). "Sort" in All leads can change it. |
| No page reload | Page numbers, tabs, search and filters load in the background (`public/js/admin-crm-live.js`): parts marked `data-crm-live` are replaced, the address bar and Back keep working. The server leaves out the admin shell when the request has `X-CRM-Partial`. |
| Registered, not paid | Libraries with `is_paid = 0` become leads (source `signup`). A lead whose library (same id, or the same mobile) is paid moves to Enrolled. Runs hourly (`crm:sync-libraries`), from "Sync registrations", and at most every 5 minutes when a CRM page opens. |
| Duplicates | One lead per mobile (last 10 digits, must start with 6–9). Imports skip numbers already in the CRM. |
| Visibility | `crm-view-all-leads` sees every lead. Others see their own and unassigned (open pool) leads. The first agent to log a call on an unassigned lead owns it. |
| Call | The Call button opens the dialer and the "Log call" sheet with a timer. If the agent leaves the browser for the call, the sheet opens again when they come back. |
| Previous conversation | The "Log call" sheet first shows the lead's pinned notes and every earlier call (result, notes, agent, duration, stage it led to, next call), plus notes and WhatsApp / SMS messages, newest first (`crm.calls.history`). Three show at once; "Show all" opens the rest. |
| Disposition | Moves the lead to the disposition's stage / sub-stage, unless the agent picks one, and suggests the next call after `follow_up_minutes`. |
| Follow-ups | One open follow-up per lead; a new one replaces it. A call within 30 minutes of a follow-up marks it done. Closing a lead cancels its follow-ups. |
| Alerts | `public/js/admin-crm-notify.js` checks `crm.reminders.due` every minute on every admin page (`layouts.admin`): badge, toast, and a browser notification after "Turn on alerts". Each follow-up alerts once (`notified_at`). |
| WhatsApp / SMS | Opens `wa.me` / `sms:` with the template text filled in (no API); the text is saved on the lead's timeline. Placeholders: `{name}`, `{library}`, `{agent}`, `{mobile}`, `{login_link}`. `{name}` is the library name (contact person if there is none). |
| Conversions | A move into a won stage writes an `enrolled` activity, credited to whoever made the change, or to the lead's agent when the sync makes it. Leads nobody worked (no calls) that the sync closes are not counted. |
| Performer score | 1 per call + 2 per connected call + 25 per enrolment. |

## Phone app look (up to 767px)

| Part | Detail |
|---|---|
| Navigation | App bar on top, bottom navigation (Calls, Follow-ups, +, Leads, More). The admin header, dock and footer are hidden; "More" has the other screens, the theme, the full admin menu and log out. Lead, add and edit pages show a back arrow and no bottom navigation. |
| Lists | Short cards; a tap opens the lead, "…" opens its actions. More leads load while scrolling (`data-crm-feed`), and Back returns to the same place. |
| Sheets | Open from the bottom, close with the phone's Back button or by pulling down. In lists, Log call, Follow-up, Status and Done save in the background (`crm.leads.stage` and the follow-up update answer JSON when asked for it). |
| Home screen | `public/crm-app/manifest.json` makes "Add to home screen" open the Call Queue without browser bars (needs HTTPS). |

## Permissions (guard `web`, category "Calling CRM")

`crm-view-dashboard`, `crm-view-leads`, `crm-view-all-leads`, `crm-create-leads`, `crm-edit-leads`, `crm-delete-leads`, `crm-assign-leads`, `crm-import-leads`, `crm-export-leads`, `crm-log-calls`, `crm-send-messages`, `crm-manage-reminders`, `crm-manage-settings`.

Menus with their own permission (each also needs `crm-view-leads`): `crm-view-lead-list` (All Leads), `crm-view-follow-ups`, `crm-view-call-log`. The list of all admin menus and actions is `app/Support/AdminPermissions.php`.

**Numbers and e-mails** are masked (`9xxx5xxx10`, `rxxxh@gmail.com`) unless the role has `view-full-mobile` / `view-full-email` (Role form → Contact details; the same two cover library pages, `app/Support/LibraryContact.php`). Without `view-full-mobile` there is no WhatsApp / SMS button; the Call icon always shows and gets the number from `crm.calls.dial` at the tap (only the phone's dialer shows it). Also, search finds a number only when typed in full. In views use `$lead->shown_mobile`, never `$lead->mobile`.

Roles made by the migration: **CRM Manager** (all), **Calling Agent** (dashboard, leads, create, edit, log calls, messages, reminders). `superadmin` gets all as well. Routes use `can:has-permission,'crm-…'`. The permission must be quoted, otherwise Laravel reads it as a route parameter and the gate receives `null`.

## Code

| Piece | Role |
|---|---|
| `public/css/crm-ui.css` | The look of the CRM (navy + teal, cards, tables, tabs), loaded after the generated `crm-scoped.min.css` |
| `database/migrations/2026_11_11_000001_create_calling_crm_tables.php` | Tables, default stages / dispositions / templates, permissions, roles; copies the old `lead_contacts` rows |
| `app/Models/Crm/*` | `CrmLead`, `CrmStage` (stage when `parent_id` is null, else sub-stage), `CrmDisposition`, `CrmCall`, `CrmReminder`, `CrmActivity` (timeline), `CrmTemplate`, `CrmImport` |
| `app/Services/Crm/CrmLeadService.php` | Every change to a lead (create, edit, stage, call, reminder, message, assign, import) + timeline |
| `app/Services/Crm/CrmSyncService.php` | Library sign-ups ↔ leads |
| `app/Services/Crm/CrmDashboardService.php` | Dashboard numbers |
| `app/Http/Controllers/Crm/*` | One controller per screen |
| `resources/views/crm/*` | Views (extend `layouts.crm`, fill `crm_content`, `page_actions`, `body_class`); `partials/sheets.blade.php` holds the Log call, Message, Follow-up and Status sheets |
| `resources/views/layouts/crm.blade.php` | Extends the common `layouts.admin` (same sidebar, header, title and breadcrumbs as every admin page; titles / breadcrumbs for `crm.*` routes are in `AppServiceProvider`). Wraps the screen in `.crm-scope` and loads the scoped CSS and the icons on CRM pages only |
| `resources/views/components/ui/*`, `resources/views/vendor/pagination/ui.blade.php` | Design-system Blade components (`<x-ui.*>`) and pager. Sheets / dropdowns / collapses use the Bootstrap 5 JS that `layouts.admin` already loads |
| `resources/views/crm/partials/when.blade.php` | Date and time in a table: calendar tile, time, day |
| `public/js/admin-crm.js` | Sheets, call timer, templates |
| `public/css/crm-desk.css` | Tablet and desktop look (768px and up): the same tabs, pills, cards and tables as the other admin pages. Inside `.crm-scope` `--ax-navy` is a fill colour, so navy text uses `--tint-text` |
| `public/css/crm-icons.css` | The admin's Lucide icons as `<i class="ci ci-phone"></i>`. Built by `python3 scripts/build-crm-icons.py` from `public/img/admin-icons.svg`; add a name there for a new icon. Font Awesome is not used in the CRM |
| `public/css/crm-app.css`, `public/js/admin-crm-app.js` | Phone app look and behaviour; page head on all screens |
| `public/crm-app/*` | Home-screen manifest and icons |
| `public/css/crm-scoped.min.css` | CRM CSS, limited to `.crm-scope` so it never touches the sidebar, header or other pages. Generated by `node scripts/scope-crm-css.cjs` from `resources/css/crm-source/admin.min.css`, the Tailwind admin build of `feature/advanced-shifts` (this branch has no Tailwind build): to change the CRM look, change `resources/css/admin/*` there, build, copy `public/css/admin.min.css` to `resources/css/crm-source/` and run the script |
| `database/migrations/2026_12_25_000001_add_calling_crm_menu_items.php` | "Calling CRM" entry in the superadmin sidebar (`menus` table), one child per screen behind its permission |
| `tests/Feature/CallingCrmTest.php` | Permissions, call logging, status, follow-ups, messages, import, export, settings |

The old `/leads` page (`LeadContactController`) still works; the migration copies its rows into the CRM once.
