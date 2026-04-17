# QR Scanner Mode Selection - Complete Guide

## 📋 Table of Contents
1. [Overview](#overview)
2. [Scan Modes Explained](#scan-modes-explained)
3. [Admin Guide](#admin-guide)
4. [Technical Implementation](#technical-implementation)
5. [Troubleshooting](#troubleshooting)
6. [Use Cases](#use-cases)

---

## Overview

The TapTrack Attendance System now includes an advanced QR Scanner with three distinct operation modes. This feature allows administrators to control how attendance records are created when scanning student QR codes, providing flexibility for different attendance scenarios.

### Key Features
- **Three Scanning Modes**: Auto, Force In (Time-In), Force Out (Time-Out)
- **Real-time Mode Selection**: Switch modes instantly without restarting
- **Visual Mode Indicators**: Clear button styling shows active mode
- **Smart Auto Logic**: Automatic decision-making based on attendance state
- **Full Event Support**: Works with all configured events

---

## Scan Modes Explained

### 🤖 Auto Mode (Default)

**What it does:**
- System automatically determines whether to record Time-In or Time-Out
- Uses intelligent logic based on student's current attendance state
- First valid scan = Time-In
- Subsequent scans = Time-Out (unless overridden)

**When to use:**
- Normal daily attendance taking
- Mixed entry/exit scenarios
- Regular class sessions
- When you want the system to decide automatically

**Logic:**
```
If student has NO time-in for this event:
  → Record as Time-In
Else if student has time-in but NO time-out:
  → Record as Time-Out
Else:
  → Show "Already checked out" message
```

### 🟢 Force In (Force Time-In)

**What it does:**
- ALWAYS records scans as Time-In, regardless of prior attendance state
- Overrides automatic logic
- Allows multiple check-ins for the same student

**When to use:**
- Late student arrivals after class has started
- Makeup sessions for absent students
- Special registration drives
- When you need to manually override automatic logic
- Re-entry situations

**Behavior:**
- Every scan creates a new Time-In record
- Previous attendance states are ignored
- Useful for bulk student registrations

### 🔴 Force Out (Force Time-Out)

**What it does:**
- ALWAYS records scans as Time-Out
- Ignores automatic logic
- Allows recording exits regardless of Time-In status

**When to use:**
- Recording early departures
- End-of-event checkouts
- Manual corrections
- When students need to be checked out manually
- Session endings

**Behavior:**
- Every scan creates a new Time-Out record
- Does not require prior Time-In
- Bypasses validation checks

---

## Admin Guide

### Accessing the Scanner

1. **Login as Administrator**
   - Go to Admin Dashboard at `admin/qr-scanner.php`
   - Requires admin username and password

2. **Scanner Interface**
   
   ```
   ┌─────────────────────────────────┐
   │ QR Scanner                      │
   ├─────────────────────────────────┤
   │ Event:  [Select event ▼]        │
   │                                 │
   │ Scan Mode:                      │
   │ [🤖 Auto] [🟢 Force In] [🔴 Force Out] │
   │                                 │
   │ • Auto: System decides...       │
   │ • Force In: Always Time-In      │
   │ • Force Out: Always Time-Out    │
   │                                 │
   │ ┌───────────────────────────┐   │
   │ │     📷 Camera Preview      │   │
   │ │                           │   │
   │ └───────────────────────────┘   │
   │                                 │
   │ [📷 Start Scanning] [Stop]      │
   │                                 │
   │ ✓ Result message appears here   │
   └─────────────────────────────────┘
   ```

### Step-by-Step Usage

#### Step 1: Select Event
- Click the "Event" dropdown
- Choose the event for which you want to scan students
- This filters which event the attendance will be recorded for

#### Step 2: Choose Scan Mode
- **Blue Button (🤖 Auto)**: Let system decide Time-In vs Time-Out
- **Green Button (🟢 Force In)**: Force all scans to be Time-In
- **Red Button (🔴 Force Out)**: Force all scans to be Time-Out
- Active mode is shown with colored border and filled background

#### Step 3: Start Camera
- Click **"📷 Start Scanning"** button
- Allow browser camera access when prompted
- Camera preview appears in the preview area
- Status: "Start Scanning" → "Stop Scanning"

#### Step 4: Scan QR Codes
- Position student's QR code in front of camera
- Hold steady until system detects the code
- System automatically processes and shows result
- Scan continues until you click **"Stop Scanning"**

#### Step 5: View Results
- Success: Green notification with student name and attendance type
- Error: Red message explaining the issue
- Status updates in real-time
- Results clear after each scan for continuous operation

### Mode Selection Best Practices

| Scenario | Recommended Mode | Reason |
|----------|------------------|--------|
| Normal class attendance | 🤖 Auto | System handles logic automatically |
| Special registration event | 🟢 Force In | Multiple registrations needed |
| End-of-event checkout | 🔴 Force Out | Recording departures |
| Mixed arrival/departure | 🤖 Auto | Handles both situations |
| Makeup session | 🟢 Force In | New registration for event |
| Lab/practical with flexible timing | 🤖 Auto | Tracks actual in/out times |
| Quick head count at exit | 🔴 Force Out | Only interested in departure |

### Switching Modes During Operation
- **You can change modes while scanning is active**
- Click a different mode button
- Next scan will use the new mode
- Useful for handling different student flows in same event

### Camera Requirements
- **Minimum camera resolution**: 640×480
- **Lighting**: Good lighting recommended
- **QR code distance**: 10-30 cm from camera
- **Angle**: Position QR code centered in frame

### Browser Compatibility
| Browser | Support | Notes |
|---------|---------|-------|
| Google Chrome | ✅ Full | Recommended, best performance |
| Firefox | ✅ Full | Works well, slightly slower |
| Safari | ✅ Full | iOS 14.5+ required for camera |
| Edge | ✅ Full | Works like Chromium |
| IE 11 | ❌ Not supported | Use modern browser |

---

## Technical Implementation

### Database Schema
```sql
-- Attendance records with scan mode tracking
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    student_id INT NOT NULL,
    time_in TIME,
    time_out TIME,
    scan_mode VARCHAR(20) DEFAULT 'auto',  -- auto, force_in, force_out
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id),
    FOREIGN KEY (student_id) REFERENCES users(id)
);
```

### Backend Handler (modules/handlers.php)

```php
case 'scan_qr':
    // Extract scan data and mode
    $event_id = $data['eventId'] ?? null;
    $student_id = $data['studentId'] ?? null;
    $scan_mode = $data['scanMode'] ?? 'auto';  // auto, force_in, force_out
    
    // Process attendance based on mode
    if ($scan_mode === 'force_in') {
        // Always create time-in record
        recordTimeIn($pdo, $event_id, $student_id, 'force_in');
    } elseif ($scan_mode === 'force_out') {
        // Always create time-out record
        recordTimeOut($pdo, $event_id, $student_id, 'force_out');
    } else {
        // Auto mode: intelligent decision
        handleAutoMode($pdo, $event_id, $student_id);
    }
```

### Frontend JavaScript (assets/js/main.js)

```javascript
// Mode selection tracking
let selectedScanMode = 'auto';

// Mode button event listeners
document.querySelectorAll('.mode-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Update visual styling
        document.querySelectorAll('.mode-btn').forEach(b => {
            b.style.borderWidth = '1px';
            b.style.background = 'var(--secondary)';
        });
        
        this.style.borderWidth = '2px';
        this.style.background = 'var(--primary)';
        
        // Update selected mode
        selectedScanMode = this.getAttribute('data-mode');
        console.log('Mode changed to:', selectedScanMode);
    });
});

// Send mode with scan result
function onScanSuccess(decodedText) {
    // ... parsing logic ...
    
    fetch('?ajax=scan_qr', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({
            eventId: eventId, 
            studentId: studentId,
            scanMode: selectedScanMode  // Send current mode
        })
    })
    // ... response handling ...
}
```

### API Endpoint

**Endpoint**: `admin/qr-scanner.php?ajax=scan_qr`

**Request Method**: POST

**Request Body**:
```json
{
    "eventId": 5,
    "studentId": 123,
    "scanMode": "auto"
}
```

**Response (Success)**:
```json
{
    "success": true,
    "message": "John Doe - Time-In recorded at 08:30 AM",
    "mode": "auto",
    "type": "time-in"
}
```

**Response (Error)**:
```json
{
    "success": false,
    "message": "Student already checked out for this event",
    "mode": "auto"
}
```

### Mode Processing Logic

#### Auto Mode Logic
```
Function: handleAutoMode(pdo, event_id, student_id)
  
  // Check if student has time-in for this event
  attendance = SELECT * FROM attendance 
               WHERE event_id = ? AND student_id = ? 
               AND time_in IS NOT NULL
  
  IF no attendance record EXISTS:
    → recordTimeIn()
    → Return "Time-In recorded"
  
  ELSE IF time_out IS NULL:
    → recordTimeOut()
    → Return "Time-Out recorded"
  
  ELSE:
    → Return "Student already checked out"
```

#### Force In Logic
```
Function: recordTimeIn(pdo, event_id, student_id, mode)
  
  time_in = CURRENT_TIME()
  
  CREATE NEW attendance record:
    - event_id = event_id
    - student_id = student_id
    - time_in = current time
    - time_out = NULL
    - scan_mode = mode
  
  Return success message with time
```

#### Force Out Logic
```
Function: recordTimeOut(pdo, event_id, student_id, mode)
  
  time_out = CURRENT_TIME()
  
  CREATE OR UPDATE attendance record:
    - time_out = current time
    - scan_mode = mode
  
  Return success message with time
```

### Page Structure (pages/admin/qr-scanner.php)

```html
<div class="card">
    <!-- Event Selection -->
    <select id="scan-event">
        <!-- Options from database -->
    </select>
    
    <!-- Mode Selection Buttons -->
    <div class="flex gap-2">
        <button class="mode-btn" data-mode="auto">
            🤖 Auto
        </button>
        <button class="mode-btn" data-mode="force_in">
            🟢 Force In
        </button>
        <button class="mode-btn" data-mode="force_out">
            🔴 Force Out
        </button>
    </div>
    
    <!-- Camera Preview -->
    <div id="qr-reader"></div>
    
    <!-- Control Buttons -->
    <button id="btn-start-scan" onclick="startScanning()">
        📷 Start Scanning
    </button>
    <button id="btn-stop-scan" onclick="stopScanning()">
        Stop Scanning
    </button>
    
    <!-- Results Display -->
    <div id="scan-result"></div>
</div>
```

---

## Troubleshooting

### Camera Issues

**Problem**: "No cameras found on this device"
- **Solution**: Ensure device has a built-in or USB camera connected
- **Check**: Device Manager (Windows) or System Information (Mac)
- **Try**: Restart browser and allow camera permission

**Problem**: "Camera access denied"
- **Solution**: 
  1. Check browser permissions in settings
  2. Allow camera access for the website
  3. Refresh page and try again
- **Browser Steps**:
  - Chrome: Settings → Privacy/Security → Site Settings → Camera
  - Firefox: Preferences → Privacy → Permissions → Camera

**Problem**: "Camera is in use by another app"
- **Solution**: Close other applications using camera (Zoom, Teams, etc.)
- **Check**: Close camera apps first, then retry

### QR Code Issues

**Problem**: "Invalid QR code — not a TapTrack code"
- **Cause**: Scanning wrong QR code type (not from TapTrack system)
- **Solution**: Ensure students have valid TapTrack QR codes
- **Verify**: QR code format is `EVENT_{id}|USER_{id}`

**Problem**: QR code not scanning
- **Check Lighting**: Bright, even illumination needed
- **Check Distance**: Keep QR code 10-30 cm from camera
- **Check Quality**: QR code must be undamaged, clear print
- **Try**: Hold still for 2-3 seconds
- **Try**: Change angle slightly

**Problem**: Scans taking too long
- **Try**: Increase lighting
- **Try**: Move camera closer to QR code
- **Try**: Slightly reduce camera angle

### Attendance Logic Issues

**Problem**: "Already checked out" message in Auto mode
- **Cause**: Student already has both time-in and time-out
- **Solution**: 
  - Use Force In mode for makeup/re-entry
  - Or check student's existing records

**Problem**: Multiple time-ins recorded
- **Likely Cause**: Using Force In mode (by design)
- **Expected Behavior**: Force In allows multiple time-ins
- **To Prevent**: Switch to Auto mode for normal attendance

**Problem**: Time-outs without time-ins
- **Likely Cause**: Using Force Out mode
- **Expected Behavior**: Force Out creates time-out records independently
- **To Create Time-in First**: Switch to Force In or Auto mode

### Performance Issues

**Problem**: Scanner slow/laggy
- **Try**: Reduce FPS in settings (currently 10 fps)
- **Try**: Reduce QR box size (currently 250×250)
- **Try**: Restart browser
- **Check**: Device CPU/RAM usage

**Problem**: Multiple scans detected from single QR
- **Likely Cause**: Slow processing, camera not releasing
- **Solution**: 
  - Wait for result to show before next scan
  - Click "Stop Scanning" and "Start Scanning" to reset

---

## Use Cases

### Use Case 1: Daily Class Attendance
**Scenario**: Recording regular student attendance for lectures

**Setup:**
1. Select the day's lecture event
2. Choose 🤖 **Auto** mode
3. Click "Start Scanning"
4. Have each student present their QR code once
5. System automatically records Time-In for first scan, Time-Out for second

**Expected Results:**
- Each student has entry and exit times
- Can verify actual attendance duration

---

### Use Case 2: Special Registration Event
**Scenario**: Registering new students for an upcoming event

**Setup:**
1. Create new "Registration Drive" event
2. Load admin page and select this event
3. Choose 🟢 **Force In** mode
4. Students can scan multiple times (registering themselves, friends, etc.)

**Expected Results:**
- Multiple records per student allowed
- Counts all registrations
- Use for bulk sign-ups

---

### Use Case 3: Lab/Practical with Flexible Timing
**Scenario**: Students arrive and leave at different times for lab work

**Setup:**
1. Select the lab session event
2. Choose 🤖 **Auto** mode
3. Each student scans when arriving and when leaving

**Expected Results:**
- Accurate time-in and time-out records
- Can calculate actual lab time spent
- Identify early departures

---

### Use Case 4: Correcting Late Arrivals
**Scenario**: Student arrived late, missed initial scan

**Setup:**
1. Select the appropriate event
2. Choose 🟢 **Force In** mode
3. Manually scan student's QR code to register their arrival
4. Switch back to 🤖 **Auto** for normal operation

**Expected Results:**
- Student's late arrival is now recorded
- Prevents "not found" in attendance records

---

### Use Case 5: End-of-Session Checkout
**Scenario**: Collecting exit attendance for a large event

**Setup:**
1. Select the main event
2. Choose 🔴 **Force Out** mode
3. At end of session, scan each departing student's code

**Expected Results:**
- All students have exit times
- Don't need prior time-in records
- Useful for unscheduled departures

---

## System Modes Summary Table

| Mode | Button Color | Icon | Time-In | Time-Out | Use For |
|------|--------------|------|---------|----------|---------|
| Auto | Blue | 🤖 | Smart logic | Smart logic | Normal attendance |
| Force In | Green | 🟢 | Always | Never | Registrations, late arrivals |
| Force Out | Red | 🔴 | Never | Always | Checkouts, exits |

---

## File Locations

### Core Files
- **Scanner Page**: `pages/admin/qr-scanner.php`
- **Backend Handler**: `modules/handlers.php` (case 'scan_qr')
- **Frontend Script**: `assets/js/main.js` (functions startScanning, onScanSuccess)
- **Styles**: `assets/css/styles.css`

### Dependencies
- **QR Detection**: `assets/js/html5-qrcode.min.js`
- **QR Generation**: `assets/js/qrious.min.js`

### Configuration
- **Database**: `config/database.php`
- **Constants**: `config/constants.php`

---

## Support & FAQ

**Q: Can I undo a scan?**  
A: Not automatically. You can manually edit the attendance database or re-scan with opposite mode.

**Q: What if student scans twice by accident in Auto mode?**  
A: First scan = Time-In, Second scan = Time-Out. Works correctly for normal use.

**Q: Can I use different modes for different students?**  
A: Yes! Modes apply to all scans until you change the button. Switch anytime during scanning.

**Q: What happens if camera permission is denied?**  
A: Allow the permission in browser settings and refresh the page. You may need to restart the browser.

**Q: How accurate is the time recording?**  
A: Times are recorded to the second using server time (not client time) for consistency.

**Q: Can I delete attendance records?**  
A: Yes, via the attendance admin page. You have full database edit capabilities.

**Q: What's the maximum scan rate?**  
A: Typically 1-2 scans per second depending on device and network speed.

---

## Version History

- **v2.0** (Current) - Multi-mode scanner with Auto/Force In/Force Out
- **v1.5** - Basic QR scanner with automatic logic
- **v1.0** - Manual attendance entry only

---

## Contact & Feedback

For issues, feature requests, or questions about the QR scanner mode feature:
- Check troubleshooting section above
- Review existing event records for validation
- Contact system administrator

---

**Last Updated**: April 2026  
**Compatibility**: TapTrack Attendance v2.0+
