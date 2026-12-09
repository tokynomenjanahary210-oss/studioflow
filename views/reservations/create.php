<?php
$pageTitle = $staffMode ? 'Créer une réservation' : 'Demander une réservation';
require __DIR__ . '/../partials/page_start.php';
$equipmentByRoom = [];
if ($staffMode) {
    foreach ($equipment as $item) {
        $equipmentByRoom[(int) $item['room_id']][] = $item;
    }
}
$selectedRoomId = $staffMode ? (string) $formData['room_id'] : (string) $room['id'];
?>
<main class="content-card form-card">
    <p class="eyebrow"><?= $staffMode ? (($_SESSION['user']['role'] ?? '') === 'administrateur' ? 'ADMINISTRATION' : 'ESPACE GESTIONNAIRE') : 'DEMANDE EN LIGNE' ?></p>
    <h1>
        <?php if ($staffMode): ?>
            Nouvelle réservation pour un client
        <?php else: ?>
            <?= htmlspecialchars($room['building_name']) ?> · <?= htmlspecialchars($room['code']) ?>
        <?php endif; ?>
    </h1>
    <p class="intro">
        <?php if ($staffMode): ?>
            Enregistre une demande faite par téléphone ou sur place avec un client déjà enregistré.
        <?php else: ?>
            Choisis une période. Les instruments sont facultatifs : sélectionne seulement ceux dont tu as besoin.
        <?php endif; ?>
    </p>
    <p class="notice">La demande sera en attente jusqu’à sa confirmation. Aucun tarif n’est encore configuré.</p>

    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="<?= $staffMode ? '/reservations/nouvelle' : '/reservations/nouvelle/' . (int) $room['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">

        <?php if ($staffMode): ?>
            <p><label for="customer_id">Client *</label><br>
                <select id="customer_id" name="customer_id" required>
                    <option value="">Choisir un client</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= $formData['customer_id'] === (string) $customer['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($customer['name']) ?><?= $customer['contact_name'] ? ' · ' . htmlspecialchars($customer['contact_name']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($customers === []): ?><span>Aucun client n’est enregistré. Demande à l’administrateur d’ajouter sa fiche.</span><?php endif; ?>
            </p>
            <p><label for="room_id">Salle *</label><br>
                <select id="room_id" name="room_id" required data-reservation-room>
                    <option value="">Choisir une salle</option>
                    <?php foreach ($rooms as $availableRoom): ?>
                        <option value="<?= (int) $availableRoom['id'] ?>" <?= $formData['room_id'] === (string) $availableRoom['id'] ? 'selected' : '' ?>>Bâtiment <?= htmlspecialchars($availableRoom['building_code']) ?> · <?= htmlspecialchars($availableRoom['code']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label for="origin">Origine de la demande *</label><br>
                <select id="origin" name="origin" required>
                    <option value="presentiel" <?= $formData['origin'] === 'presentiel' ? 'selected' : '' ?>>Sur place</option>
                    <option value="telephone" <?= $formData['origin'] === 'telephone' ? 'selected' : '' ?>>Téléphone</option>
                </select>
            </p>
        <?php endif; ?>

        <p><label for="starts_at">Début *</label><br>
            <input id="starts_at" name="starts_at" type="datetime-local" required value="<?= htmlspecialchars($formData['starts_at']) ?>">
        </p>
        <p><label for="ends_at">Fin *</label><br>
            <input id="ends_at" name="ends_at" type="datetime-local" required value="<?= htmlspecialchars($formData['ends_at']) ?>">
        </p>

        <?php if ($staffMode): ?>
            <h2>Instruments à utiliser (facultatif)</h2>
            <?php if ($equipmentByRoom === []): ?>
                <p class="notice">Aucun instrument n’est encore associé aux salles.</p>
            <?php else: ?>
                <?php foreach ($equipmentByRoom as $equipmentRoomId => $roomItems): ?>
                    <fieldset class="equipment-options" data-room-equipment data-room-id="<?= (int) $equipmentRoomId ?>" <?= $selectedRoomId !== '' && $selectedRoomId !== (string) $equipmentRoomId ? 'hidden' : '' ?>>
                        <legend>Bâtiment <?= htmlspecialchars($roomItems[0]['building_code']) ?> · <?= htmlspecialchars($roomItems[0]['room_code']) ?></legend>
                        <?php foreach ($roomItems as $item): ?>
                            <label class="equipment-option">
                                <input type="checkbox" name="equipment[<?= (int) $equipmentRoomId ?>][]" value="<?= (int) $item['id'] ?>" <?= isset($selectedEquipment[(int) $item['id']]) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($item['name']) ?> <span>· quantité disponible : <?= (int) $item['quantity'] ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php else: ?>
            <fieldset class="equipment-options">
                <legend>Instruments à utiliser (facultatif)</legend>
                <?php if ($equipment === []): ?>
                    <p>Aucun instrument n’est configuré pour cette salle. Tu peux continuer sans instrument.</p>
                <?php else: ?>
                    <?php foreach ($equipment as $item): ?>
                        <label class="equipment-option">
                            <input type="checkbox" name="equipment[]" value="<?= (int) $item['id'] ?>" <?= isset($selectedEquipment[(int) $item['id']]) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($item['name']) ?> <span>· quantité disponible : <?= (int) $item['quantity'] ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </fieldset>
        <?php endif; ?>

        <div class="actions">
            <button type="submit"><?= $staffMode ? 'Enregistrer la réservation' : 'Envoyer ma demande' ?></button>
            <?php if ($staffMode): ?>
                <a href="/reservations">Retour aux réservations</a>
            <?php else: ?>
                <a href="/studios/<?= rawurlencode($room['building_code']) ?>">Retour aux salles</a>
            <?php endif; ?>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
