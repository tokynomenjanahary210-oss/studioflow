<?php
$pageTitle = $building['name'];
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <p class="eyebrow">BÂTIMENT <?= htmlspecialchars($building['code']) ?></p>
    <h1><?= htmlspecialchars($building['name']) ?></h1>
    <p class="intro"><?= htmlspecialchars($building['description']) ?></p>

    <section class="feature-panel" aria-labelledby="features-title">
        <h2 id="features-title">Équipements et services</h2>
        <ul class="feature-list">
            <li><?= $building['sound_system_included'] ? 'Sonorisation incluse' : 'Sonorisation non fournie' ?></li>
            <li><?= $building['instruments_included'] ? 'Instruments inclus ; tu pourras choisir ceux à utiliser' : 'Instruments non fournis' ?></li>
            <li><?= $building['technician_available'] ? 'Enregistrement avec technicien proposé' : 'Enregistrement avec technicien non proposé dans ce bâtiment' ?></li>
            <li>Niveau de confort : <?= htmlspecialchars($building['comfort_level']) ?></li>
        </ul>
        <?php if ($building['instruments_included']): ?>
            <p class="notice">La liste détaillée des instruments de chaque salle sera complétée par le studio.</p>
        <?php endif; ?>
    </section>

    <h2>Salles de ce bâtiment</h2>
    <div class="room-grid">
        <?php foreach ($rooms as $room): ?>
            <article class="room-card">
                <p class="studio-code"><?= htmlspecialchars($room['code']) ?></p>
                <h3><?= htmlspecialchars($room['name']) ?></h3>
                <?php if ($room['equipment_names'] !== null): ?>
                    <p>Équipements : <?= htmlspecialchars($room['equipment_names']) ?></p>
                <?php elseif ($building['instruments_included']): ?>
                    <p>Instruments inclus ; inventaire détaillé à renseigner.</p>
                <?php else: ?>
                    <p>Les équipements détaillés seront indiqués par le studio.</p>
                <?php endif; ?>
                <?php if (($_SESSION['user']['role'] ?? '') === 'utilisateur'): ?>
                    <a class="button" href="/reservations/nouvelle/<?= (int) $room['id'] ?>">Demander cette salle</a>
                <?php elseif (!isset($_SESSION['user'])): ?>
                    <a class="button" href="/inscription">Créer un compte pour réserver</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <p class="notice" role="status">Les tarifs de ce bâtiment seront affichés après leur configuration par le studio.</p>
    <p><a href="/studios">Retour aux bâtiments</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
