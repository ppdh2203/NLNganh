<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;

class LoginController extends Controller
{
    public function showLogin(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->view('auth/login');
    }

    public function login(): void
    {
        // Kiểm tra CSRF token
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $submittedToken
            )
        ) {
            $this->loginError(
                'Yêu cầu không hợp lệ. Vui lòng thử lại.',
                'warning',
                false
            );
        }

        // Kiểm tra kiểu dữ liệu
        $emailInput = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (
            !is_string($emailInput) ||
            !is_string($password)
        ) {
            $this->loginError(
                'Dữ liệu đăng nhập không hợp lệ.'
            );
        }

        $email = trim($emailInput);

        // Kiểm tra email và mật khẩu
        if (
            $email === '' ||
            $password === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $this->loginError(
                'Email hoặc mật khẩu không hợp lệ.'
            );
        }

        // Tìm tài khoản theo email
        try {
            $user = User::findByEmail($email);

        } catch (\Throwable $e) {
            error_log(
                '[LOGIN ERROR] ' . $e->getMessage()
            );

            $this->loginError(
                'Không thể đăng nhập lúc này. Vui lòng thử lại.'
            );
        }

        // Kiểm tra tài khoản và mật khẩu
        if (
            !$user ||
            !password_verify(
                $password,
                $user['password_hash']
            )
        ) {
            $this->loginError(
                'Email hoặc mật khẩu không chính xác.'
            );
        }

        // Chỉ cho phép tài khoản Active đăng nhập
        if ($user['status'] !== 'Active') {
            $this->loginError(
                'Tài khoản chưa được kích hoạt hoặc đã bị khóa.'
            );
        }

        // Kiểm tra vai trò trước khi tạo phiên đăng nhập
        $destination = match ($user['role']) {
            'Admin' => '/admin',
            'Provider' => '/provider',
            'Student' => '/',
            default => null
        };

        if ($destination === null) {
            $this->loginError(
                'Vai trò tài khoản không hợp lệ.'
            );
        }

        // Tạo session ID mới
        session_regenerate_id(true);

        // Lưu thông tin đăng nhập
        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['user_role'] = $user['role'];

        // Thông báo đăng nhập thành công
        $_SESSION['login_success'] = true;

        // Xóa thông báo lỗi cũ
        unset(
            $_SESSION['login_error'],
            $_SESSION['login_old_email']
        );

        // Điều hướng theo vai trò
        header('Location: ' . $destination, true, 303);
        exit;
    }

    public function logout(): void
    {
        // Kiểm tra người dùng đã đăng nhập
        if (empty($_SESSION['user_id'])) {
            header('Location: /', true, 303);
            exit;
        }

        // Kiểm tra CSRF token
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $submittedToken
            )
        ) {
            $this->loginError(
                'Yêu cầu đăng xuất không hợp lệ. Tài khoản vẫn đang đăng nhập. Vui lòng quay lại và thử lại.',
                'warning',
                false
            );
        }

        // Xóa thông tin đăng nhập
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_role']
        );

        // Tạo session ID mới
        session_regenerate_id(true);

        // Thông báo đăng xuất thành công
        $_SESSION['logout_success'] = true;

        header('Location: /', true, 303);
        exit;
    }

    // Xử lý thông báo lỗi đăng nhập
    private function loginError(
        string $message,
        string $type = 'danger',
        bool $keepEmail = true
    ): void {
        $_SESSION['login_error'] = [
            'message' => $message,
            'type' => $type
        ];

        // Giữ lại email đã nhập, không lưu mật khẩu
        $email = $_POST['email'] ?? '';

        $_SESSION['login_old_email'] =
            $keepEmail && is_string($email)
                ? mb_substr($email, 0, 255, 'UTF-8')
                : '';

        // Quay về trang đăng nhập
        header('Location: /login', true, 303);
        exit;
    }
}
