# Quick Admin Guide: Enhanced QR Scanner

**TL;DR** - Time-In/Time-Out Attendance with Manual Control

---

## 🚀 Get Started (30 seconds)

1. **Go to:** Admin Dashboard → QR Scanner
2. **Select Event:** Choose from dropdown
3. **Select Mode:** Choose scan behavior
4. **Start Scanning:** Click button
5. **That's it!** System handles the rest

---

## 📱 Three Scan Modes Explained

### 🤖 AUTO (Default, Recommended)

**How it works:**
- **1st Scan** = Time-In
- **2nd Scan** = Time-Out (only in last 30 min of event)
- **3rd+ Scans** = Rejected

**Use when:** Normal event flow, students check in and out

**Example:**
```
8:30 AM → Student scans → ✅ "Checked in"
11:45 AM → Same student scans → ✅ "Checked out (Duration: 3h 15m)"
11:46 AM → Same student scans → ❌ "Already checked out"
```

---

### 🟢 FORCE TIME-IN

**How it works:**
- Every scan = Time-In (resets previous time-in)
- Ignores event timing

**Use when:**
- Student forgot to scan initially
- Manual correction needed
- Re-scanning after system error

**Example:**
```
Student forgotten to scan this morning.
At 11:00 AM:
1. Set mode to "Force In"
2. Scan student QR
3. ✅ Time-In recorded at 11:00 AM (overrides any previous)
```

---

### 🔴 FORCE TIME-OUT

**How it works:**
- Every scan = Time-Out
- Ignores event timing

**Use when:**
- Student left without scanning
- Manual end-of-event reconciliation
- System-assisted corrections

**Example:**
```
Event ending, some students forgot to scan out.
At 12:00 PM:
1. Set mode to "Force Out"
2. Scan each student who didn't check out
3. ✅ Time-Out recorded for each
```

---

## ⚙️ Event Configuration

### Set Event Times

**Steps:**
1. Go to Admin Dashboard → Events
2. Click event to edit
3. Set:
   - **Start Time:** When event begins
   - **End Time:** When event ends
   - **Time-Out Window:** Minutes before end time to allow time-out checks

**Example:**

```
Event: Spring Tech Summit
Date: April 20, 2026

Start Time: 08:00 (8:00 AM)
End Time: 12:00 (12:00 PM)
Time-Out Window: 30 minutes

→ Time-Out scanning allowed: 11:30 AM - 12:00 PM
```

---

## 🛑 Common Scenarios

### Scenario 1: Student Arriving Late

```
Event starts: 8:00 AM
Student arrives: 9:30 AM

Scanner Mode: AUTO
Student scans QR
→ ✅ "Scanned in" (even though event started)
```

### Scenario 2: Accidental Double Scan

```
Student scans by mistake twice quickly (5 seconds apart)

1st Scan: ✅ "Scanned in successfully"
2nd Scan: ❌ "Duplicate scan. Wait 10 seconds"
(System prevents accidental record)
```

### Scenario 3: Early Time-Out Attempt

```
Event runs 8:00 AM - 12:00 PM (30-min time-out window)
Time-out window: 11:30 AM - 12:00 PM

Student tries to scan out at 11:00 AM (too early)
→ ❌ "Time-out available 11:30 AM - 12:00 PM"

At 11:35 AM student scans again
→ ✅ "Scanned out (Duration: 3h 35m)"
```

### Scenario 4: Manual Correction

```
Admin realizes student didn't scan in.
At noon:
1. Switch mode to "Force In"
2. Scan student QR
3. ✅ Records time-in (for correction purposes)

OR

1. Switch mode to "Force Out"
2. Scan student QR
3. ✅ Records time-out (if they already checked in earlier)
```

---

## 💡 Pro Tips

✅ **Always start recording** 5-10 minutes before event ends to catch time-outs

✅ **Use AUTO mode** 99% of the time - it intelligently handles both scenarios

✅ **Check cooldown message** if "Duplicate scan" error - just wait 15 seconds

✅ **Review audit trail** if unsure about scan history: Admin → (future audit view)

✅ **Bulk corrections** at end of event using Force modes once to reconcile

---

## ❓ Troubleshooting Quick Fixes

| Error | Fix |
|-------|-----|
| "Duplicate scan" | Wait 15 seconds, then try again |
| "Time-out only available X-Y" | Come back during that window, or use Force Out mode |
| "Already checked out" | Student already has complete record, can't rescan |
| "Event not started" | Event hasn't reached start time yet |
| "Not authorized" | Student's program doesn't match event requirements |

---

## 📊 Understanding Reports

After scanning, check attendance reports:

**Admin Dashboard → Attendance**

Shows:
- ✅ Student name
- ✅ Check-in time
- ✅ Check-out time  
- ✅ Duration (automatically calculated)
- ✅ Date/time of attendance

---

## 🔄 Workflow During Event

```
30 MIN BEFORE EVENT START
└─ Test scanner with one student
└─ Verify QR codes print/display correctly

EVENT START TIME
└─ Switch mode to AUTO (default)
└─ Start scanning student QR codes
└─ System records time-in automatically

5 MIN BEFORE EVENT END
└─ Prepare to record time-outs
└─ Remind students to scan for time-out

LAST 30 MINUTES
└─ Continue accepting time-out scans
└─ Students scan to check out
└─ System no longer accepts scans after time-out window closed

AFTER EVENT
└─ Stop scanner
└─ Review attendance report
└─ Make any corrections using Force modes if needed
```

---

## ✨ What's Different from Before?

| Aspect | Old System | New System |
|--------|-----------|-----------|
| Scans per student | Only 1 allowed | 2 allowed (In, Out) |
| Duration tracking | Not available | Automatic (time_out - time_in) |
| Double-click prevention | Hard rejection | Soft 15-second cooldown |
| Admin control | None | 3 modes (Auto, Force In, Force Out) |
| Event timing | No validation | Full validation with windows |
| Audit trail | Basic | Detailed with all attempts |

---

## 🎯 Best Practices

1. **Test before starting:** Scan 2-3 students before real event starts
2. **Keep mode in AUTO:** Unless specifically correcting, use AUTO
3. **Remind students:** Ask them to scan twice - once for time-in, once for time-out
4. **Monitor cooldown messages:** If many appear, students may be scanning repeatedly
5. **Save corrections for end:** Do bulk corrections all at once using Force modes
6. **Document unusual cases:** Note any manual corrections in your records

---

**Need more details?** See: `QR_ATTENDANCE_ENHANCEMENT_GUIDE.md` (technical documentation)
