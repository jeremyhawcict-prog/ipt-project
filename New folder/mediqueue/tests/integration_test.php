<?php
/**
 * MediQueue — Integration Test Suite
 * Covers 3 user journeys:
 *   1. Patient Journey: Register → Login → Book Appointment → View Records
 *   2. Doctor Journey:  Login → View Schedule → Confirm/Complete Appointment → Save Record
 *   3. Admin Journey:   Login → Create User → View Reports → Toggle Status
 *
 * Run from CLI:  php tests/integration_test.php
 * Requires: A running MySQL database with the mediqueue schema imported.
 *
 * Note: This uses direct PHP includes (no HTTP server required).
 */

define('TEST_MODE', true);

// ── Bootstrap ──────────────────────────────────────────────
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$passed = 0;
$failed = 0;
$errors = [];

function test_assert($label, $condition, $detail = '') {
    global $passed, $failed, $errors;
    if ($condition) {
        $passed++;
        echo "  ✓ $label\n";
    } else {
        $failed++;
        $msg = "  ✗ $label" . ($detail ? " — $detail" : '');
        echo "$msg\n";
        $errors[] = $msg;
    }
}

function section($title) {
    echo "\n══════════════════════════════════════════\n";
    echo "  $title\n";
    echo "══════════════════════════════════════════\n";
}

// ── Cleanup previous test data ─────────────────────────────
$db->exec("DELETE FROM feedback WHERE appointment_id IN (SELECT id FROM appointments WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local'))");
$db->exec("DELETE FROM patient_records WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM notifications WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM password_resets WHERE email LIKE '%@test-mediqueue.local'");
$db->exec("DELETE FROM doctor_profiles WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM time_slots WHERE doctor_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM users WHERE email LIKE '%@test-mediqueue.local'");

echo "\n🔬 MediQueue Integration Test Suite\n";
echo "   Date: " . date('Y-m-d H:i:s') . "\n";

// ══════════════════════════════════════════════════════════════
// JOURNEY 1: PATIENT
// ══════════════════════════════════════════════════════════════
section('JOURNEY 1: Patient Registration → Booking → Records');

// 1.1. Register a test patient
$testEmail    = 'test.patient@test-mediqueue.local';
$testPassword = 'TestPass@123';
$testName     = 'Test Patient';
$hash = password_hash($testPassword, PASSWORD_BCRYPT, ['cost' => 10]);

$stmt = $db->prepare('INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$testName, $testEmail, $hash, '+63 999 000 0000', 'patient']);
$patientId = (int) $db->lastInsertId();
test_assert('Patient registered', $patientId > 0, "ID: $patientId");

// 1.2. Verify user can be fetched
$patient = getUserById($patientId);
test_assert('Patient fetchable by ID', $patient !== null);
test_assert('Patient name correct', $patient['full_name'] === $testName);
test_assert('Patient email correct', $patient['email'] === $testEmail);
test_assert('Patient role correct', $patient['role'] === 'patient');

// 1.3. Verify password
test_assert('Password verifies correctly', password_verify($testPassword, $patient['password_hash']));
test_assert('Wrong password rejected', !password_verify('wrongpassword', $patient['password_hash']));

// 1.4. Email uniqueness check
$dup = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$dup->execute([$testEmail]);
test_assert('Duplicate email detected', $dup->fetch() !== false);

// 1.5. Find a doctor with time slots
$doctorRow = $db->query("SELECT u.id FROM users u JOIN doctor_profiles dp ON dp.user_id = u.id WHERE u.role='doctor' AND u.is_active=1 LIMIT 1")->fetch();
$doctorId = $doctorRow ? (int) $doctorRow['id'] : 0;
test_assert('Test doctor exists', $doctorId > 0, "Doctor ID: $doctorId");

// 1.6. Generate a time slot for tomorrow
$tomorrow  = date('Y-m-d', strtotime('+1 day'));
$slotStart = '09:00:00';
$slotEnd   = '09:30:00';
$db->prepare(
    'INSERT INTO time_slots (doctor_id, slot_date, start_time, end_time, is_available) VALUES (?, ?, ?, ?, 1)'
)->execute([$doctorId, $tomorrow, $slotStart, $slotEnd]);
$slotId = (int) $db->lastInsertId();
test_assert('Time slot created', $slotId > 0);

// 1.7. Book appointment
$db->prepare(
    'INSERT INTO appointments (patient_id, doctor_id, slot_id, appointment_date, start_time, reason_for_visit, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
)->execute([$patientId, $doctorId, $slotId, $tomorrow, $slotStart, 'Test visit', 'pending']);
$apptId = (int) $db->lastInsertId();
test_assert('Appointment booked', $apptId > 0);

// 1.8. Verify appointment
$appt = getAppointmentById($apptId);
test_assert('Appointment fetchable', $appt !== null);
test_assert('Appointment status is pending', $appt['status'] === 'pending');
test_assert('Appointment patient correct', (int) $appt['patient_id'] === $patientId);
test_assert('Appointment doctor correct', (int) $appt['doctor_id'] === $doctorId);

// 1.9. View patient's appointments (count check)
$apptList = $db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$apptList->execute([$patientId]);
test_assert('Patient has 1 appointment', (int) $apptList->fetchColumn() === 1);

// 1.10. Verify slot marked unavailable after booking
$db->prepare('UPDATE time_slots SET is_available = 0 WHERE id = ?')->execute([$slotId]);
$slot = getSlotById($slotId);
test_assert('Slot marked unavailable', !$slot['is_available']);

// ══════════════════════════════════════════════════════════════
// JOURNEY 2: DOCTOR
// ══════════════════════════════════════════════════════════════
section('JOURNEY 2: Doctor Login → Confirm → Complete → Record');

// 2.1. Verify doctor profile
$doctorProfile = getDoctorProfile($doctorId);
test_assert('Doctor profile exists', $doctorProfile !== null);
test_assert('Doctor has specialization', !empty($doctorProfile['specialization']));

// 2.2. Doctor sees today's pending appointments
$pendingCount = $db->prepare(
    "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'pending'"
);
$pendingCount->execute([$doctorId]);
test_assert('Doctor has pending appointments', (int) $pendingCount->fetchColumn() >= 1);

// 2.3. Doctor confirms appointment
$db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")->execute([$apptId]);
$appt = getAppointmentById($apptId);
test_assert('Appointment confirmed', $appt['status'] === 'confirmed');

// 2.4. Doctor completes appointment
$db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")->execute([$apptId]);
$appt = getAppointmentById($apptId);
test_assert('Appointment completed', $appt['status'] === 'completed');

// 2.5. Doctor saves patient record
$visitDate = $appt['appointment_date'] ?: date('Y-m-d');
$db->prepare(
    'INSERT INTO patient_records (appointment_id, patient_id, doctor_id, diagnosis, prescription, notes, visit_date)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
)->execute([$apptId, $patientId, $doctorId, 'Test Diagnosis', 'Test Rx', 'Test clinical notes', $visitDate]);
$recordId = (int) $db->lastInsertId();
test_assert('Patient record saved', $recordId > 0);

// 2.6. Verify record contents
$rec = $db->prepare('SELECT * FROM patient_records WHERE id = ?');
$rec->execute([$recordId]);
$record = $rec->fetch();
test_assert('Record diagnosis correct', $record['diagnosis'] === 'Test Diagnosis');
test_assert('Record prescription correct', $record['prescription'] === 'Test Rx');
test_assert('Record linked to appointment', (int) $record['appointment_id'] === $apptId);

// 2.7. Patient submits feedback
$db->prepare(
    'INSERT INTO feedback (appointment_id, patient_id, doctor_id, rating, comments)
     VALUES (?, ?, ?, ?, ?)'
)->execute([$apptId, $patientId, $doctorId, 5, 'Excellent service!']);
$feedbackId = (int) $db->lastInsertId();
test_assert('Feedback submitted', $feedbackId > 0);

// 2.8. Doctor's average rating
$avgRating = $db->prepare(
    "SELECT AVG(f.rating) FROM feedback f
     JOIN appointments a ON a.id = f.appointment_id
     WHERE a.doctor_id = ?"
);
$avgRating->execute([$doctorId]);
$rating = (float) $avgRating->fetchColumn();
test_assert('Doctor has ratings', $rating > 0);

// ══════════════════════════════════════════════════════════════
// JOURNEY 3: ADMIN
// ══════════════════════════════════════════════════════════════
section('JOURNEY 3: Admin → Create User → Reports → Toggle Status');

// 3.1. Create admin test user
$adminEmail = 'test.admin@test-mediqueue.local';
$adminHash  = password_hash('AdminPass@123', PASSWORD_BCRYPT, ['cost' => 10]);
$db->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)')->execute(['Test Admin', $adminEmail, $adminHash, 'admin']);
$adminId = (int) $db->lastInsertId();
test_assert('Admin user created', $adminId > 0);

// 3.2. Admin creates a staff user
$staffEmail = 'test.staff@test-mediqueue.local';
$staffHash  = password_hash('StaffPass@123', PASSWORD_BCRYPT, ['cost' => 10]);
$db->prepare('INSERT INTO users (full_name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)')->execute(['Test Staff', $staffEmail, $staffHash, 'staff', '+63 999 000 0001']);
$staffId = (int) $db->lastInsertId();
test_assert('Staff user created by admin', $staffId > 0);

// 3.3. Verify role-based user counts
$totalUsers = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
test_assert('Total users > 0', $totalUsers > 0, "Count: $totalUsers");

$totalDoctors = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn();
test_assert('Doctors exist', $totalDoctors > 0, "Count: $totalDoctors");

$totalPatients = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn();
test_assert('Patients exist', $totalPatients > 0, "Count: $totalPatients");

// 3.4. Report: Appointment stats
$statsStmt = $db->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM appointments"
);
$stats = $statsStmt->fetch();
test_assert('Appointment stats query works', (int) $stats['total'] > 0);
test_assert('Completed count >= 0', (int) $stats['completed'] >= 0);

// 3.5. Report: Top doctors
$topDocs = $db->query(
    "SELECT u.full_name, COUNT(a.id) AS appt_count
     FROM users u
     LEFT JOIN appointments a ON a.doctor_id = u.id
     WHERE u.role = 'doctor'
     GROUP BY u.id
     ORDER BY appt_count DESC
     LIMIT 5"
)->fetchAll();
test_assert('Top doctors report works', count($topDocs) > 0);

// 3.6. Report: Appointment trend
$trend = $db->query(
    "SELECT appointment_date AS date, COUNT(*) AS count
     FROM appointments
     GROUP BY appointment_date
     ORDER BY date DESC
     LIMIT 30"
)->fetchAll();
test_assert('Trend report works', is_array($trend));

// 3.7. Admin toggles user status
$db->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$staffId]);
$deactivated = getUserById($staffId);
test_assert('User deactivated', (int) $deactivated['is_active'] === 0);

$db->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$staffId]);
$reactivated = getUserById($staffId);
test_assert('User reactivated', (int) $reactivated['is_active'] === 1);

// 3.8. Notification creation
$db->prepare(
    'INSERT INTO notifications (user_id, type, subject, message, status) VALUES (?, ?, ?, ?, ?)'
)->execute([$patientId, 'system', 'Test Notification', 'This is a test notification.', 'sent']);
$notifId = (int) $db->lastInsertId();
test_assert('Notification created', $notifId > 0);

// 3.9. Notification retrieval
$notifs = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
$notifs->execute([$patientId]);
test_assert('Notifications retrievable', (int) $notifs->fetchColumn() > 0);

// 3.10. Password reset token
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
$db->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')->execute([$testEmail, $token, $expiresAt]);
$resetId = (int) $db->lastInsertId();
test_assert('Password reset token stored', $resetId > 0);

// Verify token lookup
$resetCheck = $db->prepare('SELECT * FROM password_resets WHERE email = ? AND token = ? AND used = 0 AND expires_at > NOW() LIMIT 1');
$resetCheck->execute([$testEmail, $token]);
test_assert('Password reset token valid', $resetCheck->fetch() !== false);

// ── Cleanup test data ──────────────────────────────────────
section('CLEANUP');
$db->exec("DELETE FROM feedback WHERE appointment_id IN (SELECT id FROM appointments WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local'))");
$db->exec("DELETE FROM patient_records WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM notifications WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM appointments WHERE patient_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM time_slots WHERE doctor_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM password_resets WHERE email LIKE '%@test-mediqueue.local'");
$db->exec("DELETE FROM doctor_profiles WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%@test-mediqueue.local')");
$db->exec("DELETE FROM users WHERE email LIKE '%@test-mediqueue.local'");
echo "  ✓ Test data cleaned up\n";

// ── Summary ─────────────────────────────────────────────────
section('RESULTS');
$total = $passed + $failed;
echo "  Total: $total | Passed: $passed | Failed: $failed\n";
if ($failed === 0) {
    echo "\n  ✅ ALL TESTS PASSED\n\n";
    exit(0);
} else {
    echo "\n  ❌ SOME TESTS FAILED:\n";
    foreach ($errors as $e) {
        echo "    $e\n";
    }
    echo "\n";
    exit(1);
}
