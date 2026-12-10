<?php
$pageTitle = 'Modifier la reservation #' . (int) $reservationId;
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; <span>Modifier</span></nav>
    <p class="eyebrow">RESERVATION #<?= (int) $reservationId ?></p>
    <h1>Modifier la r&eacute;servation</h1>

    <?php if ($errors !== []): ?>
        <div role="alert">
            <p>V&eacute;rifie les informations suivantes :</p>
            <ul>
                <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/reservations/<?= (int) $reservationId ?>/modifier">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">

        <?php if ($role !== 'utilisateur'): ?>
            <p>
                <label for="customer_id">Client *</label><br>
                <select id="customer_id" name="customer_id" required>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (int) $formData['customer_id'] === (int) $customer['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($customer['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>
        <?php endif; ?>

        <p>
            <label for="room_id">Salle *</label><br>
            <select id="room_id" name="room_id" required>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= (int) $room['id'] ?>" <?= (int) $formData['room_id'] === (int) $room['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($room['building_code'] . ' / ' . $room['code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <?php if ($role !== 'utilisateur'): ?>
            <p>
                <label for="origin">Origine *</label><br>
                <select id="origin" name="origin" required>
                    <?php foreach (['presentiel' => 'Pr&eacute;sentiel', 'telephone' => 'T&eacute;l&eacute;phone', 'en_ligne' => 'En ligne'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $formData['origin'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
        <?php endif; ?>

        <p>
            <label for="starts_at">Date et heure de debut *</label><br>
            <input id="starts_at" name="starts_at" type="datetime-local" required value="<?= htmlspecialchars($formData['starts_at']) ?>">
        </p>
        <p>
            <label for="duration_hours">Dur&eacute;e en heures *</label><br>
            <input id="duration_hours" name="duration_hours" type="number" min="1" step="1" required value="<?= htmlspecialchars($formData['duration_hours']) ?>">
        </p>

        <fieldset>
            <legend>Equipements disponibles</legend>
            <?php foreach ($equipment as $item): ?>
                <?php if ((int) $item['room_id'] === (int) $formData['room_id']): ?>
                    <label>
                        <input type="checkbox" name="equipment[]" value="<?= (int) $item['id'] ?>" <?= isset($selectedEquipment[(int) $item['id']]) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($item['name']) ?>
                    </label>
                <?php endif; ?>
            <?php endforeach; ?>
        </fieldset>

        <fieldset>
            <legend>Prestations</legend>
            <?php foreach ($services as $service): ?>
                <label>
                    <input type="checkbox" name="services[]" value="<?= (int) $service['id'] ?>" <?= isset($selectedServices[(int) $service['id']]) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($service['name']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <button class="button" type="submit">Enregistrer la modification</button>
    </form>
    <p><a href="/reservations/<?= (int) $reservationId ?>">Annuler et revenir au d&eacute;tail</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
