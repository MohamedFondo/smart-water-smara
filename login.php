<?php
/**
 * SMART WATER SMARA — login.php (PHASE 5 · 17/17, réhabillage)
 * Logique POST : identique aux règles validées en PHASE 4
 * (CSRF, anti brute-force partagé, erreur générique + coût
 * constant, compte désactivé, redirect_after_login anti
 * open-redirect). Habillage : squelette + auth.css.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $deja = current_user();
if ($deja !== null) {
    header('Location: ' . dashboard_url_for($deja['role']));
    exit;
}

 $errors = [];
 $oldPhone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $oldPhone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($oldPhone === '') {
        $errors[] = 'Le numéro de téléphone est obligatoire.';
    } elseif (!phone_valid($oldPhone)) {
        $errors[] = 'Le numéro de téléphone est invalide (8 à 15 chiffres).';
    }
    if ($password === '') {
        $errors[] = 'Le mot de passe est obligatoire.';
    }

    if ($errors === []) {
        if (login_blocked($oldPhone)) {
            $errors[] = 'Trop de tentatives échouées : la connexion est temporairement bloquée. Patientez environ '
                      . LOGIN_LOCK_MINUTES . ' minutes.';
        } else {
            $user = find_user_by_phone($oldPhone);

            if ($user === null) {
                static $dummy = null;
                $dummy ??= password_hash('comparaison-constante', PASSWORD_DEFAULT);
                password_verify($password, $dummy);
                record_login_attempt($oldPhone);
                $errors[] = 'Identifiants incorrects.';
            } elseif (!password_verify($password, $user['password'])) {
                record_login_attempt($oldPhone);
                $errors[] = 'Identifiants incorrects.';
            } elseif ($user['status'] !== USER_ACTIVE) {
                $errors[] = "Ce compte est désactivé. Contactez l'administration.";
            } else {
                clear_login_attempts($oldPhone);
                login_user($user);
                log_activity((int)$user['id'], 'login', 'Connexion réussie (rôle ' . $user['role'] . ').');

                $target = $_SESSION['redirect_after_login'] ?? '';
                unset($_SESSION['redirect_after_login']);
                if (!is_string($target) || $target === '' || !str_starts_with($target, BASE_URL)) {
                    $target = dashboard_url_for($user['role']);
                }
                redirect_with_message($target, 'success', 'Connexion réussie. Bienvenue, ' . $user['full_name'] . ' !');
            }
        }
    }
}

 $page_css   = ['auth'];
 $page_js    = [];
 $body_class = 'auth-body';
 $page_title = 'Connexion';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo"><i class="fa-solid fa-droplet"></i></div>
        <h1 class="auth-title">Connexion</h1>
        <p class="auth-subtitle">Accédez à votre espace Smart Water Smara</p>

        <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label sws-required" for="phone">Numéro de téléphone</label>
                <div class="input-group">
                    <span class="input-group-text auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?= e($oldPhone) ?>" required data-phone
                           placeholder="Ex. 0610000001" autocomplete="tel">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label sws-required" for="password">Mot de passe</label>
                <div class="auth-password-wrap">
                    <input type="password" class="form-control" id="password" name="password"
                           required autocomplete="current-password">
                    <button type="button" class="auth-toggle-password" aria-label="Afficher ou masquer le mot de passe">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 mt-2">
                <i class="fa-solid fa-right-to-bracket me-1"></i>Se connecter
            </button>
        </form>

        <div class="auth-footer-link">
            <a href="<?= e(BASE_URL) ?>/forgot-password.php">Mot de passe oublié ?</a><br>
            Pas encore de compte ? <a href="<?= e(BASE_URL) ?>/register.php">Créer un compte</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>