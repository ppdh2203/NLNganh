<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Core\Database;
use PDOException;

class StudentController extends Controller
{
    public function profile(): void
    {
        $user = $this->requireActiveUser('Student');

        $student = Student::findByUserId((int) $user['user_id']);

        if ($student === null) {
            $this->sendNotFound();
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $success = $_SESSION['student_profile_success'] ?? null;
        $error = $_SESSION['student_profile_error'] ?? null;

        unset(
            $_SESSION['student_profile_success'],
            $_SESSION['student_profile_error']
        );

        $this->view('student/profile', [
            'student' => $student,
            'avatar' => $user['avatar'] ?? null,
            'success' => $success,
            'error' => $error
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->requireActiveUser('Student');
        $userId = (int) $user['user_id'];

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }

        $student = Student::findByUserId($userId);

        if ($student === null) {
            $this->sendNotFound();
            return;
        }

        $fields = [
            'student_name',
            'student_school',
            'student_major',
            'student_cohort',
            'student_address',
            'student_phone'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $this->redirectWithError('Dữ liệu không hợp lệ.');
            }

            $data[$field] = trim($value);

            if ($data[$field] === '') {
                $this->redirectWithError(
                    'Vui lòng nhập đầy đủ thông tin bắt buộc.'
                );
            }
        }

        if (
            mb_strlen($data['student_name']) > 255 ||
            mb_strlen($data['student_school']) > 255 ||
            mb_strlen($data['student_major']) > 255 ||
            mb_strlen($data['student_address']) > 255 ||
            mb_strlen($data['student_phone']) > 20
        ) {
            $this->redirectWithError(
                'Thông tin vượt quá độ dài cho phép.'
            );
        }

        $cohort = filter_var(
            $data['student_cohort'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
        );

        if ($cohort === false) {
            $this->redirectWithError('Khóa học không hợp lệ.');
        }

        $data['student_cohort'] = $cohort;

        // Mã sinh viên không được sửa, lấy từ database.
        if (Student::schoolCodeExists(
            $data['student_school'],
            $student['student_code'],
            $userId
        )) {
            $this->redirectWithError(
                'Mã sinh viên đã tồn tại tại trường này.'
            );
        }

        $db = Database::connect();

        $newAvatar = null;
        $oldAvatar = null;
        $avatarPath = null;

        $removeAvatar = $_POST['remove_avatar'] ?? '0';

        if (!in_array($removeAvatar, ['0', '1'], true)) {
            $this->redirectWithError(
                'Thao tác ảnh đại diện không hợp lệ.'
            );
        }

        try {
            // Kiểm tra và lưu ảnh mới nếu có
            $newAvatar = $this->uploadAvatar();

            if ($newAvatar !== null && $removeAvatar === '1') {
                throw new \InvalidArgumentException(
                    'Thao tác ảnh đại diện không hợp lệ.'
                );
            }

            $db->beginTransaction();

            // Lấy avatar hiện tại và khóa tài khoản
            $account = User::lockStudentAvatar($userId, $db);

            if (!$account) {
                throw new \InvalidArgumentException(
                    'Tài khoản không còn hợp lệ.'
                );
            }

            $oldAvatar = $account['avatar'] ?? null;
            $avatarPath = $oldAvatar;

            // Xử lý ảnh đại diện
            if ($removeAvatar === '1') {
                $avatarPath = null;
            } elseif ($newAvatar !== null) {
                $avatarPath = $newAvatar;
            }

            // Cập nhật thông tin sinh viên
            $updated = Student::updateProfile(
                $userId,
                $data,
                $db
            );

            if ($updated === false) {
                throw new \RuntimeException(
                    'Không thể cập nhật thông tin sinh viên.'
                );
            }

            // Cập nhật avatar nếu có thay đổi
            if ($avatarPath !== $oldAvatar) {
                if (!User::updateAvatar(
                    $userId,
                    $avatarPath,
                    $db
                )) {
                    throw new \RuntimeException(
                        'Không thể cập nhật ảnh đại diện.'
                    );
                }
            }

            $db->commit();
        } catch (\Throwable $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            // Xóa ảnh mới nếu cập nhật thất bại
            if ($newAvatar !== null) {
                $this->deleteAvatarFile($newAvatar);
            }

            if ($e instanceof \InvalidArgumentException) {
                $this->redirectWithError($e->getMessage());
            }

            error_log(
                '[STUDENT PROFILE] ' . $e->getMessage()
            );

            $this->redirectWithError(
                'Không thể cập nhật hồ sơ. Vui lòng thử lại.'
            );
        }

        // Chỉ xóa ảnh cũ sau khi database cập nhật thành công
        if ($oldAvatar !== null && $oldAvatar !== $avatarPath) {
            $this->deleteAvatarFile($oldAvatar);
        }

        $_SESSION['student_profile_success'] =
            'Cập nhật thông tin cá nhân thành công.';

        header('Location: /profile', true, 303);
        exit;
    }


    public function settings(): void
    {
        $user = $this->requireActiveUser('Student');

        $account = User::getAccountSettings(
            (int) $user['user_id'],
            'Student'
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

        $error = $_SESSION['student_settings_error'] ?? null;

        unset($_SESSION['student_settings_error']);

        $this->view('student/settings', [
            'account' => $account,
            'error' => $error
        ]);
    }

    public function updatePassword(): void
    {
        $user = $this->requireActiveUser('Student');

        // Kiểm tra CSRF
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
        ): never {
            $_SESSION['student_settings_error'] = $message;

            header('Location: /settings', true, 303);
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
                'Student',
                $currentPassword,
                $newPassword
            );

            // Đăng xuất phiên hiện tại
            $_SESSION = [];

            session_regenerate_id(true);

            $_SESSION['login_success_message'] =
                'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.';

            header('Location: /login', true, 303);
            exit;
        } catch (\InvalidArgumentException $e) {

            $redirectError($e->getMessage());
        } catch (\Throwable $e) {

            error_log(
                'Update Student password failed: '
                    . $e->getMessage()
            );

            $redirectError(
                'Không thể đổi mật khẩu. Vui lòng thử lại.'
            );
        }
    }

    private function redirectWithError(string $message): never
    {
        $_SESSION['student_profile_error'] = $message;

        header('Location: /profile');
        exit;
    }

    // Xử lý tải ảnh đại diện
    private function uploadAvatar(): ?string
    {
        $file = $_FILES['avatar'] ?? null;

        if ($file === null) {
            return null;
        }

        if (
            !is_array($file) ||
            !isset($file['error']) ||
            !is_int($file['error'])
        ) {
            throw new \InvalidArgumentException(
                'Dữ liệu ảnh đại diện không hợp lệ.'
            );
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            !is_string($file['tmp_name'] ?? null) ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            throw new \InvalidArgumentException(
                'Không thể tải ảnh đại diện lên.'
            );
        }

        // Giới hạn dung lượng 2 MB
        $size = filesize($file['tmp_name']);

        if (
            $size === false ||
            $size <= 0 ||
            $size > 2 * 1024 * 1024
        ) {
            throw new \InvalidArgumentException(
                'Ảnh đại diện không được vượt quá 2 MB.'
            );
        }

        // Kiểm tra định dạng thực tế
        $mime = (new \finfo(FILEINFO_MIME_TYPE))
            ->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mime])) {
            throw new \InvalidArgumentException(
                'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'
            );
        }

        // Kiểm tra file có thực sự là ảnh
        $imageInfo = @getimagesize($file['tmp_name']);

        if (
            $imageInfo === false ||
            ($imageInfo['mime'] ?? '') !== $mime ||
            $imageInfo[0] > 4096 ||
            $imageInfo[1] > 4096
        ) {
            throw new \InvalidArgumentException(
                'Ảnh không hợp lệ hoặc kích thước quá lớn.'
            );
        }

        // Thư mục lưu ảnh
        $uploadDir = dirname(__DIR__, 2)
            . '/public/assets/uploads/avatars/';

        if (
            !is_dir($uploadDir) &&
            !mkdir($uploadDir, 0755, true) &&
            !is_dir($uploadDir)
        ) {
            throw new \RuntimeException(
                'Không thể tạo thư mục lưu ảnh đại diện.'
            );
        }

        // Tạo tên ảnh ngẫu nhiên
        $fileName = 'avatar_'
            . bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mime];

        if (!move_uploaded_file(
            $file['tmp_name'],
            $uploadDir . $fileName
        )) {
            throw new \RuntimeException(
                'Không thể lưu ảnh đại diện.'
            );
        }

        return '/assets/uploads/avatars/' . $fileName;
    }

    // Chỉ xóa ảnh đại diện do hệ thống tạo
    private function deleteAvatarFile(?string $avatar): void
    {
        if (
            empty($avatar) ||
            !preg_match(
                '~^/assets/uploads/avatars/avatar_[a-f0-9]{32}\.(jpg|png|webp)$~D',
                $avatar
            )
        ) {
            return;
        }

        $directory = realpath(
            dirname(__DIR__, 2)
                . '/public/assets/uploads/avatars'
        );

        if ($directory === false) {
            return;
        }

        $filePath = realpath(
            $directory . DIRECTORY_SEPARATOR . basename($avatar)
        );

        if (
            $filePath !== false &&
            dirname($filePath) === $directory &&
            is_file($filePath)
        ) {
            if (!@unlink($filePath)) {
                error_log('Không thể xóa avatar cũ.');
            }
        }
    }
}
