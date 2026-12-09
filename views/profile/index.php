<?php
$pageTitle = 'Mon profil client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">ESPACE CLIENT</p>
    <h1>Mon profil</h1>
    <p class="intro">Ces informations seront utilisées pour tes futures réservations.</p>

    <?php if ($customer === false): ?>
        <p class="notice">
            <?php if (($_GET['profil_requis'] ?? '') === '1'): ?>
                Complète ce profil avant d’envoyer une demande de réservation.
            <?php else: ?>
                Complète ton profil de groupe ou d’artiste pour le lier à ton compte.
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if (($_GET['enregistre'] ?? '') === '1'): ?>
        <p class="notice" role="status">Ton profil a été enregistré.</p>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="/mon-compte">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="artist_name">Nom du groupe ou de l’artiste *</label><br>
            <input id="artist_name" name="artist_name" type="text" required value="<?= htmlspecialchars($formData['artist_name']) ?>">
        </p>
        <p><label for="contact_name">Nom de la personne à contacter *</label><br>
            <input id="contact_name" name="contact_name" type="text" required autocomplete="name" value="<?= htmlspecialchars($formData['contact_name']) ?>">
        </p>
        <p><label for="email">E-mail du compte</label><br>
            <input id="email" type="email" value="<?= htmlspecialchars($_SESSION['user']['email']) ?>" disabled>
        </p>
        <p><label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <button type="submit">Enregistrer mon profil</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
