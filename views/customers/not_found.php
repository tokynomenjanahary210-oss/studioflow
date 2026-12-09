<?php
$pageTitle = 'Client introuvable';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card auth-card">
    <p class="eyebrow">ERREUR 404</p>
    <h1>Client introuvable</h1>
    <p>Ce client n’existe pas ou n’est plus disponible.</p>
    <p><a class="button" href="/clients">Retour à la liste des clients</a></p>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
