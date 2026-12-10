<?php
$pageTitle = 'Journal des actions';
require __DIR__ . '/../partials/page_start.php';
$utc = new DateTimeZone('UTC');
$madagascar = new DateTimeZone('Indian/Antananarivo');
function formatStudioDate(string $value, DateTimeZone $utc, DateTimeZone $madagascar): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, $utc);
    return $date === false ? $value : $date->setTimezone($madagascar)->format('Y-m-d H:i:s');
}
?>
<main class="content-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Journal des actions sensibles</h1>
    <form method="get" action="/admin/journal" class="filter-form">
        <p><label for="journal_action">Action</label><br>
            <select id="journal_action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $item): ?>
                    <option value="<?= htmlspecialchars($item['action']) ?>" <?= $action === $item['action'] ? 'selected' : '' ?>><?= htmlspecialchars($item['action']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="journal_user">Utilisateur</label><br>
            <select id="journal_user" name="user_id">
                <option value="">Tous</option>
                <?php foreach ($users as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $userId !== false && $userId === (int) $item['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="journal_from">Du</label><br><input id="journal_from" name="from" type="date" value="<?= htmlspecialchars($from) ?>"></p>
        <p><label for="journal_to">Au</label><br><input id="journal_to" name="to" type="date" value="<?= htmlspecialchars($to) ?>"></p>
        <button class="button" type="submit">Filtrer</button>
    </form>
    <?php if ($entries === []): ?>
        <p>Aucune action ne correspond aux filtres.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="customer-table">
                <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Cible</th><th>Adresse IP</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= htmlspecialchars(formatStudioDate((string) $entry['created_at'], $utc, $madagascar)) ?></td>
                        <td><?= htmlspecialchars($entry['user_name'] ?? 'Anonyme') ?></td>
                        <td><?= htmlspecialchars($entry['action']) ?></td>
                        <td><?= htmlspecialchars(($entry['target_type'] ?? '') . ($entry['target_id'] !== null ? ' #' . $entry['target_id'] : '')) ?></td>
                        <td><?= htmlspecialchars($entry['ip_address'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination du journal">
            <?php
            $params = array_filter(['action' => $action, 'user_id' => $userId, 'from' => $from, 'to' => $to]);
            $suffix = $params !== [] ? '&' . http_build_query($params) : '';
            ?>
            <?php if ($page > 1): ?><a class="button button-outline" href="/admin/journal?page=<?= $page - 1 ?><?= $suffix ?>">Précédente</a><?php endif; ?>
            <span class="page-count">PAGE <?= $page ?> / <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a class="button button-outline" href="/admin/journal?page=<?= $page + 1 ?><?= $suffix ?>">Suivante</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
