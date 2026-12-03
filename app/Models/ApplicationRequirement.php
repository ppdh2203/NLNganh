<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class ApplicationRequirement
{
    // Tìm điều kiện ứng tuyển theo ID
    public static function findById(
        int $requirementId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT *
            FROM application_requirements
            WHERE requirement_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $requirementId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy điều kiện ứng tuyển của học bổng
    public static function getByScholarship(
        int $scholarshipId
    ): array|false {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT required_gpa,
                   required_year,
                   required_major
            FROM application_requirements
            WHERE scholarship_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $scholarshipId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tạo điều kiện ứng tuyển
    public static function create(
        int $scholarshipId,
        array $data,
        PDO $db
    ): int {
        $stmt = $db->prepare("
            INSERT INTO application_requirements (
                scholarship_id,
                required_gpa,
                required_year,
                required_major
            )
            VALUES (
                :scholarship_id,
                :required_gpa,
                :required_year,
                :required_major
            )
        ");

        $stmt->execute([
            'scholarship_id' => $scholarshipId,
            'required_gpa' => $data['required_gpa'],
            'required_year' => $data['required_year'],
            'required_major' => $data['required_major']
        ]);

        return (int) $db->lastInsertId();
    }

    // Cập nhật điều kiện ứng tuyển
    public static function update(
        int $requirementId,
        array $data,
        PDO $db
    ): bool {
        $stmt = $db->prepare("
            UPDATE application_requirements
            SET
                required_gpa = :required_gpa,
                required_year = :required_year,
                required_major = :required_major
            WHERE requirement_id = :id
        ");

        return $stmt->execute([
            'required_gpa' => $data['required_gpa'],
            'required_year' => $data['required_year'],
            'required_major' => $data['required_major'],
            'id' => $requirementId
        ]);
    }

    // Lấy ID điều kiện ứng tuyển trong transaction
    public static function findIdForUpdate(
        int $scholarshipId,
        PDO $db
    ): int|false {
        $stmt = $db->prepare("
            SELECT requirement_id
            FROM application_requirements
            WHERE scholarship_id = :id
            FOR UPDATE
        ");

        $stmt->execute(['id' => $scholarshipId]);

        $id = $stmt->fetchColumn();

        return $id === false ? false : (int) $id;
    }

    // Kiểm tra sinh viên có đáp ứng điều kiện năm học
    public static function matchesYear(
        int $studentYear,
        ?string $requiredYear
    ): bool {
        $requiredYear = preg_replace(
            '/\s+/',
            '',
            $requiredYear ?? ''
        );

        // Không giới hạn năm học
        if ($requiredYear === '' || $requiredYear === '0') {
            return true;
        }

        // Ví dụ: 2
        if (ctype_digit($requiredYear)) {
            return $studentYear === (int) $requiredYear;
        }

        // Ví dụ: >=2
        if (preg_match('/^>=(\d+)$/D', $requiredYear, $matches)) {
            return $studentYear >= (int) $matches[1];
        }

        // Ví dụ: <=3
        if (preg_match('/^<=(\d+)$/D', $requiredYear, $matches)) {
            return $studentYear <= (int) $matches[1];
        }

        // Ví dụ: 2-4
        if (preg_match('/^(\d+)-(\d+)$/D', $requiredYear, $matches)) {
            return $studentYear >= (int) $matches[1]
                && $studentYear <= (int) $matches[2];
        }

        // Ví dụ: 2,3,4
        if (preg_match('/^\d+(,\d+)+$/D', $requiredYear)) {
            $allowedYears = array_map(
                'intval',
                explode(',', $requiredYear)
            );

            return in_array($studentYear, $allowedYears, true);
        }

        // Điều kiện không hợp lệ
        return false;
    }
}
