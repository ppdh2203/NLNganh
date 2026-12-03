<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class ScoringCriteria
{
    // Lấy danh sách tiêu chí của một học bổng
    public static function getByScholarship(
        int $scholarshipId,
        ?PDO $db = null
    ): array {
        $db ??= Database::connect();

        $stmt = $db->prepare("
            SELECT
                sc.criteria_id,
                sc.scholarship_id,
                sc.criteria_name,
                sc.max_score,
                sc.weight,
                sc.is_bonus,
                sc.criteria_code,
                sc.required_document_id,
                rd.document_name
            FROM scoring_criteria sc
            LEFT JOIN required_documents rd
                ON rd.required_documents_id =
                   sc.required_document_id
            WHERE sc.scholarship_id = :scholarship_id
            ORDER BY
                sc.is_bonus ASC,
                sc.criteria_id ASC
        ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lưu một tiêu chí chấm điểm
    public static function create(
        int $scholarshipId,
        array $criterion,
        PDO $db
    ): int {
        $stmt = $db->prepare("
            INSERT INTO scoring_criteria (
                scholarship_id,
                criteria_name,
                max_score,
                weight,
                is_bonus,
                criteria_code,
                required_document_id
            )
            VALUES (
                :scholarship_id,
                :criteria_name,
                :max_score,
                :weight,
                :is_bonus,
                :criteria_code,
                :required_document_id
            )
        ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId,
            'criteria_name' => $criterion['criteria_name'],
            'max_score' => $criterion['max_score'],
            'weight' => $criterion['weight'],
            'is_bonus' => $criterion['is_bonus'] ? 1 : 0,
            'criteria_code' =>
            $criterion['criteria_code'] ?? null,
            'required_document_id' =>
            $criterion['required_document_id'] ?? null
        ]);

        return (int) $db->lastInsertId();
    }

    // Xóa tiêu chí cũ khi chỉnh sửa học bổng bị từ chối
    public static function deleteByScholarship(
        int $scholarshipId,
        PDO $db
    ): void {
        $stmt = $db->prepare("
            DELETE FROM scoring_criteria
            WHERE scholarship_id = :scholarship_id
        ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId
        ]);
    }
}
