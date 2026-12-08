
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des clients - StudioFlow</title>
</head>
<body>

    <h1>Liste des clients</h1>

    <p>Voici les clients enregistrés dans StudioFlow.</p>
    <p><a href="/clients/nouveau">Ajouter un client</a></p>

    <?php if (($_GET['created'] ?? '') === '1'): ?>
        <p role="status">Le client a été créé.</p>
    <?php endif; ?>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom du groupe / artiste</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Fiche</th>
            </tr>
        </thead>

        <tbody>
            <?php if ($customers === []): ?>
                <tr><td colspan="6">Aucun client enregistré.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $customer['id']) ?></td>
                        <td><?= htmlspecialchars($customer['name']) ?></td>
                        <td><?= htmlspecialchars($customer['contact_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($customer['email'] ?? '') ?></td>
                        <td><?= htmlspecialchars($customer['phone'] ?? '') ?></td>
                        <td><a href="/clients/<?= (int) $customer['id'] ?>">Voir la fiche</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination des clients">
            <?php if ($page > 1): ?>
                <a href="/clients?page=<?= $page - 1 ?>">Page précédente</a>
            <?php endif; ?>
            <span>Page <?= $page ?> sur <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="/clients?page=<?= $page + 1 ?>">Page suivante</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

</body>
</html>
