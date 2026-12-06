<?php

declare(strict_types=1);

use App\Services\SemanticSearchService;

require dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php';

$split = 'holdout_v43';
if (!in_array($split, ['holdout_v43'], true)) {
    fwrite(STDERR, "Usage: php ai-search/evaluation/run_holdout_v43.php\n");
    exit(1);
}
$corpusPath = __DIR__ . '/corpus.json';

$expected = [
    $corpusPath => '04904721018a77293ee4ba58003af5078f1453e97718e0a34ddbddd291b59ca3',
    dirname(__DIR__) . '/semantic_worker.py' => '6b60c7a9ddad3326c41b8b204689d32c8215af23bd2827614157d9ae63edd001',
    dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php' => 'a130c40c20118381d630d141016e525c4d6003fc53b103da3c3b0acd066716af',
    dirname(__DIR__) . '/search_config.json' => '750d43fd25906e6bd1d56488fadab764ab9eec7cbd293f5c00355605adca7f49',
];
foreach ($expected as $file => $hash) {
    if (!is_file($file) || hash_file('sha256', $file) !== $hash) {
        throw new RuntimeException('Frozen V4.3 file differs: ' . $file);
    }
}
foreach (['predictions_holdout_v43.json', 'timing_holdout_v43.json'] as $output) {
    if (is_file(__DIR__ . '/' . $output)) {
        throw new RuntimeException('Output already exists; preserve first run: ' . $output);
    }
}

$corpus = json_decode(file_get_contents($corpusPath), true, 512, JSON_THROW_ON_ERROR);
$items = $corpus['scholarships'];
$labelsPath = __DIR__ . '/queries_holdout_v43.csv';
if (!is_file($labelsPath) || hash_file('sha256', $labelsPath) !== '0353b5d359f689dfadaba559c0337502f64160ec704efbabad5014b39e10e81e') throw new RuntimeException('Frozen label file differs. Restore the original CSV.');
$handle = fopen($labelsPath, 'rb');
$header = fgetcsv($handle, 0, ',', '"', '');
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
$rows = [];
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    if (count($row) !== count($header)) throw new RuntimeException('Invalid label CSV row.');
    $rows[] = array_combine($header, $row);
}
fclose($handle);
if ($split === 'holdout_v43') {
    foreach ($rows as $row) {
        if ($row['label_status'] !== 'reviewed') {
            fwrite(STDERR, "Holdout labels are still draft. Review and freeze them before running the official test.\n");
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
if (file_put_contents(__DIR__ . '/predictions_holdout_v43.json', json_encode($predictions, $flags)) === false) throw new RuntimeException('Cannot save holdout predictions.');
if (file_put_contents(__DIR__ . '/timing_holdout_v43.json', json_encode([
    'snapshot_date' => $corpus['snapshot_date'],
    'corpus_sha256' => hash_file('sha256', $corpusPath),
    'labels_sha256' => hash_file('sha256', $labelsPath),
    'worker_sha256' => hash_file('sha256', dirname(__DIR__) . '/semantic_worker.py'),
    'service_sha256' => hash_file('sha256', dirname(__DIR__, 2) . '/app/Services/SemanticSearchService.php'),
    'config_sha256' => hash_file('sha256', dirname(__DIR__) . '/search_config.json'),
    'warmup_seconds' => $cold,
    'mean_seconds' => array_sum($times) / max(1, count($times)),
    'seconds_by_query' => $times,
], $flags)) === false) throw new RuntimeException('Cannot save holdout timing.');
echo "Saved predictions_holdout_v43.json and timing_holdout_v43.json (new evaluation).\n";
