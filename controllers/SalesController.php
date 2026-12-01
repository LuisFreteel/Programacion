<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Sale.php';

final class SalesController
{
    public function create(): void
    {
        require_login();
        view('sales/create', ['title' => 'Registrar venta', 'products' => Product::fromDatabase()->forSale(), 'flash' => take_flash()]);
    }

    public function store(): void
    {
        require_login(); verify_csrf();
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $quantity < 1 || $quantity > 1000000) {
            flash('error', 'Selecciona un producto e ingresa una cantidad entera mayor que cero.');
            redirect('sales/create');
        }
        try {
            $id = Sale::fromDatabase()->create($productId, $quantity, (int)$_SESSION['user']['id']);
            redirect('sales/confirmation', ['id' => $id]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof DomainException || $e instanceof InvalidArgumentException ? $e->getMessage() : 'No se pudo registrar la venta.');
            redirect('sales/create');
        }
    }

    public function history(): void
    {
        require_login();
        $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $from = $this->validDate((string)($_GET['from'] ?? ''));
        $to = $this->validDate((string)($_GET['to'] ?? ''));
        if ($from !== '' && $to !== '' && $from > $to) { $from = ''; $to = ''; }
        $sales = Sale::fromDatabase()->all(['q' => $q, 'from' => $from, 'to' => $to]);
        view('sales/history', ['title' => 'Historial de ventas', 'sales' => $sales, 'filters' => compact('q','from','to'), 'flash' => take_flash()]);
    }

    public function show(): void
    {
        require_login();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $sale = $id ? Sale::fromDatabase()->find($id) : null;
        if (!$sale) { http_response_code(404); view('sales/not_found', ['title' => 'Venta no encontrada']); return; }
        view('sales/show', ['title' => 'Detalle de venta', 'sale' => $sale, 'flash' => take_flash()]);
    }

    public function confirmation(): void
    {
        require_login();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $sale = $id ? Sale::fromDatabase()->find($id) : null;
        if (!$sale) { redirect('sales/history'); }
        view('sales/confirmation', ['title' => 'Venta completada', 'sale' => $sale, 'flash' => take_flash()]);
    }

    private function validDate(string $date): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return '';
        [$y,$m,$d] = array_map('intval', explode('-', $date));
        return checkdate($m,$d,$y) ? $date : '';
    }
}
