<?php
$pageTitle = 'Modifier un client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; <span>Modifier</span></nav>
    <p class="eyebrow">GESTION DU STUDIO</p>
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
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p>
            <label for="name">Nom du groupe ou de l’artiste *</label><br>
            <input id="name" name="name" type="text" required
                   value="<?= htmlspecialchars($formData['name']) ?>" <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="error_name"' : '' ?>>
            <?php if (isset($fieldErrors['name'])): ?><span class="field-error" id="error_name"><?= htmlspecialchars($fieldErrors['name']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="contact_name">Nom du contact</label><br>
            <input id="contact_name" name="contact_name" type="text"
                   value="<?= htmlspecialchars($formData['contact_name']) ?>">
        </p>
        <p>
            <label for="email">Adresse e-mail</label><br>
            <input id="email" name="email" type="email"
                   value="<?= htmlspecialchars($formData['email']) ?>" <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="error_email"' : '' ?>>
            <?php if (isset($fieldErrors['email'])): ?><span class="field-error" id="error_email"><?= htmlspecialchars($fieldErrors['email']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel"
                   value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <button class="button" type="submit">Enregistrer les modifications</button>
    </form>

    <p><a href="/clients/<?= (int) $customerId ?>">Annuler et retourner à la fiche</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
