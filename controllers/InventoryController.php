<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Product.php';

final class InventoryController
{
    public function index(): void
    {
        require_login();
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
            'category' => ctype_digit((string)($_GET['category'] ?? '')) ? (int)$_GET['category'] : 0,
            'status' => in_array($_GET['status'] ?? '', ['low','out','available'], true) ? (string)$_GET['status'] : '',
        ];
        $model = Product::fromDatabase();
        view('inventory/index', ['title' => 'Control de inventario', 'products' => $model->all($filters), 'categories' => $model->categories(), 'movements' => $model->recentMovements(8), 'filters' => $filters, 'flash' => take_flash()]);
    }

    public function restock(): void
    {
        require_login(); verify_csrf();
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $note = trim((string)($_POST['note'] ?? ''));
        if (!$productId || !$quantity || $quantity < 1 || $quantity > 1000000 || mb_strlen($note) > 120) {
            flash('error', 'Revisa el producto, la cantidad (entero positivo) y la nota (máximo 120 caracteres).');
            redirect('inventory');
        }
        try {
            Product::fromDatabase()->restock($productId, $quantity, $note, (int)$_SESSION['user']['id']);
            flash('success', 'Reposición guardada en MySQL y existencias actualizadas.');
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof DomainException ? $e->getMessage() : 'No se pudo guardar la reposición.');
        }
        redirect('inventory');
    }
}
