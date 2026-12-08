<?php
$pageTitle = 'Inscription';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">ESPACE ÉQUIPE</p>
    <h1>Créer un compte StudioFlow</h1>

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
        <p>
            <label for="name">Nom *</label><br>
            <input id="name" name="name" type="text" required autocomplete="name"
                   value="<?= htmlspecialchars($formData['name']) ?>">
        </p>
        <p>
            <label for="email">Adresse e-mail *</label><br>
            <input id="email" name="email" type="email" required autocomplete="email"
                   value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <p>
            <label for="password">Mot de passe *</label><br>
            <input id="password" name="password" type="password" required autocomplete="new-password">
        </p>
        <p>
            <label for="password_confirmation">Confirmer le mot de passe *</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   autocomplete="new-password">
        </p>
        <button class="button" type="submit">Créer mon compte</button>
    </form>

    <p><a href="/connexion">J’ai déjà un compte</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
