<?php

declare(strict_types=1);

use App\Services\SemanticSearchService;

require dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php';

$split = 'final';
if (!in_array($split, ['final'], true)) {
    fwrite(STDERR, "Usage: php ai-search/evaluation/run_search.php final\n");
    exit(1);
}
$corpusPath = __DIR__ . '/corpus.json';
$corpus = json_decode(file_get_contents($corpusPath), true, 512, JSON_THROW_ON_ERROR);
$items = $corpus['scholarships'];
$labelsPath = __DIR__ . '/queries_' . $split . '.csv';
$handle = fopen($labelsPath, 'rb');
$header = fgetcsv($handle, 0, ',', '"', '');
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
$rows = [];
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    if (count($row) !== count($header)) throw new RuntimeException('Invalid label CSV row.');
    $rows[] = array_combine($header, $row);
}
fclose($handle);
if ($split === 'final') {
    foreach ($rows as $row) {
        if ($row['label_status'] !== 'reviewed') {
            fwrite(STDERR, "Final labels are still draft. Review and freeze them before running the official test.\n");
            exit(1);
        }
    }
}
// Warm up once; measure subsequent requests using the same service as the website.
$start = microtime(true);
$warm = SemanticSearchService::rankedSearch('học bổng', $items);
$cold = microtime(true) - $start;
if ($warm === null) throw new RuntimeException('Worker unavailable. Start the new semantic_worker.py.');
$predictions = [];
$times = [];
foreach ($rows as $row) {
    $start = microtime(true);
    $result = SemanticSearchService::rankedSearch($row['query'], $items);
    $elapsed = microtime(true) - $start;
    if ($result === null) throw new RuntimeException('Worker error for ' . $row['query_id'] . '; no fallback in evaluation.');
    $ids = array_map('intval', array_column($result, 'scholarship_id'));
    $predictions[$row['query_id']] = $ids;
    $times[$row['query_id']] = $elapsed;
    printf("%s | %.3fs | %s\n", $row['query_id'], $elapsed, implode(',', $ids));
}
$flags = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR;
file_put_contents(__DIR__ . '/predictions_' . $split . '.json', json_encode($predictions, $flags));
file_put_contents(__DIR__ . '/timing_' . $split . '.json', json_encode([
    'snapshot_date' => $corpus['snapshot_date'],
    'corpus_sha256' => hash_file('sha256', $corpusPath),
    'labels_sha256' => hash_file('sha256', $labelsPath),
    'worker_sha256' => hash_file('sha256', dirname(__DIR__) . '/semantic_worker.py'),
    'service_sha256' => hash_file('sha256', dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php'),
    'config_sha256' => hash_file('sha256', dirname(__DIR__) . '/search_config.json'),
    'warmup_seconds' => $cold,
    'mean_seconds' => array_sum($times) / max(1, count($times)),
    'seconds_by_query' => $times,
], $flags));
echo "Saved predictions_regression_v42.json and timing_regression_v42.json (regression only).\n";
