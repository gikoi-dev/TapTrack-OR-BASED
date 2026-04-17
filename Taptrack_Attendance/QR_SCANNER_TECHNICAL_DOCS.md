# QR Scanner Mode Selection - Technical Documentation

## System Architecture

### Component Overview

```
┌──────────────────────────────────────────────────────────┐
│                   QR Scanner Interface                    │
│         (pages/admin/qr-scanner.php)                      │
│  ┌────────────────────────────────────────────────────┐  │
│  │ Event Selection | Mode Buttons | Camera & Controls │  │
│  └────────────────────────────────────────────────────┘  │
└──────────────┬───────────────────────────────────────────┘
               │
               ↓ scan_qr + scanMode parameter
┌──────────────────────────────────────────────────────────┐
│            Backend Handler (modules/handlers.php)         │
│  ┌────────────────────────────────────────────────────┐  │
│  │ Mode Router → Logic Selector → Database Writer     │  │
│  └────────────────────────────────────────────────────┘  │
└──────────────┬───────────────────────────────────────────┘
               │
               ↓ INSERT/UPDATE attendance
┌──────────────────────────────────────────────────────────┐
│              Database (attendance table)                  │
│  ┌────────────────────────────────────────────────────┐  │
│  │ Records: student_id | event_id | time_in | time_out│  │
│  └────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────┘
```

## Implementation Details

### 1. Frontend Layer (assets/js/main.js)

#### Mode State Management
```javascript
// Global mode variable
let selectedScanMode = 'auto';  // Options: 'auto', 'force_in', 'force_out'

// Mode buttons DOM reference
const modeButtons = document.querySelectorAll('.mode-btn');
```

#### Mode Selection Handler
```javascript
// Listen to mode button clicks
modeButtons.forEach(btn => {
    btn.addEventListener('click', function() {
        // Reset all buttons
        modeButtons.forEach(b => {
            b.style.borderWidth = '1px';
            b.style.borderColor = 'var(--border)';
            b.style.background = 'var(--secondary)';
            b.style.color = 'var(--foreground)';
        });
        
        // Highlight selected button
        this.style.borderWidth = '2px';
        this.style.borderColor = 'var(--primary)';
        this.style.background = 'var(--primary)';
        this.style.color = 'white';
        
        // Update mode variable
        selectedScanMode = this.getAttribute('data-mode');
        console.log('[SCAN] Mode changed to:', selectedScanMode);
    });
});
```

#### QR Detection Callback
```javascript
function onScanSuccess(decodedText) {
    // Parse QR code content
    const match = decodedText.match(/^EVENT_(\d+)\|USER_(\d+)$/);
    
    if (!match) {
        showScanResult(false, 'Invalid QR code format');
        return;
    }
    
    const eventId = match[1];
    const studentId = match[2];
    const scanMode = selectedScanMode;  // Get current mode
    
    // Send to backend with mode
    fetch('?ajax=scan_qr', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            eventId: parseInt(eventId),
            studentId: parseInt(studentId),
            scanMode: scanMode  // Include scan mode
        })
    })
    .then(resp => resp.json())
    .then(data => {
        showScanResult(data.success, data.message);
    })
    .catch(err => {
        console.error('Scan error:', err);
        showScanResult(false, 'Network error during scan');
    });
}
```

### 2. Backend Layer (modules/handlers.php)

#### Request Handler
```php
<?php
case 'scan_qr':
    $data = json_decode(file_get_contents('php://input'), true);
    
    $event_id = intval($data['eventId'] ?? 0);
    $student_id = intval($data['studentId'] ?? 0);
    $scan_mode = $data['scanMode'] ?? 'auto';
    
    // Validate
    if (!$event_id || !$student_id) {
        echo json_encode(['success' => false, 'message' => 'Missing data']);
        exit;
    }
    
    // Route to appropriate handler based on mode
    $result = handleScanMode($pdo, $event_id, $student_id, $scan_mode);
    echo json_encode($result);
    exit;
```

#### Mode Router
```php
function handleScanMode($pdo, $event_id, $student_id, $scan_mode) {
    try {
        if ($scan_mode === 'force_in') {
            return recordTimeIn($pdo, $event_id, $student_id, 'force_in');
        } elseif ($scan_mode === 'force_out') {
            return recordTimeOut($pdo, $event_id, $student_id, 'force_out');
        } else {
            // Default: auto mode
            return handleAutoMode($pdo, $event_id, $student_id);
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}
```

#### Auto Mode Logic
```php
function handleAutoMode($pdo, $event_id, $student_id) {
    // Check if student has time-in
    $stmt = $pdo->prepare(
        "SELECT id, time_in, time_out FROM attendance 
         WHERE event_id = ? AND student_id = ? 
         LIMIT 1"
    );
    $stmt->execute([$event_id, $student_id]);
    $record = $stmt->fetch();
    
    if (!$record) {
        // No record: create time-in
        return recordTimeIn($pdo, $event_id, $student_id, 'auto');
    } else if (is_null($record['time_out'])) {
        // Time-in exists, no time-out: create time-out
        return recordTimeOut($pdo, $event_id, $student_id, 'auto');
    } else {
        // Both exist: already checked out
        return [
            'success' => false,
            'message' => 'Student already checked out for this event'
        ];
    }
}
```

#### Force In Handler
```php
function recordTimeIn($pdo, $event_id, $student_id, $mode) {
    $time_in = date('H:i:s');
    
    $stmt = $pdo->prepare(
        "INSERT INTO attendance (event_id, student_id, time_in, scan_mode) 
         VALUES (?, ?, ?, ?)"
    );
    
    if ($stmt->execute([$event_id, $student_id, $time_in, $mode])) {
        $student = getStudentName($pdo, $student_id);
        return [
            'success' => true,
            'message' => "$student - Time-In recorded at $time_in",
            'type' => 'time_in',
            'mode' => $mode
        ];
    }
    
    return ['success' => false, 'message' => 'Database error'];
}
```

#### Force Out Handler
```php
function recordTimeOut($pdo, $event_id, $student_id, $mode) {
    $time_out = date('H:i:s');
    
    // Try to update existing record
    $stmt = $pdo->prepare(
        "UPDATE attendance SET time_out = ?, scan_mode = ? 
         WHERE event_id = ? AND student_id = ? 
         ORDER BY id DESC LIMIT 1"
    );
    
    if ($stmt->execute([$time_out, $mode, $event_id, $student_id])) {
        $student = getStudentName($pdo, $student_id);
        return [
            'success' => true,
            'message' => "$student - Time-Out recorded at $time_out",
            'type' => 'time_out',
            'mode' => $mode
        ];
    }
    
    return ['success' => false, 'message' => 'Database error'];
}
```

### 3. Frontend UI (pages/admin/qr-scanner.php)

#### HTML Structure
```html
<div class="card">
    <div class="card-header">
        <div class="card-title">📷 Scan Student QR Codes</div>
    </div>
    
    <div class="card-content space-y-4">
        <!-- Event Selection -->
        <div>
            <label class="label">Event</label>
            <select class="select" id="scan-event">
                <option value="">Select event...</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= e($ev['id']) ?>"><?= e($ev['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Mode Selection -->
        <div>
            <label class="label">Scan Mode</label>
            <div class="flex gap-2">
                <!-- Auto Mode (Default) -->
                <button class="btn btn-secondary mode-btn" 
                        data-mode="auto" 
                        id="mode-auto"
                        style="border-width:2px;border-color:var(--primary);background:var(--primary);color:white;">
                    🤖 Auto
                </button>
                
                <!-- Force In Mode -->
                <button class="btn btn-secondary mode-btn" 
                        data-mode="force_in" 
                        id="mode-force-in">
                    🟢 Force In
                </button>
                
                <!-- Force Out Mode -->
                <button class="btn btn-secondary mode-btn" 
                        data-mode="force_out" 
                        id="mode-force-out">
                    🔴 Force Out
                </button>
            </div>
        </div>
        
        <!-- Camera Preview -->
        <div style="position:relative;width:100%;min-height:280px;">
            <div id="scanner-placeholder"></div>
            <div id="qr-reader"></div>
        </div>
        
        <!-- Controls -->
        <div class="flex gap-2">
            <button class="btn btn-primary" id="btn-start-scan" onclick="startScanning()">
                📷 Start Scanning
            </button>
            <button class="btn btn-destructive" id="btn-stop-scan" onclick="stopScanning()" style="display:none;">
                Stop Scanning
            </button>
        </div>
        
        <!-- Results -->
        <div id="scan-result"></div>
    </div>
</div>
```

## Database Schema

### Initial Migration (001_initial_schema.php)
```sql
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    student_id INT NOT NULL,
    time_in TIME DEFAULT NULL,
    time_out TIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id),
    FOREIGN KEY (student_id) REFERENCES users(id),
    INDEX idx_event_student (event_id, student_id),
    INDEX idx_created (created_at)
);
```

### Enhancement Migration (005_enhanced_attendance_system.php)
```sql
ALTER TABLE attendance ADD COLUMN scan_mode VARCHAR(20) DEFAULT 'auto';

-- Valid values: 'auto', 'force_in', 'force_out'
-- Tracks which mode was used to record the attendance
```

## Flow Diagrams

### Data Flow: Scan to Database

```
1. User clicks mode button
   │
   ├─→ selectedScanMode = 'force_in' (example)
   │
2. User scans QR code
   │
   ├─→ Camera captures code
   ├─→ Html5Qrcode library decodes
   ├─→ onScanSuccess() called
   │
3. Parse and validate QR
   │
   ├─→ Match EVENT_\d+|USER_\d+
   ├─→ Extract eventId, studentId
   │
4. Send to backend
   │
   ├─→ POST ?ajax=scan_qr
   ├─→ Body: {eventId, studentId, scanMode}
   │
5. Backend route to handler
   │
   ├─→ Case 'scan_qr'
   ├─→ handleScanMode()
   ├─→ Route by scanMode
   │
6. Process based on mode
   │
   ├─→ force_in: recordTimeIn()
   ├─→ force_out: recordTimeOut()
   └─→ auto: handleAutoMode()
         (if first scan → recordTimeIn, else → recordTimeOut)
   │
7. Update database
   │
   ├─→ INSERT to attendance
   │
8. Return result to frontend
   │
   ├─→ {success: true/false, message: "..."}
   │
9. Display to user
   │
   └─→ showScanResult() updates UI
```

### Decision Tree: Auto Mode Logic

```
START: Student scanned in Auto mode
  │
  └─→ Query attendance table for (event_id, student_id)
      │
      ├─→ No record found?
      │   └─→ CREATE time-in
      │       └─→ "Time-In recorded"
      │
      ├─→ Record found with time_in but time_out = NULL?
      │   └─→ UPDATE time-out
      │       └─→ "Time-Out recorded"
      │
      └─→ Record found with both time_in and time_out?
          └─→ ERROR
              └─→ "Student already checked out"
```

## API Contract

### Request Format

```
Method: POST
URL: admin/qr-scanner.php?ajax=scan_qr
Content-Type: application/json

Body:
{
  "eventId": 5,           // Numeric event ID
  "studentId": 123,       // Numeric student ID
  "scanMode": "auto"      // "auto" | "force_in" | "force_out"
}
```

### Response Format

#### Success Response
```json
{
  "success": true,
  "message": "John Doe - Time-In recorded at 08:30",
  "type": "time_in",      // "time_in" or "time_out"
  "mode": "auto"           // Echo back the mode used
}
```

#### Error Response
```json
{
  "success": false,
  "message": "Student already checked out for this event",
  "mode": "auto"
}
```

## Constants & Configuration

### Scan Mode Constants
```php
const SCAN_MODE_AUTO = 'auto';
const SCAN_MODE_FORCE_IN = 'force_in';
const SCAN_MODE_FORCE_OUT = 'force_out';

// Valid modes array
$VALID_SCAN_MODES = ['auto', 'force_in', 'force_out'];
```

### QR Code Format
```
Format: EVENT_{event_id}|USER_{student_id}

Example: EVENT_5|USER_123

Generated in: includes/functions.php or admin/qr-generator.php
```

### Scanner Configuration
```javascript
const SCANNER_CONFIG = {
    fps: 10,                      // Frames per second
    qrbox: { width: 250, height: 250 },  // QR detection box size
    aspectRatio: 1.0,             // Camera aspect ratio
    disableFlip: false            // Allow camera flip
};
```

## Error Handling

### Frontend Error Handling
```javascript
try {
    // Camera operations
    const cameras = await Html5Qrcode.getCameras();
    await scanner.start(cameraId, config, onSuccess, onFailure);
} catch (err) {
    // Map error types
    if (err.name === 'NotAllowedError') {
        message = 'Camera access denied';
    } else if (err.name === 'NotFoundError') {
        message = 'No camera found';
    } else if (err.name === 'NotReadableError') {
        message = 'Camera in use by another app';
    }
    
    showError(message);
}
```

### Backend Error Handling
```php
try {
    // Database operations
    $result = handleScanMode($pdo, $event_id, $student_id, $mode);
    
    if (!$result['success']) {
        http_response_code(400);
    }
    
    return $result;
} catch (PDOException $e) {
    return [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ];
} catch (Exception $e) {
    return [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ];
}
```

## Testing Checklist

- [ ] Test Auto mode with first scan (should create time-in)
- [ ] Test Auto mode with second scan (should create time-out)
- [ ] Test Auto mode with third scan (should return error)
- [ ] Test Force In mode (all scans create time-in)
- [ ] Test Force Out mode (all scans create time-out)
- [ ] Test mode switching (change mode between scans)
- [ ] Test invalid QR codes (non-TapTrack format)
- [ ] Test with different events
- [ ] Test with invalid event/student IDs
- [ ] Test camera access denial
- [ ] Test on different browsers
- [ ] Test on mobile devices
- [ ] Verify database records created correctly
- [ ] Verify scan_mode field populated correctly
- [ ] Test concurrent scanners

## Performance Considerations

- **Database Indexing**: event_id and student_id indexed
- **Scanner FPS**: Set to 10 to balance CPU and detection speed
- **QR Box Size**: 250×250 optimized for 1:1 aspect ratio
- **Camera Selection**: Prefers rear/environment camera
- **Network**: Should be <100ms for smooth UX

## Security Considerations

- All input validated server-side
- SQL injection prevented with prepared statements
- XSS prevented with proper escaping
- CSRF token verification (if applicable)
- Camera access controlled by browser
- User authentication required for admin page

## Browser Support

| Browser | Support | Notes |
|---------|---------|-------|
| Chrome 90+ | ✅ Full | Recommended |
| Firefox 88+ | ✅ Full | Good |
| Safari 14+ | ✅ Full | iOS requires permission |
| Edge 90+ | ✅ Full | Chromium-based |
| IE 11 | ❌ Not | Use modern browser |

## Migration Path

### From Previous Version
If upgrading from scanner without mode selection:

```php
// 1. Add column if not exists
if (!columnExists('attendance', 'scan_mode')) {
    ALTER TABLE attendance ADD COLUMN scan_mode VARCHAR(20) DEFAULT 'auto';
}

// 2. Update frontend
// Replace old qr-scanner.php with new version

// 3. Update main.js
// Ensure selectedScanMode variable exists
```

## Debugging

### Enable Extended Logging
```javascript
// In main.js, set log level
const DEBUG_MODE = true;

function log(message) {
    if (DEBUG_MODE) {
        console.log('[SCAN]', message);
    }
}
```

### Common Debug Points
1. **Mode not changing**: Check `.mode-btn` event listener
2. **Mode not sent**: Verify `selectedScanMode` in fetch body
3. **Backend not routing**: Check `$scan_mode` variable value
4. **Database not updating**: Check SQL syntax and indexes

---

**Last Updated**: April 2026
**Version**: 2.0
**Status**: Production Ready
