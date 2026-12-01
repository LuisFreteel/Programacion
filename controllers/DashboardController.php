<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Sale.php';

final class DashboardController
{
    public function index(): void
    {
        require_login();
        $report = Report::fromDatabase();
        view('dashboard/index', [
            'title' => 'Panel principal', 'metrics' => $report->dashboard(),
            'recent' => Sale::fromDatabase()->recent(5), 'flash' => take_flash(),
        ]);
    }
}
