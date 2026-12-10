<?php
$pageTitle = 'Fiche client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; <span>Fiche</span></nav>
    <p class="eyebrow">FICHE CLIENT</p>
    <h1><?= htmlspecialchars($customer['name']) ?></h1>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <p class="notice" role="status">Les informations du client ont été modifiées.</p>
    <?php endif; ?>
    <?php if (($_GET['suppression_bloquee'] ?? '') === '1'): ?>
        <p class="notice" role="alert">Suppression impossible : ce client possède une réservation en attente ou confirmée.</p>
    <?php endif; ?>

    <dl class="detail-list">
        <dt>Contact</dt>
        <dd><?= htmlspecialchars($customer['contact_name'] ?? 'Non renseigné') ?></dd>

        <dt>Email</dt>
        <dd><?= htmlspecialchars($customer['email'] ?? 'Non renseigné') ?></dd>

        <dt>Téléphone</dt>
        <dd><?= htmlspecialchars($customer['phone'] ?? 'Non renseigné') ?></dd>

        <dt>Client créé le</dt>
        <dd><?= htmlspecialchars($customer['created_at']) ?></dd>
    </dl>

    <section aria-labelledby="customer-reservations">
        <h2 id="customer-reservations">Reservations</h2>
        <?php if ($reservations === []): ?>
            <p>Aucune reservation n'est associee a ce client.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="customer-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date / horaire</th>
                            <th>Salle</th>
                            <th>Statut</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td class="mono"><?= (int) $reservation['id'] ?></td>
                                <td><?= htmlspecialchars($reservation['starts_at'] ?? $reservation['session_date']) ?></td>
                                <td><?= $reservation['room_code'] !== null ? htmlspecialchars($reservation['building_code'] . ' / ' . $reservation['room_code']) : 'Historique sans salle' ?></td>
                                <td><?= htmlspecialchars($reservation['status']) ?></td>
                                <td><?= $reservation['total_amount'] !== null ? number_format((int) $reservation['total_amount'], 0, ',', ' ') . ' Ar' : 'Non renseigne' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="actions">
        <?php if (isset($_SESSION['user'])): ?>
            <a class="button" href="/clients/<?= (int) $customer['id'] ?>/modifier">Modifier ce client</a>
        <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?>
            <form method="post" action="/clients/<?= (int) $customer['id'] ?>/supprimer"
                  data-confirm="Supprimer ce client ?">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                <button class="button button-danger" type="submit">Supprimer ce client</button>
            </form>
        <?php endif; ?>
        <?php endif; ?>
        <a href="/clients">Retour à la liste des clients</a>
    </div>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
