# Attendance & Daily Work Tracking Guide — Property Cruise

## 1. Daily Check-In & 24-Hour Rule
- On first workday login (or when 24+ hours have passed since the last valid check-in and no valid record exists for the current workday), `EnsureDailyAttendance` redirects agency staff to `/workspace/attendance/check-in` (**Good Morning — Mark Your Attendance**).
- Refreshing the browser or logging in again on the same workday never creates duplicate attendance rows.
- Overnight shifts (e.g. `22:00`–`06:00`) map early-morning hours to the shift's start date.

## 2. Breaks, Checkout & Live Status
- Employees can start/end breaks (`lunch`, `tea`, `personal`, `other`) from **My Attendance** (`/workspace/attendance/my`). Simultaneous breaks are blocked.
- Checking out calculates gross duration minus breaks = net working hours, and flags `half_day` if below the shift's `half_day_threshold_minutes`.
- Live status (`working`, `on_break`, `idle`, `checked_out`, `on_leave`, `absent`, `incomplete`, `not_checked_in`) is driven by real application interaction heartbeats (`/workspace/heartbeat`) and configurable `idle_threshold_minutes`.

## 3. Dashboards, Reports, Leaves, Corrections & Shifts
- **Today's Attendance:** `/workspace/attendance/today` (live summary cards, filters, 30s polling, and **View Daily Report** per employee).
- **Daily / Weekly / Monthly Reports & CSV Export:** `/workspace/attendance/reports`.
- **Leave Management:** `/workspace/attendance/leaves` (approved leaves automatically mark `on_leave` and prevent false absence).
- **Attendance Corrections:** `/workspace/attendance/corrections` (manager/HR approval required; preserves original values in `AuditLog`).
- **Shifts & Holidays:** `/workspace/attendance/shifts`.
- **Super Admin Global Oversight:** `/admin/attendance` (audited cross-agency summary).
