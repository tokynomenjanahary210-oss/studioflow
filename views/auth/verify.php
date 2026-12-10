<?php
$pageTitle = 'Vérification de l’adresse e-mail';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">SÉCURITÉ DU COMPTE</p>
    <h1><?= $success ? 'Adresse vérifiée' : 'Vérification impossible' ?></h1>
    <p class="<?= $success ? 'notice' : '' ?>" role="<?= $success ? 'status' : 'alert' ?>">
        <?= htmlspecialchars($message) ?>
    </p>
    <p><a href="/connexion">Retour à la connexion</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
