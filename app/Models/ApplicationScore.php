<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class ApplicationScore
{
    // Lấy danh sách điểm đã lưu của một hồ sơ
    public static function getByApplication(
        int $applicationId,
        ?PDO $db = null
    ): array {
        $db ??= Database::connect();

        $stmt = $db->prepare("
            SELECT
                score_id,
                application_id,
                criteria_id,
                score,
                comment,
                score_at
            FROM application_scores
            WHERE application_id = :application_id
            ORDER BY criteria_id ASC
        ");

        $stmt->execute([
            'application_id' => $applicationId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Sắp xếp điểm theo ID tiêu chí
    public static function getIndexedByApplication(
        int $applicationId,
        ?PDO $db = null
    ): array {
        $scores = self::getByApplication(
            $applicationId,
            $db
        );

        $result = [];

        foreach ($scores as $score) {

            $result[
                (int) $score['criteria_id']
            ] = $score;
        }

        return $result;
    }

    // Thêm điểm mới hoặc cập nhật điểm đã tồn tại
    public static function save(
        int $applicationId,
        int $criteriaId,
        float $score,
        ?string $comment,
        PDO $db
    ): void {
        $stmt = $db->prepare("
            INSERT INTO application_scores (
                application_id,
                criteria_id,
                score,
                comment,
                score_at
            )
            VALUES (
                :application_id,
                :criteria_id,
                :score,
                :comment,
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                score = :updated_score,
                comment = :updated_comment,
                score_at = NOW()
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'criteria_id' => $criteriaId,
            'score' => $score,
            'comment' => $comment,
            'updated_score' => $score,
            'updated_comment' => $comment
        ]);
    }

    // Xóa điểm khi Provider bỏ trống tiêu chí
    public static function delete(
        int $applicationId,
        int $criteriaId,
        PDO $db
    ): void {
        $stmt = $db->prepare("
            DELETE FROM application_scores
            WHERE application_id = :application_id
              AND criteria_id = :criteria_id
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'criteria_id' => $criteriaId
        ]);
    }

    // Lấy chi tiết điểm và liên kết giấy tờ
    // phục vụ xuất kết quả Excel
    public static function getExportDetails(
        int $providerId,
        int $scholarshipId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                a.application_id,
                st.student_code,
                st.student_name,

                sc.criteria_id,
                sc.criteria_name,
                sc.max_score,
                sc.weight,
                sc.is_bonus,
                sc.criteria_code,
                sc.required_document_id,

                rd.document_name,

                aps.score,
                aps.comment,
                aps.score_at,

                ROUND(
                    aps.score / NULLIF(sc.max_score, 0)
                    * sc.weight,
                    2
                ) AS weighted_score

            FROM application_scores aps

            INNER JOIN applications a
                ON a.application_id = aps.application_id

            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id

            INNER JOIN students st
                ON st.user_id = a.user_id

            INNER JOIN scoring_criteria sc
                ON sc.criteria_id = aps.criteria_id
               AND sc.scholarship_id = a.scholarship_id

            LEFT JOIN required_documents rd
                ON rd.required_documents_id =
                   sc.required_document_id

            WHERE s.user_id = :provider_id
              AND a.scholarship_id = :scholarship_id
              AND a.status = 'Reviewed'

            ORDER BY
                a.application_id ASC,
                sc.is_bonus ASC,
                sc.criteria_id ASC
        ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}