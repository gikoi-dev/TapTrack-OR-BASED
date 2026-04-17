# Auto-Capture Testing Guide

## Quick Test (2 minutes)

1. **Open face registration page**
   ```
   Navigate to: /pages/face-register.php?student_id=TEST_STUDENT
   ```

2. **Click "Start Scan"**
   ```
   Expected: Camera opens, status shows "🔍 No face detected"
   ```

3. **Position face in circle**
   ```
   Expected: Status changes to show "Move closer" or "Move away" or "Center face"
   ```

4. **Adjust until perfect position**
   ```
   Expected: Status changes to "✅ Hold position for auto-capture"
   ```

5. **Hold still for 3-4 seconds**
   ```
   Expected: 
   - Status shows "🎯 Hold steady... (1/3)" → "(2/3)" → "(3/3)"
   - Then: "⚡ Capturing automatically..."
   - Then: "✅ Face captured automatically!"
   ```

6. **Verify success page**
   ```
   Expected: Green success page with "Your identity has been verified"
   ```

---

## Detailed Test Scenarios

### Scenario 1: Normal Auto-Capture

**Setup:**
- Good lighting (desk lamp + window light)
- Position ~30cm from camera
- Face straight-on, centered in circle

**Steps:**
1. Click "Start Scan"
2. Gradually adjust position until centered
3. Hold still for 3-4 seconds
4. Observe progress: (1/3) → (2/3) → (3/3)
5. Auto-capture triggers
6. Verify success page

**Expected Result:** ✅ Auto-capture triggers within 4 seconds

**Console Output:**
```
[startFaceCamera] ✓ Video playing
[AUTO_CAPTURE] Conditions perfect for 3 frames - triggering auto-capture
[AUTO_CAPTURE] Starting automatic face capture for student: TEST_STUDENT
[CAPTURE] Frame 1 saved...
[CAPTURE] Frame 2 saved...
[CAPTURE] Frame 3 saved...
[CAPTURE] Frame 4 saved...
[CAPTURE] Frame 5 saved...
[AUTO_CAPTURE] ✅ Face auto-captured successfully
```

---

### Scenario 2: Face Too Small

**Setup:**
- Position ~60cm away from camera (too far)

**Steps:**
1. Click "Start Scan"
2. Keep face too far away
3. Observe status message

**Expected Result:** ✅ Status shows "📍 Move closer"

**Console Output:**
```
[startRealtimeFaceDetection] Face detected: 1 face(s)
Face size: 15% of canvas width (threshold: 25%)
```

---

### Scenario 3: Face Too Large

**Setup:**
- Position ~10cm away from camera (too close)

**Steps:**
1. Click "Start Scan"
2. Get very close to camera
3. Observe status message

**Expected Result:** ✅ Status shows "📍 Move away"

**Console Output:**
```
[startRealtimeFaceDetection] Face detected: 1 face(s)
Face size: 85% of canvas width (threshold: 75%)
```

---

### Scenario 4: Face Off-Center

**Setup:**
- Position face 20cm left or right of center

**Steps:**
1. Click "Start Scan"
2. Hold face off to one side
3. Observe status message

**Expected Result:** ✅ Status shows "↔️ Center face"

**Console Output:**
```
[startRealtimeFaceDetection] Face detected: 1 face(s)
Face center: (450, 240) vs canvas center: (320, 240)
Deviation: 130px (tolerance: 80px)
```

---

### Scenario 5: Poor Lighting

**Setup:**
- Dim room, light behind head (backlighting)

**Steps:**
1. Click "Start Scan"
2. Turn off room lights
3. Observe status message

**Expected Result:** ✅ Status shows "⚠️ Better lighting" or similar

**Console Output:**
```
[startRealtimeFaceDetection] Face detected: 1 face(s)
Quality score: 45% (threshold: 70%)
Quality issues: ["Low brightness"]
```

---

### Scenario 6: Multiple Faces

**Setup:**
- Two people in frame

**Steps:**
1. Click "Start Scan"
2. Have two people position faces in frame
3. Observe status message

**Expected Result:** ✅ Status shows "⚠️ 2 faces - keep only one"

**Console Output:**
```
[startRealtimeFaceDetection] Face detected: 2 face(s)
Waiting for single face detection
```

---

### Scenario 7: Restart After Capture

**Setup:**
- Already captured one face successfully

**Steps:**
1. See success page with "Restart" option (or manual restart)
2. Click "Restart" button (if shown)
3. System resets, can capture new face

**Expected Result:** ✅ Auto-capture state resets, can capture different face

**Verification:**
```javascript
// In console:
console.log('Auto-capture locked:', autoCaptureLocked); // Should be FALSE
console.log('Good frame count:', goodFrameCount);       // Should be 0
console.log('Captured frames:', capturedFaceDescriptors.length); // Should be 0
```

---

### Scenario 8: Manual Capture (Fallback)

**Setup:**
- Auto-capture not working (for testing)

**Steps:**
1. Click "Start Scan"
2. Position face perfectly
3. Click "Capture" button manually instead of waiting

**Expected Result:** ✅ Manual capture still works as backup

**Expected Flow:**
- Shows "Capturing Frame 1/5..."
- Collects 5 frames (can click multiple times)
- Success page appears

---

## Browser Console Debugging

### Check Auto-Capture State
```javascript
// In browser console (F12):
console.log({
  autoCaptureLocked: autoCaptureLocked,
  goodFrameCount: goodFrameCount,
  currentStudentId: currentStudentId,
  capturedFrames: capturedFaceDescriptors.length,
  modelsLoaded: modelsLoaded,
  faceDetectionActive: faceDetectionActive
});
```

### Check Video State
```javascript
// In browser console:
const video = document.getElementById('face-video');
console.log({
  videoPresent: !!video,
  videoPlaying: !video.paused,
  videoWidth: video.videoWidth,
  videoHeight: video.videoHeight,
  hasSrcObject: !!video.srcObject,
  computedStyle: {
    display: getComputedStyle(video).display,
    opacity: getComputedStyle(video).opacity,
    visibility: getComputedStyle(video).visibility,
    zIndex: getComputedStyle(video).zIndex
  }
});
```

### Check Detection Loop
```javascript
// In browser console:
console.log({
  modelsLoaded: modelsLoaded,
  faceDetectionActive: faceDetectionActive,
  lastDetectionTime: lastDetectionTime,
  currentFaceState: currentFaceState
});
```

### Force Auto-Capture (for testing)
```javascript
// In browser console - DANGEROUS! Only for testing!
autoCaptureLocked = false;
goodFrameCount = GOOD_FRAMES_THRESHOLD;
console.log('Auto-capture threshold reached, should trigger on next detection');
```

### Reset Auto-Capture (for testing)
```javascript
// In browser console:
autoCaptureLocked = false;
goodFrameCount = 0;
capturedFaceDescriptors = [];
currentStudentId = '';
console.log('Auto-capture state reset');
```

---

## Performance Monitoring

### CPU Usage
```javascript
// Monitor detection loop frequency
let detectionCount = 0;
let lastTime = Date.now();

// Add to detection loop:
detectionCount++;
let elapsed = Date.now() - lastTime;
if (elapsed >= 1000) {
    console.log('Detections per second:', detectionCount);
    detectionCount = 0;
    lastTime = Date.now();
}
```

**Expected:** 3-4 detections per second (every 300ms)

### Memory Usage
```javascript
// In Chrome DevTools (F12 → Memory):
// - Take heap snapshot
// - Check array sizes: capturedFaceDescriptors
// - Each descriptor: ~1KB (128 float values)
// - With 5 frames: ~5KB
```

**Expected:** < 100MB total memory for face-api.js

---

## Error Handling Tests

### Test 1: Camera Permission Denied

**Setup:**
1. Block camera permission in browser
2. Clear site data for page

**Steps:**
1. Open face-register page
2. Click "Start Scan"
3. Choose "Block" in permission dialog
4. Observe error message

**Expected Result:** ✅ Error message: "Camera access denied"

---

### Test 2: Camera Not Available

**Setup:**
- Laptop with no webcam (or camera disabled in BIOS)

**Steps:**
1. Open face-register page
2. Click "Start Scan"

**Expected Result:** ✅ Error message: "No camera found"

---

### Test 3: Models Fail to Load

**Setup:**
- Disable internet/CDN during page load

**Steps:**
1. Open page with WiFi on
2. Turn off internet before clicking "Start Scan"
3. Click "Start Scan"

**Expected Result:** ✅ Error message: "Face detection models failed to load"

---

## Cross-Browser Testing

| Browser | Status | Notes |
|---------|--------|-------|
| Chrome | ✅ Test | Best performance |
| Firefox | ✅ Test | Slightly slower, higher CPU |
| Edge | ✅ Test | Similar to Chrome |
| Safari | ✅ Test | Works on Mac/iOS |
| Mobile Chrome | ✅ Test | Requires `playsinline` attribute |
| Mobile Safari | ✅ Test | iOS 12+ required |

---

## Test Results Summary

Copy this template for test results:

```
AUTO-CAPTURE TEST REPORT
========================
Date: ____________________
Tester: __________________
Browser: ________________
OS: _____________________

SCENARIOS TESTED:
[ ] Normal auto-capture
[ ] Face too small
[ ] Face too large
[ ] Face off-center
[ ] Poor lighting
[ ] Multiple faces
[ ] Restart after capture
[ ] Manual capture fallback

ISSUES FOUND:
(None expected for working implementation)

CONSOLE ERRORS:
(None expected)

PERFORMANCE:
- Detections per second: _____
- Memory usage: ____________
- CPU usage: _______________

OVERALL STATUS: ✅ PASSED / ❌ FAILED

NOTES:
_________________________________
_________________________________
```

---

## Continuous Integration Tests

### Automated Test Suite (if using Jest/Cypress):

```javascript
describe('Auto-Capture Feature', () => {
  test('Auto-capture triggers after 3 good frames', async () => {
    // Mock 3 perfect detections
    // Verify autoCaptureFace() is called
    // Verify captureFace() is called
    // Verify success message shown
  });

  test('Auto-capture resets on restart', async () => {
    // Capture once
    // Click restart
    // Verify autoCaptureLocked === false
    // Verify goodFrameCount === 0
  });

  test('Auto-capture prevents multiple captures', async () => {
    // Mock detection with perfect conditions
    // Verify only one capture triggered
    // Verify autoCaptureLocked === true
  });
});
```

---

## Regression Testing

After making changes, verify:

- [ ] Manual capture still works
- [ ] Restart button still works
- [ ] Error messages still display
- [ ] Face quality still assessed correctly
- [ ] Duplicate detection still works
- [ ] Success page still displays
- [ ] No console errors

