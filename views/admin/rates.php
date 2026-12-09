<?php
$pageTitle = 'Tarifs horaires';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Tarifs horaires</h1>
    <p class="intro">Configure un tarif par défaut pour un bâtiment ou un tarif particulier pour une salle. Le tarif particulier s’appliquera à la salle pendant sa période de validité.</p>
    <p class="notice">Aucun montant n’est prérempli. Saisis uniquement les tarifs réels du studio. Les montants sont en ariary par heure.</p>

    <?php if (($_GET['created'] ?? '') === '1'): ?><p class="notice" role="status">Le tarif a été enregistré.</p><?php endif; ?>
    <?php if (($_GET['deleted'] ?? '') === '1'): ?><p class="notice" role="status">Le tarif a été supprimé.</p><?php endif; ?>
    <?php if (($_GET['utilise'] ?? '') === '1'): ?><p class="notice" role="alert">Ce tarif est lié à une réservation et ne peut pas être supprimé.</p><?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="/admin/tarifs">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="rate_target">Bâtiment ou salle *</label><br>
            <select id="rate_target" name="rate_target" required>
                <option value="">Choisir</option>
                <?php foreach ($buildings as $building): ?>
                    <option value="building:<?= (int) $building['id'] ?>" <?= $formData['rate_target'] === 'building:' . $building['id'] ? 'selected' : '' ?>>Bâtiment <?= htmlspecialchars($building['code']) ?> · tarif par défaut</option>
                <?php endforeach; ?>
                <?php foreach ($rooms as $room): ?>
                    <option value="room:<?= (int) $room['id'] ?>" <?= $formData['rate_target'] === 'room:' . $room['id'] ? 'selected' : '' ?>>Salle <?= htmlspecialchars($room['building_code'] . ' · ' . $room['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="price">Tarif (ariary par heure) *</label><br>
            <input id="price" name="price" type="number" min="0" step="1" required value="<?= htmlspecialchars($formData['price']) ?>">
        </p>
        <p><label for="valid_from">Valide à partir du *</label><br>
            <input id="valid_from" name="valid_from" type="date" required value="<?= htmlspecialchars($formData['valid_from']) ?>">
        </p>
        <p><label for="valid_to">Valide jusqu’au (facultatif, inclus)</label><br>
            <input id="valid_to" name="valid_to" type="date" value="<?= htmlspecialchars($formData['valid_to']) ?>">
        </p>
        <button type="submit">Enregistrer le tarif</button>
    </form>

    <h2>Tarifs enregistrés</h2>
    <?php if ($rates === []): ?>
        <div class="empty-state"><p>Aucun tarif n’est configuré pour le moment.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Cible</th><th>Montant par heure</th><th>Début</th><th>Fin</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($rates as $rate): ?>
                <tr>
                    <td><?= $rate['scope'] === 'building' ? 'Bâtiment ' : 'Salle ' ?><?= htmlspecialchars($rate['target_code']) ?><?= $rate['scope'] === 'building' ? ' · défaut' : '' ?></td>
                    <td><?= number_format((int) $rate['price'], 0, ',', ' ') ?> Ar</td>
                    <td><?= htmlspecialchars($rate['valid_from']) ?></td>
                    <td><?= htmlspecialchars($rate['valid_to'] ?? 'Sans date de fin') ?></td>
                    <td><form method="post" action="/admin/tarifs/<?= htmlspecialchars($rate['scope']) ?>/<?= (int) $rate['id'] ?>/supprimer">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                        <button type="submit" class="button-danger">Supprimer</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
