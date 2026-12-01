<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class Report
{
    private function __construct(private readonly PDO $db) {}
    public static function fromDatabase(): self { return new self(Database::connect()); }

    public function dashboard(): array
    {
        $products = $this->db->query('SELECT COUNT(*) AS total, SUM(stock>0) AS with_stock, SUM(stock>0 AND stock<=minimum_stock) AS low_stock FROM products WHERE active=1')->fetch();
        $today = $this->db->query('SELECT COUNT(*) AS count, COALESCE(SUM(total),0) AS revenue FROM sales WHERE DATE(created_at)=CURDATE()')->fetch();
        $month = $this->db->query('SELECT COUNT(*) AS count, COALESCE(SUM(total),0) AS revenue FROM sales WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())')->fetch();
        return ['products' => $products, 'today' => $today, 'month' => $month];
    }

    public function summary(int $months = 6): array
    {
        $months = max(3, min($months, 12));
        $stmt = $this->db->query("SELECT DATE_FORMAT(s.created_at,'%Y-%m') AS ym, DATE_FORMAT(s.created_at,'%b %Y') AS month_label, COUNT(DISTINCT s.id) AS sales_count, SUM(si.quantity) AS units, SUM(si.subtotal) AS revenue, SUM((si.unit_price-si.unit_cost)*si.quantity) AS gross_profit FROM sales s JOIN sale_items si ON si.sale_id=s.id WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL {$months} MONTH) GROUP BY ym,month_label ORDER BY ym");
        $monthly = $stmt->fetchAll();
        $top = $this->db->query("SELECT p.id,p.code,p.name,SUM(si.quantity) AS units,SUM(si.subtotal) AS revenue FROM sale_items si JOIN products p ON p.id=si.product_id JOIN sales s ON s.id=si.sale_id WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL {$months} MONTH) GROUP BY p.id,p.code,p.name ORDER BY units DESC LIMIT 5");
        $aggregate = $this->db->query("SELECT COUNT(DISTINCT s.id) AS sales_count, COALESCE(SUM(si.quantity),0) AS units, COALESCE(SUM(si.subtotal),0) AS revenue, COALESCE(SUM((si.unit_price-si.unit_cost)*si.quantity),0) AS gross_profit FROM sales s JOIN sale_items si ON si.sale_id=s.id WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL {$months} MONTH)")->fetch();
        return ['monthly' => $monthly, 'top' => $top->fetchAll(), 'aggregate' => $aggregate];
    }
}
