<?php

declare(strict_types=1);

/** @var array $scholarships */
/** @var int $selectedId */
/** @var array|null $selectedScholarship */
/** @var array $results */
/** @var array $stats */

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

$stats = array_replace([
    'total' => 0,
    'submitted' => 0,
    'under_review' => 0,
    'reviewed' => 0
], $stats ?? []);

$unfinished =
    (int) $stats['submitted']
    + (int) $stats['under_review'];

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
                Theo dõi và tổng hợp kết quả chấm điểm hồ sơ.
            </p>

        </div>
    </section>

    <section class="applications-page-content provider-dashboard">

        <div class="container">

            <div class="provider-card">

                <!-- Điều hướng chức năng -->
                <?php
                $activeTab = 'results';
                require __DIR__ . '/tabs.php';
                ?>

                <!-- Tiêu đề kết quả -->
                <div class="result-section-heading mb-3">

                    <div class="result-heading-icon">

                        <i class="bi bi-mortarboard"></i>

                    </div>

                    <div>

                        <h3 class="h6 fw-bold mb-1">
                            Kết quả theo học bổng
                        </h3>

                        <p class="text-muted small mb-0">
                            Chọn học bổng để xem bảng xếp hạng sinh viên.
                        </p>

                    </div>

                </div>

                <!-- Chọn học bổng và xuất Excel -->
                <form
                    method="GET"
                    action="/provider/applications/results"
                    class="mb-4">

                    <div class="row g-3 align-items-end">

                        <div class="col-12 col-md-7 col-lg-5">

                            <label
                                for="resultScholarship"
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

                                <button
                                    type="submit"
                                    class="btn btn-provider mt-2">

                                    Xem kết quả

                                </button>

                            </noscript>

                        </div>

                        <!-- Xuất Excel kèm minh chứng -->
                        <div class="col-12 col-md-auto ms-md-auto">

                            <?php if ($selectedScholarship && !empty($results)): ?>

                                <a
                                    href="/provider/applications/results/export?scholarship_id=<?= $selectedId ?>"
                                    class="btn btn-provider d-inline-flex align-items-center justify-content-center gap-2">

                                    <i class="bi bi-file-earmark-zip"></i>

                                    Xuất Excel

                                </a>

                            <?php else: ?>

                                <button
                                    type="button"
                                    class="btn btn-provider"
                                    disabled>

                                    <i class="bi bi-file-earmark-zip me-1"></i>

                                    Xuất Excel

                                </button>

                            <?php endif; ?>

                        </div>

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

                            Vui lòng chọn học bổng để xem
                            danh sách kết quả chấm điểm.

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

                    <!-- Cảnh báo chưa chấm xong -->
                    <?php if ($unfinished > 0): ?>

                        <div class="alert alert-warning">

                            <i class="bi bi-info-circle me-2"></i>

                            Còn <?= $unfinished ?>
                            hồ sơ chưa hoàn tất chấm điểm.
                            Danh sách hiện tại chỉ mang tính tạm thời.

                        </div>

                    <?php endif; ?>

                    <!-- Cảnh báo thiếu dữ liệu điểm -->
                    <?php if (count($results) < (int) $stats['reviewed']): ?>

                        <div class="alert alert-warning">

                            Một số hồ sơ đã chấm chưa có đầy đủ
                            dữ liệu điểm và chưa được đưa vào
                            danh sách kết quả.

                        </div>

                    <?php endif; ?>

                    <!-- Tên học bổng -->
                    <h5 class="fw-bold mb-3">

                        <?= $e($selectedScholarship['scholarship_name']) ?>

                    </h5>

                    <?php if (empty($results)): ?>

                        <div class="text-center py-5">

                            <i class="bi bi-clipboard-data fs-1"></i>

                            <p class="text-muted mt-3 mb-0">

                                Chưa có kết quả chấm điểm đầy đủ
                                cho học bổng này.

                            </p>

                        </div>

                    <?php else: ?>

                        <!-- Bảng xếp hạng -->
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

                                        ?>

                                        <tr>

                                            <!-- Thứ hạng -->
                                            <td class="fw-bold">

                                                <?= $rank ?>

                                            </td>

                                            <!-- Sinh viên -->
                                            <td>

                                                <div class="fw-semibold">

                                                    <?= $e($result['student_name']) ?>

                                                </div>

                                                <div class="small text-muted">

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

                                            <!-- Chi tiết -->
                                            <td>

                                                <a
                                                    href="/provider/applications/<?= $applicationId ?>"
                                                    class="provider-view-link text-nowrap">

                                                    <i class="bi bi-eye"></i>
                                                    Chi tiết

                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <!-- Giải thích cách tính điểm -->
                        <p class="small text-muted mt-3 mb-0">

                            <i class="bi bi-info-circle me-1"></i>

                            Tổng điểm được giới hạn tối đa 100 điểm.
                            Thứ hạng được xác định dựa trên tổng điểm
                            trước khi giới hạn, từ cao xuống thấp.
                            Các hồ sơ có tổng điểm trước giới hạn
                            bằng nhau sẽ có cùng thứ hạng.

                        </p>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </div>

    </section>

</main>