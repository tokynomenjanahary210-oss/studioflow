<?php
$pageTitle = 'Accueil';
require __DIR__ . '/partials/page_start.php';
?>
<main class="content-card landing-hero">
    <p class="eyebrow">UN ESPACE CRÉATIF POUR LA MUSIQUE</p>
    <h1>MAKE ROOM<br>FOR SOUND.</h1>
    <p class="landing-copy">A creative space for music. A smart space for management.</p>
    <p class="landing-description">
        Compare les bâtiments, découvre les équipements et trouve la salle
        adaptée à ta prochaine session.
    </p>
    <div class="actions">
        <a class="button" href="/studios">Découvrir les studios</a>
        <a class="text-link" href="/inscription">Créer un compte client</a>
    </div>
    <svg class="landing-wave" viewBox="0 0 360 120" aria-hidden="true">
        <g fill="none" stroke="#2458C5" stroke-width="2">
            <path d="M0 60 C45 60 45 12 90 12 S135 108 180 108 225 12 270 12 315 60 360 60"/>
            <path d="M0 60 C45 60 45 27 90 27 S135 93 180 93 225 27 270 27 315 60 360 60" opacity=".65"/>
            <path d="M0 60 C45 60 45 42 90 42 S135 78 180 78 225 42 270 42 315 60 360 60" opacity=".4"/>
        </g>
    </svg>
    <div class="home-facts" aria-label="Aperçu des studios">
        <div><strong>04</strong><span>BÂTIMENTS</span></div>
        <div><strong>24</strong><span>SALLES</span></div>
        <div><strong>01</strong><span>ESPACE POUR CRÉER</span></div>
    </div>
</main>
<?php require __DIR__ . '/partials/page_end.php'; ?>
