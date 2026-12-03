<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class ApplicationDocument
{
    // Lưu thông tin một tài liệu đã tải lên
    public static function create(
        int $applicationId,
        int $requiredDocumentId,
        string $docName,
        string $fileUrl,
        string $docType,
        ?PDO $db = null
    ): int {
        $db ??= Database::connect();

        $stmt = $db->prepare("
            INSERT INTO application_documents (
                application_id,
                required_document_id,
                doc_name,
                file_url,
                doc_type,
                uploaded_at
            )
            VALUES (
                :application_id,
                :required_document_id,
                :doc_name,
                :file_url,
                :doc_type,
                NOW()
            )
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'required_document_id' => $requiredDocumentId,
            'doc_name' => $docName,
            'file_url' => $fileUrl,
            'doc_type' => $docType
        ]);

        return (int) $db->lastInsertId();
    }

    // Lấy các tài liệu thuộc một hồ sơ
    public static function getByApplication(
        int $applicationId,
        ?PDO $db = null
    ): array {
        $db ??= Database::connect();

        $stmt = $db->prepare("
            SELECT
                doc_id,
                application_id,
                required_document_id,
                doc_name,
                file_url,
                doc_type,
                uploaded_at
            FROM application_documents
            WHERE application_id = :application_id
            ORDER BY doc_id ASC
        ");

        $stmt->execute([
            'application_id' => $applicationId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy tài liệu minh chứng phục vụ xuất kết quả
    public static function getExportDocuments(
        int $providerId,
        int $scholarshipId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                ad.doc_id,
                ad.application_id,
                ad.required_document_id,
                ad.doc_name,
                ad.file_url,
                ad.doc_type,
                ad.uploaded_at,

                st.student_code,
                st.student_name,

                rd.document_name,
                rd.is_required

            FROM application_documents ad

            INNER JOIN applications a
                ON a.application_id = ad.application_id

            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id

            INNER JOIN students st
                ON st.user_id = a.user_id

            INNER JOIN required_documents rd
                ON rd.required_documents_id =
                   ad.required_document_id

            INNER JOIN application_requirements ar
                ON ar.requirement_id = rd.requirement_id
               AND ar.scholarship_id = a.scholarship_id

            WHERE s.user_id = :provider_id
              AND a.scholarship_id = :scholarship_id
              AND a.status = 'Reviewed'

            ORDER BY
                a.application_id ASC,
                rd.is_required DESC,
                ad.doc_id ASC
        ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}