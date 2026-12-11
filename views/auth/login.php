<?php
$pageTitle = $loginMode === 'staff' ? 'Connexion équipe' : 'Connexion client';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow"><?= $loginMode === 'staff' ? 'ESPACE ÉQUIPE' : 'ESPACE CLIENT' ?></p>
    <h1><?= $loginMode === 'staff' ? 'Connexion administrateur ou gestionnaire' : 'Connexion client' ?></h1>

    <?php if (($_GET['besoin'] ?? '') === 'connexion'): ?>
        <p class="notice" role="status">Connecte-toi pour accéder à cette page.</p>
    <?php endif; ?>

    <?php if (($_GET['deconnexion'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Tu es déconnecté.</p>
    <?php endif; ?>

    <?php if (($_GET['inscription'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Ton compte a été créé. Tu peux te connecter.</p>
    <?php endif; ?>
    <?php if (($_GET['motdepasse'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Ton mot de passe a été changé. Tu peux te connecter.</p>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div role="alert">
            <p><?= htmlspecialchars($errors[0]) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($loginAction) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p>
            <label for="email">Adresse e-mail</label><br>
            <input id="email" name="email" type="email" required autocomplete="email"
                   value="<?= htmlspecialchars($formData['email']) ?>" <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="error_email"' : '' ?>>
            <?php if (isset($fieldErrors['email'])): ?><span class="field-error" id="error_email"><?= htmlspecialchars($fieldErrors['email']) ?></span><?php endif; ?>
        </p>
        <p>
            <label for="password">Mot de passe</label><br>
            <input id="password" name="password" type="password" required autocomplete="current-password" <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="error_password"' : '' ?>>
            <?php if (isset($fieldErrors['password'])): ?><span class="field-error" id="error_password"><?= htmlspecialchars($fieldErrors['password']) ?></span><?php endif; ?>
        </p>
        <button class="button" type="submit">Se connecter</button>
    </form>

    <?php if ($loginMode === 'staff'): ?>
        <p><a href="/connexion">Connexion client</a></p>
        <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <?php else: ?>
        <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
        <p><a href="/inscription">Créer un compte client</a></p>
        <p><a href="/connexion/equipe">Connexion administrateur ou gestionnaire</a></p>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
