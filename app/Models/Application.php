<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Application
{
    // Kiểm tra sinh viên đã nộp học bổng này chưa
    public static function hasApplied(
        int $userId,
        int $scholarshipId
    ): bool {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT 1
            FROM applications
            WHERE user_id = :user_id
              AND scholarship_id = :scholarship_id
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $userId,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetchColumn() !== false;
    }

    // Lấy danh sách hồ sơ sinh viên đã nộp
    public static function getByStudent(int $userId): array
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                a.application_id,
                a.scholarship_id,
                a.student_gpa,
                a.student_year,
                a.submitted_at,
                a.note,
                a.status,
                s.scholarship_name,
                s.amount,
                s.end_date
            FROM applications a
            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id
            WHERE a.user_id = :user_id
            ORDER BY a.submitted_at DESC,
                     a.application_id DESC
        ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy một hồ sơ thuộc sinh viên đang đăng nhập
    public static function findById(
        int $applicationId,
        int $userId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                a.application_id,
                a.user_id,
                a.scholarship_id,
                a.student_gpa,
                a.student_year,
                a.submitted_at,
                a.note,
                a.status,
                s.scholarship_name,
                s.amount,
                s.end_date
            FROM applications a
            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id
            WHERE a.application_id = :application_id
              AND a.user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'user_id' => $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tạo hồ sơ ứng tuyển
    // Chỉ gọi sau khi Controller đã kiểm tra
    // quyền, hạn nộp và tài liệu bắt buộc.
    public static function create(
        int $userId,
        int $scholarshipId,
        ?float $studentGpa,
        ?int $studentYear,
        ?string $note,
        ?PDO $db = null
    ): int {
        $db ??= Database::connect();

        $stmt = $db->prepare("
            INSERT INTO applications (
                user_id,
                scholarship_id,
                student_gpa,
                student_year,
                submitted_at,
                note,
                status
            )
            VALUES (
                :user_id,
                :scholarship_id,
                :student_gpa,
                :student_year,
                NOW(),
                :note,
                'Submitted'
            )
        ");

        $stmt->execute([
            'user_id' => $userId,
            'scholarship_id' => $scholarshipId,
            'student_gpa' => $studentGpa,
            'student_year' => $studentYear,
            'note' => $note
        ]);

        return (int) $db->lastInsertId();
    }

    // Lấy danh sách hồ sơ ứng tuyển thuộc Provider
    public static function getByProvider(int $providerId): array
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                a.application_id,
                a.user_id,
                a.scholarship_id,
                a.student_gpa,
                a.student_year,
                a.submitted_at,
                a.status,
                s.scholarship_name,
                st.student_name,
                st.student_code,
                st.student_school,
                st.student_major
            FROM applications a
            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id
            INNER JOIN students st
                ON st.user_id = a.user_id
            WHERE s.user_id = :provider_id
            ORDER BY a.submitted_at DESC,
                     a.application_id DESC
        ");

        $stmt->execute([
            'provider_id' => $providerId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy chi tiết hồ sơ thuộc quyền quản lý của Provider
    public static function findByProvider(
        int $applicationId,
        int $providerId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                a.*,
                s.scholarship_name,
                s.amount,
                s.start_date,
                s.end_date,
                st.student_name,
                st.student_code,
                st.student_school,
                st.student_major,
                st.student_phone,
                u.email AS student_email
            FROM applications a
            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id
            INNER JOIN students st
                ON st.user_id = a.user_id
            INNER JOIN users u
                ON u.user_id = a.user_id
            WHERE a.application_id = :application_id
              AND s.user_id = :provider_id
            LIMIT 1
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'provider_id' => $providerId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Khóa hồ sơ thuộc Provider trong quá trình chấm điểm
    public static function lockByProvider(
        int $applicationId,
        int $providerId,
        PDO $db
    ): array|false {
        $stmt = $db->prepare("
            SELECT a.*
            FROM applications a
            INNER JOIN scholarships s
                ON s.scholarship_id = a.scholarship_id
            WHERE a.application_id = :application_id
              AND s.user_id = :provider_id
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            'application_id' => $applicationId,
            'provider_id' => $providerId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cập nhật trạng thái hồ sơ ứng tuyển
    public static function updateStatus(
        int $applicationId,
        string $status,
        PDO $db
    ): void {
        $allowedStatuses = [
            'Submitted',
            'Under Review',
            'Reviewed'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException(
                'Trạng thái hồ sơ không hợp lệ.'
            );
        }

        $stmt = $db->prepare("
            UPDATE applications
            SET status = :status
            WHERE application_id = :application_id
        ");

        $stmt->execute([
            'status' => $status,
            'application_id' => $applicationId
        ]);
    }

    // Lấy kết quả chấm điểm theo học bổng
    public static function getResultsByScholarship(
        int $providerId,
        int $scholarshipId,
        ?PDO $db = null
    ): array {
        $db ??= Database::connect();

        $stmt = $db->prepare("
        SELECT
            a.application_id,
            a.student_gpa,
            a.submitted_at,

            a.selection_status,
            a.result_email_status,
            a.result_email_sent_at,

            st.student_name,
            st.student_code,
            st.student_school,
            st.student_major,

            u.email AS student_email,

            ROUND(SUM(
                CASE WHEN sc.is_bonus = 0
                THEN aps.score / sc.max_score * sc.weight
                ELSE 0 END
            ), 2) AS main_score,

            ROUND(SUM(
                CASE WHEN sc.is_bonus = 1
                THEN aps.score / sc.max_score * sc.weight
                ELSE 0 END
            ), 2) AS bonus_score

        FROM applications a

        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id

        INNER JOIN students st
            ON st.user_id = a.user_id

        INNER JOIN users u
            ON u.user_id = a.user_id

        INNER JOIN scoring_criteria sc
            ON sc.scholarship_id = a.scholarship_id

        LEFT JOIN application_scores aps
            ON aps.application_id = a.application_id
           AND aps.criteria_id = sc.criteria_id

        WHERE s.user_id = :provider_id
          AND a.scholarship_id = :scholarship_id
          AND a.status = 'Reviewed'

        GROUP BY
            a.application_id,
            a.student_gpa,
            a.submitted_at,
            a.selection_status,
            a.result_email_status,
            a.result_email_sent_at,
            st.student_name,
            st.student_code,
            st.student_school,
            st.student_major,
            u.email

        HAVING COUNT(aps.score_id) = COUNT(sc.criteria_id)

        ORDER BY
            (main_score + bonus_score) DESC,
            a.application_id ASC
    ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return self::rankResults($results);
    }

    // Lấy thông tin học bổng và thống kê
    // phục vụ chức năng xuất kết quả Excel
    public static function getExportInformation(
        int $providerId,
        int $scholarshipId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT
                s.scholarship_id,
                s.scholarship_name,

                COALESCE(
                    NULLIF(p.organization, ''),
                    p.provider_name
                ) AS provider_name,

                COUNT(a.application_id) AS total,

                SUM(
                    CASE
                        WHEN a.status = 'Submitted'
                        THEN 1
                        ELSE 0
                    END
                ) AS submitted,

                SUM(
                    CASE
                        WHEN a.status = 'Under Review'
                        THEN 1
                        ELSE 0
                    END
                ) AS under_review,

                SUM(
                    CASE
                        WHEN a.status = 'Reviewed'
                        THEN 1
                        ELSE 0
                    END
                ) AS reviewed

            FROM scholarships s

            INNER JOIN providers p
                ON p.user_id = s.user_id

            LEFT JOIN applications a
                ON a.scholarship_id = s.scholarship_id

            WHERE s.scholarship_id = :scholarship_id
              AND s.user_id = :provider_id

            GROUP BY
                s.scholarship_id,
                s.scholarship_name,
                p.organization,
                p.provider_name
        ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tính tổng điểm hiển thị và xếp hạng hồ sơ
    public static function rankResults(array $results): array
    {
        $rank = 0;
        $previousTotal = null;

        foreach ($results as $index => &$result) {

            $mainScore = (float) $result['main_score'];
            $bonusScore = (float) $result['bonus_score'];

            // Tổng điểm thực tế dùng để xếp hạng
            $rawTotal = round(
                $mainScore + $bonusScore,
                2
            );

            // Đồng điểm thực tế thì đồng hạng
            if (
                $previousTotal === null ||
                $rawTotal !== $previousTotal
            ) {
                $rank = $index + 1;
            }

            $result['raw_total_score'] = $rawTotal;

            // Tổng điểm chính thức không vượt quá 100
            $result['total_score'] = min(100, $rawTotal);

            $result['rank'] = $rank;

            $previousTotal = $rawTotal;
        }

        unset($result);

        return $results;
    }

    // Khóa toàn bộ hồ sơ của học bổng khi xét chọn
    public static function lockForSelection(
        int $providerId,
        int $scholarshipId,
        PDO $db
    ): array {
        $stmt = $db->prepare("
        SELECT
            a.application_id,
            a.status,
            a.selection_status
        FROM applications a
        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id
        WHERE s.user_id = :provider_id
          AND a.scholarship_id = :scholarship_id
        ORDER BY a.application_id ASC
        FOR UPDATE
    ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Lưu kết quả xét chọn của một hồ sơ
    public static function saveSelectionResult(
        int $applicationId,
        int $scholarshipId,
        int $providerId,
        string $selectionStatus,
        PDO $db
    ): void {
        if (!in_array(
            $selectionStatus,
            ['Passed', 'Failed'],
            true
        )) {
            throw new \InvalidArgumentException(
                'Kết quả xét chọn không hợp lệ.'
            );
        }

        $stmt = $db->prepare("
        UPDATE applications a
        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id
        SET
            a.selection_status = :selection_status,
            a.result_email_status = 'Pending',
            a.result_email_sent_at = NULL
        WHERE a.application_id = :application_id
          AND a.scholarship_id = :scholarship_id
          AND s.user_id = :provider_id
          AND a.status = 'Reviewed'
          AND a.selection_status = 'Pending'
          AND s.results_published_at IS NULL
    ");

        $stmt->execute([
            'selection_status' => $selectionStatus,
            'application_id' => $applicationId,
            'scholarship_id' => $scholarshipId,
            'provider_id' => $providerId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new \RuntimeException(
                'Không thể lưu kết quả xét chọn hồ sơ.'
            );
        }
    }


    // Xét chọn và công bố kết quả trong một transaction
    public static function publishSelection(
        int $providerId,
        int $scholarshipId,
        int $selectedCount,
        string $interviewTime,
        string $interviewLocation,
        array $tieSelectedIds = []
    ): array {
        $interviewLocation = trim($interviewLocation);

        if (
            $selectedCount < 1 ||
            !preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d$/D',
                $interviewTime
            ) ||
            $interviewLocation === '' ||
            mb_strlen($interviewLocation) > 500
        ) {
            throw new \InvalidArgumentException(
                'Thông tin xét chọn hoặc phỏng vấn không hợp lệ.'
            );
        }

        $db = Database::connect();

        try {
            $db->beginTransaction();

            // Kiểm tra quyền sở hữu và khóa học bổng
            $scholarship = Scholarship::lockForSelection(
                $scholarshipId,
                $providerId,
                $db
            );

            if (!$scholarship) {
                throw new \InvalidArgumentException(
                    'Không tìm thấy học bổng.'
                );
            }

            // Chỉ công bố học bổng đã được duyệt và hết hạn
            if (
                $scholarship['status'] !== 'Published' ||
                !(bool) $scholarship['is_expired']
            ) {
                throw new \InvalidArgumentException(
                    'Học bổng chưa kết thúc thời gian nhận hồ sơ.'
                );
            }

            // Không công bố lại kết quả
            if ($scholarship['results_published_at'] !== null) {
                throw new \InvalidArgumentException(
                    'Học bổng đã được công bố kết quả.'
                );
            }

            // Khóa danh sách hồ sơ
            $applications = self::lockForSelection(
                $providerId,
                $scholarshipId,
                $db
            );

            if (empty($applications)) {
                throw new \InvalidArgumentException(
                    'Học bổng chưa có hồ sơ ứng tuyển.'
                );
            }

            // Tất cả hồ sơ phải chấm xong
            foreach ($applications as $application) {

                if ($application['status'] !== 'Reviewed') {
                    throw new \InvalidArgumentException(
                        'Vẫn còn hồ sơ chưa hoàn tất chấm điểm.'
                    );
                }

                if ($application['selection_status'] !== 'Pending') {
                    throw new \InvalidArgumentException(
                        'Danh sách hồ sơ đã có kết quả xét chọn.'
                    );
                }
            }

            // Lấy bảng xếp hạng chính thức
            $results = self::getResultsByScholarship(
                $providerId,
                $scholarshipId,
                $db
            );

            $total = count($applications);

            // Không xét chọn nếu dữ liệu điểm chưa đầy đủ
            if (count($results) !== $total) {
                throw new \InvalidArgumentException(
                    'Một số hồ sơ chưa có đầy đủ dữ liệu điểm.'
                );
            }

            if ($selectedCount > $total) {
                throw new \InvalidArgumentException(
                    'Số lượng được chọn vượt quá tổng số hồ sơ.'
                );
            }

            // Điểm thực tế của sinh viên cuối cùng trong Top
            $cutoffScore = (float)
            $results[$selectedCount - 1]['raw_total_score'];

            $passedIds = [];
            $tieGroup = [];

            // Chia thành nhóm chắc chắn đậu và nhóm đồng điểm
            foreach ($results as $result) {

                $applicationId = (int)
                $result['application_id'];

                $rawTotal = (float)
                $result['raw_total_score'];

                if ($rawTotal > $cutoffScore) {

                    $passedIds[] = $applicationId;
                } elseif ($rawTotal === $cutoffScore) {

                    $tieGroup[] = $applicationId;
                }
            }

            $remainingSlots =
                $selectedCount - count($passedIds);

            // Nếu toàn bộ nhóm đồng điểm đều được chọn
            if (count($tieGroup) === $remainingSlots) {

                $passedIds = array_merge(
                    $passedIds,
                    $tieGroup
                );
            } else {

                // Có đồng điểm ở ranh giới Top:
                // Provider phải quyết định người được chọn
                $tieSelectedIds = array_values(
                    array_unique(
                        array_map('intval', $tieSelectedIds)
                    )
                );

                if (
                    count($tieSelectedIds) !== $remainingSlots ||
                    !empty(array_diff(
                        $tieSelectedIds,
                        $tieGroup
                    ))
                ) {
                    throw new \InvalidArgumentException(
                        'Có sinh viên đồng điểm tại ranh giới xét chọn. '
                            . 'Vui lòng chọn đủ '
                            . $remainingSlots
                            . ' sinh viên trong nhóm đồng điểm.'
                    );
                }

                $passedIds = array_merge(
                    $passedIds,
                    $tieSelectedIds
                );
            }

            $passedMap = array_fill_keys(
                $passedIds,
                true
            );

            // Sử dụng múi giờ Việt Nam
            $timezone = new \DateTimeZone(
                'Asia/Ho_Chi_Minh'
            );

            $publishedAt = new \DateTimeImmutable(
                'now',
                $timezone
            );

            [$hour, $minute] = array_map(
                'intval',
                explode(':', $interviewTime)
            );

            // Ngày phỏng vấn = ngày công bố + 7 ngày
            $interviewAt = $publishedAt
                ->modify('+7 days')
                ->setTime($hour, $minute, 0);

            // Lưu kết quả từng sinh viên
            foreach ($results as $result) {

                $applicationId = (int)
                $result['application_id'];

                $selectionStatus =
                    isset($passedMap[$applicationId])
                    ? 'Passed'
                    : 'Failed';

                self::saveSelectionResult(
                    $applicationId,
                    $scholarshipId,
                    $providerId,
                    $selectionStatus,
                    $db
                );
            }

            // Lưu lịch phỏng vấn và khóa kết quả
            $published = Scholarship::publishResults(
                $scholarshipId,
                $providerId,
                $selectedCount,
                $interviewAt->format('Y-m-d H:i:s'),
                $interviewLocation,
                $publishedAt->format('Y-m-d H:i:s'),
                $db
            );

            if (!$published) {
                throw new \RuntimeException(
                    'Không thể công bố kết quả.'
                );
            }

            $db->commit();

            return [
                'total' => $total,
                'passed' => $selectedCount,
                'failed' => $total - $selectedCount,
                'interview_at' =>
                $interviewAt->format('Y-m-d H:i:s'),
                'published_at' =>
                $publishedAt->format('Y-m-d H:i:s')
            ];
        } catch (\Throwable $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }

    // Lấy danh sách email kết quả cần gửi
    public static function getPendingResultEmails(
        int $providerId,
        int $scholarshipId,
        bool $retryFailed = false,
        int $limit = 5
    ): array {
        $db = Database::connect();

        $limit = max(1, min(5, $limit));

        $emailStatus = $retryFailed
            ? 'Failed'
            : 'Pending';

        $stmt = $db->prepare("
        SELECT
            a.application_id,
            a.selection_status,
            a.result_email_status,

            u.email AS student_email,
            st.student_name,

            s.scholarship_name,
            s.interview_at,
            s.interview_location,
            s.results_published_at,

            COALESCE(
                NULLIF(p.organization, ''),
                p.provider_name
            ) AS provider_name,

            p.contact_email AS provider_email

        FROM applications a

        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id

        INNER JOIN students st
            ON st.user_id = a.user_id

        INNER JOIN users u
            ON u.user_id = a.user_id

        INNER JOIN providers p
            ON p.user_id = s.user_id

        WHERE s.user_id = :provider_id
          AND a.scholarship_id = :scholarship_id
          AND s.results_published_at IS NOT NULL
          AND a.status = 'Reviewed'
          AND a.selection_status IN ('Passed', 'Failed')
          AND a.result_email_status = :email_status

        ORDER BY
            CASE WHEN a.selection_status = 'Passed'
                THEN 0 ELSE 1 END,
            a.application_id ASC

        LIMIT :limit
    ");

        $stmt->bindValue(
            ':provider_id',
            $providerId,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':scholarship_id',
            $scholarshipId,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':email_status',
            $emailStatus,
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Đánh dấu email đang được xử lý
    public static function claimResultEmail(
        int $applicationId,
        int $scholarshipId,
        int $providerId,
        bool $retryFailed = false
    ): bool {
        $db = Database::connect();

        $oldStatus = $retryFailed
            ? 'Failed'
            : 'Pending';

        $stmt = $db->prepare("
        UPDATE applications a

        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id

        SET a.result_email_status = 'Sending'

        WHERE a.application_id = :application_id
          AND a.scholarship_id = :scholarship_id
          AND s.user_id = :provider_id
          AND s.results_published_at IS NOT NULL
          AND a.status = 'Reviewed'
          AND a.selection_status IN ('Passed', 'Failed')
          AND a.result_email_status = :old_status
    ");

        $stmt->execute([
            'application_id' => $applicationId,
            'scholarship_id' => $scholarshipId,
            'provider_id' => $providerId,
            'old_status' => $oldStatus
        ]);

        return $stmt->rowCount() === 1;
    }


    // Cập nhật trạng thái sau khi gửi email
    public static function updateResultEmailStatus(
        int $applicationId,
        int $scholarshipId,
        int $providerId,
        bool $sent
    ): bool {
        $db = Database::connect();

        $newStatus = $sent
            ? 'Sent'
            : 'Failed';

        $sentAt = $sent
            ? (new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Asia/Ho_Chi_Minh')
            ))->format('Y-m-d H:i:s')
            : null;

        $stmt = $db->prepare("
        UPDATE applications a

        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id

        SET
            a.result_email_status = :email_status,
            a.result_email_sent_at = :sent_at

        WHERE a.application_id = :application_id
          AND a.scholarship_id = :scholarship_id
          AND s.user_id = :provider_id
          AND s.results_published_at IS NOT NULL
          AND a.result_email_status = 'Sending'
    ");

        $stmt->execute([
            'email_status' => $newStatus,
            'sent_at' => $sentAt,
            'application_id' => $applicationId,
            'scholarship_id' => $scholarshipId,
            'provider_id' => $providerId
        ]);

        return $stmt->rowCount() === 1;
    }



    // Thống kê kết quả xét chọn và trạng thái gửi email
    public static function getSelectionStatistics(
        int $providerId,
        int $scholarshipId
    ): array {
        $db = Database::connect();

        $stmt = $db->prepare("
        SELECT
            COUNT(a.application_id) AS total,

            SUM(CASE
                WHEN a.selection_status = 'Passed'
                THEN 1 ELSE 0
            END) AS passed,

            SUM(CASE
                WHEN a.selection_status = 'Failed'
                THEN 1 ELSE 0
            END) AS failed,

            SUM(CASE
                WHEN a.result_email_status = 'Pending'
                THEN 1 ELSE 0
            END) AS email_pending,

            SUM(CASE
                WHEN a.result_email_status = 'Sending'
                THEN 1 ELSE 0
            END) AS email_sending,

            SUM(CASE
                WHEN a.result_email_status = 'Sent'
                THEN 1 ELSE 0
            END) AS email_sent,

            SUM(CASE
                WHEN a.result_email_status = 'Failed'
                THEN 1 ELSE 0
            END) AS email_failed

        FROM applications a

        INNER JOIN scholarships s
            ON s.scholarship_id = a.scholarship_id

        WHERE s.user_id = :provider_id
          AND a.scholarship_id = :scholarship_id
          AND s.results_published_at IS NOT NULL
          AND a.selection_status IN ('Passed', 'Failed')
    ");

        $stmt->execute([
            'provider_id' => $providerId,
            'scholarship_id' => $scholarshipId
        ]);

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($stats['total'] ?? 0),
            'passed' => (int) ($stats['passed'] ?? 0),
            'failed' => (int) ($stats['failed'] ?? 0),

            'email_pending' =>
            (int) ($stats['email_pending'] ?? 0),

            'email_sending' =>
            (int) ($stats['email_sending'] ?? 0),

            'email_sent' =>
            (int) ($stats['email_sent'] ?? 0),

            'email_failed' =>
            (int) ($stats['email_failed'] ?? 0)
        ];
    }


    // Thống kê toàn bộ hồ sơ ứng tuyển cho Admin
    public static function getAdminStatistics(): array
    {
        $db = Database::connect();

        $stmt = $db->query("
        SELECT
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
            END) AS reviewed

        FROM applications
    ");

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($stats['total'] ?? 0),

            'submitted' =>
            (int) ($stats['submitted'] ?? 0),

            'under_review' =>
            (int) ($stats['under_review'] ?? 0),

            'reviewed' =>
            (int) ($stats['reviewed'] ?? 0)
        ];
    }
}
