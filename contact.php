<?php
/**
 * ============================================================
 * SMART WATER SMARA — contact.php (PHASE 6 · lot 1/2)
 * ------------------------------------------------------------
 * PAGE « CONTACT » (publique) : coordonnées du service,
 * horaires, et ORIENTATION selon le besoin :
 *   - client connecté  → lien direct vers ses réclamations ;
 *   - visiteur         → connexion / inscription.
 * Pas de formulaire (aucune table de messages en V1) : les
 * réclamations formalisées passent par l'espace client.
 * Habillage : assets/css/public.css.
 * Dépendance : includes/functions.php.
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $user = current_user();
 $isClient = ($user !== null && $user['role'] === ROLE_CLIENT);

 $page_title       = 'Contact';
 $page_description = 'Contacter l\'équipe Smart Water Smara : support, réclamations et informations.';
 $page_css         = ['public'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">

    <!-- ======== INTRO ======== -->
    <section class="pub-hero py-5">
        <div class="pub-hero-inner">
            <h1>Nous contacter</h1>
            <p class="pub-hero-sub">
                Une question sur une commande, un tarif, un quartier ?
                Voici comment joindre l'équipe Smart Water Smara.
            </p>
        </div>
    </section>

    <section class="pub-section">
        <div class="container">
            <div class="row g-4">

                <!-- ======== COORDONNÉES ======== -->
                <div class="col-lg-7">
                    <div class="sws-card h-100">
                        <h2 class="sws-page-title mb-3"><i class="fa-solid fa-address-book"></i>Coordonnées</h2>

                        <div class="pub-contact-item">
                            <div class="pub-contact-icon"><i class="fa-solid fa-location-dot"></i></div>
                            <div>
                                <h6>Adresse</h6>
                                <p>Smara, Maroc — zone urbaine et quartiers périphériques desservis.</p>
                            </div>
                        </div>

                        <div class="pub-contact-item">
                            <div class="pub-contact-icon"><i class="fa-solid fa-clock"></i></div>
                            <div>
                                <h6>Horaires du support</h6>
                                <p>Lundi au samedi, de 8h00 à 20h00. Les commandes en ligne sont prises 24h/24.</p>
                            </div>
                        </div>

                        <div class="pub-contact-item">
                            <div class="pub-contact-icon"><i class="fa-solid fa-truck-field"></i></div>
                            <div>
                                <h6>Transporteurs</h6>
                                <p>Vous êtes transporteur et souhaitez rejoindre la flotte agréée ?
                                   Créez un compte transporteur : il sera validé par l'administration.</p>
                            </div>
                        </div>

                        <div class="pub-contact-item">
                            <div class="pub-contact-icon"><i class="fa-solid fa-circle-info"></i></div>
                            <div>
                                <h6>Question technique</h6>
                                <p>Un problème de compte, de connexion ou de paiement ?
                                   Décrivez-le via une réclamation depuis votre espace client :
                                   chaque demande est suivie jusqu'à sa résolution.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ======== ORIENTATION ======== -->
                <div class="col-lg-5">
                    <div class="sws-card h-100">
                        <h2 class="sws-page-title mb-3"><i class="fa-solid fa-route"></i>Le bon canal</h2>

                        <?php if ($isClient): ?>
                        <div class="alert alert-success">
                            <i class="fa-solid fa-circle-check me-1"></i>
                            Vous êtes connecté en tant que client, <?= e($user['full_name']) ?>.
                        </div>
                        <p class="text-sws-souple">Pour un problème sur une commande (retard, quantité, service), déposez une réclamation officielle :</p>
                        <a href="<?= e(BASE_URL) ?>/client/complaints.php" class="btn btn-primary w-100 mb-2">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Mes réclamations
                        </a>
                        <a href="<?= e(dashboard_url_for($user['role'])) ?>" class="btn btn-outline-primary w-100">
                            <i class="fa-solid fa-gauge-high me-1"></i>Retour à mon espace
                        </a>
                        <?php elseif ($user !== null): ?>
                        <div class="alert alert-info">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Vous êtes connecté en tant que <?= e(role_fr($user['role'])) ?>.
                        </div>
                        <a href="<?= e(dashboard_url_for($user['role'])) ?>" class="btn btn-primary w-100">
                            <i class="fa-solid fa-gauge-high me-1"></i>Retour à mon espace
                        </a>
                        <?php else: ?>
                        <p class="text-sws-souple">
                            Les réclamations sont traitées depuis l'espace client.
                            Connectez-vous — ou créez un compte pour commander et suivre vos livraisons.
                        </p>
                        <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-primary w-100 mb-2">
                            <i class="fa-solid fa-right-to-bracket me-1"></i>Se connecter
                        </a>
                        <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-outline-primary w-100">
                            <i class="fa-solid fa-user-plus me-1"></i>Créer un compte
                        </a>
                        <?php endif; ?>

                        <hr class="sws-divider">
                        <p class="text-sws-souple small mb-0">
                            <i class="fa-solid fa-shield-halved me-1"></i>
                            Vos données restent confidentielles et ne servent qu'au traitement de vos commandes.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>