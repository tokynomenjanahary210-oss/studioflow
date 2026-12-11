<?php
$pageTitle = 'Inscription';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">ESPACE CLIENT</p>
    <h1>Créer un compte client</h1>

    <?php if (($_GET['created'] ?? '') === '1'): ?>
        <p class="notice" role="status">Ton compte a été créé.</p>
    <?php endif; ?>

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

    <form method="post" action="/inscription">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p>
            <label for="name">Ton nom de contact *</label><br>
            <input id="name" name="name" type="text" required autocomplete="name"
                   value="<?= htmlspecialchars($formData['name']) ?>" <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="error_name"' : '' ?>>
            <?php if (isset($fieldErrors['name'])): ?><span class="field-error" id="error_name"><?= htmlspecialchars($fieldErrors['name']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="artist_name">Nom du groupe ou de l’artiste *</label><br>
            <input id="artist_name" name="artist_name" type="text" required
                   value="<?= htmlspecialchars($formData['artist_name']) ?>" <?= isset($fieldErrors['artist_name']) ? 'aria-invalid="true" aria-describedby="error_artist_name"' : '' ?>>
            <?php if (isset($fieldErrors['artist_name'])): ?><span class="field-error" id="error_artist_name"><?= htmlspecialchars($fieldErrors['artist_name']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="email">Adresse e-mail *</label><br>
            <input id="email" name="email" type="email" required autocomplete="email"
                   value="<?= htmlspecialchars($formData['email']) ?>" <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="error_email"' : '' ?>>
            <?php if (isset($fieldErrors['email'])): ?><span class="field-error" id="error_email"><?= htmlspecialchars($fieldErrors['email']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="phone">Téléphone</label><br>
            <input id="phone" name="phone" type="tel" autocomplete="tel"
                   value="<?= htmlspecialchars($formData['phone']) ?>">
        </p>
        <p>
            <label for="password">Mot de passe *</label><br>
            <input id="password" name="password" type="password" required autocomplete="new-password" <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="error_password"' : '' ?>>
            <?php if (isset($fieldErrors['password'])): ?><span class="field-error" id="error_password"><?= htmlspecialchars($fieldErrors['password']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="password_confirmation">Confirmer le mot de passe *</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password" <?= isset($fieldErrors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="error_password_confirmation"' : '' ?>>
            <?php if (isset($fieldErrors['password_confirmation'])): ?><span class="field-error" id="error_password_confirmation"><?= htmlspecialchars($fieldErrors['password_confirmation']) ?></span><?php endif; ?>
        </p>
        <button class="button" type="submit">Créer mon compte</button>
    </form>

    <p><a href="/connexion">J’ai déjà un compte</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
