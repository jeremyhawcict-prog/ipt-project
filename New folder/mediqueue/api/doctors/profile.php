<?php
/**
 * MediQueue — Doctor Profile API
 * GET  ?id=   → return full doctor profile with ratings
 * POST (admin/staff) → create or update doctor_profiles row
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// ================================================================
// GET — Fetch a single doctor's full profile
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        jsonResponse(false, 'Doctor ID is required.', null, 400);
    }

    $sql = "SELECT
                u.id,
                u.full_name,
                u.email,
                u.phone,
                u.profile_photo,
                u.created_at AS member_since,
                dp.id AS profile_id,
                dp.specialization,
                dp.bio,
                dp.years_experience,
                dp.clinic_address,
                dp.consultation_fee,
                dp.available_days,
                dp.consultation_duration,
                COALESCE(r.avg_rating, 0) AS avg_rating,
                COALESCE(r.total_reviews, 0) AS total_reviews
            FROM users u
            LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
            LEFT JOIN (
                SELECT doctor_id,
                       ROUND(AVG(rating), 1) AS avg_rating,
                       COUNT(*) AS total_reviews
                FROM feedback
                GROUP BY doctor_id
            ) r ON r.doctor_id = u.id
            WHERE u.id = :id AND u.role = 'doctor' AND u.is_active = 1
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $doctor = $stmt->fetch();

    if (!$doctor) {
        jsonResponse(false, 'Doctor not found.', null, 404);
    }

    // Format fields
    $doctor['available_days']    = json_decode($doctor['available_days'], true) ?: [];
    $doctor['consultation_fee']  = number_format((float) $doctor['consultation_fee'], 2);
    $doctor['avg_rating']        = (float) $doctor['avg_rating'];
    $doctor['total_reviews']     = (int) $doctor['total_reviews'];
    $doctor['member_since']      = formatDate($doctor['member_since']);

    // Fetch recent feedback
    $fbStmt = $pdo->prepare(
        "SELECT f.rating, f.comments, f.created_at, u.full_name AS patient_name
         FROM feedback f
         JOIN users u ON u.id = f.patient_id
         WHERE f.doctor_id = :did
         ORDER BY f.created_at DESC
         LIMIT 5"
    );
    $fbStmt->execute([':did' => $id]);
    $doctor['recent_reviews'] = $fbStmt->fetchAll();

    foreach ($doctor['recent_reviews'] as &$rev) {
        $rev['created_at'] = formatDate($rev['created_at']);
    }
    unset($rev);

    jsonResponse(true, 'Doctor profile retrieved.', $doctor);
}

// ================================================================
// POST — Create or update doctor_profiles (admin/staff/doctor)
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireLogin();
    requireRole(['admin', 'staff', 'doctor']);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        jsonResponse(false, 'Invalid request body.', null, 400);
    }

    $userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
    if ($userId <= 0 && $_SESSION['user_role'] === 'doctor') {
        $userId = $_SESSION['user_id'];
    } elseif ($userId <= 0) {
        jsonResponse(false, 'user_id is required.', null, 422);
    }

    if ($_SESSION['user_role'] === 'doctor' && $userId !== $_SESSION['user_id']) {
        jsonResponse(false, 'You can only update your own profile.', null, 403);
    }

    // Verify the user exists and is a doctor
    $userStmt = $pdo->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute([':id' => $userId]);
    $user = $userStmt->fetch();

    if (!$user || $user['role'] !== 'doctor') {
        jsonResponse(false, 'User not found or is not a doctor.', null, 404);
    }

    // Prepare fields
    $specialization      = isset($input['specialization']) ? sanitize($input['specialization']) : null;
    $bio                 = isset($input['bio']) ? sanitize($input['bio']) : null;
    $yearsExperience     = isset($input['years_experience']) ? (int) $input['years_experience'] : 0;
    $clinicAddress       = isset($input['clinic_address']) ? sanitize($input['clinic_address']) : null;
    $consultationFee     = isset($input['consultation_fee']) ? (float) $input['consultation_fee'] : 0.00;
    $availableDays       = isset($input['available_days']) ? json_encode($input['available_days']) : '[]';
    $consultationDuration = isset($input['consultation_duration']) ? (int) $input['consultation_duration'] : 30;

    // Check if profile already exists
    $existsStmt = $pdo->prepare('SELECT id FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
    $existsStmt->execute([':uid' => $userId]);
    $existing = $existsStmt->fetch();

    if ($existing) {
        // Update
        $sql = "UPDATE doctor_profiles SET
                    specialization = :spec,
                    bio = :bio,
                    years_experience = :yrs,
                    clinic_address = :addr,
                    consultation_fee = :fee,
                    available_days = :days,
                    consultation_duration = :dur,
                    updated_at = NOW()
                WHERE user_id = :uid";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':spec' => $specialization,
            ':bio'  => $bio,
            ':yrs'  => $yearsExperience,
            ':addr' => $clinicAddress,
            ':fee'  => $consultationFee,
            ':days' => $availableDays,
            ':dur'  => $consultationDuration,
            ':uid'  => $userId,
        ]);

        jsonResponse(true, 'Doctor profile updated successfully.');
    } else {
        // Insert
        $sql = "INSERT INTO doctor_profiles
                    (user_id, specialization, bio, years_experience, clinic_address,
                     consultation_fee, available_days, consultation_duration, updated_at)
                VALUES
                    (:uid, :spec, :bio, :yrs, :addr, :fee, :days, :dur, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':uid'  => $userId,
            ':spec' => $specialization,
            ':bio'  => $bio,
            ':yrs'  => $yearsExperience,
            ':addr' => $clinicAddress,
            ':fee'  => $consultationFee,
            ':days' => $availableDays,
            ':dur'  => $consultationDuration,
        ]);

        jsonResponse(true, 'Doctor profile created successfully.');
    }
}

// Any other method
jsonResponse(false, 'Method not allowed.', null, 405);
?>
