<?php
/**
 * SMART WATER SMARA — register.php (PHASE 5 · 17/17, réhabillage)
 * Règles métier : identiques à la PHASE 4 / à l'API (rôles
 * client|owner uniquement, téléphone unique, email facultatif
 * unique, quartier obligatoire + actif pour un client, 8
 * caractères mini, password_hash, notifications, journal).
 * Habillage : squelette + auth.css + validation.js (jauge).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $deja = current_user();
if ($deja !== null) {
    header('Location: ' . dashboard_url_for($deja['role']));
    exit;
}

 $errors = [];
 $old = ['role' => 'client', 'full_name' => '', 'phone' => '', 'email' => '', 'address' => '', 'neighborhood_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach (array_keys($old) as $key) {
        $old[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $password        = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    $role = $old['role'];
    if (!in_array($role, [ROLE_CLIENT, ROLE_OWNER], true)) {
        $errors[] = "Type de compte invalide : seuls « client » et « owner » sont acceptés.";
    }
    if ($old['full_name'] === '') {
        $errors[] = 'Le nom complet est obligatoire.';
    } elseif (mb_strlen($old['full_name']) > 150) {
        $errors[] = 'Le nom complet ne peut pas dépasser 150 caractères.';
    }
    if ($old['phone'] === '') {
        $errors[] = 'Le numéro de téléphone est obligatoire.';
    } elseif (!phone_valid($old['phone'])) {
        $errors[] = 'Le numéro de téléphone est invalide (8 à 15 chiffres).';
    } elseif (find_user_by_phone($old['phone']) !== null) {
        $errors[] = 'Ce numéro de téléphone est déjà utilisé.';
    }
    if ($old['email'] !== '') {
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'adresse email est invalide.";
        } else {
            $stmtEmail = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :e');
            $stmtEmail->execute([':e' => $old['email']]);
            if ((int)$stmtEmail->fetchColumn() > 0) {
                $errors[] = 'Cette adresse email est déjà utilisée.';
            }
        }
    }
    if ($old['address'] === '') {
        $errors[] = "L'adresse est obligatoire.";
    } elseif (mb_strlen($old['address']) > 255) {
        $errors[] = "L'adresse ne peut pas dépasser 255 caractères.";
    }

    $neighborhoodId = null;
    if ($old['neighborhood_id'] !== '') {
        $neighborhoodId = (int)$old['neighborhood_id'];
        $activeIds = array_map('intval', array_column(active_neighborhoods(), 'id'));
        if (!in_array($neighborhoodId, $activeIds, true)) {
            $errors[] = "Le quartier choisi n'est pas valide (inactif ou inexistant).";
            $neighborhoodId = null;
        }
    } elseif ($role === ROLE_CLIENT) {
        $errors[] = 'Le quartier est obligatoire pour un compte client.';
    }

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if ($errors === []) {
        $approvalStatus = ($role === ROLE_CLIENT) ? APPROVAL_APPROVED : APPROVAL_PENDING;
        try {
            $stmt = db()->prepare(
                'INSERT INTO users
                   (full_name, phone, email, password, role, address, neighborhood_id, status, approval_status)
                 VALUES
                   (:name, :phone, :email, :hash, :role, :address, :neighborhood, :status, :approval)'
            );
            $stmt->execute([
                ':name'         => $old['full_name'],
                ':phone'        => $old['phone'],
                ':email'        => ($old['email'] !== '') ? $old['email'] : null,
                ':hash'         => password_hash($password, PASSWORD_DEFAULT),
                ':role'         => $role,
                ':address'      => $old['address'],
                ':neighborhood' => $neighborhoodId,
                ':status'       => USER_ACTIVE,
                ':approval'     => $approvalStatus,
            ]);
            $userId = (int)db()->lastInsertId();

            if ($role === ROLE_CLIENT) {
                notify($userId, 'Bienvenue sur Smart Water Smara', 'Votre compte client a été créé avec succès.');
                $message = 'Votre compte client a été créé avec succès. Connectez-vous !';
            } else {
                notify($userId, 'Compte en attente de validation', "Votre compte transporteur a bien été créé. Il sera activé après validation par l'administration.");
                $message = 'Votre compte transporteur a été créé. Il sera actif après validation par l\'administration.';
            }
            log_activity($userId, 'user_registered', 'Inscription : ' . $old['full_name'] . ' (rôle ' . $role . ').');

            redirect_with_message(BASE_URL . '/login.php', 'success', $message);

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Ce numéro de téléphone ou cette adresse email est déjà utilisé(e).';
            } else {
                throw $e;
            }
        }
    }
}

 $neighborhoods = active_neighborhoods();
 $page_css   = ['auth'];
 $page_js    = ['validation'];
 $body_class = 'auth-body';
 $page_title = 'Créer un compte';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo"><i class="fa-solid fa-user-plus"></i></div>
        <h1 class="auth-title">Créer un compte</h1>
        <p class="auth-subtitle">Rejoignez Smart Water Smara en deux minutes</p>

        <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" action="" data-validate novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label sws-required" for="role">Type de compte</label>
                <select class="form-select" id="role" name="role">
                    <option value="client" <?= $old['role'] === 'client' ? 'selected' : '' ?>>Client — je commande de l'eau</option>
                    <option value="owner"  <?= $old['role'] === 'owner'  ? 'selected' : '' ?>>Transporteur — je livre de l'eau (validation admin requise)</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label sws-required" for="full_name">Nom complet</label>
                <input type="text" class="form-control" id="full_name" name="full_name"
                       value="<?= e($old['full_name']) ?>" required maxlength="150">
            </div>

            <div class="mb-3">
                <label class="form-label sws-required" for="phone">Téléphone</label>
                <div class="input-group">
                    <span class="input-group-text auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?= e($old['phone']) ?>" required data-phone>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email <small class="text-sws-souple">(facultatif)</small></label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label sws-required" for="address">Adresse</label>
                <input type="text" class="form-control" id="address" name="address"
                       value="<?= e($old['address']) ?>" required maxlength="255">
            </div>

            <div class="mb-3">
                <label class="form-label" for="neighborhood_id">Quartier <span class="text-sws-souple">(obligatoire pour les clients)</span></label>
                <select class="form-select" id="neighborhood_id" name="neighborhood_id">
                    <option value="">— Choisir un quartier —</option>
                    <?php foreach ($neighborhoods as $n): ?>
                    <option value="<?= (int)$n['id'] ?>" <?= $old['neighborhood_id'] === (string)(int)$n['id'] ? 'selected' : '' ?>>
                        <?= e($n['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-2">
                <label class="form-label sws-required" for="regpass">Mot de passe</label>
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
                <i class="fa-solid fa-user-plus me-1"></i>Créer mon compte
            </button>
        </form>

        <p class="auth-footer-link">Déjà inscrit ? <a href="<?= e(BASE_URL) ?>/login.php">Se connecter</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>