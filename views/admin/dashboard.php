<?php
$pageTitle = 'Tableau de bord';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Tableau de bord</h1>

    <form method="get" action="/admin/tableau-de-bord" class="filter-form">
        <p>
            <label for="dashboard_period">P&eacute;riode</label><br>
            <select id="dashboard_period" name="period">
                <option value="day" <?= $period === 'day' ? 'selected' : '' ?>>Jour</option>
                <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Semaine</option>
                <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Mois</option>
                <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Intervalle personnalisé</option>
            </select>
        </p>
        <p><label for="dashboard_from">Du</label><br><input id="dashboard_from" name="from" type="date" value="<?= htmlspecialchars($from) ?>"></p>
        <p><label for="dashboard_to">Au</label><br><input id="dashboard_to" name="to" type="date" value="<?= htmlspecialchars($to) ?>"></p>
        <button class="button" type="submit">Afficher</button>
    </form>

    <div class="dashboard-metrics">
        <article class="feature-panel">
            <p class="eyebrow">AUJOURD'HUI</p>
            <h2><?= (int) $reservationsToday ?></h2>
            <p>réservation(s)</p>
        </article>
        <article class="feature-panel">
            <p class="eyebrow">EN ATTENTE</p>
            <h2><?= (int) $pendingReservations ?></h2>
            <p>réservation(s)</p>
        </article>
        <article class="feature-panel">
            <p class="eyebrow">CHIFFRE D'AFFAIRES</p>
            <h2><?= number_format($revenue, 0, ',', ' ') ?> Ar</h2>
            <p>confirmées et terminées</p>
        </article>
    </div>

    <h2>&Eacute;volution sur la p&eacute;riode</h2>
    <?php if ($chartRows === []): ?>
        <p>Aucune réservation dans la période sélectionnée.</p>
    <?php else: ?>
        <?php
        $chartMax = 1;
        foreach ($chartRows as $chartRow) {
            $chartMax = max($chartMax, (int) $chartRow['revenue']);
        }
        $chartWidth = 720;
        $chartHeight = 240;
        $barWidth = max(12, (int) (($chartWidth - 40) / count($chartRows)));
        ?>
        <figure aria-label="Graphique en barres du chiffre d’affaires par date">
            <svg viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" width="100%" height="240" style="background:#fff">
                <?php foreach ($chartRows as $index => $chartRow): ?>
                    <?php
                    $barHeight = (int) round(((int) $chartRow['revenue'] / $chartMax) * 180);
                    $x = 20 + $index * $barWidth;
                    $y = 200 - $barHeight;
                    ?>
                    <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= max(8, $barWidth - 8) ?>" height="<?= $barHeight ?>" fill="#2458C5">
                        <title><?= htmlspecialchars($chartRow['session_date']) ?> : <?= number_format((int) $chartRow['revenue'], 0, ',', ' ') ?> Ar</title>
                    </rect>
                    <?php if (count($chartRows) <= 31): ?>
                        <text x="<?= $x ?>" y="218" fill="#252525" font-size="10"><?= htmlspecialchars(substr($chartRow['session_date'], 5)) ?></text>
                    <?php endif; ?>
                <?php endforeach; ?>
            </svg>
            <figcaption>Chiffre d’affaires par date. Barres adaptées aux montants du tableau ci-dessous.</figcaption>
        </figure>
        <div class="table-wrap">
            <table class="customer-table">
                <thead><tr><th>Date</th><th>Réservations</th><th>Chiffre d'affaires</th></tr></thead>
                <tbody>
                    <?php foreach ($chartRows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['session_date']) ?></td>
                            <td><?= (int) $row['reservation_count'] ?></td>
                            <td><?= number_format((int) $row['revenue'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
