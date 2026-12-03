<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Services\SemanticSearchService;

$query = 'nghèo';

$scholarships = [
    [
        'scholarship_id' => 1,
        'scholarship_name' => 'Học bổng hỗ trợ sinh viên ngành AI và khoa học dữ liệu',
        'required_major' => 'Trí tuệ nhân tạo, Công nghệ thông tin',
        'description' => 'Hỗ trợ sinh viên nghiên cứu AI',
    ],
    [
        'scholarship_id' => 2,
        'scholarship_name' => 'Học bổng dành cho sinh viên học giáo viên',
        'required_major' => 'Sư phạm',
        'description' => 'Hỗ trợ sinh viên ngành giáo dục',
    ],
    [
        'scholarship_id' => 3,
        'scholarship_name' => 'Học bổng nghiên cứu công nghệ thông tin',
        'required_major' => 'Công nghệ thông tin',
        'description' => 'Hỗ trợ sinh viên nghiên cứu công nghệ',
    ],
    [
        'scholarship_id' => 4,
        'scholarship_name' => 'Học bổng hỗ trợ sinh viên có hoàn cảnh khó khăn',
        'required_major' => '',
        'description' => 'Hỗ trợ học phí cho sinh viên gặp khó khăn về tài chính',
    ],
];

$start = microtime(true);

$results = SemanticSearchService::search($query, $scholarships);

$elapsed = round(microtime(true) - $start, 2);

echo "QUERY: {$query}\n";
echo "TIME: {$elapsed} seconds\n\n";

if ($results === null) {
    echo "ERROR: PHP could not run semantic search.\n";
    exit(1);
}

foreach ($results as $result) {
    printf(
        "Scholarship ID: %d | Similarity: %.4f\n",
        (int) $result['scholarship_id'],
        (float) $result['similarity']
    );
}
