<?php
$pageTitle = $pageTitle ?? 'StudioFlow';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - StudioFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/studioflow.css">
</head>
<body>
<div class="app-page">
    <header class="app-header">
        <a class="brand" href="/" aria-label="StudioFlow">
            <svg viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="4">
                <path d="M5 19v10M13 11v26M21 6v36M29 14v20M37 9v30M45 18v12"/>
            </svg>
            <span>STUDIOFLOW</span>
        </a>
        <?php if (isset($_SESSION['user'])): ?>
            <div class="account-tools">
                <a class="button button-outline" href="/studios">Découvrir les studios</a>
                <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?>
                    <a class="button button-outline" href="/mon-compte">Mon profil</a>
                    <a class="button button-outline" href="/reservations">Réservations</a>
                    <a class="button button-outline" href="/admin/tableau-de-bord">Tableau de bord</a>
                    <a class="button button-outline" href="/reservations/indisponibilites">Indisponibilités</a>
                    <a class="button button-outline" href="/clients">Gérer les clients</a>
                    <a class="button button-outline" href="/produits">Gérer les produits</a>
                    <a class="button button-outline" href="/admin/equipements">Gérer les instruments</a>
                    <a class="button button-outline" href="/admin/tarifs">Gérer les tarifs</a>
                    <a class="button button-outline" href="/admin/prestations">Gérer les prestations</a>
                <?php elseif (($_SESSION['user']['role'] ?? '') === 'utilisateur'): ?>
                    <a class="button button-outline" href="/mon-compte">Mon profil</a>
                    <a class="button button-outline" href="/reservations">Mes réservations</a>
                    <a class="button button-outline" href="/produits">Catalogue</a>
                    <a class="button button-outline" href="/admin/prestations">Prestations</a>
                <?php elseif (($_SESSION['user']['role'] ?? '') === 'gestionnaire'): ?>
                    <a class="button button-outline" href="/mon-compte">Mon profil</a>
                    <a class="button button-outline" href="/reservations">Réservations</a>
                    <a class="button button-outline" href="/clients">Clients</a>
                    <a class="button button-outline" href="/produits">Produits</a>
                    <a class="button button-outline" href="/reservations/indisponibilites">Indisponibilités</a>
                    <a class="button button-outline" href="/admin/prestations">Prestations</a>
                <?php endif; ?>
                <span class="account-label">
                    <?= htmlspecialchars($_SESSION['user']['name']) ?>
                    <span class="role-label"><?= htmlspecialchars($_SESSION['user']['role']) ?></span>
                </span>
                <form method="post" action="/deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                    <button class="button button-outline" type="submit">Se déconnecter</button>
                </form>
            </div>
        <?php else: ?>
            <nav class="account-tools" aria-label="Compte">
                <a class="button button-outline" href="/studios">Découvrir les studios</a>
                <a class="button button-outline" href="/connexion">Connexion client</a>
                <a class="button" href="/connexion/equipe">Connexion administrateur / gestionnaire</a>
                <a class="button" href="/inscription">Inscription</a>
            </nav>
        <?php endif; ?>
    </header>
