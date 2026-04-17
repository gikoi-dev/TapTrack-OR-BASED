# QR Scanner Mode Selection - Quick Reference Card

## 🎯 Quick Mode Comparison

```
╔════════════════╦═══════════╦════════════════╦═══════════════╗
║ Aspect         ║ Auto 🤖   ║ Force In 🟢    ║ Force Out 🔴  ║
╠════════════════╬═══════════╬════════════════╬═══════════════╣
║ Time-In        ║ If needed ║ Always         ║ Never         ║
║ Time-Out       ║ If needed ║ Never          ║ Always        ║
║ Multiple scans ║ Yes (I→O) ║ Yes (all I)    ║ Yes (all O)   ║
║ Best for       ║ Normal    ║ Registration   ║ Exit check    ║
║ Override logic ║ No        ║ Yes            ║ Yes           ║
╚════════════════╩═══════════╩════════════════╩═══════════════╝
```

## 🚀 Quick Start (3 Steps)

1. **Select Event** → Pick from dropdown
2. **Choose Mode** → Click colored button (Blue/Green/Red)
3. **Scan QR Codes** → Click "Start Scanning" and present codes

## 📱 Mode Quick Guide

### 🤖 Auto (Blue) - NORMAL USE
- System decides: First scan = In, next = Out
- Reset if student already checked out
- **Use for**: Regular daily attendance

### 🟢 Force In (Green) - ALWAYS TIME-IN
- Every scan = Time-In record
- For registrations and new entries
- **Use for**: Registration drives, makeup sessions

### 🔴 Force Out (Red) - ALWAYS TIME-OUT
- Every scan = Time-Out record
- Exit tracking without Time-In required
- **Use for**: End-of-event checkouts

## 💡 When to Switch Modes

| Situation | Switch To |
|-----------|-----------|
| Normal class | 🤖 Auto |
| Many people arriving | 🟢 Force In |
| Finding people to leave | 🔴 Force Out |
| Late student arriving | 🟢 Force In |
| Mixed in/out flow | 🤖 Auto |

## ⚙️ Settings During Scan

You can change modes while scanning is active. Just click a different button for the next scan.

## ☑️ Setup Checklist

- [ ] Select correct event from dropdown
- [ ] Choose appropriate scan mode (colored button)
- [ ] Allow browser camera permission if prompted
- [ ] Click "Start Scanning"
- [ ] Position QR codes in camera frame
- [ ] Wait for success/error message
- [ ] Continue scanning or adjust mode as needed

## 🔍 Common Issues & Fixes

| Issue | Fix |
|-------|-----|
| Camera not starting | Check browser camera permissions |
| QR won't scan | Better lighting, hold steady 2-3sec |
| Multiple time-ins recorded | That's Force In mode - switch to Auto |
| "Already checked out" error | Use 🟢 Force In to override |
| Slow scanning | Increase lighting or restart browser |

## 📊 Result Indicators

- ✅ **Green message** = Success (Time recorded)
- ❌ **Red message** = Error (Follow the message)
- **Fast scanning** = System working well
- **No results** = Wait, camera may be processing

## 🎓 Mode Decision Tree

```
START: What are you doing?
  │
  ├─→ Regular class attendance?
  │    └─→ Use 🤖 AUTO
  │
  ├─→ Registering/signing up students?
  │    └─→ Use 🟢 FORCE IN
  │
  ├─→ Recording who's leaving?
  │    └─→ Use 🔴 FORCE OUT
  │
  ├─→ Fixing a missed scan?
  │    └─→ Use 🟢 FORCE IN
  │
  └─→ Not sure?
       └─→ Use 🤖 AUTO (safest default)
```

## 🎬 Example Workflows

### Workflow A: Daily Class (10:00 AM)
1. Select "Physics 101 - Monday"
2. Use 🤖 Auto
3. Students scan once entering → Time-In
4. Continue scanning same students → Time-Out (if they rescan)

### Workflow B: Registration Drive
1. Select "Summer Camp Registration"
2. Switch to 🟢 Force In
3. Each student scans (even multiple times)
4. All recorded as registrations

### Workflow C: Lecture Checkout
1. Select "Math 201 - Session 3"
2. Switch to 🔴 Force Out at end
3. Scan departing students
4. All recorded as checkout times

## 🔐 Important Notes

- Always select the **correct event** before scanning
- Camera access must be **allowed in browser**
- Scanner works in **modern browsers** (Chrome, Firefox, Safari, Edge)
- Time is recorded in **server time** (not device time)
- Results saved **immediately** to database

## 📍 Keyboard Shortcuts

- **Space** or **Enter** = Start/Stop scanning (if focus on button)
- **Esc** = May close camera dialog if browser asks permission

## 💾 Data Is Saved

Each successful scan immediately updates the database. You can:
- Close the page anytime
- Refresh and continue where you left off
- Records cannot be "unsaved"

## 🆘 Emergency Stop

If scanner acts strange:
1. Click "Stop Scanning"
2. Refresh the page (F5)
3. Start again

---

**Quick Access**: `admin/qr-scanner.php`  
**Full Guide**: See `QR_SCANNER_MODE_GUIDE.md`
