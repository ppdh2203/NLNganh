<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\User;
use App\Models\Provider;
use App\Models\Scholarship;
use App\Models\ScoringCriteria;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationScore;
use App\Services\ExcelService;
use App\Services\MailService;

class ProviderController extends Controller
{
    // Trang tổng quan Provider
    // Trang tổng quan Provider
    public function index(): void
    {
        $user = $this->requireActiveUser('Provider');

        $userId = (int) $user['user_id'];

        // Lấy thông tin nhà cung cấp
        $provider = Provider::findById($userId);

        if (!$provider) {
            http_response_code(404);
            exit('Không tìm thấy thông tin nhà cung cấp.');
        }

        // Thống kê học bổng
        $stats = Scholarship::getStatisticsByProvider(
            $userId
        );

        $this->providerView('provider/dashboard', [
            'provider' => $provider,
            'stats' => $stats
        ]);
    }

    // Phạm vi thông báo lỗi chỉ dành cho form đăng/chỉnh sửa học bổng.
    private ?int $scholarshipFormId = null;

    private function scholarshipFormError(string $message, bool $keepInput = true): void
    {
        $flash = [
            'user_id' => (int) ($_SESSION['user_id'] ?? 0),
            'id' => $this->scholarshipFormId,
            'data' => ['formError' => $message]
        ];

        if ($keepInput) {
            $flash['data'] += $this->scholarshipOldInput();
        }

        $_SESSION['scholarship_form_flash'] = $flash;
        $path = $this->scholarshipFormId === null
            ? '/provider/scholarships/create'
            : '/provider/scholarships/' . $this->scholarshipFormId . '/edit';

        header('Location: ' . $path, true, 303);
        exit;
    }

    private function takeScholarshipFormFlash(?int $id): array
    {
        $flash = $_SESSION['scholarship_form_flash'] ?? null;
        unset($_SESSION['scholarship_form_flash']);

        if (!is_array($flash) ||
            ($flash['user_id'] ?? null) !== (int) ($_SESSION['user_id'] ?? 0) ||
            ($flash['id'] ?? null) !== $id) {
            return [];
        }

        return $flash['data'] ?? [];
    }

    // Chỉ lưu các trường form được phép, không lưu CSRF token.
    // Dùng cấu trúc giống dữ liệu của trang edit để phục hồi các dòng động.
    private function scholarshipOldInput(): array
    {
        $text = static fn($value, int $limit = 1024): string =>
            is_string($value) ? substr($value, 0, $limit) : '';
        $old = [];
        foreach (['scholarship_name', 'description', 'amount', 'start_date',
                  'end_date', 'required_gpa', 'required_year', 'required_major'] as $field) {
            $old[$field] = $text($_POST[$field] ?? '', $field === 'description' ? 65535 : 1024);
        }

        $names = is_array($_POST['document_name'] ?? null) ? $_POST['document_name'] : [];
        $descriptions = is_array($_POST['document_description'] ?? null) ? $_POST['document_description'] : [];
        $required = is_array($_POST['document_required'] ?? null) ? $_POST['document_required'] : [];
        $documents = [];
        $documentMap = [];
        foreach (array_slice($names, 0, 30, true) as $index => $name) {
            $doc = [
                'required_documents_id' => count($documents) + 1,
                'document_name' => $text($name),
                'description' => $text($descriptions[$index] ?? '', 65535),
                'is_required' => ($required[$index] ?? '') === '1' ? 1 : 0
            ];
            $documents[] = $doc;
            $documentMap[(string) $index] = $doc;
        }

        $rows = is_array($_POST['criteria'] ?? null) ? $_POST['criteria'] : [];
        $criteria = [];
        foreach (array_slice($rows, 0, 30, true) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = ($row['code'] ?? '') === 'GPA' ? 'GPA' : '';
            $index = $text($row['document_index'] ?? '');
            $doc = $index === '' ? null : ($documentMap[$index] ?? null);
            $criteria[] = [
                'criteria_name' => $text($row['name'] ?? ''),
                'criteria_code' => $code,
                'weight' => $text($row['weight'] ?? ''),
                'is_bonus' => $code === 'GPA' || ($doc['is_required'] ?? 0) === 1 ? 0 : 1,
                'required_document_id' => $code === 'GPA' ? null : ($doc['required_documents_id'] ?? null)
            ];
        }

        return [
            'oldScholarship' => $old,
            'documents' => $documents,
            'criteria' => $criteria,
            'hasOldScholarship' => true
        ];
    }

    // Hiển thị form đăng học bổng
    public function createScholarship(): void
    {
        $this->requireActiveUser('Provider');

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->providerView('provider/scholarships/create',
            $this->takeScholarshipFormFlash(null)
        );
    }

    // Kiểm tra tiêu chí chấm điểm khi tạo hoặc chỉnh sửa học bổng
    private function validateScoringCriteria(
        array $documents,
        ?string $requiredGpa
    ): array {
        $rows = $_POST['criteria'] ?? [];

        if (!is_array($rows) || count($rows) === 0 || count($rows) > 30) {
            $this->scholarshipFormError('Phải thiết lập từ 1 đến 30 tiêu chí chấm điểm.');
        }

        $criteria = [];
        $mainWeight = 0;
        $hasGpa = false;
        $usedNames = [];
        $usedMainDocuments = [];

        foreach ($rows as $row) {

            if (!is_array($row)) {
                $this->scholarshipFormError('Tiêu chí chấm điểm không hợp lệ.');
            }

            $name = $row['name'] ?? '';
            $code = $row['code'] ?? '';
            $maxScore = $row['max_score'] ?? '';
            $weight = $row['weight'] ?? '';
            $documentIndex = $row['document_index'] ?? '';

            // Kiểm tra tên tiêu chí
            if (
                !is_string($name) ||
                trim($name) === '' ||
                mb_strlen(trim($name)) > 255
            ) {
                $this->scholarshipFormError('Tên tiêu chí không hợp lệ.');
            }

            $name = trim($name);

            // Chỉ chấp nhận mã GPA hoặc mã rỗng
            if (!in_array($code, ['', 'GPA'], true)) {
                $this->scholarshipFormError('Mã tiêu chí không hợp lệ.');
            }

            // Cố định thang điểm 10
            if (
                !is_string($maxScore) ||
                !preg_match('/^10(?:\.0{1,2})?$/D', $maxScore)
            ) {
                $this->scholarshipFormError('Tất cả tiêu chí phải sử dụng thang điểm 10.');
            }

            // Kiểm tra trọng số hoặc điểm cộng
            if (
                !is_string($weight) ||
                !preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $weight) ||
                (float) $weight <= 0 ||
                (float) $weight > 100
            ) {
                $this->scholarshipFormError('Trọng số hoặc điểm cộng không hợp lệ.');
            }

            $weight = (float) $weight;
            $criteriaCode = null;
            $isBonus = false;

            // ==========================================
            // 1. TIÊU CHÍ GPA
            // ==========================================

            if ($code === 'GPA') {

                if ($requiredGpa === null || $requiredGpa === '') {
                    $this->scholarshipFormError('Chưa thiết lập điều kiện GPA cho học bổng.');
                }

                if ($hasGpa) {
                    $this->scholarshipFormError('Chỉ được thiết lập một tiêu chí GPA.');
                }

                if ($documentIndex !== '') {
                    $this->scholarshipFormError('Tiêu chí GPA sử dụng GPA trong hồ sơ ứng tuyển.');
                }

                $hasGpa = true;
                $criteriaCode = 'GPA';
                $name = 'GPA';
                $documentIndex = null;
            } else {

                // ==========================================
                // 2. TIÊU CHÍ LIÊN KẾT GIẤY TỜ
                // ==========================================

                if (
                    !is_string($documentIndex) ||
                    !ctype_digit($documentIndex) ||
                    (string) (int) $documentIndex !== $documentIndex ||
                    !isset($documents[(int) $documentIndex])
                ) {
                    $this->scholarshipFormError('Giấy tờ minh chứng không hợp lệ.');
                }

                $documentIndex = (int) $documentIndex;
                $document = $documents[$documentIndex];

                $isBonus = !(bool) $document['is_required'];

                // Tiêu chí chính lấy tên từ giấy tờ bắt buộc
                if (!$isBonus) {

                    if (isset($usedMainDocuments[$documentIndex])) {
                        $this->scholarshipFormError('Mỗi giấy tờ bắt buộc chỉ được tạo một tiêu chí chính.');
                    }

                    $usedMainDocuments[$documentIndex] = true;

                    $name = trim($document['document_name']);
                }

                // Tên GPA dành riêng cho tiêu chí tự động
                if (mb_strtolower($name, 'UTF-8') === 'gpa') {
                    $this->scholarshipFormError('Tên GPA dành riêng cho tiêu chí GPA tự động.');
                }
            }

            // ==========================================
            // 3. KIỂM TRA TRÙNG TÊN
            // ==========================================

            $normalizedName = mb_strtolower($name, 'UTF-8');

            if (isset($usedNames[$normalizedName])) {
                $this->scholarshipFormError('Tên tiêu chí chấm điểm bị trùng.');
            }

            $usedNames[$normalizedName] = true;

            // Chỉ cộng trọng số của tiêu chí chính
            if (!$isBonus) {
                $mainWeight += (int) round($weight * 100);
            }

            $criteria[] = [
                'criteria_name' => $name,
                'max_score' => 10,
                'weight' => $weight,
                'is_bonus' => $isBonus,
                'criteria_code' => $criteriaCode,
                'document_index' => $documentIndex
            ];
        }

        // ==========================================
        // 4. KIỂM TRA TỔNG TRỌNG SỐ
        // ==========================================

        if ($mainWeight !== 10000) {
            $this->scholarshipFormError(
                'Tổng trọng số tiêu chí chính phải bằng 100%. Hiện tại: '
                . ($mainWeight / 100) . '%.'
            );
        }

        return $criteria;
    }

    // Xử lý đăng học bổng
    public function storeScholarship(): void
    {
        $user = $this->requireActiveUser('Provider');

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->scholarshipFormError('Yêu cầu không hợp lệ.', false);
        }

        $fields = [
            'scholarship_name',
            'description',
            'amount',
            'start_date',
            'end_date',
            'required_gpa',
            'required_year',
            'required_major'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->scholarshipFormError('Dữ liệu không hợp lệ.');
            }

            $data[$field] = trim($value);
        }

        foreach (
            [
                'scholarship_name',
                'description',
                'amount',
                'start_date',
                'end_date'
            ] as $field
        ) {
            if ($data[$field] === '') {
                $this->scholarshipFormError('Vui lòng nhập đầy đủ thông tin học bổng.');
            }
        }

        if (mb_strlen($data['scholarship_name']) > 255) {
            $this->scholarshipFormError('Tên học bổng quá dài.');
        }

        if (is_numeric($data['amount']) && (float) $data['amount'] <= 0) {
            $this->scholarshipFormError('Số tiền học bổng phải lớn hơn 0.');
        }

        if (!ctype_digit($data['amount']) || strlen($data['amount']) > 15) {
            $this->scholarshipFormError('Số tiền học bổng phải là số nguyên dương, tối đa 15 chữ số.');
        }

        $start = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data['start_date']
        );

        $end = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data['end_date']
        );

        if (
            !$start ||
            !$end ||
            $start->format('Y-m-d') !== $data['start_date'] ||
            $end->format('Y-m-d') !== $data['end_date']
        ) {
            $this->scholarshipFormError('Ngày bắt đầu hoặc hạn nộp không hợp lệ.');
        }

        if ($end < $start) {
            $this->scholarshipFormError('Hạn nộp không được trước ngày bắt đầu.');
        }

        if ($data['required_gpa'] === '') {
            $data['required_gpa'] = null;
        } elseif (
            !preg_match('/^\d+(?:\.\d{1,2})?$/', $data['required_gpa']) ||
            (float) $data['required_gpa'] > 4
        ) {
            $this->scholarshipFormError('GPA phải từ 0 đến 4, tối đa 2 chữ số thập phân.');
        }

        if ($data['required_year'] === '') {
            $data['required_year'] = null;
        } else {
            $year = preg_replace('/\s+/', '', $data['required_year']);

            $valid = false;

            if (preg_match('/^([1-9]|1[0-9]|20)$/', $year)) {
                $valid = true;
            } elseif (preg_match('/^(>=|<=)([1-9]|1[0-9]|20)$/', $year)) {
                $valid = true;
            } elseif (preg_match('/^([1-9]|1[0-9]|20)-([1-9]|1[0-9]|20)$/', $year, $m)) {
                $valid = (int) $m[1] <= (int) $m[2];
            } elseif (preg_match('/^([1-9]|1[0-9]|20)(,([1-9]|1[0-9]|20))+$/', $year)) {
                $valid = true;
            }

            if (!$valid) {
                $this->scholarshipFormError('Năm học không hợp lệ. Ví dụ: 2, 2,3,4, >=2, <=3 hoặc 2-4.');
            }

            $data['required_year'] = $year;
        }

        if ($data['required_major'] === '') {
            $data['required_major'] = null;
        } elseif (mb_strlen($data['required_major']) > 255) {
            $this->scholarshipFormError('Tên ngành học quá dài.');
        }

        $documentNames = $_POST['document_name'] ?? [];
        $documentDescriptions = $_POST['document_description'] ?? [];
        $documentRequired = $_POST['document_required'] ?? [];

        if (
            !is_array($documentNames) ||
            !is_array($documentDescriptions) ||
            !is_array($documentRequired) ||
            count($documentNames) > 30
        ) {
            $this->scholarshipFormError('Danh sách giấy tờ không hợp lệ.');
        }

        $documents = [];

        foreach ($documentNames as $index => $name) {
            if (!is_string($name)) {
                $this->scholarshipFormError('Tên giấy tờ không hợp lệ.');
            }

            $name = trim($name);

            if ($name === '') {
                continue;
            }

            $description = $documentDescriptions[$index] ?? '';
            $isRequired = $documentRequired[$index] ?? '0';

            if (
                !is_string($description) ||
                !is_string($isRequired) ||
                !in_array($isRequired, ['0', '1'], true) ||
                mb_strlen($name) > 255
            ) {
                $this->scholarshipFormError('Thông tin giấy tờ không hợp lệ.');
            }

            $documents[$index] = [
                'document_name' => $name,
                'description' => trim($description),
                'is_required' => $isRequired === '1'
            ];
        }

        error_log('So giay to nhan duoc: ' . count($documentNames));
        error_log('So giay to hop le: ' . count($documents));

        $criteria = $this->validateScoringCriteria(
            $documents,
            $data['required_gpa']
        );
        try {
            Scholarship::create(
                (int) $user['user_id'],
                $data,
                $documents,
                $criteria
            );

            $_SESSION['provider_success'] =
                'Đăng học bổng thành công! Học bổng đang chờ Admin xét duyệt.';

            header('Location: /provider/scholarships');
            exit;
        } catch (\Throwable $e) {
            error_log('Create scholarship failed: ' . $e->getMessage());

            $this->scholarshipFormError('Không thể đăng học bổng. Vui lòng thử lại.');
        }
    }

    // Danh sách học bổng Provider
    public function scholarships(): void
    {
        $user = $this->requireActiveUser('Provider');

        $scholarships = Scholarship::getByProvider(
            (int) $user['user_id']
        );

        $success = $_SESSION['provider_success'] ?? null;
        unset($_SESSION['provider_success']);

        $this->providerView('provider/scholarships/index', [
            'scholarships' => $scholarships,
            'success' => $success
        ]);
    }

    // Xem chi tiết học bổng
    public function showScholarship(string $id): void
    {
        $user = $this->requireActiveUser('Provider');
        $id = (int) $id;

        $scholarship = Scholarship::findByProvider(
            $id,
            (int) $user['user_id']
        );

        if (!$scholarship) {
            $this->sendNotFound();
            return;
        }

        $requirements = Scholarship::getRequirements($id);
        $documents = Scholarship::getRequiredDocuments($id);

        $this->providerView('provider/scholarships/show', [
            'scholarship' => $scholarship,
            'requirements' => $requirements,
            'documents' => $documents,
            'criteria' => ScoringCriteria::getByScholarship($id)
        ]);
    }

    // Hiển thị form chỉnh sửa học bổng bị từ chối
    public function editScholarship(string $id): void
    {
        $user = $this->requireActiveUser('Provider');
        $id = (int) $id;

        $scholarship = Scholarship::findByProvider(
            $id,
            (int) $user['user_id']
        );

        if (!$scholarship) {
            $this->sendNotFound();
            return;
        }

        if (!in_array($scholarship['status'], ['Pending', 'Rejected'], true)) {
            $this->takeScholarshipFormFlash($id);
            http_response_code(403);
            $this->providerView('provider/scholarships/edit', [
                'scholarship' => $scholarship,
                'formBlocked' => true,
                'formError' => 'Chỉ được chỉnh sửa học bổng đang chờ duyệt hoặc đã bị từ chối.'
            ]);
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->providerView('provider/scholarships/edit', array_replace([
            'scholarship' => $scholarship,
            'requirements' => Scholarship::getRequirements($id),
            'documents' => Scholarship::getRequiredDocuments($id),
            'criteria' => ScoringCriteria::getByScholarship($id)
        ], $this->takeScholarshipFormFlash($id)));
    }

    // Lưu chỉnh sửa và gửi duyệt lại
    public function updateScholarship(string $id): void
    {
        $user = $this->requireActiveUser('Provider');

        $id = (int) $id;
        $providerId = (int) $user['user_id'];
        $this->scholarshipFormId = $id;

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->scholarshipFormError('Yêu cầu không hợp lệ.', false);
        }

        $scholarship = Scholarship::findByProvider(
            $id,
            $providerId
        );

        if (!$scholarship) {
            $this->sendNotFound();
            return;
        }

        if (!in_array($scholarship['status'], ['Pending', 'Rejected'], true)) {
            $this->scholarshipFormError('Học bổng này không được phép chỉnh sửa.', false);
        }

        $fields = [
            'scholarship_name',
            'description',
            'amount',
            'start_date',
            'end_date',
            'required_gpa',
            'required_year',
            'required_major'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->scholarshipFormError('Dữ liệu không hợp lệ.');
            }

            $data[$field] = trim($value);
        }

        foreach (
            [
                'scholarship_name',
                'description',
                'amount',
                'start_date',
                'end_date'
            ] as $field
        ) {
            if ($data[$field] === '') {
                $this->scholarshipFormError('Vui lòng nhập đầy đủ thông tin học bổng.');
            }
        }

        if (mb_strlen($data['scholarship_name']) > 255) {
            $this->scholarshipFormError('Tên học bổng quá dài.');
        }

        if (is_numeric($data['amount']) && (float) $data['amount'] <= 0) {
            $this->scholarshipFormError('Số tiền học bổng phải lớn hơn 0.');
        }

        if (!ctype_digit($data['amount']) || strlen($data['amount']) > 15) {
            $this->scholarshipFormError('Số tiền học bổng phải là số nguyên dương, tối đa 15 chữ số.');
        }

        $start = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data['start_date']
        );

        $end = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data['end_date']
        );

        if (
            !$start ||
            !$end ||
            $start->format('Y-m-d') !== $data['start_date'] ||
            $end->format('Y-m-d') !== $data['end_date']
        ) {
            $this->scholarshipFormError('Ngày bắt đầu hoặc hạn nộp không hợp lệ.');
        }

        if ($end < $start) {
            $this->scholarshipFormError('Hạn nộp không được trước ngày bắt đầu.');
        }

        if ($data['required_gpa'] === '') {
            $data['required_gpa'] = null;
        } elseif (
            !preg_match('/^\d+(?:\.\d{1,2})?$/', $data['required_gpa']) ||
            (float) $data['required_gpa'] > 4
        ) {
            $this->scholarshipFormError('GPA phải từ 0 đến 4, tối đa 2 chữ số thập phân.');
        }

        if ($data['required_year'] === '') {
            $data['required_year'] = null;
        } else {
            $year = preg_replace('/\s+/', '', $data['required_year']);

            $valid = false;

            if (preg_match('/^([1-9]|1[0-9]|20)$/', $year)) {
                $valid = true;
            } elseif (preg_match('/^(>=|<=)([1-9]|1[0-9]|20)$/', $year)) {
                $valid = true;
            } elseif (preg_match('/^([1-9]|1[0-9]|20)-([1-9]|1[0-9]|20)$/', $year, $m)) {
                $valid = (int) $m[1] <= (int) $m[2];
            } elseif (preg_match('/^([1-9]|1[0-9]|20)(,([1-9]|1[0-9]|20))+$/', $year)) {
                $valid = true;
            }

            if (!$valid) {
                $this->scholarshipFormError('Năm học không hợp lệ. Ví dụ: 2, 2,3,4, >=2, <=3 hoặc 2-4.');
            }

            $data['required_year'] = $year;
        }

        if ($data['required_major'] === '') {
            $data['required_major'] = null;
        } elseif (mb_strlen($data['required_major']) > 255) {
            $this->scholarshipFormError('Tên ngành học quá dài.');
        }

        $names = $_POST['document_name'] ?? [];
        $descriptions = $_POST['document_description'] ?? [];
        $required = $_POST['document_required'] ?? [];

        if (
            !is_array($names) ||
            !is_array($descriptions) ||
            !is_array($required) ||
            count($names) > 30
        ) {
            $this->scholarshipFormError('Danh sách giấy tờ không hợp lệ.');
        }

        $documents = [];

        foreach ($names as $index => $name) {
            if (!is_string($name) || trim($name) === '') {
                $this->scholarshipFormError('Tên giấy tờ không được để trống.');
            }

            $description = $descriptions[$index] ?? '';
            $isRequired = $required[$index] ?? '0';

            if (
                !is_string($description) ||
                !is_string($isRequired) ||
                !in_array($isRequired, ['0', '1'], true) ||
                mb_strlen(trim($name)) > 255
            ) {
                $this->scholarshipFormError('Thông tin giấy tờ không hợp lệ.');
            }

            $documents[$index] = [
                'document_name' => trim($name),
                'description' => trim($description),
                'is_required' => $isRequired === '1'
            ];
        }

        $criteria = $this->validateScoringCriteria(
            $documents,
            $data['required_gpa']
        );
        try {
            $updated = Scholarship::resubmitRejected(
                $id,
                $providerId,
                $data,
                $documents,
                $criteria
            );

            if (!$updated) {
                $this->scholarshipFormError('Học bổng đã thay đổi trạng thái. Vui lòng tải lại trang.');
            }

            $_SESSION['provider_success'] =
                $scholarship['status'] === 'Rejected'
                ? 'Cập nhật thành công! Học bổng đã được gửi xét duyệt lại.'
                : 'Cập nhật học bổng thành công! Học bổng đang chờ xét duyệt.';
            header('Location: /provider/scholarships');
            exit;
        } catch (\Throwable $e) {
            error_log('Resubmit scholarship failed: ' . $e->getMessage());

            $this->scholarshipFormError('Không thể cập nhật học bổng. Vui lòng thử lại.');
        }
    }

    // Hiển thị thông tin nhà cung cấp
    // Hiển thị thông tin nhà cung cấp
    public function profile(): void
    {
        $user = $this->requireActiveUser('Provider');

        $provider = Provider::findById(
            (int) $user['user_id']
        );

        if (!$provider) {
            $this->sendNotFound();
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        $success = $_SESSION['provider_profile_success'] ?? null;

        unset($_SESSION['provider_profile_success']);

        $this->providerView('provider/profile', [
            'provider' => $provider,
            'success' => $success
        ]);
    }


    // Cập nhật thông tin nhà cung cấp
    public function updateProfile(): void
    {
        $user = $this->requireActiveUser('Provider');

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }

        $userId = (int) $user['user_id'];

        // Kiểm tra hồ sơ Provider
        $provider = Provider::findById($userId);

        if (!$provider) {
            $this->sendNotFound();
            return;
        }

        // Chỉ cho phép sửa 3 trường này
        $fields = [
            'provider_address',
            'contact_email',
            'provider_phone'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                http_response_code(400);
                exit('Dữ liệu không hợp lệ.');
            }

            $data[$field] = trim($value);
        }

        // Kiểm tra địa chỉ
        if (
            $data['provider_address'] === '' ||
            mb_strlen($data['provider_address']) > 255
        ) {
            http_response_code(422);
            exit('Địa chỉ nhà cung cấp không hợp lệ.');
        }

        // Kiểm tra email liên hệ (có thể để trống)
        if (
            $data['contact_email'] !== '' &&
            (
                mb_strlen($data['contact_email']) > 255 ||
                !filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)
            )
        ) {
            http_response_code(422);
            exit('Email liên hệ không hợp lệ.');
        }

        // Kiểm tra số điện thoại
        if (
            $data['provider_phone'] !== '' &&
            (
                mb_strlen($data['provider_phone']) > 20 ||
                !preg_match('/^[0-9+\s().-]{9,20}$/', $data['provider_phone'])
            )
        ) {
            http_response_code(422);
            exit('Số điện thoại không hợp lệ.');
        }

        $logoPath = $provider['provider_logo'];
        $newLogoFile = null;

        // Xử lý logo mới nếu có
        if (
            isset($_FILES['provider_logo']) &&
            $_FILES['provider_logo']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $file = $_FILES['provider_logo'];

            if (
                !is_array($file) ||
                is_array($file['error'] ?? null) ||
                $file['error'] !== UPLOAD_ERR_OK ||
                !is_string($file['tmp_name'] ?? null) ||
                !is_uploaded_file($file['tmp_name'])
            ) {
                http_response_code(422);
                exit('Không thể tải logo lên.');
            }

            // Tối đa 2 MB
            if (
                !is_int($file['size'] ?? null) ||
                $file['size'] <= 0 ||
                $file['size'] > 2 * 1024 * 1024
            ) {
                http_response_code(422);
                exit('Logo phải có dung lượng tối đa 2 MB.');
            }

            // Kiểm tra định dạng ảnh thực tế
            $mime = (new \finfo(FILEINFO_MIME_TYPE))
                ->file($file['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {
                http_response_code(422);
                exit('Logo chỉ hỗ trợ JPG, PNG hoặc WEBP.');
            }

            // Kiểm tra file có thực sự là ảnh
            if (@getimagesize($file['tmp_name']) === false) {
                http_response_code(422);
                exit('File logo không phải ảnh hợp lệ.');
            }

            $uploadDir = dirname(__DIR__, 2)
                . '/public/assets/uploads/provider-logos/';

            if (
                !is_dir($uploadDir) &&
                !mkdir($uploadDir, 0755, true) &&
                !is_dir($uploadDir)
            ) {
                http_response_code(500);
                exit('Không thể tạo thư mục lưu logo.');
            }

            $fileName = 'provider_logo_'
                . bin2hex(random_bytes(16))
                . '.'
                . $allowedTypes[$mime];

            $newLogoFile = $uploadDir . $fileName;

            if (!move_uploaded_file($file['tmp_name'], $newLogoFile)) {
                http_response_code(500);
                exit('Không thể lưu logo.');
            }

            $logoPath = '/assets/uploads/provider-logos/' . $fileName;
        }

        // Cập nhật database
        // Cập nhật thông tin thông qua Model
        try {
            $updated = Provider::updateProfile(
                $userId,
                [
                    'provider_address' =>
                    $data['provider_address'],

                    'contact_email' =>
                    $data['contact_email'] !== ''
                        ? $data['contact_email']
                        : null,

                    'provider_phone' =>
                    $data['provider_phone'] !== ''
                        ? $data['provider_phone']
                        : null,

                    'provider_logo' => $logoPath
                ]
            );

            if (!$updated) {
                throw new \RuntimeException(
                    'Không thể cập nhật thông tin nhà cung cấp.'
                );
            }

            $_SESSION['provider_profile_success'] =
                'Cập nhật thông tin nhà cung cấp thành công!';

            header('Location: /provider/profile');
            exit;
        } catch (\Throwable $e) {

            // Xóa logo mới nếu cập nhật thất bại
            if (
                $newLogoFile !== null &&
                is_file($newLogoFile)
            ) {
                unlink($newLogoFile);
            }

            error_log(
                'Update provider profile failed: '
                    . $e->getMessage()
            );

            http_response_code(500);
            exit('Không thể cập nhật thông tin. Vui lòng thử lại.');
        }
    }

    // Hiển thị trang cài đặt tài khoản Provider
    // Hiển thị trang cài đặt tài khoản Provider
    public function settings(): void
    {
        $user = $this->requireActiveUser('Provider');

        $account = User::getAccountSettings(
            (int) $user['user_id'],
            'Provider'
        );

        if (!$account) {
            $this->sendNotFound();
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        $success = $_SESSION['provider_settings_success'] ?? null;
        $error = $_SESSION['provider_settings_error'] ?? null;

        unset(
            $_SESSION['provider_settings_success'],
            $_SESSION['provider_settings_error']
        );

        $this->providerView('provider/settings', [
            'account' => $account,
            'success' => $success,
            'error' => $error
        ]);
    }


    // Xử lý đổi mật khẩu Provider
    // Xử lý đổi mật khẩu Provider
    public function updatePassword(): void
    {
        $user = $this->requireActiveUser('Provider');

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            !is_string($currentPassword) ||
            !is_string($newPassword) ||
            !is_string($confirmPassword)
        ) {
            http_response_code(400);
            exit('Dữ liệu không hợp lệ.');
        }

        $redirectError = static function (
            string $message
        ): void {
            $_SESSION['provider_settings_error'] = $message;

            header('Location: /provider/settings');
            exit;
        };

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            $redirectError(
                'Vui lòng nhập đầy đủ các trường mật khẩu.'
            );
        }

        if (
            strlen($newPassword) < 8 ||
            strlen($newPassword) > 72
        ) {
            $redirectError(
                'Mật khẩu mới phải có từ 8 đến 72 byte.'
            );
        }

        if (!hash_equals($newPassword, $confirmPassword)) {
            $redirectError(
                'Xác nhận mật khẩu mới không khớp.'
            );
        }

        try {
            // Đổi mật khẩu thông qua Model
            User::changePassword(
                (int) $user['user_id'],
                'Provider',
                $currentPassword,
                $newPassword
            );

            // Giữ phiên đăng nhập nhưng đổi Session ID
            session_regenerate_id(true);

            $_SESSION['provider_settings_success'] =
                'Đổi mật khẩu thành công!';

            header('Location: /provider/settings');
            exit;
        } catch (\InvalidArgumentException $e) {

            $redirectError($e->getMessage());
        } catch (\Throwable $e) {

            error_log(
                'Update Provider password failed: '
                    . $e->getMessage()
            );

            http_response_code(500);
            exit('Không thể đổi mật khẩu. Vui lòng thử lại.');
        }
    }
    // Quản lý danh sách hồ sơ ứng tuyển
    public function applications(): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];

        $applications = Application::getByProvider($providerId);

        $this->providerView('provider/applications/index', [
            'applications' => $applications
        ]);
    }
    // Xem chi tiết hồ sơ ứng tuyển và điểm đã chấm
    public function showApplication(string $id): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];
        $applicationId = (int) $id;

        $application = Application::findByProvider(
            $applicationId,
            $providerId
        );

        if (!$application) {
            $this->sendNotFound();
            return;
        }

        // Lấy tài liệu minh chứng
        $documents = ApplicationDocument::getByApplication(
            $applicationId
        );

        // Lấy tiêu chí chấm điểm
        $criteria = ScoringCriteria::getByScholarship(
            (int) $application['scholarship_id']
        );

        // Lấy điểm đã lưu
        $scores = ApplicationScore::getIndexedByApplication(
            $applicationId
        );

        // Khởi tạo CSRF token
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        // Lấy thông báo
        $success = $_SESSION['application_score_success'] ?? null;
        $error = $_SESSION['application_score_error'] ?? null;

        unset(
            $_SESSION['application_score_success'],
            $_SESSION['application_score_error']
        );

        $this->providerView('provider/applications/show', [
            'application' => $application,
            'documents' => $documents,
            'criteria' => $criteria,
            'scores' => $scores,
            'success' => $success,
            'error' => $error
        ]);
    }

    // Lưu bản nháp hoặc hoàn tất chấm điểm hồ sơ
    public function saveApplicationScore(string $id): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];
        $applicationId = (int) $id;

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }

        // Xác định thao tác
        $action = $_POST['action'] ?? '';

        if (!in_array($action, ['draft', 'complete'], true)) {
            http_response_code(400);
            exit('Thao tác không hợp lệ.');
        }

        $isComplete = $action === 'complete';

        $submittedScores = $_POST['scores'] ?? [];
        $submittedComments = $_POST['comments'] ?? [];

        if (
            !is_array($submittedScores) ||
            !is_array($submittedComments) ||
            count($submittedScores) > 30 ||
            count($submittedComments) > 30
        ) {
            http_response_code(400);
            exit('Dữ liệu chấm điểm không hợp lệ.');
        }

        $db = Database::connect();

        try {
            $db->beginTransaction();

            // Kiểm tra quyền sở hữu và khóa hồ sơ
            $application = Application::lockByProvider(
                $applicationId,
                $providerId,
                $db
            );

            if (!$application) {
                $db->rollBack();
                $this->sendNotFound();
                return;
            }

            // Không cho sửa hồ sơ đã hoàn tất
            if (!in_array(
                $application['status'],
                ['Submitted', 'Under Review'],
                true
            )) {
                throw new \InvalidArgumentException(
                    'Hồ sơ này không còn được phép chấm điểm.'
                );
            }

            // Lấy tiêu chí của đúng học bổng
            $criteria = ScoringCriteria::getByScholarship(
                (int) $application['scholarship_id'],
                $db
            );

            if (empty($criteria)) {
                throw new \InvalidArgumentException(
                    'Học bổng chưa có tiêu chí chấm điểm.'
                );
            }

            // Lấy các tài liệu sinh viên đã nộp
            $documents = ApplicationDocument::getByApplication(
                $applicationId,
                $db
            );

            $documentMap = [];

            foreach ($documents as $document) {
                $documentMap[(int) $document['required_document_id']] = true;
            }

            // Danh sách ID tiêu chí hợp lệ
            $allowedCriteria = [];

            foreach ($criteria as $criterion) {
                $allowedCriteria[(int) $criterion['criteria_id']] = true;
            }

            // Không cho gửi điểm của tiêu chí học bổng khác
            foreach ([$submittedScores, $submittedComments] as $rows) {
                foreach ($rows as $criteriaId => $value) {
                    if (!isset($allowedCriteria[$criteriaId])) {
                        throw new \InvalidArgumentException(
                            'Tiêu chí chấm điểm không hợp lệ.'
                        );
                    }
                }
            }

            foreach ($criteria as $criterion) {

                $criteriaId = (int) $criterion['criteria_id'];
                $isBonus = (bool) $criterion['is_bonus'];

                $requiredDocumentId =
                    $criterion['required_document_id'];

                $hasDocument =
                    $requiredDocumentId !== null &&
                    isset($documentMap[(int) $requiredDocumentId]);

                $rawScore = $submittedScores[$criteriaId] ?? '';
                $comment = $submittedComments[$criteriaId] ?? '';

                // Kiểm tra kiểu dữ liệu
                if (
                    !is_string($rawScore) ||
                    !is_string($comment)
                ) {
                    throw new \InvalidArgumentException(
                        'Dữ liệu điểm hoặc nhận xét không hợp lệ.'
                    );
                }

                $rawScore = trim($rawScore);
                $comment = trim($comment);

                // Giới hạn nhận xét
                if (mb_strlen($comment) > 2000) {
                    throw new \InvalidArgumentException(
                        'Nhận xét không được vượt quá 2000 ký tự.'
                    );
                }

                // Tiêu chí điểm cộng không có minh chứng
                // được tính 0 điểm
                if ($isBonus && !$hasDocument) {
                    ApplicationScore::save(
                        $applicationId,
                        $criteriaId,
                        0,
                        null,
                        $db
                    );

                    continue;
                }

                // Không hoàn tất nếu thiếu minh chứng
                // của tiêu chí chính có liên kết giấy tờ
                if (
                    $isComplete &&
                    !$isBonus &&
                    $requiredDocumentId !== null &&
                    !$hasDocument
                ) {
                    throw new \InvalidArgumentException(
                        'Thiếu minh chứng: '
                            . $criterion['criteria_name']
                    );
                }

                // Chưa nhập điểm
                if ($rawScore === '') {

                    if ($isComplete) {
                        throw new \InvalidArgumentException(
                            'Chưa chấm tiêu chí: '
                                . $criterion['criteria_name']
                        );
                    }

                    // Không lưu nhận xét riêng khi chưa có điểm
                    if ($comment !== '') {
                        throw new \InvalidArgumentException(
                            'Vui lòng nhập điểm cho tiêu chí: '
                                . $criterion['criteria_name']
                        );
                    }

                    // Xóa điểm cũ nếu Provider bỏ trống
                    ApplicationScore::delete(
                        $applicationId,
                        $criteriaId,
                        $db
                    );

                    continue;
                }

                // Điểm từ 0 đến 10, tối đa 2 số thập phân
                if (
                    !preg_match(
                        '/^\d{1,2}(?:\.\d{1,2})?$/D',
                        $rawScore
                    ) ||
                    (float) $rawScore < 0 ||
                    (float) $rawScore > (float) $criterion['max_score']
                ) {
                    throw new \InvalidArgumentException(
                        'Điểm không hợp lệ: '
                            . $criterion['criteria_name']
                    );
                }

                // Lưu điểm
                ApplicationScore::save(
                    $applicationId,
                    $criteriaId,
                    (float) $rawScore,
                    $comment !== '' ? $comment : null,
                    $db
                );
            }

            // Cập nhật trạng thái hồ sơ
            Application::updateStatus(
                $applicationId,
                $isComplete ? 'Reviewed' : 'Under Review',
                $db
            );

            $db->commit();

            $_SESSION['application_score_success'] =
                $isComplete
                ? 'Đã hoàn tất chấm điểm hồ sơ.'
                : 'Đã lưu bản nháp chấm điểm.';
        } catch (\InvalidArgumentException $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $_SESSION['application_score_error'] =
                $e->getMessage();
        } catch (\Throwable $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Save application score failed: '
                    . $e->getMessage()
            );

            $_SESSION['application_score_error'] =
                'Không thể lưu điểm. Vui lòng thử lại.';
        }

        header(
            'Location: /provider/applications/' . $applicationId
        );

        exit;
    }

    // Provider xem tài liệu PDF của hồ sơ ứng tuyển
    public function viewApplicationDocument(
        string $id,
        string $docId
    ): void {
        $user = $this->requireActiveUser('Provider');

        // Kiểm tra ID hợp lệ
        if (
            !ctype_digit($id) ||
            !ctype_digit($docId) ||
            (int) $id <= 0 ||
            (int) $docId <= 0
        ) {
            $this->sendNotFound();
            return;
        }

        // Kiểm tra hồ sơ thuộc Provider đang đăng nhập
        $application = Application::findByProvider(
            (int) $id,
            (int) $user['user_id']
        );

        if ($application === false) {
            $this->sendNotFound();
            return;
        }

        // Lấy tài liệu thuộc hồ sơ
        $documents = ApplicationDocument::getByApplication(
            (int) $application['application_id']
        );

        $document = null;

        foreach ($documents as $item) {
            if ((int) $item['doc_id'] === (int) $docId) {
                $document = $item;
                break;
            }
        }

        // Tài liệu không thuộc hồ sơ
        if ($document === null) {
            $this->sendNotFound();
            return;
        }

        // Kiểm tra định dạng đường dẫn PDF
        $fileUrl = (string) $document['file_url'];

        if (!preg_match(
            '~^applications/[a-f0-9]{32}\.pdf$~D',
            $fileUrl
        )) {
            $this->sendNotFound();
            return;
        }

        // Thư mục lưu trữ tài liệu riêng
        $directory = dirname(__DIR__, 2)
            . '/storage/uploads/applications';

        $filePath = $directory . '/' . basename($fileUrl);

        // Kiểm tra file tồn tại và nằm đúng thư mục
        if (
            !is_file($filePath) ||
            !is_readable($filePath) ||
            realpath(dirname($filePath)) !==
            dirname((string) realpath($filePath))
        ) {
            $this->sendNotFound();
            return;
        }

        // Hiển thị PDF trên trình duyệt
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="document.pdf"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        exit;
    }

    // Xem kết quả chấm điểm và xét chọn sinh viên
    // Trang kết quả chấm điểm
    public function applicationResults(): void
    {
        $this->renderApplicationResults(false);
    }

    // Trang công bố kết quả
    public function applicationPublish(): void
    {
        $this->renderApplicationResults(true);
    }

    // Lấy dữ liệu dùng chung cho hai trang
    private function renderApplicationResults(
        bool $publishPage
    ): void {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];

        $scholarships = Scholarship::getByProvider(
            $providerId
        );

        $applications = Application::getByProvider(
            $providerId
        );

        $selectedId = 0;
        $selectedScholarship = null;
        $results = [];
        $canPublish = false;

        $stats = [
            'total' => 0,
            'submitted' => 0,
            'under_review' => 0,
            'reviewed' => 0
        ];

        $selectionStats = [
            'total' => 0,
            'passed' => 0,
            'failed' => 0,
            'email_pending' => 0,
            'email_sending' => 0,
            'email_sent' => 0,
            'email_failed' => 0
        ];

        // Khởi tạo CSRF token
        if (empty($_SESSION['csrf_token'])) {

            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }

        $rawId = $_GET['scholarship_id'] ?? '';

        if ($rawId !== '') {

            if (
                !is_string($rawId) ||
                !ctype_digit($rawId) ||
                (int) $rawId <= 0
            ) {
                http_response_code(400);
                exit('Học bổng không hợp lệ.');
            }

            $selectedId = (int) $rawId;

            // Kiểm tra quyền sở hữu học bổng
            $selectedScholarship =
                Scholarship::findByProvider(
                    $selectedId,
                    $providerId
                );

            if (!$selectedScholarship) {

                $this->sendNotFound();

                return;
            }

            // Thống kê hồ sơ thuộc học bổng
            foreach ($applications as $application) {

                if (
                    (int) $application['scholarship_id']
                    !== $selectedId
                ) {
                    continue;
                }

                $stats['total']++;

                switch ($application['status']) {

                    case 'Submitted':

                        $stats['submitted']++;

                        break;

                    case 'Under Review':

                        $stats['under_review']++;

                        break;

                    case 'Reviewed':

                        $stats['reviewed']++;

                        break;
                }
            }

            // Lấy bảng xếp hạng
            $results =
                Application::getResultsByScholarship(
                    $providerId,
                    $selectedId
                );

            // Chỉ xử lý dữ liệu xét chọn tại tab công bố
            if ($publishPage) {

                // Kiểm tra điều kiện công bố
                $canPublish =
                    $selectedScholarship['status'] === 'Published'
                    && (bool) $selectedScholarship['is_expired']
                    && $selectedScholarship['results_published_at'] === null
                    && $stats['total'] > 0
                    && $stats['total'] === $stats['reviewed']
                    && count($results) === $stats['total'];

                // Thống kê kết quả đã công bố
                if (
                    $selectedScholarship['results_published_at']
                    !== null
                ) {

                    $selectionStats =
                        Application::getSelectionStatistics(
                            $providerId,
                            $selectedId
                        );
                }
            }
        }

        $success = null;
        $error = null;

        // Chỉ lấy thông báo xét chọn ở trang công bố
        if ($publishPage) {

            $success =
                $_SESSION['selection_success'] ?? null;

            $error =
                $_SESSION['selection_error'] ?? null;

            unset(
                $_SESSION['selection_success'],
                $_SESSION['selection_error']
            );
        }

        // Ngày phỏng vấn dự kiến
        $interviewDate = (
            new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Asia/Ho_Chi_Minh')
            )
        )->modify('+7 days')->format('d/m/Y');

        // Xác định trang cần hiển thị
        $view = $publishPage
            ? 'provider/applications/publish'
            : 'provider/applications/results';

        try {

            $this->providerView(
                $view,
                [
                    'scholarships' => $scholarships,

                    'selectedId' => $selectedId,

                    'selectedScholarship' =>
                    $selectedScholarship,

                    'results' => $results,

                    'stats' => $stats,

                    'selectionStats' => $selectionStats,

                    'canPublish' => $canPublish,

                    'interviewDate' => $interviewDate,

                    'success' => $success,

                    'error' => $error
                ]
            );
        } catch (\Throwable $e) {

            error_log(
                '[APPLICATION RESULTS] '
                    . $e->getMessage()
            );

            http_response_code(500);

            exit('Không thể tải dữ liệu kết quả. '
                . 'Vui lòng thử lại.');
        }
    }

    // Công bố kết quả xét chọn sinh viên
    public function publishSelectionResults(): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $token
            )
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }

        // Lấy dữ liệu form
        $rawId = $_POST['scholarship_id'] ?? '';

        $rawCount = $_POST['selected_count'] ?? '';

        $interviewTime =
            $_POST['interview_time'] ?? '';

        $interviewLocation =
            $_POST['interview_location'] ?? '';

        $tieSelectedIds =
            $_POST['tie_selected_ids'] ?? [];

        if (
            !is_string($rawId) ||
            !ctype_digit($rawId) ||
            (int) $rawId <= 0
        ) {
            http_response_code(400);
            exit('Học bổng không hợp lệ.');
        }

        $scholarshipId = (int) $rawId;

        $redirectUrl =
            '/provider/applications/publish'
            . '?scholarship_id='
            . $scholarshipId;

        try {

            if (
                !is_string($rawCount) ||
                !ctype_digit($rawCount) ||
                (int) $rawCount <= 0 ||
                !is_string($interviewTime) ||
                !is_string($interviewLocation) ||
                !is_array($tieSelectedIds)
            ) {
                throw new \InvalidArgumentException(
                    'Dữ liệu xét chọn không hợp lệ.'
                );
            }

            // Kiểm tra danh sách sinh viên đồng hạng
            foreach ($tieSelectedIds as $id) {

                if (
                    !is_string($id) ||
                    !ctype_digit($id) ||
                    (int) $id <= 0
                ) {
                    throw new \InvalidArgumentException(
                        'Danh sách sinh viên không hợp lệ.'
                    );
                }
            }

            $selectedCount = (int) $rawCount;

            // Lưu kết quả trước khi gửi email
            $summary = Application::publishSelection(
                $providerId,
                $scholarshipId,
                $selectedCount,
                $interviewTime,
                $interviewLocation,
                $tieSelectedIds
            );

            $_SESSION['selection_success'] =
                'Đã công bố kết quả xét chọn: '
                . $summary['passed']
                . ' sinh viên được mời phỏng vấn, '
                . $summary['failed']
                . ' sinh viên không được chọn. '
                . 'Danh sách đã được khóa.';
        } catch (\InvalidArgumentException $e) {

            $_SESSION['selection_error'] =
                $e->getMessage();
        } catch (\Throwable $e) {

            error_log(
                '[PUBLISH SELECTION] '
                    . $e->getMessage()
            );

            $_SESSION['selection_error'] =
                'Không thể công bố kết quả. '
                . 'Vui lòng thử lại.';
        }

        header(
            'Location: ' . $redirectUrl,
            true,
            303
        );

        exit;
    }


    // Gửi email kết quả xét chọn
    public function sendSelectionEmails(): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];

        header(
            'Content-Type: application/json; charset=utf-8'
        );

        header('Cache-Control: no-store');

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $token
            )
        ) {
            http_response_code(403);

            echo json_encode([
                'success' => false,
                'message' => 'Yêu cầu không hợp lệ.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        $rawId = $_POST['scholarship_id'] ?? '';

        $mode = $_POST['mode'] ?? 'pending';

        if (
            !is_string($rawId) ||
            !ctype_digit($rawId) ||
            (int) $rawId <= 0 ||
            !in_array(
                $mode,
                ['pending', 'retry'],
                true
            )
        ) {
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        $scholarshipId = (int) $rawId;

        $retryFailed = $mode === 'retry';

        try {

            // Kiểm tra quyền sở hữu
            $scholarship =
                Scholarship::findByProvider(
                    $scholarshipId,
                    $providerId
                );

            if (!$scholarship) {

                http_response_code(404);

                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy học bổng.'
                ], JSON_UNESCAPED_UNICODE);

                return;
            }

            // Chỉ gửi mail sau khi công bố
            if (
                $scholarship['results_published_at']
                === null
            ) {
                http_response_code(409);

                echo json_encode([
                    'success' => false,
                    'message' =>
                    'Học bổng chưa công bố kết quả.'
                ], JSON_UNESCAPED_UNICODE);

                return;
            }

            // Không gửi thư mời khi lịch phỏng vấn đã qua
            $now = new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Asia/Ho_Chi_Minh')
            );

            $interviewAt = new \DateTimeImmutable(
                $scholarship['interview_at'],
                new \DateTimeZone('Asia/Ho_Chi_Minh')
            );

            if ($interviewAt <= $now) {

                http_response_code(409);

                echo json_encode([
                    'success' => false,
                    'message' =>
                    'Lịch phỏng vấn đã qua. '
                        . 'Không thể tiếp tục gửi kết quả.'
                ], JSON_UNESCAPED_UNICODE);

                return;
            }

            // Giải phóng session trước khi gửi email
            if (
                session_status() === PHP_SESSION_ACTIVE
            ) {
                session_write_close();
            }

            // Lấy một email cần xử lý
            $emails =
                Application::getPendingResultEmails(
                    $providerId,
                    $scholarshipId,
                    $retryFailed,
                    1
                );

            $processed = 0;
            $sent = 0;
            $failed = 0;

            foreach ($emails as $email) {

                $applicationId =
                    (int) $email['application_id'];

                // Ngăn hai request cùng gửi một email
                $claimed = Application::claimResultEmail(
                    $applicationId,
                    $scholarshipId,
                    $providerId,
                    $retryFailed
                );

                if (!$claimed) {
                    continue;
                }

                // Gửi email theo kết quả Passed/Failed
                $mailSent =
                    MailService::sendSelectionResult(
                        $email
                    );

                // Lưu trạng thái gửi
                $updated =
                    Application::updateResultEmailStatus(
                        $applicationId,
                        $scholarshipId,
                        $providerId,
                        $mailSent
                    );

                if (!$updated) {
                    throw new \RuntimeException(
                        'Không thể cập nhật trạng thái email.'
                    );
                }

                $processed++;

                if ($mailSent) {
                    $sent++;
                } else {
                    $failed++;
                }
            }

            // Lấy tiến độ mới nhất
            $stats =
                Application::getSelectionStatistics(
                    $providerId,
                    $scholarshipId
                );

            $hasMore = $retryFailed
                ? $stats['email_failed'] > 0
                : $stats['email_pending'] > 0;

            echo json_encode([
                'success' => true,
                'processed' => $processed,
                'sent' => $sent,
                'failed' => $failed,
                'has_more' => $hasMore,
                'stats' => $stats
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {

            error_log(
                '[SEND SELECTION EMAIL] '
                    . $e->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' =>
                'Không thể gửi email kết quả. '
                    . 'Vui lòng thử lại.'
            ], JSON_UNESCAPED_UNICODE);
        }
    }


    // Xuất kết quả chấm điểm kèm minh chứng
    public function exportApplicationResults(): void
    {
        $user = $this->requireActiveUser('Provider');

        $providerId = (int) $user['user_id'];

        // Kiểm tra học bổng được chọn
        $rawId = $_GET['scholarship_id'] ?? '';

        if (
            !is_string($rawId) ||
            !ctype_digit($rawId) ||
            (int) $rawId <= 0
        ) {
            http_response_code(400);

            exit('Vui lòng chọn học bổng cần xuất kết quả.');
        }

        $scholarshipId = (int) $rawId;

        try {

            // Kiểm tra quyền sở hữu học bổng
            $information =
                Application::getExportInformation(
                    $providerId,
                    $scholarshipId
                );

            if (!$information) {

                $this->sendNotFound();

                return;
            }

            // Lấy danh sách kết quả đã chấm đầy đủ
            $results =
                Application::getResultsByScholarship(
                    $providerId,
                    $scholarshipId
                );

            if (empty($results)) {

                http_response_code(400);

                exit('Học bổng chưa có kết quả chấm điểm đầy đủ.');
            }

            // Lấy tiêu chí của học bổng
            $criteria =
                ScoringCriteria::getByScholarship(
                    $scholarshipId
                );

            // Lấy chi tiết điểm
            $details =
                ApplicationScore::getExportDetails(
                    $providerId,
                    $scholarshipId
                );

            // Lấy toàn bộ minh chứng
            $documents =
                ApplicationDocument::getExportDocuments(
                    $providerId,
                    $scholarshipId
                );

            // Giải phóng khóa session
            // tránh chặn các request khác trong lúc xuất file
            if (session_status() === PHP_SESSION_ACTIVE) {

                session_write_close();
            }

            // Xuất ZIP gồm Excel và các PDF
            ExcelService::exportApplicationResults(
                $information,
                $results,
                $details,
                $criteria,
                $documents
            );
        } catch (\Throwable $e) {

            error_log(
                '[EXPORT APPLICATION RESULTS] '
                    . $e->getMessage()
            );

            if (!headers_sent()) {

                http_response_code(500);

                exit('Không thể xuất kết quả chấm điểm. '
                    . 'Vui lòng thử lại.');
            }

            exit;
        }
    }
}
