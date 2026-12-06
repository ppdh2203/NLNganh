<?php

declare(strict_types=1);

namespace App\Services;

class SemanticSearchService
{
    // Dùng cùng đường xử lý cho website và đánh giá trên snapshot.
    public static function rankedSearch(string $query, array $scholarships): ?array
    {
        $results = self::search($query, $scholarships);
        if ($results === null) {
            return null;
        }
        $map = [];
        foreach ($scholarships as $item) {
            $map[(int) $item['scholarship_id']] = $item;
        }
        $ranked = [];
        foreach ($results as $result) {
            $id = (int) ($result['scholarship_id'] ?? 0);
            if (isset($map[$id])) {
                $ranked[$id] = $map[$id];
            }
        }
        return array_values($ranked);
    }

    public static function search(string $query, array $scholarships): ?array
    {
        if (trim($query) === '' || !$scholarships) {
            return [];
        }
        $items = [];
        foreach ($scholarships as $s) {
            $id = (int) ($s['scholarship_id'] ?? 0);
            if ($id <= 0) continue;
            $items[] = [
                'scholarship_id' => $id,
                'name' => (string) ($s['scholarship_name'] ?? ''),
                'major' => (string) ($s['required_major'] ?? ''),
                'description' => (string) ($s['description'] ?? ''),
                'provider' => (string) ($s['provider_name'] ?? ''),
                'required_gpa' => $s['required_gpa'] ?? null,
                'required_year' => $s['required_year'] ?? null,
                'documents' => array_map(static fn(array $d): array => [
                    'document_name' => (string) ($d['document_name'] ?? ''),
                    'description' => (string) ($d['description'] ?? ''),
                    'is_required' => (bool) ($d['is_required'] ?? false),
                ], $s['documents'] ?? []),
            ];
        }
        if (!$items) return [];
        $json = json_encode(['query' => trim($query), 'scholarships' => $items],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || strlen($json) > 8 * 1024 * 1024) return null;
        $socket = @stream_socket_client('tcp://127.0.0.1:18765', $errno, $error, 2);
        if ($socket === false) {
            error_log('Semantic worker unavailable: ' . $error);
            return null;
        }
        try {
            stream_set_timeout($socket, 25);
            $payload = $json . "\n";
            $written = 0;
            while ($written < strlen($payload)) {
                $bytes = @fwrite($socket, substr($payload, $written));
                if ($bytes === false || $bytes === 0) return null;
                $written += $bytes;
            }
            $response = fgets($socket, 8 * 1024 * 1024 + 1);
            if ($response === false || !str_ends_with($response, "\n")) return null;
            $data = json_decode($response, true);
            if (!is_array($data) || ($data['version'] ?? '') !== 'hybrid-v4.3'
                || !isset($data['results']) || !is_array($data['results'])) {
                error_log('Semantic worker: invalid response or wrong worker version');
                return null;
            }
            return $data['results'];
        } finally {
            fclose($socket);
        }
    }
}
