<?php

declare(strict_types=1);

// Chỉ cho phép chạy bằng Terminal
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use App\Services\MailService;

$result = MailService::send(
    'ppdh2203@gmail.com',
    'Student Test',
    'Kiểm thử gửi email Scholarship',
    '
        <div style="font-family: Arial, sans-serif;">
            <h2 style="color: #6052db;">
                Scholarship System
            </h2>

            <p>Xin chào!</p>

            <p>
                Website quản lý học bổng đã gửi email
                kiểm thử thành công.
            </p>

            <p>Trân trọng,<br>Scholarship System</p>
        </div>
    '
);

if ($result) {
    echo "GUI EMAIL THANH CONG!" . PHP_EOL;
} else {
    echo "GUI EMAIL THAT BAI!" . PHP_EOL;
}
