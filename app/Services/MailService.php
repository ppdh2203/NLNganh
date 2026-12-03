<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

class MailService
{
    // Gửi email qua SMTP
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        ?string $senderName = null,
        ?string $replyTo = null
    ): bool {
        try {

            $mail = new PHPMailer(true);

            // Cấu hình SMTP
            $mail->isSMTP();

            $mail->Host =
                $_ENV['MAIL_HOST']
                ?? 'smtp.gmail.com';

            $mail->SMTPAuth = true;

            $mail->Username =
                $_ENV['MAIL_USERNAME'] ?? '';

            $mail->Password =
                $_ENV['MAIL_PASSWORD'] ?? '';

            $encryption = strtolower(
                $_ENV['MAIL_ENCRYPTION'] ?? 'tls'
            );

            $mail->SMTPSecure =
                $encryption === 'ssl'
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->Port = (int) (
                $_ENV['MAIL_PORT'] ?? 587
            );

            // Cấu hình chung
            $mail->CharSet = 'UTF-8';

            $mail->Timeout = 15;

            // Địa chỉ và tên người gửi
            $mail->setFrom(
                $_ENV['MAIL_FROM_ADDRESS'] ?? '',
                $senderName
                    ?? ($_ENV['MAIL_FROM_NAME']
                    ?? 'Scholarship')
            );

            // Địa chỉ người nhận
            $mail->addAddress(
                $toEmail,
                $toName
            );

            // Địa chỉ phản hồi của Provider
            if (
                $replyTo !== null &&
                filter_var(
                    $replyTo,
                    FILTER_VALIDATE_EMAIL
                )
            ) {
                $mail->addReplyTo(
                    $replyTo,
                    $senderName ?? ''
                );
            }

            // Nội dung email
            $mail->isHTML(true);

            $mail->Subject = $subject;

            $mail->Body = $htmlBody;

            $mail->AltBody = html_entity_decode(
                strip_tags($htmlBody),
                ENT_QUOTES,
                'UTF-8'
            );

            return $mail->send();

        } catch (Throwable $e) {

            error_log(
                'Mail sending failed: '
                . $e->getMessage()
            );

            return false;
        }
    }

    // Gửi email xác nhận nộp hồ sơ thành công
    public static function sendApplicationSuccess(
        string $studentEmail,
        string $studentName,
        string $providerName,
        string $scholarshipName,
        int $applicationId,
        string $submittedAt,
        string $applicationUrl,
        ?string $providerEmail = null
    ): bool {
        ob_start();

        try {

            require dirname(__DIR__)
                . '/Views/emails/application_success.php';

            $htmlBody = (string) ob_get_clean();

        } catch (Throwable $e) {

            ob_end_clean();

            error_log(
                'Email template failed: '
                . $e->getMessage()
            );

            return false;
        }

        return self::send(
            $studentEmail,
            $studentName,
            'Xác nhận nộp hồ sơ - '
                . $scholarshipName,
            $htmlBody,
            $providerName,
            $providerEmail
        );
    }

    // ==========================================
    // GỬI EMAIL KẾT QUẢ XÉT CHỌN
    // ==========================================

    public static function sendSelectionResult(
        array $data
    ): bool {
        $selectionStatus =
            $data['selection_status'] ?? '';

        if (!in_array(
            $selectionStatus,
            ['Passed', 'Failed'],
            true
        )) {
            return false;
        }

        $studentEmail =
            (string) ($data['student_email'] ?? '');

        if (!filter_var(
            $studentEmail,
            FILTER_VALIDATE_EMAIL
        )) {
            return false;
        }

        $studentName =
            (string) $data['student_name'];

        $providerName =
            (string) $data['provider_name'];

        $scholarshipName =
            (string) $data['scholarship_name'];

        $providerEmail =
            $data['provider_email'] ?? null;

        $interviewLocation =
            (string) ($data['interview_location'] ?? '');

        $interviewDate = '';
        $interviewTime = '';

        $isPassed = $selectionStatus === 'Passed';

        if ($isPassed) {

            try {

                if (empty($data['interview_at'])) {
                    return false;
                }

                $interview = new \DateTimeImmutable(
                    $data['interview_at'],
                    new \DateTimeZone(
                        'Asia/Ho_Chi_Minh'
                    )
                );

                $interviewDate =
                    $interview->format('d/m/Y');

                $interviewTime =
                    $interview->format('H:i');

            } catch (Throwable $e) {

                error_log(
                    'Invalid interview date: '
                    . $e->getMessage()
                );

                return false;
            }
        }

        // Chọn mẫu email theo kết quả xét chọn
        $template = $isPassed
            ? 'selection_passed.php'
            : 'selection_failed.php';

        $subject = $isPassed
            ? 'Thư mời phỏng vấn - ' . $scholarshipName
            : 'Thông báo kết quả xét duyệt - '
                . $scholarshipName;

        ob_start();

        try {

            require dirname(__DIR__)
                . '/Views/emails/'
                . $template;

            $htmlBody = (string) ob_get_clean();

        } catch (Throwable $e) {

            ob_end_clean();

            error_log(
                'Selection email template failed: '
                . $e->getMessage()
            );

            return false;
        }

        // Gửi riêng cho từng sinh viên
        return self::send(
            $studentEmail,
            $studentName,
            $subject,
            $htmlBody,
            $providerName,
            $providerEmail
        );
    }
}