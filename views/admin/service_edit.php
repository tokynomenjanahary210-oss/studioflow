<?php
$pageTitle = 'Modifier une prestation';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt; <a href="/admin/prestations">Prestations</a> &gt; <span>Modifier</span>
    </nav>
    <p class="eyebrow">GESTION DES PRESTATIONS</p>
    <h1>Modifier la prestation</h1>
    <?php if ($errors !== []): ?>
        <div role="alert"><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <form method="post" action="/admin/prestations/<?= (int) $service['id'] ?>/modifier">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="category_id">Catégorie *</label><br>
            <select id="category_id" name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $formData['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="service_name">Nom *</label><br>
            <input id="service_name" name="name" type="text" maxlength="100" required value="<?= htmlspecialchars($formData['name']) ?>">
        </p>
        <p><label for="service_description">Description</label><br>
            <textarea id="service_description" name="description" maxlength="500"><?= htmlspecialchars($formData['description']) ?></textarea>
        </p>
        <button class="button" type="submit">Enregistrer</button>
    </form>
    <p><a href="/admin/prestations/<?= (int) $service['id'] ?>">Retour à la fiche</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
