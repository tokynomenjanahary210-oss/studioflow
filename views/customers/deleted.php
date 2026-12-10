<?php
$pageTitle = 'Clients supprimés';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; <span>Supprimés</span>
    </nav>
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Clients supprimés</h1>
    <?php if (($_GET['supprime'] ?? '') === '1'): ?>
        <p class="notice" role="status">Le client a été supprimé définitivement.</p>
    <?php endif; ?>
    <?php if (($_GET['suppression_bloquee'] ?? '') === '1'): ?>
        <p class="notice" role="alert">Suppression bloquée : ce client possède encore des réservations.</p>
    <?php endif; ?>
    <?php if ($customers === []): ?>
        <p>Aucun client supprimé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="customer-table">
                <thead><tr><th>Groupe / artiste</th><th>Contact</th><th>Suppression</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= htmlspecialchars($customer['name']) ?></td>
                        <td><?= htmlspecialchars($customer['contact_name'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($customer['deleted_at']) ?></td>
                        <td>
                            <form method="post" action="/clients/supprimes/<?= (int) $customer['id'] ?>" data-confirm="Supprimer définitivement ce client ?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                                <button class="button button-danger" type="submit">Supprimer définitivement</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p><a href="/clients">Retour aux clients</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
