<?php
$pageTitle = 'Équipements des salles';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Instruments par salle</h1>
    <p class="intro">Ajoute les instruments réellement disponibles dans chaque salle et indique leur quantité. Les clients pourront ensuite choisir ceux dont ils ont besoin.</p>

    <?php if (isset($_GET['enregistre'])): ?>
        <p class="notice" role="status">L’équipement de la salle a été enregistré.</p>
    <?php elseif (isset($_GET['misajour'])): ?>
        <p class="notice" role="status">L’instrument a été retiré de cette salle.</p>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="/admin/equipements" class="equipment-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="room_id">Salle *</label><br>
            <select id="room_id" name="room_id" required>
                <option value="">Choisir une salle</option>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= (int) $room['id'] ?>" <?= $formData['room_id'] === (string) $room['id'] ? 'selected' : '' ?>>Bâtiment <?= htmlspecialchars($room['building_code']) ?> · <?= htmlspecialchars($room['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="equipment_id">Instrument déjà enregistré</label><br>
            <select id="equipment_id" name="equipment_id">
                <option value="">Aucun — créer un instrument ci-dessous</option>
                <?php foreach ($equipment as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $formData['equipment_id'] === (string) $item['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="new_equipment">Ou nouveau nom d’instrument</label><br>
            <input id="new_equipment" name="new_equipment" type="text" maxlength="100" value="<?= htmlspecialchars($formData['new_equipment']) ?>" placeholder="Ex. : clavier numérique">
        </p>
        <p><label for="quantity">Quantité dans cette salle *</label><br>
            <input id="quantity" name="quantity" type="number" min="1" max="99" required value="<?= htmlspecialchars($formData['quantity']) ?>">
        </p>
        <button type="submit">Enregistrer l’instrument dans la salle</button>
    </form>

    <h2>Équipements configurés</h2>
    <?php if ($assignments === []): ?>
        <div class="empty-state"><p>Aucun instrument n’a encore été associé aux salles.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Salle</th><th>Instrument</th><th>Quantité</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($assignments as $assignment): ?>
                <tr>
                    <td><?= htmlspecialchars($assignment['building_code'] . ' · ' . $assignment['room_code']) ?></td>
                    <td><?= htmlspecialchars($assignment['equipment_name']) ?></td>
                    <td><?= (int) $assignment['quantity'] ?></td>
                    <td><form method="post" action="/admin/equipements/<?= (int) $assignment['room_id'] ?>/<?= (int) $assignment['equipment_id'] ?>/supprimer">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                        <button type="submit" class="button-danger">Retirer</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
    <p><a href="/studios">Voir le catalogue public</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
