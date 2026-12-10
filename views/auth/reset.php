<?php
$pageTitle = 'Réinitialiser le mot de passe';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">SÉCURITÉ DU COMPTE</p>
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if ($errors !== []): ?>
        <div role="alert"><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <form method="post" action="/reinitialiser">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <p>
            <label for="password">Nouveau mot de passe *</label><br>
            <input id="password" name="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
        </p>
        <p>
            <label for="password_confirmation">Confirmation *</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
        </p>
        <button class="button" type="submit">Changer le mot de passe</button>
    </form>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
