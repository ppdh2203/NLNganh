<?php

declare(strict_types=1);

use App\Services\SemanticSearchService;

require dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php';

$split = 'independent_v42';
if (!in_array($split, ['independent_v42'], true)) {
    fwrite(STDERR, "Usage: php ai-search/evaluation/run_independent_v42.php\n");
    exit(1);
}
$corpusPath = __DIR__ . '/corpus.json';

$expected = [
    $corpusPath => '04904721018a77293ee4ba58003af5078f1453e97718e0a34ddbddd291b59ca3',
    dirname(__DIR__) . '/semantic_worker.py' => '1e4d6f0cadc4a6f32173c6f82924e4f325c03a06e863b19c10bad150f8863a39',
    dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php' => '2bce6565a3e9b9f126378155ae214d7cb8c1e6b3fad179ee6ed59532634a7c1c',
    dirname(__DIR__) . '/search_config.json' => '750d43fd25906e6bd1d56488fadab764ab9eec7cbd293f5c00355605adca7f49',
];
foreach ($expected as $file => $hash) {
    if (!is_file($file) || hash_file('sha256', $file) !== $hash) {
        throw new RuntimeException('Frozen V4.2 file differs: ' . $file);
    }
}
foreach (['predictions_independent_v42.json', 'timing_independent_v42.json'] as $output) {
    if (is_file(__DIR__ . '/' . $output)) {
        throw new RuntimeException('Output already exists; preserve first run: ' . $output);
    }
}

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
if ($split === 'independent_v42') {
    foreach ($rows as $row) {
        if ($row['label_status'] !== 'reviewed') {
            fwrite(STDERR, "Independent labels are still draft. Review and freeze them before running the official test.\n");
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
if (file_put_contents(__DIR__ . '/predictions_independent_v42.json', json_encode($predictions, $flags)) === false) throw new RuntimeException('Cannot save independent predictions.');
if (file_put_contents(__DIR__ . '/timing_independent_v42.json', json_encode([
    'snapshot_date' => $corpus['snapshot_date'],
    'corpus_sha256' => hash_file('sha256', $corpusPath),
    'labels_sha256' => hash_file('sha256', $labelsPath),
    'worker_sha256' => hash_file('sha256', dirname(__DIR__) . '/semantic_worker.py'),
    'service_sha256' => hash_file('sha256', dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php'),
    'config_sha256' => hash_file('sha256', dirname(__DIR__) . '/search_config.json'),
    'warmup_seconds' => $cold,
    'mean_seconds' => array_sum($times) / max(1, count($times)),
    'seconds_by_query' => $times,
], $flags)) === false) throw new RuntimeException('Cannot save independent timing.');
echo "Saved predictions_independent_v42.json and timing_independent_v42.json (new evaluation).\n";
