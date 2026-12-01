<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Report.php';

final class ReportsController
{
    public function index(): void
    {
        require_login();
        $months = filter_var($_GET['months'] ?? 6, FILTER_VALIDATE_INT);
        if (!$months || !in_array($months, [3,6,12], true)) $months = 6;
        view('reports/index', ['title' => 'Reportes de ganancias', 'months' => $months, 'report' => Report::fromDatabase()->summary($months), 'flash' => take_flash()]);
    }
}
