<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class User
{
    private function __construct(private readonly PDO $db) {}
    public static function fromDatabase(): self { return new self(Database::connect()); }

    public function authenticate(string $username, string $password): ?array
    {
        $stmt = $this->db->prepare('SELECT id,username,full_name,password_hash,role FROM users WHERE username=:username AND active=1 LIMIT 1');
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) return null;
        unset($user['password_hash']);
        return $user;
    }
}
