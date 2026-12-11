<?php
$pageTitle = 'Catalogue des produits';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <div class="page-heading">
        <div>
            <p class="eyebrow">CATALOGUE STUDIOFLOW</p>
            <h1>Produits et prestations</h1>
            <p class="intro">Consulte les offres du studio, leur catégorie, leur tarif et leur disponibilité.</p>
        </div>
        <?php if ($canManage): ?><a class="button" href="/produits/nouveau">Ajouter un produit</a><?php endif; ?>
    </div>

    <?php if (($_GET['created'] ?? '') === '1'): ?><p class="notice" role="status">Le produit a été ajouté.</p><?php endif; ?>
    <?php if ($products === []): ?>
        <div class="empty-state"><p class="eyebrow">CATALOGUE VIDE</p><h2>Aucun produit disponible</h2><p>Les produits configurés apparaîtront ici.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Catégorie</th><th>Produit</th><th>Tarif</th><th>Stock</th><th>Fiche</th></tr></thead>
            <tbody><?php foreach ($products as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['category_name']) ?></td>
                    <td class="customer-name"><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar / <?= htmlspecialchars($product['unit']) ?></td>
                    <td><?= (int) $product['stock'] ?></td>
                    <td><a href="/produits/<?= (int) $product['id'] ?>">Voir le détail</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
