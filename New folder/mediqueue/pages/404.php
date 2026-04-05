<?php
/**
 * MediQueue — 404 Page Not Found
 */
$pageTitle = 'Page Not Found';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="error-page fade-in">
    <div class="container">
        <div class="error-page-inner">

            <!-- Decorative Background Shapes -->
            <div class="error-deco error-deco-1"></div>
            <div class="error-deco error-deco-2"></div>

            <!-- Large 404 Number -->
            <h1 class="error-code" id="error-code">404</h1>

            <!-- Icon -->
            <div class="error-icon-wrap">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>

            <!-- Message -->
            <h2 class="error-title">Oops! This page doesn't exist.</h2>
            <p class="error-message">
                The page you're looking for might have been removed, had its name changed,
                or is temporarily unavailable.
            </p>

            <!-- Action Buttons -->
            <div class="error-actions">
                <a href="<?php echo BASE_URL; ?>pages/index.php" class="btn btn-primary btn-lg" id="btn-go-home">
                    <i class="fa-solid fa-house"></i> Go to Homepage
                </a>
                <button type="button" class="btn btn-outline btn-lg" id="btn-go-back" onclick="history.back()">
                    <i class="fa-solid fa-arrow-left"></i> Go Back
                </button>
            </div>

        </div>
    </div>
</section>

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

/* Decorative blobs */
.error-deco {
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
    z-index: 0;
}
.error-deco-1 {
    width: 260px;
    height: 260px;
    background: radial-gradient(circle, rgba(13,148,136,.1) 0%, transparent 70%);
    top: -80px; left: -100px;
    animation: floatBlob 6s ease-in-out infinite;
}
.error-deco-2 {
    width: 180px;
    height: 180px;
    background: radial-gradient(circle, rgba(245,158,11,.08) 0%, transparent 70%);
    bottom: -40px; right: -60px;
    animation: floatBlob 5s ease-in-out infinite reverse;
}
@keyframes floatBlob {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-15px) scale(1.05); }
}

/* 404 Number */
.error-code {
    font-family: var(--font-heading);
    font-size: 10rem;
    font-weight: 800;
    line-height: 1;
    background: linear-gradient(135deg, var(--clr-primary), var(--clr-primary-dark), var(--clr-accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: var(--sp-4);
    position: relative;
    z-index: 1;
    letter-spacing: -4px;
    animation: fadeInUp 0.6s var(--ease-out);
}

/* Icon */
.error-icon-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 80px;
    height: 80px;
    border-radius: var(--radius-full);
    background: linear-gradient(135deg, rgba(13,148,136,.1), rgba(13,148,136,.05));
    margin-bottom: var(--sp-6);
    position: relative;
    z-index: 1;
    animation: fadeInUp 0.7s var(--ease-out);
}
.error-icon-wrap i {
    font-size: 2rem;
    color: var(--clr-primary);
}

/* Title & message */
.error-title {
    font-family: var(--font-heading);
    font-size: var(--fs-2xl);
    color: var(--clr-text);
    margin-bottom: var(--sp-3);
    position: relative;
    z-index: 1;
    animation: fadeInUp 0.8s var(--ease-out);
}
.error-message {
    color: var(--clr-muted);
    font-size: var(--fs-base);
    line-height: 1.7;
    max-width: 440px;
    margin: 0 auto var(--sp-8);
    position: relative;
    z-index: 1;
    animation: fadeInUp 0.9s var(--ease-out);
}

/* Buttons */
.error-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--sp-4);
    flex-wrap: wrap;
    position: relative;
    z-index: 1;
    animation: fadeInUp 1s var(--ease-out);
}

@media (max-width: 480px) {
    .error-code {
        font-size: 6rem;
    }
    .error-actions {
        flex-direction: column;
    }
    .error-actions .btn {
        width: 100%;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
