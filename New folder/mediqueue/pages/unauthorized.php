<?php
/**
 * MediQueue — Unauthorized / Access Denied
 */
$pageTitle = 'Access Denied';
require_once __DIR__ . '/../includes/header.php';

// Determine the user's correct dashboard link
$dashboardLink = BASE_URL . 'pages/login.php';
$dashboardLabel = 'Login';
$userRole = 'Guest';

if (isLoggedIn()) {
    $userRole = ucfirst($_SESSION['user_role'] ?? 'User');
    $redirect = getRedirectByRole();
    $dashboardLink = BASE_URL . 'pages/' . $redirect;
    $dashboardLabel = $userRole . ' Dashboard';
}
?>

<section class="error-page fade-in">
    <div class="container">
        <div class="error-page-inner">

            <!-- Decorative Background Shapes -->
            <div class="error-deco error-deco-1" style="background: radial-gradient(circle, rgba(239,68,68,.1) 0%, transparent 70%);"></div>
            <div class="error-deco error-deco-2" style="background: radial-gradient(circle, rgba(245,158,11,.08) 0%, transparent 70%);"></div>

            <!-- Shield Icon -->
            <div class="error-icon-wrap" style="background: linear-gradient(135deg, rgba(239,68,68,.1), rgba(239,68,68,.05));">
                <i class="fa-solid fa-shield-halved" style="color: var(--clr-danger);"></i>
            </div>

            <!-- Title -->
            <h1 class="error-code" style="font-size: 5rem; background: linear-gradient(135deg, var(--clr-danger), #DC2626, var(--clr-accent)); -webkit-background-clip: text; background-clip: text;">
                403
            </h1>

            <h2 class="error-title">Access Denied</h2>
            <p class="error-message">
                You don't have permission to view this page.
                <?php if (isLoggedIn()): ?>
                    Your current role is <strong style="color: var(--clr-primary);"><?php echo $userRole; ?></strong>.
                <?php else: ?>
                    Please log in to continue.
                <?php endif; ?>
            </p>

            <!-- Action Buttons -->
            <div class="error-actions">
                <a href="<?php echo htmlspecialchars($dashboardLink); ?>" class="btn btn-primary btn-lg" id="btn-go-dashboard">
                    <i class="fa-solid fa-gauge-high"></i> Go to <?php echo htmlspecialchars($dashboardLabel); ?>
                </a>
                <button type="button" class="btn btn-outline btn-lg" id="btn-go-back-unauth" onclick="history.back()">
                    <i class="fa-solid fa-arrow-left"></i> Go Back
                </button>
            </div>

        </div>
    </div>
</section>

<!-- Reuse the same styles from 404.php (already in global scope via <style> scoping) -->
<style>
.error-page {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 60vh;
    padding: var(--sp-16) 0;
}
.error-page-inner {
    text-align: center;
    position: relative;
    max-width: 560px;
    margin: 0 auto;
}
.error-deco {
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
    z-index: 0;
}
.error-deco-1 {
    width: 260px; height: 260px;
    top: -80px; left: -100px;
    animation: floatBlob 6s ease-in-out infinite;
}
.error-deco-2 {
    width: 180px; height: 180px;
    bottom: -40px; right: -60px;
    animation: floatBlob 5s ease-in-out infinite reverse;
}
@keyframes floatBlob {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-15px) scale(1.05); }
}
.error-code {
    font-family: var(--font-heading);
    font-weight: 800;
    line-height: 1;
    -webkit-text-fill-color: transparent;
    margin-bottom: var(--sp-4);
    position: relative; z-index: 1;
    letter-spacing: -2px;
    animation: fadeInUp 0.6s var(--ease-out);
}
.error-icon-wrap {
    display: inline-flex;
    align-items: center; justify-content: center;
    width: 80px; height: 80px;
    border-radius: var(--radius-full);
    margin-bottom: var(--sp-6);
    position: relative; z-index: 1;
    animation: fadeInUp 0.7s var(--ease-out);
}
.error-icon-wrap i { font-size: 2rem; }
.error-title {
    font-family: var(--font-heading);
    font-size: var(--fs-2xl);
    color: var(--clr-text);
    margin-bottom: var(--sp-3);
    position: relative; z-index: 1;
    animation: fadeInUp 0.8s var(--ease-out);
}
.error-message {
    color: var(--clr-muted);
    font-size: var(--fs-base);
    line-height: 1.7;
    max-width: 440px;
    margin: 0 auto var(--sp-8);
    position: relative; z-index: 1;
    animation: fadeInUp 0.9s var(--ease-out);
}
.error-actions {
    display: flex;
    align-items: center; justify-content: center;
    gap: var(--sp-4); flex-wrap: wrap;
    position: relative; z-index: 1;
    animation: fadeInUp 1s var(--ease-out);
}
@media (max-width: 480px) {
    .error-code { font-size: 4rem !important; }
    .error-actions { flex-direction: column; }
    .error-actions .btn { width: 100%; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
