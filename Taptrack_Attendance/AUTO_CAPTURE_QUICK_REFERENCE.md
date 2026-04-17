# Auto-Capture Quick Reference

## What is Auto-Capture?

The system automatically captures the user's face once all conditions are perfect. **No manual button click needed!**

---

## How It Works

```
User opens camera
    ↓
System continuously scans face
    ↓
Face is centered, good size, good lighting? → Hold for 3 frames
    ↓
Capture triggers automatically
    ↓
System shows "✅ Face captured automatically!"
```

---

## Status Messages & What They Mean

| Status | Meaning | Action |
|--------|---------|--------|
| 🔍 No face detected | No face in frame | Position face toward camera |
| 📍 Move closer | Face too small | Move closer to camera |
| 📍 Move away | Face too large | Move further from camera |
| ↔️ Center face | Face off-center | Adjust position left/right/up/down |
| ⚠️ [Lighting] | Poor lighting | Improve lighting, check for shadows |
| 🎯 Hold steady... (1/3) | Good! Keep going | Stay still for 2-3 seconds |
| 🎯 Hold steady... (2/3) | Almost there! | Keep holding steady |
| ✅ Hold position for auto-capture | Perfect position | System will auto-capture in ~1 second |
| ⚡ Capturing automatically... | Capturing now | Don't move! System is capturing frames |
| ✅ Face captured automatically! | Success! | Ready to continue |

---

## Optimal Conditions for Auto-Capture

✅ **Perfect Setup:**
- Centered face in frame
- Face takes up about 40-50% of circle
- Good lighting (no shadows on face)
- Face straight-on (not tilted)
- Eyes open, natural expression
- Still position (hold for 3 seconds)

❌ **Avoid:**
- Backlighting (light behind your head)
- Extreme shadows across face
- Very tilted head
- Blurry or moving
- Multiple people in frame
- Glasses reflecting light

---

## Complete User Experience Example

### Step 1: Click "Start Scan"
```
✓ Camera opens
✓ Models load
Status: 🔍 No face detected
```

### Step 2: Position Face
```
Status: 📍 Move closer
(User moves forward)
Status: ↔️ Center face
(User adjusts left/right)
Status: ✅ Hold position for auto-capture
```

### Step 3: Auto-Capture Happens
```
Status: 🎯 Hold steady... (1/3)
Status: 🎯 Hold steady... (2/3)
Status: 🎯 Hold steady... (3/3)
Status: ⚡ Capturing automatically...
(System collects 5 frame samples)
(Backend verification)
Status: ✅ Face captured automatically!
```

### Step 4: Done!
```
✓ Success page displays
✓ User can continue to dashboard
```

---

## Advanced Options

### Manual Capture Still Available
Even with auto-capture, users can still:
- Click the capture button to manually capture
- Click restart to try again
- Restart to capture a different person

### Restart to Capture Again
```
Click "Restart" button
↓
All auto-capture state resets
↓
New detection cycle begins
↓
Can capture different face or retry
```

---

## Technical Details

| Setting | Value | Effect |
|---------|-------|--------|
| Detection Interval | 300ms | Face scanned every 0.3 seconds |
| Frames Threshold | 3 | Must be perfect for 3 consecutive scans |
| Quality Required | 70% | Face landmarks must be 70%+ confident |
| Frame Size | 25-75% | Face size relative to video width |
| Center Tolerance | ±80px | How far from center is acceptable |
| Frames Captured | 5 | Total frames collected per registration |

---

## Troubleshooting

### Q: Why isn't it auto-capturing?
**A:** Check the status message:
- **Move closer/away?** → Adjust distance
- **Center face?** → Adjust position
- **Lighting issue?** → Improve light
- **Still not working?** → Click refresh, try again

### Q: Can I disable auto-capture?
**A:** In browser console:
```javascript
autoCaptureLocked = true; // Disables auto-capture
```
Or manually click the capture button instead.

### Q: How many frames are captured?
**A:** 5 high-quality frames, each from the continuous detection.

### Q: Can it capture someone else's face?
**A:** No - the system requires the same person for all 5 frames. If face changes, capture fails.

### Q: What if camera permission is denied?
**A:** 
1. Click address bar lock icon
2. Find Camera permission
3. Change from "Block" to "Allow"
4. Refresh page
5. Try again

---

## Chrome/Firefox Performance

**Chrome:** Auto-capture works smoothly, 60fps

**Firefox:** Works but may be slightly slower, uses more CPU

**Edge:** Same as Chrome

**Safari:** Supported (iOS requires playsinline attribute - already included)

---

## Security Notes

✓ Face capture is **local to browser** (no upload during detection)
✓ Only the final face descriptor is sent to server
✓ 5-frame comparison ensures quality
✓ Duplicate detection prevents face reuse
✓ Server-side verification adds extra security

---

## Configuration

To adjust sensitivity, edit `main.js` constants:

```javascript
GOOD_FRAMES_THRESHOLD = 3;      // Lower = faster capture, higher = more stable
QUALITY_THRESHOLD = 0.7;        // Lower = accepts lower quality, higher = stricter
REQUIRED_FRAMES = 5;            // More frames = more accurate
detectionInterval = 300;        // Lower = more responsive, higher = less CPU
```

---

## Testing Checklist

- [ ] Open page in Chrome
- [ ] Click "Start Scan"
- [ ] Allow camera permission
- [ ] Position face too close → "Move away" ✓
- [ ] Position face too far → "Move closer" ✓
- [ ] Position face off-center → "Center face" ✓
- [ ] Position face perfectly centered
- [ ] Hold still for 3 seconds
- [ ] Watch progress: (1/3) → (2/3) → (3/3) ✓
- [ ] See "⚡ Capturing automatically..." ✓
- [ ] See success page ✓
- [ ] Click "Restart"
- [ ] Repeat with different face ✓

All checks passed = auto-capture working! ✅

