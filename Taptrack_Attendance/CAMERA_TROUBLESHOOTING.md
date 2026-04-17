# Camera Troubleshooting Guide

## Immediate Actions

### 1. **Check Browser Console for Errors**
Press **F12** on your keyboard
- Click the **Console** tab
- Look for messages starting with `[startFaceCamera]`
- Screenshot any red error messages

### 2. **Clear Browser Cache**
- Press **Ctrl+Shift+Delete** (Windows) or **Cmd+Shift+Delete** (Mac)
- Select "All time"
- Check: Cookies, Cache, Cached images/files
- Click "Clear data"
- Refresh the page

### 3. **Check Camera Permission**
**Chrome/Edge:**
1. Click the lock icon in the address bar
2. Find "Camera"
3. Change from "Block" to "Allow"
4. Refresh page

**Firefox:**
1. Click the lock icon in the address bar
2. Find "Camera"
3. Select "Allow"
4. Refresh page

**Safari:**
1. Go to Settings → Privacy
2. Find "Websites" → "Camera"
3. Set to "Allow"

### 4. **Try Different Browser**
- Chrome/Chromium
- Firefox
- Edge
- Safari

---

## What Changed in Today's Fix

### ✅ Circle Size Fixed
- **Before:** 220px x 220px (small)
- **After:** 400px x 400px (larger)
- The circle should now be much more visible

### ✅ Video Display Improved
- Video element now shows properly when camera starts
- Added backup styling with opacity instead of just display:none/block
- Better fade-in effect

### ✅ Camera Security Check Relaxed
- Now works on localhost, HTTPS, and HTTP (browser will handle permissions)
- Better error messages
- More detailed logging

### ✅ Debug Logging Enhanced
- Every step is logged to console with `[startFaceCamera]` prefix
- Can see exactly where camera initialization is failing

---

## Console Debugging

### Expected Console Output

**Success:**
```
[startFaceCamera] === STARTING CAMERA INITIALIZATION ===
[startFaceCamera] Protocol: http:
[startFaceCamera] Hostname: localhost
[startFaceCamera] Port: 8080
[startFaceCamera] Requesting camera access...
[startFaceCamera] ✓ Camera access granted
[startFaceCamera] Stream active: true
[startFaceCamera] Stream tracks: 1
[startFaceCamera] Track 0: video enabled=true readyState=live
[startFaceCamera] Setting video source object...
[startFaceCamera] Waiting for video to play...
[startFaceCamera] ✓ canplay event fired
[startFaceCamera] ✓ Video playing
[startFaceCamera] Video dimensions: 1280 x 720
```

### Common Error Messages

#### ❌ "NotAllowedError"
```
[startFaceCamera] ❌ Camera initialization error: NotAllowedError
```
**Solution:** Click allow when browser asks for camera permission

#### ❌ "NotFoundError"
```
[startFaceCamera] ❌ Camera initialization error: NotFoundError
```
**Solution:** Your device has no camera. Connect a camera and refresh.

#### ❌ "NotReadableError"
```
[startFaceCamera] ❌ Camera initialization error: NotReadableError
```
**Solution:** Another app is using your camera. Close Zoom, Teams, etc.

#### ❌ "getUserMedia not supported"
```
[startFaceCamera] ❌ getUserMedia API not supported in this browser
```
**Solution:** Use Chrome, Firefox, Safari, or Edge

---

## Testing Steps

### Step 1: Start Scan
1. Refresh the page (Ctrl+R or Cmd+R)
2. Click **"Start Scan"** button
3. When browser asks, select **"Allow"** for camera

### Step 2: Monitor Console
1. Press F12
2. Check Console tab
3. Watch for `[startFaceCamera]` messages
4. Note any errors

### Step 3: Check Circle
1. The circle should get larger now (400px)
2. You should see your face in the camera feed
3. The circle should have a green border with glow effect

### Step 4: Face Detection
1. Move your face around
2. Status should change from "No face detected" to show position
3. When properly positioned: "Ready to capture" button should enable

---

## If Camera Still Doesn't Work

### Checklist:
- [ ] Refreshed page after clearing cache
- [ ] Allowed camera permission in browser
- [ ] Using Chrome, Firefox, Safari, or Edge
- [ ] Camera is not in use by another app
- [ ] Camera is connected and working
- [ ] Device camera works in other apps (Zoom, Teams, etc.)
- [ ] Checked browser console for error messages
- [ ] Checked lock icon in address bar for "Block" permission

### Information to Provide:
When reporting the issue, share:
1. **Browser name and version:** (Chrome 90, Firefox 88, etc.)
2. **Operating system:** (Windows 10, Mac, iOS, Android, etc.)
3. **Console error message:** (Screenshot or copy from F12 console)
4. **What happens:** Does button disable? Does permission dialog show? Does camera start then stop?
5. **Other details:** Any error messages visible on page?

---

## Network/Connection Issues

If face-api.js models fail to load:

**Error:** "Failed to load face detection models"

**Cause:** 
- Slow internet connection
- CDN blocked in your region
- Network issue

**Solution:**
1. Check internet speed
2. Wait a few seconds and retry
3. Try a different network (mobile hotspot, different WiFi)
4. Disable VPN if using one

---

## Advanced Debugging

### Check if Camera API is Supported
Paste in browser console:
```javascript
console.log('mediaDevices:', !!navigator.mediaDevices);
console.log('getUserMedia:', !!navigator.mediaDevices?.getUserMedia);
```

Should show: `true` for both

### Test Camera Directly
Paste in browser console:
```javascript
navigator.mediaDevices.getUserMedia({video: true})
  .then(stream => {
    console.log('✓ Camera access granted');
    stream.getTracks().forEach(t => t.stop());
  })
  .catch(err => console.error('✗ Camera error:', err.name, err.message));
```

Should show: "✓ Camera access granted"

### Check Video Element
Paste in browser console:
```javascript
const video = document.getElementById('face-video');
console.log('Video element:', video);
console.log('Video dimensions:', video.videoWidth, 'x', video.videoHeight);
console.log('Video srcObject:', video.srcObject);
console.log('Video paused:', video.paused);
```

### Check Face Circle Size
Paste in browser console:
```javascript
const circle = document.querySelector('.face-circle-frame');
const rect = circle.getBoundingClientRect();
console.log('Circle size:', rect.width, 'x', rect.height);
console.log('Circle visible:', rect.width > 0 && rect.height > 0);
```

Should show: `Circle size: 400 x 400`

---

## Contact Support

If you've tried all of these and camera still doesn't work:

1. **Save console output:**
   - Right-click in console
   - "Save as..."
   - Attach to support request

2. **Include information:**
   - Browser and version
   - Operating system
   - Console errors
   - What you've already tried

3. **Provide screenshot:**
   - Screenshot of the page
   - Screenshot of console errors (F12)

---

## Quick Reference

| Issue | First Try | Second Try |
|-------|-----------|-----------|
| No camera | Refresh + Click Allow | Check console for errors |
| Camera blocked | Click lock → Allow | Clear site data and retry |
| Circle too small | Refresh page | Clear cache |
| Camera in use | Close other apps | Restart browser |
| Permission prompt | Wait 2 seconds | Check browser notification area |

---

**The camera should now work! The circle is also much larger (400px instead of 220px).**

If you still have issues, check the console and follow the debugging steps above.

