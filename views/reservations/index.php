<?php
$isClient = $role === 'utilisateur';
$pageTitle = $isClient ? 'Mes réservations' : 'Réservations du studio';
$statusLabels = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'terminee' => 'Terminée',
    'annulee' => 'Annulée',
];
$originLabels = ['en_ligne' => 'En ligne', 'presentiel' => 'Sur place', 'telephone' => 'Téléphone'];
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <div class="page-heading">
        <div>
            <p class="eyebrow"><?= $isClient ? 'ESPACE CLIENT' : ($role === 'gestionnaire' ? 'ESPACE GESTIONNAIRE' : 'ADMINISTRATION') ?></p>
            <h1><?= $isClient ? 'Mes réservations' : 'Demandes de réservation' ?></h1>
            <p class="intro"><?= $isClient ? 'Retrouve tes demandes et leur état.' : 'Consulte les demandes et confirme ou annule celles qui sont en attente.' ?></p>
        </div>
        <?php if ($isClient): ?>
            <a class="button" href="/studios">Choisir une salle</a>
        <?php else: ?>
            <a class="button" href="/reservations/nouvelle">Créer une réservation</a>
        <?php endif; ?>
    </div>

    <?php if (($_GET['created'] ?? '') === '1'): ?><p class="notice" role="status"><?= $isClient ? 'Ta demande a été envoyée au studio.' : 'La réservation a été enregistrée.' ?></p><?php endif; ?>
    <?php if (($_GET['connexion'] ?? '') === 'ok'): ?><p class="notice" role="status">Connexion équipe réussie.</p><?php endif; ?>
    <?php if (($_GET['misajour'] ?? '') === '1'): ?><p class="notice" role="status">Le statut de la demande a été mis à jour.</p><?php endif; ?>
    <?php if (($_GET['annulee'] ?? '') === '1'): ?><p class="notice" role="status">Ta demande a été annulée.</p><?php endif; ?>
    <?php if (($_GET['annulation_impossible'] ?? '') === '1'): ?><p class="notice" role="alert">Cette demande ne t’appartient pas ou elle n’est plus en attente.</p><?php endif; ?>
    <?php if (($_GET['conflit'] ?? '') === '1'): ?><p class="notice" role="alert">Le créneau n’a pas pu être confirmé car la salle est déjà réservée.</p><?php endif; ?>
    <?php if (($_GET['deja_traitee'] ?? '') === '1'): ?><p class="notice" role="status">Cette demande n’est plus en attente ou n’existe pas.</p><?php endif; ?>

    <form method="get" action="/reservations" class="filter-form" data-search-debounce>
        <p>
            <label for="reservation_query">Recherche</label><br>
            <input id="reservation_query" name="q" type="search" value="<?= htmlspecialchars($query) ?>" placeholder="Client, salle, identifiant">
        </p>
        <p>
            <label for="reservation_status">Statut</label><br>
            <select id="reservation_status" name="status">
                <option value="">Tous</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="reservation_from">Du</label><br><input id="reservation_from" name="from" type="date" value="<?= htmlspecialchars($from) ?>"></p>
        <p><label for="reservation_to">Au</label><br><input id="reservation_to" name="to" type="date" value="<?= htmlspecialchars($to) ?>"></p>
        <p>
            <label for="reservation_sort">Tri</label><br>
            <select id="reservation_sort" name="sort">
                <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Date</option>
                <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Identifiant</option>
                <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Statut</option>
                <option value="total" <?= $sort === 'total' ? 'selected' : '' ?>>Montant</option>
            </select>
            <select name="dir" aria-label="Direction du tri">
                <option value="desc" <?= strtolower($direction) === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                <option value="asc" <?= strtolower($direction) === 'asc' ? 'selected' : '' ?>>Croissant</option>
            </select>
        </p>
        <button class="button" type="submit">Filtrer</button>
        <?php if ($filterParams !== ''): ?><a class="button button-outline" href="/reservations">Effacer</a><?php endif; ?>
    </form>

    <?php if ($reservations === []): ?>
        <div class="empty-state">
            <p class="eyebrow">AUCUNE RÉSERVATION</p>
            <h2><?= $filterParams !== '' ? 'Aucune réservation ne correspond aux filtres' : ($isClient ? 'Tu n’as pas encore de demande' : 'Aucune demande à afficher') ?></h2>
            <?php if ($isClient): ?><p>Choisis une salle pour envoyer ta première demande.</p><a class="button" href="/studios">Découvrir les studios</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="reservation-list">
            <?php foreach ($reservations as $reservation): ?>
                <article class="reservation-card">
                    <div>
                        <p class="eyebrow">DEMANDE #<?= (int) $reservation['id'] ?></p>
                        <h2><?= htmlspecialchars($reservation['building_code'] !== null ? 'Bâtiment ' . $reservation['building_code'] . ' · ' . $reservation['room_code'] : 'Réservation historique') ?></h2>
                        <?php if (!$isClient): ?>
                            <p>Client : <?= htmlspecialchars($reservation['customer_name']) ?></p>
                            <?php if ($reservation['contact_name'] !== null): ?><p>Contact : <?= htmlspecialchars($reservation['contact_name']) ?><?= $reservation['phone'] ? ' · ' . htmlspecialchars($reservation['phone']) : '' ?></p><?php endif; ?>
                        <?php endif; ?>
                        <p>Horaire : <?= htmlspecialchars($reservation['starts_at'] ?? $reservation['session_date']) ?><?= $reservation['ends_at'] !== null ? ' – ' . htmlspecialchars($reservation['ends_at']) : '' ?></p>
                        <?php if ($reservation['starts_at'] !== null && $reservation['ends_at'] !== null): ?>
                            <?php
                            $durationHours = null;
                            $timeZone = new DateTimeZone('Indian/Antananarivo');
                            $bookingStart = new DateTimeImmutable($reservation['starts_at'], $timeZone);
                            $bookingEnd = new DateTimeImmutable($reservation['ends_at'], $timeZone);
                            $durationHours = (int) (($bookingEnd->getTimestamp() - $bookingStart->getTimestamp()) / 3600);
                            ?>
                            <p>Durée : <?= $durationHours ?> h</p>
                        <?php endif; ?>
                        <?php if ($reservation['price_per_hour'] !== null && $reservation['total_amount'] !== null): ?>
                            <?php $roomSubtotal = (int) $reservation['total_amount'] - (int) ($reservation['service_total'] ?? 0); ?>
                            <p>Salle : <?= number_format((int) $reservation['price_per_hour'], 0, ',', ' ') ?> Ar/h<?= $durationHours !== null ? ' × ' . $durationHours . ' h' : '' ?> · <?= number_format($roomSubtotal, 0, ',', ' ') ?> Ar</p>
                        <?php elseif ($reservation['room_id'] ?? null): ?>
                            <p>Tarif de la salle non configuré au moment de la demande.</p>
                        <?php endif; ?>
                        <?php if ($reservation['equipment_names'] !== null): ?><p>Instruments choisis : <?= htmlspecialchars($reservation['equipment_names']) ?></p><?php endif; ?>
                        <?php if ($reservation['service_names'] !== null): ?><p>Prestations choisies : <?= htmlspecialchars($reservation['service_names']) ?></p><p>Total des prestations : <?= number_format((int) $reservation['service_total'], 0, ',', ' ') ?> Ar</p><?php endif; ?>
                        <?php if ($reservation['total_amount'] !== null): ?><p><strong>Total enregistré : <?= number_format((int) $reservation['total_amount'], 0, ',', ' ') ?> Ar</strong></p><?php endif; ?>
                        <p>Origine : <?= htmlspecialchars($originLabels[$reservation['origin']] ?? 'Historique') ?></p>
                    </div>
                    <div class="reservation-state">
                        <span class="status-pill status-<?= htmlspecialchars($reservation['status']) ?>"><?= htmlspecialchars($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span>
                        <p><a href="/reservations/<?= (int) $reservation['id'] ?>">Voir le detail</a></p>
                        <?php if (!$isClient && $reservation['status'] === 'en_attente'): ?>
                            <div class="reservation-actions">
                                <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/statut">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                    <input type="hidden" name="status" value="confirmee">
                                    <button type="submit">Confirmer</button>
                                </form>
                                <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/statut" data-confirm="Annuler cette réservation ?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                    <input type="hidden" name="status" value="annulee">
                                    <button type="submit" class="button-danger">Annuler</button>
                                </form>
                            </div>
                        <?php elseif (!$isClient && $reservation['status'] === 'confirmee'): ?>
                            <div class="reservation-actions">
                                <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/statut">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                    <input type="hidden" name="status" value="terminee">
                                    <button type="submit">Terminer</button>
                                </form>
                                <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/statut" data-confirm="Annuler cette réservation ?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                    <input type="hidden" name="status" value="annulee">
                                    <button type="submit" class="button-danger">Annuler</button>
                                </form>
                            </div>
                        <?php elseif ($isClient && $reservation['status'] === 'en_attente'): ?>
                            <form method="post" action="/reservations/<?= (int) $reservation['id'] ?>/annuler" data-confirm="Annuler cette demande de réservation ?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                <button type="submit" class="button-danger">Annuler ma demande</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination des réservations">
            <?php $prefix = $filterParams !== '' ? $filterParams . '&' : ''; ?>
            <?php if ($page > 1): ?><a class="button button-outline" href="/reservations?<?= $prefix ?>page=<?= $page - 1 ?>">Page précédente</a><?php endif; ?>
            <span class="page-count">PAGE <?= $page ?> / <?= $totalPages ?> - <?= $totalReservations ?> résultat(s)</span>
            <?php if ($page < $totalPages): ?><a class="button button-outline" href="/reservations?<?= $prefix ?>page=<?= $page + 1 ?>">Page suivante</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
