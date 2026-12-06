# Lockers

Numbered lockers per branch, a locker dropdown that lists only free lockers, and a locker map.

## Setup

**Branches → "Lockers" tile** (one tile: fee a month + count and range, or "Off"; `lockerSeries.create`, saved by
`LockerController@updateSeries`). The page holds the on / off switch, the monthly fee and the series. The old
"Locker / month" page (`lockeramount.create`) now redirects here. The series fields are also on the new-branch form
and the onboarding (configure) form.

| Field | Column | Notes |
|---|---|---|
| Prefix | `branches.locker_prefix` | optional, up to 20 chars, e.g. `A-` |
| First locker | `branches.locker_from` | e.g. `001` |
| Last locker | `branches.locker_to` | e.g. `050`; at most 1000 lockers |
| (worked out) | `branches.locker_pad` | digits of the label: `001` → 3; `1` → no padding |

Leave both numbers empty to remove the series. The branch then works as before: the locker number is free text.

| Lockers on / off | `branches.hide_field` contains `"3"` = off | same switch as Setup → Show / Hide Options → Locker |
| Locker fee | `branches.locker_amount` | ₹ a month, 0–99,999. A fee of 0 still hides the locker fields (`is_locker()`) |

### Lockers off (`lockerEnabled()`, `LockerService::enabled()`)

Off removes lockers everywhere, while the fee and the series stay saved for when they are turned on again:

- booking, renew, edit / change plan, upgrade, reactivate and QR approval forms show no locker fields;
- the locker map is blocked and leaves the sidebar (`FeatureToggles` option `3` routes);
- no seat map lock icon, learner list chip, profile locker rows, drawer locker group, QR poster / public page fact or Limo locker stats;
- server side: new bookings (`StoreLearnerRequest`), renew / upgrade / reactivate (`LearnerOperationRequest`), QR approval
  and CSV import carry no locker (`locker_no` null, `locker_amount` 0; a renewal frees the old locker). Edit and Change Plan
  keep the running bill's locker as it is, so an already paid bill does not change;
- past bills, receipts and transaction details still show the locker amount that was charged;
- API: `data.locker_enabled` on the branch profile (docs/API.md).

## Rules (`App\Services\LockerService`)

- `learners.locker_no` keeps the plain number (7). The label is prefix + the padded number (`A-007`):
  `LockerService::label()`, or `lockerLabel()` in Blade.
- **A locker is booked** while it is held by an active learner of the branch: `learners.status = 1`, not
  deleted. This is the rule the old "already assigned" check used. Expired, closed and deleted learners free it.
- **`LockerService::validate()`** checks a locker before it is saved:
  - it must not be held by another active learner;
  - with a series, it must be inside the series. The exception is the learner's own current locker: an old
    number outside a new series is kept, never taken away.
- **Changing the series** is refused while a locker that is held would fall outside it.

These checks run in:

- `StoreLearnerRequest`: the booking form and the API seat-book.
- `LearnerOperationRequest`: renew, upgrade, change plan, edit plan, reactivate and the API operation.
- `QrEntryController::requestApproveEdit`: approving a QR booking.
- The CSV import (`Controller::importLockerClash`).

## Forms

`<x-locker-input>` is a dropdown of the free lockers when the branch has a series. On renew or edit it also
lists the learner's own locker. Without a series it is the old text box. The name and id don't change, so
`learner/script.blade.php` keeps working:

- **readonly** until Locker = yes;
- **`.val('')`** clears it;
- **`window.lbLockerEnsure()`** adds the learner's own locker to the renew popup.

Used in:

- the seat booking and renew popups (`learner/popup`);
- upgrade, change plan and edit plan;
- reactivate and the payment page;
- QR approval (`qrcode/verify_request`).

## Where lockers show

- **Locker map** (`lockers.map`, sidebar under Seat Map, "Seat Booking" permission):
  - every locker of the series is shown: free, booked, fee due, about to expire, in extension or frozen;
  - filters and search;
  - a click opens the learner, the plan and the full bill: one bill, plan + locker.
  - Lockers given outside the series are listed below.
- **Seat map:** a lock badge on the learner's avatar. The number is in the tooltip.
- **Learner list:** a chip, e.g. "Locker A-007 · ₹200".
- **Learner details:**
  - profile page and seat drawer: Locker yes/no, locker no., locker amount and payment status (of the one bill);
  - receipt, learner portal and Limo.
- **Restore:** if the learner's old locker was given to someone else meanwhile, the learner is restored
  without it and the message says so.

## DB

- `db/libraro_live_db_changes_2026-12-06.sql` section 3 (before the deploy): the branch columns.
- `db/libraro_live_db_changes_2026-12-06_after_deploy.sql` (after the deploy): the "Locker map" sidebar menu.
