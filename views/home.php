<?php
$pageTitle = 'Accueil';
require __DIR__ . '/partials/page_start.php';
?>
<main class="home">
    <section class="hero">
        <img class="pic" src="/assets/img/studio0.jpg" alt="">
        <h1 class="mark">STUDIO<br>FLOW</h1>
        <div class="sub">
            <h2 data-base="Faites de la place" data-ghost=" au son.| à votre groupe.| à la prochaine prise.">Faites de la place au son.</h2>
            <div>
                <p>Comparez les bâtiments, découvrez les équipements et réservez la salle adaptée à votre session.</p>
                <div class="actions">
                    <a class="button" href="/studios">Voir les salles</a>
                    <?php if (!isset($_SESSION['user'])): ?><a href="/inscription">Créer un compte client</a>
                    <?php else: ?><a href="/reservations">Voir les réservations</a><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <div class="marquee" aria-hidden="true"><div class="track"><span>Répétition</span><span>Enregistrement</span><span>Mixage</span><span>Mastering</span><span>Location</span></div></div>
    <div class="studio-grid">
        <a class="studio-card" href="/studios/A"><span class="studio-code">A</span><h3>Studio essentiel</h3><p>Vous apportez votre sonorisation et vos instruments.</p></a>
        <a class="studio-card" href="/studios/B"><span class="studio-code">B</span><h3>Studio sonorisé</h3><p>La sonorisation est incluse, apportez vos instruments.</p></a>
        <a class="studio-card" href="/studios/C"><span class="studio-code">C</span><h3>Studio équipé</h3><p>Sonorisation, instruments et technicien disponible.</p></a>
        <a class="studio-card" href="/studios/D"><span class="studio-code">D</span><h3>Studio premium</h3><p>Équipement complet, technicien et confort en plus.</p></a>
    </div>
    <div class="stats"><div><b data-n="4">4</b>bâtiments</div><div><b data-n="24">24</b>salles</div><div><b data-n="3">3</b>façons de réserver</div></div>
</main>
<?php require __DIR__ . '/partials/page_end.php'; ?>
