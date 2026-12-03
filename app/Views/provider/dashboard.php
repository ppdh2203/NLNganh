
<main class="student-settings-page provider-overview-page">

    <!-- Dải tiêu đề -->
    <section class="student-settings-hero">
        <div class="container">

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-3">

                <div>
                    <h1 class="h4 fw-bold mt-3 mb-2">
                        TỔNG QUAN
                    </h1>

                    <p class="text-muted mb-0">
                        Theo dõi và quản lý học bổng, hồ sơ ứng tuyển của bạn.
                    </p>
                </div>

                <a href="/provider/scholarships/create"
                    class="btn btn-provider overview-create-btn">

                    <i class="bi bi-plus-circle"></i>
                    Đăng học bổng mới

                </a>

            </div>

        </div>
    </section>

    <!-- Nội dung trang -->
    <section class="student-settings-content provider-dashboard">
        <div class="container">

            <?php
            $cards = [
                ['Tổng học bổng', 'bi-mortarboard', 'total'],
                ['Chờ duyệt', 'bi-hourglass-split', 'pending'],
                ['Đã phê duyệt', 'bi-check-circle', 'published'],
                ['Đã từ chối', 'bi-x-circle', 'rejected']
            ];
            ?>

            <!-- Thống kê học bổng -->
            <div class="row g-3">

                <?php foreach ($cards as $card): ?>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <div class="provider-card h-100">

                            <div class="mb-3">
                                <i class="bi <?= $card[1] ?> fs-3"></i>
                            </div>

                            <p class="text-muted mb-1">
                                <?= $card[0] ?>
                            </p>

                            <h3 class="fw-bold mb-0">
                                <?= number_format(
                                    (int) ($stats[$card[2]] ?? 0)
                                ) ?>
                            </h3>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Các chức năng quản lý -->
            <div class="row g-3 mt-2">

                <!-- Quản lý học bổng -->
                <div class="col-12 col-lg-6">

                    <a href="/provider/scholarships"
                        class="provider-card provider-feature-card h-100">

                        <div class="d-flex justify-content-between
                                    align-items-center mb-3">

                            <i class="bi bi-journal-text fs-3"></i>

                            <i class="bi bi-arrow-right feature-arrow"></i>

                        </div>

                        <h3 class="h5 fw-bold mb-2">
                            Quản lý học bổng
                        </h3>

                        <p class="text-muted mb-0">
                            Xem danh sách và theo dõi trạng thái
                            xét duyệt các học bổng của bạn.
                        </p>

                    </a>

                </div>

                <!-- Quản lý hồ sơ ứng tuyển -->
                <div class="col-12 col-lg-6">

                    <a href="/provider/applications"
                        class="provider-card provider-feature-card h-100">

                        <div class="d-flex justify-content-between
                                    align-items-center mb-3">

                            <i class="bi bi-clipboard-check fs-3"></i>

                            <i class="bi bi-arrow-right feature-arrow"></i>

                        </div>

                        <h3 class="h5 fw-bold mb-2">
                            Quản lý hồ sơ ứng tuyển
                        </h3>

                        <p class="text-muted mb-0">
                            Xem thông tin sinh viên, kiểm tra tài liệu
                            minh chứng và chấm điểm hồ sơ ứng tuyển.
                        </p>

                    </a>

                </div>

            </div>

        </div>
    </section>

</main>
