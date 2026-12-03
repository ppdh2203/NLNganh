<?php

declare(strict_types=1);

/** @var string $studentName */
/** @var string $scholarshipName */
/** @var string $providerName */
/** @var string|null $providerEmail */
/** @var string $interviewDate */
/** @var string $interviewTime */
/** @var string $interviewLocation */

$e = static fn($value): string =>
    htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Thư mời phỏng vấn</title>

</head>

<body style="
    margin:0;
    padding:0;
    background-color:#F8F7FC;
    font-family:Arial,sans-serif;
    color:#25233A;
    font-size:15px;
    line-height:1.7;
">

    <table role="presentation"
        width="100%"
        cellspacing="0"
        cellpadding="0"
        style="background-color:#F8F7FC;">

        <tr>

            <td align="center"
                style="padding:32px 12px;">

                <table role="presentation"
                    width="600"
                    cellspacing="0"
                    cellpadding="0"
                    style="
                        width:100%;
                        max-width:600px;
                        background-color:#FFFFFF;
                        border:1px solid #E7E4F0;
                        border-radius:12px;
                        overflow:hidden;
                    ">

                    <!-- Header -->
                    <tr>

                        <td align="center"
                            style="
                                background-color:#3C3394;
                                padding:30px 20px;
                                color:#FFFFFF;
                            ">

                            <div style="
                                font-size:27px;
                                font-weight:bold;
                                margin-bottom:6px;
                            ">

                                Scholarship

                            </div>

                            <div style="font-size:14px;">

                                THƯ MỜI PHỎNG VẤN

                            </div>

                        </td>

                    </tr>

                    <!-- Nội dung -->
                    <tr>

                        <td style="padding:30px;">

                            <h2 style="
                                color:#15803D;
                                font-size:24px;
                                margin:0 0 18px;
                            ">

                                Chúc mừng bạn!

                            </h2>

                            <p>

                                Thân gửi
                                <strong>
                                    <?= $e($studentName) ?>
                                </strong>,

                            </p>

                            <p>

                                Cảm ơn bạn đã quan tâm và nộp
                                hồ sơ ứng tuyển chương trình

                                <strong>
                                    <?= $e($scholarshipName) ?>
                                </strong>.

                            </p>

                            <p>

                                Chúng tôi vui mừng thông báo
                                rằng bạn đã

                                <strong style="color:#15803D;">

                                    vượt qua vòng xét duyệt hồ sơ

                                </strong>

                                và được lựa chọn tham gia
                                vòng phỏng vấn.

                            </p>

                            <!-- Thông tin phỏng vấn -->
                            <table role="presentation"
                                width="100%"
                                cellspacing="0"
                                cellpadding="0"
                                style="
                                    background-color:#F0EEFF;
                                    border:1px solid #E7E4F0;
                                    border-radius:8px;
                                    margin:24px 0;
                                ">

                                <tr>

                                    <td style="padding:20px;">

                                        <div style="
                                            color:#3C3394;
                                            font-weight:bold;
                                            margin-bottom:14px;
                                        ">

                                            THÔNG TIN PHỎNG VẤN

                                        </div>

                                        <p style="margin:8px 0;">

                                            <strong>Ngày:</strong>

                                            <?= $e($interviewDate) ?>

                                        </p>

                                        <p style="margin:8px 0;">

                                            <strong>
                                                Thời gian bắt đầu:
                                            </strong>

                                            <?= $e($interviewTime) ?>

                                            (GMT+7)

                                        </p>

                                        <p style="margin:8px 0;">

                                            <strong>
                                                Địa điểm/Hình thức:
                                            </strong>

                                            <?= nl2br(
                                                $e($interviewLocation)
                                            ) ?>

                                        </p>

                                        <p style="margin:8px 0;">

                                            <strong>
                                                Đơn vị tổ chức:
                                            </strong>

                                            <?= $e($providerName) ?>

                                        </p>

                                    </td>

                                </tr>

                            </table>

                            <p>

                                Vui lòng chuẩn bị đầy đủ
                                các giấy tờ cần thiết và
                                có mặt đúng thời gian quy định.

                            </p>

                            <?php if (
                                !empty($providerEmail) &&
                                filter_var(
                                    $providerEmail,
                                    FILTER_VALIDATE_EMAIL
                                )
                            ): ?>

                                <p>

                                    Nếu có bất kỳ thắc mắc nào,
                                    bạn có thể liên hệ với
                                    chúng tôi qua email:

                                    <a href="mailto:<?= $e($providerEmail) ?>"
                                        style="color:#6052DB;">

                                        <?= $e($providerEmail) ?>

                                    </a>.

                                </p>

                            <?php endif; ?>

                            <p>

                                Chúc bạn có một buổi phỏng vấn
                                thành công!

                            </p>

                            <p style="margin-bottom:0;">

                                Trân trọng,

                            </p>

                            <strong style="color:#3C3394;">

                                <?= $e($providerName) ?>

                            </strong>

                        </td>

                    </tr>

                    <!-- Footer -->
                    <tr>

                        <td align="center"
                            style="
                                background-color:#F8F7FC;
                                border-top:1px solid #E7E4F0;
                                padding:20px;
                                color:#6F6B80;
                                font-size:12px;
                            ">

                            Scholarship — Hệ thống quản lý học bổng

                            <br>

                            Email được gửi thông qua hệ thống
                            theo yêu cầu của nhà cung cấp học bổng.

                        </td>

                    </tr>

                </table>

            </td>

        </tr>

    </table>

</body>

</html>