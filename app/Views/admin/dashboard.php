<?php

/** @var array $stats */
/** @var array $accounts */
/** @var array $pendingProviders */
/** @var array $approvedProviders */
/** @var array $pendingScholarships */
/** @var array $rejectedProviders */
/** @var array $scholarshipCriteria */
/** @var array $managedScholarships */
/** @var array $scholarshipStats */
/** @var array $applicationStats */
/** @var array $recentScholarships */

$adminEscape = static fn($value): string =>
htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$managementStatusLabels = [
    'Open' => ['Đang nhận hồ sơ', 'success'],
    'Upcoming' => ['Sắp mở', 'info'],
    'Expired' => ['Hết hạn', 'secondary'],
    'Pending' => ['Chờ duyệt', 'warning'],
    'Rejected' => ['Bị từ chối', 'danger'],
    'Other' => ['Khác', 'secondary']
];

$managedScholarships =
    $managedScholarships ?? [];

$scholarshipStats =
    $scholarshipStats ?? [];

$applicationStats =
    $applicationStats ?? [];

$recentScholarships =
    $recentScholarships ?? [];


?>
<section data-admin-panel="overview">

    <div class="mb-4">

        <h2 class="h4 fw-bold">
            Tổng quan
        </h2>

        <p class="text-muted mb-0">
            Theo dõi hoạt động của hệ thống học bổng.
        </p>

    </div>

    <!-- Thống kê tổng quan -->
    <div class="row g-3">

        <?php

        $cards = [
            ['Sinh viên', 'bi-people', 'students'],
            ['Nhà cung cấp', 'bi-building', 'providers'],
            ['Học bổng', 'bi-mortarboard', 'scholarships'],
            ['Chờ duyệt', 'bi-hourglass-split', 'pending']
        ];

        ?>

        <?php foreach ($cards as $card): ?>

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="admin-stat-card h-100">

                    <div class="admin-stat-icon">

                        <i class="bi <?= $card[1] ?>"></i>

                    </div>

                    <p class="text-muted mb-1">

                        <?= $card[0] ?>

                    </p>

                    <h3 class="h3 fw-bold mb-0">

                        <?= number_format(
                            (int) ($stats[$card[2]] ?? 0)
                        ) ?>

                    </h3>

                    <?php if ($card[2] === 'pending'): ?>

                        <div class="small text-muted mt-2">

                            <?= (int) ($stats['pending_providers'] ?? 0) ?>
                            nhà cung cấp,

                            <?= (int) ($stats['pending_scholarships'] ?? 0) ?>
                            học bổng

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- Hai biểu đồ thống kê -->
    <div class="row g-3 mt-2">

        <!-- Biểu đồ trạng thái học bổng -->
        <div class="col-12 col-xl-6">

            <div class="admin-section-card h-100">

                <h3 class="h6 fw-bold mb-1">
                    Trạng thái học bổng
                </h3>

                <p class="small text-muted mb-4">
                    Phân loại theo thời gian và kết quả xét duyệt.
                </p>

                <?php

                $scholarshipColors = [
                    'Open' => '#6052DB',
                    'Upcoming' => '#A59ADF',
                    'Expired' => '#9CA3AF',
                    'Pending' => '#F4B740',
                    'Rejected' => '#DC3545',
                    'Other' => '#6F6B80'
                ];

                $totalScholarships = array_sum(
                    $scholarshipStats
                );

                $segments = [];
                $offset = 0;

                foreach (
                    $scholarshipColors as $key => $color
                ) {

                    $count = (int) (
                        $scholarshipStats[$key] ?? 0
                    );

                    if (
                        $totalScholarships <= 0 ||
                        $count <= 0
                    ) {
                        continue;
                    }

                    $percent =
                        $count / $totalScholarships * 100;

                    $end = $offset + $percent;

                    $segments[] =
                        $color . ' '
                        . $offset . '% '
                        . $end . '%';

                    $offset = $end;
                }

                $donutBackground = !empty($segments)

                    ? 'conic-gradient('
                    . implode(', ', $segments)
                    . ')'

                    : 'var(--border)';

                ?>

                <div class="admin-donut-layout">

                    <div class="admin-donut"
                        style="background: <?= $adminEscape($donutBackground) ?>"
                        role="img"
                        aria-label="Biểu đồ phân loại học bổng">

                        <div class="admin-donut-center">

                            <strong>

                                <?= $totalScholarships ?>

                            </strong>

                            <span>Học bổng</span>

                        </div>

                    </div>

                    <div class="admin-chart-legend">

                        <?php foreach (
                            $scholarshipColors as $key => $color
                        ): ?>

                            <?php if (
                                $key === 'Other' &&
                                empty($scholarshipStats[$key])
                            ) continue; ?>

                            <div class="admin-legend-item">

                                <span
                                    class="admin-legend-dot"
                                    style="background:<?= $color ?>">
                                </span>

                                <span class="admin-legend-label">

                                    <?= $managementStatusLabels[$key][0] ?>

                                </span>

                                <strong>

                                    <?= (int) ($scholarshipStats[$key] ?? 0) ?>

                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        </div>

        <!-- Biểu đồ hồ sơ ứng tuyển -->
        <div class="col-12 col-xl-6">

            <div class="admin-section-card h-100">

                <h3 class="h6 fw-bold mb-1">
                    Tình hình hồ sơ ứng tuyển
                </h3>

                <p class="small text-muted mb-4">
                    Theo dõi tiến độ chấm điểm toàn hệ thống.
                </p>

                <?php

                $applicationBars = [

                    [
                        'Chưa chấm',
                        (int) ($applicationStats['submitted'] ?? 0),
                        '#C8C0F5'
                    ],

                    [
                        'Đang chấm',
                        (int) ($applicationStats['under_review'] ?? 0),
                        '#A59ADF'
                    ],

                    [
                        'Đã chấm',
                        (int) ($applicationStats['reviewed'] ?? 0),
                        '#6052DB'
                    ]

                ];

                $maxBar = max(
                    1,
                    ...array_column($applicationBars, 1)
                );

                ?>

                <div class="admin-application-chart"
                    role="img"
                    aria-label="Biểu đồ tiến độ chấm điểm">

                    <?php foreach ($applicationBars as $bar): ?>

                        <?php

                        $height =
                            $bar[1] / $maxBar * 100;

                        ?>

                        <div class="admin-chart-column">

                            <div class="admin-chart-track">

                                <div class="admin-chart-bar"
                                    style="<?= $adminEscape(
                                                'height: ' . $height . '%; '
                                                    . 'background-color: ' . $bar[2] . ';'
                                            ) ?>">

                                    <span class="admin-chart-value">

                                        <?= $bar[1] ?>

                                    </span>

                                </div>

                            </div>

                            <span class="admin-chart-label">

                                <?= $bar[0] ?>

                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="admin-chart-footer">

                    <span class="text-muted small">
                        Tổng hồ sơ ứng tuyển
                    </span>

                    <strong>

                        <?= (int) ($applicationStats['total'] ?? 0) ?>

                    </strong>

                </div>

            </div>

        </div>

    </div>

    <!-- Thống kê công bố kết quả -->
    <div class="admin-section-card mt-4">

        <h3 class="h6 fw-bold mb-3">
            Tiến độ xét tuyển
        </h3>

        <div class="row g-3">

            <div class="col-12 col-md-4">

                <div class="admin-overview-summary">

                    <i class="bi bi-file-earmark-text"></i>

                    <div>

                        <div class="small text-muted">
                            Tổng hồ sơ ứng tuyển
                        </div>

                        <strong>

                            <?= (int) ($applicationStats['total'] ?? 0) ?>

                        </strong>

                    </div>

                </div>

            </div>

            <div class="col-12 col-md-4">

                <div class="admin-overview-summary">

                    <i class="bi bi-check2-circle"></i>

                    <div>

                        <div class="small text-muted">
                            Hồ sơ đã chấm
                        </div>

                        <strong>

                            <?= (int) ($applicationStats['reviewed'] ?? 0) ?>

                        </strong>

                    </div>

                </div>

            </div>

            <div class="col-12 col-md-4">

                <div class="admin-overview-summary">

                    <i class="bi bi-megaphone"></i>

                    <div>

                        <div class="small text-muted">
                            Học bổng đã công bố kết quả
                        </div>

                        <strong>

                            <?= (int) ($stats['published_results'] ?? 0) ?>

                        </strong>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Học bổng mới nhất -->
    <div class="admin-section-card mt-4">

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-2 mb-3">

            <h3 class="h6 fw-bold mb-0">
                Học bổng mới nhất
            </h3>

            <a href="/admin?tab=scholarships"
                class="btn btn-sm btn-outline-primary
                       admin-provider-btn">

                Xem tất cả
                <i class="bi bi-arrow-right ms-1"></i>

            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-hover
                          align-middle mb-0 admin-management-table">

                <thead class="table-light">

                    <tr>

                        <th>Tên học bổng</th>
                        <th>Nhà cung cấp</th>
                        <th>Ngày tạo</th>
                        <th>Hồ sơ</th>
                        <th>Trạng thái</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $recentScholarships as $item
                    ): ?>

                        <?php

                        $statusInfo =
                            $managementStatusLabels[$item['management_status']] ?? ['Khác', 'secondary'];

                        ?>

                        <tr>

                            <td class="fw-semibold">

                                <?= $adminEscape(
                                    $item['scholarship_name']
                                ) ?>

                            </td>

                            <td>

                                <?= $adminEscape(
                                    $item['organization']
                                        ?: $item['provider_name']
                                ) ?>

                            </td>

                            <td class="text-nowrap">

                                <?= date(
                                    'd/m/Y',
                                    strtotime($item['created_at'])
                                ) ?>

                            </td>

                            <td>

                                <?= (int) $item['application_count'] ?>

                            </td>

                            <td>

                                <span class="badge text-bg-<?= $statusInfo[1] ?>">

                                    <?= $statusInfo[0] ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($recentScholarships)): ?>

                        <tr>

                            <td colspan="5"
                                class="text-center text-muted py-4">

                                Chưa có học bổng nào.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</section>

<section data-admin-panel="users" hidden>
    <div class="mb-4">
        <h2 class="h4 fw-bold">Quản lý tài khoản</h2>
        <p class="text-muted">Theo dõi tài khoản sinh viên và nhà cung cấp trong hệ thống.</p>
    </div>

    <div class="admin-section-card">
        <!-- Tìm kiếm và lọc tài khoản -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-4">
                <label for="adminAccountSearch" class="form-label fw-semibold small">Tìm kiếm</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" id="adminAccountSearch" class="form-control"
                        placeholder="Nhập họ tên hoặc email...">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="adminAccountRole" class="form-label fw-semibold small">Vai trò</label>
                <select id="adminAccountRole" class="form-select">
                    <option value="">Tất cả vai trò</option>
                    <option value="Student">Sinh viên</option>
                    <option value="Provider">Nhà cung cấp</option>
                </select>
            </div>
            <div class="col-6 col-lg-3">
                <label for="adminAccountStatus" class="form-label fw-semibold small">Trạng thái</label>
                <select id="adminAccountStatus" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Active">Đang hoạt động</option>
                    <option value="Locked">Đã khóa</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex align-items-end">
                <button type="button" id="adminResetAccountFilters"
                    class="btn btn-outline-primary admin-provider-btn w-100">
                    <i class="bi bi-arrow-clockwise me-1"></i>Đặt lại
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h3 class="h6 fw-bold mb-0">Danh sách tài khoản</h3>
            <span class="text-muted small" aria-live="polite">Hiển thị <strong id="adminAccountCount"><?= count($accounts) ?></strong> / <?= count($accounts) ?> tài khoản</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Họ tên / Nhà cung cấp</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        <th class="text-center" style="width: 130px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $account): ?>
                        <?php
                        $role = $account['role'];
                        $status = $account['status'];
                        $statusClass = match ($status) {
                            'Active' => 'success',
                            'Pending' => 'warning',
                            'Locked' => 'danger',
                            default => 'secondary'
                        };
                        ?>
                        <tr data-admin-account-row
                            data-name="<?= $adminEscape($account['display_name'] ?: 'Chưa cập nhật') ?>"
                            data-email="<?= $adminEscape($account['email']) ?>"
                            data-role="<?= $adminEscape($role) ?>"
                            data-status="<?= $adminEscape($status) ?>">
                            <td class="fw-semibold"><?= htmlspecialchars($account['display_name'] ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $role === 'Student' ? 'Sinh viên' : 'Nhà cung cấp' ?></td>
                            <td><span class="badge text-bg-<?= $statusClass ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($account['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-center">
                                <?php if (in_array($status, ['Active', 'Locked'], true)): ?>
                                    <form method="POST" action="/admin/accounts/toggle" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>">
                                        <button type="submit"
                                            class="btn btn-sm admin-account-btn <?= $status === 'Active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" onclick="return confirm('Bạn có chắc muốn <?= $status === 'Active' ? 'khóa' : 'mở khóa' ?> tài khoản này?')">
                                            <?= $status === 'Active' ? 'Khóa' : 'Mở khóa' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Chờ duyệt</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr id="adminAccountEmpty" class="<?= empty($accounts) ? '' : 'd-none' ?>">
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-search fs-3 d-block mb-2"></i>
                            Không tìm thấy tài khoản phù hợp.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Tìm kiếm và lọc tài khoản -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const panel = document.querySelector('[data-admin-panel="users"]');
        if (!panel) return;

        const searchInput = panel.querySelector('#adminAccountSearch');
        const roleFilter = panel.querySelector('#adminAccountRole');
        const statusFilter = panel.querySelector('#adminAccountStatus');
        const resetButton = panel.querySelector('#adminResetAccountFilters');
        const countElement = panel.querySelector('#adminAccountCount');
        const emptyRow = panel.querySelector('#adminAccountEmpty');
        const rows = Array.from(panel.querySelectorAll('[data-admin-account-row]'));
        if (!searchInput || !roleFilter || !statusFilter || !resetButton || !countElement || !emptyRow) return;

        function normalize(value) {
            return String(value ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .trim();
        }

        function filterAccounts() {
            const keyword = normalize(searchInput.value);
            const role = roleFilter.value;
            const status = statusFilter.value;
            let visibleCount = 0;

            rows.forEach(row => {
                const matchesKeyword = !keyword ||
                    normalize(row.dataset.name).includes(keyword) ||
                    normalize(row.dataset.email).includes(keyword);
                const matchesRole = !role || row.dataset.role === role;
                const matchesStatus = !status || row.dataset.status === status;
                const visible = matchesKeyword && matchesRole && matchesStatus;

                row.classList.toggle('d-none', !visible);
                if (visible) visibleCount++;
            });

            countElement.textContent = visibleCount;
            emptyRow.classList.toggle('d-none', visibleCount !== 0);
        }

        searchInput.addEventListener('input', filterAccounts);
        roleFilter.addEventListener('change', filterAccounts);
        statusFilter.addEventListener('change', filterAccounts);
        resetButton.addEventListener('click', function() {
            searchInput.value = '';
            roleFilter.value = '';
            statusFilter.value = '';
            filterAccounts();
        });

        filterAccounts();
    });
</script>



<!-- DUYỆT NHÀ CUNG CẤP -->

<!-- DUYỆT NHÀ CUNG CẤP -->
<section data-admin-panel="providers" hidden>
    <div class="mb-4">
        <h2 class="h4 fw-bold">Duyệt nhà cung cấp</h2>
        <p class="text-muted">
            Theo dõi hồ sơ đăng ký và kết quả xét duyệt nhà cung cấp.
        </p>
    </div>

    <?php
    $providerGroups = [
        'pending' => [
            'title' => 'Chờ duyệt',
            'status' => 'Pending',
            'badge' => 'warning',
            'data' => $pendingProviders
        ],
        'approved' => [
            'title' => 'Đã phê duyệt',
            'status' => 'Active',
            'badge' => 'success',
            'data' => $approvedProviders
        ],
        'rejected' => [
            'title' => 'Đã từ chối',
            'status' => 'Rejected',
            'badge' => 'danger',
            'data' => $rejectedProviders
        ]
    ];
    ?>

    <!-- Các tab phân loại -->
    <ul class="nav nav-pills gap-2 mb-3" role="tablist">
        <?php foreach ($providerGroups as $key => $group): ?>
            <li class="nav-item" role="presentation">
                <button
                    type="button"
                    class="nav-link <?= $key === 'pending' ? 'active' : '' ?>"
                    data-bs-toggle="pill"
                    data-bs-target="#provider-group-<?= $key ?>"
                    role="tab"
                    aria-controls="provider-group-<?= $key ?>"
                    aria-selected="<?= $key === 'pending' ? 'true' : 'false' ?>">
                    <?= $group['title'] ?>
                    <span class="badge rounded-pill text-bg-light ms-1">
                        <?= count($group['data']) ?>
                    </span>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Nội dung từng tab -->
    <div class="tab-content">
        <?php foreach ($providerGroups as $key => $group): ?>
            <div
                class="tab-pane fade <?= $key === 'pending' ? 'show active' : '' ?>"
                id="provider-group-<?= $key ?>"
                role="tabpanel">

                <div class="admin-section-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold mb-0">
                            Danh sách <?= mb_strtolower($group['title'], 'UTF-8') ?>
                        </h3>
                        <span class="text-muted small">
                            Tổng: <?= count($group['data']) ?> hồ sơ
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nhà cung cấp</th>
                                    <th>Email đăng nhập</th>
                                    <th>Tổ chức</th>
                                    <th>Ngày đăng ký</th>
                                    <th>Trạng thái</th>
                                    <th class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['data'] as $provider): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?= htmlspecialchars($provider['provider_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($provider['email'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($provider['organization'] ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= date('d/m/Y', strtotime($provider['created_at'])) ?>
                                        </td>

                                        <td>
                                            <span class="badge text-bg-<?= $group['badge'] ?>">
                                                <?= $group['title'] ?>
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary admin-provider-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#providerModal<?= (int) $provider['user_id'] ?>">
                                                <i class="bi bi-eye me-1"></i>
                                                Xem hồ sơ
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($group['data'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Không có hồ sơ trong nhóm này.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>


<!-- MODAL CHI TIẾT HỒ SƠ -->
<?php
$modalProviders = array_merge(
    $pendingProviders,
    $approvedProviders,
    $rejectedProviders
);
?>

<?php foreach ($modalProviders as $provider): ?>
    <?php $modalId = 'providerModal' . (int) $provider['user_id']; ?>

    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1"
        aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header admin-provider-header">
                    <div class="admin-provider-heading">
                        <?php if (!empty($provider['provider_logo'])): ?>
                            <img
                                src="<?= htmlspecialchars($provider['provider_logo'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Logo nhà cung cấp"
                                class="admin-provider-logo">
                        <?php else: ?>
                            <div class="admin-provider-logo-placeholder">
                                <i class="bi bi-building"></i>
                            </div>
                        <?php endif; ?>

                        <h5 class="modal-title admin-provider-title"
                            id="<?= $modalId ?>Label">
                            <?= htmlspecialchars(
                                $provider['organization'] ?: $provider['provider_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h5>
                    </div>

                    <button type="button"
                        class="btn-close admin-provider-close"
                        data-bs-dismiss="modal"
                        aria-label="Đóng"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <?php
                        $fields = [
                            'Tên nhà cung cấp' => $provider['provider_name'],
                            'Tên tổ chức' => $provider['organization'],
                            'Email đăng nhập' => $provider['email'],
                            'Email liên hệ' => $provider['contact_email'],
                            'Số điện thoại' => $provider['provider_phone'],
                            'Địa chỉ' => $provider['provider_address']
                        ];
                        ?>

                        <?php foreach ($fields as $label => $value): ?>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars($value ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr>

                    <h6 class="fw-bold mb-2">Giấy tờ xác minh</h6>

                    <?php if (!empty($provider['verification_document'])): ?>
                        <?php
                        $documentUrl = '/admin/providers/'
                            . (int) $provider['user_id']
                            . '/document';
                        ?>

                        <div class="border rounded-3 p-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <span>
                                    <i class="bi bi-file-earmark-check text-primary me-2"></i>
                                    Đã nộp giấy tờ xác minh
                                </span>

                                <a href="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary admin-provider-btn">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>
                                    Mở trong tab mới
                                </a>
                            </div>

                            <?php
                            $extension = strtolower(pathinfo(
                                $provider['verification_document'],
                                PATHINFO_EXTENSION
                            ));
                            ?>

                            <?php if (in_array($extension, ['jpg', 'jpeg', 'png'], true)): ?>
                                <div class="admin-document-image">
                                    <img
                                        src="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Giấy tờ xác minh của nhà cung cấp"
                                        class="img-fluid">
                                </div>
                            <?php else: ?>
                                <iframe
                                    src="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="admin-document-preview"
                                    title="Tài liệu xác minh của nhà cung cấp"
                                    loading="lazy">
                                </iframe>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            Nhà cung cấp chưa có giấy tờ xác minh.
                        </div>
                    <?php endif; ?>

                </div>


                <div class="modal-footer d-flex justify-content-between align-items-center">

                    <?php
                    $statusLabel = match ($provider['status']) {
                        'Pending' => 'Chờ duyệt',
                        'Active' => 'Đã phê duyệt',
                        'Rejected' => 'Đã từ chối',
                        default => $provider['status']
                    };
                    ?>

                    <span class="text-muted small">
                        Trạng thái: <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <?php if ($provider['status'] === 'Pending'): ?>

                        <div class="d-flex gap-2">
                            <form method="POST"
                                action="/admin/providers/review"
                                onsubmit="return confirm('Bạn có chắc muốn từ chối nhà cung cấp này?')">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden"
                                    name="provider_id"
                                    value="<?= (int) $provider['user_id'] ?>">

                                <input type="hidden"
                                    name="action"
                                    value="reject">

                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="bi bi-x-circle me-1"></i>
                                    Từ chối
                                </button>
                            </form>

                            <form method="POST"
                                action="/admin/providers/review"
                                onsubmit="return confirm('Bạn có chắc muốn phê duyệt nhà cung cấp này?')">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden"
                                    name="provider_id"
                                    value="<?= (int) $provider['user_id'] ?>">

                                <input type="hidden"
                                    name="action"
                                    value="approve">

                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Phê duyệt
                                </button>
                            </form>
                        </div>
                    <?php else: ?>

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            Đóng
                        </button>

                    <?php endif; ?>
                </div>


            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php
// Các nhóm học bổng trong trang xét duyệt
$scholarshipGroups = [
    'pending' => [
        'title' => 'Chờ duyệt',
        'badge' => 'warning',
        'data' => $pendingScholarships ?? []
    ],
    'published' => [
        'title' => 'Đã phê duyệt',
        'badge' => 'success',
        'data' => $publishedScholarships ?? []
    ],
    'rejected' => [
        'title' => 'Đã từ chối',
        'badge' => 'danger',
        'data' => $rejectedScholarships ?? []
    ]
];

$modalScholarships = array_merge(
    $pendingScholarships ?? [],
    $publishedScholarships ?? [],
    $rejectedScholarships ?? []
);
?>

<!-- DUYỆT HỌC BỔNG -->
<section data-admin-panel="reviews" hidden>
    <div class="mb-4">
        <h2 class="h4 fw-bold">Duyệt học bổng</h2>
        <p class="text-muted">
            Kiểm tra thông tin và kết quả xét duyệt học bổng.
        </p>
    </div>

    <!-- Tab trạng thái -->
    <ul class="nav nav-pills gap-2 mb-3 admin-scholarship-tabs"
        role="tablist">

        <?php foreach ($scholarshipGroups as $key => $group): ?>
            <li class="nav-item" role="presentation">
                <button
                    type="button"
                    class="nav-link <?= $key === 'pending' ? 'active' : '' ?>"
                    data-bs-toggle="pill"
                    data-bs-target="#scholarship-group-<?= $key ?>"
                    role="tab"
                    aria-controls="scholarship-group-<?= $key ?>"
                    aria-selected="<?= $key === 'pending' ? 'true' : 'false' ?>">

                    <?= $group['title'] ?>

                    <span class="badge rounded-pill text-bg-light ms-1">
                        <?= count($group['data']) ?>
                    </span>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Danh sách học bổng -->
    <div class="tab-content">
        <?php foreach ($scholarshipGroups as $key => $group): ?>
            <div
                class="tab-pane fade <?= $key === 'pending' ? 'show active' : '' ?>"
                id="scholarship-group-<?= $key ?>"
                role="tabpanel">

                <div class="admin-section-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold mb-0">
                            Danh sách <?= htmlspecialchars(
                                            mb_strtolower($group['title'], 'UTF-8'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                        </h3>

                        <span class="text-muted small">
                            Tổng: <?= count($group['data']) ?> học bổng
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tên học bổng</th>
                                    <th>Nhà cung cấp</th>
                                    <th>Số tiền</th>
                                    <th>Hạn nộp</th>
                                    <th>Trạng thái</th>
                                    <th class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['data'] as $scholarship): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?= htmlspecialchars(
                                                $scholarship['scholarship_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $scholarship['organization']
                                                    ?: $scholarship['provider_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                (float) $scholarship['amount'],
                                                0,
                                                ',',
                                                '.'
                                            ) ?> VNĐ
                                        </td>

                                        <td>
                                            <?= date(
                                                'd/m/Y',
                                                strtotime($scholarship['end_date'])
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge text-bg-<?= $group['badge'] ?>">
                                                <?= $group['title'] ?>
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary admin-provider-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#scholarshipModal<?= (int) $scholarship['scholarship_id'] ?>">

                                                <i class="bi bi-eye me-1"></i>
                                                Xem chi tiết
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($group['data'])): ?>
                                    <tr>
                                        <td colspan="6"
                                            class="text-center text-muted py-4">
                                            Không có học bổng trong nhóm này.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- MODAL CHI TIẾT HỌC BỔNG -->
<?php foreach ($modalScholarships as $scholarship): ?>
    <?php
    $scholarshipId = (int) $scholarship['scholarship_id'];
    $modalId = 'scholarshipModal' . $scholarshipId;

    $scholarshipStatus = match ($scholarship['status']) {
        'Pending' => 'Chờ duyệt',
        'Published' => 'Đã phê duyệt',
        'Rejected' => 'Đã từ chối',
        default => $scholarship['status']
    };

    $requirements = \App\Models\Scholarship::getRequirements($scholarshipId);
    $documents = \App\Models\Scholarship::getRequiredDocuments($scholarshipId);

    // Lấy tiêu chí chấm điểm của học bổng
    $criteria = $scholarshipCriteria[$scholarshipId] ?? [];

    // Phân loại tiêu chí chính
    $mainCriteria = array_filter(
        $criteria,
        static fn($item) => (int) $item['is_bonus'] === 0
    );

    // Phân loại tiêu chí điểm cộng
    $bonusCriteria = array_filter(
        $criteria,
        static fn($item) => (int) $item['is_bonus'] === 1
    );

    // Tính tổng trọng số chính
    $mainWeightTotal = array_sum(
        array_column($mainCriteria, 'weight')
    );

    // Tính tổng điểm cộng tối đa
    $bonusWeightTotal = array_sum(
        array_column($bonusCriteria, 'weight')
    );

    // Định dạng điểm và trọng số
    $formatScore = static fn($value): string =>
    rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    ?>

    <div class="modal fade"
        id="<?= $modalId ?>"
        tabindex="-1"
        aria-labelledby="<?= $modalId ?>Label"
        aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header admin-provider-header">
                    <div class="admin-provider-heading">
                        <div class="admin-provider-logo-placeholder">
                            <i class="bi bi-mortarboard"></i>
                        </div>

                        <h5 class="modal-title admin-provider-title"
                            id="<?= $modalId ?>Label">
                            <?= htmlspecialchars(
                                $scholarship['scholarship_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h5>
                    </div>

                    <button
                        type="button"
                        class="btn-close admin-provider-close"
                        data-bs-dismiss="modal"
                        aria-label="Đóng">
                    </button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <?php
                        $fields = [
                            'Nhà cung cấp' =>
                            $scholarship['provider_name'],
                            'Tổ chức' =>
                            $scholarship['organization'],
                            'Số tiền học bổng' =>
                            number_format(
                                (float) $scholarship['amount'],
                                0,
                                ',',
                                '.'
                            ) . ' VNĐ',
                            'Ngày bắt đầu' =>
                            date('d/m/Y', strtotime($scholarship['start_date'])),
                            'Hạn nộp' =>
                            date('d/m/Y', strtotime($scholarship['end_date'])),
                            'Ngày tạo' =>
                            date('d/m/Y', strtotime($scholarship['created_at']))
                        ];
                        ?>

                        <?php foreach ($fields as $label => $value): ?>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars(
                                        (string) ($value ?: 'Chưa cập nhật'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr>

                    <h6 class="fw-bold">Mô tả học bổng</h6>
                    <p class="lh-lg" style="white-space: pre-line;"><?= htmlspecialchars(
                                                                        $scholarship['description'] ?? '',
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?></p>

                    <hr>

                    <h6 class="fw-bold mb-3">Điều kiện ứng tuyển</h6>

                    <?php if ($requirements !== false): ?>
                        <div class="row g-3">
                            <?php
                            $requirementFields = [
                                'GPA tối thiểu' => $requirements['required_gpa'],
                                'Năm học yêu cầu' => $requirements['required_year'],
                                'Ngành học' => $requirements['required_major']
                            ];
                            ?>

                            <?php foreach ($requirementFields as $label => $value): ?>
                                <div class="col-md-6">
                                    <div class="text-muted small mb-1">
                                        <?= $label ?>
                                    </div>
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars(
                                            (string) ($value !== null && $value !== ''
                                                ? $value
                                                : 'Không yêu cầu'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">
                            Chưa có thông tin điều kiện ứng tuyển.
                        </p>
                    <?php endif; ?>

                    <hr>

                    <h6 class="fw-bold mb-3">Giấy tờ cần nộp</h6>

                    <?php if (!empty($documents)): ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($documents as $document): ?>
                                <div class="border rounded-3 p-3">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="fw-semibold">
                                            <?= htmlspecialchars(
                                                $document['document_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                        <span class="badge <?= (int) $document['is_required'] === 1
                                                                ? 'text-bg-danger'
                                                                : 'text-bg-secondary' ?>">
                                            <?= (int) $document['is_required'] === 1
                                                ? 'Bắt buộc'
                                                : 'Không bắt buộc' ?>
                                        </span>
                                    </div>

                                    <?php if (!empty($document['description'])): ?>
                                        <p class="text-muted small mt-2 mb-0">
                                            <?= htmlspecialchars(
                                                $document['description'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">
                            Chưa có danh sách giấy tờ yêu cầu.
                        </p>
                    <?php endif; ?>

                    <hr class="my-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-list-check me-2"></i>
                        Tiêu chí chấm điểm
                    </h6>

                    <?php if (empty($criteria)): ?>

                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Học bổng này chưa được thiết lập tiêu chí chấm điểm.
                        </div>

                    <?php else: ?>

                        <p class="text-muted small mb-3">
                            Các tiêu chí đánh giá hồ sơ ứng tuyển
                            do nhà cung cấp thiết lập.
                        </p>

                        <!-- TIÊU CHÍ CHÍNH -->
                        <h6 class="fw-semibold mb-3">
                            Tiêu chí chính
                        </h6>

                        <?php if (!empty($mainCriteria)): ?>

                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tiêu chí</th>
                                            <th>Giấy tờ minh chứng</th>
                                            <th class="text-center">Thang điểm</th>
                                            <th class="text-center">Trọng số</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($mainCriteria as $criterion): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold">
                                                        <?= htmlspecialchars(
                                                            $criterion['criteria_name'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>
                                                    </div>

                                                    <?php if ($criterion['criteria_code'] === 'GPA'): ?>
                                                        <div class="text-muted small">
                                                            Tự động tính điểm
                                                        </div>
                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars(
                                                        $criterion['document_name']
                                                            ?? ($criterion['criteria_code'] === 'GPA'
                                                                ? 'GPA trong hồ sơ ứng tuyển'
                                                                : 'Chưa có minh chứng'),
                                                        ENT_QUOTES,
                                                        'UTF-8'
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

                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="3" class="fw-semibold">
                                                Tổng trọng số
                                            </td>

                                            <td class="text-center fw-bold
                            <?= abs($mainWeightTotal - 100) < 0.00001
                                ? 'text-success'
                                : 'text-danger' ?>">

                                                <?= $formatScore($mainWeightTotal) ?>%
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                        <?php else: ?>

                            <p class="text-muted small">
                                Chưa có tiêu chí chính.
                            </p>

                        <?php endif; ?>


                        <!-- TIÊU CHÍ ĐIỂM CỘNG -->
                        <h6 class="fw-semibold mt-4 mb-3">
                            Tiêu chí điểm cộng
                        </h6>

                        <?php if (!empty($bonusCriteria)): ?>

                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tiêu chí</th>
                                            <th>Giấy tờ minh chứng</th>
                                            <th class="text-center">Thang điểm</th>
                                            <th class="text-center">Điểm cộng tối đa</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($bonusCriteria as $criterion): ?>
                                            <tr>
                                                <td class="fw-semibold">
                                                    <?= htmlspecialchars(
                                                        $criterion['criteria_name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars(
                                                        $criterion['document_name']
                                                            ?? 'Chưa có minh chứng',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </td>

                                                <td class="text-center">
                                                    <?= $formatScore($criterion['max_score']) ?>
                                                </td>

                                                <td class="text-center text-success fw-semibold">
                                                    +<?= $formatScore($criterion['weight']) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>

                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="3" class="fw-semibold">
                                                Tổng điểm cộng tối đa
                                            </td>

                                            <td class="text-center text-success fw-bold">
                                                +<?= $formatScore($bonusWeightTotal) ?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="bg-light rounded-3 p-3 small text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Sinh viên không có minh chứng không bắt buộc
                                sẽ không được cộng điểm nhưng không bị trừ điểm chính.
                            </div>

                        <?php else: ?>

                            <p class="text-muted small mb-0">
                                Học bổng không có tiêu chí điểm cộng.
                            </p>

                        <?php endif; ?>

                    <?php endif; ?>
                </div>

                <div class="modal-footer d-flex justify-content-between align-items-center">

                    <span class="text-muted small">
                        Trạng thái:
                        <?= htmlspecialchars($scholarshipStatus, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <?php if ($scholarship['status'] === 'Pending'): ?>

                        <div class="d-flex gap-2">

                            <form method="POST"
                                action="/admin/scholarships/review"
                                onsubmit="return confirm('Bạn có chắc muốn từ chối học bổng này?')">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden"
                                    name="scholarship_id"
                                    value="<?= (int) $scholarship['scholarship_id'] ?>">

                                <input type="hidden" name="action" value="reject">


                                <button
                                    type="button"
                                    class="btn btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rejectScholarshipModal<?= $scholarshipId ?>"
                                    data-bs-dismiss="modal">
                                    <i class="bi bi-x-circle me-1"></i>
                                    Từ chối
                                </button>

                            </form>

                            <form method="POST"
                                action="/admin/scholarships/review"
                                onsubmit="return confirm('Bạn có chắc muốn phê duyệt học bổng này?')">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden"
                                    name="scholarship_id"
                                    value="<?= (int) $scholarship['scholarship_id'] ?>">

                                <input type="hidden" name="action" value="approve">

                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Phê duyệt
                                </button>
                            </form>

                        </div>

                    <?php else: ?>

                        <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            Đóng
                        </button>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($pendingScholarships as $scholarship): ?>
    <?php $id = (int) $scholarship['scholarship_id']; ?>

    <div class="modal fade"
        id="rejectScholarshipModal<?= $id ?>"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <form method="POST"
                    action="/admin/scholarships/review">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            Từ chối học bổng
                        </h5>
                        <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Đóng"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-3">
                            Học bổng:
                            <strong>
                                <?= htmlspecialchars(
                                    $scholarship['scholarship_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>
                        </p>

                        <label for="reason<?= $id ?>"
                            class="form-label fw-semibold">
                            Lý do từ chối
                            <span class="text-danger">*</span>
                        </label>

                        <textarea
                            id="reason<?= $id ?>"
                            name="rejection_reason"
                            class="form-control"
                            rows="4"
                            maxlength="1000"
                            required
                            placeholder="Nhập lý do để nhà cung cấp biết và điều chỉnh..."></textarea>
                    </div>

                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                            Hủy
                        </button>

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                        $_SESSION['csrf_token'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">

                        <input type="hidden"
                            name="scholarship_id"
                            value="<?= $id ?>">

                        <input type="hidden"
                            name="action"
                            value="reject">

                        <button type="submit"
                            class="btn btn-danger">
                            Xác nhận từ chối
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
<?php endforeach; ?>


<!-- QUẢN LÝ HỌC BỔNG -->
<section data-admin-panel="scholarships" hidden>

    <div class="mb-4">

        <h2 class="h4 fw-bold">
            Quản lý học bổng
        </h2>

        <p class="text-muted mb-0">
            Theo dõi học bổng và tiến độ xét tuyển trong hệ thống.
        </p>

    </div>

    <?php

    // Danh sách nhà cung cấp dùng cho bộ lọc
    $managementProviders = [];

    foreach ($managedScholarships as $item) {

        $managementProviders[(int) $item['user_id']] = $item['organization']
            ?: $item['provider_name']
            ?: 'Chưa cập nhật';
    }

    asort($managementProviders);

    ?>

    <!-- Thống kê học bổng -->
    <div class="row g-3 mb-4">

        <?php

        $managementCards = [

            [
                'Tổng học bổng',
                'bi-mortarboard',
                count($managedScholarships)
            ],

            [
                'Đang nhận hồ sơ',
                'bi-calendar-check',
                $scholarshipStats['Open'] ?? 0
            ],

            [
                'Đã hết hạn',
                'bi-calendar-x',
                $scholarshipStats['Expired'] ?? 0
            ],

            [
                'Đã công bố kết quả',
                'bi-megaphone',
                $stats['published_results'] ?? 0
            ]

        ];

        ?>

        <?php foreach ($managementCards as $card): ?>

            <div class="col-6 col-xl-3">

                <div class="admin-stat-card h-100">

                    <div class="admin-stat-icon">

                        <i class="bi <?= $card[1] ?>"></i>

                    </div>

                    <p class="text-muted mb-1">

                        <?= $card[0] ?>

                    </p>

                    <h3 class="h3 fw-bold mb-0">

                        <?= (int) $card[2] ?>

                    </h3>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <div class="admin-section-card">

        <!-- Bộ lọc -->
        <div class="row g-3 mb-4">

            <div class="col-12 col-lg-4">

                <label
                    for="adminScholarshipSearch"
                    class="form-label fw-semibold small">

                    Tìm kiếm

                </label>

                <div class="input-group">

                    <span class="input-group-text bg-white">

                        <i class="bi bi-search"></i>

                    </span>

                    <input
                        type="search"
                        id="adminScholarshipSearch"
                        class="form-control"
                        placeholder="Nhập tên học bổng...">

                </div>

            </div>

            <div class="col-12 col-md-6 col-lg-3">

                <label
                    for="adminProviderFilter"
                    class="form-label fw-semibold small">

                    Nhà cung cấp

                </label>

                <select
                    id="adminProviderFilter"
                    class="form-select">

                    <option value="">
                        Tất cả nhà cung cấp
                    </option>

                    <?php foreach (
                        $managementProviders as $id => $name
                    ): ?>

                        <option value="<?= (int) $id ?>">

                            <?= $adminEscape($name) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12 col-md-6 col-lg-3">

                <label
                    for="adminScholarshipStatus"
                    class="form-label fw-semibold small">

                    Trạng thái

                </label>

                <select
                    id="adminScholarshipStatus"
                    class="form-select">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <?php foreach (
                        $managementStatusLabels as $key => $info
                    ): ?>

                        <option value="<?= $key ?>">

                            <?= $info[0] ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12 col-lg-2 d-flex align-items-end">

                <button
                    type="button"
                    id="adminResetScholarshipFilters"
                    class="btn btn-outline-primary
                           admin-provider-btn w-100">

                    <i class="bi bi-arrow-clockwise me-1"></i>
                    Đặt lại

                </button>

            </div>

        </div>

        <!-- Danh sách học bổng -->
        <div class="d-flex justify-content-between
                    align-items-center mb-3">

            <h3 class="h6 fw-bold mb-0">
                Danh sách học bổng
            </h3>

            <span class="text-muted small">

                Hiển thị

                <strong id="adminScholarshipCount">

                    <?= count($managedScholarships) ?>

                </strong>

                / <?= count($managedScholarships) ?> học bổng

            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle
                          mb-0 admin-management-table">

                <thead class="table-light">

                    <tr>

                        <th>Học bổng</th>
                        <th>Nhà cung cấp</th>
                        <th>Giá trị</th>
                        <th>Hạn nộp</th>
                        <th>Trạng thái</th>
                        <th>Hồ sơ</th>
                        <th>Công bố kết quả</th>
                        <th class="text-center">Thao tác</th>

                    </tr>

                </thead>

                <tbody id="adminScholarshipRows">

                    <?php foreach (
                        $managedScholarships as $item
                    ): ?>

                        <?php

                        $id = (int) $item['scholarship_id'];

                        $providerName =
                            $item['organization']
                            ?: $item['provider_name']
                            ?: 'Chưa cập nhật';

                        $statusInfo =
                            $managementStatusLabels[$item['management_status']] ?? ['Khác', 'secondary'];

                        $applicationCount =
                            (int) $item['application_count'];

                        $reviewedCount =
                            (int) $item['reviewed_count'];

                        $isResultPublished =
                            !empty($item['results_published_at']);

                        $progress = $applicationCount > 0

                            ? min(
                                100,
                                round(
                                    $reviewedCount
                                        / $applicationCount
                                        * 100
                                )
                            )

                            : 0;

                        ?>

                        <tr
                            data-admin-scholarship-row
                            data-name="<?= $adminEscape(
                                            $item['scholarship_name']
                                        ) ?>"
                            data-provider="<?= (int) $item['user_id'] ?>"
                            data-provider-name="<?= $adminEscape(
                                                    $providerName
                                                ) ?>"
                            data-status="<?= $adminEscape(
                                                $item['management_status']
                                            ) ?>">

                            <!-- Tên học bổng -->
                            <td class="admin-scholarship-name">

                                <div class="fw-semibold">

                                    <?= $adminEscape(
                                        $item['scholarship_name']
                                    ) ?>

                                </div>

                                <div class="small text-muted mt-1">

                                    Ngày tạo:

                                    <?= date(
                                        'd/m/Y',
                                        strtotime($item['created_at'])
                                    ) ?>

                                </div>

                            </td>

                            <!-- Nhà cung cấp -->
                            <td>

                                <?= $adminEscape($providerName) ?>

                            </td>

                            <!-- Giá trị học bổng -->
                            <td class="text-nowrap fw-semibold">

                                <?= number_format(
                                    (float) $item['amount'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                            <!-- Hạn nộp -->
                            <td class="text-nowrap">

                                <?= date(
                                    'd/m/Y',
                                    strtotime($item['end_date'])
                                ) ?>

                            </td>

                            <!-- Trạng thái -->
                            <td>

                                <span class="badge text-bg-<?= $statusInfo[1] ?>">

                                    <?= $statusInfo[0] ?>

                                </span>

                            </td>

                            <!-- Tiến độ chấm điểm -->
                            <td>

                                <div class="admin-review-progress">

                                    <div class="small fw-semibold">

                                        <?= $reviewedCount ?>
                                        /
                                        <?= $applicationCount ?>

                                        đã chấm

                                    </div>

                                    <div class="progress mt-2"
                                        role="progressbar"
                                        aria-label="Tiến độ chấm điểm"
                                        aria-valuenow="<?= $progress ?>"
                                        aria-valuemin="0"
                                        aria-valuemax="100">

                                        <div class="progress-bar"
                                            style="width:<?= $progress ?>%">

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <!-- Công bố kết quả -->
                            <td>

                                <?php if ($isResultPublished): ?>

                                    <span class="badge text-bg-success">
                                        Đã công bố
                                    </span>

                                    <div class="small text-muted mt-1">

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $item['results_published_at']
                                            )
                                        ) ?>

                                    </div>

                                <?php else: ?>

                                    <span class="text-muted small">

                                        Chưa công bố

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Thao tác -->
                            <td>

                                <div class="d-flex flex-column gap-2">

                                    <?php if (
                                        in_array(
                                            $item['status'],
                                            ['Pending', 'Published', 'Rejected'],
                                            true
                                        ) && !empty($item['provider_name'])
                                    ): ?>

                                        <button
                                            type="button"
                                            class="btn btn-sm
                                                   btn-outline-primary
                                                   admin-provider-btn
                                                   text-nowrap"
                                            data-bs-toggle="modal"
                                            data-bs-target="#scholarshipModal<?= $id ?>">

                                            <i class="bi bi-eye me-1"></i>
                                            Chi tiết

                                        </button>

                                    <?php endif; ?>

                                    <button
                                        type="button"
                                        class="btn btn-sm
                                               btn-outline-primary
                                               admin-provider-btn
                                               text-nowrap"
                                        data-bs-toggle="modal"
                                        data-bs-target="#managementModal<?= $id ?>">

                                        <i class="bi bi-bar-chart me-1"></i>
                                        Tiến độ

                                    </button>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="adminScholarshipEmpty"
                        <?= !empty($managedScholarships)
                            ? 'hidden'
                            : '' ?>>

                        <td colspan="8"
                            class="text-center text-muted py-5">

                            <i class="bi bi-search fs-3 d-block mb-2"></i>

                            Không tìm thấy học bổng phù hợp.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>

</section>

<!-- MODAL THEO DÕI TIẾN ĐỘ XÉT TUYỂN -->
<?php foreach ($managedScholarships as $item): ?>

    <?php

    $id = (int) $item['scholarship_id'];

    $statusInfo =
        $managementStatusLabels[$item['management_status']] ?? ['Khác', 'secondary'];

    $isResultPublished =
        !empty($item['results_published_at']);

    ?>

    <div
        class="modal fade"
        id="managementModal<?= $id ?>"
        tabindex="-1"
        aria-labelledby="managementTitle<?= $id ?>"
        aria-hidden="true">

        <div class="modal-dialog modal-lg
                    modal-dialog-centered
                    modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5
                        class="modal-title fw-bold"
                        id="managementTitle<?= $id ?>">

                        Tiến độ xét tuyển

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Đóng">
                    </button>

                </div>

                <div class="modal-body">

                    <h5 class="fw-bold mb-2">

                        <?= $adminEscape(
                            $item['scholarship_name']
                        ) ?>

                    </h5>

                    <span class="badge text-bg-<?= $statusInfo[1] ?>">

                        <?= $statusInfo[0] ?>

                    </span>

                    <hr>

                    <h6 class="fw-bold mb-3">
                        Tình hình hồ sơ ứng tuyển
                    </h6>

                    <div class="row g-3">

                        <?php

                        $progressCards = [

                            [
                                'Tổng hồ sơ',
                                $item['application_count']
                            ],

                            [
                                'Chưa chấm',
                                $item['submitted_count']
                            ],

                            [
                                'Đang chấm',
                                $item['under_review_count']
                            ],

                            [
                                'Đã chấm',
                                $item['reviewed_count']
                            ]

                        ];

                        ?>

                        <?php foreach ($progressCards as $card): ?>

                            <div class="col-6 col-md-3">

                                <div class="admin-management-stat">

                                    <div class="small text-muted">

                                        <?= $card[0] ?>

                                    </div>

                                    <strong>

                                        <?= (int) $card[1] ?>

                                    </strong>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <hr>

                    <h6 class="fw-bold mb-3">
                        Kết quả xét chọn
                    </h6>

                    <?php if ($isResultPublished): ?>

                        <div class="alert alert-success small">

                            <i class="bi bi-check-circle me-1"></i>

                            Nhà cung cấp đã công bố kết quả vòng hồ sơ.

                        </div>

                        <div class="row g-3 mb-4">

                            <div class="col-6">

                                <div class="admin-management-stat">

                                    <div class="small text-muted">
                                        Được mời phỏng vấn
                                    </div>

                                    <strong class="text-success">

                                        <?= (int) $item['passed_count'] ?>

                                    </strong>

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="admin-management-stat">

                                    <div class="small text-muted">
                                        Không được chọn
                                    </div>

                                    <strong class="text-danger">

                                        <?= (int) $item['failed_count'] ?>

                                    </strong>

                                </div>

                            </div>

                        </div>

                        <h6 class="fw-bold mb-3">
                            Thông tin phỏng vấn
                        </h6>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <div class="small text-muted">
                                    Ngày công bố kết quả
                                </div>

                                <div class="fw-semibold">

                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime(
                                            $item['results_published_at']
                                        )
                                    ) ?>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="small text-muted">
                                    Thời gian phỏng vấn
                                </div>

                                <div class="fw-semibold">

                                    <?= !empty($item['interview_at'])
                                        ? date(
                                            'd/m/Y H:i',
                                            strtotime($item['interview_at'])
                                        )
                                        : 'Chưa cập nhật' ?>

                                </div>

                            </div>

                            <div class="col-12">

                                <div class="small text-muted">
                                    Địa điểm / Hình thức
                                </div>

                                <div class="fw-semibold text-break">

                                    <?= nl2br($adminEscape(
                                        $item['interview_location']
                                            ?: 'Chưa cập nhật'
                                    )) ?>

                                </div>

                            </div>

                        </div>

                        <hr>

                        <h6 class="fw-bold">
                            Tiến độ gửi email
                        </h6>

                        <?php

                        $emailTotal =
                            (int) $item['passed_count']
                            + (int) $item['failed_count'];

                        $emailSent =
                            (int) $item['email_sent_count'];

                        $emailPercent = $emailTotal > 0

                            ? min(
                                100,
                                round(
                                    $emailSent / $emailTotal * 100
                                )
                            )

                            : 0;

                        ?>

                        <div class="d-flex justify-content-between
                                    small text-muted mb-2">

                            <span>Email đã gửi</span>

                            <strong>

                                <?= $emailSent ?>
                                /
                                <?= $emailTotal ?>

                            </strong>

                        </div>

                        <div class="progress admin-email-progress"
                            role="progressbar"
                            aria-label="Tiến độ gửi email kết quả"
                            aria-valuenow="<?= $emailPercent ?>"
                            aria-valuemin="0"
                            aria-valuemax="100">

                            <div class="progress-bar"
                                style="width:<?= $emailPercent ?>%">

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-light border mb-0">

                            <i class="bi bi-info-circle me-1"></i>

                            <?php if (
                                $item['management_status'] !== 'Expired'
                            ): ?>

                                Học bổng chưa đủ điều kiện về trạng thái
                                hoặc thời hạn để công bố kết quả.

                            <?php elseif (
                                (int) $item['application_count'] === 0
                            ): ?>

                                Học bổng chưa có hồ sơ ứng tuyển.

                            <?php elseif (
                                (int) $item['reviewed_count']
                                < (int) $item['application_count']
                            ): ?>

                                Nhà cung cấp chưa hoàn tất chấm điểm
                                tất cả hồ sơ.

                            <?php else: ?>

                                Đã ghi nhận tất cả hồ sơ ở trạng thái
                                đã chấm. Nhà cung cấp chưa công bố kết quả.

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                    <?php if (
                        $item['status'] === 'Rejected' &&
                        !empty($item['rejection_reason'])
                    ): ?>

                        <hr>

                        <h6 class="fw-bold">
                            Lý do từ chối học bổng
                        </h6>

                        <p class="text-muted mb-0">

                            <?= nl2br($adminEscape(
                                $item['rejection_reason']
                            )) ?>

                        </p>

                    <?php endif; ?>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Đóng

                    </button>

                </div>

            </div>

        </div>

    </div>

<?php endforeach; ?>

<!-- Tìm kiếm và lọc học bổng -->
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const searchInput =
            document.getElementById('adminScholarshipSearch');

        const providerFilter =
            document.getElementById('adminProviderFilter');

        const statusFilter =
            document.getElementById('adminScholarshipStatus');

        const resetButton =
            document.getElementById('adminResetScholarshipFilters');

        const countElement =
            document.getElementById('adminScholarshipCount');

        const emptyRow =
            document.getElementById('adminScholarshipEmpty');

        const rows = Array.from(
            document.querySelectorAll(
                '[data-admin-scholarship-row]'
            )
        );

        if (
            !searchInput ||
            !providerFilter ||
            !statusFilter ||
            !resetButton ||
            !countElement ||
            !emptyRow
        ) {
            return;
        }

        // Hỗ trợ tìm kiếm tiếng Việt có dấu và không dấu
        function normalize(value) {

            return String(value ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .trim();
        }

        function filterScholarships() {

            const keyword =
                normalize(searchInput.value);

            const provider =
                providerFilter.value;

            const status =
                statusFilter.value;

            let visibleCount = 0;

            rows.forEach(row => {

                const name =
                    normalize(row.dataset.name);

                const providerName =
                    normalize(row.dataset.providerName);

                const matchesKeyword =
                    keyword === '' ||
                    name.includes(keyword) ||
                    providerName.includes(keyword);

                const matchesProvider =
                    provider === '' ||
                    row.dataset.provider === provider;

                const matchesStatus =
                    status === '' ||
                    row.dataset.status === status;

                const visible =
                    matchesKeyword &&
                    matchesProvider &&
                    matchesStatus;

                row.hidden = !visible;

                if (visible) {
                    visibleCount++;
                }
            });

            countElement.textContent =
                visibleCount;

            emptyRow.hidden =
                visibleCount !== 0;
        }

        searchInput.addEventListener(
            'input',
            filterScholarships
        );

        providerFilter.addEventListener(
            'change',
            filterScholarships
        );

        statusFilter.addEventListener(
            'change',
            filterScholarships
        );

        resetButton.addEventListener('click', function() {

            searchInput.value = '';

            providerFilter.value = '';

            statusFilter.value = '';

            filterScholarships();
        });

        filterScholarships();
    });
</script>