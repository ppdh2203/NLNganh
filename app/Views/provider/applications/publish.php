<?php

declare(strict_types=1);

/** @var array $scholarships */
/** @var int $selectedId */
/** @var array|null $selectedScholarship */
/** @var array $results */
/** @var array $stats */
/** @var array $selectionStats */
/** @var bool $canPublish */
/** @var string $interviewDate */
/** @var string|null $success */
/** @var string|null $error */

$e = static fn($value): string =>
htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$scholarships = $scholarships ?? [];
$selectedId = (int) ($selectedId ?? 0);
$selectedScholarship = $selectedScholarship ?? null;
$results = $results ?? [];
$canPublish = $canPublish ?? false;

$stats = array_replace([
    'total' => 0,
    'submitted' => 0,
    'under_review' => 0,
    'reviewed' => 0
], $stats ?? []);

$selectionStats = array_replace([
    'total' => 0,
    'passed' => 0,
    'failed' => 0,
    'email_pending' => 0,
    'email_sending' => 0,
    'email_sent' => 0,
    'email_failed' => 0
], $selectionStats ?? []);

$unfinished =
    (int) $stats['submitted']
    + (int) $stats['under_review'];

$total = (int) $stats['total'];

$isExpired = (bool) (
    $selectedScholarship['is_expired'] ?? false
);

$isPublished = !empty($selectedScholarship['results_published_at']);

$formatDateTime = static function ($value): string {
    if (empty($value)) {
        return '—';
    }

    $date = new DateTimeImmutable(
        (string) $value,
        new DateTimeZone('Asia/Ho_Chi_Minh')
    );

    return $date->format('d/m/Y H:i');
};

$csrfToken = $_SESSION['csrf_token'] ?? '';

$emailTotal = (int) $selectionStats['total'];
$emailSent = (int) $selectionStats['email_sent'];

$emailProgress = $emailTotal > 0
    ? round($emailSent / $emailTotal * 100)
    : 0;

?>

<main class="applications-page-bg provider-applications-page">

    <!-- Tiêu đề -->
    <section class="applications-page-hero">
        <div class="container">

            <a href="/provider"
                class="text-decoration-none text-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Quay lại
            </a>

            <h1 class="h4 fw-bold mt-3 mb-2">
                QUẢN LÝ HỒ SƠ ỨNG TUYỂN
            </h1>

            <p class="text-muted mb-0">
                Xét chọn sinh viên và công bố kết quả học bổng.
            </p>

        </div>
    </section>

    <section class="applications-page-content provider-dashboard">
        <div class="container">

            <div class="provider-card">

                <!-- Điều hướng -->
                <?php
                $activeTab = 'publish';
                require __DIR__ . '/tabs.php';
                ?>

                <!-- Thông báo -->
                <?php if (!empty($success)): ?>

                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= $e($success) ?>
                    </div>

                <?php endif; ?>

                <?php if (!empty($error)): ?>

                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?= $e($error) ?>
                    </div>

                <?php endif; ?>

                <!-- Tiêu đề kết quả -->
                <div class="result-section-heading mb-3">

                    <div class="result-heading-icon">
                        <i class="bi bi-mortarboard"></i>
                    </div>

                    <div>

                        <h3 class="h6 fw-bold mb-1">
                            Công bố kết quả theo học bổng
                        </h3>

                        <p class="text-muted small mb-0">
                            Chọn học bổng để xét chọn và gửi email kết quả.
                        </p>

                    </div>

                </div>

                <!-- Chọn học bổng -->
                <form method="GET"
                    action="/provider/applications/publish"
                    class="mb-4">

                    <div class="row g-3 align-items-end">

                        <div class="col-12 col-md-7 col-lg-5">

                            <label for="resultScholarship"
                                class="form-label fw-semibold">

                                Chọn học bổng

                            </label>

                            <select
                                name="scholarship_id"
                                id="resultScholarship"
                                class="form-select"
                                onchange="this.form.submit()">

                                <option value="">
                                    -- Chọn học bổng --
                                </option>

                                <?php foreach ($scholarships as $scholarship): ?>

                                    <option
                                        value="<?= (int) $scholarship['scholarship_id'] ?>"
                                        <?= (int) $scholarship['scholarship_id'] === $selectedId
                                            ? 'selected'
                                            : '' ?>>

                                        <?= $e($scholarship['scholarship_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <noscript>
                                <button type="submit"
                                    class="btn btn-provider mt-2">
                                    Xem kết quả
                                </button>
                            </noscript>

                        </div>

                        

                </form>

                <?php if (!$selectedScholarship): ?>

                    <!-- Chưa chọn học bổng -->
                    <div class="result-empty-state">

                        <div class="result-empty-icon">
                            <i class="bi bi-trophy"></i>
                        </div>

                        <h5 class="h6 fw-bold mt-3 mb-2">
                            Chưa chọn học bổng
                        </h5>

                        <p class="text-muted mb-0">
                            Vui lòng chọn học bổng để xem kết quả.
                        </p>

                    </div>

                <?php else: ?>

                    <!-- Thống kê hồ sơ -->
                    <div class="row g-3 mb-4">

                        <?php

                        $summaryCards = [
                            ['Tổng hồ sơ', $stats['total']],
                            ['Chưa chấm', $stats['submitted']],
                            ['Đang chấm', $stats['under_review']],
                            ['Đã chấm', $stats['reviewed']]
                        ];

                        ?>

                        <?php foreach ($summaryCards as $card): ?>

                            <div class="col-6 col-lg-3">

                                <div class="result-stat-card">

                                    <div class="text-muted small">
                                        <?= $e($card[0]) ?>
                                    </div>

                                    <div class="result-stat-number">
                                        <?= (int) $card[1] ?>
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <!-- =================================================
                         KHU VỰC XÉT CHỌN SINH VIÊN
                         ================================================= -->

                    <div class="selection-panel mb-4">

                        <div class="selection-panel-heading">

                            <div class="selection-heading-icon">
                                <i class="bi bi-person-check"></i>
                            </div>

                            <div>

                                <h5 class="h6 fw-bold mb-1">
                                    Xét chọn sinh viên
                                </h5>

                                <p class="text-muted small mb-0">
                                    Công bố kết quả vòng hồ sơ và gửi thư mời phỏng vấn.
                                </p>

                            </div>

                        </div>

                        <?php if ($isPublished): ?>

                            <!-- =============================
                                 ĐÃ CÔNG BỐ KẾT QUẢ
                                 ============================= -->

                            <div class="alert alert-success mt-3">

                                <i class="bi bi-check-circle me-2"></i>

                                Kết quả đã được công bố.
                                Danh sách xét chọn đã được khóa.

                            </div>

                            <div class="row g-3 mb-4">

                                <div class="col-6">

                                    <div class="selection-stat-box">

                                        <div class="small text-muted">
                                            Được mời phỏng vấn
                                        </div>

                                        <div class="selection-stat-value text-success"
                                            id="publishedPassed">

                                            <?= (int) $selectionStats['passed'] ?>

                                        </div>

                                    </div>

                                </div>

                                <div class="col-6">

                                    <div class="selection-stat-box">

                                        <div class="small text-muted">
                                            Không được chọn
                                        </div>

                                        <div class="selection-stat-value text-danger"
                                            id="publishedFailed">

                                            <?= (int) $selectionStats['failed'] ?>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            <!-- Thông tin công bố -->
                            <div class="selection-interview-info mb-4">

                                <h6 class="fw-bold mb-3">

                                    <i class="bi bi-calendar-event me-2"></i>
                                    Thông tin phỏng vấn

                                </h6>

                                <div class="row g-3">

                                    <div class="col-md-6">

                                        <div class="small text-muted mb-1">
                                            Ngày công bố kết quả
                                        </div>

                                        <div class="fw-semibold">

                                            <?= $e($formatDateTime(
                                                $selectedScholarship['results_published_at']
                                            )) ?>

                                        </div>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="small text-muted mb-1">
                                            Thời gian phỏng vấn
                                        </div>

                                        <div class="fw-semibold">

                                            <?= $e($formatDateTime(
                                                $selectedScholarship['interview_at']
                                            )) ?>

                                        </div>

                                    </div>

                                    <div class="col-12">

                                        <div class="small text-muted mb-1">
                                            Địa điểm/Hình thức
                                        </div>

                                        <div class="fw-semibold">

                                            <?= nl2br($e(
                                                $selectedScholarship['interview_location']
                                            )) ?>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            <!-- Tiến độ gửi email -->
                            <div class="selection-mail-section">

                                <div class="d-flex justify-content-between align-items-center mb-3">

                                    <h6 class="fw-bold mb-0">

                                        <i class="bi bi-envelope me-2"></i>
                                        Tiến độ gửi email

                                    </h6>

                                    <span class="small fw-semibold"
                                        id="emailProgressText">

                                        <?= $emailSent ?>/<?= $emailTotal ?>

                                    </span>

                                </div>

                                <div class="progress selection-progress mb-3"
                                    role="progressbar"
                                    aria-label="Tiến độ gửi email"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="<?= $emailProgress ?>"
                                    id="emailProgressTrack">

                                    <div class="progress-bar"
                                        id="emailProgressBar"
                                        style="width:<?= $emailProgress ?>%">

                                    </div>

                                </div>

                                <div class="row g-3 mb-3">

                                    <?php

                                    $mailCards = [
                                        [
                                            'Đã gửi',
                                            'email_sent',
                                            'emailSent',
                                            'text-success'
                                        ],
                                        [
                                            'Chưa gửi',
                                            'email_pending',
                                            'emailPending',
                                            'text-secondary'
                                        ],
                                        [
                                            'Đang gửi',
                                            'email_sending',
                                            'emailSending',
                                            'text-primary'
                                        ],
                                        [
                                            'Gửi lỗi',
                                            'email_failed',
                                            'emailFailed',
                                            'text-danger'
                                        ]
                                    ];

                                    ?>

                                    <?php foreach ($mailCards as $mailCard): ?>

                                        <div class="col-6 col-lg-3">

                                            <div class="selection-stat-box">

                                                <div class="text-muted small">
                                                    <?= $e($mailCard[0]) ?>
                                                </div>

                                                <div
                                                    class="selection-stat-value <?= $e($mailCard[3]) ?>"
                                                    id="<?= $e($mailCard[2]) ?>">

                                                    <?= (int) $selectionStats[$mailCard[1]] ?>

                                                </div>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                                <div
                                    id="emailStatusMessage"
                                    class="alert d-none"
                                    role="status"
                                    aria-live="polite">
                                </div>

                                <?php if ($selectionStats['email_sending'] > 0): ?>

                                    <div class="alert alert-warning small">

                                        Có email đang xử lý hoặc bị gián đoạn.
                                        Vui lòng kiểm tra trước khi gửi lại
                                        để tránh gửi trùng.

                                    </div>

                                <?php endif; ?>

                                <div class="d-flex flex-wrap justify-content-end gap-2">

                                    <button
                                        type="button"
                                        id="retryEmailsBtn"
                                        class="btn btn-outline-provider"
                                        <?= $selectionStats['email_failed'] <= 0
                                            ? 'disabled'
                                            : '' ?>>

                                        <i class="bi bi-arrow-clockwise me-1"></i>
                                        Gửi lại email lỗi

                                    </button>

                                    <button
                                        type="button"
                                        id="sendEmailsBtn"
                                        class="btn btn-provider"
                                        <?= $selectionStats['email_pending'] <= 0
                                            ? 'disabled'
                                            : '' ?>>

                                        <i class="bi bi-envelope-paper me-1"></i>

                                        <?= $emailSent > 0
                                            ? 'Tiếp tục gửi email'
                                            : 'Gửi email kết quả' ?>

                                    </button>

                                </div>

                                <p class="text-muted small mt-3 mb-0">

                                    Vui lòng giữ trang này mở trong
                                    quá trình gửi email. Nếu đóng trang,
                                    bạn có thể quay lại để gửi tiếp
                                    những email chưa được xử lý.

                                </p>

                            </div>

                        <?php elseif (!$canPublish): ?>

                            <!-- =============================
                                 CHƯA ĐỦ ĐIỀU KIỆN
                                 ============================= -->

                            <div class="selection-conditions mt-3">

                                <div class="selection-condition-item">

                                    <?php if ($isExpired): ?>

                                        <i class="bi bi-check-circle-fill text-success"></i>

                                        <span>
                                            Đã kết thúc thời gian nhận hồ sơ.
                                        </span>

                                    <?php else: ?>

                                        <i class="bi bi-clock text-warning"></i>

                                        <span>

                                            Học bổng chưa kết thúc hạn nộp hồ sơ.

                                            <strong>
                                                <?= $e(date(
                                                    'd/m/Y',
                                                    strtotime($selectedScholarship['end_date'])
                                                )) ?>
                                            </strong>

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <div class="selection-condition-item">

                                    <?php if (
                                        $total > 0 &&
                                        $total === (int) $stats['reviewed'] &&
                                        count($results) === $total
                                    ): ?>

                                        <i class="bi bi-check-circle-fill text-success"></i>

                                        <span>
                                            Đã hoàn tất chấm điểm toàn bộ hồ sơ.
                                        </span>

                                    <?php else: ?>

                                        <i class="bi bi-exclamation-circle text-warning"></i>

                                        <span>

                                            <?php if ($total === 0): ?>

                                                Chưa có hồ sơ ứng tuyển.

                                            <?php elseif ($unfinished > 0): ?>

                                                Còn <?= $unfinished ?>
                                                hồ sơ chưa hoàn tất chấm điểm.

                                            <?php else: ?>

                                                Một số hồ sơ chưa đầy đủ dữ liệu điểm.

                                            <?php endif; ?>

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <?php if (
                                    $selectedScholarship['status'] !== 'Published'
                                ): ?>

                                    <div class="selection-condition-item">

                                        <i class="bi bi-exclamation-circle text-warning"></i>

                                        <span>
                                            Học bổng chưa ở trạng thái được duyệt.
                                        </span>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="alert alert-warning mt-3 mb-0 small">

                                <i class="bi bi-lock me-1"></i>

                                Chỉ được công bố kết quả khi học bổng
                                đã hết hạn nộp và tất cả hồ sơ
                                đã hoàn tất chấm điểm.

                            </div>

                        <?php else: ?>

                            <!-- =============================
                                 ĐỦ ĐIỀU KIỆN XÉT CHỌN
                                 ============================= -->

                            <div class="selection-conditions mt-3 mb-4">

                                <div class="selection-condition-item">

                                    <i class="bi bi-check-circle-fill text-success"></i>

                                    Đã kết thúc thời gian nhận hồ sơ.

                                </div>

                                <div class="selection-condition-item">

                                    <i class="bi bi-check-circle-fill text-success"></i>

                                    Đã hoàn tất chấm điểm
                                    <?= $total ?>/<?= $total ?> hồ sơ.

                                </div>

                            </div>

                            <form
                                method="POST"
                                id="selectionForm"
                                action="/provider/applications/results/publish">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= $e($csrfToken) ?>">

                                <input
                                    type="hidden"
                                    name="scholarship_id"
                                    value="<?= $selectedId ?>">

                                <!-- Chọn số lượng -->
                                <div class="row g-3 mb-3">

                                    <div class="col-12 col-md-6">

                                        <label
                                            for="selectedCount"
                                            class="form-label fw-semibold">

                                            Số lượng sinh viên được chọn

                                            <span class="text-danger">*</span>

                                        </label>

                                        <input
                                            type="number"
                                            name="selected_count"
                                            id="selectedCount"
                                            class="form-control"
                                            min="1"
                                            max="<?= $total ?>"
                                            step="1"
                                            placeholder="Nhập số lượng"
                                            required>

                                        <div class="form-text">

                                            Từ 1 đến <?= $total ?> sinh viên,
                                            theo thứ hạng từ cao xuống thấp.

                                        </div>

                                    </div>

                                </div>

                                <!-- Xem trước số lượng -->
                                <div class="row g-3 mb-4">

                                    <div class="col-6">

                                        <div class="selection-stat-box">

                                            <div class="small text-muted">
                                                Được mời phỏng vấn
                                            </div>

                                            <div
                                                class="selection-stat-value text-success"
                                                id="previewPassedCount">
                                                —
                                            </div>

                                        </div>

                                    </div>

                                    <div class="col-6">

                                        <div class="selection-stat-box">

                                            <div class="small text-muted">
                                                Không được chọn
                                            </div>

                                            <div
                                                class="selection-stat-value text-danger"
                                                id="previewFailedCount">
                                                —
                                            </div>

                                        </div>

                                    </div>

                                </div>

                                <!-- Xử lý đồng hạng -->
                                <div
                                    id="tieSelectionPanel"
                                    class="alert alert-warning d-none">

                                    <h6 class="fw-bold">

                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        Sinh viên đồng điểm

                                    </h6>

                                    <p
                                        id="tieSelectionMessage"
                                        class="small mb-3">
                                    </p>

                                    <div id="tieSelectionList"></div>

                                    <div
                                        id="tieSelectionCounter"
                                        class="small fw-semibold mt-2">
                                    </div>

                                </div>

                                <hr>

                                <!-- Lịch phỏng vấn -->
                                <h6 class="fw-bold mb-3">

                                    <i class="bi bi-calendar-event me-2"></i>
                                    Thông tin phỏng vấn

                                </h6>

                                <div class="row g-3">

                                    <div class="col-md-6">

                                        <label class="form-label fw-semibold">
                                            Ngày phỏng vấn dự kiến
                                        </label>

                                        <input
                                            type="text"
                                            class="form-control"
                                            value="<?= $e($interviewDate ?? '') ?>"
                                            readonly>

                                        <div class="form-text">
                                            Sau ngày công bố kết quả 7 ngày.
                                        </div>

                                    </div>

                                    <div class="col-md-6">

                                        <label
                                            for="interviewTime"
                                            class="form-label fw-semibold">

                                            Giờ phỏng vấn
                                            <span class="text-danger">*</span>

                                        </label>

                                        <input
                                            type="time"
                                            name="interview_time"
                                            id="interviewTime"
                                            class="form-control"
                                            required>

                                    </div>

                                    <div class="col-12">

                                        <label
                                            for="interviewLocation"
                                            class="form-label fw-semibold">

                                            Địa điểm hoặc hình thức phỏng vấn

                                            <span class="text-danger">*</span>

                                        </label>

                                        <textarea
                                            name="interview_location"
                                            id="interviewLocation"
                                            class="form-control"
                                            rows="3"
                                            maxlength="500"
                                            placeholder="Nhập địa chỉ hoặc đường dẫn phỏng vấn trực tuyến..."
                                            required></textarea>

                                    </div>

                                </div>

                                <div class="d-flex justify-content-end mt-4">

                                    <button
                                        type="button"
                                        id="previewPublishBtn"
                                        class="btn btn-provider"
                                        disabled>

                                        <i class="bi bi-megaphone me-1"></i>
                                        Công bố kết quả

                                    </button>

                                </div>

                                <noscript>

                                    <div class="alert alert-warning mt-3">

                                        Vui lòng bật JavaScript để
                                        sử dụng chức năng xét chọn.

                                    </div>

                                </noscript>

                            </form>

                        <?php endif; ?>

                    </div>

                    <!-- =================================================
                         BẢNG XẾP HẠNG
                         ================================================= -->

                    <?php if ($unfinished > 0): ?>

                        <div class="alert alert-warning">

                            <i class="bi bi-info-circle me-2"></i>

                            Còn <?= $unfinished ?>
                            hồ sơ chưa hoàn tất chấm điểm.
                            Bảng xếp hạng hiện tại chỉ mang tính tạm thời.

                        </div>

                    <?php endif; ?>

                    <?php if (count($results) < $stats['reviewed']): ?>

                        <div class="alert alert-warning">

                            Một số hồ sơ đã chấm chưa có đầy đủ
                            dữ liệu điểm.

                        </div>

                    <?php endif; ?>

                    <h5 class="fw-bold mb-3">

                        <?= $e($selectedScholarship['scholarship_name']) ?>

                    </h5>

                    <?php if (empty($results)): ?>

                        <div class="text-center py-5">

                            <i class="bi bi-clipboard-data fs-1"></i>

                            <p class="text-muted mt-3 mb-0">
                                Chưa có kết quả chấm điểm đầy đủ.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="table-responsive">

                            <table class="table align-middle
                                          provider-scholarship-table
                                          application-results-table">

                                <thead>

                                    <tr>

                                        <th>Thứ hạng</th>
                                        <th>Sinh viên</th>
                                        <th>GPA</th>
                                        <th>Điểm chính</th>
                                        <th>Điểm cộng</th>
                                        <th>Tổng điểm</th>

                                        <?php if ($canPublish || $isPublished): ?>

                                            <th>Kết quả xét chọn</th>

                                        <?php endif; ?>

                                        <?php if ($isPublished): ?>

                                            <th>Email</th>

                                        <?php endif; ?>

                                        <th>Thao tác</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($results as $result): ?>

                                        <?php

                                        $applicationId =
                                            (int) $result['application_id'];

                                        $mainScore =
                                            (float) $result['main_score'];

                                        $bonusScore =
                                            (float) $result['bonus_score'];

                                        $rawTotal =
                                            (float) $result['raw_total_score'];

                                        $totalScore =
                                            (float) $result['total_score'];

                                        $rank =
                                            (int) $result['rank'];

                                        $selectionStatus =
                                            $result['selection_status']
                                            ?? 'Pending';

                                        $emailStatus =
                                            $result['result_email_status']
                                            ?? 'Pending';

                                        [$emailText, $emailColor] =
                                            match ($emailStatus) {
                                                'Sent' => [
                                                    'Đã gửi',
                                                    'success'
                                                ],
                                                'Sending' => [
                                                    'Đang gửi',
                                                    'primary'
                                                ],
                                                'Failed' => [
                                                    'Gửi lỗi',
                                                    'danger'
                                                ],
                                                default => [
                                                    'Chưa gửi',
                                                    'secondary'
                                                ]
                                            };

                                        ?>

                                        <tr
                                            class="selection-result-row"
                                            data-application-id="<?= $applicationId ?>"
                                            data-raw-score="<?= $e(number_format(
                                                                $rawTotal,
                                                                2,
                                                                '.',
                                                                ''
                                                            )) ?>">

                                            <!-- Thứ hạng -->
                                            <td class="fw-bold">

                                                <?= $rank ?>

                                            </td>

                                            <!-- Sinh viên -->
                                            <td>

                                                <div class="fw-semibold student-result-name">

                                                    <?= $e($result['student_name']) ?>

                                                </div>

                                                <div class="small text-muted student-result-code">

                                                    <?= $e($result['student_code']) ?>

                                                </div>

                                                <div class="small text-muted">

                                                    <?= $e($result['student_school']) ?>

                                                </div>

                                            </td>

                                            <!-- GPA -->
                                            <td>

                                                <?= $e($result['student_gpa'] ?? '—') ?>

                                            </td>

                                            <!-- Điểm chính -->
                                            <td>

                                                <span class="result-score">

                                                    <?= number_format(
                                                        $mainScore,
                                                        2,
                                                        '.',
                                                        ''
                                                    ) ?>

                                                </span>

                                                <small class="text-muted">
                                                    /100
                                                </small>

                                            </td>

                                            <!-- Điểm cộng -->
                                            <td class="fw-semibold">

                                                +<?= number_format(
                                                        $bonusScore,
                                                        2,
                                                        '.',
                                                        ''
                                                    ) ?>

                                            </td>

                                            <!-- Tổng điểm -->
                                            <td>

                                                <span class="result-total-score">

                                                    <?= number_format(
                                                        $totalScore,
                                                        2,
                                                        '.',
                                                        ''
                                                    ) ?>

                                                </span>

                                                <?php if ($rawTotal > 100): ?>

                                                    <div class="small text-muted">

                                                        Trước giới hạn:
                                                        <?= number_format(
                                                            $rawTotal,
                                                            2,
                                                            '.',
                                                            ''
                                                        ) ?>

                                                    </div>

                                                <?php endif; ?>

                                            </td>

                                            <!-- Kết quả xét chọn -->
                                            <?php if ($canPublish || $isPublished): ?>

                                                <td>

                                                    <?php if ($isPublished): ?>

                                                        <?php if ($selectionStatus === 'Passed'): ?>

                                                            <span class="badge text-bg-success">
                                                                Được chọn
                                                            </span>

                                                        <?php elseif ($selectionStatus === 'Failed'): ?>

                                                            <span class="badge text-bg-secondary">
                                                                Không được chọn
                                                            </span>

                                                        <?php else: ?>

                                                            <span class="badge text-bg-warning">
                                                                Chưa xác định
                                                            </span>

                                                        <?php endif; ?>

                                                    <?php else: ?>

                                                        <span
                                                            class="badge text-bg-secondary selection-preview-status">

                                                            Chưa xét chọn

                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                            <?php endif; ?>

                                            <!-- Trạng thái email -->
                                            <?php if ($isPublished): ?>

                                                <td>

                                                    <span class="badge text-bg-<?= $emailColor ?>">

                                                        <?= $e($emailText) ?>

                                                    </span>

                                                </td>

                                            <?php endif; ?>

                                            <!-- Chi tiết -->
                                            <td>

                                                <a
                                                    href="/provider/applications/<?= $applicationId ?>"
                                                    class="provider-view-link">

                                                    <i class="bi bi-eye"></i>
                                                    Chi tiết

                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <p class="small text-muted mt-3 mb-0">

                            <i class="bi bi-info-circle me-1"></i>

                            Tổng điểm được giới hạn tối đa 100 điểm.
                            Thứ hạng được xác định theo tổng điểm
                            trước khi giới hạn.
                            Các hồ sơ có tổng điểm thực tế bằng nhau
                            sẽ có cùng thứ hạng.

                        </p>

                        <?php if ($canPublish): ?>

                            <p class="small text-muted mt-2 mb-0">

                                Kết quả xét chọn trên bảng chỉ là
                                bản xem trước cho đến khi Provider
                                xác nhận công bố.

                            </p>

                        <?php endif; ?>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </div>
    </section>

</main>

<?php if ($canPublish && !$isPublished): ?>

    <!-- Modal xác nhận công bố -->
    <div
        class="modal fade"
        id="publishSelectionModal"
        tabindex="-1"
        aria-labelledby="publishSelectionTitle"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5
                        class="modal-title"
                        id="publishSelectionTitle">

                        Xác nhận công bố kết quả

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Đóng">
                    </button>

                </div>

                <div class="modal-body">

                    <p>
                        Bạn có chắc chắn muốn công bố
                        kết quả xét chọn học bổng này không?
                    </p>

                    <div class="selection-confirm-box">

                        <p>

                            Sinh viên được mời phỏng vấn:

                            <strong
                                class="text-success"
                                id="confirmPassedCount">
                            </strong>

                        </p>

                        <p>

                            Sinh viên không được chọn:

                            <strong
                                class="text-danger"
                                id="confirmFailedCount">
                            </strong>

                        </p>

                        <p>

                            Ngày phỏng vấn dự kiến:

                            <strong>
                                <?= $e($interviewDate ?? '') ?>
                            </strong>

                        </p>

                        <p>

                            Giờ phỏng vấn:

                            <strong id="confirmInterviewTime"></strong>

                        </p>

                        <p class="mb-0">

                            Địa điểm:

                            <strong id="confirmInterviewLocation"></strong>

                        </p>

                    </div>

                    <div class="alert alert-warning small mt-3 mb-0">

                        Sau khi công bố, danh sách xét chọn
                        sẽ được khóa và không thể thay đổi.

                        Email chỉ được gửi sau khi bạn
                        nhấn nút Gửi email kết quả.

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-outline-provider"
                        data-bs-dismiss="modal">

                        Kiểm tra lại

                    </button>

                    <button
                        type="button"
                        class="btn btn-provider"
                        id="confirmPublishBtn">

                        Xác nhận công bố

                    </button>

                </div>

            </div>

        </div>

    </div>

<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // ==========================================
        // XEM TRƯỚC KẾT QUẢ XÉT CHỌN
        // ==========================================

        const selectionForm =
            document.getElementById('selectionForm');

        if (selectionForm) {

            const countInput =
                document.getElementById('selectedCount');

            const timeInput =
                document.getElementById('interviewTime');

            const locationInput =
                document.getElementById('interviewLocation');

            const previewPassed =
                document.getElementById('previewPassedCount');

            const previewFailed =
                document.getElementById('previewFailedCount');

            const publishButton =
                document.getElementById('previewPublishBtn');

            const confirmButton =
                document.getElementById('confirmPublishBtn');

            const tiePanel =
                document.getElementById('tieSelectionPanel');

            const tieList =
                document.getElementById('tieSelectionList');

            const tieMessage =
                document.getElementById('tieSelectionMessage');

            const tieCounter =
                document.getElementById('tieSelectionCounter');

            const rows = Array.from(
                document.querySelectorAll('.selection-result-row')
            );

            const students = rows.map(row => ({
                id: Number(row.dataset.applicationId),

                score: Math.round(
                    Number(row.dataset.rawScore) * 100
                ),

                name: row.querySelector(
                    '.student-result-name'
                ).textContent.trim(),

                code: row.querySelector(
                    '.student-result-code'
                ).textContent.trim(),

                row: row
            }));

            let fixedPassedIds = new Set();

            let tiedStudents = [];

            let remainingSlots = 0;

            let validCount = false;

            let confirmed = false;

            let submitting = false;

            const modalElement =
                document.getElementById('publishSelectionModal');

            function setPreviewStatus(student, text, color) {

                const badge = student.row.querySelector(
                    '.selection-preview-status'
                );

                if (!badge) return;

                badge.className =
                    'badge selection-preview-status text-bg-' + color;

                badge.textContent = text;
            }

            function getTieCheckedIds() {

                return Array.from(
                    tieList.querySelectorAll(
                        'input[type="checkbox"]:checked'
                    )
                ).map(input => Number(input.value));
            }

            function updatePreview() {

                const checkedIds =
                    new Set(getTieCheckedIds());

                const passedIds =
                    new Set(fixedPassedIds);

                checkedIds.forEach(id => passedIds.add(id));

                const tieIds = new Set(
                    tiedStudents.map(student => student.id)
                );

                students.forEach(student => {

                    if (!validCount) {

                        setPreviewStatus(
                            student,
                            'Chưa xét chọn',
                            'secondary'
                        );

                    } else if (passedIds.has(student.id)) {

                        setPreviewStatus(
                            student,
                            'Dự kiến được chọn',
                            'success'
                        );

                    } else if (
                        tieIds.has(student.id) &&
                        checkedIds.size < remainingSlots
                    ) {

                        setPreviewStatus(
                            student,
                            'Chờ lựa chọn',
                            'warning'
                        );

                    } else {

                        setPreviewStatus(
                            student,
                            'Không được chọn',
                            'secondary'
                        );
                    }
                });

                const needTieSelection =
                    remainingSlots > 0;

                const tieValid = !needTieSelection ||
                    checkedIds.size === remainingSlots;

                if (needTieSelection) {

                    tieCounter.textContent =
                        'Đã chọn ' +
                        checkedIds.size +
                        '/' +
                        remainingSlots +
                        ' sinh viên.';

                    const checkboxes =
                        tieList.querySelectorAll(
                            'input[type="checkbox"]'
                        );

                    checkboxes.forEach(input => {

                        input.disabled = !input.checked &&
                            checkedIds.size >= remainingSlots;
                    });
                }

                if (validCount) {

                    previewPassed.textContent =
                        passedIds.size;

                    previewFailed.textContent =
                        students.length -
                        passedIds.size;

                } else {

                    previewPassed.textContent = '—';

                    previewFailed.textContent = '—';
                }

                publishButton.disabled = !validCount ||
                    !tieValid ||
                    !timeInput.value ||
                    !locationInput.value.trim() ||
                    !selectionForm.checkValidity();
            }

            function rebuildSelection() {

                const count = Number(countInput.value);

                validCount =
                    Number.isInteger(count) &&
                    count >= 1 &&
                    count <= students.length &&
                    countInput.checkValidity();

                fixedPassedIds = new Set();

                tiedStudents = [];

                remainingSlots = 0;

                tieList.replaceChildren();

                tiePanel.classList.add('d-none');

                if (!validCount) {

                    updatePreview();

                    return;
                }

                // Điểm thực tế của sinh viên tại vị trí Top
                const cutoffScore =
                    students[count - 1].score;

                const higherStudents =
                    students.filter(
                        student => student.score > cutoffScore
                    );

                const equalStudents =
                    students.filter(
                        student => student.score === cutoffScore
                    );

                higherStudents.forEach(student => {

                    fixedPassedIds.add(student.id);
                });

                const slots =
                    count - higherStudents.length;

                // Không có tranh chấp đồng hạng
                if (equalStudents.length === slots) {

                    equalStudents.forEach(student => {

                        fixedPassedIds.add(student.id);
                    });

                    updatePreview();

                    return;
                }

                // Có đồng hạng tại ranh giới Top
                tiedStudents = equalStudents;

                remainingSlots = slots;

                tiePanel.classList.remove('d-none');

                tieMessage.textContent =
                    'Có ' +
                    equalStudents.length +
                    ' sinh viên cùng đạt ' +
                    (cutoffScore / 100).toFixed(2) +
                    ' điểm trước giới hạn. Vui lòng chọn ' +
                    slots +
                    ' sinh viên trong nhóm này.';

                equalStudents.forEach(student => {

                    const wrapper =
                        document.createElement('div');

                    wrapper.className =
                        'form-check mb-2';

                    const input =
                        document.createElement('input');

                    input.type = 'checkbox';

                    input.name = 'tie_selected_ids[]';

                    input.value = student.id;

                    input.id =
                        'tieStudent' + student.id;

                    input.className =
                        'form-check-input';

                    const label =
                        document.createElement('label');

                    label.className =
                        'form-check-label';

                    label.htmlFor = input.id;

                    label.textContent =
                        student.name +
                        ' - ' +
                        student.code;

                    input.addEventListener(
                        'change',
                        updatePreview
                    );

                    wrapper.append(input, label);

                    tieList.appendChild(wrapper);
                });

                updatePreview();
            }

            countInput.addEventListener(
                'input',
                rebuildSelection
            );

            timeInput.addEventListener(
                'input',
                updatePreview
            );

            locationInput.addEventListener(
                'input',
                updatePreview
            );

            // Hiển thị modal xác nhận
            publishButton.addEventListener('click', function() {

                updatePreview();

                if (
                    publishButton.disabled ||
                    !selectionForm.reportValidity()
                ) {
                    return;
                }

                document.getElementById(
                    'confirmPassedCount'
                ).textContent = previewPassed.textContent;

                document.getElementById(
                    'confirmFailedCount'
                ).textContent = previewFailed.textContent;

                document.getElementById(
                    'confirmInterviewTime'
                ).textContent = timeInput.value;

                document.getElementById(
                    'confirmInterviewLocation'
                ).textContent = locationInput.value.trim();

                const modal =
                    bootstrap.Modal.getOrCreateInstance(
                        modalElement
                    );

                modal.show();
            });

            // Chỉ submit sau khi xác nhận
            confirmButton.addEventListener('click', function() {

                updatePreview();

                if (
                    publishButton.disabled ||
                    submitting ||
                    !selectionForm.reportValidity()
                ) {
                    return;
                }

                confirmed = true;

                selectionForm.requestSubmit();
            });

            selectionForm.addEventListener('submit', function(event) {

                if (!confirmed || submitting) {

                    event.preventDefault();

                    return;
                }

                submitting = true;

                confirmButton.disabled = true;

                publishButton.disabled = true;

                confirmButton.textContent =
                    'Đang công bố...';
            });

            rebuildSelection();
        }

        // ==========================================
        // GỬI EMAIL TỪNG LƯỢT
        // ==========================================

        const sendButton =
            document.getElementById('sendEmailsBtn');

        const retryButton =
            document.getElementById('retryEmailsBtn');

        const statusMessage =
            document.getElementById('emailStatusMessage');

        if (sendButton && retryButton && statusMessage) {

            const scholarshipId =
                <?= $selectedId ?>;

            const csrfToken =
                <?= json_encode(
                    $csrfToken,
                    JSON_HEX_TAG |
                        JSON_HEX_AMP |
                        JSON_HEX_APOS |
                        JSON_HEX_QUOT
                ) ?>;

            let running = false;

            let currentStats = <?= json_encode(
                                    $selectionStats,
                                    JSON_HEX_TAG |
                                        JSON_HEX_AMP |
                                        JSON_HEX_APOS |
                                        JSON_HEX_QUOT
                                ) ?>;

            function showMessage(message, type = 'info') {

                statusMessage.className =
                    'alert alert-' + type;

                statusMessage.textContent = message;
            }

            function updateButtons() {

                sendButton.disabled =
                    running ||
                    Number(currentStats.email_pending) <= 0;

                retryButton.disabled =
                    running ||
                    Number(currentStats.email_failed) <= 0;
            }

            function updateMailStatistics(stats) {

                currentStats = stats;

                document.getElementById(
                    'emailSent'
                ).textContent = stats.email_sent;

                document.getElementById(
                    'emailPending'
                ).textContent = stats.email_pending;

                document.getElementById(
                    'emailSending'
                ).textContent = stats.email_sending;

                document.getElementById(
                    'emailFailed'
                ).textContent = stats.email_failed;

                const total =
                    Number(stats.total);

                const sent =
                    Number(stats.email_sent);

                const percent = total > 0 ?
                    Math.round(sent / total * 100) :
                    0;

                document.getElementById(
                    'emailProgressText'
                ).textContent = sent + '/' + total;

                document.getElementById(
                    'emailProgressBar'
                ).style.width = percent + '%';

                document.getElementById(
                    'emailProgressTrack'
                ).setAttribute(
                    'aria-valuenow',
                    percent
                );

                updateButtons();
            }

            async function processEmails(mode) {

                if (running) return;

                const retry = mode === 'retry';

                const limit = Number(
                    retry ?
                    currentStats.email_failed :
                    currentStats.email_pending
                );

                if (limit <= 0) return;

                const accepted = window.confirm(
                    retry ?
                    'Bạn có muốn gửi lại các email bị lỗi không?' :
                    'Bạn có chắc chắn muốn gửi email kết quả cho các sinh viên chưa nhận thông báo không?'
                );

                if (!accepted) return;

                running = true;

                updateButtons();

                showMessage(
                    'Đang gửi email kết quả. Vui lòng giữ trang này mở.',
                    'info'
                );

                try {

                    // Giới hạn số lượt, không lặp vô hạn
                    for (let i = 0; i < limit; i++) {

                        const formData =
                            new URLSearchParams();

                        formData.set(
                            'scholarship_id',
                            String(scholarshipId)
                        );

                        formData.set(
                            'csrf_token',
                            csrfToken
                        );

                        formData.set(
                            'mode',
                            mode
                        );

                        const response = await fetch(
                            '/provider/applications/results/send-emails', {
                                method: 'POST',

                                credentials: 'same-origin',

                                headers: {
                                    'Accept': 'application/json'
                                },

                                body: formData
                            }
                        );

                        const contentType =
                            response.headers.get('content-type') || '';

                        if (!contentType.includes('application/json')) {

                            throw new Error(
                                'Phiên đăng nhập hoặc phản hồi máy chủ không hợp lệ. Vui lòng tải lại trang.'
                            );
                        }

                        const data =
                            await response.json();

                        if (!response.ok || !data.success) {

                            throw new Error(
                                data.message ||
                                'Không thể gửi email.'
                            );
                        }

                        updateMailStatistics(data.stats);

                        showMessage(
                            'Đã gửi ' +
                            data.stats.email_sent +
                            '/' +
                            data.stats.total +
                            ' email.',
                            'info'
                        );

                        // Email gửi lại vẫn thất bại:
                        // dừng để tránh gửi lặp
                        if (
                            retry &&
                            Number(data.failed) > 0
                        ) {

                            showMessage(
                                'Email gửi lại vẫn thất bại. Vui lòng kiểm tra cấu hình SMTP trước khi tiếp tục.',
                                'warning'
                            );

                            return;
                        }

                        // Request khác đang xử lý
                        if (
                            Number(data.processed) === 0
                        ) {

                            showMessage(
                                'Không có email mới được xử lý. Vui lòng kiểm tra tiến độ hoặc tải lại trang.',
                                'warning'
                            );

                            return;
                        }

                        if (!data.has_more) {
                            break;
                        }

                        // Khoảng nghỉ ngắn giữa các lượt
                        await new Promise(resolve => {
                            setTimeout(resolve, 300);
                        });
                    }

                    if (
                        Number(currentStats.email_pending) === 0 &&
                        Number(currentStats.email_failed) === 0 &&
                        Number(currentStats.email_sending) === 0
                    ) {

                        showMessage(
                            'Đã gửi toàn bộ email kết quả thành công.',
                            'success'
                        );

                    } else {

                        showMessage(
                            'Đã kết thúc lượt gửi. Vui lòng kiểm tra các email chưa gửi hoặc gửi lỗi.',
                            'warning'
                        );
                    }

                } catch (error) {

                    showMessage(
                        error.message ||
                        'Quá trình gửi email bị gián đoạn.',
                        'danger'
                    );

                } finally {

                    running = false;

                    updateButtons();

                    // Tải lại để đồng bộ trạng thái từng sinh viên
                    if (
                        Number(currentStats.email_pending) === 0 &&
                        Number(currentStats.email_failed) === 0 &&
                        Number(currentStats.email_sending) === 0
                    ) {

                        window.location.reload();
                    }
                }
            }

            sendButton.addEventListener(
                'click',
                () => processEmails('pending')
            );

            retryButton.addEventListener(
                'click',
                () => processEmails('retry')
            );

            // Cảnh báo nếu rời trang khi đang gửi
            window.addEventListener(
                'beforeunload',
                function(event) {

                    if (running) {

                        event.preventDefault();

                        event.returnValue = '';
                    }
                }
            );

            updateButtons();
        }

    });
</script>