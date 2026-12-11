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
    <?php if (($_GET['verification'] ?? '') === 'envoyee'): ?>
        <p class="notice" role="status">Un nouveau lien de vérification a été demandé.</p>
    <?php endif; ?>
    <?php if (($_GET['verification_requise'] ?? '') === '1'): ?>
        <p class="notice" role="alert">Vérifie ton adresse e-mail avant de créer une réservation.</p>
    <?php endif; ?>
    <?php if (($account['email_verified_at'] ?? null) === null): ?>
        <p class="notice" role="alert">Ton adresse e-mail n’est pas encore vérifiée. Tu ne peux pas réserver.</p>
        <form method="post" action="/renvoyer-verification">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
            <button class="button button-outline" type="submit">Renvoyer le lien</button>
        </form>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><p>Vérifie les informations suivantes :</p><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="/mon-compte">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p><label for="name">Nom affiché *</label><br>
            <input id="name" name="name" type="text" required autocomplete="name" value="<?= htmlspecialchars($formData['name']) ?>" <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="error_name"' : '' ?>>
            <?php if (isset($fieldErrors['name'])): ?><span class="field-error" id="error_name"><?= htmlspecialchars($fieldErrors['name']) ?></span><?php endif; ?>
        </p>
        <?php if (!in_array($_SESSION['user']['role'], ['gestionnaire', 'administrateur'], true)): ?>
        <p><label for="artist_name">Nom du groupe ou de l’artiste *</label><br>
            <input id="artist_name" name="artist_name" type="text" required value="<?= htmlspecialchars($formData['artist_name']) ?>" <?= isset($fieldErrors['artist_name']) ? 'aria-invalid="true" aria-describedby="error_artist_name"' : '' ?>>
            <?php if (isset($fieldErrors['artist_name'])): ?><span class="field-error" id="error_artist_name"><?= htmlspecialchars($fieldErrors['artist_name']) ?></span><?php endif; ?>
        </p>
        <p><label for="contact_name">Nom de la personne à contacter *</label><br>
            <input id="contact_name" name="contact_name" type="text" required autocomplete="name" value="<?= htmlspecialchars($formData['contact_name']) ?>" <?= isset($fieldErrors['contact_name']) ? 'aria-invalid="true" aria-describedby="error_contact_name"' : '' ?>>
            <?php if (isset($fieldErrors['contact_name'])): ?><span class="field-error" id="error_contact_name"><?= htmlspecialchars($fieldErrors['contact_name']) ?></span><?php endif; ?>
        </p>
        <p><label for="email">E-mail du compte *</label><br>
<<<<<<< HEAD
            <input id="email" name="email" type="email" readonly autocomplete="email" value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <p><label for="pending_email">Nouvelle adresse e-mail (facultative)</label><br>
            <input id="pending_email" name="pending_email" type="email" autocomplete="email" value="<?= htmlspecialchars($account['pending_email'] ?? '') ?>">
            <span>L’adresse actuelle reste active jusqu’à confirmation du lien envoyé à la nouvelle adresse.</span>
=======
            <input id="email" name="email" type="email" required autocomplete="email" value="<?= htmlspecialchars($formData['email']) ?>" <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="error_email"' : '' ?>>
            <?php if (isset($fieldErrors['email'])): ?><span class="field-error" id="error_email"><?= htmlspecialchars($fieldErrors['email']) ?></span><?php endif; ?>
>>>>>>> 3de25f5 (affichage des erreur dans les formulaire produit, client, inscription,connexion et profil)
        </p>
        <p><label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <?php endif; ?>
        <fieldset>
            <legend>Changer le mot de passe</legend>
            <p><label for="current_password">Ancien mot de passe</label><br>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" <?= isset($fieldErrors['current_password']) ? 'aria-invalid="true" aria-describedby="error_current_password"' : '' ?>>
                <?php if (isset($fieldErrors['current_password'])): ?><span class="field-error" id="error_current_password"><?= htmlspecialchars($fieldErrors['current_password']) ?></span><?php endif; ?>
            </p>
            <p><label for="new_password">Nouveau mot de passe</label><br>
                <input id="new_password" name="new_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= isset($fieldErrors['new_password']) ? 'aria-invalid="true" aria-describedby="error_new_password"' : '' ?>>
                <?php if (isset($fieldErrors['new_password'])): ?><span class="field-error" id="error_new_password"><?= htmlspecialchars($fieldErrors['new_password']) ?></span><?php endif; ?>
            </p>
            <p><label for="new_password_confirmation">Confirmation du nouveau mot de passe</label><br>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= isset($fieldErrors['new_password_confirmation']) ? 'aria-invalid="true" aria-describedby="error_new_password_confirmation"' : '' ?>>
                <?php if (isset($fieldErrors['new_password_confirmation'])): ?><span class="field-error" id="error_new_password_confirmation"><?= htmlspecialchars($fieldErrors['new_password_confirmation']) ?></span><?php endif; ?>
            </p>
        </fieldset>
        <button type="submit">Enregistrer mon profil</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
