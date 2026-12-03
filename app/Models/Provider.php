<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Provider
{
    // Lấy thông tin nhà cung cấp
    public static function findById(int $userId): array|false
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                p.user_id,
                p.provider_name,
                p.provider_logo,
                p.provider_address,
                p.verification_document,
                p.organization,
                p.contact_email,
                p.provider_phone,
                u.email,
                u.status,
                u.avatar,
                u.created_at
            FROM providers p
            INNER JOIN users u
                ON p.user_id = u.user_id
            WHERE p.user_id = :id
              AND u.role = 'Provider'
            LIMIT 1
        ");

        $stmt->execute(['id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tạo hồ sơ nhà cung cấp
    public static function create(
        int $userId,
        array $data,
        PDO $db
    ): bool {
        $stmt = $db->prepare("
            INSERT INTO providers (
                user_id,
                provider_name,
                provider_logo,
                provider_address,
                verification_document,
                organization,
                contact_email,
                provider_phone
            )
            VALUES (
                :user_id,
                :provider_name,
                :provider_logo,
                :provider_address,
                :verification_document,
                :organization,
                :contact_email,
                :provider_phone
            )
        ");

        return $stmt->execute([
            'user_id' => $userId,
            'provider_name' => $data['provider_name'],
            'provider_logo' => $data['provider_logo'] ?? null,
            'provider_address' => $data['provider_address'],
            'verification_document' =>
            $data['verification_document'],
            'organization' => $data['organization'],
            'contact_email' => $data['contact_email'] ?? null,
            'provider_phone' => $data['provider_phone'] ?? null
        ]);
    }

    // Cập nhật thông tin nhà cung cấp
    public static function updateProfile(
        int $userId,
        array $data
    ): bool {
        $db = Database::connect();

        $stmt = $db->prepare("
            UPDATE providers
            SET
                provider_address = :provider_address,
                contact_email = :contact_email,
                provider_phone = :provider_phone,
                provider_logo = :provider_logo
            WHERE user_id = :user_id
        ");

        return $stmt->execute([
            'provider_address' => $data['provider_address'],
            'contact_email' => $data['contact_email'] ?? null,
            'provider_phone' => $data['provider_phone'] ?? null,
            'provider_logo' => $data['provider_logo'],
            'user_id' => $userId
        ]);
    }

    // Lấy danh sách nhà cung cấp
    public static function getAll(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
            SELECT
                p.*,
                u.email,
                u.status,
                u.created_at
            FROM providers p
            INNER JOIN users u
                ON p.user_id = u.user_id
            WHERE u.role = 'Provider'
            ORDER BY u.created_at DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy danh sách nhà cung cấp theo trạng thái
    public static function getByStatus(string $status): array
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                p.*,
                u.email,
                u.status,
                u.created_at
            FROM providers p
            INNER JOIN users u
                ON p.user_id = u.user_id
            WHERE u.role = 'Provider'
              AND u.status = :status
            ORDER BY u.created_at DESC
        ");

        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Đếm số lượng học bổng của nhà cung cấp
    public static function countScholarships(int $userId): int
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM scholarships
            WHERE user_id = :id
        ");

        $stmt->execute(['id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    // Lấy danh sách nhà cung cấp theo trạng thái xét duyệt
    public static function getReviewList(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT
            u.user_id,
            u.email,
            u.status,
            u.created_at,
            p.provider_name,
            p.provider_logo,
            p.organization,
            p.contact_email,
            p.provider_phone,
            p.provider_address,
            p.verification_document
        FROM users u
        INNER JOIN providers p
            ON p.user_id = u.user_id
        WHERE u.role = 'Provider'
          AND u.status IN ('Pending', 'Active', 'Rejected')
        ORDER BY u.created_at DESC, u.user_id DESC
    ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy đường dẫn giấy tờ xác minh của Provider
    public static function getVerificationDocument(
        int $providerId
    ): string|false {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT p.verification_document
        FROM providers p
        INNER JOIN users u
            ON u.user_id = p.user_id
        WHERE p.user_id = :id
          AND u.role = 'Provider'
        LIMIT 1
    ");

        $stmt->execute([
            'id' => $providerId
        ]);

        $document = $stmt->fetchColumn();

        return is_string($document)
            ? $document
            : false;
    }
    // Admin xét duyệt tài khoản Provider
    public static function review(
        int $providerId,
        string $action
    ): bool {
        $newStatus = match ($action) {
            'approve' => 'Active',
            'reject' => 'Rejected',
            default => null
        };

        if ($providerId <= 0 || $newStatus === null) {
            return false;
        }

        $db = Database::connect();

        $stmt = $db->prepare("
        UPDATE users
        SET status = :new_status
        WHERE user_id = :provider_id
          AND role = 'Provider'
          AND status = 'Pending'
          AND EXISTS (
              SELECT 1
              FROM providers p
              WHERE p.user_id = users.user_id
          )
    ");

        $stmt->execute([
            'new_status' => $newStatus,
            'provider_id' => $providerId
        ]);

        return $stmt->rowCount() === 1;
    }
}
