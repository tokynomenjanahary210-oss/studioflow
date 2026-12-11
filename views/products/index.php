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
    <form method="get" action="/produits" class="filter-form" data-search-debounce>
        <p><label for="product_query">Recherche</label><br><input id="product_query" name="q" type="search" value="<?= htmlspecialchars($query) ?>" placeholder="Nom, description ou catégorie"></p>
        <p><label for="product_category">Catégorie</label><br>
            <select id="product_category" name="category">
                <option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <button class="button" type="submit">Rechercher</button>
        <?php if ($filterParams !== ''): ?><a class="button button-outline" href="/produits">Effacer</a><?php endif; ?>
    </form>
    <?php if ($products === []): ?>
        <div class="empty-state"><p class="eyebrow">AUCUN RÉSULTAT</p><h2><?= $filterParams !== '' ? 'Aucun produit ne correspond aux critères' : 'Aucun produit disponible' ?></h2><p>Modifie la recherche ou choisis une autre catégorie.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th><a href="<?= htmlspecialchars($sortUrl('category')) ?>">Catégorie</a></th><th><a href="<?= htmlspecialchars($sortUrl('name')) ?>">Produit</a></th><th><a href="<?= htmlspecialchars($sortUrl('price')) ?>">Tarif</a></th><th><a href="<?= htmlspecialchars($sortUrl('stock')) ?>">Stock</a></th><th>Fiche</th></tr></thead>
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
