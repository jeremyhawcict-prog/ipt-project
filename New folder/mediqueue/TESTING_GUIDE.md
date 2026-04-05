# Quick Testing Guide - Appointment Booking Fix

## Pre-Test Setup

1. **Clear browser console** (Ctrl+Shift+K or right-click → Inspect → Console tab)
2. **Open network tab** (F12 → Network)
3. **Use test account:** 
   - Email: `john.doe@example.com`
   - Password: `password123`
   - **Make sure this is a PATIENT account**

---

## Test Scenario 1: Basic Slot Loading (5 min)

### Steps
1. Login as John Doe (patient)
2. Click "Book Appointment"
3. **Step 1:** Select any doctor (e.g., "Ana Reyes")
4. Click "Continue"
5. **Step 2:** Select a date 7+ days in future (ensure it's a working day)
6. **WAIT 2 seconds** for slots to load

### What Should Happen
✅ **Console shows:**
```
Fetching slots for doctor: X date: 2024-01-15
Availability response: {success: true, data: {slots: [{id: 1, start_time_formatted: "09:00 AM", ...}]}}
Rendering 16 slots
```

✅ **UI shows:**
- Time slot buttons appear (e.g., "09:00 AM", "09:30 AM", "10:00 AM")
- Approximately 16 buttons visible (9am-5pm, 30-min intervals, minus lunch)
- Buttons are clickable with proper styling

✅ **Behavior:**
- No "No available slots" error
- No frozen spinner
- No JavaScript errors in console

### If Test Fails
Check console for:
- Network error → Doctor API unreachable
- Empty slots array → Date generation failed
- 0 slots in response → Doctor marked unavailable on that day

---

## Test Scenario 2: Slot Selection (3 min)

### Steps
1. Continue from Test Scenario 1
2. Click any time slot button (e.g., "09:00 AM")
3. **Observe the button styling change**
4. **Look at console**

### What Should Happen
✅ **Button changes:**
- Clicked button turns blue/primary color
- Other buttons return to outline style (not primary)

✅ **Console shows:**
```
Selected slot: 123 time: 09:00 AM
```

✅ **"Continue" button:**
- Changes from disabled (grayed out) to enabled (clickable)

### If Test Fails
- Button doesn't change style → CSS issue
- Console shows error → JavaScript error in handler
- Continue button stays disabled → State not updating

---

## Test Scenario 3: Multi-Doctor Consistency (5 min)

### Steps
1. Go back to doctor selection (click "Change Doctor")
2. Select doctor "Marco Santos"
3. Click "Continue"
4. Select the SAME date as previous test
5. Wait for slots to load

### What Should Happen
✅ **Slots load** for Marco Santos on that date
✅ **Different doctor ID in console:**
```
Fetching slots for doctor: 3 date: 2024-01-15
```
✅ **Same number of slots** (~16) unless Marco has different availability

### If Test Fails
- Slots don't load → Backend filtering broken
- Same doctor ID shown → State not updating
- Wrong slots shown → Cross-doctor data contamination

---

## Test Scenario 4: Past Date Rejection (2 min)

### Steps
1. From doctor selection, click "Continue"
2. In date picker, try to select TODAY or ANY past date
3. **Observe what happens**

### What Should Happen
✅ **HTML5 constraint:**
- Date picker may prevent selecting past dates (depends on browser)
- Calendar shows past dates grayed out

✅ **If somehow past date selected (older browser):**
- Console shows error: `Cannot book appointments for past dates`
- No slots displayed

### If Test Fails
- Past date accepted → Validation broken
- No error message → Backend not validating

---

## Test Scenario 5: No Availability Handling (3 min)

### Steps
1. Select a doctor
2. Select a date that is a **SUNDAY** (doctor typically doesn't work)
   - If today is Mon 1/15, try 1/21 (next Sunday)
3. Wait for API response

### What Should Happen
✅ **No slots displayed** is **CORRECT behavior**
✅ **Message appears:**
```
No available slots on this date. Try another date. (Doctor is not available on Sundays)
```
✅ **Console shows:**
```
No slots returned: {slots: [], note: "Doctor is not available on Sundays"}
```

### If Test Fails
- Slots appear on Sunday → Doctor availability not checking
- Generic message → This specific test may pass anyway

---

## Test Scenario 6: Complete End-to-End Booking (5 min)

### Steps
1. From any time slot selection screen
2. Select a time slot (changes to blue)
3. Click "Continue to Confirmation" button
4. **Review Step 3 Summary**
5. Click "Confirm Appointment"
6. **Wait for confirmation**

### What Should Happen
✅ **Step 3 shows:**
- Doctor name and specialty
- Consultation fee
- Selected date (formatted nicely)
- Selected time (e.g., "09:00 AM")

✅ **After confirmation:**
- Success message appears
- Redirected to patient dashboard OR appointments list
- New appointment visible in "My Appointments"

✅ **Database updated:**
- New record in `appointments` table
- `slot_id` linked to time_slots
- `status` = "confirmed"

### If Test Fails
- Summary shows wrong data → State not passed correctly
- Confirmation fails → Database insert error
- Check appointment not appearing → Database issues

---

## Console Error Checklist

**Expected messages in console:**
```javascript
✅ Fetching slots for doctor: X date: YYYY-MM-DD
✅ Availability response: {success: true, data: {...}}
✅ Rendering N slots
✅ Selected slot: ID time: TIME
```

**NOT expected (indicates bug):**
```javascript
❌ Uncaught TypeError
❌ Uncaught ReferenceError
❌ CORS error
❌ 404 Not Found
❌ 500 Internal Server Error
```

---

## Network Tab Inspection

**Expected API Call:**
- **URL:** `api/doctors/availability.php?doctor_id=2&date=2024-01-15`
- **Method:** GET
- **Status:** 200 (Success)
- **Response Time:** < 1000ms (ideally < 500ms)
- **Response Body:**
```json
{
  "success": true,
  "message": "Available slots retrieved.",
  "data": {
    "doctor_name": "Dr. Ana Reyes",
    "date": "2024-01-15",
    "slots": [
      {
        "id": 1,
        "start_time": "09:00:00",
        "end_time": "09:30:00",
        "start_time_formatted": "09:00 AM",
        "end_time_formatted": "09:30 AM"
      },
      ...
    ],
    "total_slots": 16
  }
}
```

---

## Pass/Fail Summary

### ✅ Test PASSES if:
- [ ] Scenario 1: Slots appear (no frozen spinner, ~16 slots)
- [ ] Scenario 2: Slot selection works (button color changes, console shows selected)
- [ ] Scenario 3: Other doctors load correctly (different doctor ID)
- [ ] Scenario 4: Past dates blocked (validation works)
- [ ] Scenario 5: Unavailable days handled (message shown)
- [ ] Scenario 6: End-to-end flow completes (appointment created)
- [ ] Console: No JavaScript errors
- [ ] Network: 200 responses from API

### ❌ Test FAILS if:
- Spinner freezes or times out (>5 seconds)
- "No available slots" appears for available doctors
- Slots don't appear but also no error message
- Time picker buttons don't render
- Console shows JavaScript errors
- Past dates can be booked
- Appointment doesn't save to database
- API returns 404 or 500 errors

---

## Quick Fixes if Issues Found

| Issue | Likely Cause | Quick Fix |
|-------|--------------|-----------|
| Slots freeze | Doctor ID not passed | Check state.docId in Step 1 |
| Empty slots | Date format wrong | Ensure YYYY-MM-DD format |
| All dates return "no slots" | available_days not set | Check doctor_profiles table |
| Errors in console | JavaScript syntax | Check browser dev tools |
| Database not updated | PDO transaction failed | Check database connection |
| CSS/styling broken | `btn` or `btn-primary` classes missing | Verify Bootstrap CSS loaded |

---

## After Testing

1. **If all tests pass:** Bug is fixed ✅ - System ready for production
2. **If tests fail:** 
   - Note exact error from console
   - Check database for newly created slots
   - Review availability.php logs
   - Run individual test scenarios to isolate issue

3. **Document Results:**
   - Screenshot console output
   - Test timestamp
   - Browser version
   - Any error messages
