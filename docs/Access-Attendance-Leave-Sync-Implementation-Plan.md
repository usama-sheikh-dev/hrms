# Access → MySQL Attendance & Leave Sync — Implementation Plan

| Field | Value |
|--------|--------|
| **Product** | NAVTTC HRMS (Laravel) |
| **Source system** | `navttcAttendanceCode` / ZKTeco Access DB (`att2000.mdb`) |
| **Target** | Existing HRMS MySQL tables (+ one sync-history table) |
| **Document version** | 1.1 |
| **Date** | November 2026 |
| **Status** | Implemented (chunked Bus::batch; first sync = full history) |
| **Run model** | **Queued Job** (dispatch) — no Artisan CLI command required |

---

## 1. Goal

Sync **employee attendance** and **leave** data from the live Microsoft Access database (`att2000.mdb`) into the Laravel HRMS MySQL database.

### Principles

1. **HRMS-first fetch** — load badge numbers from HRMS employees, then pull **only those employees** from Access (not the full Access user list).
2. **No wipe/replace** — never truncate or replace all attendance/leave rows. Only **insert new** or **update changed** records.
3. **Badge as unique link** — Access `USERINFO.Badgenumber` ↔ HRMS `hrms_employees.bioEmpId`.
4. **Existing live tables only** — seed into current attendance/leave tables (no parallel `zk_*` live tables).
5. **JSON per sync + history** — each sync builds one JSON payload and stores it in **one** history table for audit/replay.
6. **Queued Job (not CLI)** — when the user clicks **Start sync**, the app **dispatches a Laravel Job** to the queue. The server’s **existing queue worker** processes it. No `php artisan …` command is required for normal use.
7. **Local first** — develop/test on local PC via OpenVPN + UNC share; live server later changes only the Access path in `.env`.

---

## 2. How the sync is started (important)

### Primary flow (required)

```text
User clicks "Sync biometric data"
  → confirms "Yes, start sync"
  → dispatch(SyncAccessAttendanceJob)   // (name TBD)
  → Job enters the queue
  → Queue worker (already running on server) picks up the Job
  → Job: Access → JSON → history → seed MySQL
  → UI shows "Sync in progress…", then latest result when done
```

| Trigger | What happens |
|---------|----------------|
| **UI button** (Attendance / Leave reports) | Dispatches the Job |
| **Queue worker** | Already running on live → runs the Job automatically once dispatched |
| **Optional later: schedule** | Can also `dispatch` the **same Job** every N minutes (still no manual CLI) |

### Not used for normal operation

- ~~`php artisan hrms:sync-access-attendance`~~ — **not required**.  
  Do **not** rely on developers/operators running an Artisan command.  
  All production runs go through **Job + queue**.

---

## 3. Source system (navttcAttendanceCode)

| Item | Detail |
|------|--------|
| App type | Published ASP.NET MVC 5 (precompiled), .NET Framework 4.6.1 |
| DB file | Microsoft Access `att2000.mdb` |
| Client live path | `D:\Attendance DB Live\att2000.mdb` |
| Dev access (this PC) | OpenVPN → `\\192.168.0.103\Attendance DB Live\att2000.mdb` |
| Connection | OLEDB in old app; **PDO ODBC** from Laravel |

### Access tables used for sync

#### `USERINFO` (employees)

| Column | Use |
|--------|-----|
| `USERID` | Internal Access user id |
| `Badgenumber` | Badge / Emp No → match `bioEmpId` |
| `Name` | Name |
| `DEFAULTDEPTID` | Department |
| `SSN` | Title-related field in old UI |
| `Gender` | Gender |
| `TITLE` | Title |

#### `CHECKINOUT` (raw punches)

| Column | Use |
|--------|-----|
| `USERID` | Link to `USERINFO` |
| `CHECKTIME` | Punch date/time |
| `CHECKTYPE` | In/Out type |
| `VERIFYCODE` | Verify method |
| `SENSORID` | Device |
| `Memoinfo` | Memo |

#### `USER_SPEDAY` (leave rows)

| Column | Use |
|--------|-----|
| `USERID` | Employee |
| `STARTSPECDAY` | Leave from |
| `ENDSPECDAY` | Leave to |
| `DATEID` | Leave type id → `LeaveClass.LeaveId` |
| `YUANYING` | Reason (old UI: Remarks) |
| `MemoReply` | Memo reply |

#### `LeaveClass` (leave types)

| Column | Use |
|--------|-----|
| `LeaveId` | Type id |
| `LeaveName` | Type name |

#### Optional lookups (not nested under every employee)

| Table | Columns |
|-------|---------|
| `DEPARTMENTS` | `DEPTID`, `SUPDEPTID`, `DEPTNAME` |
| `HOLIDAYS` | `HOLIDAYID`, `HOLIDAYNAME`, year/month/day, type |

> Shared lookups may appear once at the top of the JSON. They are **not** required as new MySQL live tables.

---

## 4. Target MySQL tables (HRMS)

### Live data (existing — no new parallel business tables)

| Access data | MySQL table | Notes |
|-------------|-------------|--------|
| Daily attendance | `hrms_attendance` | One row per employee per date (`checkInTime` / `checkOutTime`) |
| Leave requests | `hrms_leave_requests` | Mark synced rows with `entrySource = 'access'` |
| Employee match | `hrms_employees.bioEmpId` | Unique biometric / badge id |
| Leave type map | `hrms_leave_types` | Map Access `LeaveClass` → existing codes/names |
| Attendance status | `hrms_attendance_types` | e.g. present / late / absent when calculated |

### History (one new table only)

**`hrms_access_sync_histories`** — append-only audit of each sync JSON.

| Column | Type (suggested) | Purpose |
|--------|------------------|---------|
| `id` | bigint PK | |
| `syncedAt` | datetime | When sync ran / finished |
| `syncType` | varchar | e.g. `incremental`, `full` |
| `badgeFilterCount` | int | HRMS badges requested |
| `employeeCount` | int | Employees present in JSON |
| `insertedCount` | int | New live rows |
| `updatedCount` | int | Updated live rows |
| `skippedCount` | int | Unchanged / unmatched / skipped |
| `status` | varchar | `running` / `success` / `failed` / `partial` |
| `errorMessage` | text nullable | Failure detail |
| `payloadJson` | longtext / json | Full sync JSON snapshot |
| `createdAt` | timestamp | |
| `updatedAt` | timestamp | |

No other new MySQL tables for punches, users, or staging.

---

## 5. High-level architecture

```text
UI: Sync biometric data → Yes, start sync
        │
        ▼
  dispatch(SyncAccessAttendanceJob)
        │
        ▼
  Laravel queue  ←── queue worker already running on server
        │
        ▼
HRMS MySQL (hrms_employees.bioEmpId)
        │
        ▼
   Badge list (HRMS-first)
        │
        ▼
Access att2000.mdb (ODBC)
  USERINFO / CHECKINOUT / USER_SPEDAY / LeaveClass
        │
        ▼
   Build JSON (per badge)
        │
        ├──────────────────────────────┐
        ▼                              ▼
hrms_access_sync_histories      Seed live tables
   (JSON + status/counts)       hrms_attendance
                                hrms_leave_requests
```

### Environments

| Environment | Access path |
|-------------|-------------|
| Local PC | VPN + `\\192.168.0.103\Attendance DB Live\att2000.mdb` (or mapped `Z:\att2000.mdb`) |
| Live server | LAN/local path such as `D:\Attendance DB Live\att2000.mdb` (no VPN if on same network) |

Laravel app UI always reads/writes **MySQL**. Access is used **only inside the queued Job**.

---

## 6. JSON payload shape

Each sync produces one JSON document (also saved in `payloadJson`).

```json
{
  "exportedAt": "2026-11-11T14:00:00+05:00",
  "syncType": "incremental",
  "lookups": {
    "leaveClasses": [
      { "leaveId": 1, "leaveName": "Casual" }
    ],
    "departments": [],
    "holidays": []
  },
  "employees": {
    "2340234": {
      "badgeNumber": "2340234",
      "accessUserId": 56,
      "profile": {
        "name": "Ali Khan",
        "defaultDeptId": 3,
        "ssn": null,
        "gender": null,
        "title": null
      },
      "punches": [
        {
          "checkTime": "2026-11-10 09:05:12",
          "checkType": "I",
          "verifyCode": 1,
          "sensorId": 1,
          "memoinfo": null
        }
      ],
      "attendanceDays": [
        {
          "date": "2026-11-10",
          "checkInTime": "09:05:12",
          "checkOutTime": "17:12:01"
        }
      ],
      "leaves": [
        {
          "startDate": "2026-11-01",
          "endDate": "2026-11-03",
          "leaveClassId": 1,
          "leaveClassName": "Casual",
          "reason": "Personal"
        }
      ]
    }
  }
}
```

### Rules

- Key employees by **badge number** (`Badgenumber` / `bioEmpId`).
- Nest only data that belongs to that employee under their badge.
- Keep shared lookups at the top (`leaveClasses`, etc.).
- Prefer `attendanceDays` for MySQL seeding; keep raw `punches` for audit/debug.

---

## 7. Fetch strategy (HRMS-first)

### Step 1 — Badges from MySQL

```text
SELECT id, bioEmpId
FROM hrms_employees
WHERE bioEmpId IS NOT NULL AND bioEmpId <> ''
```

Build map: `badgeNumber → employeeId`.

### Step 2 — Resolve Access users for those badges only

```sql
SELECT USERID, Badgenumber, Name, DEFAULTDEPTID, SSN, Gender, TITLE
FROM USERINFO
WHERE Badgenumber IN (...)
```

### Step 3 — Punches / leaves for those `USERID`s only

```sql
SELECT USERID, CHECKTIME, CHECKTYPE, VERIFYCODE, SENSORID, Memoinfo
FROM CHECKINOUT
WHERE USERID IN (...)
  AND CHECKTIME >= ?

SELECT USERID, STARTSPECDAY, ENDSPECDAY, DATEID, YUANYING, MemoReply
FROM USER_SPEDAY
WHERE USERID IN (...)
  AND (STARTSPECDAY >= ? OR ENDSPECDAY >= ?)
```

### Step 4 — Aggregate punches → daily attendance

For each badge + calendar date:

- `checkInTime` = earliest punch time that day  
- `checkOutTime` = latest punch time that day (if more than one)

Then map into `hrms_attendance`.

---

## 8. Idempotent seed rules (no damage to older data)

### Attendance → `hrms_attendance`

Natural key: **`(employeeId, attendanceDate)`**

| Situation | Action |
|-----------|--------|
| No row for that employee + date | **INSERT** |
| Row exists, same in/out times | **SKIP** |
| Row exists, Access in/out different | **UPDATE that row only** |
| Days outside extract window | **Untouched** |

Optional hardening: unique index on `(employeeId, attendanceDate)`.

### Leave → `hrms_leave_requests`

Natural key: **`(employeeId, startDate, endDate, leaveTypeId)`** with `entrySource = 'access'`

| Situation | Action |
|-----------|--------|
| No matching Access-sourced row | **INSERT** (`entrySource = 'access'`) |
| Same key, same fields | **SKIP** |
| Same key, reason/dates changed in Access | **UPDATE that row only** |
| Leaves outside extract window | **Untouched** |
| HR-entered leaves (`entrySource != 'access'`) | **Never overwritten by sync** |

### Watermark (incremental) + first full sync

- **First sync** (`syncType = full`): full Access history from earliest punch/leave (or fallback start date), split into **queued chunk Jobs**:
  - badge batches (`HRMS_ACCESS_SYNC_BADGE_CHUNK_SIZE`)
  - exclusive month windows (`HRMS_ACCESS_SYNC_CHUNK_BY_MONTH`) so ranges do not overlap
  - one **parent** `hrms_access_sync_histories` row stays `running` until the Laravel `Bus::batch` finishes
- **Later syncs** (`incremental`): from last successful/partial `syncedAt` minus **overlap days**, chunked by badge only (single open-ended date window).
- Re-read a **small overlap** (e.g. last 1–2 days) so same-day late check-outs update correctly.
- Upsert/skip remains idempotent across chunks (no wipe; leave rows spanning months may be seen by more than one month window but natural key prevents duplicates).

---

## 9. Leave type mapping

Access `LeaveClass` names/ids must map to existing `hrms_leave_types` (codes such as casual, sick, annual, …).

| Access `LeaveName` (example) | HRMS `hrms_leave_types.code` |
|------------------------------|------------------------------|
| Casual | `casual` |
| Sick | `sick` |
| … | … (configured map) |

Unmapped leave types → skip that leave row and log it (do not invent types unless product owners approve).

---

## 10. What will be implemented (deliverables)

### Already in place (prerequisites)

- [x] Access ODBC connection wiring (`OdbcConnector`, `db.connector.odbc`, `access` connection in `config/database.php`)
- [x] `.env` keys: `ACCESS_DSN`, `ACCESS_DB_PATH`
- [x] Local Access Engine + PDO ODBC (XAMPP PHP) for connectivity testing
- [x] Live/server assumption: **queue worker already running** (Job will be consumed automatically after dispatch)

### Implemented

1. [x] **Migration** — `hrms_access_sync_histories` (`status = running` supported).
2. [x] **Model** — `HrmsAccessSyncHistory`.
3. [x] **Optional migration** — unique index on `hrms_attendance (employeeId, attendanceDate)` (skipped automatically if duplicates exist).
4. [x] **Queued Job** — `App\Jobs\SyncAccessAttendanceJob` + `HrmsAccessAttendanceSyncService`
   - History row `running` → Access extract → JSON → upsert/skip → final status
5. [x] **UI dispatch** — `confirmAccessSync()` creates history + `dispatch(SyncAccessAttendanceJob)` (no Artisan).
6. [x] **LeaveClass → leave type map** — `config/hrms_access_sync.php`.
7. [x] **Logging / job summary** — counts + warnings on history row; errors logged.
8. **Optional later** — schedule that **dispatches the same Job** every N minutes (still no CLI).
9. [x] **Docs / runbook** — local VPN steps + live path notes (this document).

### UI (wired to real Job)

- [x] **Sync biometric data** button in report **breadcrumb** (Attendance + Leave reports)  
- [x] Shared modal: latest sync only + Start sync → confirm  
- [x] Instant open + registry-style **Loading data…** loader  
- [x] **Sync in progress…** state (can close/reopen; Start stays disabled while running) — polls history  
- [x] Shared concern: `InteractsWithAccessBiometricSyncModal`  
- [x] Shared view: `resources/views/filament/pages/hrms-reports/partials/access-sync-modal.blade.php`

### Out of scope (for this phase)

- Artisan CLI sync command as the primary runner  
- Rebuilding/editing the old ASP.NET `navttcAttendanceCode` source  
- Syncing login/settings/logging tables from Access  
- Creating parallel live punch tables in MySQL  
- Auto-creating HRMS employees from Access users  

---

## 11. Job + queue behaviour

### When user clicks Start

1. Prevent a second sync if history already has `status = running`.  
2. Create history row (`status = running`).  
3. `dispatch(SyncAccessAttendanceJob::class)` (or with history id).  
4. Modal shows **Sync in progress…** (Close allowed).  
5. Re-opening the modal while running still shows **in progress** (Start disabled).  
6. Queue worker executes the Job.  
7. On finish, history row gets counts + final status.  
8. Modal / poll refreshes **Last sync result**.

### Runtime checklist

1. VPN connected (local) / Access path reachable (live).  
2. ODBC driver matches PHP bitness (64-bit).  
3. `ACCESS_DSN` / `ACCESS_DB_PATH` correct in `.env`.  
4. PHP used by queue worker has `pdo_odbc` enabled.  
5. **Queue worker is running** on the server (already expected).  
6. History row written even if seeding fails (`status = failed`) so JSON/errors can be inspected.

### Page reload while Job is running

- Safe: Job continues on the **queue worker** (not tied to the browser).  
- Re-open modal → read latest history; if `running`, show in-progress UI again.

---

## 12. Acceptance criteria

- [x] Sync is started by **dispatching a Job** from the UI (no required Artisan command).  
- [x] Queue worker processes the Job (server queue already running).  
- [x] Sync reads **only** employees whose `bioEmpId` exists in HRMS.  
- [x] JSON is grouped **per badge** with profile / punches / attendanceDays / leaves.  
- [x] Each run stores full JSON in `hrms_access_sync_histories`.  
- [x] History supports `running` then final `success` / `partial` / `failed`.  
- [x] New attendance days are inserted into `hrms_attendance`.  
- [x] Existing attendance days are updated only when in/out times change.  
- [x] Unchanged days are skipped; older days outside the window stay intact.  
- [x] New Access leaves insert into `hrms_leave_requests` with `entrySource = 'access'`.  
- [x] Duplicate Access leaves are skipped; changed ones update in place.  
- [x] HR manual leave rows are not overwritten.  
- [x] Unmatched badges and unmapped leave types are reported, not silently invented.  
- [x] No extra live MySQL tables beyond the single history table.  
- [x] While Job is running, UI shows in-progress and blocks a second Start.

---

## 13. Local vs live

| Topic | Local PC | Live server |
|-------|----------|-------------|
| VPN | Required (OpenVPN) | Usually not |
| Path | UNC share or mapped drive | Local/LAN path to same live `.mdb` |
| How sync runs | Dispatch Job → local queue worker | Dispatch Job → **existing** queue worker |
| Optional auto sync | Optional schedule that **dispatches Job** | Same |
| App UI | Always MySQL | Always MySQL |

Changing environment should require **`.env` path/DSN only**, not code changes.

---

## 14. Implementation order

1. Confirm sample badge overlap (`bioEmpId` ↔ `Badgenumber`) on a few known employees.  
2. Add `hrms_access_sync_histories` migration + model (`running` status supported).  
3. Implement extract → JSON builder (HRMS-first) inside service/Job.  
4. Persist history row (`running` → final).  
5. Implement attendance aggregate + insert/update/skip.  
6. Implement leave insert/update/skip + leave-type map.  
7. Create `SyncAccessAttendanceJob` and wire `confirmAccessSync()` to **dispatch** it.  
8. UI: poll/refresh latest history for real in-progress / completed states.  
9. Optional unique index on attendance natural key.  
10. Optional: schedule that dispatches the same Job on live.

---

## 15. Related project files

| Area | Path |
|------|------|
| ODBC connector | `app/Database/OdbcConnector.php` |
| Connector binding | `app/Providers/AppServiceProvider.php` |
| DB connections | `config/database.php` (`access`) |
| Env | `.env` → `ACCESS_DSN`, `ACCESS_DB_PATH` |
| Sync modal UI | `resources/views/filament/pages/hrms-reports/partials/access-sync-modal.blade.php` |
| Sync modal concern | `app/Filament/Pages/Reports/Concerns/InteractsWithAccessBiometricSyncModal.php` |
| Attendance model | `app/Models/HrmsAttendance.php` |
| Leave request model | `app/Models/HrmsLeaveRequest.php` |
| Employee badge field | `hrms_employees.bioEmpId` |
| Orchestrator Job | `app/Jobs/SyncAccessAttendanceJob.php` |
| Chunk Job | `app/Jobs/SyncAccessAttendanceChunkJob.php` |
| Sync service | `app/Services/Hrms/HrmsAccessAttendanceSyncService.php` |
| Sync config | `config/hrms_access_sync.php` |
| History model | `app/Models/HrmsAccessSyncHistory.php` |
| Job batches table | `job_batches` (required for `Bus::batch`) |
| Old app backup | `NVQF-Data/8- HRMS/Code Backups/navttcAttendanceCode` |

---

*End of implementation plan (v1.1 — Job/queue based; no CLI required).*
