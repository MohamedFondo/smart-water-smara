<?php
/**
 * ============================================================
 * SMART WATER SMARA — logout.php (racine du projet)
 * ------------------------------------------------------------
 * DÉCONNEXION SÉCURISÉE.
 *
 * Ordre des opérations (important) :
 *   1. Vérifier qu'une session existe (sinon → login.php) ;
 *   2. Journaliser la déconnexion pendant que l'utilisateur est
 *      encore identifié ;
 *   3. Détruire la session via logout_user() (données vidées,
 *      cookie expiré, session détruite) ;
 *   4. Rediriger vers login.php avec un message.
 *
 * Journalisation en garde-fou : si elle échoue, la déconnexion
 * n'est JAMAIS bloquée — on journalise l'échec côté technique.
 *
 * ⚠️ Ce fichier accepte les requêtes GET (lien de déconnexion dans
 * les navigations futures). C'est le seul fichier « action » du
 * projet dans ce cas : la déconnexion ne mute aucune donnée.
 * Toutes les actions mutantes exigent POST + CSRF.
 *
 * Dépendance : includes/functions.php (entraîne tout config/).
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ------------------------------------------------------------
 * 1. Pas connecté ? La déconnexion n'a rien à faire.
 * ---------------------------------------------------------- */
if (current_user() === null) {
    redirect(BASE_URL . '/login.php');
}

/* ------------------------------------------------------------
 * 2. Journaliser la déconnexion (l'utilisateur est encore
 *    identifié à cet instant). Garde-fou : l'échec ne bloque
 *    jamais la déconnexion.
 * ---------------------------------------------------------- */
 $user = current_user();
try {
    log_activity(
        (int)$user['id'],
        'logout',
        'Déconnexion : ' . $user['full_name'] . ' (rôle ' . $user['role'] . ').'
    );
} catch (Throwable $e) {
    error_log('[SmartWaterSmara] Échec de journalisation du logout : ' . $e->getMessage());
}

/* ------------------------------------------------------------
 * 3. Destruction complète de la session.
 * ---------------------------------------------------------- */
logout_user();

/* ------------------------------------------------------------
 * 4. Redirection + message.
 * ---------------------------------------------------------- */
flash_set('success', 'Vous avez été déconnecté avec succès. À bientôt !');
redirect(BASE_URL . '/login.php');