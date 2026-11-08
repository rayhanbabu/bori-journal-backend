# Attendance List API

Source of truth: `App\Services\Attendance\StudentAttendanceService\AttendanceList`.

## Endpoint

| Item | Value |
|------|--------|
| Method | `GET` |
| URL | `/api/{school_username}/attendance-list` |
| Auth | `Bearer` token (`auth:sanctum`) |
| Middleware | `AttendanceMiddleware:{school_username}` |
| Controller | `StudentattendanceController@attendance_list` |
| Service | `App\Services\Attendance\StudentAttendanceService\AttendanceList` |

### Example

```http
GET /api/demo-school/attendance-list?from_date=2026-08-01&to_date=2026-08-15&user_type=Student&page=1&perPage=15
Authorization: Bearer {token}
Accept: application/json
```

---

## Request (query parameters)

### Required

| Parameter | Type | Rules | Description |
|-----------|------|--------|-------------|
| `from_date` | date | `required\|date` | Range start |
| `to_date` | date | `required\|date\|after_or_equal:from_date` | Range end. Inclusive span must be **≤ 31 calendar days** (`diffInDays` ≤ 30) |

### Optional filters (validated)

| Parameter | Type | Rules / values | Description |
|-----------|------|----------------|-------------|
| `user_type` | string | `Student` \| `Employee` | Person type (`studentattendances.user_type`) |
| `user_id` | integer | — | `studentattendances.user_id` |
| `enroll_id` | integer | — | `studentattendances.enroll_id` |
| `shift_id` | integer | exists:shifts | `studentattendances.shift_id` |
| `status` | string | `Present`, `Absent`, `Leave`, `Holiday`, `Weekend` | Day status |
| `is_late` | boolean | `0`/`1` / `true`/`false` | Uses `$request->has('is_late')`. `true` → `late_minutes > 0`; `false` → late ≤ 0 or null |
| `is_early` | boolean | same | Same pattern on `early_exit_minutes` |
| `is_overtime` | boolean | same | Same pattern on `overtime_minutes` |
| `search` | string | — | Matches `user_id`, user `name` / `phone` / `email` / `username`, enroll `roll` |
| `page` | integer | min 1 | Page of **people** (default `1`) |
| `perPage` | integer | 1–300 | Page size (default `10`) |

### Optional filters (applied, not in validator)

These are still applied when present:

| Parameter | Type | Applied as |
|-----------|------|------------|
| `employee_id` | integer | `studentattendances.employee_id` |
| `shiftgroup_id` | integer | `studentattendances.shiftgroup_id` |

### Student enroll filters (optional)

Applied with `whereHas('enroll')`. Each is also validated `nullable|integer|exists:{table},id`.

| Parameter | Exists table |
|-----------|--------------|
| `sessionyear_id` | sessionyears |
| `programyear_id` | programyears |
| `level_id` | levels |
| `faculty_id` | faculties |
| `department_id` | departments |
| `section_id` | sections |

### Employee filters (optional)

Applied with `whereHas('employee')`. **Not** in the validator (no `exists` check).

| Parameter | Type |
|-----------|------|
| `workplace_id` | integer |
| `unit_id` | integer |
| `subunit_id` | integer |
| `designation_id` | integer |

### Example query

```
/api/{school_username}/attendance-list
  ?from_date=2026-08-01
  &to_date=2026-08-31
  &user_type=Employee
  &is_late=1
  &is_overtime=0
  &workplace_id=2
  &shiftgroup_id=5
  &page=1
  &perPage=20
```

---

## Behaviour

1. Load `studentattendances` for the school and date range (inclusive).
2. Eager-load user, shift, shiftgroup, enroll (+ academic names), employee (+ workplace/unit/subunit/designation).
3. Filter, then **sort rows** by enroll roll (numeric first), then `user_id`, then `attendance_date`.
4. **Group by `user_id`**. Pagination is per person, not per attendance row.
5. `date_list` / `date_and_day_list` / `start_of_day_list` are built only from dates that appear in the **filtered result set**.
6. Top-level `summary` is aggregated across **all** matching people, then the current page of people is sliced.

---

## Response

### Success — `200`

```json
{
  "message": "Success",
  "data": [
    {
      "user_id": 101,
      "employee_id": 12,
      "student_id": null,
      "name": "John Doe",
      "roll": null,
      "enroll_id": null,
      "user_type": "Employee",
      "workplace_id": 1,
      "workplace_name": "Main Campus",
      "unit_id": 2,
      "unit_name": "Admin",
      "subunit_id": 3,
      "subunit_name": "HR",
      "designation_id": 4,
      "designation_name": "Officer",
      "sessionyear_id": null,
      "sessionyear_name": null,
      "programyear_id": null,
      "programyear_name": null,
      "department_id": null,
      "department_name": null,
      "section_id": null,
      "section_name": null,
      "faculty_id": null,
      "faculty_name": null,
      "level_id": null,
      "level_name": null,
      "shift_group_id": 5,
      "shift_group_name": "Morning",
      "shift_start_time": "09:00 AM",
      "shift_end_time": "05:00 PM",
      "daily_office_hours_in_minutes": 480,
      "profile_picture": "profile_picture123.jpg",
      "attendance": {
        "1722470400000": {
          "date": "01.08.2026 (Fri)",
          "shift_start_time": "09:00",
          "shift_end_time": "17:00",
          "first_in": "09:12",
          "last_out": "17:05",
          "working_hour": "7h 53m",
          "is_late": true,
          "is_early": false,
          "status": "Present",
          "monthly_report_display_string": "P",
          "late_by": "0h 12m",
          "early_exit_by": "-",
          "overtime_hour": "-",
          "remarks": null,
          "studentattendance_id": 9001,
          "final_submit_status": 0,
          "sms_status": 0
        }
      },
      "summary": {
        "total_late_entry": 1,
        "total_early_exit": 0,
        "total_leave": 0,
        "total_weekend": 4,
        "total_holiday": 1,
        "total_absent": 0,
        "total_present": 20,
        "total_working_minutes": 9600,
        "total_expected_minutes": 10000,
        "total_overtime_minutes": 30,
        "total_late_minutes": 45,
        "total_early_exit_minutes": 0,
        "total_applicable_days": 25,
        "total_day": 25,
        "total_working_day": 20,
        "total_working_hour": "160h 0m",
        "total_expected_hour": "166h 40m",
        "total_overtime_hour": "0h 30m",
        "total_late_hour": "0h 45m",
        "total_early_exit_hour": "0h 0m"
      }
    }
  ],
  "date_list": ["01.08.2026 (Fri)", "02.08.2026 (Sat)"],
  "date_and_day_list": [
    { "date": "01", "day": "Fri" },
    { "date": "02", "day": "Sat" }
  ],
  "start_of_day_list": [1722470400000, 1722556800000],
  "summary": {
    "total_absent_count": 0,
    "total_late_count": 1,
    "total_leave_count": 0,
    "total_present_count": 20,
    "total_weekend_count": 4,
    "total_holiday_count": 1,
    "total_early_exit_count": 0,
    "total_working_minutes": 9600,
    "total_expected_minutes": 10000,
    "total_overtime_minutes": 30,
    "total_late_minutes": 45,
    "total_early_exit_minutes": 0,
    "total_working_hours": "160h 0m",
    "total_overtime_hours": "0h 30m",
    "total_expected_hours": "166h 40m",
    "total_late_hours": "0h 45m",
    "total_early_exit_hours": "0h 0m"
  },
  "school_name": "Demo School",
  "address": "Dhaka",
  "total": 45,
  "current_page": 1,
  "last_page": 3,
  "per_page": 15,
  "month_year": "August 2026",
  "from_date": "2026-08-01",
  "to_date": "2026-08-15"
}
```

`school_name` comes from `schools.english_name` (fallback: `school_username`). `address` comes from `schools.short_address`. `month_year` is `from_date` formatted as `F Y`.

### Field notes

| Field | Meaning |
|-------|---------|
| `data[]` | One object per `user_id` |
| `data[].attendance` | Map keyed by start-of-day timestamp (ms). Only days that have a row for that person |
| `data[].shift_start_time` / `shift_end_time` | Person-level, `h:i A` from the first row (or related shift) |
| `data[].attendance[].shift_start_time` / `first_in` / `last_out` | Day-level, first 5 chars (`HH:MM`) or `"-"` |
| `data[].daily_office_hours_in_minutes` | `Shift::minutesBetween` on first row (night shift aware); fallback `shift.working_minutes` |
| `data[].profile_picture` | Raw `users.profile_picture` filename |
| `data[].summary.total_applicable_days` / `total_day` | Count of that person’s attendance days in the result |
| `data[].summary.total_working_day` | `total_day - (total_holiday + total_weekend)` |
| `data[].summary.total_expected_minutes` | Sum of each day’s `shift_start_time` → `shift_end_time` via `Shift::minutesBetween` |
| Hour strings | `"{hours}h {mins}m"` from minutes |
| `date_list` / `start_of_day_list` | Only dates present in the filtered rows |
| Top-level `summary` | Aggregates across **all** matching people (not only current page) |
| `total` / `last_page` | Count of **people**, not attendance rows |

### Day status display

| `status` | `monthly_report_display_string` |
|----------|----------------------------------|
| Present | `P` |
| Absent | `A` |
| Leave | `Lv` |
| Holiday | `H` |
| Weekend | `W` |
| anything else | `--` |

Late / early / overtime day fields use `"-"` when the minute value is `0`.

### Validation error — `422`

```json
{
  "message": "Validation failed",
  "errors": {
    "to_date": [
      "The date range must not exceed 31 days."
    ]
  }
}
```

---

## Route definition

```php
// routes/attendance.php
Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('AttendanceMiddleware:{school_username}')->group(function () {
        Route::get('/{school_username}/attendance-list', [StudentattendanceController::class, 'attendance_list']);
    });
});
```
