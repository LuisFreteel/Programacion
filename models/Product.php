<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class Product
{
    private function __construct(private readonly PDO $db) {}

    public static function fromDatabase(): self
    {
        return new self(Database::connect());
    }

    public function all(array $filters = []): array
    {
        $sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (p.code LIKE :q1 OR p.name LIKE :q2 OR c.name LIKE :q3)';
            $term = '%' . $filters['q'] . '%';
            $params += [':q1' => $term, ':q2' => $term, ':q3' => $term];
        }
        if (!empty($filters['category'])) {
            $sql .= ' AND p.category_id = :category';
            $params[':category'] = (int)$filters['category'];
        }
        if (($filters['status'] ?? '') === 'low') $sql .= ' AND p.stock > 0 AND p.stock <= p.minimum_stock';
        if (($filters['status'] ?? '') === 'out') $sql .= ' AND p.stock = 0';
        if (($filters['status'] ?? '') === 'available') $sql .= ' AND p.stock > p.minimum_stock';
        $sql .= ' ORDER BY p.name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function categories(): array
    {
        return $this->db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=:id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function forSale(): array
    {
        return $this->db->query('SELECT id, code, name, stock, price, cost FROM products WHERE active=1 ORDER BY name')->fetchAll();
    }

    public function recentMovements(int $limit = 8): array
    {
        $limit = max(1, min($limit, 50));
        $stmt = $this->db->query("SELECT m.*, p.code, p.name AS product_name, u.username FROM stock_movements m JOIN products p ON p.id=m.product_id LEFT JOIN users u ON u.id=m.user_id ORDER BY m.created_at DESC, m.id DESC LIMIT {$limit}");
        return $stmt->fetchAll();
    }

    public function restock(int $productId, int $quantity, string $note, int $userId): void
    {
        if ($quantity < 1 || $quantity > 1000000) throw new InvalidArgumentException('La cantidad debe ser un entero positivo.');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT id FROM products WHERE id=:id AND active=1 FOR UPDATE');
            $stmt->execute([':id' => $productId]);
            if (!$stmt->fetch()) throw new DomainException('El producto seleccionado no existe.');
            $update = $this->db->prepare('UPDATE products SET stock=stock+:quantity WHERE id=:id');
            $update->execute([':quantity' => $quantity, ':id' => $productId]);
            $movement = $this->db->prepare("INSERT INTO stock_movements (product_id,user_id,movement_type,quantity,note) VALUES (:product,:user,'IN',:quantity,:note)");
            $movement->execute([':product' => $productId, ':user' => $userId, ':quantity' => $quantity, ':note' => $note !== '' ? $note : null]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
