<?php
$pageTitle = 'Mon profil client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card form-card">
    <p class="eyebrow">ESPACE CLIENT</p>
    <h1>Mon profil</h1>
    <p class="intro">Ces informations seront utilisées pour tes futures réservations.</p>

    <?php if ($customer === false && !in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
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
        <p><label for="name">Nom affiché *</label><br>
            <input id="name" name="name" type="text" required autocomplete="name" value="<?= htmlspecialchars($formData['name']) ?>">
        </p>
        <?php if (!in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
        <p><label for="artist_name">Nom du groupe ou de l’artiste *</label><br>
            <input id="artist_name" name="artist_name" type="text" required value="<?= htmlspecialchars($formData['artist_name']) ?>">
        </p>
        <p><label for="contact_name">Nom de la personne à contacter *</label><br>
            <input id="contact_name" name="contact_name" type="text" required autocomplete="name" value="<?= htmlspecialchars($formData['contact_name']) ?>">
        </p>
        <p><label for="email">E-mail du compte *</label><br>
            <input id="email" name="email" type="email" required autocomplete="email" value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <p><label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <?php endif; ?>
        <fieldset>
            <legend>Changer le mot de passe</legend>
            <p><label for="current_password">Ancien mot de passe</label><br>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
            </p>
            <p><label for="new_password">Nouveau mot de passe</label><br>
                <input id="new_password" name="new_password" type="password" minlength="8" maxlength="72" autocomplete="new-password">
            </p>
            <p><label for="new_password_confirmation">Confirmation du nouveau mot de passe</label><br>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password">
            </p>
        </fieldset>
        <button type="submit">Enregistrer mon profil</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
