<?php
$pageTitle = 'Mot de passe oublié';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">SÉCURITÉ DU COMPTE</p>
    <h1>Mot de passe oublié</h1>
    <?php if ($sent): ?>
        <p class="notice" role="status">Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.</p>
    <?php endif; ?>
    <form method="post" action="/mot-de-passe-oublie">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
        <p>
            <label for="email">Adresse e-mail</label><br>
            <input id="email" name="email" type="email" required autocomplete="email"
                   value="<?= htmlspecialchars($formData['email']) ?>">
        </p>
        <button class="button" type="submit">Envoyer le lien</button>
    </form>
    <p><a href="/connexion">Retour à la connexion</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
