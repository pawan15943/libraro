# Staff attendance

Staff mark their own attendance by scanning a QR that the library owner keeps on screen at the entrance.
The QR changes every 30 seconds, so a photo of it stops working within a minute. The scan is tied to the
staff member's own panel login, so nobody can mark attendance for someone else. The owner's screen shows no
countdown and the new QR replaces the old one without a flicker, on purpose: staff should not notice it changes.

## Who sees what

| | Owner (`library` guard) | Staff (`library_user` guard) |
|---|---|---|
| Sidebar → Staff | Attendance QR, Staff Attendance (records) | Mark my attendance |
| `/library/staff-attendance/qr` | rolling QR + "Today" list (refreshes with the QR) | redirected to their own page |
| `/library/staff-attendance/qr/token` | JSON: QR svg, seconds left, today's list, KPI counts (`stats`: active, inside, out, waiting) | 403 |
| `/library/staff-attendance/records` | every staff member, current branch, date / staff filter | redirected to their own page |
| `/library/staff-attendance/my` | redirected to the QR | camera scanner + their own log (all branches) |
| `POST /library/staff-attendance/scan` | 403 | marks attendance (throttle 20/min) |

The links sit inside the existing **Staff** menu (no separate group). The split by role is done in
`partials/library-sidebar` (`$lpHiddenUrls`). The link rows have no permission of their own, so every plan gets
the feature; the "Staff" parent needs "Add User", but the sidebar still opens it with only the staff attendance
links for staff (or plans) without that permission.

## Rules (`App\Services\StaffAttendanceService`)

- **Token:** `LBSTAFF.` + base64 of `S|branchId|slot|hmac`. The slot is 30 seconds. The current slot and the one
  next to it are accepted, so a phone that reads the QR just as it changes still works. It is signed with its own
  context (`staff|…`), so a staff QR never marks learner attendance and a learner QR never marks staff attendance.
- **Only active staff can mark:** `library_users.status = 1`, not deleted, and the library active and not deleted.
- **Same library, assigned branch:** the QR's branch must belong to the staff member's library and be in their
  `branch_id` list. Staff with an empty list work in every branch of the library.
- **In / out:** the first scan of the day in a branch creates the `staff_attendances` row (`in_time`). Every later
  scan moves `out_time` and adds 1 to `punches`. Worked hours = `out_time − in_time`.
- **Repeat scans:** a scan within 60 seconds of the staff member's last scan is answered "Already marked" and
  nothing is saved (double tap, shaky camera).
- **Every scan is logged** in `staff_attendance_logs` (type `in` / `out`, time, IP, user agent). The owner sees the
  logs as time chips on each record, and staff see their own logs.

## Tables

- `staff_attendances`: one row per staff member, branch and day. Unique on `(library_user_id, branch_id, date)`.
- `staff_attendance_logs`: one row per scan.

Migrations `2026_12_13_000001` and `2026_12_13_000002`. Live SQL: `db/libraro_live_db_changes_2026-12-13.sql`
(section 1 = tables, before the deploy; section 2 = sidebar menu, after the deploy).

## Files

`app/Http/Controllers/StaffAttendanceController.php`, `app/Services/StaffAttendanceService.php`,
`app/Models/StaffAttendance.php`, `app/Models/StaffAttendanceLog.php`, `resources/views/staff-attendance/*`,
`public/css/lb-staff-attendance.css`, `tests/Feature/StaffAttendanceTest.php`.
