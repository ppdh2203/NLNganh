<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    // Tìm tài khoản theo ID
    public static function findById(int $userId): array|false
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT user_id, email, role, status,
                   avatar, created_at
            FROM users
            WHERE user_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tìm tài khoản theo email để xác thực
    public static function findByEmail(string $email): array|false
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT user_id, email, password_hash, role, status
            FROM users
            WHERE email = :email
            LIMIT 1
        ");

        $stmt->execute(['email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Kiểm tra email đã tồn tại
    public static function emailExists(string $email): bool
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT 1
            FROM users
            WHERE email = :email
            LIMIT 1
        ");

        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    // Tạo tài khoản Student hoặc Provider
    public static function create(
        string $email,
        string $password,
        string $role,
        PDO $db
    ): int {
        $status = match ($role) {
            'Student' => 'Active',
            'Provider' => 'Pending',
            default => throw new \InvalidArgumentException(
                'Vai trò tài khoản không hợp lệ.'
            )
        };

        $stmt = $db->prepare("
            INSERT INTO users (
                email,
                password_hash,
                role,
                status
            )
            VALUES (
                :email,
                :password_hash,
                :role,
                :status
            )
        ");

        $stmt->execute([
            'email' => $email,
            'password_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'role' => $role,
            'status' => $status
        ]);

        return (int) $db->lastInsertId();
    }

    // Lấy danh sách tài khoản
    public static function getAll(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
            SELECT user_id, email, role, status,
                   avatar, created_at
            FROM users
            ORDER BY created_at DESC, user_id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy danh sách tài khoản theo vai trò
    public static function getByRole(string $role): array
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT user_id, email, role, status,
                   avatar, created_at
            FROM users
            WHERE role = :role
            ORDER BY created_at DESC
        ");

        $stmt->execute(['role' => $role]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cập nhật ảnh đại diện
    // Cập nhật ảnh đại diện của sinh viên
    public static function updateAvatar(
        int $userId,
        ?string $avatar,
        ?PDO $db = null
    ): bool {
        $db = $db ?? Database::connect();

        $stmt = $db->prepare("
        UPDATE users
        SET avatar = :avatar
        WHERE user_id = :id
          AND role = 'Student'
          AND status = 'Active'
    ");

        return $stmt->execute([
            'avatar' => $avatar,
            'id' => $userId
        ]);
    }

    public static function lockStudentAvatar(
        int $userId,
        PDO $db
    ): array|false {
        $stmt = $db->prepare("
        SELECT avatar
        FROM users
        WHERE user_id = :id
          AND role = 'Student'
          AND status = 'Active'
        FOR UPDATE
    ");

        $stmt->execute(['id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Kiểm tra tài khoản đang hoạt động
    public static function isActive(int $userId): bool
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT 1
            FROM users
            WHERE user_id = :id
              AND status = 'Active'
            LIMIT 1
        ");

        $stmt->execute(['id' => $userId]);

        return $stmt->fetchColumn() !== false;
    }

    // Thống kê tài khoản cho Dashboard Admin
    public static function getStatistics(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT
            SUM(CASE WHEN role = 'Student'
                THEN 1 ELSE 0 END) AS students,

            SUM(CASE WHEN role = 'Provider'
                THEN 1 ELSE 0 END) AS providers,

            SUM(CASE WHEN role = 'Provider'
                AND status = 'Pending'
                THEN 1 ELSE 0 END) AS pending_providers
        FROM users
    ");

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'students' => (int) ($stats['students'] ?? 0),
            'providers' => (int) ($stats['providers'] ?? 0),
            'pending_providers' =>
            (int) ($stats['pending_providers'] ?? 0)
        ];
    }

    // Lấy danh sách tài khoản Student và Provider
    public static function getManageableAccounts(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT
            u.user_id,
            u.email,
            u.role,
            u.status,
            u.created_at,
            CASE
                WHEN u.role = 'Student' THEN s.student_name
                WHEN u.role = 'Provider' THEN p.provider_name
            END AS display_name
        FROM users u
        LEFT JOIN students s
            ON s.user_id = u.user_id
        LEFT JOIN providers p
            ON p.user_id = u.user_id
        WHERE u.role IN ('Student', 'Provider')
          AND u.status IN ('Active', 'Locked')
        ORDER BY u.created_at DESC, u.user_id DESC
    ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cập nhật trạng thái Active và Locked
    public static function updateStatus(
        int $userId,
        string $oldStatus,
        string $newStatus
    ): bool {
        if (
            !in_array($oldStatus, ['Active', 'Locked'], true) ||
            !in_array($newStatus, ['Active', 'Locked'], true) ||
            $oldStatus === $newStatus
        ) {
            return false;
        }

        $db = Database::connect();

        $stmt = $db->prepare("
        UPDATE users
        SET status = :new_status
        WHERE user_id = :id
          AND status = :old_status
          AND role IN ('Student', 'Provider')
    ");

        $stmt->execute([
            'new_status' => $newStatus,
            'id' => $userId,
            'old_status' => $oldStatus
        ]);

        return $stmt->rowCount() === 1;
    }

    // Lấy thông tin tài khoản theo vai trò
    public static function getAccountSettings(
        int $userId,
        string $role
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT email, status
        FROM users
        WHERE user_id = :user_id
          AND role = :role
        LIMIT 1
    ");

        $stmt->execute([
            'user_id' => $userId,
            'role' => $role
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Đổi mật khẩu tài khoản đang hoạt động
    public static function changePassword(
        int $userId,
        string $role,
        string $currentPassword,
        string $newPassword
    ): void {
        if (!in_array($role, ['Student', 'Provider'], true)) {
            throw new \InvalidArgumentException(
                'Vai trò tài khoản không hợp lệ.'
            );
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            throw new \InvalidArgumentException(
                'Mật khẩu mới phải có từ 8 đến 72 byte.'
            );
        }

        $db = Database::connect();

        try {
            $db->beginTransaction();

            // Khóa tài khoản trong quá trình đổi mật khẩu
            $stmt = $db->prepare("
            SELECT password_hash
            FROM users
            WHERE user_id = :user_id
              AND role = :role
              AND status = 'Active'
            LIMIT 1
            FOR UPDATE
        ");

            $stmt->execute([
                'user_id' => $userId,
                'role' => $role
            ]);

            $account = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                throw new \InvalidArgumentException(
                    'Tài khoản không còn hợp lệ.'
                );
            }

            // Kiểm tra mật khẩu hiện tại
            if (!password_verify(
                $currentPassword,
                $account['password_hash']
            )) {
                throw new \InvalidArgumentException(
                    'Mật khẩu hiện tại không chính xác.'
                );
            }

            // Không cho sử dụng lại mật khẩu hiện tại
            if (password_verify(
                $newPassword,
                $account['password_hash']
            )) {
                throw new \InvalidArgumentException(
                    'Mật khẩu mới phải khác mật khẩu hiện tại.'
                );
            }

            $newHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            // Cập nhật mật khẩu và vô hiệu hóa token đặt lại mật khẩu
            $stmt = $db->prepare("
            UPDATE users
            SET password_hash = :password_hash,
                reset_token_hash = NULL,
                reset_token_expires_at = NULL
            WHERE user_id = :user_id
              AND role = :role
              AND status = 'Active'
        ");

            $stmt->execute([
                'password_hash' => $newHash,
                'user_id' => $userId,
                'role' => $role
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new \RuntimeException(
                    'Không thể cập nhật mật khẩu.'
                );
            }

            $db->commit();
        } catch (\Throwable $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }

    // Lấy thông tin tài khoản hiển thị trên Header
    public static function getHeaderUser(int $userId): array|null
    {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT
            u.user_id,
            u.role,
            u.avatar,
            p.provider_logo,
            COALESCE(
                NULLIF(p.organization, ''),
                NULLIF(p.provider_name, ''),
                s.student_name,
                u.email
            ) AS display_name
        FROM users u
        LEFT JOIN students s
            ON s.user_id = u.user_id
        LEFT JOIN providers p
            ON p.user_id = u.user_id
        WHERE u.user_id = :user_id
          AND u.status = 'Active'
          AND u.role IN ('Student', 'Provider')
        LIMIT 1
    ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
