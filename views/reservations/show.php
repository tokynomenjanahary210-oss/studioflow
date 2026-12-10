<?php
$pageTitle = 'Reservation #' . (int) $reservation['id'];
$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmee',
    'terminee' => 'Terminee',
    'annulee' => 'Annulee',
];
$originLabels = [
    'en_ligne' => 'En ligne',
    'presentiel' => 'Presentiel',
    'telephone' => 'Telephone',
];
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; <span>Fiche</span></nav>
    <p class="eyebrow">RESERVATION #<?= (int) $reservation['id'] ?></p>
    <h1>D&eacute;tail de la r&eacute;servation</h1>

    <dl class="detail-list">
        <dt>Client</dt>
        <dd><?= htmlspecialchars($reservation['customer_name']) ?></dd>

        <dt>Salle</dt>
        <dd><?= $reservation['room_code'] !== null
            ? htmlspecialchars($reservation['building_code'] . ' / ' . $reservation['room_code'])
            : 'Historique sans salle' ?></dd>

        <dt>Date historique</dt>
        <dd><?= htmlspecialchars($reservation['session_date']) ?></dd>

        <dt>Debut</dt>
        <dd><?= $reservation['starts_at'] !== null ? htmlspecialchars($reservation['starts_at']) : 'Non renseigne' ?></dd>

        <dt>Fin</dt>
        <dd><?= $reservation['ends_at'] !== null ? htmlspecialchars($reservation['ends_at']) : 'Non renseignee' ?></dd>

        <dt>Origine</dt>
        <dd><?= htmlspecialchars($originLabels[$reservation['origin']] ?? 'Historique') ?></dd>

        <dt>Statut</dt>
        <dd><?= htmlspecialchars($statusLabels[$reservation['status']] ?? $reservation['status']) ?></dd>

        <dt>Tarif horaire applique</dt>
        <dd><?= $reservation['price_per_hour'] !== null
            ? number_format((int) $reservation['price_per_hour'], 0, ',', ' ') . ' Ar/h'
            : 'Non renseigne' ?></dd>

        <dt>Total enregistre</dt>
        <dd><?= $reservation['total_amount'] !== null
            ? number_format((int) $reservation['total_amount'], 0, ',', ' ') . ' Ar'
            : 'Non renseigne' ?></dd>
    </dl>

    <h2>Equipements</h2>
    <?php if ($equipment === []): ?>
        <p>Aucun equipement selectionne.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($equipment as $item): ?>
                <li><?= htmlspecialchars($item['name']) ?> (quantite <?= (int) $item['quantity'] ?>)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Historique des statuts</h2>
    <?php if ($statusHistory === []): ?>
        <p>Aucun changement de statut enregistré.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($statusHistory as $history): ?>
                <li>
                    <?= htmlspecialchars($statusLabels[$history['old_status']] ?? $history['old_status']) ?>
                    &rarr;
                    <?= htmlspecialchars($statusLabels[$history['new_status']] ?? $history['new_status']) ?>
                    par <?= htmlspecialchars($history['user_name'] ?? 'Utilisateur supprimé') ?>
                    le <?php
                    $historyDate = DateTimeImmutable::createFromFormat(
                        'Y-m-d H:i:s',
                        (string) $history['created_at'],
                        new DateTimeZone('UTC')
                    );
                    echo htmlspecialchars($historyDate === false
                        ? (string) $history['created_at']
                        : $historyDate->setTimezone(new DateTimeZone('Indian/Antananarivo'))->format('Y-m-d H:i:s'));
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Prestations</h2>
    <?php if ($services === []): ?>
        <p>Aucune prestation selectionnee.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($services as $service): ?>
                <li>
                    <?= htmlspecialchars($service['name']) ?> :
                    <?= (int) $service['quantity'] ?> <?= htmlspecialchars($service['unit']) ?>
                    &times; <?= number_format((int) $service['unit_price'], 0, ',', ' ') ?> Ar
                    = <?= number_format((int) $service['total_price'], 0, ',', ' ') ?> Ar
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php
    $canModify = in_array($reservation['status'], ['en_attente', 'confirmee'], true)
        && $reservation['starts_at'] !== null
        && $reservation['starts_at'] > (new DateTimeImmutable('now', new DateTimeZone('Indian/Antananarivo')))->format('Y-m-d H:i:s');
    ?>
    <?php if ($canModify): ?>
        <p><a class="button" href="/reservations/<?= (int) $reservation['id'] ?>/modifier">Modifier la r&eacute;servation</a></p>
    <?php endif; ?>
    <p><a class="button button-outline" href="/reservations">Retour aux reservations</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
