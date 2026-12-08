<?php
$pageTitle = 'Accès interdit';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">ERREUR 403</p>
    <h1>Accès interdit</h1>
    <p>Ton rôle ne permet pas d’effectuer cette action.</p>
    <p><a class="button" href="/clients">Retour à la liste des clients</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
