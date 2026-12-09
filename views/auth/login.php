<?php
$pageTitle = 'Connexion';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">ESPACE STUDIOFLOW</p>
    <h1>Connexion à StudioFlow</h1>

    <?php if (($_GET['besoin'] ?? '') === 'connexion'): ?>
        <p class="notice" role="status">Connecte-toi pour accéder à cette page.</p>
    <?php endif; ?>

    <?php if (($_GET['deconnexion'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Tu es déconnecté.</p>
    <?php endif; ?>

    <?php if (($_GET['inscription'] ?? '') === 'ok'): ?>
        <p class="notice" role="status">Ton compte a été créé. Tu peux te connecter.</p>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div role="alert">
            <p><?= htmlspecialchars($errors[0]) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="/connexion">
        <p>
            <label for="email">Adresse e-mail</label><br>
            <input id="email" name="email" type="email" required autocomplete="email"
                   value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <p>
            <label for="password">Mot de passe</label><br>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </p>
        <button class="button" type="submit">Se connecter</button>
    </form>

    <p><a href="/inscription">Créer un compte</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
