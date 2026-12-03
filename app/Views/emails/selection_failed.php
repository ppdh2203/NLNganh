<?php

declare(strict_types=1);

/** @var string $studentName */
/** @var string $scholarshipName */
/** @var string $providerName */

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

    <title>Thông báo kết quả xét duyệt</title>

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

                                THÔNG BÁO KẾT QUẢ XÉT DUYỆT

                            </div>

                        </td>

                    </tr>

                    <!-- Nội dung -->
                    <tr>

                        <td style="padding:30px;">

                            <h2 style="
                                color:#3C3394;
                                font-size:23px;
                                margin:0 0 18px;
                            ">

                                Kết quả xét duyệt hồ sơ

                            </h2>

                            <p>

                                Thân gửi

                                <strong>

                                    <?= $e($studentName) ?>

                                </strong>,

                            </p>

                            <p>

                                Cảm ơn bạn đã dành thời gian
                                chuẩn bị và nộp hồ sơ ứng tuyển
                                chương trình

                                <strong>

                                    <?= $e($scholarshipName) ?>

                                </strong>.

                            </p>

                            <table role="presentation"
                                width="100%"
                                cellspacing="0"
                                cellpadding="0"
                                style="
                                    background-color:#F8F7FC;
                                    border:1px solid #E7E4F0;
                                    border-radius:8px;
                                    margin:20px 0;
                                ">

                                <tr>

                                    <td style="padding:20px;">

                                        Sau quá trình xem xét
                                        và đánh giá hồ sơ,
                                        chúng tôi rất tiếc
                                        phải thông báo rằng bạn

                                        <strong>

                                            chưa được lựa chọn
                                            tham gia vòng phỏng vấn

                                        </strong>

                                        của chương trình lần này.

                                    </td>

                                </tr>

                            </table>

                            <p>

                                Chúng tôi trân trọng những
                                nỗ lực và sự quan tâm của bạn
                                dành cho chương trình học bổng.

                            </p>

                            <p>

                                Hy vọng bạn sẽ tiếp tục theo đuổi
                                những mục tiêu học tập của mình
                                và tìm được nhiều cơ hội phù hợp
                                trong tương lai.

                            </p>

                            <p>

                                Chúc bạn nhiều sức khỏe
                                và thành công.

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