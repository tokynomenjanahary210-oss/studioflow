<?php
$pageTitle = 'Indisponibilités des salles';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow"><?= ($_SESSION['user']['role'] ?? '') === 'administrateur' ? 'ADMINISTRATION' : 'ESPACE GESTIONNAIRE' ?></p>
    <h1>Indisponibilités des salles</h1>
    <p class="intro">Bloque une salle pour une période d’entretien ou une autre indisponibilité. Un créneau déjà réservé ne peut pas être bloqué.</p>

    <?php if (($_GET['created'] ?? '') === '1'): ?><p class="notice" role="status">L’indisponibilité a été enregistrée.</p><?php endif; ?>
    <?php if (($_GET['deleted'] ?? '') === '1'): ?><p class="notice" role="status">L’indisponibilité a été supprimée.</p><?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="/reservations/indisponibilites">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="room_id">Salle *</label><br>
            <select id="room_id" name="room_id" required>
                <option value="">Choisir une salle</option>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= (int) $room['id'] ?>" <?= $formData['room_id'] === (string) $room['id'] ? 'selected' : '' ?>>Bâtiment <?= htmlspecialchars($room['building_code']) ?> · <?= htmlspecialchars($room['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="starts_at">Début *</label><br>
            <input id="starts_at" name="starts_at" type="datetime-local" required value="<?= htmlspecialchars($formData['starts_at']) ?>">
        </p>
        <p><label for="ends_at">Fin *</label><br>
            <input id="ends_at" name="ends_at" type="datetime-local" required value="<?= htmlspecialchars($formData['ends_at']) ?>">
        </p>
        <p><label for="reason">Motif (facultatif)</label><br>
            <input id="reason" name="reason" type="text" maxlength="400" value="<?= htmlspecialchars($formData['reason']) ?>" placeholder="Ex. : entretien de la salle">
        </p>
        <button type="submit">Bloquer cette période</button>
    </form>

    <h2>Périodes bloquées</h2>
    <?php if ($blocks === []): ?>
        <div class="empty-state"><p>Aucune salle n’est bloquée pour le moment.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="customer-table">
            <thead><tr><th>Salle</th><th>Début</th><th>Fin</th><th>Motif</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($blocks as $block): ?>
                <tr>
                    <td><?= htmlspecialchars($block['building_code'] . ' · ' . $block['room_code']) ?></td>
                    <td><?= htmlspecialchars($block['starts_at']) ?></td>
                    <td><?= htmlspecialchars($block['ends_at']) ?></td>
                    <td><?= htmlspecialchars($block['reason'] ?? '—') ?></td>
                    <td><form method="post" action="/reservations/indisponibilites/<?= (int) $block['id'] ?>/supprimer">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                        <button type="submit" class="button-danger">Supprimer</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
    <p><a href="/reservations">Retour aux réservations</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
