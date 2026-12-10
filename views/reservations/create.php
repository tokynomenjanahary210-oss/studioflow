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
    <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; <span>Créer</span></nav>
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
            Enregistre une demande faite par téléphone ou sur place. Choisis le début et le nombre entier d’heures ; la fin sera calculée.
        <?php else: ?>
            Choisis l’heure de début et la durée en heures. Les instruments sont facultatifs : sélectionne seulement ceux dont tu as besoin.
        <?php endif; ?>
    </p>
    <p class="notice">La demande sera en attente jusqu’à sa confirmation. Si un tarif est configuré pour cette date, il sera enregistré avec la réservation.</p>

    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="<?= $staffMode ? '/reservations/nouvelle' : '/reservations/nouvelle/' . (int) $room['id'] ?>" data-rate-quote data-fixed-room-id="<?= $staffMode ? '' : (int) $room['id'] ?>">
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
        <p><label for="duration_hours">Durée en heures *</label><br>
            <input id="duration_hours" name="duration_hours" type="number" min="1" step="1" required value="<?= htmlspecialchars($formData['duration_hours']) ?>">
            <span>La fin sera calculée automatiquement à partir de l’heure de début.</span>
        </p>
        <p class="notice" id="rate-quote" role="status">Choisis la date de début pour afficher le tarif applicable.</p>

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

        <fieldset class="equipment-options">
            <legend>Prestations facultatives</legend>
            <?php if ($services === []): ?>
                <p>Aucune prestation n’est proposée pour le moment. Tu peux continuer sans en choisir.</p>
            <?php else: ?>
                <p>Choisis uniquement les prestations dont tu as besoin. Leur tarif dépend de la date et de leur unité.</p>
                <?php foreach ($services as $service): ?>
                    <label class="equipment-option">
                        <input type="checkbox" name="services[]" value="<?= (int) $service['id'] ?>" <?= isset($selectedServices[(int) $service['id']]) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($service['category_name']) ?> · <?= htmlspecialchars($service['name']) ?>
                        <?php if ($service['description'] !== null && $service['description'] !== ''): ?><span>· <?= htmlspecialchars($service['description']) ?></span><?php endif; ?>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </fieldset>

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
