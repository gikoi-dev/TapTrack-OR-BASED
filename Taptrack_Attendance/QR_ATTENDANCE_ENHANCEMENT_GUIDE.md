# Enhanced QR Code Attendance System - Implementation Guide

**Version:** 2.0 Enhanced  
**Date:** April 15, 2026  
**Status:** Production Ready

---

## 📋 Table of Contents

1. [System Overview](#system-overview)
2. [Database Schema Changes](#database-schema-changes)
3. [Backend Logic](#backend-logic)
4. [Frontend Components](#frontend-components)
5. [Workflow & Examples](#workflow--examples)
6. [Configuration Guide](#configuration-guide)
7. [Troubleshooting](#troubleshooting)
8. [API Reference](#api-reference)

---

## System Overview

### What's New?

The enhanced QR Code Attendance System adds critical attendance tracking features:

| Feature | Before | After |
|---------|--------|-------|
| **Scan Limit** | 1 scan per student per event | 2+ scans (Time-In, Time-Out) |
| **Time Tracking** | Single timestamp only | Separate time_in and time_out |
| **Duplicate Prevention** | Hard reject UNIQUE constraint | Soft cooldown (15 seconds) |
| **Timing Rules** | None | Event start/end window validation |
| **Admin Control** | Automatic only | Automatic + Manual overrides |
| **Audit Trail** | Basic logging | Detailed scan_audit_log table |

### Key Benefits

✅ **Prevents Accidental Double Scans** - 15-second cooldown prevents accidental duplicate scans  
✅ **Tracks Attendance Duration** - Calculates time spent (time_out - time_in)  
✅ **Event Timing Enforcement** - Validates event start/end times and time-out windows  
✅ **Flexible Admin Controls** - Manual overrides for edge cases  
✅ **Detailed Auditing** - Complete scan attempt history for security and debugging  

---

## Database Schema Changes

### Migration File

Location: `database/migrations/005_enhanced_attendance_system.php`

### New/Modified Tables

#### 1. **attendance** (MODIFIED)

Added columns to support time-in/time-out tracking:

```sql
ALTER TABLE attendance ADD COLUMN time_in DATETIME DEFAULT NULL;
ALTER TABLE attendance ADD COLUMN time_out DATETIME DEFAULT NULL;
ALTER TABLE attendance ADD COLUMN last_scan_at TIMESTAMP DEFAULT NULL;
ALTER TABLE attendance ADD COLUMN scan_count INT DEFAULT 1;
```

**Column Descriptions:**
- `time_in DATETIME` - The timestamp when student scanned for check-in
- `time_out DATETIME` - The timestamp when student scanned for check-out (NULL until checked out)
- `last_scan_at TIMESTAMP` - Used to track last scan for cooldown validation
- `scan_count INT` - Number of successful scans for this attendance record

**Important Change:** The original `UNIQUE KEY (student_id, event_id)` constraint is **still enforced**, preventing multiple different attendance records for same student/event. However, the same record is **updated** for time_out, allowing multiple scans.

#### 2. **events** (MODIFIED)

Added timing and time-out window configuration:

```sql
ALTER TABLE events ADD COLUMN start_time TIME DEFAULT '08:00:00';
ALTER TABLE events ADD COLUMN end_time TIME DEFAULT '17:00:00';
ALTER TABLE events ADD COLUMN time_out_window_minutes INT DEFAULT 30;
```

**Column Descriptions:**
- `start_time TIME` - When event starts (HH:MM:SS format)
- `end_time TIME` - When event ends (HH:MM:SS format)
- `time_out_window_minutes INT` - Minutes before `end_time` when time-out scanning is allowed (default: 30 minutes)

**Example:**
- Event: 08:00 AM - 12:00 NN
- `time_out_window_minutes = 30`
- Time-out scanning allowed: 11:30 AM - 12:00 NN

#### 3. **qr_tokens** (NEW)

Stores secure, per-event QR tokens for future enhanced security:

```sql
CREATE TABLE qr_tokens (
    id VARCHAR(36) PRIMARY KEY,
    event_id INT NOT NULL,
    student_id VARCHAR(36) NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    is_used TINYINT(1) DEFAULT 0,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_event_student (event_id, student_id)
);
```

**Purpose:** Enables future single-use or per-event QR tokens for enhanced security.  
**Status:** Created but not yet used in generator (Phase 2 enhancement)

#### 4. **scan_audit_log** (NEW)

Detailed audit trail of all scan attempts (successful and failed):

```sql
CREATE TABLE scan_audit_log (
    id VARCHAR(36) PRIMARY KEY,
    attendance_id VARCHAR(36),
    event_id INT NOT NULL,
    student_id VARCHAR(36) NOT NULL,
    scan_type ENUM('time_in', 'time_out', 'attempt'),
    success TINYINT(1) DEFAULT 0,
    error_message VARCHAR(255),
    scan_mode ENUM('auto', 'force_in', 'force_out') DEFAULT 'auto',
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE SET NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
```

**Purpose:** Complete audit trail for troubleshooting and security analysis.

---

## Backend Logic

### Enhanced Scan Handler

**Location:** `modules/handlers.php` - `case 'scan_qr':`

### Scan Flow Logic

```
REQUEST: POST ?ajax=scan_qr with {eventId, studentId, scanMode}
    ↓
1. VALIDATE INPUT
   - Check required fields (eventId, studentId)
   - Validate numeric format
    ↓
2. VERIFY TOKEN (if provided)
   - Check token exists and not expired
    ↓
3. GET STUDENT INFO
   - Fetch student record
   - Validate student exists
   - Extract program/course
    ↓
4. GET EVENT INFO
   - Fetch event details (timing, programs, windows)
   - Validate event exists and not archived
    ↓
5. PROGRAM AUTHORIZATION
   - Check student program matches event requirements
    ↓
6. EVENT TIMING VALIDATION
   - Verify event has started (unless force mode)
    ↓
7. COOLDOWN CHECK
   - Prevent scan within 15 seconds of last scan
    ↓
8. SCAN TYPE DETERMINATION
   - AUTO: System decides (first scan = time_in, second = time_out)
   - FORCE_IN: Always treat as time_in
   - FORCE_OUT: Always treat as time_out
    ↓
9. TIME-OUT WINDOW VALIDATION
   - If scan_type = time_out and AUTO mode:
     ✓ Allow only if within time-out window
     ✗ Reject if too early
    ↓
10. INSERT/UPDATE ATTENDANCE
    - CREATE: New record with time_in
    - UPDATE: Set time_out on existing record
    ↓
11. LOG AUDIT
    - Record scan attempt to scan_audit_log
    ↓
12. RESPONSE
    - Success: Return confirmation with duration (if time_out)
    - Failure: Return error message
```

### Scan Mode Details

#### AUTO Mode
- **First Scan:** Records as TIME-IN
- **Subsequent Scans:** 
  - If within time-out window → TIME-OUT
  - If outside window → Rejected with message
- **After Time-Out:** All further scans rejected

#### FORCE_IN Mode
- Always records/resets as TIME-IN
- Ignored time-out windows
- Use case: Student forgot to scan initially

#### FORCE_OUT Mode
- Always records as TIME-OUT
- Ignored time-out windows
- Use case: Manual reconciliation

### Cooldown Mechanism

**Default:** 15 seconds between scans

**Purpose:** Prevent accidental duplicate scans

**Logic:**
```php
// Check if less than 15 seconds since last scan
$cooldown_seconds = 15;
$last_scan = DateTime::createFromFormat('Y-m-d H:i:s', $existing['last_scan_at']);
$seconds_since = now() - lastScan;

if ($seconds_since < $cooldown_seconds) {
    REJECT with error message
} else {
    ALLOW scan
}
```

### Event Timing Validation

**Example Event Configuration:**
```
Event: "Tech Summit 2026"
Date: 2026-04-20
Start Time: 08:00 AM
End Time: 12:00 PM
Time-Out Window: 30 minutes
```

**Scenario 1: Early Scan**
```
Current Time: 07:45 AM
Scan Request: TIME-IN
Result: ✗ REJECTED
Message: "Event has not started yet. Starts at 08:00 AM."
```

**Scenario 2: Normal Flow**
```
08:30 AM - First Scan (Time-In)
   → ✅ TIME-IN recorded: 08:30 AM
   
11:00 AM - Second Scan (Too Early for Time-Out)
   → ✗ REJECTED
   → Message: "Time-out only available 11:30 AM - 12:00 PM"
   
11:45 AM - Third Scan (Within Window)
   → ✅ TIME-OUT recorded: 11:45 AM
   → Duration: 3h 15m
```

### Error-Safe Validation

All validations are sequential and fail-fast:

1. Invalid input → Reject immediately
2. Missing student/event → Reject immediately  
3. Program mismatch → Reject immediately
4. Event timing issue → Reject immediately
5. Cooldown active → Reject with retry message
6. All validation pass → Proceed with scan

---

## Frontend Components

### QR Scanner UI Updates

**Location:** `pages/admin/qr-scanner.php`

#### New Scan Mode Selector

```html
<div>
    <label class="label">Scan Mode</label>
    <div class="flex gap-2">
        <button class="btn btn-secondary flex-1 mode-btn" data-mode="auto">
            🤖 Auto
        </button>
        <button class="btn btn-secondary flex-1 mode-btn" data-mode="force_in">
            🟢 Force In
        </button>
        <button class="btn btn-secondary flex-1 mode-btn" data-mode="force_out">
            🔴 Force Out
        </button>
    </div>
</div>
```

**Button States:**
- **Selected Mode:** Highlighted with primary color, 2px border
- **Inactive Mode:** Gray background, 1px border
- **Default:** AUTO mode selected

### JavaScript Integration

**Location:** `assets/js/main.js`

#### Global Scan Mode Variable
```javascript
let selectedScanMode = 'auto';  // Tracks current mode
```

#### Mode Button Handler
```javascript
document.querySelectorAll('.mode-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Visual update: highlight selected button
        // Update selectedScanMode variable
        selectedScanMode = this.getAttribute('data-mode');
    });
});
```

#### Pass Mode to Backend
```javascript
fetch('?ajax=scan_qr', {
    method: 'POST',
    body: JSON.stringify({
        eventId: eventId,
        studentId: studentId,
        scanMode: selectedScanMode  // ← NEW
    })
});
```

---

## Workflow & Examples

### Example Workflow 1: Normal Attendance

**Student:** Alice Chen  
**Event:** Spring Tech Summit (8:00 AM - 12:00 NN, 30-min time-out window)

```
08:30 AM - Alice scans QR
└─ Mode: AUTO
└─ System: First scan → TIME-IN
└─ Result: ✅ "Alice Chen — Scanned in successfully!"
└─ Database: time_in = 08:30, time_out = NULL

11:45 AM - Alice scans same QR again
└─ Mode: AUTO
└─ System: Checks time-out window (11:30-12:00) → OK
└─ Result: ✅ "Alice Chen — Scanned out successfully! Duration: 3h 15m"
└─ Database: time_in = 08:30, time_out = 11:45
```

### Example Workflow 2: Accidental Double Scan

**Student:** Bob Smith  
**Event:** Same as above

```
08:45 AM - Bob scans QR
└─ Mode: AUTO
└─ System: First scan → TIME-IN
└─ Result: ✅ "Bob Smith — Scanned in successfully!"

08:47 AM - Bob accidentally scans again (2 seconds later)
└─ Mode: AUTO
└─ System: Cooldown check → 2 < 15 seconds
└─ Result: ❌ "Duplicate scan detected. Please wait 13 seconds before scanning again."
└─ Data: No update to database

09:02 AM - Bob scans again intentionally (17 seconds later)
└─ Mode: AUTO
└─ System: Cooldown check → 17 > 15 seconds → OK
└─ System: Time-out window? 09:02 < 11:30 → NO
└─ Result: ❌ "Time-out scanning only available 11:30 AM - 12:00 PM"
```

### Example Workflow 3: Manual Override (Force Mode)

**Scenario:** Student Carlos lost their QR code and admin needs to manually record them

```
08:55 AM - Admin manually selects "Force In" mode
└─ Rescans student QR (generated new code)
└─ Mode: FORCE_IN
└─ System: Ignores all timing checks
└─ Result: ✅ "Carlos Rodriguez — Scanned in successfully!"
└─ Database: time_in = 08:55
```

### Example Workflow 4: Early Event Start

**Event:** Early morning seminar (6:00 AM - 10:00 AM)

```
05:45 AM - Student attempts to scan
└─ Mode: AUTO
└─ Event hasn't started: 05:45 < 06:00
└─ Result: ❌ "Event has not started yet. Starts at 06:00 AM."
```

---

## Configuration Guide

### Adjust Cooldown Duration

**File:** `modules/handlers.php`

```php
// Line ~380 in scan_qr case
$cooldown_seconds = 15;  // ← Change this value

// Common values:
// 10 = Very strict (prevents most double-clicks)
// 15 = Balanced (default)
// 30 = Lenient (allows time for manual rescan)
```

### Configure Event Timing Defaults

**Option 1: Per-Event (Recommended)**
- Admin Dashboard → Events
- Edit each event
- Set `Start Time`, `End Time`, `Time-Out Window`

**Option 2: Database Update**
```sql
-- Update all events at once
UPDATE events SET 
    start_time = '08:00:00',
    end_time = '17:00:00',
    time_out_window_minutes = 30
WHERE archived = 0;
```

### Time-Out Window Examples

| Window (min) | Use Case |
|-----------|----------|
| 15 | Strict timing (quick events) |
| 30 | Standard (most events) |
| 60 | Flexible (full-day events) |
| 0 | No time-out (single-scan only) |

---

## Troubleshooting

### Issue: "Duplicate scan detected" repeatedly

**Cause:** Someone is scanning the same QR repeatedly  
**Solution:**
1. Wait 15 seconds and try again
2. If error persists, check if scanner is stuck in a loop
3. Restart scanner: "Stop Scanning" → "Start Scanning"

### Issue: "Time-out only available X - Y" message

**Cause:** Attempting time-out outside allowed window  
**Solutions:**
- **Wait for window:** Come back near event end time
- **Force time-out:** Switch mode to "Force Out" (admin only)

### Issue: Third or more scan shows "already checked out"

**Cause:** Student already has both time_in and time_out recorded  
**Solution:** Correct via admin interface or database if error was made

### Issue: "Event has not started" when event time is correct

**Cause:** Database time_in/time_out on events table not set  
**Solution:**
1. Edit event in Admin Dashboard
2. Verify Start Time and End Time are correct
3. Save changes
4. Retry scan

### Audit Trail: Review Failed Scans

**Query:**
```sql
SELECT 
    student_id,
    scan_type,
    error_message,
    scan_mode,
    scanned_at
FROM scan_audit_log
WHERE success = 0
ORDER BY scanned_at DESC
LIMIT 20;
```

---

## API Reference

### AJAX Endpoint: scan_qr

**Endpoint:** `/?ajax=scan_qr`  
**Method:** POST  
**Content-Type:** application/json

#### Request Body

```json
{
    "eventId": 5,
    "studentId": 123,
    "scanMode": "auto"
}
```

| Field | Type | Required | Values |
|-------|------|----------|--------|
| `eventId` | integer | YES | Event ID from database |
| `studentId` | integer | YES | Student ID from database |
| `scanMode` | string | NO | "auto", "force_in", "force_out" (default: "auto") |

#### Response: Success

```json
{
    "success": true,
    "message": "✅ Alice Chen — Scanned in successfully!",
    "scan_type": "time_in",
    "student_name": "Alice Chen",
    "event_name": "Tech Summit",
    "timestamp": "2026-04-20 08:30:00"
}
```

#### Response: Failure

```json
{
    "success": false,
    "message": "❌ Student not authorized for this event.",
    "error_type": "authorization_denied"
}
```

#### Possible Error Types

- `invalid_request` - Missing or malformed input
- `student_not_found` - Student ID doesn't exist
- `event_not_found` - Event ID doesn't exist
- `authorization_denied` - Program mismatch
- `event_not_started` - Scan before event start time
- `too_early_for_timeout` - Time-out outside allowed window
- `cooldown_active` - Duplicate scan within cooldown period
- `already_checked_out` - Both time_in and time_out exist

---

## Migration Execution

To apply these database changes to an existing system:

### Method 1: Automatic (Recommended)

The migration runs automatically on first page load if tables don't exist. The system is smart enough to detect existing columns and skip them.

### Method 2: Manual Execution

```bash
cd /path/to/Taptrack_Attendance
php -r "
require 'config/database.php';
require 'database/migrations/005_enhanced_attendance_system.php';
echo 'Migration complete!';
"
```

### Method 3: phpMyAdmin

1. Copy SQL from migration file
2. Open phpMyAdmin → Select `taptrack` database
3. Go to SQL tab
4. Paste and execute

---

## Production Readiness Checklist

Before deploying to production:

- [ ] Test all three scan modes (AUTO, FORCE_IN, FORCE_OUT)
- [ ] Verify event timing validation works correctly
- [ ] Test cooldown with rapid scans
- [ ] Test time-out window boundaries with actual event times
- [ ] Verify program authorization still works
- [ ] Check that audit logs are recording all attempts
- [ ] Test on mobile devices with camera access
- [ ] Verify error messages are clear and actionable
- [ ] Backup database before migration
- [ ] Test with both admin and organizer roles

---

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | Apr 3, 2026 | Initial QR attendance system |
| 2.0 Enhanced | Apr 15, 2026 | Time-in/out, cooldown, event timing, audit trail |

---

**Questions or Issues?** Review the Troubleshooting section or contact system administrator.
