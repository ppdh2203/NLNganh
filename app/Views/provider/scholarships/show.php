<?php

declare(strict_types=1);

/** @var array $scholarship */
/** @var array|false $requirements */
/** @var array $documents */

$e = static fn($value): string =>
htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$statusInfo = match ($scholarship['status']) {
    'Pending' => ['Chờ duyệt', 'warning'],
    'Published' => ['Đã đăng', 'success'],
    'Rejected' => ['Đã từ chối', 'danger'],
    default => ['Không xác định', 'secondary']
};

[$statusText, $statusColor] = $statusInfo;

$formatDate = static fn($value): string =>
!empty($value) ? date('d/m/Y', strtotime($value)) : '—';
$criteria = $criteria ?? [];

// Phân loại tiêu chí chính và tiêu chí điểm cộng
$mainCriteria = array_filter(
    $criteria,
    static fn($item): bool => (int) $item['is_bonus'] === 0
);

$bonusCriteria = array_filter(
    $criteria,
    static fn($item): bool => (int) $item['is_bonus'] === 1
);

// Tính tổng trọng số và điểm cộng
$mainWeightTotal = array_sum(
    array_column($mainCriteria, 'weight')
);

$bonusWeightTotal = array_sum(
    array_column($bonusCriteria, 'weight')
);

// Định dạng điểm, loại bỏ số 0 thập phân dư thừa
$formatScore = static fn($value): string =>
rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
?>

<main class="applications-page-bg provider-scholarship-detail-page">

    <!-- Dải tiêu đề -->
    <section class="applications-page-hero">
        <div class="container">

            <a href="/provider/scholarships"
                class="text-decoration-none text-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Quay lại
            </a>

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3 mt-3">

                <h1 class="h4 fw-bold mb-0">
                    <?= $e($scholarship['scholarship_name']) ?>
                </h1>

                <span class="badge text-bg-<?= $statusColor ?>">
                    <?= $e($statusText) ?>
                </span>

            </div>

        </div>
    </section>

    <!-- Nội dung trang -->
    <section class="applications-page-content provider-dashboard">
        <div class="container">
            <div class="provider-card mb-4">
                <h3 class="h6 fw-bold mb-4">
                    <i class="bi bi-mortarboard me-2"></i>
                    Thông tin học bổng
                </h3>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="text-muted small mb-1">
                            Giá trị học bổng
                        </div>
                        <div class="fw-semibold">
                            <?= number_format(
                                (float) $scholarship['amount'],
                                0,
                                ',',
                                '.'
                            ) ?> đ
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small mb-1">
                            Ngày bắt đầu
                        </div>
                        <div class="fw-semibold">
                            <?= $e($formatDate($scholarship['start_date'])) ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small mb-1">
                            Hạn nộp hồ sơ
                        </div>
                        <div class="fw-semibold">
                            <?= $e($formatDate($scholarship['end_date'])) ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="text-muted small mb-2">
                            Mô tả học bổng
                        </div>
                        <div style="white-space:pre-line;"><?= $e($scholarship['description']) ?></div>
                    </div>
                </div>
            </div>



            <!-- Lý do từ chối học bổng -->
            <!-- Tiêu chí chấm điểm -->
            <div class="provider-card mb-4">

                <h3 class="h6 fw-bold mb-4">
                    <i class="bi bi-list-check me-2"></i>
                    Tiêu chí chấm điểm
                </h3>

                <?php if (empty($criteria)): ?>

                    <div class="alert alert-light border mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Học bổng này chưa được thiết lập tiêu chí chấm điểm.
                    </div>

                <?php else: ?>

                    <!-- Tiêu chí chính -->
                    <h4 class="h6 fw-semibold mb-3">
                        Tiêu chí chính
                    </h4>

                    <?php if (empty($mainCriteria)): ?>

                        <p class="text-muted small">
                            Chưa có tiêu chí chính.
                        </p>

                    <?php else: ?>

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Tiêu chí</th>
                                        <th>Giấy tờ minh chứng</th>
                                        <th class="text-center">Điểm tối đa</th>
                                        <th class="text-center">Trọng số</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($mainCriteria as $criterion): ?>

                                        <tr>
                                            <td class="fw-semibold">
                                                <?= $e($criterion['criteria_name']) ?>

                                                <?php if (($criterion['criteria_code'] ?? '') === 'GPA'): ?>
                                                    <div class="text-muted small fw-normal">
                                                        Tự động tính điểm
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?= $e(
                                                    $criterion['document_name']
                                                        ?? (
                                                            ($criterion['criteria_code'] ?? '') === 'GPA'
                                                            ? 'GPA trong hồ sơ ứng tuyển'
                                                            : '—'
                                                        )
                                                ) ?>
                                            </td>

                                            <td class="text-center">
                                                <?= $formatScore($criterion['max_score']) ?>
                                            </td>

                                            <td class="text-center fw-semibold">
                                                <?= $formatScore($criterion['weight']) ?>%
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center
                    bg-light rounded-3 p-3 mb-4">

                        <span class="fw-semibold">
                            Tổng trọng số tiêu chí chính
                        </span>

                        <span class="fw-bold <?= abs($mainWeightTotal - 100) < 0.00001
                                                    ? 'text-success'
                                                    : 'text-danger' ?>">

                            <?= $formatScore($mainWeightTotal) ?>/100%

                        </span>

                    </div>

                    <!-- Tiêu chí điểm cộng -->
                    <h4 class="h6 fw-semibold mb-3">
                        Tiêu chí điểm cộng
                    </h4>

                    <?php if (empty($bonusCriteria)): ?>

                        <p class="text-muted small">
                            Học bổng này không có tiêu chí điểm cộng.
                        </p>

                    <?php else: ?>

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Tiêu chí</th>
                                        <th>Giấy tờ minh chứng</th>
                                        <th class="text-center">Điểm tối đa</th>
                                        <th class="text-center">Điểm cộng tối đa</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($bonusCriteria as $criterion): ?>

                                        <tr>
                                            <td class="fw-semibold">
                                                <?= $e($criterion['criteria_name']) ?>
                                            </td>

                                            <td>
                                                <?= $e($criterion['document_name'] ?? '—') ?>
                                            </td>

                                            <td class="text-center">
                                                <?= $formatScore($criterion['max_score']) ?>
                                            </td>

                                            <td class="text-center fw-semibold text-success">
                                                +<?= $formatScore($criterion['weight']) ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center
                    bg-light rounded-3 p-3">

                        <span class="fw-semibold">
                            Tổng điểm cộng tối đa
                        </span>

                        <span class="fw-bold text-success">
                            +<?= $formatScore($bonusWeightTotal) ?> điểm
                        </span>

                    </div>

                    <?php if (!empty($bonusCriteria)): ?>

                        <div class="text-muted small mt-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Sinh viên không có minh chứng không bắt buộc
                            sẽ không được cộng điểm nhưng không bị trừ điểm chính.
                        </div>

                    <?php endif; ?>

                <?php endif; ?>

            </div>
            <?php if ($scholarship['status'] === 'Rejected'): ?>
                <div class="alert alert-danger mb-4"
                    role="alert">

                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-exclamation-circle-fill fs-5"></i>
                        <h3 class="h6 fw-bold mb-0">
                            Lý do từ chối học bổng
                        </h3>
                    </div>

                    <div style="white-space: pre-line;">
                        <?= $e(
                            $scholarship['rejection_reason']
                                ?: 'Admin chưa cung cấp lý do từ chối.'
                        ) ?>
                    </div>

                </div>
            <?php endif; ?>

            <!-- Điều kiện ứng tuyển -->
            <div class="provider-card mb-4">
                <h3 class="h6 fw-bold mb-4">
                    <i class="bi bi-clipboard-check me-2"></i>
                    Điều kiện ứng tuyển
                </h3>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="text-muted small mb-1">GPA tối thiểu</div>
                        <div class="fw-semibold">
                            <?= $e($requirements['required_gpa'] ?? 'Không yêu cầu') ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small mb-1">Năm học</div>
                        <div class="fw-semibold">
                            <?= $e($requirements['required_year'] ?? null ?: 'Không yêu cầu') ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small mb-1">Ngành học</div>
                        <div class="fw-semibold">
                            <?= $e($requirements['required_major'] ?? null ?: 'Không yêu cầu') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Giấy tờ yêu cầu -->
            <div class="provider-card mb-4">
                <h3 class="h6 fw-bold mb-4">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    Giấy tờ yêu cầu
                </h3>

                <?php if (empty($documents)): ?>
                    <p class="text-muted mb-0">
                        Học bổng này không yêu cầu giấy tờ bổ sung.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Tên giấy tờ</th>
                                    <th>Mô tả</th>
                                    <th>Yêu cầu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $document): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?= $e($document['document_name']) ?>
                                        </td>
                                        <td>
                                            <?= $e($document['description'] ?: '—') ?>
                                        </td>
                                        <td>
                                            <?php if ($document['is_required']): ?>
                                                <span class="badge text-bg-danger">
                                                    Bắt buộc
                                                </span>
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">
                                                    Không bắt buộc
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (in_array($scholarship['status'], ['Pending', 'Rejected'], true)): ?>
                <div class="d-flex justify-content-end mt-3 mb-4">
                    <a href="/provider/scholarships/<?= (int) $scholarship['scholarship_id'] ?>/edit"
                        class="btn btn-provider px-4 py-2">
                        <i class="bi bi-pencil-square me-2"></i>
                        Chỉnh sửa học bổng
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </section>

</main>