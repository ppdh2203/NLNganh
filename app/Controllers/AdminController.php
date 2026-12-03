<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\Provider;
use App\Models\Scholarship;
use App\Models\ScoringCriteria;
use App\Models\Application;

class AdminController extends Controller
{

    public function index(): void
    {
        // Kiểm tra quyền Admin
        $this->requireActiveUser('Admin');

        // Thống kê tài khoản
        $usersStats = User::getStatistics();

        // Danh sách tài khoản Student và Provider
        $accounts = User::getManageableAccounts();

        // Danh sách nhà cung cấp
        $allProviders = Provider::getReviewList();

        $pendingProviders = [];
        $approvedProviders = [];
        $rejectedProviders = [];

        foreach ($allProviders as $provider) {

            switch ($provider['status']) {

                case 'Pending':
                    $pendingProviders[] = $provider;
                    break;

                case 'Active':
                    $approvedProviders[] = $provider;
                    break;

                case 'Rejected':
                    $rejectedProviders[] = $provider;
                    break;
            }
        }

        // Danh sách học bổng theo trạng thái xét duyệt
        $pendingScholarships =
            Scholarship::getByStatus('Pending');

        $publishedScholarships =
            Scholarship::getByStatus('Published');

        $rejectedScholarships =
            Scholarship::getByStatus('Rejected');

        // Danh sách toàn bộ học bổng để quản lý
        $managedScholarships =
            Scholarship::getAdminManagementList();

        // Thống kê hồ sơ ứng tuyển
        $applicationStats =
            Application::getAdminStatistics();

        // Thống kê trạng thái học bổng
        $scholarshipStats = [
            'Open' => 0,
            'Upcoming' => 0,
            'Expired' => 0,
            'Pending' => 0,
            'Rejected' => 0,
            'Other' => 0
        ];

        $publishedResultCount = 0;

        foreach ($managedScholarships as $scholarship) {

            $status =
                $scholarship['management_status'];

            if (isset($scholarshipStats[$status])) {
                $scholarshipStats[$status]++;
            }

            if (!empty($scholarship['results_published_at'])) {
                $publishedResultCount++;
            }
        }

        // Tổng hợp số liệu Dashboard
        $stats = [
            'students' =>
            $usersStats['students'],

            'providers' =>
            $usersStats['providers'],

            'scholarships' =>
            count($managedScholarships),

            'pending' =>
            $usersStats['pending_providers']
                + count($pendingScholarships),

            'pending_providers' =>
            $usersStats['pending_providers'],

            'pending_scholarships' =>
            count($pendingScholarships),

            'applications' =>
            $applicationStats['total'],

            'published_results' =>
            $publishedResultCount
        ];

        // Lấy 5 học bổng mới nhất
        $recentScholarships = array_slice(
            $managedScholarships,
            0,
            5
        );

        // Lấy tiêu chí chấm điểm của học bổng
        $scholarshipCriteria = [];

        foreach (
            array_merge(
                $pendingScholarships,
                $publishedScholarships,
                $rejectedScholarships
            ) as $scholarship
        ) {

            $scholarshipId =
                (int) $scholarship['scholarship_id'];

            $scholarshipCriteria[$scholarshipId] =
                ScoringCriteria::getByScholarship(
                    $scholarshipId
                );
        }

        // Hiển thị Dashboard Admin
        $this->adminView('admin/dashboard', [

            'stats' => $stats,

            'accounts' => $accounts,

            'pendingProviders' =>
            $pendingProviders,

            'approvedProviders' =>
            $approvedProviders,

            'rejectedProviders' =>
            $rejectedProviders,

            'pendingScholarships' =>
            $pendingScholarships,

            'publishedScholarships' =>
            $publishedScholarships,

            'rejectedScholarships' =>
            $rejectedScholarships,

            'scholarshipCriteria' =>
            $scholarshipCriteria,

            'managedScholarships' =>
            $managedScholarships,

            'scholarshipStats' =>
            $scholarshipStats,

            'applicationStats' =>
            $applicationStats,

            'recentScholarships' =>
            $recentScholarships
        ]);
    }


    public function toggleAccountStatus(): void
    {
        // Kiểm tra quyền Admin
        $this->requireActiveUser('Admin');

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Phiên làm việc không hợp lệ.');
        }

        // Kiểm tra ID tài khoản
        $userId = filter_var(
            $_POST['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$userId ||
            $userId <= 0 ||
            $userId === (int) $_SESSION['user_id']
        ) {
            http_response_code(400);
            exit('Tài khoản không hợp lệ.');
        }

        // Lấy thông tin tài khoản
        $account = User::findById($userId);

        // Chỉ thao tác với Student và Provider
        if (
            !$account ||
            !in_array(
                $account['role'],
                ['Student', 'Provider'],
                true
            )
        ) {
            http_response_code(400);
            exit('Không thể thay đổi tài khoản này.');
        }

        // Chỉ chuyển đổi Active và Locked
        $newStatus = match ($account['status']) {
            'Active' => 'Locked',
            'Locked' => 'Active',
            default => null
        };

        if ($newStatus === null) {
            http_response_code(400);
            exit('Trạng thái tài khoản không cho phép thao tác.');
        }

        // Cập nhật trạng thái thông qua Model
        $updated = User::updateStatus(
            $userId,
            $account['status'],
            $newStatus
        );

        if (!$updated) {
            http_response_code(409);
            exit('Trạng thái tài khoản đã thay đổi. Vui lòng thử lại.');
        }

        // Quay lại tab quản lý tài khoản
        header('Location: /admin?tab=users');
        exit;
    }


    public function viewProviderDocument(int $id): void
    {
        // Chỉ Admin đang hoạt động mới được xem
        $this->requireActiveUser('Admin');

        // Lấy đường dẫn tài liệu thông qua Model
        $document = Provider::getVerificationDocument($id);

        if (!is_string($document) || $document === '') {
            http_response_code(404);
            exit('Không tìm thấy tài liệu xác minh.');
        }

        // Thư mục riêng tư chứa giấy tờ xác minh
        $storageDir = realpath(
            dirname(__DIR__, 2) . '/storage/provider_verifications'
        );

        if ($storageDir === false) {
            http_response_code(404);
            exit('Không tìm thấy thư mục tài liệu.');
        }

        // Chỉ chấp nhận tên file, không cho truy cập đường dẫn tùy ý
        $fileName = basename(str_replace('\\', '/', $document));
        $filePath = realpath($storageDir . DIRECTORY_SEPARATOR . $fileName);

        if (
            $filePath === false ||
            dirname($filePath) !== $storageDir ||
            !is_file($filePath) ||
            !is_readable($filePath)
        ) {
            http_response_code(404);
            exit('Tài liệu không tồn tại.');
        }

        // Kiểm tra định dạng thực tế của file
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($filePath);

        $allowedTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png'
        ];

        if (!in_array($mime, $allowedTypes, true)) {
            http_response_code(415);
            exit('Định dạng tài liệu không được hỗ trợ.');
        }

        // Hiển thị file trực tiếp trong trình duyệt
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="verification.' .
            match ($mime) {
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            } . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        exit;
    }


    public function reviewProvider(): void
    {
        // Kiểm tra quyền Admin
        $this->requireActiveUser('Admin');

        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Phiên làm việc không hợp lệ.');
        }

        // Lấy ID Provider và quyết định xét duyệt
        $providerId = filter_var(
            $_POST['provider_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (
            !$providerId ||
            $providerId <= 0 ||
            !is_string($action) ||
            !in_array($action, ['approve', 'reject'], true)
        ) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ.');
        }

        // Xét duyệt Provider thông qua Model
        $updated = Provider::review(
            $providerId,
            $action
        );

        if (!$updated) {
            http_response_code(409);
            exit('Hồ sơ không tồn tại hoặc đã được xử lý.');
        }

        // Quay lại tab duyệt nhà cung cấp
        header('Location: /admin?tab=providers');
        exit;
    }

    public function reviewScholarship(): void
    {
        $this->requireActiveUser('Admin');

        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit('Phiên làm việc không hợp lệ.');
        }

        $scholarshipId = filter_var(
            $_POST['scholarship_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (
            !$scholarshipId ||
            !is_string($action) ||
            !in_array($action, ['approve', 'reject'], true)
        ) {
            http_response_code(400);
            exit('Yêu cầu xét duyệt không hợp lệ.');
        }

        $reason = null;

        if ($action === 'reject') {
            $input = $_POST['rejection_reason'] ?? '';

            if (!is_string($input)) {
                http_response_code(422);
                exit('Lý do từ chối không hợp lệ.');
            }

            $reason = trim($input);

            if ($reason === '' || mb_strlen($reason, 'UTF-8') > 1000) {
                http_response_code(422);
                exit('Vui lòng nhập lý do từ chối (tối đa 1000 ký tự).');
            }
        }

        $updated = Scholarship::review(
            $scholarshipId,
            $action,
            $reason
        );

        if (!$updated) {
            http_response_code(409);
            exit('Học bổng không tồn tại hoặc đã được xử lý.');
        }

        $_SESSION['success'] = $action === 'approve'
            ? 'Phê duyệt học bổng thành công!'
            : 'Từ chối học bổng thành công!';

        header('Location: /admin?tab=reviews');
        exit;
    }
}
