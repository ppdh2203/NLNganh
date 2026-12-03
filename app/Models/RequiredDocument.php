<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class RequiredDocument
{
    // Tìm giấy tờ yêu cầu theo ID
    public static function findById(
        int $documentId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT *
            FROM required_documents
            WHERE required_documents_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $documentId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy danh sách giấy tờ theo điều kiện ứng tuyển
    public static function getByRequirement(
        int $requirementId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT *
            FROM required_documents
            WHERE requirement_id = :id
            ORDER BY
                is_required DESC,
                required_documents_id ASC
        ");

        $stmt->execute(['id' => $requirementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy danh sách giấy tờ của một học bổng
    public static function getByScholarship(
        int $scholarshipId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                rd.required_documents_id,
                rd.document_name,
                rd.description,
                rd.is_required
            FROM required_documents rd
            INNER JOIN application_requirements ar
                ON rd.requirement_id = ar.requirement_id
            WHERE ar.scholarship_id = :id
            ORDER BY
                rd.is_required DESC,
                rd.required_documents_id ASC
        ");

        $stmt->execute(['id' => $scholarshipId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tạo giấy tờ yêu cầu
    public static function create(
        int $requirementId,
        array $data,
        PDO $db
    ): int {
        $stmt = $db->prepare("
            INSERT INTO required_documents (
                requirement_id,
                document_name,
                description,
                is_required
            )
            VALUES (
                :requirement_id,
                :document_name,
                :description,
                :is_required
            )
        ");

        $stmt->execute([
            'requirement_id' => $requirementId,
            'document_name' => $data['document_name'],
            'description' => $data['description'] ?? null,
            'is_required' => !empty($data['is_required'])
                ? 1 : 0
        ]);

        return (int) $db->lastInsertId();
    }

    // Tạo danh sách giấy tờ yêu cầu
    public static function createMany(
        int $requirementId,
        array $documents,
        PDO $db
    ): array {
        $documentIds = [];

        foreach ($documents as $index => $document) {
            $documentIds[$index] = self::create(
                $requirementId,
                $document,
                $db
            );
        }

        return $documentIds;
    }

    // Xóa giấy tờ theo điều kiện ứng tuyển
    public static function deleteByRequirement(
        int $requirementId,
        PDO $db
    ): bool {
        $stmt = $db->prepare("
            DELETE FROM required_documents
            WHERE requirement_id = :id
        ");

        return $stmt->execute([
            'id' => $requirementId
        ]);
    }
}