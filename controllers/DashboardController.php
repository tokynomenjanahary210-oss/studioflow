<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';

class DashboardController
{
    public function index(): void
    {
        if (!AuthController::requireRoles(['administrateur'])) {
            return;
        }

        $period = is_string($_GET['period'] ?? null) ? $_GET['period'] : 'month';
        $from = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : '';
        $to = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : '';
        $timezone = new DateTimeZone('Indian/Antananarivo');
        $today = new DateTimeImmutable('today', $timezone);

        if (!in_array($period, ['day', 'week', 'month', 'custom'], true)) {
            $period = 'month';
        }
        if ($period === 'day') {
            $from = $today->format('Y-m-d');
            $to = $from;
        } elseif ($period === 'week') {
            $from = $today->modify('monday this week')->format('Y-m-d');
            $to = $today->format('Y-m-d');
        } elseif ($period === 'month') {
            $from = $today->format('Y-m-01');
            $to = $today->format('Y-m-d');
        }

        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        };
        if (!$validDate($from) || !$validDate($to) || $to < $from) {
            $period = 'month';
            $from = $today->format('Y-m-01');
            $to = $today->format('Y-m-d');
        }

        $db = Database::get();
        $todayStatement = $db->prepare(
            'SELECT COUNT(*)
             FROM orders
             WHERE deleted_at IS NULL
               AND session_date = :today
               AND status <> \'annulee\''
        );
        $todayStatement->execute(['today' => $today->format('Y-m-d')]);
        $reservationsToday = (int) $todayStatement->fetchColumn();

        $pendingStatement = $db->prepare(
            'SELECT COUNT(*)
             FROM orders
             WHERE deleted_at IS NULL AND status = :status'
        );
        $pendingStatement->execute(['status' => 'en_attente']);
        $pendingReservations = (int) $pendingStatement->fetchColumn();

        $revenueStatement = $db->prepare(
            'SELECT COALESCE(SUM(total_amount), 0)
             FROM orders
             WHERE deleted_at IS NULL
               AND status IN (\'confirmee\', \'terminee\')
               AND session_date >= :from_date
               AND session_date <= :to_date'
        );
        $revenueStatement->execute(['from_date' => $from, 'to_date' => $to]);
        $revenue = (int) $revenueStatement->fetchColumn();

        $chartStatement = $db->prepare(
            'SELECT session_date,
                    COUNT(*) AS reservation_count,
                    COALESCE(SUM(CASE WHEN status IN (\'confirmee\', \'terminee\')
                                      THEN total_amount ELSE 0 END), 0) AS revenue
             FROM orders
             WHERE deleted_at IS NULL
               AND session_date >= :from_date
               AND session_date <= :to_date
             GROUP BY session_date
             ORDER BY session_date'
        );
        $chartStatement->execute(['from_date' => $from, 'to_date' => $to]);
        $chartRows = $chartStatement->fetchAll();

        require __DIR__ . '/../views/admin/dashboard.php';
    }
}
