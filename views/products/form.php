<?php
$pageTitle = $isEdit ? 'Modifier un produit' : 'Ajouter un produit';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">GESTION DU CATALOGUE</p>
    <h1><?= $isEdit ? 'Modifier un produit' : 'Ajouter un produit' ?></h1>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="<?= $isEdit ? '/produits/' . (int) $productId . '/modifier' : '/produits/nouveau' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="category_id">Catégorie *</label><br>
            <select id="category_id" name="category_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $formData['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="name">Nom *</label><br><input id="name" name="name" type="text" maxlength="120" required value="<?= htmlspecialchars($formData['name']) ?>"></p>
        <p><label for="description">Description</label><br><textarea id="description" name="description" maxlength="1000" rows="4"><?= htmlspecialchars($formData['description']) ?></textarea></p>
        <p><label for="price">Prix en ariary *</label><br><input id="price" name="price" type="number" min="0" step="1" required value="<?= htmlspecialchars($formData['price']) ?>"></p>
        <p><label for="unit">Unité *</label><br>
            <select id="unit" name="unit" required>
                <option value="heure" <?= $formData['unit'] === 'heure' ? 'selected' : '' ?>>Heure</option>
                <option value="titre" <?= $formData['unit'] === 'titre' ? 'selected' : '' ?>>Titre</option>
                <option value="jour" <?= $formData['unit'] === 'jour' ? 'selected' : '' ?>>Jour</option>
            </select>
        </p>
        <p><label for="stock">Stock disponible *</label><br><input id="stock" name="stock" type="number" min="0" step="1" required value="<?= htmlspecialchars($formData['stock']) ?>"></p>
        <div class="actions"><button class="button" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?></button><a class="button button-outline" href="<?= $isEdit ? '/produits/' . (int) $productId : '/produits' ?>">Annuler</a></div>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
