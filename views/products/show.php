<?php
$pageTitle = $product['name'];
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <p class="eyebrow"><?= htmlspecialchars($product['category_name']) ?></p>
    <h1><?= htmlspecialchars($product['name']) ?></h1>
    <?php if (($_GET['updated'] ?? '') === '1'): ?><p class="notice" role="status">Le produit a été mis à jour.</p><?php endif; ?>
    <?php if ($product['description'] !== null && $product['description'] !== ''): ?><p class="intro"><?= nl2br(htmlspecialchars($product['description'])) ?></p><?php endif; ?>
    <dl>
        <dt>Catégorie</dt><dd><?= htmlspecialchars($product['category_name']) ?></dd>
        <dt>Tarif</dt><dd><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar par <?= htmlspecialchars($product['unit']) ?></dd>
        <dt>Stock disponible</dt><dd><?= (int) $product['stock'] ?></dd>
    </dl>
    <div class="actions">
        <?php if ($canManage): ?><a class="button" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a><?php endif; ?>
        <a class="button button-outline" href="/produits">Retour au catalogue</a>
    </div>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
