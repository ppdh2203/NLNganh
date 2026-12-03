<?php

declare(strict_types=1);

/** @var string $activeTab */
/** @var int $selectedId */

$activeTab = $activeTab ?? 'list';
$selectedId = (int) ($selectedId ?? 0);

$query = $selectedId > 0
    ? '?scholarship_id=' . $selectedId
    : '';

?>

<nav class="nav application-management-tabs mb-4">

    <a href="/provider/applications"
        class="nav-link <?= $activeTab === 'list' ? 'active' : '' ?>">

        <i class="bi bi-clipboard-list"></i>
        Danh sách hồ sơ

    </a>

    <a href="/provider/applications/results<?= $query ?>"
        class="nav-link <?= $activeTab === 'results' ? 'active' : '' ?>">

        <i class="bi bi-trophy"></i>
        Kết quả chấm điểm

    </a>

    <a href="/provider/applications/publish<?= $query ?>"
        class="nav-link <?= $activeTab === 'publish' ? 'active' : '' ?>">

        <i class="bi bi-megaphone"></i>
        Công bố kết quả

    </a>

</nav>