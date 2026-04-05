<?php
/**
 * MediQueue — Email Verification Page
 * Handles GET ?token=<verification_token>
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Verify Email';
$status  = 'error';
$message = 'Invalid or missing verification token.';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (!empty($token) && preg_match('/^[a-f0-9]{64}$/i', $token)) {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email_verified_at FROM users WHERE email_verification_token = :token LIMIT 1'
    );
    $stmt->execute([':token' => $token]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['email_verified_at']) {
            $status  = 'info';
            $message = 'Your email has already been verified. You can log in.';
        } else {
            $update = $pdo->prepare(
                'UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL WHERE id = :id'
            );
            $update->execute([':id' => $user['id']]);
            $status  = 'success';
            $message = 'Your email has been verified successfully! You can now enjoy full access to MediQueue.';
        }
    } else {
        $message = 'Invalid or expired verification token.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding:80px 20px">
  <div class="container" style="max-width:500px">
    <div class="card text-center p-8 border-0 shadow-sm" style="border-radius:12px">
      <?php if ($status === 'success'): ?>
        <div class="avatar avatar-lg bg-success text-white mx-auto mb-4" style="font-size:32px"><i class="fa-solid fa-circle-check"></i></div>
        <h2>Email Verified!</h2>
      <?php elseif ($status === 'info'): ?>
        <div class="avatar avatar-lg bg-info text-white mx-auto mb-4" style="font-size:32px"><i class="fa-solid fa-circle-info"></i></div>
        <h2>Already Verified</h2>
      <?php else: ?>
        <div class="avatar avatar-lg bg-danger text-white mx-auto mb-4" style="font-size:32px"><i class="fa-solid fa-circle-xmark"></i></div>
        <h2>Verification Failed</h2>
      <?php endif; ?>

      <p class="text-muted mt-2 mb-6"><?php echo htmlspecialchars($message); ?></p>

      <?php if (isLoggedIn()): ?>
        <a href="<?php echo BASE_URL . 'pages/' . getRedirectByRole(); ?>" class="btn btn-primary">Go to Dashboard</a>
      <?php else: ?>
        <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-primary">Log In</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
