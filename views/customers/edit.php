<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un client - StudioFlow</title>
</head>
<body>
    <h1>Modifier un client</h1>

    <?php if ($errors !== []): ?>
        <div role="alert">
            <p>Vérifie les informations suivantes :</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/clients/<?= (int) $customerId ?>/modifier">
        <p>
            <label for="name">Nom du groupe ou de l’artiste *</label><br>
            <input id="name" name="name" type="text" required
                   value="<?= htmlspecialchars($formData['name']) ?>">
        </p>
        <p>
            <label for="contact_name">Nom du contact</label><br>
            <input id="contact_name" name="contact_name" type="text"
                   value="<?= htmlspecialchars($formData['contact_name']) ?>">
        </p>
        <p>
            <label for="email">Adresse e-mail</label><br>
            <input id="email" name="email" type="email"
                   value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <p>
            <label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel"
                   value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <button type="submit">Enregistrer les modifications</button>
    </form>

    <p><a href="/clients/<?= (int) $customerId ?>">Annuler et retourner à la fiche</a></p>
</body>
</html>
