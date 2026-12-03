<?php

/** @var string $resetUrl */

$url = htmlspecialchars(
    $resetUrl,
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <title>Yêu cầu đặt lại mật khẩu</title>
</head>

<body style="margin:0;
    padding:20px;
    background:#F8F7FC;
    font-family:Arial,sans-serif;
    color:#25233A;">

    <table width="100%"
        cellspacing="0"
        cellpadding="0">

        <tr>

            <td align="center">

                <table width="100%"
                    cellspacing="0"
                    cellpadding="0"
                    style="max-width:600px;
                    background:#FFFFFF;
                    border:1px solid #E7E4F0;
                    border-radius:12px;">

                    <!-- Header -->

                    <tr>

                        <td style="background:#6052db;
                            color:#FFFFFF;
                            padding:28px;
                            text-align:center;">

                            <h1 style="margin:0;
                                font-size:26px;">

                                Scholarship

                            </h1>

                            <p style="margin:12px 0 0;">

                                YÊU CẦU ĐẶT LẠI MẬT KHẨU

                            </p>

                        </td>

                    </tr>

                    <!-- Nội dung -->

                    <tr>

                        <td style="padding:30px;
                            line-height:1.7;">

                            <p>Xin chào,</p>

                            <p>
                                Hệ thống Scholarship đã nhận
                                được yêu cầu đặt lại mật khẩu
                                cho tài khoản của bạn.
                            </p>

                            <p>
                                Vui lòng nhấn nút bên dưới
                                để tạo mật khẩu mới.
                            </p>

                            <p style="text-align:center;
                                margin:28px 0;">

                                <a href="<?= $url ?>"
                                    style="display:inline-block;
                                    background:#6052db;
                                    color:#FFFFFF;
                                    padding:12px 24px;
                                    border-radius:8px;
                                    text-decoration:none;
                                    font-weight:bold;">

                                    Đặt lại mật khẩu

                                </a>

                            </p>

                            <p>
                                Đường dẫn có hiệu lực trong
                                <strong>15 phút</strong>
                                và chỉ sử dụng được một lần.
                            </p>

                            <p>
                                Nếu bạn không thực hiện yêu cầu
                                này, hãy bỏ qua email.
                                Mật khẩu hiện tại của bạn
                                sẽ không thay đổi.
                            </p>

                            <p>
                                Trân trọng,<br>

                                <strong>
                                    Scholarship System
                                </strong>
                            </p>

                        </td>

                    </tr>

                    <!-- Footer -->

                    <tr>

                        <td style="padding:18px;
                            background:#F8F7FC;
                            color:#6F6B80;
                            text-align:center;
                            font-size:12px;">

                            Email được gửi tự động
                            từ hệ thống Scholarship.

                        </td>

                    </tr>

                </table>

            </td>

        </tr>

    </table>

</body>

</html>