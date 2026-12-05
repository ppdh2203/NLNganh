<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\User;
use App\Models\Student;
use App\Models\Provider;

class RegisterController extends Controller
{
    public function showRegister(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->view('auth/register');
    }

    public function register(): void
    {
        // Kiểm tra CSRF token
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $submittedToken)
        ) {
            $this->registerError(
                'Yêu cầu không hợp lệ hoặc phiên đã hết hạn. Vui lòng thử lại. Nếu tải tệp, hãy kiểm tra dung lượng.',
                false
            );
        }

        // Phân luồng đăng ký theo vai trò
        $role = $_POST['role'] ?? '';

        if ($role === 'provider') {
            $this->registerProvider();
            return;
        }

        if ($role !== 'student') {
            $this->registerError('Loại tài khoản không hợp lệ.');
        }

        // Kiểm tra kiểu dữ liệu
        $fields = [
            'full_name',
            'student_code',
            'school',
            'major',
            'address',
            'cohort',
            'phone',
            'email',
            'password',
            'password_confirmation'
        ];

        foreach ($fields as $field) {
            if (!is_string($_POST[$field] ?? '')) {
                $this->registerError('Dữ liệu đăng ký không hợp lệ.');
            }
        }

        // Lấy thông tin từ form
        $fullName = trim($_POST['full_name'] ?? '');
        $studentCode = trim($_POST['student_code'] ?? '');
        $school = trim($_POST['school'] ?? '');
        $major = trim($_POST['major'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $cohort = trim($_POST['cohort'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['password_confirmation'] ?? '';

        // Kiểm tra các trường bắt buộc
        if (
            $fullName === '' || $studentCode === '' ||
            $school === '' || $major === '' ||
            $address === '' || $cohort === '' ||
            $phone === '' || $email === '' ||
            $password === ''
        ) {
            $this->registerError('Vui lòng nhập đầy đủ thông tin.');
        }

        // Kiểm tra định dạng email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->registerError('Email không hợp lệ.');
        }

        // Kiểm tra xác nhận mật khẩu
        if ($password !== $confirmPassword) {
            $this->registerError('Mật khẩu xác nhận không khớp.');
        }

        // Kiểm tra độ dài mật khẩu
        if (strlen($password) < 8) {
            $this->registerError('Mật khẩu phải có ít nhất 8 ký tự.');
        }

        // Mật khẩu phải có chữ thường và chữ số
        if (
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $this->registerError(
                'Mật khẩu phải có chữ thường và chữ số.'
            );
        }

        // Khóa học phải là số nguyên dương
        if (
            filter_var($cohort, FILTER_VALIDATE_INT) === false ||
            (int) $cohort <= 0
        ) {
            $this->registerError('Khóa học không hợp lệ.');
        }

        // Kiểm tra độ dài thông tin
        if (
            mb_strlen($fullName) > 100 ||
            mb_strlen($studentCode) > 50 ||
            mb_strlen($school) > 150 ||
            mb_strlen($major) > 150 ||
            mb_strlen($address) > 255 ||
            mb_strlen($phone) > 20 ||
            strlen($email) > 255
        ) {
            $this->registerError(
                'Thông tin nhập vào vượt quá độ dài cho phép.'
            );
        }

        $db = null;

        try {
            $db = Database::connect();

            // Kiểm tra email trùng
            if (User::emailExists($email)) {
                $this->registerError('Email này đã được đăng ký.');
            }

            // Kiểm tra số điện thoại trùng
            if (Student::phoneExists($phone)) {
                $this->registerError(
                    'Số điện thoại này đã được đăng ký.'
                );
            }

            // Kiểm tra mã sinh viên trong cùng trường
            if (Student::studentCodeExists($school, $studentCode)) {
                $this->registerError(
                    'Mã sinh viên này đã được đăng ký tại trường đã nhập.'
                );
            }

            // Bắt đầu giao dịch
            $db->beginTransaction();

            // Tạo tài khoản Student
            $userId = User::create(
                $email,
                $password,
                'Student',
                $db
            );

            // Tạo hồ sơ sinh viên
            $created = Student::create(
                $userId,
                [
                    'student_name' => $fullName,
                    'student_code' => $studentCode,
                    'student_school' => $school,
                    'student_major' => $major,
                    'student_address' => $address,
                    'student_cohort' => (int) $cohort,
                    'student_phone' => $phone
                ],
                $db
            );

            if (!$created) {
                throw new \RuntimeException(
                    'Không thể lưu hồ sơ sinh viên.'
                );
            }

            // Xác nhận giao dịch
            $db->commit();

            // Thông báo đăng ký thành công
            $_SESSION['register_success'] = true;

            $_SESSION['login_success_message'] =
                'Đăng ký tài khoản thành công. Vui lòng đăng nhập.';

            header('Location: /login', true, 303);
            exit;

        } catch (\Throwable $e) {
            // Hủy giao dịch nếu có lỗi
            if ($db !== null && $db->inTransaction()) {
                $db->rollBack();
            }

            if (
                $e instanceof \PDOException &&
                $e->getCode() === '23000'
            ) {
                $this->registerError(
                    'Email này đã được đăng ký hoặc dữ liệu bị trùng.'
                );
            }

            error_log('[REGISTER ERROR] ' . $e->getMessage());

            $this->registerError(
                'Không thể đăng ký tài khoản. Vui lòng thử lại.'
            );
        }
    }

    private function registerProvider(): void
    {
        // Lấy và kiểm tra dữ liệu form
        $fields = [
            'provider_name',
            'organization',
            'email',
            'contact_email',
            'phone',
            'provider_address',
            'password',
            'password_confirmation'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->registerError('Dữ liệu không hợp lệ.');
            }

            $data[$field] = trim($value);
        }

        $name = $data['provider_name'];
        $organization = $data['organization'];
        $email = $data['email'];
        $contactEmail = $data['contact_email'];
        $phone = $data['phone'];
        $address = $data['provider_address'];
        $password = $data['password'];

        // Kiểm tra thông tin bắt buộc
        if (
            $name === '' ||
            $email === '' ||
            $address === '' ||
            $password === ''
        ) {
            $this->registerError(
                'Vui lòng nhập đầy đủ thông tin bắt buộc.'
            );
        }

        // Kiểm tra email
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            (
                $contactEmail !== '' &&
                !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)
            )
        ) {
            $this->registerError('Email không hợp lệ.');
        }

        // Kiểm tra xác nhận mật khẩu
        if ($password !== $data['password_confirmation']) {
            $this->registerError('Mật khẩu xác nhận không khớp.');
        }

        // Kiểm tra mật khẩu
        if (
            strlen($password) < 8 ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $this->registerError(
                'Mật khẩu phải có ít nhất 8 ký tự, chữ thường và chữ số.'
            );
        }

        // Kiểm tra độ dài dữ liệu
        if (
            mb_strlen($name) > 255 ||
            mb_strlen($organization) > 255 ||
            mb_strlen($address) > 255 ||
            mb_strlen($phone) > 20 ||
            strlen($email) > 255 ||
            strlen($contactEmail) > 255
        ) {
            $this->registerError(
                'Thông tin vượt quá độ dài cho phép.'
            );
        }

        // Kiểm tra giấy tờ xác minh
        $file = $_FILES['verification_document'] ?? null;

        if (
            !is_array($file) ||
            is_array($file['error'] ?? null) ||
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        ) {
            $this->registerError(
                'Vui lòng tải lên giấy tờ xác minh hợp lệ.'
            );
        }

        $tmpPath = $file['tmp_name'] ?? '';
        $fileSize = $file['size'] ?? 0;

        if (
            !is_string($tmpPath) ||
            !is_uploaded_file($tmpPath) ||
            !is_int($fileSize) ||
            $fileSize <= 0 ||
            $fileSize > 5 * 1024 * 1024
        ) {
            $this->registerError(
                'Giấy tờ xác minh phải nhỏ hơn hoặc bằng 5MB.'
            );
        }

        // Kiểm tra MIME thực tế
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

        $extensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        if (!isset($extensions[$mime])) {
            $this->registerError(
                'Chỉ chấp nhận file PDF, JPG hoặc PNG.'
            );
        }

        // Kiểm tra nội dung giấy tờ
        $signature = file_get_contents(
            $tmpPath,
            false,
            null,
            0,
            8
        );

        $validSignature = match ($mime) {
            'application/pdf' =>
                str_starts_with((string) $signature, '%PDF-'),

            'image/jpeg' =>
                str_starts_with((string) $signature, "\xFF\xD8\xFF"),

            'image/png' =>
                str_starts_with(
                    (string) $signature,
                    "\x89PNG\r\n\x1A\n"
                ),

            default => false
        };

        if (!$validSignature) {
            $this->registerError(
                'Nội dung giấy tờ xác minh không hợp lệ.'
            );
        }

        // Kiểm tra logo nhà cung cấp
        $logoFile = $_FILES['provider_logo'] ?? null;
        $logoTmpPath = null;
        $logoExtension = null;

        if ($logoFile !== null) {
            if (
                !is_array($logoFile) ||
                is_array($logoFile['error'] ?? null)
            ) {
                $this->registerError(
                    'Dữ liệu logo không hợp lệ.'
                );
            }

            $logoError = $logoFile['error'] ?? UPLOAD_ERR_NO_FILE;

            if ($logoError !== UPLOAD_ERR_NO_FILE) {
                if ($logoError !== UPLOAD_ERR_OK) {
                    $this->registerError(
                        'Không thể tải logo lên.'
                    );
                }

                $logoTmpPath = $logoFile['tmp_name'] ?? '';
                $logoSize = $logoFile['size'] ?? 0;

                // Kiểm tra dung lượng logo
                if (
                    !is_string($logoTmpPath) ||
                    !is_uploaded_file($logoTmpPath) ||
                    !is_int($logoSize) ||
                    $logoSize <= 0 ||
                    $logoSize > 2 * 1024 * 1024
                ) {
                    $this->registerError(
                        'Logo phải là ảnh hợp lệ và không quá 2MB.'
                    );
                }

                // Kiểm tra định dạng logo
                $logoMime = (new \finfo(FILEINFO_MIME_TYPE))
                    ->file($logoTmpPath);

                $logoTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];

                if (!isset($logoTypes[$logoMime])) {
                    $this->registerError(
                        'Logo chỉ chấp nhận JPG hoặc PNG.'
                    );
                }

                // Kiểm tra nội dung ảnh
                $imageInfo = @getimagesize($logoTmpPath);

                if (
                    $imageInfo === false ||
                    $imageInfo['mime'] !== $logoMime
                ) {
                    $this->registerError(
                        'Nội dung ảnh logo không hợp lệ.'
                    );
                }

                $logoExtension = $logoTypes[$logoMime];
            }
        }

        // Thư mục lưu giấy tờ xác minh
        $uploadDir = dirname(__DIR__, 2)
            . '/storage/provider_verifications';

        // Thư mục lưu logo
        $logoUploadDir = dirname(__DIR__, 2)
            . '/public/assets/uploads/provider-logos';

        $logoSavedPath = null;
        $logoPublicPath = null;

        $filename = 'provider_'
            . bin2hex(random_bytes(16))
            . '.'
            . $extensions[$mime];

        $relativePath = 'provider_verifications/' . $filename;

        $savedPath = null;
        $db = null;

        try {
            $db = Database::connect();

            // Kiểm tra email đã tồn tại
            if (User::emailExists($email)) {
                $this->registerError(
                    'Email này đã được đăng ký.'
                );
            }

            // Tạo thư mục lưu giấy tờ
            if (
                !is_dir($uploadDir) &&
                !mkdir($uploadDir, 0700, true) &&
                !is_dir($uploadDir)
            ) {
                throw new \RuntimeException(
                    'Không thể tạo thư mục lưu giấy tờ.'
                );
            }

            // Tạo thư mục lưu logo
            if (
                $logoTmpPath !== null &&
                !is_dir($logoUploadDir) &&
                !mkdir($logoUploadDir, 0755, true) &&
                !is_dir($logoUploadDir)
            ) {
                throw new \RuntimeException(
                    'Không thể tạo thư mục lưu logo.'
                );
            }

            $db->beginTransaction();

            // Tạo tài khoản Provider
            $userId = User::create(
                $email,
                $password,
                'Provider',
                $db
            );

            // Lưu giấy tờ xác minh
            if (
                !move_uploaded_file(
                    $tmpPath,
                    $uploadDir . '/' . $filename
                )
            ) {
                throw new \RuntimeException(
                    'Không thể lưu giấy tờ xác minh.'
                );
            }

            $savedPath = $uploadDir . '/' . $filename;
            chmod($savedPath, 0600);

            // Lưu logo nếu có
            if (
                $logoTmpPath !== null &&
                $logoExtension !== null
            ) {
                $logoFilename = 'provider_logo_'
                    . bin2hex(random_bytes(16))
                    . '.'
                    . $logoExtension;

                $logoSavedPath =
                    $logoUploadDir . '/' . $logoFilename;

                if (
                    !move_uploaded_file(
                        $logoTmpPath,
                        $logoSavedPath
                    )
                ) {
                    throw new \RuntimeException(
                        'Không thể lưu logo nhà cung cấp.'
                    );
                }

                $logoPublicPath =
                    '/assets/uploads/provider-logos/' . $logoFilename;
            }

            // Lưu hồ sơ nhà cung cấp
            $created = Provider::create(
                $userId,
                [
                    'provider_name' => $name,
                    'provider_address' => $address,
                    'provider_logo' => $logoPublicPath,
                    'verification_document' => $relativePath,

                    'organization' => $organization !== ''
                        ? $organization : null,

                    'contact_email' => $contactEmail !== ''
                        ? $contactEmail : null,

                    'provider_phone' => $phone !== ''
                        ? $phone : null
                ],
                $db
            );

            if (!$created) {
                throw new \RuntimeException(
                    'Không thể lưu hồ sơ nhà cung cấp.'
                );
            }

            // Xác nhận giao dịch
            $db->commit();

            // Thông báo đăng ký thành công
            $_SESSION['provider_register_pending'] = true;

            $_SESSION['login_success_message'] =
                'Đăng ký thành công. Tài khoản nhà cung cấp đang chờ quản trị viên phê duyệt.';

            header('Location: /login', true, 303);
            exit;

        } catch (\Throwable $e) {
            if ($db !== null && $db->inTransaction()) {
                $db->rollBack();
            }

            // Xóa giấy tờ nếu giao dịch thất bại
            if ($savedPath !== null && is_file($savedPath)) {
                unlink($savedPath);
            }

            // Xóa logo nếu giao dịch thất bại
            if (
                $logoSavedPath !== null &&
                is_file($logoSavedPath)
            ) {
                unlink($logoSavedPath);
            }

            error_log(
                '[PROVIDER REGISTER ERROR] ' . $e->getMessage()
            );

            if (
                $e instanceof \PDOException &&
                $e->getCode() === '23000'
            ) {
                $this->registerError(
                    'Email đã tồn tại hoặc dữ liệu bị trùng.'
                );
            }

            $this->registerError(
                'Không thể đăng ký Provider. Vui lòng thử lại.'
            );
        }
    }

    // Lưu thông báo lỗi và dữ liệu đã nhập
    private function registerError(
        string $message,
        bool $keepInput = true
    ): void {
        $role = ($_POST['role'] ?? '') === 'provider'
            ? 'provider'
            : 'student';

        // Chỉ lưu thông tin văn bản của đúng vai trò
        $fields = $role === 'provider'
            ? [
                'provider_name',
                'organization',
                'email',
                'contact_email',
                'phone',
                'provider_address'
            ]
            : [
                'full_name',
                'student_code',
                'school',
                'major',
                'address',
                'cohort',
                'phone',
                'email'
            ];

        $old = [];

        if ($keepInput) {
            foreach ($fields as $field) {
                $value = $_POST[$field] ?? '';

                if (is_string($value)) {
                    $old[$field] = mb_substr(
                        $value,
                        0,
                        1024,
                        'UTF-8'
                    );
                }
            }
        }

        // Lưu flash message
        $_SESSION['register_error'] = $message;

        $_SESSION['register_old'] = [
            'role' => $role,
            'values' => $old
        ];

        // Quay về đúng form đăng ký
        header(
            'Location: /register?role=' . $role,
            true,
            303
        );

        exit;
    }
}
