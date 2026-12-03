<?php

declare(strict_types=1);

/** @var array $applications */

$e = static fn($value): string =>
htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$scholarships = [];

foreach ($applications as $application) {
    $scholarships[$application['scholarship_id']] =
        $application['scholarship_name'];
}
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
                Theo dõi và xét duyệt hồ sơ ứng tuyển học bổng.
            </p>

        </div>
    </section>

    <!-- Nội dung -->
    <section class="applications-page-content provider-dashboard">
        <div class="container">

            <div class="provider-card">
                <!-- Điều hướng chức năng -->
                <?php
                $activeTab = 'list';
                require __DIR__ . '/tabs.php';
                ?>

                <!-- Bộ lọc học bổng -->
                <div class="row g-3 mb-4">

                    <div class="col-md-6">

                        <label for="scholarshipFilter"
                            class="form-label fw-semibold">
                            Học bổng
                        </label>

                        <select id="scholarshipFilter"
                            class="form-select">

                            <option value="">
                                Tất cả học bổng
                            </option>

                            <?php foreach ($scholarships as $id => $name): ?>

                                <option value="<?= (int) $id ?>">
                                    <?= $e($name) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <!-- Tab trạng thái hồ sơ -->
                <?php
                $statusTabs = [
                    '' => 'Tất cả',
                    'Submitted' => 'Chưa chấm',
                    'Under Review' => 'Đang chấm',
                    'Reviewed' => 'Đã chấm'
                ];
                ?>

                <div class="nav provider-scholarship-tabs application-status-tabs mb-4">

                    <?php foreach ($statusTabs as $value => $label): ?>

                        <button type="button"
                            class="nav-link application-status-tab
                                <?= $value === '' ? 'active' : '' ?>"
                            data-filter-status="<?= $e($value) ?>"
                            aria-pressed="<?= $value === '' ? 'true' : 'false' ?>">

                            <?= $e($label) ?>

                            <span class="provider-tab-count">0</span>

                        </button>

                    <?php endforeach; ?>

                </div>

                <hr>

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap gap-2 mb-3">

                    <h2 class="h6 fw-bold mb-0">
                        Danh sách hồ sơ ứng tuyển
                    </h2>

                    <span class="text-muted small">
                        Tổng cộng:
                        <strong id="applicationCount">
                            <?= count($applications) ?>
                        </strong>
                        hồ sơ
                    </span>

                </div>

                <?php if (empty($applications)): ?>

                    <div class="text-center py-5">

                        <i class="bi bi-folder2-open fs-1 text-muted"></i>

                        <h3 class="h6 fw-bold mt-3">
                            Chưa có hồ sơ ứng tuyển
                        </h3>

                        <p class="text-muted mb-0">
                            Hồ sơ sinh viên nộp vào học bổng
                            của bạn sẽ xuất hiện tại đây.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle
                                      provider-scholarship-table">

                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Sinh viên</th>
                                    <th>Học bổng</th>
                                    <th>GPA</th>
                                    <th>Ngày nộp</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>

                            <tbody id="applicationTable">

                                <?php foreach ($applications as $index => $application): ?>

                                    <?php
                                    [$statusText, $statusColor] = match ($application['status']) {
                                        'Submitted' => ['Chưa chấm', 'primary'],
                                        'Under Review' => ['Đang chấm', 'warning'],
                                        'Reviewed' => ['Đã chấm điểm', 'success'],
                                        default => ['Không xác định', 'secondary']
                                    };
                                    ?>

                                    <tr class="application-row"
                                        data-scholarship="<?= (int) $application['scholarship_id'] ?>"
                                        data-status="<?= $e($application['status']) ?>">

                                        <td class="row-number">
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>
                                            <div class="fw-semibold">
                                                <?= $e($application['student_name']) ?>
                                            </div>

                                            <div class="small text-muted">
                                                <?= $e($application['student_code']) ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?= $e($application['scholarship_name']) ?>
                                        </td>

                                        <td class="fw-semibold">
                                            <?= $e($application['student_gpa'] ?? '—') ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd/m/Y',
                                                strtotime($application['submitted_at'])
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge text-bg-<?= $statusColor ?>">
                                                <?= $e($statusText) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a href="/provider/applications/<?= (int) $application['application_id'] ?>"
                                                class="provider-view-link text-nowrap">

                                                <i class="bi bi-eye me-1"></i>
                                                Chi tiết

                                            </a>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <div id="noFilterResults"
                        class="text-center text-muted py-4 d-none">

                        Không tìm thấy hồ sơ phù hợp với bộ lọc.

                    </div>

                <?php endif; ?>

            </div>

        </div>
    </section>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const scholarshipFilter =
            document.getElementById('scholarshipFilter');

        const applicationCount =
            document.getElementById('applicationCount');

        const noFilterResults =
            document.getElementById('noFilterResults');

        const rows =
            document.querySelectorAll('.application-row');

        const tabs =
            document.querySelectorAll('.application-status-tab');

        let selectedStatus = '';

        function filterApplications() {

            const scholarship = scholarshipFilter.value;

            let visibleCount = 0;

            const counts = {
                '': 0,
                'Submitted': 0,
                'Under Review': 0,
                'Reviewed': 0
            };

            rows.forEach(row => {

                const scholarshipMatch =
                    scholarship === '' ||
                    row.dataset.scholarship === scholarship;

                const status = row.dataset.status;

                if (scholarshipMatch) {

                    counts['']++;

                    if (Object.hasOwn(counts, status) && status !== '') {
                        counts[status]++;
                    }
                }

                const statusMatch =
                    selectedStatus === '' ||
                    status === selectedStatus;

                const visible =
                    scholarshipMatch && statusMatch;

                row.classList.toggle('d-none', !visible);

                if (visible) {

                    visibleCount++;

                    row.querySelector('.row-number').textContent =
                        visibleCount;
                }
            });

            tabs.forEach(tab => {

                const status = tab.dataset.filterStatus;

                tab.querySelector('.provider-tab-count').textContent =
                    counts[status] ?? 0;

                tab.classList.toggle(
                    'active',
                    status === selectedStatus
                );

                tab.setAttribute(
                    'aria-pressed',
                    status === selectedStatus ? 'true' : 'false'
                );
            });

            applicationCount.textContent = visibleCount;

            if (noFilterResults) {
                noFilterResults.classList.toggle(
                    'd-none',
                    visibleCount !== 0
                );
            }
        }

        tabs.forEach(tab => {

            tab.addEventListener('click', function() {

                selectedStatus = this.dataset.filterStatus;

                filterApplications();
            });
        });

        scholarshipFilter.addEventListener(
            'change',
            filterApplications
        );

        filterApplications();

    });
</script>