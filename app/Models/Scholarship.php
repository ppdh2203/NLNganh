<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Scholarship
{
    // Lấy các học bổng công khai và còn trong thời gian nhận hồ sơ
    public static function getPublished(int $limit = 3): array
    {
        $db = Database::connect();

        $sql = "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.description,
                s.amount,
                s.start_date,
                s.end_date,
                p.provider_name
            FROM scholarships s
            INNER JOIN providers p ON s.user_id = p.user_id
            WHERE s.status = 'Published'
              AND s.start_date <= CURDATE()
              AND s.end_date >= CURDATE()
            ORDER BY s.created_at DESC, s.scholarship_id DESC
            LIMIT :limit
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Phân trang danh sách học bổng đang nhận hồ sơ
    public static function paginatePublished(
        int $page = 1,
        int $perPage = 9
    ): array {
        $db = Database::connect();

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $from = "
        FROM scholarships s
        INNER JOIN providers p
            ON p.user_id = s.user_id
        WHERE s.status = 'Published'
          AND s.start_date <= CURDATE()
          AND s.end_date >= CURDATE()
    ";

        // Đếm tổng số học bổng hợp lệ
        $stmt = $db->query("SELECT COUNT(*) " . $from);

        $total = (int) $stmt->fetchColumn();

        // Tính tổng số trang
        $totalPages = max(1, (int) ceil($total / $perPage));

        // Xử lý số trang vượt quá giới hạn
        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        // Lấy học bổng thuộc trang hiện tại
        $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.description,
            s.amount,
            s.start_date,
            s.end_date,
            p.provider_name
        " . $from . "
        ORDER BY s.created_at DESC, s.scholarship_id DESC
        LIMIT :limit OFFSET :offset
    ";

        $stmt = $db->prepare($sql);

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return [
            'scholarships' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'totalScholarships' => $total,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage
        ];
    }

    // Tìm kiếm và lọc học bổng công khai
    // Tìm học bổng công khai theo tên
    public static function searchPublished(string $keyword = ''): array
    {
        $db = Database::connect();

        $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.description,
            s.amount,
            s.start_date,
            s.end_date,
            p.provider_name
        FROM scholarships s
        INNER JOIN providers p ON p.user_id = s.user_id
        WHERE s.status = 'Published'
          AND s.start_date <= CURDATE()
          AND s.end_date >= CURDATE()
        ";

        $params = [];

        if ($keyword !== '') {

            // Từ khóa ngắn: yêu cầu khớp nguyên từ.
            // Từ khóa dài: tìm theo cụm từ.
            $isShortKeyword = mb_strlen($keyword, 'UTF-8') <= 3;

            if ($isShortKeyword) {
                $pattern = '(^|[^[:alnum:]])'
                    . preg_quote($keyword, '/')
                    . '($|[^[:alnum:]])';
            } else {
                $pattern = preg_quote($keyword, '/');
            }

            $sql .= "
            AND (
                REGEXP_LIKE(
                    s.scholarship_name COLLATE utf8mb4_0900_as_ci,
                    :name_pattern
                )
                OR REGEXP_LIKE(
                    s.description COLLATE utf8mb4_0900_as_ci,
                    :description_pattern
                )
                OR REGEXP_LIKE(
                    p.provider_name COLLATE utf8mb4_0900_as_ci,
                    :provider_pattern
                )
                OR EXISTS (
                    SELECT 1
                    FROM application_requirements ar
                    WHERE ar.scholarship_id = s.scholarship_id
                      AND (
                          REGEXP_LIKE(
                              ar.required_major COLLATE utf8mb4_0900_as_ci,
                              :major_pattern
                          )
                          OR CAST(ar.required_gpa AS CHAR) LIKE :gpa_keyword
                          OR CAST(ar.required_year AS CHAR) LIKE :year_keyword
                      )
                )
            )
            ";

            $params = [
                'name_pattern' => $pattern,
                'description_pattern' => $pattern,
                'provider_pattern' => $pattern,
                'major_pattern' => $pattern,
                'gpa_keyword' => '%' . $keyword . '%',
                'year_keyword' => '%' . $keyword . '%'
            ];
        }

        $sql .= "
        ORDER BY s.created_at DESC, s.scholarship_id DESC
        LIMIT 100
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy học bổng hợp lệ để tìm kiếm ngữ nghĩa bằng MiniLM
    public static function getSemanticSearchData(): array
    {
        $db = Database::connect();

        $sql = "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.description,
                s.amount,
                s.start_date,
                s.end_date,
                p.provider_name,
                ar.required_gpa,
                ar.required_year,
                ar.required_major
            FROM scholarships s
            INNER JOIN providers p
                ON p.user_id = s.user_id
            LEFT JOIN application_requirements ar
                ON ar.scholarship_id = s.scholarship_id
            WHERE s.status = 'Published'
              AND s.start_date <= CURDATE()
              AND s.end_date >= CURDATE()
            ORDER BY s.created_at DESC, s.scholarship_id DESC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$items) {
            return [];
        }

        // Một truy vấn bổ sung để lấy toàn bộ minh chứng (không N+1).
        $ids = array_column($items, 'scholarship_id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $docs = $db->prepare("SELECT ar.scholarship_id, rd.document_name,
            rd.description, rd.is_required
            FROM application_requirements ar
            INNER JOIN required_documents rd ON rd.requirement_id = ar.requirement_id
            WHERE ar.scholarship_id IN ($placeholders)
            ORDER BY ar.scholarship_id, rd.required_documents_id");
        $docs->execute($ids);
        $byId = [];
        foreach ($docs->fetchAll(PDO::FETCH_ASSOC) as $doc) {
            $byId[(int) $doc['scholarship_id']][] = $doc;
        }
        foreach ($items as &$item) {
            $item['documents'] = $byId[(int) $item['scholarship_id']] ?? [];
        }
        unset($item);
        return $items;
    }

    // Lấy thông tin chi tiết một học bổng theo ID
    public static function findById(int $id): array|false
    {
        $db = Database::connect();

        $sql = "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.description,
                s.amount,
                s.start_date,
                s.end_date,
                p.provider_name
            FROM scholarships s
            INNER JOIN providers p ON s.user_id = p.user_id
            WHERE s.scholarship_id = :id
              AND s.status = 'Published'
              AND s.start_date <= CURDATE()
              AND s.end_date >= CURDATE()
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy điều kiện ứng tuyển của một học bổng
    public static function getRequirements(
        int $scholarshipId
    ): array|false {
        return ApplicationRequirement::getByScholarship(
            $scholarshipId
        );
    }

    // Lấy danh sách giấy tờ cần nộp của một học bổng
    public static function getRequiredDocuments(
        int $scholarshipId
    ): array {
        return RequiredDocument::getByScholarship(
            $scholarshipId
        );
    }

    // Lấy danh sách học bổng theo trạng thái để Admin xét duyệt
    public static function getByStatus(string $status): array
    {
        $allowedStatuses = ['Pending', 'Published', 'Rejected'];

        if (!in_array($status, $allowedStatuses, true)) {
            return [];
        }

        $db = Database::connect();

        $sql = "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.description,
                s.amount,
                s.start_date,
                s.end_date,
                s.status,
                s.created_at,
                s.user_id,
                p.provider_name,
                p.organization
            FROM scholarships s
            INNER JOIN providers p ON p.user_id = s.user_id
            WHERE s.status = :status
            ORDER BY s.created_at DESC, s.scholarship_id DESC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute(['status' => $status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Admin xét duyệt học bổng
    public static function review(
        int $scholarshipId,
        string $action,
        ?string $reason = null
    ): bool {
        $newStatus = match ($action) {
            'approve' => 'Published',
            'reject' => 'Rejected',
            default => null
        };

        if ($scholarshipId <= 0 || $newStatus === null) {
            return false;
        }

        if ($action === 'reject' && ($reason === null || trim($reason) === '')) {
            return false;
        }

        $db = Database::connect();

        $sql = "
        UPDATE scholarships
        SET
            status = :new_status,
            rejection_reason = :rejection_reason
        WHERE scholarship_id = :scholarship_id
          AND status = 'Pending'
          AND EXISTS (
              SELECT 1
              FROM users u
              WHERE u.user_id = scholarships.user_id
                AND u.role = 'Provider'
                AND u.status = 'Active'
          )
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            'new_status' => $newStatus,
            'rejection_reason' => $action === 'reject' ? $reason : null,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->rowCount() === 1;
    }

    // Tạo học bổng cùng điều kiện, giấy tờ và tiêu chí chấm điểm
    public static function create(
        int $providerId,
        array $data,
        array $documents,
        array $criteria
    ): int {
        $db = Database::connect();

        try {
            // Bắt đầu transaction
            $db->beginTransaction();

            // 1. Lưu thông tin học bổng
            $stmt = $db->prepare("
                INSERT INTO scholarships (
                    user_id,
                    scholarship_name,
                    description,
                    amount,
                    start_date,
                    end_date,
                    status
                )
                VALUES (
                    :user_id,
                    :scholarship_name,
                    :description,
                    :amount,
                    :start_date,
                    :end_date,
                    'Pending'
                )
            ");

            $stmt->execute([
                'user_id' => $providerId,
                'scholarship_name' => $data['scholarship_name'],
                'description' => $data['description'],
                'amount' => $data['amount'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date']
            ]);

            $scholarshipId = (int) $db->lastInsertId();

            // 2. Lưu điều kiện ứng tuyển
            $requirementId = ApplicationRequirement::create(
                $scholarshipId,
                $data,
                $db
            );

            // 3. Lưu các giấy tờ yêu cầu
            $documentIds = RequiredDocument::createMany(
                $requirementId,
                $documents,
                $db
            );
            // 4. Lưu tiêu chí chấm điểm
            foreach ($criteria as $criterion) {
                $documentIndex = $criterion['document_index'] ?? null;

                if (
                    $documentIndex !== null &&
                    !isset($documentIds[$documentIndex])
                ) {
                    throw new \InvalidArgumentException(
                        'Giấy tờ minh chứng của tiêu chí không hợp lệ.'
                    );
                }

                $criterion['required_document_id'] =
                    $documentIndex !== null
                    ? $documentIds[$documentIndex]
                    : null;

                ScoringCriteria::create(
                    $scholarshipId,
                    $criterion,
                    $db
                );
            }

            // 5. Xác nhận lưu toàn bộ
            $db->commit();

            return $scholarshipId;
        } catch (\Throwable $e) {
            // Có lỗi thì hủy toàn bộ thay đổi
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }

    // Lấy chi tiết học bổng thuộc Provider đang đăng nhập
    public static function findByProvider(
        int $scholarshipId,
        int $providerId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT
            scholarship_id,
            scholarship_name,
            description,
            amount,
            start_date,
            end_date,
            status,
            rejection_reason,
            created_at,
            selected_count,
            interview_at,
            interview_location,
            results_published_at,
            (end_date < CURDATE()) AS is_expired
        FROM scholarships
        WHERE scholarship_id = :scholarship_id
          AND user_id = :user_id
        LIMIT 1
    ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId,
            'user_id' => $providerId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Chỉnh sửa học bổng bị từ chối và gửi xét duyệt lại
    public static function resubmitRejected(
        int $scholarshipId,
        int $providerId,
        array $data,
        array $documents,
        array $criteria
    ): bool {
        $db = Database::connect();

        try {
            $db->beginTransaction();

            // Khóa học bổng để tránh cập nhật đồng thời
            // Chỉ cho phép chỉnh sửa học bổng chờ duyệt hoặc bị từ chối.
            $stmt = $db->prepare("
                SELECT scholarship_id
                FROM scholarships
                WHERE scholarship_id = :id
                AND user_id = :provider_id
                AND status IN ('Pending', 'Rejected')
                FOR UPDATE
            ");

            $stmt->execute([
                'id' => $scholarshipId,
                'provider_id' => $providerId
            ]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $db->rollBack();
                return false;
            }

            // Không thay đổi tiêu chí nếu đã có hồ sơ ứng tuyển
            $stmt = $db->prepare("
                SELECT 1
                FROM applications
                WHERE scholarship_id = :id
                LIMIT 1
            ");

            $stmt->execute([
                'id' => $scholarshipId
            ]);

            if ($stmt->fetchColumn() !== false) {
                $db->rollBack();
                return false;
            }

            // Cập nhật học bổng và đưa về trạng thái chờ duyệt.
            $stmt = $db->prepare("
            UPDATE scholarships
            SET scholarship_name = :name,
                description = :description,
                amount = :amount,
                start_date = :start_date,
                end_date = :end_date,
                status = 'Pending',
                rejection_reason = NULL
            WHERE scholarship_id = :id
            AND user_id = :provider_id
            AND status IN ('Pending', 'Rejected')
        ");

            $stmt->execute([
                'name' => $data['scholarship_name'],
                'description' => $data['description'],
                'amount' => $data['amount'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'id' => $scholarshipId,
                'provider_id' => $providerId
            ]);

            // Tìm bộ điều kiện ứng tuyển hiện có
            $requirementId = ApplicationRequirement::findIdForUpdate(
                $scholarshipId,
                $db
            );

            if ($requirementId === false) {

                // Chưa có điều kiện thì tạo mới
                $requirementId = ApplicationRequirement::create(
                    $scholarshipId,
                    $data,
                    $db
                );
            } else {

                // Đã có điều kiện thì cập nhật
                ApplicationRequirement::update(
                    $requirementId,
                    $data,
                    $db
                );
            }

            // Xóa tiêu chí cũ trước khi thay thế giấy tờ
            ScoringCriteria::deleteByScholarship(
                $scholarshipId,
                $db
            );

            // Xóa danh sách giấy tờ cũ
            RequiredDocument::deleteByRequirement(
                $requirementId,
                $db
            );

            // Lưu danh sách giấy tờ mới
            $documentIds = RequiredDocument::createMany(
                $requirementId,
                $documents,
                $db
            );

            // Lưu bộ tiêu chí chấm điểm mới
            foreach ($criteria as $criterion) {
                $documentIndex = $criterion['document_index'] ?? null;

                if (
                    $documentIndex !== null &&
                    !isset($documentIds[$documentIndex])
                ) {
                    throw new \InvalidArgumentException(
                        'Giấy tờ minh chứng của tiêu chí không hợp lệ.'
                    );
                }

                $criterion['required_document_id'] =
                    $documentIndex !== null
                    ? $documentIds[$documentIndex]
                    : null;

                ScoringCriteria::create(
                    $scholarshipId,
                    $criterion,
                    $db
                );
            }

            // Xác nhận lưu toàn bộ
            $db->commit();

            return true;
        } catch (\Throwable $e) {
            // Có lỗi thì hủy toàn bộ thay đổi
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }
    // Lấy thông tin để gửi email xác nhận nộp hồ sơ
    public static function getApplicationEmailData(
        int $applicationId,
        int $studentId
    ): array|false {
        $db = Database::connect();

        $sql = "
        SELECT
            a.application_id,
            a.submitted_at,
            u.email AS student_email,
            st.student_name,
            s.scholarship_name,
            p.provider_name,
            p.organization,
            p.contact_email AS provider_email
        FROM applications a
        INNER JOIN users u
            ON u.user_id = a.user_id
        INNER JOIN students st
            ON st.user_id = a.user_id
        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id
        INNER JOIN providers p
            ON p.user_id = s.user_id
        WHERE a.application_id = :application_id
          AND a.user_id = :student_id
        LIMIT 1
    ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            'application_id' => $applicationId,
            'student_id' => $studentId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Đếm tổng số học bổng trong hệ thống
    public static function countAll(): int
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT COUNT(*)
        FROM scholarships
    ");

        return (int) $stmt->fetchColumn();
    }
    // Thống kê học bổng thuộc nhà cung cấp
    public static function getStatisticsByProvider(
        int $providerId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT
            COUNT(*) AS total,

            SUM(CASE WHEN status = 'Pending'
                THEN 1 ELSE 0 END) AS pending,

            SUM(CASE WHEN status = 'Published'
                THEN 1 ELSE 0 END) AS published,

            SUM(CASE WHEN status = 'Rejected'
                THEN 1 ELSE 0 END) AS rejected

        FROM scholarships
        WHERE user_id = :user_id
    ");

        $stmt->execute([
            'user_id' => $providerId
        ]);

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($stats['total'] ?? 0),
            'pending' => (int) ($stats['pending'] ?? 0),
            'published' => (int) ($stats['published'] ?? 0),
            'rejected' => (int) ($stats['rejected'] ?? 0)
        ];
    }

    // Khóa học bổng và kiểm tra còn nhận hồ sơ
    public static function lockAvailableForApplication(
        int $scholarshipId,
        PDO $db
    ): bool {
        $stmt = $db->prepare("
        SELECT scholarship_id
        FROM scholarships
        WHERE scholarship_id = :id
          AND status = 'Published'
          AND start_date <= CURDATE()
          AND end_date >= CURDATE()
          AND results_published_at IS NULL
        FOR UPDATE
    ");

        $stmt->execute([
            'id' => $scholarshipId
        ]);

        return $stmt->fetchColumn() !== false;
    }
    // Khóa học bổng trong quá trình xét chọn sinh viên
    public static function lockForSelection(
        int $scholarshipId,
        int $providerId,
        PDO $db
    ): array|false {
        $stmt = $db->prepare("
        SELECT
            scholarship_id,
            scholarship_name,
            user_id,
            status,
            end_date,
            selected_count,
            interview_at,
            interview_location,
            results_published_at,
            (end_date < CURDATE()) AS is_expired
        FROM scholarships
        WHERE scholarship_id = :scholarship_id
          AND user_id = :provider_id
        LIMIT 1
        FOR UPDATE
    ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId,
            'provider_id' => $providerId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lưu thông tin xét chọn và lịch phỏng vấn
    public static function publishResults(
        int $scholarshipId,
        int $providerId,
        int $selectedCount,
        string $interviewAt,
        string $interviewLocation,
        string $publishedAt,
        PDO $db
    ): bool {
        $stmt = $db->prepare("
        UPDATE scholarships
        SET
            selected_count = :selected_count,
            interview_at = :interview_at,
            interview_location = :interview_location,
            results_published_at = :published_at
        WHERE scholarship_id = :scholarship_id
          AND user_id = :provider_id
          AND status = 'Published'
          AND end_date < CURDATE()
          AND results_published_at IS NULL
    ");

        $stmt->execute([
            'selected_count' => $selectedCount,
            'interview_at' => $interviewAt,
            'interview_location' => $interviewLocation,
            'published_at' => $publishedAt,
            'scholarship_id' => $scholarshipId,
            'provider_id' => $providerId
        ]);

        return $stmt->rowCount() === 1;
    }

    // Lấy danh sách học bổng của một Provider
    public static function getByProvider(int $providerId): array
    {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT
            scholarship_id,
            scholarship_name,
            description,
            amount,
            start_date,
            end_date,
            status,
            created_at
        FROM scholarships
        WHERE user_id = :user_id
        ORDER BY created_at DESC, scholarship_id DESC
    ");

        $stmt->execute([
            'user_id' => $providerId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Lấy toàn bộ học bổng phục vụ quản lý Admin
    public static function getAdminManagementList(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.user_id,
            s.amount,
            s.start_date,
            s.end_date,
            s.status,
            s.created_at,
            s.rejection_reason,
            s.selected_count,
            s.results_published_at,
            s.interview_at,
            s.interview_location,

            p.provider_name,
            p.organization,

            CASE
                WHEN s.status = 'Pending'
                    THEN 'Pending'

                WHEN s.status = 'Rejected'
                    THEN 'Rejected'

                WHEN s.status = 'Published'
                    AND s.end_date < CURDATE()
                    THEN 'Expired'

                WHEN s.status = 'Published'
                    AND s.start_date > CURDATE()
                    THEN 'Upcoming'

                WHEN s.status = 'Published'
                    THEN 'Open'

                ELSE 'Other'
            END AS management_status,

            COALESCE(a.total, 0)
                AS application_count,

            COALESCE(a.submitted, 0)
                AS submitted_count,

            COALESCE(a.under_review, 0)
                AS under_review_count,

            COALESCE(a.reviewed, 0)
                AS reviewed_count,

            COALESCE(a.passed, 0)
                AS passed_count,

            COALESCE(a.failed, 0)
                AS failed_count,

            COALESCE(a.email_sent, 0)
                AS email_sent_count

        FROM scholarships s

        LEFT JOIN providers p
            ON p.user_id = s.user_id

        LEFT JOIN (
            SELECT
                scholarship_id,

                COUNT(*) AS total,

                SUM(CASE
                    WHEN status = 'Submitted'
                    THEN 1 ELSE 0
                END) AS submitted,

                SUM(CASE
                    WHEN status = 'Under Review'
                    THEN 1 ELSE 0
                END) AS under_review,

                SUM(CASE
                    WHEN status = 'Reviewed'
                    THEN 1 ELSE 0
                END) AS reviewed,

                SUM(CASE
                    WHEN selection_status = 'Passed'
                    THEN 1 ELSE 0
                END) AS passed,

                SUM(CASE
                    WHEN selection_status = 'Failed'
                    THEN 1 ELSE 0
                END) AS failed,

                SUM(CASE
                    WHEN result_email_status = 'Sent'
                    THEN 1 ELSE 0
                END) AS email_sent

            FROM applications

            GROUP BY scholarship_id

        ) a ON a.scholarship_id = s.scholarship_id

        ORDER BY
            s.created_at DESC,
            s.scholarship_id DESC
    ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
