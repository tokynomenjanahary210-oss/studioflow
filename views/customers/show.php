<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche client - StudioFlow</title>
</head>
<body>
    <h1><?= htmlspecialchars($customer['name']) ?></h1>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <p role="status">Les informations du client ont été modifiées.</p>
    <?php endif; ?>

    <dl>
        <dt>Contact</dt>
        <dd><?= htmlspecialchars($customer['contact_name'] ?? 'Non renseigné') ?></dd>

        <dt>Email</dt>
        <dd><?= htmlspecialchars($customer['email'] ?? 'Non renseigné') ?></dd>

        <dt>Téléphone</dt>
        <dd><?= htmlspecialchars($customer['phone'] ?? 'Non renseigné') ?></dd>

        <dt>Client créé le</dt>
        <dd><?= htmlspecialchars($customer['created_at']) ?></dd>
    </dl>

    <p><a href="/clients/<?= (int) $customer['id'] ?>/modifier">Modifier ce client</a></p>
    <p><a href="/clients">Retour à la liste des clients</a></p>
</body>
</html>
