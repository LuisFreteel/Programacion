<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/InventoryController.php';
require_once __DIR__ . '/../controllers/SalesController.php';
require_once __DIR__ . '/../controllers/ReportsController.php';

$route = trim((string)($_GET['r'] ?? (is_logged_in() ? 'dashboard' : 'login')));
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
try {
    switch ($route) {
        case 'login':
            $auth = new AuthController();
            if ($method === 'POST') $auth->login(); else $auth->show();
            break;
        case 'logout':
            if ($method !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
            (new AuthController())->logout();
            break;
        case 'dashboard':
            (new DashboardController())->index();
            break;
        case 'inventory':
            (new InventoryController())->index();
            break;
        case 'inventory/restock':
            if ($method !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
            (new InventoryController())->restock();
            break;
        case 'sales/create':
            (new SalesController())->create();
            break;
        case 'sales/store':
            if ($method !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
            (new SalesController())->store();
            break;
        case 'sales/history':
            (new SalesController())->history();
            break;
        case 'sales/show':
            (new SalesController())->show();
            break;
        case 'sales/confirmation':
            (new SalesController())->confirmation();
            break;
        case 'reports':
            (new ReportsController())->index();
            break;
        default:
            http_response_code(404);
            $title = 'Página no encontrada';
            $message = 'La página solicitada no existe.';
            require __DIR__ . '/../views/error.php';
    }
} catch (PDOException $exception) {
    error_log('[Bodegapp DB] ' . $exception->getMessage());
    http_response_code(503);
    $title = 'No se pudo conectar a MySQL';
    $message = 'Revisa que MySQL esté iniciado, que hayas importado database/bodegapp.sql y que la configuración de config/database.php coincida con tu instalación.';
    require __DIR__ . '/../views/error.php';
} catch (Throwable $exception) {
    error_log('[Bodegapp] ' . $exception->getMessage());
    http_response_code(500);
    $title = 'Ocurrió un error';
    $message = 'No fue posible completar la solicitud. Revisa el registro de errores de PHP para más información.';
    require __DIR__ . '/../views/error.php';
}
