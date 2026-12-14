<?php
declare(strict_types=1);
namespace NexSports\Core;

/** Supabase PostgreSQL via PDO. Lazy; reports not-configured honestly. */
final class Database
{
    private ?\PDO $pdo = null;
    private bool $tried = false;

    public function isConfigured(): bool
    {
        return (bool)(getenv('DB_HOST') && getenv('DB_PASSWORD'));
    }

    public function pdo(): ?\PDO
    {
        if ($this->pdo instanceof \PDO) {
            return $this->pdo;
        }
        if ($this->tried || !$this->isConfigured()) {
            return null;
        }
        $this->tried = true;
        $host = getenv('DB_HOST');
        $port = getenv('DB_PORT') ?: '5432';
        $db = getenv('DB_DATABASE') ?: 'postgres';
        $user = getenv('DB_USERNAME') ?: 'postgres';
        $pass = getenv('DB_PASSWORD');
        $ssl = getenv('DB_SSLMODE') ?: 'require';
        try {
            $this->pdo = new \PDO(
                "pgsql:host=$host;port=$port;dbname=$db;sslmode=$ssl",
                $user,
                $pass,
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]
            );
        } catch (\Throwable $e) {
            error_log('[nex-sports] DB connection failed: ' . $e->getMessage());
            $this->pdo = null;
        }
        return $this->pdo;
    }

    public function query(string $sql, array $params = []): array
    {
        $pdo = $this->pdo();
        if (!$pdo) {
            return [];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function execute(string $sql, array $params = []): bool
    {
        $pdo = $this->pdo();
        if (!$pdo) {
            return false;
        }
        return $pdo->prepare($sql)->execute($params);
    }

    public function one(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);
        return $rows[0] ?? null;
    }
}
