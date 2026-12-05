<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Scholarship;
use App\Models\SavedScholarship;
use App\Models\Application;
use App\Services\SemanticSearchService;

class ScholarshipController extends Controller
{

    public function index(): void
    {

        $keyword = is_string($_GET['keyword'] ?? null)
            ? trim($_GET['keyword'])
            : '';

        $perPage = 9;

        // Kiểm tra số trang hợp lệ
        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $page = $page !== false ? (int) $page : 1;

        // Không nhập từ khóa: phân trang bằng MySQL
        if ($keyword === '') {
            $pagination = Scholarship::paginatePublished(
                $page,
                $perPage
            );

            $pagination['keyword'] = $keyword;

            $this->view('scholarships/index', $pagination);
            return;
        }

        // 1. Tìm kiếm theo từ khóa bằng MySQL
        $keywordResults = Scholarship::searchPublished($keyword);

        // 2. Lấy danh sách học bổng hợp lệ cho MiniLM
        $semanticData = Scholarship::getSemanticSearchData();

        // 3. Chạy MiniLM cục bộ thông qua Python
        $startTime = microtime(true);

        $semanticResults = SemanticSearchService::search(
            $keyword,
            $semanticData
        );

        $elapsed = round(microtime(true) - $startTime, 2);

        error_log('MINILM TIME: ' . $elapsed . ' seconds');
        file_put_contents(
            dirname(__DIR__, 2) . '/semantic_debug.log',
            date('Y-m-d H:i:s') .
                ' | QUERY: ' . $keyword .
                ' | TIME: ' . $elapsed . ' seconds' .
                ' | RESULTS: ' . json_encode(
                    $semanticResults,
                    JSON_UNESCAPED_UNICODE
                ) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        // Nếu Python lỗi, vẫn sử dụng tìm kiếm từ khóa
        if ($semanticResults === null) {
            $scholarships = $keywordResults;
        } else {
            // 4. Tạo danh sách học bổng theo ID
            $scholarshipMap = [];

            foreach ($semanticData as $scholarship) {
                $id = (int) $scholarship['scholarship_id'];
                $scholarshipMap[$id] = $scholarship;
            }


            // 5. Khởi tạo kết quả từ MySQL
            $rankedResults = [];

            foreach ($keywordResults as $scholarship) {
                $id = (int) $scholarship['scholarship_id'];

                $rankedResults[$id] = [
                    'scholarship' => $scholarship,
                    'score' => 0.20
                ];
            }


            // Lấy hai điểm tương đồng tổng cao nhất
            $similarityScores = [];

            foreach ($semanticResults as $result) {
                $similarityScores[] = (float) (
                    $result['similarity'] ?? 0
                );
            }

            rsort($similarityScores, SORT_NUMERIC);

            $topScore = $similarityScores[0] ?? 0;
            $secondScore = $similarityScores[1] ?? 0;

            // Ngưỡng tương đồng thích ứng theo truy vấn
            $adaptiveThreshold = max(
                0.22,
                0.65 * $topScore
            );
            // Kiểm tra kết quả đứng đầu có nổi bật không
            $hasClearTopResult = (
                $topScore >= 0.20 &&
                ($topScore - $secondScore) >= 0.10
            );

            // 6. Kết hợp điểm MiniLM
            foreach ($semanticResults as $result) {
                $id = (int) ($result['scholarship_id'] ?? 0);

                if (!isset($scholarshipMap[$id])) {
                    continue;
                }

                $similarity = (float) ($result['similarity'] ?? 0);

                $isKeywordMatch = isset($rankedResults[$id]);


                // Chấp nhận kết quả khớp từ khóa,
                // hoặc kết quả ngữ nghĩa đủ mạnh
                $majorEvidence = (float) (
                    $result['major_similarity'] ?? 0
                );

                $descriptionEvidence = (float) (
                    $result['description_similarity'] ?? 0
                );

                // Kiểm tra mức độ liên quan của từng thành phần
                $hasStrongEvidence = (
                    $majorEvidence >= 0.35 ||
                    $descriptionEvidence >= 0.35
                );

                // Lọc kết quả theo ngưỡng thích ứng
                $isStrongSemanticMatch = (
                    $similarity >= $adaptiveThreshold &&
                    (
                        $similarity >= 0.30 ||
                        $hasStrongEvidence
                    )
                );
                // Cho phép kết quả đứng đầu có điểm thấp hơn
                // nếu nổi bật rõ rệt so với các kết quả còn lại
                $isClearTopMatch = (
                    $hasClearTopResult &&
                    abs($similarity - $topScore) < 0.00001
                );

                if (
                    !$isKeywordMatch &&
                    !$isStrongSemanticMatch &&
                    !$isClearTopMatch
                ) {
                    continue;
                }



                // Điểm tương đồng của từng trường
                $nameSimilarity = (float) (
                    $result['name_similarity'] ?? 0
                );

                $majorSimilarity = (float) (
                    $result['major_similarity'] ?? 0
                );

                $descriptionSimilarity = (float) (
                    $result['description_similarity'] ?? 0
                );

                // Kết hợp nhiều tín hiệu ngữ nghĩa
                $score =
                    0.55 * $similarity +
                    0.15 * $nameSimilarity +
                    0.10 * $majorSimilarity +
                    0.20 * $descriptionSimilarity;

                // Ưu tiên học bổng khớp từ khóa MySQL
                if ($isKeywordMatch) {
                    $score += 0.20;
                }


                if ($isKeywordMatch) {
                    $score += 0.20;
                }

                $rankedResults[$id] = [
                    'scholarship' => $scholarshipMap[$id],
                    'score' => $score
                ];
            }

            // 7. Sắp xếp theo điểm giảm dần
            uasort(
                $rankedResults,
                static fn(array $a, array $b): int =>
                $b['score'] <=> $a['score']
            );

            // 8. Lấy danh sách học bổng để hiển thị
            $scholarships = array_column(
                array_values($rankedResults),
                'scholarship'
            );
        }

        // Phân trang sau khi hoàn thành tìm kiếm và xếp hạng
        $totalScholarships = count($scholarships);

        $totalPages = max(
            1,
            (int) ceil($totalScholarships / $perPage)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        $scholarships = array_slice(
            $scholarships,
            $offset,
            $perPage
        );

        $this->view('scholarships/index', [
            'scholarships' => $scholarships,
            'keyword' => $keyword,
            'totalScholarships' => $totalScholarships,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage
        ]);
    }



    // Hiển thị thông tin chi tiết một học bổng

    // Hiển thị chi tiết học bổng
    public function show(string $id): void
    {
        // Kiểm tra ID học bổng hợp lệ
        if (!ctype_digit($id) || (int)$id <= 0) {
            $this->sendNotFound();
            return;
        }

        // Lấy thông tin học bổng
        $scholarshipId = (int)$id;
        $scholarship = Scholarship::findById($scholarshipId);

        // Không tìm thấy học bổng thì trả về trang 404
        if ($scholarship === false) {
            $this->sendNotFound();
            return;
        }

        // Lấy điều kiện ứng tuyển và giấy tờ cần nộp
        $requirements = Scholarship::getRequirements($scholarshipId);
        $documents = Scholarship::getRequiredDocuments($scholarshipId);



        $isSaved = false;
        $hasApplied = false;

        if (
            !empty($_SESSION['user_id']) &&
            ($_SESSION['user_role'] ?? '') === 'Student'
        ) {
            $userId = (int) $_SESSION['user_id'];

            $isSaved = SavedScholarship::isSaved(
                $userId,
                $scholarshipId
            );

            $hasApplied = Application::hasApplied(
                $userId,
                $scholarshipId
            );
        }


        if (
            !empty($_SESSION['user_id']) &&
            ($_SESSION['user_role'] ?? '') === 'Student'
        ) {
            $isSaved = SavedScholarship::isSaved(
                (int) $_SESSION['user_id'],
                $scholarshipId
            );
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }


        $message = $_SESSION['application_message']
            ?? $_SESSION['saved_scholarship_message']
            ?? null;

        unset(
            $_SESSION['application_message'],
            $_SESSION['saved_scholarship_message']
        );

        // Truyền dữ liệu sang giao diện chi tiết
        $this->view('scholarships/show', [
            'scholarship' => $scholarship,
            'requirements' => $requirements,
            'documents' => $documents,
            'isSaved' => $isSaved,
            'hasApplied' => $hasApplied,
            'message' => $message
        ]);
    }
}
