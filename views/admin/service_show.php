<?php
$pageTitle = 'Prestation : ' . $service['name'];
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt; <a href="/admin/prestations">Prestations</a> &gt; <span><?= htmlspecialchars($service['name']) ?></span>
    </nav>
    <p class="eyebrow">PRÉSTATION</p>
    <h1><?= htmlspecialchars($service['name']) ?></h1>
    <?php if (($_GET['modifiee'] ?? '') === '1'): ?>
        <p class="notice" role="status">La prestation a été modifiée.</p>
    <?php endif; ?>
    <dl class="detail-list">
        <dt>Catégorie</dt><dd><?= htmlspecialchars($service['category_name']) ?></dd>
        <dt>Description</dt><dd><?= htmlspecialchars($service['description'] ?? 'Non renseignée') ?></dd>
        <dt>Statut</dt><dd><?= (int) $service['is_active'] === 1 ? 'Active' : 'Inactive' ?></dd>
    </dl>
    <h2>Tarifs</h2>
    <?php if ($rates === []): ?>
        <p>Aucun tarif configuré.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($rates as $rate): ?>
                <li><?= number_format((int) $rate['price'], 0, ',', ' ') ?> Ar / <?= htmlspecialchars($rate['unit']) ?>
                    du <?= htmlspecialchars($rate['valid_from']) ?><?= $rate['valid_to'] ? ' au ' . htmlspecialchars($rate['valid_to']) : '' ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
        <p><a class="button" href="/admin/prestations/<?= (int) $service['id'] ?>/modifier">Modifier</a></p>
    <?php endif; ?>
    <p><a href="/admin/prestations">Retour aux prestations</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
