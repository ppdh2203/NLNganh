<?php

$scholarships = $scholarships ?? [];
$keyword = $keyword ?? '';
$totalScholarships = (int) ($totalScholarships ?? count($scholarships));
$totalPages = (int) ($totalPages ?? 1);
$currentPage = (int) ($currentPage ?? 1);
$perPage = (int) ($perPage ?? 9);

?>
<main>
    <!-- Giới thiệu trang học bổng -->

    <!-- Banner trang khám phá học bổng -->
    <section class="scholarship-banner">
        <div id="scholarshipBanner"
            class="carousel slide carousel-fade"
            data-bs-ride="carousel"
            data-bs-interval="5000">

            <div class="carousel-indicators">
                <button type="button"
                    data-bs-target="#scholarshipBanner"
                    data-bs-slide-to="0"
                    class="active"
                    aria-current="true"
                    aria-label="Banner 1"></button>

                <button type="button"
                    data-bs-target="#scholarshipBanner"
                    data-bs-slide-to="1"
                    aria-label="Banner 2"></button>
            </div>

            <div class="carousel-inner">

                <!-- Banner 3 -->
                <div class="carousel-item active">
                    <img src="/assets/images/banner3.jpg"
                        class="d-block w-100"
                        alt="Khám phá học bổng">

                    <div class="scholarship-banner-overlay"></div>

                    <div class="carousel-caption scholarship-banner-caption">
                        <h1>Khám phá học bổng</h1>
                        <p>
                            Khám phá những cơ hội học bổng phù hợp,
                            đồng hành cùng bạn trên hành trình học tập.
                        </p>
                    </div>
                </div>

                <!-- Banner 4 -->
                <div class="carousel-item">
                    <img src="/assets/images/banner4.jpg"
                        class="d-block w-100"
                        alt="Cơ hội học bổng dành cho sinh viên">

                    <div class="scholarship-banner-overlay"></div>

                    <div class="carousel-caption scholarship-banner-caption">
                        <h2>Chắp cánh ước mơ</h2>
                        <p>
                            Tiếp cận những cơ hội học bổng,
                            phát triển năng lực và chinh phục tương lai.
                        </p>
                    </div>
                </div>

            </div>

            <button class="carousel-control-prev"
                type="button"
                data-bs-target="#scholarshipBanner"
                data-bs-slide="prev"
                aria-label="Ảnh trước">
                <span class="carousel-control-prev-icon"
                    aria-hidden="true"></span>
            </button>

            <button class="carousel-control-next"
                type="button"
                data-bs-target="#scholarshipBanner"
                data-bs-slide="next"
                aria-label="Ảnh tiếp theo">
                <span class="carousel-control-next-icon"
                    aria-hidden="true"></span>
            </button>
        </div>
    </section>


    <section class="py-5">
        <div class="container">
            <!-- Giao diện tìm kiếm ngữ nghĩa, sẽ tích hợp AI sau -->
            <!-- Tìm kiếm học bổng -->
            <form action="/scholarships" method="GET"
                class="bg-white border rounded-4 p-4 mb-4">

                <h2 class="h5 fw-bold mb-2">Tìm kiếm học bổng</h2>

                <p class="small mb-3" style="color:var(--text-muted);">
                    Tìm theo tên học bổng hoặc mô tả nhu cầu của bạn
                    để khám phá những cơ hội phù hợp.
                </p>
                <div class="d-flex gap-2">
                    <input type="text"
                        name="keyword"
                        class="form-control flex-grow-1"
                        style="min-width:0;"
                        placeholder="Ví dụ: Học bổng CNTT hoặc học bổng cho sinh viên có hoàn cảnh khó khăn..." value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit"
                        class="btn text-white flex-shrink-0 px-4"
                        style="background:var(--primary);">
                        <i class="bi bi-search me-1"></i>
                        Tìm kiếm
                    </button>
                </div>
            </form>

            <!-- Danh sách học bổng -->
            <div id="scholarship-results" class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 fw-bold mb-0">Danh sách học bổng</h2>
                <span class="text-muted">
                    <?= (int) ($totalScholarships ?? 0) ?> học bổng
                </span>
            </div>

            <div class="row g-4">
                <?php foreach (($scholarships ?? []) as $scholarship): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <article class="scholarship-card h-100">
                            <div class="scholarship-card-icon"><i class="bi bi-mortarboard"></i></div>
                            <h3><?= htmlspecialchars($scholarship['scholarship_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="scholarship-provider"><?= htmlspecialchars($scholarship['provider_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="scholarship-info">
                                <span><i class="bi bi-cash-coin"></i> <?= number_format((float)$scholarship['amount'], 0, ',', '.') ?> VND</span>
                                <span>
                                    <i class="bi bi-calendar-event"></i>
                                    Hạn nộp: <?= date('d/m/Y', strtotime($scholarship['end_date'])) ?>
                                </span>
                            </div>
                            <a href="/scholarships/<?= (int)$scholarship['scholarship_id'] ?>" class="scholarship-detail">
                                Xem chi tiết <i class="bi bi-arrow-right"></i>
                            </a>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($scholarships)): ?>

                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-3"></i>

                    <?= empty($keyword)
                        ? 'Hiện chưa có học bổng nào đang nhận hồ sơ.'
                        : 'Không tìm thấy học bổng phù hợp.' ?>
                </div>

            <?php endif; ?>

            <?php if (($totalPages ?? 1) > 1): ?>

                <?php
                // Tạo URL phân trang và giữ nguyên từ khóa
                $pageUrl = static function (int $page) use ($keyword): string {
                    $params = ['page' => $page];

                    if ($keyword !== '') {
                        $params['keyword'] = $keyword;
                    }

                    return htmlspecialchars(
                        '/scholarships?' . http_build_query($params)
                            . '#scholarship-results',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                };

                // Hiển thị trang đầu, trang cuối và các trang lân cận
                $visiblePages = array_unique(array_merge(
                    [1],
                    range(
                        max(1, $currentPage - 2),
                        min($totalPages, $currentPage + 2)
                    ),
                    [$totalPages]
                ));

                sort($visiblePages);
                ?>

                <nav class="scholarship-pagination mt-5"
                    aria-label="Phân trang học bổng">

                    <ul class="pagination justify-content-center flex-wrap">

                        <!-- Trang trước -->
                        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">

                            <?php if ($currentPage > 1): ?>

                                <a class="page-link"
                                    href="<?= $pageUrl($currentPage - 1) ?>"
                                    aria-label="Trang trước">

                                    <i class="bi bi-chevron-left"></i>
                                </a>

                            <?php else: ?>

                                <span class="page-link" aria-disabled="true">
                                    <i class="bi bi-chevron-left"></i>
                                </span>

                            <?php endif; ?>

                        </li>

                        <!-- Danh sách số trang -->
                        <?php $previousPage = 0; ?>

                        <?php foreach ($visiblePages as $i): ?>

                            <?php if ($i - $previousPage > 1): ?>

                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>

                            <?php endif; ?>

                            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">

                                <?php if ($i === $currentPage): ?>

                                    <span class="page-link" aria-current="page">
                                        <?= $i ?>
                                    </span>

                                <?php else: ?>

                                    <a class="page-link"
                                        href="<?= $pageUrl($i) ?>">

                                        <?= $i ?>
                                    </a>

                                <?php endif; ?>

                            </li>

                            <?php $previousPage = $i; ?>

                        <?php endforeach; ?>

                        <!-- Trang tiếp theo -->
                        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">

                            <?php if ($currentPage < $totalPages): ?>

                                <a class="page-link"
                                    href="<?= $pageUrl($currentPage + 1) ?>"
                                    aria-label="Trang tiếp theo">

                                    <i class="bi bi-chevron-right"></i>
                                </a>

                            <?php else: ?>

                                <span class="page-link" aria-disabled="true">
                                    <i class="bi bi-chevron-right"></i>
                                </span>

                            <?php endif; ?>

                        </li>

                    </ul>

                    

                </nav>

            <?php endif; ?>
        </div>
    </section>
</main>