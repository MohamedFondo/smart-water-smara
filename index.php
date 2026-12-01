<?php
/**
 * ============================================================
 * SMART WATER SMARA — index.php (PHASE 6 · lot 1/2)
 * ------------------------------------------------------------
 * PAGE D'ACCUEIL PUBLIQUE (vitrine).
 *   - Hero dégradé + CTA ADAPTATIF à la session
 *     (anonyme → inscription ; connecté → son espace) ;
 *   - Bandeau de statistiques 100 % MySQL (quartiers actifs,
 *     camions, livraisons abouties, clients actifs) ;
 *   - Bandeau tarif lu dans settings (price/min/max) — masqué
 *     proprement si la table n'existe pas encore (try/catch) ;
 *   - « Comment ça marche » en 3 étapes ;
 *   - Points forts du service ;
 *   - Quartiers desservis (données réelles, quartiers ACTIFS) ;
 *   - Bandeau d'appel à l'action final.
 *
 * AUCUNE garde de session : page publique. La navbar s'adapte
 * seule ; les liens protégés mènent au login si besoin.
 * Habillage : assets/css/public.css ($page_css).
 * Dépendance : includes/functions.php.
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ---------- Quartiers actifs (données réelles) ---------- */
 $neighborhoods = active_neighborhoods();
 $nbQuartiers   = count($neighborhoods);

/* ---------- Statistiques réelles (une seule requête) ---------- */
 $statsStmt = db()->prepare("
    SELECT
        (SELECT COUNT(*) FROM trucks)                                              AS trucks,
        (SELECT COUNT(*) FROM deliveries WHERE status IN ('completed','released')) AS deliveries_ok,
        (SELECT COUNT(*) FROM users WHERE role = 'client' AND status = 'active')   AS clients
");
 $statsStmt->execute();
 $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

/* ---------- Tarifs publics (settings) — section masquée si absente ---------- */
 $settingsPub = [];
try {
    $rows = db()->query(
        "SELECT setting_key, setting_value FROM settings
         WHERE setting_key IN ('price_per_liter','min_order_quantity','max_order_quantity')"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $settingsPub[$r['setting_key']] = $r['setting_value'];
    }
} catch (PDOException $e) {
    $settingsPub = [];   /* table pas encore migrée → aucune erreur affichée */
}

/* ---------- CTA adaptatif ---------- */
 $user     = current_user();
 $ctaHref  = ($user === null) ? BASE_URL . '/register.php' : dashboard_url_for($user['role']);
 $ctaLabel = ($user === null) ? 'Créer un compte gratuitement' : 'Accéder à mon espace';
 $ctaIcon  = ($user === null) ? 'fa-user-plus' : 'fa-gauge-high';

 $page_title       = 'Accueil';
 $page_description = "Commandez de l'eau potable livrée par camion-citerne à Smara et suivez votre livraison en temps réel.";
 $page_css         = ['public'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main id="contenu">

    <!-- ==================== HERO ==================== -->
    <section class="pub-hero">
        <div class="pub-hero-inner">
            <h1>L'eau potable, livrée chez vous à Smara</h1>
            <p class="pub-hero-sub">
                Commandez en ligne, un transporteur agréé prend en charge votre demande,
                et vous suivez la livraison en temps réel jusqu'à votre porte.
            </p>
            <div class="pub-hero-cta">
                <a href="<?= e($ctaHref) ?>" class="btn btn-lg pub-btn-white">
                    <i class="fa-solid <?= e($ctaIcon) ?> me-2"></i><?= e($ctaLabel) ?>
                </a>
                <a href="#comment" class="btn btn-lg pub-btn-outline-white">
                    <i class="fa-solid fa-circle-down me-2"></i>Comment ça marche ?
                </a>
            </div>

            <!-- Statistiques RÉELLES de la plateforme -->
            <div class="pub-hero-stats">
                <div class="pub-hero-stat"><b><?= (int)$nbQuartiers ?></b><span>quartiers desservis</span></div>
                <div class="pub-hero-stat"><b><?= (int)$stats['trucks'] ?></b><span>camions-citernes</span></div>
                <div class="pub-hero-stat"><b><?= (int)$stats['deliveries_ok'] ?></b><span>livraisons réalisées</span></div>
                <div class="pub-hero-stat"><b><?= (int)$stats['clients'] ?></b><span>clients actifs</span></div>
            </div>
        </div>
    </section>

    <!-- ==================== TARIFS (settings — masqué si absent) ==================== -->
    <?php if (isset($settingsPub['price_per_liter'])): ?>
    <section class="pub-section pb-0">
        <div class="container">
            <div class="sws-card d-flex flex-wrap align-items-center justify-content-center gap-4 text-center py-3">
                <span class="sws-stat-icon success" style="width:44px;height:44px;">
                    <i class="fa-solid fa-tags"></i>
                </span>
                <div>
                    <strong>Tarif public : <?= e(number_format((float)$settingsPub['price_per_liter'], 2, ',', ' ')) ?> Dh / litre</strong>
                    <?php if (isset($settingsPub['min_order_quantity'], $settingsPub['max_order_quantity'])): ?>
                    — commandes de
                    <?= (int)$settingsPub['min_order_quantity'] ?>
                    à <?= (int)$settingsPub['max_order_quantity'] ?> litres
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ==================== COMMENT ÇA MARCHE ==================== -->
    <section class="pub-section" id="comment">
        <div class="container">
            <h2 class="pub-section-title">Comment ça marche ?</h2>
            <p class="pub-section-sub">Trois étapes suffisent pour recevoir votre eau potable à domicile.</p>

            <div class="pub-steps mt-4">
                <div class="pub-step">
                    <div class="pub-step-num">1</div>
                    <h3>Commandez</h3>
                    <p>Choisissez votre quantité, votre quartier et votre adresse. Le prix est calculé automatiquement.</p>
                </div>
                <div class="pub-step">
                    <div class="pub-step-num">2</div>
                    <h3>Un transporteur accepte</h3>
                    <p>Un transporteur agréé de votre secteur accepte la commande : vous êtes notifié immédiatement.</p>
                </div>
                <div class="pub-step">
                    <div class="pub-step-num">3</div>
                    <h3>Suivez la livraison</h3>
                    <p>Statuts en temps réel, camion localisable par GPS, notification à chaque étape jusqu'à la livraison.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== POINTS FORTS ==================== -->
    <section class="pub-section pub-section-alt">
        <div class="container">
            <h2 class="pub-section-title">Pourquoi Smart Water Smara ?</h2>
            <p class="pub-section-sub">Un service pensé pour faciliter l'accès à l'eau potable dans tous les quartiers.</p>

            <div class="row g-3 mt-4">
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
                        <h3>Commande en ligne</h3>
                        <p>Fini les appels et les attentes : commandez en quelques clics, à toute heure.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-satellite-dish"></i></div>
                        <h3>Suivi GPS temps réel</h3>
                        <p>Localisez le camion pendant la livraison et recevez une alerte à chaque étape.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sws-card pub-feature-card">
                        <div class="pub-feature-icon"><i class="fa-solid fa-headset"></i></div>
                        <h3>Support et réclamations</h3>
                        <p>Un souci sur une livraison ? Déposez une réclamation, l'équipe la traite et vous répond.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== QUARTIERS DESSERVIS ==================== -->
    <section class="pub-section">
        <div class="container">
            <h2 class="pub-section-title">Quartiers desservis</h2>
            <p class="pub-section-sub"><?= (int)$nbQuartiers ?> quartier(s) actif(s) dans la zone de Smara.</p>

            <?php if ($nbQuartiers === 0): ?>
            <div class="sws-card">
                <div class="sws-empty py-4">
                    <i class="fa-solid fa-map-location-dot"></i>
                    <p class="mb-0">La zone de desserte est en cours d'ouverture. Revenez bientôt !</p>
                </div>
            </div>
            <?php else: ?>
            <div class="row g-3 mt-3">
                <?php foreach ($neighborhoods as $n): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="sws-card pub-neighborhood-card py-3">
                        <i class="fa-solid fa-map-pin fa-lg" aria-hidden="true"></i>
                        <div>
                            <strong><?= e($n['name']) ?></strong><br>
                            <small class="text-sws-souple">Desservi</small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ==================== BANDEAU FINAL ==================== -->
    <section class="pub-section pt-0">
        <div class="container">
            <div class="pub-cta-band">
                <h2>Prêt à commander votre eau ?</h2>
                <p>Créez votre compte client en deux minutes et recevez votre première livraison.</p>
                <a href="<?= e($ctaHref) ?>" class="btn btn-light btn-lg mt-2">
                    <i class="fa-solid <?= e($ctaIcon) ?> me-2"></i><?= e($ctaLabel) ?>
                </a>
            </div>
        </div>
    </section>

</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>