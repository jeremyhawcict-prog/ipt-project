<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

echo "<h1>MediQueue Login Debugger</h1>";
echo "<pre style='max-width:900px;word-wrap:break-word;white-space:pre-wrap'>";

// ── 0. Database connection check ──
echo "=== DATABASE CONNECTION ===\n";
echo "Host: " . DB_HOST . "\n";
echo "DB:   " . DB_NAME . "\n";
echo "User: " . DB_USER . "\n";
try {
    $pdo->query("SELECT 1");
    echo "✅ Database connected successfully.\n\n";
} catch (Exception $e) {
    echo "❌ Database connection FAILED: " . $e->getMessage() . "\n\n";
    exit;
}

// ── 1. Check users table exists and list all users ──
echo "=== ALL USERS IN DATABASE ===\n";
try {
    $allUsers = $pdo->query("SELECT id, full_name, email, role, is_active, LENGTH(password_hash) as hash_len FROM users ORDER BY id")->fetchAll();
    if (empty($allUsers)) {
        echo "❌ No users found. The users table is EMPTY.\n";
        echo "💡 You need to import the seed data from mediqueue_schema.sql via phpMyAdmin.\n\n";
    } else {
        echo sprintf("%-4s %-25s %-35s %-10s %-8s %-8s\n", "ID", "Name", "Email", "Role", "Active", "HashLen");
        echo str_repeat("-", 100) . "\n";
        foreach ($allUsers as $u) {
            echo sprintf("%-4s %-25s %-35s %-10s %-8s %-8s\n",
                $u['id'],
                substr($u['full_name'], 0, 24),
                substr($u['email'], 0, 34),
                $u['role'],
                $u['is_active'] ? 'Yes' : 'NO',
                $u['hash_len']
            );
        }
        echo "\nTotal: " . count($allUsers) . " users\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error querying users table: " . $e->getMessage() . "\n\n";
}

// ── 2. Test login for admin and doctor accounts ──
$testAccounts = [
    ['email' => 'admin@mediqueue.com',        'password' => 'Admin@1234', 'label' => 'Original Admin'],
    ['email' => 'jeremy.admin@mediqueue.com',  'password' => 'Admin@1234', 'label' => 'Jeremy Admin'],
    ['email' => 'ana.reyes@mediqueue.com',     'password' => 'Admin@1234', 'label' => 'Dr. Ana Reyes'],
    ['email' => 'jeremy.doctor@mediqueue.com', 'password' => 'Admin@1234', 'label' => 'Dr. Jeremy Santos'],
];

echo "=== LOGIN TESTS ===\n";
foreach ($testAccounts as $acct) {
    echo "\n--- Testing: {$acct['label']} ({$acct['email']}) ---\n";

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $acct['email']]);
    $user = $stmt->fetch();

    if (!$user) {
        echo "❌ User NOT FOUND in database.\n";
        echo "💡 This account hasn't been inserted yet. Run the INSERT SQL in phpMyAdmin.\n";
        continue;
    }

    echo "✅ User found: {$user['full_name']} (ID: {$user['id']}, Role: {$user['role']})\n";
    echo "   is_active: {$user['is_active']}\n";

    $dbHash = isset($user['password_hash']) ? $user['password_hash'] : '';
    echo "   Hash length: " . strlen($dbHash) . " (should be 60)\n";

    if (strlen($dbHash) < 60) {
        echo "❌ Hash is TRUNCATED! Only " . strlen($dbHash) . " chars. Needs 60.\n";
        $correctHash = password_hash($acct['password'], PASSWORD_DEFAULT);
        echo "💡 FIX SQL: UPDATE users SET password_hash = '$correctHash' WHERE email = '{$acct['email']}';\n";
        continue;
    }

    if (empty($dbHash)) {
        echo "❌ No password_hash column found or it's empty.\n";
        continue;
    }

    $match = password_verify($acct['password'], $dbHash);
    if ($match) {
        echo "✅ Password MATCHES.\n";
        if ((int)$user['is_active'] !== 1) {
            echo "❌ BUT account is DEACTIVATED (is_active = {$user['is_active']}).\n";
            echo "💡 FIX SQL: UPDATE users SET is_active = 1 WHERE email = '{$acct['email']}';\n";
        } else {
            echo "✅ Account is ACTIVE. Login should work!\n";
        }
    } else {
        echo "❌ Password does NOT match.\n";
        $correctHash = password_hash($acct['password'], PASSWORD_DEFAULT);
        echo "💡 FIX SQL: UPDATE users SET password_hash = '$correctHash' WHERE email = '{$acct['email']}';\n";
    }
}

// ── 3. Check rate limiter ──
echo "\n\n=== RATE LIMITER CHECK ===\n";
$rlDir = __DIR__ . '/../../storage/rate_limits';
$rlFile = $rlDir . '/rate_login.json';
if (file_exists($rlFile)) {
    $rlData = json_decode(file_get_contents($rlFile), true);
    if ($rlData) {
        $totalEntries = count($rlData);
        echo "⚠️  Rate limit file exists with $totalEntries IP entries.\n";
        foreach ($rlData as $key => $entry) {
            $count = isset($entry['timestamps']) ? count($entry['timestamps']) : 0;
            echo "   IP hash: " . substr($key, 0, 16) . "... → $count attempts\n";
            if ($count >= 10) {
                echo "   ❌ THIS IP IS RATE-LIMITED! (10+ attempts in window)\n";
            }
        }
        echo "💡 To clear rate limits, delete the file: storage/rate_limits/rate_login.json\n";
        echo "💡 Or run: unlink('$rlFile');\n";
    }
} else {
    echo "✅ No rate limit file found. Not rate-limited.\n";
}

// ── 4. Check audit_logs table exists ──
echo "\n=== AUDIT LOGS TABLE CHECK ===\n";
try {
    $pdo->query("SELECT 1 FROM audit_logs LIMIT 1");
    echo "✅ audit_logs table exists.\n";
} catch (Exception $e) {
    echo "⚠️  audit_logs table missing: " . $e->getMessage() . "\n";
    echo "   (This won't block login — it's wrapped in try-catch now.)\n";
}

// ── 5. Session check ──
echo "\n=== SESSION CHECK ===\n";
echo "Session status: " . session_status() . " (2 = active)\n";
echo "Session ID: " . session_id() . "\n";
echo "Session save path: " . session_save_path() . "\n";
$testKey = 'debug_test_' . time();
$_SESSION[$testKey] = 'works';
if ($_SESSION[$testKey] === 'works') {
    echo "✅ Session read/write works.\n";
} else {
    echo "❌ Session NOT working! Login will fail.\n";
}
unset($_SESSION[$testKey]);

// ── 6. Quick fix: regenerate all hashes ──
echo "\n\n=== QUICK FIX: COPY-PASTE SQL TO RESET ALL PASSWORDS ===\n";
$freshHash = password_hash('Admin@1234', PASSWORD_DEFAULT);
echo "-- Run this in phpMyAdmin to reset ALL seed accounts to 'Admin@1234':\n";
echo "UPDATE users SET password_hash = '$freshHash' WHERE id IN (1,2,3,4,5,6,7,8,9,10,11);\n";

echo "\n\n=== QUICK FIX: CLEAR RATE LIMITS ===\n";
if (file_exists($rlFile)) {
    if (isset($_GET['clear_rate_limit']) && $_GET['clear_rate_limit'] === '1') {
        unlink($rlFile);
        echo "✅ Rate limit file deleted!\n";
    } else {
        echo "Add ?clear_rate_limit=1 to this URL to clear rate limits.\n";
    }
} else {
    echo "No rate limits to clear.\n";
}

echo "\n</pre>";
?>
