<?php
/**
 * ============================================================
 * SMART WATER SMARA — install.php
 * Procédure d'installation sécurisée — FICHIER TEMPORAIRE.
 *
 * Rôle :
 *   1. Créer le PREMIER administrateur (rôle 'admin') avec un mot
 *      de passe choisi par l'installateur et hashé via password_hash().
 *      Un administrateur ne peut JAMAIS être créé par le formulaire
 *      public d'inscription : d'où l'existence de ce fichier.
 *   2. Activer les comptes de démonstration de seed.sql en remplaçant
 *      leurs mots de passe placeholder par de vrais hashes bcrypt
 *      (un fichier SQL ne peut pas calculer password_hash()).
 *
 * ⚠️  SUPPRIMEZ CE FICHIER avant toute mise en ligne (production).
 *     Il n'a d'utilité qu'en développement local.
 *
 * Dépendances : database/smart_water_smara.sql et database/seed.sql
 * doivent avoir été importés dans phpMyAdmin avant d'exécuter ce fichier.
 *
 * Ce fichier est volontairement AUTONOME (connexion PDO interne) car les
 * fichiers config/ seront développés en PHASE 3.
 * ============================================================
 */

declare(strict_types=1);

session_start();

/* ---------- Vérification de la version de PHP ---------- */
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    exit('Erreur : PHP 8.0 ou supérieur est requis. Version détectée : ' . PHP_VERSION);
}

/* ---------- Paramètres de connexion temporaires ---------- */
/* Les mêmes seront centralisés dans config/database.php en PHASE 3. */
const DB_HOST = 'localhost';
const DB_NAME = 'smart_water_smara';
const DB_USER = 'root';
const DB_PASS = '';                        /* XAMPP par défaut : mot de passe vide. */
const DEMO_PLACEHOLDER = 'A_DEFINIR_PAR_INSTALL_PHP';

/* ---------- Fonction d'échappement HTML (protection XSS) ---------- */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ---------- Jeton CSRF ---------- */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
 $csrfToken = $_SESSION['csrf_token'];

/* ---------- Connexion à la base de données ---------- */
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    exit(<<<'HTML'
<h1>Installation impossible</h1>
<p>MySQL n'est pas accessible ou la base <code>smart_water_smara</code> est introuvable.</p>
<ul>
    <li>Vérifiez que <strong>MySQL</strong> est démarré dans le panneau de contrôle XAMPP.</li>
    <li>Vérifiez que <code>database/smart_water_smara.sql</code> a été importé dans phpMyAdmin.</li>
</ul>
<!-- Détail technique masqué volontairement (sécurité). -->
HTML);
}

/* ---------- La table users existe-t-elle ? ---------- */
try {
    $pdo->query('SELECT 1 FROM users LIMIT 1');
} catch (PDOException $e) {
    exit(<<<'HTML'
<h1>Installation impossible</h1>
<p>La table <code>users</code> est introuvable. Importez d'abord <code>database/smart_water_smara.sql</code> dans phpMyAdmin, rechargez ensuite cette page.</p>
HTML);
}

/* ---------- État actuel de l'installation ---------- */
 $adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;

 $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM users WHERE password = :ph');
 $stmtCount->execute([':ph' => DEMO_PLACEHOLDER]);
 $placeholdersLeft = (int)$stmtCount->fetchColumn();

/* ---------- Traitement du formulaire ---------- */
 $errors  = [];
 $success = [];
 $posted  = false;
 $demoPasswordForDisplay = null;
 $adminRow = null;
 $demoAccounts = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    /* Vérification du jeton CSRF */
    $sentToken = $_POST['csrf_token'] ?? '';
    if (!is_string($sentToken) || !hash_equals($csrfToken, $sentToken)) {
        $errors[] = 'Jeton de sécurité invalide. Rechargez la page puis réessayez.';
    }

    /* ----- A. Création du premier administrateur ----- */
    if (!$adminExists && $errors === []) {

        $adminName  = trim((string)($_POST['admin_name'] ?? ''));
        $adminPhone = trim((string)($_POST['admin_phone'] ?? ''));
        $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
        $adminPass  = (string)($_POST['admin_password'] ?? '');
        $adminPass2 = (string)($_POST['admin_password_confirm'] ?? '');

        if ($adminName === '') {
            $errors[] = 'Administrateur : le nom complet est obligatoire.';
        }
        if (!preg_match('/^[0-9+][0-9]{8,14}$/', $adminPhone)) {
            $errors[] = 'Administrateur : téléphone invalide (9 à 15 chiffres, « + » autorisé en premier).';
        }
        if ($adminEmail !== '' && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Administrateur : l'adresse email est invalide.";
        }
        if (mb_strlen($adminPass) < 8) {
            $errors[] = 'Administrateur : le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($adminPass !== $adminPass2) {
            $errors[] = 'Administrateur : les deux mots de passe ne correspondent pas.';
        }

        if ($errors === []) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, phone, email, password, role, address, neighborhood_id, status, approval_status)
                     VALUES (:name, :phone, :email, :hash, 'admin', NULL, NULL, 'active', 'approved')"
                );
                $stmt->execute([
                    ':name'  => $adminName,
                    ':phone' => $adminPhone,
                    ':email' => ($adminEmail !== '') ? $adminEmail : null,
                    ':hash'  => password_hash($adminPass, PASSWORD_DEFAULT),
                ]);
                $adminId = (int)$pdo->lastInsertId();

                /* Trace dans le journal d'activité */
                $log = $pdo->prepare(
                    'INSERT INTO activity_logs (user_id, action, description) VALUES (:uid, :action, :desc)'
                );
                $log->execute([
                    ':uid'    => $adminId,
                    ':action' => 'install_admin',
                    ':desc'   => 'Premier administrateur créé via install.php.',
                ]);

                $adminExists = true;
                $success[]   = 'Administrateur créé avec succès. Identifiant de connexion : son numéro de téléphone.';
                $success[]   = 'Pensez à changer ce mot de passe plus tard depuis le profil administrateur.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Administrateur : ce numéro de téléphone est déjà utilisé.';
                } else {
                    $errors[] = "Une erreur est survenue lors de la création de l'administrateur.";
                }
            }
        }
    }

    /* ----- B. Activation des comptes de démonstration ----- */
    if ($placeholdersLeft > 0 && $errors === []) {

        $demoPass  = (string)($_POST['demo_password'] ?? '');
        $demoPass2 = (string)($_POST['demo_password_confirm'] ?? '');

        if (mb_strlen($demoPass) < 8) {
            $errors[] = 'Démonstration : le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($demoPass !== $demoPass2) {
            $errors[] = 'Démonstration : les deux mots de passe ne correspondent pas.';
        }

        if ($errors === []) {
            $stmt = $pdo->prepare('UPDATE users SET password = :hash WHERE password = :ph');
            $stmt->execute([
                ':hash' => password_hash($demoPass, PASSWORD_DEFAULT),
                ':ph'   => DEMO_PLACEHOLDER,
            ]);
            $updated = (int)$stmt->rowCount();
            $placeholdersLeft -= $updated;

            if ($updated > 0) {
                $success[] = $updated . ' compte(s) de démonstration activé(s) avec un mot de passe hashé.';
                $demoPasswordForDisplay = $demoPass;
            } else {
                $success[] = 'Aucun compte de démonstration à activer.';
            }
        }
    }

    /* ----- Préparation du récapitulatif (si tout a réussi) ----- */
    if ($errors === [] && $success !== []) {
        $posted = true;
        $adminRow = $pdo->query("SELECT full_name, phone FROM users WHERE role = 'admin' LIMIT 1")->fetch();
        $demoAccounts = $pdo->query("SELECT full_name, phone, role FROM users WHERE role <> 'admin' ORDER BY id")->fetchAll();
    }
}

/* ---------- Valeurs de repeuplement du formulaire ---------- */
 $adminNameDefault  = trim((string)($_POST['admin_name'] ?? 'Administrateur'));
 $adminPhoneDefault = trim((string)($_POST['admin_phone'] ?? '0600000000'));
 $adminEmailDefault = trim((string)($_POST['admin_email'] ?? ''));

 $roleLabels = ['client' => 'Client', 'owner' => 'Transporteur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation — Smart Water Smara</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #EAF4FF; color: #123B64; margin: 0; padding: 24px; }
        .card { background: #FFFFFF; border-radius: 12px; box-shadow: 0 2px 8px rgba(18,59,100,0.12); padding: 24px; max-width: 720px; margin: 0 auto 20px; }
        h1 { color: #123B64; text-align: center; }
        h2 { color: #1677D2; font-size: 1.1rem; border-bottom: 2px solid #EAF4FF; padding-bottom: 6px; }
        label { display: block; font-weight: 600; margin: 12px 0 4px; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #1677D2; border-radius: 8px; font-size: 1rem; }
        button { background: #1677D2; color: #FFFFFF; border: none; border-radius: 8px; padding: 12px 24px; font-size: 1rem; cursor: pointer; margin-top: 16px; width: 100%; }
        button:hover { background: #123B64; }
        .errors { background: #E5484D; color: #FFFFFF; border-radius: 8px; padding: 12px 16px; }
        .success { background: #16A36A; color: #FFFFFF; border-radius: 8px; padding: 12px 16px; }
        .warning { background: #FFF3CD; border-left: 5px solid #E5484D; padding: 14px 16px; border-radius: 8px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #EAF4FF; padding: 8px; text-align: left; }
        th { background: #EAF4FF; color: #123B64; }
        .state { background: #EAF4FF; border-radius: 8px; padding: 10px 16px; }
        .ok { color: #16A36A; font-weight: 700; }
        .todo { color: #E5484D; font-weight: 700; }
        .small { font-size: 0.85rem; color: #5a7396; }
    </style>
</head>
<body>

<div class="card">
    <h1>💧 Smart Water Smara — Installation</h1>
    <p class="small" style="text-align:center;">Procédure sécurisée de premier démarrage</p>
</div>

<?php if ($errors !== []): ?>
<div class="card">
    <div class="errors">
        <strong>⚠️ Erreurs :</strong>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<?php if ($posted): ?>

    <div class="card">
        <div class="success">
            <strong>✅ Installation terminée</strong>
            <ul>
                <?php foreach ($success as $msg): ?>
                    <li><?= e($msg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($adminRow !== false && $adminRow !== null): ?>
            <h2>Compte administrateur</h2>
            <p>Nom : <strong><?= e($adminRow['full_name']) ?></strong> — Identifiant (téléphone) : <strong><?= e($adminRow['phone']) ?></strong></p>
        <?php endif; ?>

        <?php if ($demoAccounts !== []): ?>
            <h2>Comptes de démonstration</h2>
            <table>
                <tr>
                    <th>Nom</th><th>Téléphone (identifiant)</th><th>Rôle</th>
                    <?php if ($demoPasswordForDisplay !== null): ?><th>Mot de passe de démo</th><?php endif; ?>
                </tr>
                <?php foreach ($demoAccounts as $acc): ?>
                    <tr>
                        <td><?= e($acc['full_name']) ?></td>
                        <td><?= e($acc['phone']) ?></td>
                        <td><?= e($roleLabels[$acc['role']] ?? $acc['role']) ?></td>
                        <?php if ($demoPasswordForDisplay !== null): ?><td><?= e($demoPasswordForDisplay) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
            <p class="small">Conservez ces identifiants : ils serviront pour tous les tests du projet.</p>
        <?php endif; ?>

        <div class="warning" style="margin-top:16px;">
            🔒 SÉCURITÉ — Supprimez le fichier <code>install.php</code> du serveur avant toute mise en ligne.
            En développement local, vous pouvez le conserver (il refusera de recréer un administrateur),
            mais il ne doit JAMAIS être accessible en production.
        </div>
    </div>

<?php elseif (!$adminExists || $placeholdersLeft > 0): ?>

    <div class="card">
        <div class="state">
            État actuel : administrateur
            <?php if ($adminExists): ?>
                <span class="ok">✔ déjà créé</span>
            <?php else: ?>
                <span class="todo">à créer</span>
            <?php endif; ?>
            &nbsp;·&nbsp; comptes de démonstration :
            <?php if ($placeholdersLeft > 0): ?>
                <span class="todo"><?= $placeholdersLeft ?> à activer</span>
            <?php else: ?>
                <span class="ok">aucun à activer</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <form method="post" action="install.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <?php if (!$adminExists): ?>
                <h2>1. Créer le premier administrateur</h2>
                <label for="admin_name">Nom complet *</label>
                <input type="text" id="admin_name" name="admin_name" value="<?= e($adminNameDefault) ?>" required>

                <label for="admin_phone">Téléphone (identifiant de connexion) *</label>
                <input type="tel" id="admin_phone" name="admin_phone" value="<?= e($adminPhoneDefault) ?>" required>

                <label for="admin_email">Email (facultatif)</label>
                <input type="email" id="admin_email" name="admin_email" value="<?= e($adminEmailDefault) ?>">

                <label for="admin_password">Mot de passe * (8 caractères minimum)</label>
                <input type="password" id="admin_password" name="admin_password" minlength="8" autocomplete="new-password" required>

                <label for="admin_password_confirm">Confirmer le mot de passe *</label>
                <input type="password" id="admin_password_confirm" name="admin_password_confirm" minlength="8" autocomplete="new-password" required>
            <?php endif; ?>

            <?php if ($placeholdersLeft > 0): ?>
                <h2>2. Activer les comptes de démonstration</h2>
                <p class="small">
                    Un même mot de passe sera appliqué aux <?= $placeholdersLeft ?> comptes de démonstration
                    (clients et transporteurs). Il sera hashé avec <code>password_hash()</code>.
                </p>
                <label for="demo_password">Mot de passe des comptes de démonstration * (8 caractères minimum)</label>
                <input type="password" id="demo_password" name="demo_password" minlength="8" autocomplete="new-password" required>

                <label for="demo_password_confirm">Confirmer *</label>
                <input type="password" id="demo_password_confirm" name="demo_password_confirm" minlength="8" autocomplete="new-password" required>
            <?php endif; ?>

            <button type="submit">Lancer l'installation</button>
        </form>
    </div>

<?php else: ?>

    <div class="card">
        <div class="success">
            <strong>✅ Installation déjà effectuée.</strong>
            L'administrateur existe et aucun compte de démonstration n'est en attente.
        </div>
        <div class="warning" style="margin-top:16px;">
            🔒 Ce fichier ne sert plus à rien : vous pouvez maintenant le supprimer
            (<em>clic droit → Supprimer</em> dans VS Code). Il devra de toute façon être absent de toute mise en ligne.
        </div>
    </div>

<?php endif; ?>

</body>
</html>