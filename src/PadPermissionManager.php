<?php

namespace MichaelOrenda\Etherpad;

use PDO;
use PDOException;
use Exception;

/**
 * Class PadPermissionManager
 *
 * Handles per-user pad permissions in any PHP app using PDO.
 * Manages who can view or edit specific Etherpad pads.
 */
class PadPermissionManager
{
    protected PDO $pdo;
    protected string $table;

    /**
     * Constructor.
     *
     * @param PDO $pdo A valid PDO instance.
     * @param string $table Optional custom table name (default: pad_permissions).
     */
    public function __construct(PDO $pdo, string $table = 'pad_permissions')
    {
        $this->pdo = $pdo;
        $this->table = $table;
    }

    /**
     * Grant permissions to a user for a specific pad.
     *
     * @param string $padId The Etherpad pad ID.
     * @param int $userId The user ID from your app.
     * @param bool $canEdit Whether user can edit the pad.
     * @param bool $canView Whether user can view the pad.
     * @return bool
     */
    public function grant(string $padId, int $userId, bool $canEdit = false, bool $canView = true): bool
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("
                INSERT INTO {$this->table} (pad_id, user_id, can_edit, can_view)
                VALUES (:pad_id, :user_id, :can_edit, :can_view)
                ON DUPLICATE KEY UPDATE
                    can_edit = VALUES(can_edit),
                    can_view = VALUES(can_view)
            ");

            $stmt->execute([
                ':pad_id' => $padId,
                ':user_id' => $userId,
                ':can_edit' => (int)$canEdit,
                ':can_view' => (int)$canView
            ]);

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to grant permissions: " . $e->getMessage());
        }
    }

    /**
     * Revoke all permissions for a user on a specific pad.
     *
     * @param string $padId
     * @param int $userId
     * @return bool
     */
    public function revoke(string $padId, int $userId): bool
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE pad_id = :pad_id AND user_id = :user_id");
            return $stmt->execute([':pad_id' => $padId, ':user_id' => $userId]);
        } catch (PDOException $e) {
            throw new Exception("Failed to revoke permissions: " . $e->getMessage());
        }
    }

    /**
     * Check if user has edit rights.
     *
     * @param string $padId
     * @param int $userId
     * @return bool
     */
    public function canEdit(string $padId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT can_edit FROM {$this->table}
            WHERE pad_id = :pad_id AND user_id = :user_id
        ");
        $stmt->execute([':pad_id' => $padId, ':user_id' => $userId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Check if user has view rights.
     *
     * @param string $padId
     * @param int $userId
     * @return bool
     */
    public function canView(string $padId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT can_view FROM {$this->table}
            WHERE pad_id = :pad_id AND user_id = :user_id
        ");
        $stmt->execute([':pad_id' => $padId, ':user_id' => $userId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * List all users who can access a pad.
     *
     * @param string $padId
     * @return array<int, array{user_id:int, can_edit:bool, can_view:bool}>
     */
    public function listUsersForPad(string $padId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT user_id, can_edit, can_view
            FROM {$this->table}
            WHERE pad_id = :pad_id
        ");
        $stmt->execute([':pad_id' => $padId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * List all pads a user has access to.
     *
     * @param int $userId
     * @return array<int, array{pad_id:string, can_edit:bool, can_view:bool}>
     */
    public function listPadsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT pad_id, can_edit, can_view
            FROM {$this->table}
            WHERE user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ensure the pad_permissions table exists.
     *
     * Optional helper for setup automation.
     */
    public function ensureTableExists(): void
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS {$this->table} (
            pad_id VARCHAR(100) NOT NULL,
            user_id INT NOT NULL,
            can_edit TINYINT(1) DEFAULT 0,
            can_view TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(pad_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }
}
