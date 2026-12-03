<?php

declare(strict_types=1);

/** @var array $application */
/** @var array $documents */

$e = static fn($value): string =>
htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$formatDate = static fn($value): string =>
!empty($value)
    ? date('d/m/Y', strtotime($value))
    : '—';

[$statusText, $statusColor] = match ($application['status']) {
    'Submitted' => ['Chưa chấm', 'primary'],
    'Under Review' => ['Đang chấm', 'warning'],
    'Reviewed' => ['Đã chấm điểm', 'success'],
    default => ['Không xác định', 'secondary']
};
?>

<main class="applications-page-bg provider-applications-page
             provider-application-detail-page">

    <!-- Tiêu đề -->
    <section class="applications-page-hero">
        <div class="container">

            <a href="/provider/applications"
                class="text-decoration-none text-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Quay lại danh sách hồ sơ
            </a>

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3 mt-3">

                <h1 class="h4 fw-bold mb-0">
                    CHI TIẾT HỒ SƠ ỨNG TUYỂN
                </h1>

                <span class="badge text-bg-<?= $statusColor ?>">
                    <?= $e($statusText) ?>
                </span>

            </div>

            <p class="text-muted mt-2 mb-0">
                <?= $e($application['scholarship_name']) ?>
            </p>

        </div>
    </section>

    <section class="applications-page-content provider-dashboard">
        <div class="container">

            <!-- Thông tin sinh viên -->
            <div class="provider-card mb-4">

                <h3 class="h5 fw-bold mb-3">
                    <i class="bi bi-person me-2"></i>
                    Thông tin sinh viên
                </h3>

                <hr>

                <div class="row g-4">

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Họ và tên
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_name']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Mã sinh viên
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_code']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Trường đại học
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_school']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Chuyên ngành
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_major']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Email
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_email']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Số điện thoại
                        </div>
                        <div class="fw-semibold">
                            <?= $e($application['student_phone']) ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Thông tin ứng tuyển -->
            <div class="provider-card mb-4">

                <h3 class="h5 fw-bold mb-3">
                    <i class="bi bi-clipboard-data me-2"></i>
                    Thông tin ứng tuyển
                </h3>

                <hr>

                <div class="row g-4">

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Điểm GPA
                        </div>

                        <div class="application-gpa">
                            <?= $e($application['student_gpa'] ?? '—') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Năm học
                        </div>

                        <div class="fw-semibold">
                            <?php if ($application['student_year'] !== null): ?>
                                Năm <?= (int) $application['student_year'] ?>
                            <?php else: ?>
                                Chưa cung cấp
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Ngày nộp hồ sơ
                        </div>

                        <div class="fw-semibold">
                            <?= $formatDate($application['submitted_at']) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-muted small mb-1">
                            Giá trị học bổng
                        </div>

                        <div class="fw-semibold">
                            <?= number_format(
                                (float) $application['amount'],
                                0,
                                ',',
                                '.'
                            ) ?> VNĐ
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="text-muted small mb-1">
                            Ghi chú của sinh viên
                        </div>

                        <div class="application-note">
                            <?= nl2br($e(
                                $application['note'] ?: 'Không có ghi chú'
                            )) ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Tài liệu đính kèm -->
            <div class="provider-card mb-4">

                <h3 class="h5 fw-bold mb-3">
                    <i class="bi bi-folder2-open me-2"></i>
                    Tài liệu đính kèm
                </h3>

                <hr>

                <?php if (empty($documents)): ?>

                    <p class="text-muted mb-0">
                        Hồ sơ chưa có tài liệu đính kèm.
                    </p>

                <?php else: ?>

                    <?php foreach ($documents as $document): ?>

                        <div class="application-document-item">

                            <div class="d-flex align-items-center gap-3">

                                <i class="bi bi-file-earmark-pdf
                                          application-pdf-icon"></i>

                                <div>

                                    <div class="fw-semibold">
                                        <?= $e($document['doc_name']) ?>
                                    </div>

                                    <div class="small text-muted">
                                        PDF · Ngày tải lên:
                                        <?= $formatDate($document['uploaded_at']) ?>
                                    </div>

                                </div>

                            </div>

                            <a href="/provider/applications/<?= (int) $application['application_id'] ?>/documents/<?= (int) $document['doc_id'] ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-outline-provider btn-sm text-nowrap">

                                <i class="bi bi-eye me-1"></i>
                                Xem PDF

                            </a>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <!-- Đánh giá hồ sơ -->
            <div class="provider-card mb-4">

                <h3 class="h5 fw-bold mb-3">
                    <i class="bi bi-clipboard-check me-2"></i>
                    Đánh giá hồ sơ
                </h3>

                <hr>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?= $e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <?= $e($error) ?>
                    </div>
                <?php endif; ?>

                <?php
                $criteria = $criteria ?? [];
                $scores = $scores ?? [];

                $isReviewed = $application['status'] === 'Reviewed';

                $documentMap = [];

                foreach ($documents as $document) {
                    $documentMap[(int) $document['required_document_id']] = $document;
                }
                ?>

                <?php if (empty($criteria)): ?>

                    <p class="text-muted mb-0">
                        Học bổng chưa có tiêu chí chấm điểm.
                    </p>

                <?php else: ?>

                    <form method="POST"
                        id="applicationScoringForm"
                        action="/provider/applications/<?= (int) $application['application_id'] ?>/score">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= $e($_SESSION['csrf_token']) ?>">

                        <?php foreach ([false, true] as $bonusGroup): ?>

                            <?php
                            $groupCriteria = array_filter(
                                $criteria,
                                static fn($item) =>
                                (bool) $item['is_bonus'] === $bonusGroup
                            );
                            ?>

                            <?php if (empty($groupCriteria)) continue; ?>

                            <h5 class="h6 fw-bold mt-4 mb-3">
                                <?= $bonusGroup
                                    ? 'Tiêu chí điểm cộng'
                                    : 'Tiêu chí chấm điểm chính' ?>
                            </h5>

                            <div class="table-responsive">

                                <table class="table align-middle
                                  provider-scoring-table">

                                    <thead>
                                        <tr>
                                            <th>Tiêu chí</th>
                                            <th>Minh chứng</th>
                                            <th>
                                                <?= $bonusGroup
                                                    ? 'Cộng tối đa'
                                                    : 'Trọng số' ?>
                                            </th>
                                            <th>Điểm / 10</th>
                                            <th>Nhận xét</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($groupCriteria as $criterion): ?>

                                            <?php
                                            $criteriaId =
                                                (int) $criterion['criteria_id'];

                                            $saved = $scores[$criteriaId] ?? null;

                                            $isGpa =
                                                $criterion['criteria_code'] === 'GPA';

                                            $document = $documentMap[(int) $criterion['required_document_id']] ?? null;

                                            $missingBonus =
                                                $bonusGroup && !$document;

                                            $scoreValue = $saved['score'] ?? '';

                                            // Chỉ đề xuất GPA khi chưa lưu điểm
                                            if (
                                                !$isReviewed &&
                                                $saved === null &&
                                                $isGpa &&
                                                $application['student_gpa'] !== null
                                            ) {
                                                $scoreValue = number_format(
                                                    (float) $application['student_gpa']
                                                        / 4 * 10,
                                                    2,
                                                    '.',
                                                    ''
                                                );
                                            }

                                            if ($missingBonus) {
                                                $scoreValue = '0';
                                            }
                                            ?>

                                            <tr>

                                                <td>
                                                    <div class="fw-semibold">
                                                        <?= $e($criterion['criteria_name']) ?>
                                                    </div>

                                                    <?php if ($isGpa && !$saved && !$isReviewed): ?>
                                                        <small class="text-muted">
                                                            Điểm đề xuất tự động
                                                        </small>
                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <?php if ($isGpa): ?>

                                                        <span class="text-muted">
                                                            GPA:
                                                            <?= $e($application['student_gpa'] ?? '—') ?>/4
                                                        </span>

                                                    <?php elseif ($document): ?>

                                                        <a href="/provider/applications/<?= (int) $application['application_id'] ?>/documents/<?= (int) $document['doc_id'] ?>"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="provider-view-link">

                                                            <i class="bi bi-eye"></i>
                                                            Xem PDF
                                                        </a>

                                                    <?php else: ?>

                                                        <span class="text-muted small">
                                                            Không có minh chứng
                                                        </span>

                                                    <?php endif; ?>
                                                </td>

                                                <td class="text-nowrap">
                                                    <?= $e($criterion['weight']) ?>
                                                    <?= $bonusGroup ? ' điểm' : '%' ?>
                                                </td>

                                                <td>
                                                    <input
                                                        type="number"
                                                        name="scores[<?= $criteriaId ?>]"
                                                        class="form-control score-input"
                                                        min="0"
                                                        max="10"
                                                        step="0.01"
                                                        placeholder="—"
                                                        data-weight="<?= $e($criterion['weight']) ?>"
                                                        data-bonus="<?= $bonusGroup ? '1' : '0' ?>"
                                                        value="<?= $e($scoreValue) ?>"
                                                        <?= ($isReviewed || $missingBonus)
                                                            ? 'readonly'
                                                            : '' ?>>
                                                </td>

                                                <td>
                                                    <textarea
                                                        name="comments[<?= $criteriaId ?>]"
                                                        class="form-control score-comment"
                                                        rows="2"
                                                        maxlength="2000"
                                                        placeholder="Nhận xét..."
                                                        <?= ($isReviewed || $missingBonus)
                                                            ? 'readonly'
                                                            : '' ?>><?= $e($saved['comment'] ?? '') ?></textarea>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endforeach; ?>

                        <div class="scoring-summary mt-4">

                            <div class="row g-3 align-items-center">

                                <div class="col-12 col-md-4">

                                    <div class="text-muted small mb-1">
                                        Điểm chính
                                    </div>

                                    <div class="scoring-total">
                                        <span id="mainScore">0.00</span>
                                        <small class="fs-6">/100</small>
                                    </div>

                                </div>

                                <div class="col-12 col-md-4">

                                    <div class="text-muted small mb-1">
                                        Điểm cộng
                                    </div>

                                    <div class="scoring-total">
                                        +<span id="bonusScore">0.00</span>
                                    </div>

                                </div>

                                <div class="col-12 col-md-4">

                                    <div class="text-muted small mb-1">
                                        Tổng điểm
                                    </div>

                                    <div class="scoring-total">
                                        <span id="totalScore">0.00</span>
                                    </div>

                                </div>

                            </div>

                        </div>


                        <?php if (!$isReviewed): ?>

                            <div class="d-flex justify-content-end
                            flex-wrap gap-3 mt-4">

                                <button type="submit"
                                    name="action"
                                    value="draft"
                                    class="btn btn-outline-provider">

                                    <i class="bi bi-save me-1"></i>
                                    Lưu bản nháp

                                </button>

                                <button type="submit"
                                    name="action"
                                    value="complete"
                                    class="btn btn-provider">

                                    <i class="bi bi-check-circle me-1"></i>
                                    Hoàn tất chấm điểm

                                </button>

                            </div>

                        <?php else: ?>

                            <div class="alert alert-success mt-4 mb-0">
                                <i class="bi bi-check-circle me-1"></i>
                                Hồ sơ đã hoàn tất chấm điểm.
                            </div>

                        <?php endif; ?>

                    </form>

                <?php endif; ?>

            </div>

        </div>
    </section>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const inputs = document.querySelectorAll('.score-input');

        const mainScore = document.getElementById('mainScore');
        const bonusScore = document.getElementById('bonusScore');
        const totalScore = document.getElementById('totalScore');

        if (!mainScore || !bonusScore || !totalScore) return;

        function calculateScore() {

            let mainUnits = 0;
            let bonusUnits = 0;

            inputs.forEach(input => {

                const isBonus = input.dataset.bonus === '1';
                const weight = Number(input.dataset.weight);
                const score = Number(input.value);

                if (
                    input.value.trim() === '' ||
                    !Number.isFinite(score) ||
                    !Number.isFinite(weight) ||
                    score < 0 ||
                    score > 10
                ) {
                    return;
                }

                // Tính bằng số nguyên để hạn chế sai số thập phân
                const units =
                    Math.round(score * 100) *
                    Math.round(weight * 100);

                if (isBonus) {
                    bonusUnits += units;
                } else {
                    mainUnits += units;
                }
            });

            const main = Math.round(mainUnits / 1000) / 100;
            const bonus = Math.round(bonusUnits / 1000) / 100;
            const total = main + bonus;

            mainScore.textContent = main.toFixed(2);
            bonusScore.textContent = bonus.toFixed(2);
            totalScore.textContent = total.toFixed(2);
        }

        inputs.forEach(input => {
            input.addEventListener('input', calculateScore);
        });

        calculateScore();

    });
</script>