<?php
$pageTitle = 'Fiche client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <p class="eyebrow">FICHE CLIENT</p>
    <h1><?= htmlspecialchars($customer['name']) ?></h1>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <p class="notice" role="status">Les informations du client ont été modifiées.</p>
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

    <div class="actions">
        <?php if (isset($_SESSION['user'])): ?>
            <a class="button" href="/clients/<?= (int) $customer['id'] ?>/modifier">Modifier ce client</a>
        <?php if (in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
            <form method="post" action="/clients/<?= (int) $customer['id'] ?>/supprimer"
                  onsubmit="return confirm('Supprimer ce client ?');">
                <button class="button button-danger" type="submit">Supprimer ce client</button>
            </form>
        <?php endif; ?>
        <?php endif; ?>
        <a href="/clients">Retour à la liste des clients</a>
    </div>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
