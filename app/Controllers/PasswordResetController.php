<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PasswordReset;
use App\Services\MailService;

class PasswordResetController extends Controller
{
    // Chuẩn bị trang và CSRF token
    private function preparePage(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));
        }
    }

    // Kiểm tra CSRF
    private function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;

        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ.');
        }
    }

    // Hiển thị trang quên mật khẩu
    public function showForgot(): void
    {
        $this->preparePage();

        $message = $_SESSION['reset_request_message'] ?? null;

        unset($_SESSION['reset_request_message']);

        $this->view('auth/forgot-password', [
            'message' => $message
        ]);
    }

    // Xử lý yêu cầu gửi email đặt lại mật khẩu
    public function requestReset(): void
    {
        $this->checkCsrf();

        $email = $_POST['email'] ?? '';

        // Không tiết lộ tài khoản có tồn tại hay không
        $message = 'Nếu email hợp lệ và tài khoản đủ điều kiện, '
            . 'bạn sẽ nhận được thư đặt lại mật khẩu. '
            . 'Vui lòng kiểm tra cả thư rác.';

        // Giới hạn gửi lại yêu cầu trong 60 giây
        $lastRequest = (int) (
            $_SESSION['last_reset_request'] ?? 0
        );

        if (time() - $lastRequest >= 60) {

            $_SESSION['last_reset_request'] = time();

            if (
                is_string($email) &&
                strlen($email) <= 255 &&
                filter_var(trim($email), FILTER_VALIDATE_EMAIL)
            ) {
                try {
                    // Lấy đường dẫn website từ .env
                    $base = rtrim(
                        (string) ($_ENV['APP_URL'] ?? ''),
                        '/'
                    );

                    $scheme = parse_url(
                        $base,
                        PHP_URL_SCHEME
                    );

                    $host = parse_url(
                        $base,
                        PHP_URL_HOST
                    );

                    // Chỉ sử dụng HTTPS hoặc localhost
                    if (
                        !$host ||
                        (
                            $scheme !== 'https' &&
                            !(
                                $scheme === 'http' &&
                                in_array(
                                    $host,
                                    ['localhost', '127.0.0.1'],
                                    true
                                )
                            )
                        )
                    ) {
                        throw new \RuntimeException(
                            'APP_URL chưa hợp lệ.'
                        );
                    }

                    // Tạo token đặt lại mật khẩu
                    $data = PasswordReset::issue(
                        trim($email)
                    );

                    if ($data !== null) {

                        // Tạo đường dẫn đặt lại mật khẩu
                        $resetUrl = $base
                            . '/reset-password?'
                            . http_build_query([
                                'id' => $data['id'],
                                'token' => $data['token']
                            ]);

                        // Lấy nội dung giao diện email
                        $level = ob_get_level();

                        ob_start();

                        try {
                            require dirname(__DIR__)
                                . '/Views/emails/reset_password.php';

                            $body = (string) ob_get_clean();

                        } finally {
                            while (ob_get_level() > $level) {
                                ob_end_clean();
                            }
                        }

                        // Sử dụng MailService hiện tại
                        MailService::send(
                            $data['email'],
                            '',
                            'Yêu cầu đặt lại mật khẩu - Scholarship',
                            $body
                        );
                    }

                } catch (\Throwable $e) {
                    error_log(
                        'Password reset request failed.'
                    );
                }
            }
        }

        $_SESSION['reset_request_message'] = $message;

        header(
            'Location: /forgot-password',
            true,
            303
        );

        exit;
    }

    // Lấy thông tin token từ URL
    private function credentials(array $source): array
    {
        $id = $source['id'] ?? '';
        $token = $source['token'] ?? '';

        return [
            is_string($id) && ctype_digit($id)
                ? (int) $id
                : 0,

            is_string($token)
                ? $token
                : ''
        ];
    }

    // Hiển thị trang đặt lại mật khẩu
    public function showReset(): void
    {
        $this->preparePage();

        [$id, $token] = $this->credentials($_GET);

        // Lưu token hợp lệ vào session,
        // sau đó loại bỏ token khỏi URL
        if (isset($_GET['token'])) {

            unset($_SESSION['password_reset']);

            if (PasswordReset::valid($id, $token)) {
                $_SESSION['password_reset'] = [
                    'id' => $id,
                    'token' => $token
                ];
            }

            header(
                'Location: /reset-password',
                true,
                303
            );

            exit;
        }

        $data = $_SESSION['password_reset'] ?? [];

        $valid = PasswordReset::valid(
            (int) ($data['id'] ?? 0),
            (string) ($data['token'] ?? '')
        );

        $error = $_SESSION['reset_error'] ?? null;

        unset($_SESSION['reset_error']);

        $this->view('auth/reset-password', [
            'valid' => $valid,
            'error' => $error
        ]);
    }

    // Xử lý cập nhật mật khẩu mới
    public function reset(): void
    {
        $this->checkCsrf();

        $data = $_SESSION['password_reset'] ?? [];

        $id = (int) ($data['id'] ?? 0);
        $token = (string) ($data['token'] ?? '');

        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirmation'] ?? '';

        // Kiểm tra mật khẩu
        if (
            !is_string($password) ||
            !is_string($confirm) ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            str_contains($password, "\0") ||
            $password !== $confirm
        ) {
            $_SESSION['reset_error'] =
                'Mật khẩu phải từ 8 đến 72 byte '
                . 'và xác nhận phải trùng khớp.';

            header(
                'Location: /reset-password',
                true,
                303
            );

            exit;
        }

        try {
            if (
                PasswordReset::consume(
                    $id,
                    $token,
                    $password
                )
            ) {
                // Xóa thông tin đặt lại mật khẩu
                // và thông tin đăng nhập trong phiên hiện tại
                unset(
                    $_SESSION['password_reset'],
                    $_SESSION['user_id'],
                    $_SESSION['user_role'],
                    $_SESSION['csrf_token']
                );

                session_regenerate_id(true);

                $_SESSION['login_success_message'] =
                    'Đặt lại mật khẩu thành công! '
                    . 'Vui lòng đăng nhập bằng mật khẩu mới.';

                header(
                    'Location: /login',
                    true,
                    303
                );

                exit;
            }

            unset($_SESSION['password_reset']);

            $_SESSION['reset_error'] =
                'Đường dẫn không hợp lệ hoặc đã hết hạn.';

        } catch (\Throwable $e) {

            error_log('Password reset update failed.');

            $_SESSION['reset_error'] =
                'Không thể đặt lại mật khẩu. '
                . 'Vui lòng thử lại.';
        }

        header(
            'Location: /reset-password',
            true,
            303
        );

        exit;
    }
}