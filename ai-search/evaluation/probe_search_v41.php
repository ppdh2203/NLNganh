<?php

declare(strict_types=1);

use App\Services\SemanticSearchService;

require dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php';

$path = $argv[1] ?? __DIR__ . '/queries_free_v4.txt';
$raw = file_get_contents($path);
if ($raw === false) throw new RuntimeException('Cannot read query file.');
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
$queries = array_values(array_filter(array_map('trim', preg_split('/\R/u', $raw)), static fn($q) => $q !== ''));
$corpus = json_decode(file_get_contents(__DIR__ . '/corpus.json'), true, 512, JSON_THROW_ON_ERROR);
$items = $corpus['scholarships'];
$names = [];
foreach ($items as $item) $names[(int)$item['scholarship_id']] = $item['scholarship_name'];
$warm = SemanticSearchService::search('cơ hội học tập', $items);
if ($warm === null) throw new RuntimeException('Worker unavailable or wrong version.');
$output = [];
foreach ($queries as $i => $query) {
    $start = microtime(true);
    $results = SemanticSearchService::search($query, $items);
    $elapsed = microtime(true) - $start;
    if ($results === null) throw new RuntimeException('Worker error: ' . $query);
    foreach ($results as &$r) $r['scholarship_name'] = $names[(int)$r['scholarship_id']] ?? '';
    unset($r);
    printf("%02d | %.3fs | %s | IDs: %s\n", $i+1, $elapsed, $query, implode(',', array_column($results, 'scholarship_id')));
    $output[] = ['query'=>$query, 'seconds'=>$elapsed, 'results'=>$results];
}
file_put_contents(__DIR__ . '/probe_results_v41.json', json_encode([
    'snapshot_date'=>$corpus['snapshot_date'],
    'corpus_sha256'=>hash_file('sha256', __DIR__ . '/corpus.json'),
    'queries'=>$output
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo "Saved probe_results_v41.json\n";
