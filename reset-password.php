<?php
/**
 * SMART WATER SMARA — reset-password.php (PHASE 5 · 17/17)
 * Logique : identique à la PHASE 4 — jeton comparé HASHÉ, usage
 * unique (used_at), expiration vérifiée en SQL, invalidation de
 * tous les jetons restants, notification + journal.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $deja = current_user();
if ($deja !== null) {
    header('Location: ' . dashboard_url_for($deja['role']));
    exit;
}

 $token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
 $errors = [];

/* Jeton syntaxiquement valide ? */
if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
    redirect_with_message(BASE_URL . '/forgot-password.php', 'danger', 'Lien de réinitialisation invalide.');
}

/* Jeton valide, non utilisé, non expiré ? */
 $prStmt = db()->prepare(
    'SELECT pr.id, pr.user_id, u.full_name
     FROM password_resets pr
     JOIN users u ON u.id = pr.user_id
     WHERE pr.token_hash = :h AND pr.used_at IS NULL AND pr.expires_at > NOW()
     LIMIT 1'
);
 $prStmt->execute([':h' => hash('sha256', $token)]);
 $reset = $prStmt->fetch(PDO::FETCH_ASSOC);

if ($reset === false) {
    redirect_with_message(BASE_URL . '/forgot-password.php', 'danger',
        'Ce lien est invalide, déjà utilisé ou expiré. Générez un nouveau lien.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $password        = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if ($errors === []) {
        db()->prepare('UPDATE users SET password = :hash WHERE id = :uid')
           ->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':uid' => (int)$reset['user_id']]);
        db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
           ->execute([':uid' => (int)$reset['user_id']]);

        notify((int)$reset['user_id'], 'Mot de passe modifié', 'Votre mot de passe vient d\'être modifié. Si ce n\'était pas vous, contactez immédiatement l\'administration.');
        log_activity((int)$reset['user_id'], 'password_reset_completed', 'Réinitialisation du mot de passe via un jeton valide.');

        redirect_with_message(BASE_URL . '/login.php', 'success',
            'Mot de passe modifié avec succès. Connectez-vous avec votre nouveau mot de passe.');
    }
}

 $page_css   = ['auth'];
 $page_js    = ['validation'];
 $body_class = 'auth-body';
 $page_title = 'Nouveau mot de passe';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo"><i class="fa-solid fa-shield-halved"></i></div>
        <h1 class="auth-title">Nouveau mot de passe</h1>
        <p class="auth-subtitle">Choisissez un mot de passe robuste, <?= e($reset['full_name']) ?></p>

        <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" action="" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="mb-2">
                <label class="form-label sws-required" for="regpass">Nouveau mot de passe</label>
                <div class="auth-password-wrap">
                    <input type="password" class="form-control" id="regpass" name="password"
                           required minlength="<?= (int)PASSWORD_MIN_LENGTH ?>" autocomplete="new-password"
                           data-strength="#jauge" data-strength-label="#jaugeLabel">
                    <button type="button" class="auth-toggle-password" aria-label="Afficher ou masquer le mot de passe">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
                <div class="auth-strength" id="jauge"><span></span><span></span><span></span><span></span></div>
                <div class="auth-strength-label" id="jaugeLabel"></div>
            </div>
            <div class="mb-3">
                <label class="form-label sws-required" for="password_confirm">Confirmation</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                       required data-match="#regpass" autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary w-100 mt-2">
                <i class="fa-solid fa-check me-1"></i>Enregistrer le nouveau mot de passe
            </button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>