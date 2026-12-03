<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class PasswordReset
{
    // Băm token kết hợp với mật khẩu hiện tại
    private static function digest(
        string $token,
        string $passwordHash
    ): string {
        return hash('sha256', $token . ':' . $passwordHash);
    }

    // Tạo yêu cầu đặt lại mật khẩu
    public static function issue(string $email): ?array
    {
        $db = Database::connect();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare("
                SELECT
                    user_id,
                    email,
                    password_hash,
                    (
                        reset_token_expires_at >
                        DATE_ADD(NOW(), INTERVAL 14 MINUTE)
                    ) AS cooling
                FROM users
                WHERE email = :email
                  AND status = 'Active'
                  AND role IN ('Student', 'Provider')
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                'email' => $email
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Không có tài khoản hoặc chưa đủ 60 giây
            if (!$user || (int) $user['cooling'] === 1) {
                $db->commit();

                return null;
            }

            // Tạo token ngẫu nhiên
            $token = bin2hex(random_bytes(32));

            // Lưu token đã băm, thời hạn 15 phút
            $stmt = $db->prepare("
                UPDATE users
                SET reset_token_hash = :hash,
                    reset_token_expires_at =
                        DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                WHERE user_id = :id
            ");

            $stmt->execute([
                'hash' => self::digest(
                    $token,
                    $user['password_hash']
                ),
                'id' => $user['user_id']
            ]);

            $db->commit();

            return [
                'id' => (int) $user['user_id'],
                'email' => $user['email'],
                'token' => $token
            ];

        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }

    // Kiểm tra tài khoản và token
    private static function account(
        int $id,
        string $token
    ): ?array {
        if (
            $id <= 0 ||
            !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {
            return null;
        }

        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                password_hash,
                reset_token_hash
            FROM users
            WHERE user_id = :id
              AND status = 'Active'
              AND role IN ('Student', 'Provider')
              AND reset_token_expires_at > NOW()
            LIMIT 1
        ");

        $stmt->execute([
            'id' => $id
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$row ||
            !is_string($row['reset_token_hash']) ||
            !hash_equals(
                $row['reset_token_hash'],
                self::digest($token, $row['password_hash'])
            )
        ) {
            return null;
        }

        return $row;
    }

    // Kiểm tra token còn hiệu lực
    public static function valid(
        int $id,
        string $token
    ): bool {
        return self::account($id, $token) !== null;
    }

    // Cập nhật mật khẩu và vô hiệu hóa token
    public static function consume(
        int $id,
        string $token,
        string $password
    ): bool {
        $row = self::account($id, $token);

        if (!$row) {
            return false;
        }

        $db = Database::connect();

        $stmt = $db->prepare("
            UPDATE users
            SET password_hash = :new_hash,
                reset_token_hash = NULL,
                reset_token_expires_at = NULL
            WHERE user_id = :id
              AND reset_token_hash = :token_hash
              AND BINARY password_hash = :old_hash
              AND reset_token_expires_at > NOW()
              AND status = 'Active'
              AND role IN ('Student', 'Provider')
        ");

        $stmt->execute([
            'new_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'id' => $id,
            'token_hash' => $row['reset_token_hash'],
            'old_hash' => $row['password_hash']
        ]);

        return $stmt->rowCount() === 1;
    }
}