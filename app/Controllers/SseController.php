<?php

declare(strict_types=1);

namespace App\Controllers;

class SseController extends Controller
{
    // Thời gian xác định phiên còn hoạt động
    private const ONLINE_TIMEOUT = 60;

    public function online(): void
    {
        // Lưu mã theo dõi riêng cho mỗi phiên
        if (empty($_SESSION['online_id'])) {
            $_SESSION['online_id'] =
                bin2hex(random_bytes(32));
        }

        $sessionId = $_SESSION['online_id'];

        // Giải phóng session để không chặn các request khác
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        // Cấu hình Server-Sent Events
        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-cache, no-store');
        header('X-Accel-Buffering: no');

        // Tắt bộ đệm đầu ra
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Tự kết nối lại sau 5 giây
        echo "retry: 5000\n\n";

        try {
            $onlineCount = $this->updateOnline($sessionId);

            $data = json_encode([
                'online' => $onlineCount
            ]);

            echo "event: online\n";
            echo "data: {$data}\n\n";

        } catch (\Throwable $e) {

            error_log(
                'SSE online error: ' . $e->getMessage()
            );

            echo "event: unavailable\n";
            echo "data: {}\n\n";
        }

        flush();
        exit;
    }

    // Cập nhật và đếm số phiên đang hoạt động
    private function updateOnline(string $sessionId): int
    {
        $directory = dirname(__DIR__, 2) . '/storage';

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new \RuntimeException(
                'Không thể tạo thư mục storage.'
            );
        }

        $file = $directory . '/online.json';

        // Mở file hoặc tự tạo nếu chưa tồn tại
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            throw new \RuntimeException(
                'Không thể mở file online.json.'
            );
        }

        try {
            // Khóa file để tránh nhiều request ghi cùng lúc
            if (!flock($handle, LOCK_EX)) {
                throw new \RuntimeException(
                    'Không thể khóa file online.json.'
                );
            }

            rewind($handle);

            $content = stream_get_contents($handle);

            $sessions = json_decode(
                $content ?: '{}',
                true
            );

            if (!is_array($sessions)) {
                $sessions = [];
            }

            $now = time();

            // Xóa các phiên không còn hoạt động
            foreach ($sessions as $id => $lastActive) {
                if (
                    !is_int($lastActive) ||
                    $now - $lastActive >= self::ONLINE_TIMEOUT
                ) {
                    unset($sessions[$id]);
                }
            }

            // Cập nhật phiên đang truy cập
            $sessions[$sessionId] = $now;

            $json = json_encode(
                $sessions,
                JSON_THROW_ON_ERROR
            );

            // Lưu lại dữ liệu
            rewind($handle);

            if (!ftruncate($handle, 0)) {
                throw new \RuntimeException(
                    'Không thể cập nhật file online.json.'
                );
            }

            if (fwrite($handle, $json) !== strlen($json)) {
                throw new \RuntimeException(
                    'Không thể lưu dữ liệu online.'
                );
            }

            fflush($handle);

            return count($sessions);

        } finally {

            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}