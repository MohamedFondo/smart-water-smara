<?php
/**
 * ============================================================
 * SMART WATER SMARA — about.php (PHASE 6 · lot 1/2)
 * ------------------------------------------------------------
 * PAGE « À PROPOS » (publique) : mission du service, valeurs,
 * zone de desserte (données réelles), engagement qualité.
 * Habillage : assets/css/public.css.
 * Dépendance : includes/functions.php.
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

 $neighborhoods = active_neighborhoods();
 $user          = current_user();
 $ctaHref  = ($user === null) ? BASE_URL . '/register.php' : dashboard_url_for($user['role']);
 $ctaLabel = ($user === null) ? 'Créer un compte' : 'Accéder à mon espace';

 $page_title       = 'À propos';
 $page_description = 'Smart Water Smara : la distribution d\'eau potable par camions-citernes, simple et traçable, à Smara.';
 $page_css         = ['public'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">

    <!-- ======== INTRO ======== -->
    <section class="pub-hero py-5">
        <div class="pub-hero-inner">
            <h1>À propos de Smart Water Smara</h1>
            <p class="pub-hero-sub">
                Une plateforme locale qui met en relation les habitants de Smara
                et les transporteurs d'eau potable — avec suivi, traçabilité et transparence.
            </p>
        </div>
    </section>

    <!-- ======== MISSION ======== -->
    <section class="pub-section">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h2 class="mb-3">Notre mission</h2>
                    <p class="pub-mission-text">
                        À Smara, l'approvisionnement en eau potable passe souvent par des camions-citernes.
                        <strong>Smart Water Smara</strong> digitalise cette chaîne : le client commande en ligne,
                        un transporteur agréé accepte et livre, et chaque étape est horodatée et traçable —
                        de la commande à la livraison.
                    </p>
                    <p class="pub-mission-text mb-0">
                        Notre objectif : <strong>réduire les délais d'attente</strong>, rendre
                        <strong>le prix visible avant la commande</strong> et offrir à chaque foyer
                        un <strong>suivi fiable</strong> de son approvisionnement.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="sws-card text-center">
                        <i class="fa-solid fa-droplet" style="font-size:2.6rem;color:var(--sws-bleu-principal);"></i>
                        <h5 class="mt-3 mb-1">Une seule adresse</h5>
                        <p class="text-sws-souple mb-3">Commander, suivre, réclamer — tout se fait depuis votre espace.</p>
                        <a href="<?= e($ctaHref) ?>" class="btn btn-primary w-100">
                            <i class="fa-solid fa-gauge-high me-1"></i><?= e($ctaLabel) ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== VALEURS ======== -->
    <section class="pub-section pub-section-alt">
        <div class="container">
            <h2 class="pub-section-title">Nos engagements</h2>
            <div class="row g-3 mt-3">
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                        <h3>Qualité garantie</h3>
                        <p>Transporteurs validés par l'administration avant de pouvoir accepter des commandes.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-tags"></i></div>
                        <h3>Prix transparent</h3>
                        <p>Le tarif au litre et les quantités acceptées sont publics et identiques pour tous.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-route"></i></div>
                        <h3>Traçabilité complète</h3>
                        <p>Chaque commande suit un flux clair : en attente, acceptée, en livraison, livrée.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== ZONE DE DESSERTE ======== -->
    <section class="pub-section">
        <div class="container">
            <h2 class="pub-section-title">Notre zone de desserte</h2>
            <p class="pub-section-sub"><?= count($neighborhoods) ?> quartier(s) de Smara actuellement desservi(s).</p>
            <?php if ($neighborhoods === []): ?>
            <div class="sws-card"><div class="sws-empty py-4"><i class="fa-solid fa-map-location-dot"></i><p class="mb-0">Zone en cours d'ouverture.</p></div></div>
            <?php else: ?>
            <div class="row g-3 mt-3">
                <?php foreach ($neighborhoods as $n): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="sws-card pub-neighborhood-card py-3">
                        <i class="fa-solid fa-map-pin fa-lg" aria-hidden="true"></i>
                        <strong><?= e($n['name']) ?></strong>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ======== CTA ======== -->
    <section class="pub-section pt-0">
        <div class="container">
            <div class="pub-cta-band">
                <h2>Rejoignez la plateforme</h2>
                <p>Client pour commander, transporteur pour rejoindre la flotte agréée.</p>
                <div class="pub-hero-cta mt-3">
                    <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-light btn-lg">
                        <i class="fa-solid fa-user-plus me-2"></i>Créer un compte
                    </a>
                    <a href="<?= e(BASE_URL) ?>/contact.php" class="btn btn-lg pub-btn-outline-white">
                        <i class="fa-solid fa-envelope me-2"></i>Nous contacter
                    </a>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>