<?php

declare(strict_types=1);

namespace App\Services;

class SemanticSearchService
{
    public static function search(
        string $query,
        array $scholarships
    ): ?array {
        if (trim($query) === '' || empty($scholarships)) {
            return [];
        }

        // 1. Chuẩn bị dữ liệu học bổng cho MiniLM
        $items = [];

        foreach ($scholarships as $scholarship) {
            $id = (int) ($scholarship['scholarship_id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            $text = implode('. ', array_filter([
                trim((string) ($scholarship['scholarship_name'] ?? '')),
                trim((string) ($scholarship['required_major'] ?? '')),
                trim((string) ($scholarship['description'] ?? '')),
            ], static fn($value) => $value !== ''));

            if ($text === '') {
                continue;
            }

            $items[] = [
                'scholarship_id' => $id,
                'text' => $text,
                'name' => trim((string) ($scholarship['scholarship_name'] ?? '')),
                'major' => trim((string) ($scholarship['required_major'] ?? '')),
                'description' => trim((string) ($scholarship['description'] ?? '')),
            ];
        }

        if (!$items) {
            return [];
        }

        $json = json_encode(
            [
                'query' => $query,
                'scholarships' => $items,
            ],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            return null;
        }

        // 2. Kết nối Python Worker trên máy cá nhân
        $socket = @stream_socket_client(
            'tcp://127.0.0.1:18765',
            $errorCode,
            $errorMessage,
            2
        );

        if ($socket === false) {
            error_log(
                'Semantic worker unavailable: ' . $errorMessage
            );
            return null;
        }

        try {
            // Giới hạn thời gian chờ đọc/ghi
            stream_set_timeout($socket, 5);

            // 3. Gửi JSON UTF-8 đến Python Worker
            $payload = $json . "\n";
            $length = strlen($payload);
            $written = 0;

            while ($written < $length) {
                $bytes = @fwrite(
                    $socket,
                    substr($payload, $written)
                );

                if ($bytes === false || $bytes === 0) {
                    error_log('Semantic worker: write failed');
                    return null;
                }

                $written += $bytes;
            }

            // 4. Nhận kết quả JSON từ Worker
            $response = fgets($socket, 1048576);

            if ($response === false) {
                error_log('Semantic worker: no response');
                return null;
            }

            $result = json_decode($response, true);

            if (
                !is_array($result) ||
                !isset($result['results']) ||
                !is_array($result['results'])
            ) {
                error_log('Semantic worker: invalid response');
                return null;
            }

            return $result['results'];
        } finally {
            fclose($socket);
        }
    }
}
