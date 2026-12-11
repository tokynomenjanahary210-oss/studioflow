<?php
$pageTitle = 'Liste des clients';
require __DIR__ . '/../partials/page_start.php';
?>

        <main class="content-card">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">GESTION DU STUDIO</p>
                    <h1>Clients</h1>
                    <p class="intro">Retrouve les groupes et artistes qui réservent le studio.</p>
                </div>
                <?php if (in_array($_SESSION['user']['role'] ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                    <a class="button" href="/clients/nouveau">Ajouter un client</a>
                <?php endif; ?>
                <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?>
                    <a class="button button-outline" href="/clients/supprimes">Clients supprimés</a>
                <?php endif; ?>
            </div>

            <?php if (($_GET['created'] ?? '') === '1'): ?>
                <p class="notice" role="status">Le client a été créé.</p>
            <?php endif; ?>
            <?php if (($_GET['deleted'] ?? '') === '1'): ?>
                <p class="notice" role="status">Le client a été supprimé.</p>
            <?php endif; ?>
            <?php if (($_GET['connexion'] ?? '') === 'ok'): ?>
                <p class="notice" role="status">Connexion réussie.</p>
            <?php endif; ?>

            <form method="get" action="/clients" class="filter-form" data-search-debounce>
                <p>
                    <label for="customer_query">Recherche</label><br>
                    <input id="customer_query" name="q" type="search" value="<?= htmlspecialchars($query) ?>" placeholder="Nom, contact, e-mail ou telephone">
                </p>
                <button class="button" type="submit">Rechercher</button>
                <?php if ($query !== ''): ?><a class="button button-outline" href="/clients">Effacer</a><?php endif; ?>
            </form>

            <?php if ($customers === []): ?>
                <div class="empty-state">
                    <p class="eyebrow">AUCUN RÉSULTAT</p>
                    <h2><?= $query !== '' ? 'Aucun client ne correspond à la recherche' : 'Aucun client enregistré' ?></h2>
                    <p>Ajoute le premier groupe ou artiste pour commencer.</p>
                    <?php if (($_SESSION['user']['role'] ?? '') === 'administrateur'): ?>
                        <a class="button" href="/clients/nouveau">Ajouter un client</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="customer-table">
                        <thead>
                            <tr>
                                <?php
                                $nextDir = strtolower($direction) === 'asc' ? 'desc' : 'asc';
                                $queryParam = $query !== '' ? '&q=' . urlencode($query) : '';
                                ?>
                                <th><a href="/clients?sort=id&amp;dir=<?= $nextDir ?><?= $queryParam ?>">ID</a></th>
                                <th><a href="/clients?sort=name&amp;dir=<?= $nextDir ?><?= $queryParam ?>">Groupe / artiste</a></th>
                                <th><a href="/clients?sort=contact_name&amp;dir=<?= $nextDir ?><?= $queryParam ?>">Contact</a></th>
                                <th><a href="/clients?sort=email&amp;dir=<?= $nextDir ?><?= $queryParam ?>">E-mail</a></th>
                                <th><a href="/clients?sort=phone&amp;dir=<?= $nextDir ?><?= $queryParam ?>">Téléphone</a></th>
                                <th>Fiche</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td class="mono"><?= htmlspecialchars((string) $customer['id']) ?></td>
                                    <td class="customer-name"><?= htmlspecialchars($customer['name']) ?></td>
                                    <td><?= htmlspecialchars($customer['contact_name'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($customer['email'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($customer['phone'] ?? '—') ?></td>
                                    <td><a href="/clients/<?= (int) $customer['id'] ?>">Voir la fiche</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Pagination des clients">
                        <?php $querySuffix = $query !== '' ? '&q=' . urlencode($query) : ''; ?>
                        <?php if ($page > 1): ?>
                            <a class="button button-outline" href="/clients?page=<?= $page - 1 ?><?= $querySuffix ?>">Page précédente</a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                        <span class="page-count">PAGE <?= $page ?> / <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a class="button button-outline" href="/clients?page=<?= $page + 1 ?><?= $querySuffix ?>">Page suivante</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
