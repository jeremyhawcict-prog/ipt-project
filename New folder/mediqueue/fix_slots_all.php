<?php
/**
 * Universal Slot Generator (Force mode)
 * Instantly generates a full 30-day schedule for EVERY doctor in the clinic.
 */
require_once __DIR__ . '/includes/config.php';

echo "<div style='font-family:sans-serif; text-align:center; padding: 50px;'>";
echo "<h1 style='color:#3D6A8A;'>🩺 Universal Slot Generator</h1>";

try {
    $startHour = 9;
    $endHour = 17;
    $durationMinutes = 30;
    $breakStart = 12;
    $breakEnd = 13;

    $fromDate = date('Y-m-d');
    $toDate = date('Y-m-d', strtotime('+30 days'));

    echo "<p>Generating slots from <strong>$fromDate</strong> to <strong>$toDate</strong> (30 days) for ALL Doctors.</p>";
    echo "<hr style='max-width:600px; margin: 30px auto; border:none; border-top:1px solid #e2e8f0;'>";

    // 1. Get all active doctors
    $docStmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'doctor' AND is_active = 1");
    $doctors = $docStmt->fetchAll();

    if(empty($doctors)) {
        echo "<h3 style='color:red;'>No active doctors found in the system!</h3>";
        exit;
    }

    $insertSql = "INSERT IGNORE INTO time_slots (doctor_id, slot_date, start_time, end_time, is_available, created_at)
                  VALUES (:did, :sdate, :stime, :etime, 1, NOW())";
    $insertStmt = $pdo->prepare($insertSql);

    $totalGlobalSlots = 0;

    // Loop every doctor
    foreach($doctors as $doc) {
        $doctorId = $doc['id'];
        $docName = htmlspecialchars($doc['full_name']);
        
        // Get their specific available days
        $profStmt = $pdo->prepare('SELECT available_days FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
        $profStmt->execute([':uid' => $doctorId]);
        $profile = $profStmt->fetch();

        $availableDays = [];
        if ($profile && $profile['available_days']) {
            $availableDays = json_decode($profile['available_days'], true) ?: [];
        }

        $slotsCreated = 0;
        $daysProcessed = 0;

        $currentDate = new DateTime($fromDate);
        $endDate     = new DateTime($toDate);
        $endDate->modify('+1 day');

        $pdo->beginTransaction();

        while ($currentDate < $endDate) {
            $dayName = $currentDate->format('l');
            $dateStr = $currentDate->format('Y-m-d');

            if (!empty($availableDays) && !in_array($dayName, $availableDays, true)) {
                $currentDate->modify('+1 day');
                continue;
            }

            $daysProcessed++;
            $slotMinutes = $startHour * 60;
            $endMinutes  = $endHour * 60;

            while ($slotMinutes + $durationMinutes <= $endMinutes) {
                $slotStartHour = floor($slotMinutes / 60);
                $slotStartMin  = $slotMinutes % 60;
                $slotEndMinutes = $slotMinutes + $durationMinutes;
                $slotEndHour    = floor($slotEndMinutes / 60);
                $slotEndMin     = $slotEndMinutes % 60;

                if ($slotStartHour >= $breakStart && $slotStartHour < $breakEnd) {
                    $slotMinutes = $breakEnd * 60;
                    continue;
                }

                $startTime = sprintf('%02d:%02d:00', $slotStartHour, $slotStartMin);
                $endTime   = sprintf('%02d:%02d:00', $slotEndHour, $slotEndMin);

                $insertStmt->execute([
                    ':did'   => $doctorId,
                    ':sdate' => $dateStr,
                    ':stime' => $startTime,
                    ':etime' => $endTime,
                ]);

                if ($insertStmt->rowCount() > 0) {
                    $slotsCreated++;
                }
                $slotMinutes = $slotEndMinutes;
            }
            $currentDate->modify('+1 day');
        }

        $pdo->commit();
        $totalGlobalSlots += $slotsCreated;
        
        echo "<div style='text-align:left; max-width:600px; margin: 15px auto; background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #16a34a;'>";
        echo "<h4 style='color:#16a34a; margin-top:0;'>✅ Dr. $docName</h4>";
        echo "<p style='margin-bottom:0;'>Successfully generated <strong>$slotsCreated</strong> slots over exactly $daysProcessed working days.</p>";
        echo "</div>";
    }

    echo "<h2 style='color:#16a34a; margin-top: 40px;'>🎉 All Done!</h2>";
    echo "<p style='font-size: 18px;'>A total of <strong>$totalGlobalSlots</strong> slots were instantly pushed to your live database.</p>";
    echo "<a href='pages/patient/book-appointment.php' style='display:inline-block; margin-top: 20px; padding: 12px 24px; background: #3D6A8A; color: white; text-decoration: none; border-radius: 6px; font-weight:bold;'>Go Book an Appointment</a>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "<h2 style='color:red;'>❌ DATABASE ERROR</h2>";
    echo "<p>Something blocked the slots. Exact error message: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";
?>
