# Data protection (DPDP Act, 2023)

The library is the **Data Fiduciary** for its learners' data. Libraro is the **Data Processor**. This module helps
the library meet its main duty, taking informed consent, in two parts:

1. **Owner acceptance.** On Settings → Data protection (DPDP) (`dpdp.index`, `/library/data-protection`), the owner
   reads what the Act asks of the library, ticks the box and types their name. Only the `library` guard (owner)
   can accept: staff (`library_user`) see the page but cannot accept. One row per library and version is stored in
   `library_dpdp_acceptances` (name, role, IP, user agent, time).
2. **Learner consent form.** The **Consent form** quick action on the learner profile (`dpdp.consent`,
   `/library/learner/{id}/consent-form`) downloads a pre-filled, single-page A4 PDF (dompdf, `resources/views/dpdp/consent-form.blade.php`).
   The library prints it, the learner signs it (the only signature box; under-18 learners are still marked
   "UNDER 18") and the library keeps it. Keep it to one page: sections 2 and 3 sit side by side for that. Until the owner accepts, the link redirects to the DPDP page.

## Code

| Part | Where |
| --- | --- |
| Acceptance, version, PDF data | `App\Services\DpdpService` (`VERSION`, `acceptance()`, `accepted()`, `accept()`, `consentPayload()`) |
| Routes | `App\Http\Controllers\DpdpController` (`index`, `accept`, `consentForm`) |
| Page | `resources/views/dpdp/index.blade.php`, `public/css/lb-dpdp.css` |
| PDF | `resources/views/dpdp/consent-form.blade.php` (reuses `receipts/partials/brand` style + band) |
| Table | migration `2026_12_06_000004_create_library_dpdp_acceptances_table`, live SQL section 4 |
| Menu | `db/libraro_live_db_changes_2026-12-06_after_deploy.sql` item 2 |

## Notes

- **Privacy on paper:** the PDF shows only the last 4 characters of the ID proof number.
- **Language:** the PDF is English only, because dompdf cannot shape Indic scripts. The panel page is translated (hi/gu/ta/pa).
- **New terms:** to change them, bump `DpdpService::VERSION`. `accepted()` checks the current version, so every
  library must accept again before downloading forms.
- **Legal review:** the texts are general guidance, not legal advice. Have a lawyer review them before relying on them.
