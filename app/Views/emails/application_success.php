<?php

/**
 * @var string $studentEmail
 * @var string $studentName
 * @var string $providerName
 * @var string $scholarshipName
 * @var int $applicationId
 * @var string $submittedAt
 * @var string $applicationUrl
 * @var string|null $providerEmail
 */

$escape = static fn($value): string =>
htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Xác nhận nộp hồ sơ thành công</title>
</head>

<body style="margin:0;padding:20px;background:#F8F7FC;
             font-family:Arial,sans-serif;color:#25233A;">

    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:600px;background:#FFFFFF;
                       border-radius:12px;overflow:hidden;
                       border:1px solid #E7E4F0;">

                    <tr>
                        <td style="background:#6052db;padding:30px;
                                   color:#FFFFFF;text-align:center;">

                            <h1 style="margin:0;font-size:26px;">
                                Scholarship
                            </h1>

                            <p style="margin:12px 0 0;font-size:16px;">
                                XÁC NHẬN NỘP HỒ SƠ THÀNH CÔNG
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="padding:30px;font-size:15px;
                                   line-height:1.7;">

                            <p>
                                Kính gửi
                                <strong><?= $escape($studentName) ?></strong>,
                            </p>

                            <p>
                                <strong><?= $escape($providerName) ?></strong>
                                xin xác nhận đã tiếp nhận thành công hồ sơ
                                ứng tuyển học bổng của bạn.
                            </p>

                            <table width="100%" cellpadding="12"
                                cellspacing="0"
                                style="background:#F0EEFF;
                                          border-radius:8px;">

                                <tr>
                                    <td>Tên học bổng</td>
                                    <td>
                                        <strong>
                                            <?= $escape($scholarshipName) ?>
                                        </strong>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Mã hồ sơ</td>
                                    <td>
                                        <strong>
                                            #<?= $escape($applicationId) ?>
                                        </strong>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Thời gian nộp</td>
                                    <td><?= $escape($submittedAt) ?></td>
                                </tr>

                                <tr>
                                    <td>Trạng thái</td>
                                    <td style="color:#6052db;">
                                        <strong>Đã tiếp nhận</strong>
                                    </td>
                                </tr>

                            </table>

                            <p>
                                Hồ sơ của bạn sẽ được xem xét và đánh giá
                                dựa trên các tiêu chí xét tuyển của chương
                                trình học bổng.
                            </p>

                            <p>
                                <strong>
                                    Kết quả vòng hồ sơ sẽ được nhà cung cấp
                                    học bổng thông báo trực tiếp qua địa chỉ
                                    email mà bạn đã đăng ký.
                                </strong>

                                Vui lòng thường xuyên kiểm tra hộp thư đến
                                và thư rác để không bỏ lỡ những thông tin
                                quan trọng.
                            </p>
    

                            <p>
                                Cảm ơn bạn đã quan tâm và dành thời gian
                                ứng tuyển. Chúc bạn đạt được kết quả tốt
                                trong quá trình xét tuyển học bổng.
                            </p>

                            <p>
                                Trân trọng,<br>
                                <strong><?= $escape($providerName) ?></strong>
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="background:#F8F7FC;padding:20px;
                                   text-align:center;font-size:12px;
                                   color:#6F6B80;">

                            Email được gửi tự động từ hệ thống Scholarship
                            thay mặt nhà cung cấp học bổng.

                            <br>

                            Đây không phải thông báo kết quả tuyển chọn.

                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>