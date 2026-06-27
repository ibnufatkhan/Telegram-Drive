<?php

namespace TelegramDrive;

class Database
{
    private \PDO $pdo;

    public function __construct(string $path)
    {
        $this->pdo = new \PDO("sqlite:{$path}");
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $this->migrate();
    }

    private function migrate(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS files (
                id             INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id        INTEGER NOT NULL,
                chat_id        INTEGER NOT NULL,
                message_id     INTEGER NOT NULL,
                file_id        TEXT    NOT NULL,
                file_unique_id TEXT    NOT NULL UNIQUE,
                file_name      TEXT,
                file_size      INTEGER,
                file_type      TEXT    NOT NULL,
                mime_type      TEXT,
                caption        TEXT,
                created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_files_user  ON files(user_id);
            CREATE INDEX IF NOT EXISTS idx_files_name  ON files(file_name);
        ");
    }

    public function addFile(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT OR IGNORE INTO files
                (user_id, chat_id, message_id, file_id, file_unique_id,
                 file_name, file_size, file_type, mime_type, caption)
            VALUES
                (:user_id, :chat_id, :message_id, :file_id, :file_unique_id,
                 :file_name, :file_size, :file_type, :mime_type, :caption)
        ");
        $stmt->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function getFiles(int $userId, int $page = 1, int $perPage = 5, ?string $type = null): array
    {
        $offset     = ($page - 1) * $perPage;
        $typeClause = $type ? 'AND file_type = :type' : '';
        $stmt = $this->pdo->prepare("
            SELECT * FROM files
            WHERE user_id = :user_id {$typeClause}
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':user_id', $userId);
        if ($type) $stmt->bindValue(':type', $type);
        $stmt->bindValue(':limit',   $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset',  $offset,  \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countFiles(int $userId, ?string $type = null): int
    {
        $typeClause = $type ? 'AND file_type = :type' : '';
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM files WHERE user_id = :user_id {$typeClause}");
        $params = [':user_id' => $userId];
        if ($type) $params[':type'] = $type;
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getFileById(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM files WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function deleteFile(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM files WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function searchFiles(int $userId, string $query, int $page = 1, int $perPage = 5): array
    {
        $offset = ($page - 1) * $perPage;
        $like   = '%' . $query . '%';
        $stmt = $this->pdo->prepare("
            SELECT * FROM files
            WHERE user_id = :user_id
              AND (file_name LIKE :q OR caption LIKE :q)
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':q',       $like);
        $stmt->bindValue(':limit',   $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset',  $offset,  \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countSearch(int $userId, string $query): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM files
            WHERE user_id = :user_id AND (file_name LIKE :q OR caption LIKE :q)
        ");
        $stmt->execute([':user_id' => $userId, ':q' => '%' . $query . '%']);
        return (int) $stmt->fetchColumn();
    }

    public function getStats(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT file_type, COUNT(*) AS count, COALESCE(SUM(file_size), 0) AS size
            FROM files WHERE user_id = :user_id GROUP BY file_type
        ");
        $stmt->execute([':user_id' => $userId]);
        $byType = $stmt->fetchAll();

        $stmt2 = $this->pdo->prepare("
            SELECT COUNT(*) AS total_files, COALESCE(SUM(file_size), 0) AS total_size
            FROM files WHERE user_id = :user_id
        ");
        $stmt2->execute([':user_id' => $userId]);
        $totals = $stmt2->fetch();

        return [
            'total_files' => (int) $totals['total_files'],
            'total_size'  => (int) $totals['total_size'],
            'by_type'     => $byType,
        ];
    }
}
