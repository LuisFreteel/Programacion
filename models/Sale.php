<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class Sale
{
    private function __construct(private readonly PDO $db) {}

    public static function fromDatabase(): self
    {
        return new self(Database::connect());
    }

    public function create(int $productId, int $quantity, int $userId): int
    {
        if ($quantity < 1 || $quantity > 1000000) throw new InvalidArgumentException('La cantidad debe ser un entero positivo.');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT id,code,name,stock,price,cost FROM products WHERE id=:id AND active=1 FOR UPDATE');
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();
            if (!$product) throw new DomainException('El producto seleccionado no existe.');
            if ((int)$product['stock'] < $quantity) throw new DomainException('La cantidad supera el stock disponible. Actualiza la página y revisa las existencias.');

            $price = (float)$product['price'];
            $cost = (float)$product['cost'];
            $total = round($price * $quantity, 2);
            $insert = $this->db->prepare('INSERT INTO sales (sale_number,user_id,total) VALUES (NULL,:user,:total)');
            $insert->execute([':user' => $userId, ':total' => number_format($total, 2, '.', '')]);
            $saleId = (int)$this->db->lastInsertId();
            $number = 'V-' . str_pad((string)(245 + $saleId), 4, '0', STR_PAD_LEFT);
            $numberUpdate = $this->db->prepare('UPDATE sales SET sale_number=:number WHERE id=:id');
            $numberUpdate->execute([':number' => $number, ':id' => $saleId]);

            $detail = $this->db->prepare('INSERT INTO sale_items (sale_id,product_id,quantity,unit_price,unit_cost,subtotal) VALUES (:sale,:product,:quantity,:price,:cost,:subtotal)');
            $detail->execute([':sale' => $saleId, ':product' => $productId, ':quantity' => $quantity, ':price' => number_format($price,2,'.',''), ':cost' => number_format($cost,2,'.',''), ':subtotal' => number_format($total,2,'.','')]);
            $updateStock = $this->db->prepare('UPDATE products SET stock=stock-:quantity WHERE id=:id AND stock>=:quantity_check');
            $updateStock->execute([':quantity' => $quantity, ':id' => $productId, ':quantity_check' => $quantity]);
            if ($updateStock->rowCount() !== 1) throw new DomainException('No se pudo actualizar el stock. Intenta nuevamente.');

            $movement = $this->db->prepare("INSERT INTO stock_movements (product_id,user_id,movement_type,quantity,note,sale_id) VALUES (:product,:user,'OUT',:quantity,:note,:sale)");
            $movement->execute([':product' => $productId, ':user' => $userId, ':quantity' => $quantity, ':note' => 'Venta ' . $number, ':sale' => $saleId]);
            $this->db->commit();
            return $saleId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT s.*, u.username FROM sales s JOIN users u ON u.id=s.user_id WHERE s.id=:id');
        $stmt->execute([':id' => $id]);
        $sale = $stmt->fetch();
        if (!$sale) return null;
        $detail = $this->db->prepare('SELECT si.*, p.code, p.name AS product_name FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=:id ORDER BY si.id');
        $detail->execute([':id' => $id]);
        $sale['items'] = $detail->fetchAll();
        return $sale;
    }

    public function all(array $filters = []): array
    {
        $sql = 'SELECT s.id,s.sale_number,s.created_at,s.total,u.username, COUNT(si.id) AS line_count, COALESCE(SUM(si.quantity),0) AS units, GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", ") AS products FROM sales s JOIN users u ON u.id=s.user_id LEFT JOIN sale_items si ON si.sale_id=s.id LEFT JOIN products p ON p.id=si.product_id WHERE 1=1';
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (s.sale_number LIKE :q1 OR p.name LIKE :q2)';
            $term = '%' . $filters['q'] . '%';
            $params += [':q1' => $term, ':q2' => $term];
        }
        if (($filters['from'] ?? '') !== '') { $sql .= ' AND s.created_at >= :from'; $params[':from'] = $filters['from'] . ' 00:00:00'; }
        if (($filters['to'] ?? '') !== '') { $sql .= ' AND s.created_at <= :to'; $params[':to'] = $filters['to'] . ' 23:59:59'; }
        $sql .= ' GROUP BY s.id ORDER BY s.created_at DESC, s.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function recent(int $limit = 5): array
    {
        $limit = max(1, min($limit, 20));
        return $this->db->query("SELECT s.id,s.sale_number,s.created_at,s.total,GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ', ') AS products FROM sales s LEFT JOIN sale_items si ON si.sale_id=s.id LEFT JOIN products p ON p.id=si.product_id GROUP BY s.id ORDER BY s.created_at DESC,s.id DESC LIMIT {$limit}")->fetchAll();
    }
}
