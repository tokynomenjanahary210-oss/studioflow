<?php
$pageTitle = 'Gestion des rôles';
require __DIR__ . '/../partials/page_start.php';
?>
<main class="content-card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Gestion des rôles</h1>
    <?php if (($_GET['modifie'] ?? '') === '1'): ?>
        <p class="notice" role="status">Le rôle a été modifié.</p>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
        <div role="alert"><ul>
            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table class="customer-table">
            <thead><tr><th>Utilisateur</th><th>E-mail</th><th>Rôle</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['name']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <form method="post" action="/admin/roles">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::csrfToken()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                            <select name="role" aria-label="Rôle de <?= htmlspecialchars($user['name']) ?>">
                                <?php foreach (['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'] as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                    </td>
                    <td><button class="button button-outline" type="submit">Modifier</button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../partials/page_end.php'; ?>
