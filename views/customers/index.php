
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

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom du groupe / artiste</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Téléphone</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $customer['id']) ?></td>
                    <td><?= htmlspecialchars($customer['name']) ?></td>
                    <td><?= htmlspecialchars($customer['contact_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($customer['email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($customer['phone'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>
