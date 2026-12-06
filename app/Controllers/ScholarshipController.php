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

        // Tìm kiếm kết hợp trên cùng tập học bổng công khai.
        $semanticData = Scholarship::getSemanticSearchData();
        $scholarships = SemanticSearchService::rankedSearch($keyword, $semanticData);

        // Khi Worker không hoạt động, vẫn giữ tìm kiếm MySQL.
        if ($scholarships === null) {
            $scholarships = Scholarship::searchPublished($keyword);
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
