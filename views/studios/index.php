<?php
$pageTitle = 'Nos studios';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <?php if (($_GET['connexion'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Connexion réussie.</p>
    <?php endif; ?>
    <div class="page-heading">
        <div>
            <p class="eyebrow">TROUVE TON ESPACE</p>
            <h1>Nos studios</h1>
            <p class="intro">Quatre ambiances, des studios essentiels aux espaces premium.</p>
        </div>
    </div>

    <div class="studio-grid">
        <?php foreach ($buildings as $building): ?>
            <article class="studio-card">
                <p class="studio-code">BÂTIMENT <?= htmlspecialchars($building['code']) ?></p>
                <h2><?= htmlspecialchars($building['name']) ?></h2>
                <p><?= htmlspecialchars($building['description']) ?></p>
                <ul class="feature-list">
                    <li><?= $building['sound_system_included'] ? 'Sonorisation incluse' : 'Apporte ta sonorisation' ?></li>
                    <li><?= $building['instruments_included'] ? 'Instruments disponibles' : 'Apporte tes instruments' ?></li>
                    <li><?= $building['technician_available'] ? 'Enregistrement avec technicien' : 'Répétition en autonomie' ?></li>
                </ul>
                <p class="room-count"><?= (int) $building['room_count'] ?> salles</p>
                <a class="button" href="/studios/<?= rawurlencode($building['code']) ?>">Voir les salles</a>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="notice" role="status">Les tarifs seront affichés après leur configuration par le studio.</p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
