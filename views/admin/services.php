<?php
$pageTitle = 'Prestations du studio';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Prestations du studio</h1>
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt; <span>Prestations</span>
    </nav>
    <p class="intro">Les prestations restent séparées de la location de salle. Aucun nom ni montant n’est ajouté par défaut ; renseigne les offres réelles du studio.</p>

    <?php if (($_GET['service_cree'] ?? '') === '1'): ?><p class="notice" role="status">La prestation a été créée.</p><?php endif; ?>
    <?php if (($_GET['tarif_cree'] ?? '') === '1'): ?><p class="notice" role="status">Le tarif de la prestation a été enregistré.</p><?php endif; ?>
    <?php if (($_GET['misajour'] ?? '') === '1'): ?><p class="notice" role="status">Le statut de la prestation a été mis à jour.</p><?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
    <section aria-labelledby="service-create-title">
        <h2 id="service-create-title">Ajouter une prestation</h2>
        <form method="post" action="/admin/prestations">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
            <input type="hidden" name="action" value="create_service">
            <p><label for="category_id">Catégorie *</label><br>
                <select id="category_id" name="category_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $serviceForm['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label for="service_name">Nom de la prestation *</label><br>
                <input id="service_name" name="name" type="text" maxlength="100" required value="<?= htmlspecialchars($serviceForm['name']) ?>">
            </p>
            <p><label for="description">Description (facultative)</label><br>
                <textarea id="description" name="description" maxlength="500" rows="3"><?= htmlspecialchars($serviceForm['description']) ?></textarea>
            </p>
            <button type="submit">Créer la prestation</button>
        </form>
        <?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
            <section aria-labelledby="category-title">
                <h2 id="category-title">Catégories</h2>
                <form method="post" action="/admin/prestations" class="filter-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                    <input type="hidden" name="action" value="create_category">
                    <p><label for="category_name">Nom *</label><br>
                        <input id="category_name" name="name" type="text" maxlength="100" required>
                    </p>
                    <p><label for="category_description">Description</label><br>
                        <input id="category_description" name="description" type="text" maxlength="500">
                    </p>
                    <button class="button" type="submit">Créer la catégorie</button>
                </form>
                <?php foreach ($categories as $category): ?>
                    <form method="post" action="/admin/prestations" class="filter-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                        <input type="hidden" name="action" value="update_category">
                        <input type="hidden" name="category_id_update" value="<?= (int) $category['id'] ?>">
                        <p><label for="category_edit_<?= (int) $category['id'] ?>">Nom *</label><br>
                            <input id="category_edit_<?= (int) $category['id'] ?>" name="name" type="text" maxlength="100" required value="<?= htmlspecialchars($category['name']) ?>">
                        </p>
                        <p><label for="category_desc_<?= (int) $category['id'] ?>">Description</label><br>
                            <input id="category_desc_<?= (int) $category['id'] ?>" name="description" type="text" maxlength="500" value="<?= htmlspecialchars($category['description'] ?? '') ?>">
                        </p>
                        <button class="button button-outline" type="submit">Modifier</button>
                    </form>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
    <section aria-labelledby="service-rate-title">
        <h2 id="service-rate-title">Ajouter un tarif</h2>
        <form method="post" action="/admin/prestations">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
            <input type="hidden" name="action" value="create_rate">
            <p><label for="service_id">Prestation *</label><br>
                <select id="service_id" name="service_id" required>
                    <option value="">Choisir une prestation active</option>
                    <?php foreach ($services as $service): ?>
                        <?php if ((int) $service['is_active'] === 1): ?>
                            <option value="<?= (int) $service['id'] ?>" <?= $rateForm['service_id'] === (string) $service['id'] ? 'selected' : '' ?>><?= htmlspecialchars($service['category_name'] . ' · ' . $service['name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label for="unit">Unité de facturation *</label><br>
                <select id="unit" name="unit" required>
                    <option value="heure" <?= $rateForm['unit'] === 'heure' ? 'selected' : '' ?>>Par heure</option>
                    <option value="titre" <?= $rateForm['unit'] === 'titre' ? 'selected' : '' ?>>Par titre</option>
                    <option value="jour" <?= $rateForm['unit'] === 'jour' ? 'selected' : '' ?>>Par jour</option>
                </select>
            </p>
            <p><label for="service_price">Tarif en ariary *</label><br>
                <input id="service_price" name="price" type="number" min="0" step="1" required value="<?= htmlspecialchars($rateForm['price']) ?>">
            </p>
            <p><label for="service_valid_from">Valide à partir du *</label><br>
                <input id="service_valid_from" name="valid_from" type="date" required value="<?= htmlspecialchars($rateForm['valid_from']) ?>">
            </p>
            <p><label for="service_valid_to">Valide jusqu’au (facultatif, inclus)</label><br>
                <input id="service_valid_to" name="valid_to" type="date" value="<?= htmlspecialchars($rateForm['valid_to']) ?>">
            </p>
            <button type="submit">Enregistrer le tarif</button>
        </form>
    </section>
    <?php endif; ?>

    <h2>Catalogue des prestations</h2>
    <form method="get" action="/admin/prestations" class="filter-form">
        <p><label for="service_query">Recherche</label><br>
            <input id="service_query" name="q" type="search" value="<?= htmlspecialchars($query) ?>" placeholder="Nom ou catégorie">
        </p>
        <p><label for="service_category">Catégorie</label><br>
            <select id="service_category" name="category_id">
                <option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="service_sort">Tri</label><br>
            <select id="service_sort" name="sort">
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nom</option>
                <option value="category" <?= $sort === 'category' ? 'selected' : '' ?>>Catégorie</option>
                <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Statut</option>
            </select>
        </p>
        <button class="button" type="submit">Afficher</button>
    </form>
    <?php if ($services === []): ?>
        <div class="empty-state"><p>Aucune prestation n’est configurée pour le moment.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Catégorie</th><th>Prestation</th><th>Description</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($services as $service): ?>
                <tr>
                    <td><?= htmlspecialchars($service['category_name']) ?></td>
                    <td><a href="/admin/prestations/<?= (int) $service['id'] ?>"><?= htmlspecialchars($service['name']) ?></a></td>
                    <td><?= htmlspecialchars($service['description'] ?? '—') ?></td>
                    <td><?= (int) $service['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                    <td><?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?><a class="button button-outline" href="/admin/prestations/<?= (int) $service['id'] ?>/modifier">Modifier</a>
                    <form method="post" action="/admin/prestations/<?= (int) $service['id'] ?>/statut" data-confirm="Changer le statut de cette prestation ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                        <button type="submit" class="button-outline"><?= (int) $service['is_active'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
                    </form><?php else: ?>Lecture seule<?php endif; ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination des prestations">
            <?php
            $params = array_filter([
                'q' => $query,
                'category_id' => $categoryId,
                'sort' => $sort,
                'dir' => strtolower($direction),
            ], static fn ($value): bool => $value !== '' && $value !== null);
            $suffix = $params !== [] ? '&' . http_build_query($params) : '';
            ?>
            <?php if ($page > 1): ?><a class="button button-outline" href="/admin/prestations?page=<?= $page - 1 ?><?= $suffix ?>">Précédente</a><?php endif; ?>
            <span class="page-count">PAGE <?= $page ?> / <?= $totalPages ?> — <?= $totalServices ?> résultat(s)</span>
            <?php if ($page < $totalPages): ?><a class="button button-outline" href="/admin/prestations?page=<?= $page + 1 ?><?= $suffix ?>">Suivante</a><?php endif; ?>
        </nav>
    <?php endif; ?>

    <h2>Tarifs enregistrés</h2>
    <?php if ($rates === []): ?>
        <div class="empty-state"><p>Aucun tarif de prestation n’est configuré pour le moment.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Prestation</th><th>Tarif</th><th>Unité</th><th>Début</th><th>Fin</th></tr></thead>
            <tbody><?php foreach ($rates as $rate): ?>
                <tr>
                    <td><?= htmlspecialchars($rate['category_name'] . ' · ' . $rate['service_name']) ?></td>
                    <td><?= number_format((int) $rate['price'], 0, ',', ' ') ?> Ar</td>
                    <td><?= htmlspecialchars($rate['unit']) ?></td>
                    <td><?= htmlspecialchars($rate['valid_from']) ?></td>
                    <td><?= htmlspecialchars($rate['valid_to'] ?? 'Sans date de fin') ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
