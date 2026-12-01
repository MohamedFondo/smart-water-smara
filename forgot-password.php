<?php
/**
 * SMART WATER SMARA — forgot-password.php (PHASE 5 · 17/17)
 * Logique : identique à la PHASE 4 — jeton 64 hex, stocké HASHÉ
 * (sha256) avec expiration 1 h, tokens précédents invalidés,
 * message générique anti-énumération. En LOCAL (pas de serveur
 * mail), le lien est affiché à l'écran uniquement si le numéro
 * correspond à un compte — en production : envoi email/SMS.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $deja = current_user();
if ($deja !== null) {
    header('Location: ' . dashboard_url_for($deja['role']));
    exit;
}

 $messageGenere = false;
 $devLink       = '';
 $errors        = [];
 $oldPhone      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $oldPhone = trim((string)($_POST['phone'] ?? ''));
    if ($oldPhone === '') {
        $errors[] = 'Le numéro de téléphone est obligatoire.';
    } elseif (!phone_valid($oldPhone)) {
        $errors[] = 'Le numéro de téléphone est invalide (8 à 15 chiffres).';
    }

    if ($errors === []) {
        $user = find_user_by_phone($oldPhone);
        if ($user !== null) {
            $token    = bin2hex(random_bytes(32));
            $tokHash  = hash('sha256', $token);
            $expires  = date('Y-m-d H:i:s', time() + 3600);

            db()->prepare('DELETE FROM password_resets WHERE user_id = :u AND used_at IS NULL')
               ->execute([':u' => (int)$user['id']]);
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:u, :h, :e)')
               ->execute([':u' => (int)$user['id'], ':h' => $tokHash, ':e' => $expires]);

            log_activity((int)$user['id'], 'password_reset_requested', 'Demande de réinitialisation du mot de passe.');
            $devLink = BASE_URL . '/reset-password.php?token=' . $token;
        }
        /* Message identique dans les deux cas (anti-énumération). */
        $messageGenere = true;
    }
}

 $page_css   = ['auth'];
 $body_class = 'auth-body';
 $page_title = 'Mot de passe oublié';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo"><i class="fa-solid fa-key"></i></div>
        <h1 class="auth-title">Mot de passe oublié ?</h1>
        <p class="auth-subtitle">Indiquez votre numéro pour générer un lien de réinitialisation</p>

        <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ($messageGenere): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check me-1"></i>
            Si ce numéro correspond à un compte, un lien de réinitialisation valable <strong>1 heure</strong> a été généré.
        </div>
        <?php if ($devLink !== ''): ?>
        <div class="alert alert-info">
            <strong>Mode local (démonstration)</strong> — en production, ce lien serait envoyé par email/SMS :<br>
            <a href="<?= e($devLink) ?>" class="word-break-all"><?= e($devLink) ?></a>
        </div>
        <?php endif; ?>
        <div class="auth-footer-link"><a href="<?= e(BASE_URL) ?>/login.php">Retour à la connexion</a></div>
        <?php else: ?>
        <form method="post" action="" data-validate novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label sws-required" for="phone">Numéro de téléphone</label>
                <div class="input-group">
                    <span class="input-group-text auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?= e($oldPhone) ?>" required data-phone>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 mt-2">
                <i class="fa-solid fa-paper-plane me-1"></i>Générer le lien
            </button>
        </form>
        <div class="auth-footer-link">
            <a href="<?= e(BASE_URL) ?>/login.php">Retour à la connexion</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>