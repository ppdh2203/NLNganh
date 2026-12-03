<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use ZipArchive;
use RuntimeException;

class ExcelService
{
    private const PRIMARY = '6052DB';
    private const PRIMARY_DARK = '3C3394';
    private const LIGHT = 'F0EEFF';
    private const TEXT = '25233A';
    private const BORDER = 'E7E4F0';
    private const MUTED = '6F6B80';

    // ==========================================
    // XUẤT EXCEL KÈM MINH CHỨNG PDF
    // ==========================================

    public static function exportApplicationResults(
        array $information,
        array $results,
        array $details,
        array $criteria,
        array $documents
    ): void {
        if (empty($results)) {
            throw new RuntimeException(
                'Không có kết quả chấm điểm để xuất.'
            );
        }

        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'PHP chưa hỗ trợ extension ZIP.'
            );
        }

        $spreadsheet = new Spreadsheet();

        $excelFile = null;
        $zipFile = null;
        $zip = null;
        $zipOpened = false;

        try {

            // Danh sách hồ sơ được phép xuất
            $allowedApplications = [];

            foreach ($results as $result) {

                $allowedApplications[(int) $result['application_id']] = true;
            }

            // Chỉ lấy tài liệu của hồ sơ trong bảng xếp hạng
            $documents = array_values(
                array_filter(
                    $documents,
                    static fn(array $document): bool =>
                    isset(
                        $allowedApplications[(int) $document['application_id']]
                    )
                )
            );

            // Chỉ lấy chi tiết điểm của hồ sơ trong bảng xếp hạng
            $details = array_values(
                array_filter(
                    $details,
                    static fn(array $detail): bool =>
                    isset(
                        $allowedApplications[(int) $detail['application_id']]
                    )
                )
            );

            // Chuẩn bị danh sách minh chứng
            $preparedDocuments =
                self::prepareDocuments($documents);


            // Sử dụng thư mục lưu file tạm trong dự án
            $exportDirectory = self::getExportDirectory();

            // Tính tổng dung lượng các file minh chứng
            $totalDocumentSize = 0;

            foreach ($preparedDocuments as $document) {

                if ($document['absolute_path'] === null) {
                    continue;
                }

                $size = filesize($document['absolute_path']);

                if ($size === false) {
                    throw new RuntimeException(
                        'Không thể kiểm tra dung lượng minh chứng.'
                    );
                }

                $totalDocumentSize += $size;
            }

            // Dự trù dung lượng tạo Excel, ZIP và file tạm
            $requiredSpace = ($totalDocumentSize * 2)
                + (50 * 1024 * 1024);

            $freeSpace = disk_free_space($exportDirectory);

            if (
                $freeSpace !== false &&
                $freeSpace < $requiredSpace
            ) {
                throw new RuntimeException(
                    'Không đủ dung lượng ổ đĩa để xuất kết quả.'
                );
            }
            // Cấu hình Excel
            $spreadsheet->getProperties()
                ->setCreator('Scholarship')
                ->setTitle('Kết quả chấm điểm học bổng')
                ->setSubject('Kết quả và minh chứng hồ sơ');

            $spreadsheet->getDefaultStyle()
                ->getFont()
                ->setName('Calibri')
                ->setSize(11);

            $spreadsheet->getDefaultStyle()
                ->getFont()
                ->getColor()
                ->setRGB(self::TEXT);

            // Trạng thái báo cáo
            $unfinished =
                (int) $information['submitted']
                + (int) $information['under_review'];

            $incomplete = max(
                0,
                (int) $information['reviewed']
                    - count($results)
            );

            $status = ($unfinished > 0 || $incomplete > 0)
                ? 'KẾT QUẢ TẠM THỜI'
                : 'ĐÃ HOÀN TẤT CHẤM ĐIỂM CÁC HỒ SƠ HIỆN CÓ';

            // Tạo Sheet tổng hợp
            self::createSummarySheet(
                $spreadsheet->getActiveSheet(),
                $information,
                $results,
                $details,
                $criteria,
                $status,
                $incomplete
            );

            // Tạo Sheet chi tiết chấm điểm
            self::createDetailSheet(
                $spreadsheet->createSheet(),
                $information,
                $results,
                $details,
                $preparedDocuments,
                $status
            );

            // Tạo Sheet danh sách minh chứng
            self::createDocumentSheet(
                $spreadsheet->createSheet(),
                $information,
                $results,
                $preparedDocuments,
                $status
            );

            $spreadsheet->setActiveSheetIndex(0);

            // Tạo file Excel tạm
            $excelFile = tempnam(
                $exportDirectory,
                'scholarship_excel_'
            );

            if ($excelFile === false) {
                throw new RuntimeException(
                    'Không thể tạo file Excel tạm.'
                );
            }

            $writer = new Xlsx($spreadsheet);

            $writer->save($excelFile);

            // Tạo file ZIP tạm
            $zipFile = tempnam(
                $exportDirectory,
                'scholarship_zip_'
            );

            if ($zipFile === false) {
                throw new RuntimeException(
                    'Không thể tạo file ZIP tạm.'
                );
            }

            $zip = new ZipArchive();

            if (
                $zip->open(
                    $zipFile,
                    ZipArchive::CREATE |
                        ZipArchive::OVERWRITE
                ) !== true
            ) {
                throw new RuntimeException(
                    'Không thể mở file ZIP.'
                );
            }

            $zipOpened = true;

            // Thêm Excel vào ZIP
            if (!$zip->addFile(
                $excelFile,
                'Ket_qua_cham_diem.xlsx'
            )) {
                throw new RuntimeException(
                    'Không thể thêm Excel vào ZIP.'
                );
            }

            // Tạo thư mục minh chứng
            $zip->addEmptyDir('Minh_chung');

            // Đóng gói các PDF hợp lệ
            foreach ($preparedDocuments as $document) {

                if ($document['absolute_path'] === null) {
                    continue;
                }

                if (!$zip->addFile(
                    $document['absolute_path'],
                    $document['archive_path']
                )) {
                    throw new RuntimeException(
                        'Không thể đóng gói minh chứng.'
                    );
                }
            }

            // Hướng dẫn sử dụng
            $readme =
                "HUONG DAN SU DUNG\n"
                . "============================\n\n"
                . "1. Giai nen toan bo file ZIP.\n"
                . "2. Mo file Ket_qua_cham_diem.xlsx.\n"
                . "3. Giu nguyen thu muc Minh_chung.\n"
                . "4. Mo PDF bang lien ket trong Excel.\n"
                . "5. Neu Excel chan lien ket, mo PDF "
                . "theo duong dan trong bang Minh chung.\n\n"
                . "Luu y:\n"
                . "- Tong diem toi da 100.\n"
                . "- Xep hang theo diem truoc gioi han.\n"
                . "- Chi xuat ho so da cham day du.\n"
                . "- Tai lieu co thong tin ca nhan, "
                . "khong chia se cong khai.\n";

            if (!$zip->addFromString(
                'HUONG_DAN.txt',
                $readme
            )) {
                throw new RuntimeException(
                    'Không thể tạo file hướng dẫn.'
                );
            }

            $closed = @$zip->close();

            $zipOpened = false;

            if (!$closed) {
                throw new RuntimeException(
                    'Không thể hoàn tất file ZIP: '
                        . $zip->getStatusString()
                );
            }

            clearstatcache(true, $zipFile);

            $fileSize = filesize($zipFile);

            if ($fileSize === false || $fileSize <= 0) {
                throw new RuntimeException(
                    'File ZIP không hợp lệ.'
                );
            }

            if (headers_sent()) {
                throw new RuntimeException(
                    'HTTP headers đã được gửi.'
                );
            }

            // Tên file tải xuống
            $filename =
                'Ket_qua_hoc_bong_'
                . (int) $information['scholarship_id']
                . '_'
                . date('Ymd_His')
                . '.zip';

            // Trả file ZIP về trình duyệt
            header('Content-Type: application/zip');

            header(
                'Content-Disposition: attachment; filename="'
                    . $filename
                    . '"'
            );

            header('Cache-Control: private, no-store');

            header('X-Content-Type-Options: nosniff');

            header('Content-Length: ' . $fileSize);

            readfile($zipFile);
        } finally {

            // Đóng ZIP nếu xảy ra lỗi
            if ($zipOpened && $zip instanceof ZipArchive) {
                $zip->close();
            }

            // Xóa file Excel tạm
            if (
                is_string($excelFile) &&
                is_file($excelFile)
            ) {
                unlink($excelFile);
            }

            // Xóa file ZIP tạm
            if (
                is_string($zipFile) &&
                is_file($zipFile)
            ) {
                unlink($zipFile);
            }

            $spreadsheet->disconnectWorksheets();
        }

        exit;
    }


    // Lấy thư mục lưu file xuất tạm
    private static function getExportDirectory(): string
    {
        $directory = dirname(__DIR__, 2)
            . '/storage/exports';

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                'Không thể tạo thư mục xuất kết quả.'
            );
        }

        $directory = realpath($directory);

        if (
            $directory === false ||
            !is_writable($directory)
        ) {
            throw new RuntimeException(
                'Thư mục xuất kết quả không có quyền ghi.'
            );
        }

        return $directory;
    }
    // ==========================================
    // CHUẨN BỊ VÀ KIỂM TRA FILE MINH CHỨNG
    // ==========================================

    private static function prepareDocuments(
        array $documents
    ): array {
        $directory = realpath(
            dirname(__DIR__, 2)
                . '/storage/uploads/applications'
        );

        $prepared = [];

        foreach ($documents as $document) {

            $applicationId =
                (int) $document['application_id'];

            $documentId =
                (int) $document['doc_id'];

            $fileUrl =
                (string) $document['file_url'];

            $absolutePath = null;

            // Chỉ chấp nhận file PDF đúng cấu trúc hệ thống
            if (
                $directory !== false &&
                preg_match(
                    '~^applications/[a-f0-9]{32}\.pdf$~D',
                    $fileUrl
                )
            ) {

                $candidate = realpath(
                    $directory
                        . DIRECTORY_SEPARATOR
                        . basename($fileUrl)
                );

                // Không cho phép đọc file ngoài storage
                if (
                    $candidate !== false &&
                    dirname($candidate) === $directory &&
                    is_file($candidate) &&
                    is_readable($candidate)
                ) {

                    $absolutePath = $candidate;
                }
            }

            // Tên file trong ZIP chỉ sử dụng ID
            // tránh trùng tên và ký tự không hợp lệ
            $archivePath =
                'Minh_chung/Ho_so_'
                . $applicationId
                . '/Minh_chung_'
                . $documentId
                . '.pdf';

            $document['absolute_path'] = $absolutePath;

            $document['archive_path'] = $archivePath;

            $document['available'] =
                $absolutePath !== null;

            $prepared[] = $document;
        }

        return $prepared;
    }

    // ==========================================
    // SHEET 1 - TỔNG HỢP KẾT QUẢ
    // ==========================================

    private static function createSummarySheet(
        Worksheet $sheet,
        array $information,
        array $results,
        array $details,
        array $criteria,
        string $status,
        int $incomplete
    ): void {
        $sheet->setTitle('Tổng hợp kết quả');

        $sheet->setShowGridlines(false);

        // Nhóm điểm theo hồ sơ và tiêu chí
        $scoreMap = [];

        foreach ($details as $detail) {

            $applicationId =
                (int) $detail['application_id'];

            $criteriaId =
                (int) $detail['criteria_id'];

            $scoreMap[$applicationId][$criteriaId]
                = $detail;
        }

        // Các cột cố định đầu bảng
        $headers = [
            'STT',
            'Thứ hạng',
            'Mã sinh viên',
            'Họ và tên',
            'Email',
            'Trường học',
            'Ngành học',
            'GPA (hệ 4)'
        ];

        // Sinh cột động theo từng tiêu chí
        foreach ($criteria as $criterion) {

            $name =
                (string) $criterion['criteria_name'];

            $weight =
                (float) $criterion['weight'];

            $isBonus =
                (int) $criterion['is_bonus'] === 1;

            $headers[] = $name
                . "\n("
                . ($isBonus ? 'Cộng tối đa ' : 'Tối đa ')
                . number_format($weight, 2, '.', '')
                . ')';
        }

        // Các cột điểm tổng kết
        $headers[] = 'Điểm chính';
        $headers[] = 'Điểm cộng';
        $headers[] = 'Điểm trước giới hạn';
        $headers[] = 'Tổng điểm';

        $lastColumn =
            Coordinate::stringFromColumnIndex(
                count($headers)
            );

        // Tạo tiêu đề
        self::createHeading(
            $sheet,
            'KẾT QUẢ CHẤM ĐIỂM HỌC BỔNG',
            $information,
            $status,
            $lastColumn
        );

        self::mergeText(
            $sheet,
            6,
            $lastColumn,
            'Tổng hồ sơ: ' . $information['total']
                . ' | Chưa chấm: ' . $information['submitted']
                . ' | Đang chấm: ' . $information['under_review']
                . ' | Đã chấm: ' . $information['reviewed']
        );

        self::mergeText(
            $sheet,
            7,
            $lastColumn,
            'Số hồ sơ được xuất: '
                . count($results)
                . ' | Hồ sơ đã chấm thiếu dữ liệu: '
                . $incomplete
        );

        self::mergeText(
            $sheet,
            8,
            $lastColumn,
            'Điểm từng tiêu chí là điểm quy đổi. '
                . 'Tổng điểm tối đa 100. '
                . 'Xếp hạng dựa trên tổng điểm trước giới hạn. '
                . 'Điểm quy đổi từng tiêu chí được làm tròn để hiển thị.'
        );

        self::createTableHeader(
            $sheet,
            $headers,
            9
        );

        $row = 10;

        foreach ($results as $index => $result) {

            $applicationId =
                (int) $result['application_id'];

            $sheet->setCellValue(
                'A' . $row,
                $index + 1
            );

            $sheet->setCellValue(
                'B' . $row,
                (int) $result['rank']
            );

            self::writeText(
                $sheet,
                'C' . $row,
                $result['student_code']
            );

            self::writeText(
                $sheet,
                'D' . $row,
                $result['student_name']
            );

            self::writeText(
                $sheet,
                'E' . $row,
                $result['student_email'] ?? ''
            );

            self::writeText(
                $sheet,
                'F' . $row,
                $result['student_school']
            );

            self::writeText(
                $sheet,
                'G' . $row,
                $result['student_major']
            );

            $sheet->setCellValue(
                'H' . $row,
                $result['student_gpa'] !== null
                    ? (float) $result['student_gpa']
                    : null
            );

            // Cột I trở đi là điểm các tiêu chí
            $columnIndex = 9;

            foreach ($criteria as $criterion) {

                $criteriaId =
                    (int) $criterion['criteria_id'];

                $column =
                    Coordinate::stringFromColumnIndex(
                        $columnIndex
                    );

                $score =
                    $scoreMap[$applicationId][$criteriaId]['weighted_score']
                    ?? null;

                // Không tự biến dữ liệu thiếu thành 0
                $sheet->setCellValue(
                    $column . $row,
                    $score !== null
                        ? (float) $score
                        : null
                );

                $columnIndex++;
            }

            // Ghi điểm chính, điểm cộng và tổng điểm
            $totals = [
                (float) $result['main_score'],
                (float) $result['bonus_score'],
                (float) $result['raw_total_score'],
                (float) $result['total_score']
            ];

            foreach ($totals as $total) {

                $column =
                    Coordinate::stringFromColumnIndex(
                        $columnIndex
                    );

                $sheet->setCellValue(
                    $column . $row,
                    $total
                );

                $columnIndex++;
            }

            self::styleDataRow(
                $sheet,
                $row,
                $lastColumn
            );

            $row++;
        }

        $lastRow = max(9, $row - 1);

        // Độ rộng cột cố định
        self::setColumnWidths($sheet, [
            'A' => 8,
            'B' => 12,
            'C' => 18,
            'D' => 28,
            'E' => 35,
            'F' => 32,
            'G' => 30,
            'H' => 12
        ]);

        // Độ rộng các cột tiêu chí và tổng điểm
        for (
            $columnIndex = 9;
            $columnIndex <= count($headers);
            $columnIndex++
        ) {

            $column =
                Coordinate::stringFromColumnIndex(
                    $columnIndex
                );

            $sheet->getColumnDimension($column)
                ->setWidth(22);
        }

        if ($lastRow >= 10) {

            $sheet->getStyle(
                "H10:{$lastColumn}{$lastRow}"
            )->getNumberFormat()
                ->setFormatCode('0.00');

            $sheet->getStyle(
                "H10:{$lastColumn}{$lastRow}"
            )->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_CENTER
                );

            $sheet->getStyle(
                "A10:B{$lastRow}"
            )->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_CENTER
                );

            // Làm nổi bật cột tổng điểm
            $sheet->getStyle(
                "{$lastColumn}10:{$lastColumn}{$lastRow}"
            )->getFont()
                ->setBold(true)
                ->getColor()
                ->setRGB(self::PRIMARY_DARK);
        }

        $sheet->setAutoFilter(
            "A9:{$lastColumn}{$lastRow}"
        );

        $sheet->freezePane('E10');

        $sheet->getRowDimension(9)
            ->setRowHeight(48);
    }

    // ==========================================
    // SHEET 2 - CHI TIẾT CHẤM ĐIỂM
    // ==========================================

    private static function createDetailSheet(
        Worksheet $sheet,
        array $information,
        array $results,
        array $details,
        array $documents,
        string $status
    ): void {
        $sheet->setTitle('Chi tiết chấm điểm');

        $sheet->setShowGridlines(false);

        self::createHeading(
            $sheet,
            'CHI TIẾT CHẤM ĐIỂM VÀ MINH CHỨNG',
            $information,
            $status,
            'M'
        );

        self::mergeText(
            $sheet,
            6,
            'M',
            'Điểm quy đổi = Điểm đạt được / Điểm tối đa '
                . 'x Trọng số. Giải nén toàn bộ ZIP trước khi mở PDF.'
        );

        $headers = [
            'Thứ hạng',
            'Mã sinh viên',
            'Họ và tên',
            'Tiêu chí',
            'Loại tiêu chí',
            'Điểm đạt được',
            'Điểm tối đa',
            'Trọng số',
            'Điểm quy đổi',
            'Tên minh chứng',
            'Mở minh chứng',
            'Nhận xét',
            'Ngày chấm'
        ];

        self::createTableHeader(
            $sheet,
            $headers,
            7
        );

        // Nhóm điểm theo hồ sơ
        $groupedDetails = [];

        foreach ($details as $detail) {

            $groupedDetails[(int) $detail['application_id']][] = $detail;
        }

        // Nhóm minh chứng theo hồ sơ và giấy tờ
        $documentMap = [];

        foreach ($documents as $document) {

            $applicationId =
                (int) $document['application_id'];

            $requiredDocumentId =
                (int) $document['required_document_id'];

            $documentMap[$applicationId][$requiredDocumentId][] = $document;
        }

        $row = 8;

        foreach ($results as $result) {

            $applicationId =
                (int) $result['application_id'];

            foreach (
                $groupedDetails[$applicationId] ?? []
                as $detail
            ) {

                $sheet->setCellValue(
                    'A' . $row,
                    (int) $result['rank']
                );

                self::writeText(
                    $sheet,
                    'B' . $row,
                    $result['student_code']
                );

                self::writeText(
                    $sheet,
                    'C' . $row,
                    $result['student_name']
                );

                self::writeText(
                    $sheet,
                    'D' . $row,
                    $detail['criteria_name']
                );

                self::writeText(
                    $sheet,
                    'E' . $row,
                    (int) $detail['is_bonus'] === 1
                        ? 'Điểm cộng'
                        : 'Điểm chính'
                );

                $sheet->setCellValue(
                    'F' . $row,
                    (float) $detail['score']
                );

                $sheet->setCellValue(
                    'G' . $row,
                    (float) $detail['max_score']
                );

                $sheet->setCellValue(
                    'H' . $row,
                    (float) $detail['weight']
                );

                $sheet->setCellValue(
                    'I' . $row,
                    $detail['weighted_score'] !== null
                        ? (float) $detail['weighted_score']
                        : null
                );

                // Xác định minh chứng của tiêu chí
                $requiredDocumentId =
                    $detail['required_document_id'];

                if ($requiredDocumentId === null) {

                    // GPA lấy trực tiếp từ hồ sơ
                    self::writeText(
                        $sheet,
                        'J' . $row,
                        ($detail['criteria_code'] ?? '') === 'GPA'
                            ? 'GPA trong hồ sơ'
                            : 'Không yêu cầu minh chứng'
                    );

                    self::writeText(
                        $sheet,
                        'K' . $row,
                        'Không áp dụng'
                    );
                } else {

                    $matchedDocuments =
                        $documentMap[$applicationId][(int) $requiredDocumentId]
                        ?? [];

                    if (empty($matchedDocuments)) {

                        self::writeText(
                            $sheet,
                            'J' . $row,
                            $detail['document_name'] ?? ''
                        );

                        self::writeText(
                            $sheet,
                            'K' . $row,
                            'Sinh viên chưa nộp'
                        );
                    } else {

                        // Ghi tên tất cả tài liệu phù hợp
                        $documentNames = [];

                        foreach ($matchedDocuments as $doc) {

                            $documentNames[] =
                                $doc['doc_name'];
                        }

                        self::writeText(
                            $sheet,
                            'J' . $row,
                            implode("\n", $documentNames)
                        );

                        if (count($matchedDocuments) > 1) {

                            // Tránh lặp điểm nếu có nhiều PDF
                            self::writeText(
                                $sheet,
                                'K' . $row,
                                'Xem Sheet Minh chứng ('
                                    . count($matchedDocuments)
                                    . ' file)'
                            );
                        } else {

                            $document =
                                $matchedDocuments[0];

                            if ($document['available']) {

                                self::writeLink(
                                    $sheet,
                                    'K' . $row,
                                    'Mở PDF',
                                    $document['archive_path']
                                );
                            } else {

                                self::writeText(
                                    $sheet,
                                    'K' . $row,
                                    'Không tìm thấy file'
                                );
                            }
                        }
                    }
                }

                // Nhận xét
                self::writeText(
                    $sheet,
                    'L' . $row,
                    $detail['comment'] ?? ''
                );

                // Ngày chấm
                self::writeText(
                    $sheet,
                    'M' . $row,
                    $detail['score_at'] ?? ''
                );

                self::styleDataRow(
                    $sheet,
                    $row,
                    'M'
                );

                $row++;
            }
        }

        $lastRow = max(7, $row - 1);

        if ($lastRow >= 8) {

            $sheet->getStyle("F8:I{$lastRow}")
                ->getNumberFormat()
                ->setFormatCode('0.00');

            $sheet->getStyle("F8:I{$lastRow}")
                ->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_CENTER
                );
        }

        self::setColumnWidths($sheet, [
            'A' => 12,
            'B' => 18,
            'C' => 28,
            'D' => 35,
            'E' => 18,
            'F' => 16,
            'G' => 16,
            'H' => 14,
            'I' => 18,
            'J' => 35,
            'K' => 28,
            'L' => 45,
            'M' => 24
        ]);

        $sheet->setAutoFilter(
            "A7:M{$lastRow}"
        );

        $sheet->freezePane('D8');
    }

    // ==========================================
    // SHEET 3 - TOÀN BỘ MINH CHỨNG
    // ==========================================

    private static function createDocumentSheet(
        Worksheet $sheet,
        array $information,
        array $results,
        array $documents,
        string $status
    ): void {
        $sheet->setTitle('Minh chứng');

        $sheet->setShowGridlines(false);

        self::createHeading(
            $sheet,
            'DANH SÁCH MINH CHỨNG SINH VIÊN',
            $information,
            $status,
            'J'
        );

        self::mergeText(
            $sheet,
            6,
            'J',
            'Giải nén toàn bộ ZIP và giữ nguyên thư mục '
                . 'Minh_chung bên cạnh file Excel để mở tài liệu.'
        );

        $headers = [
            'STT',
            'Thứ hạng',
            'Mã sinh viên',
            'Họ và tên',
            'Loại giấy tờ',
            'Tên tài liệu',
            'Yêu cầu',
            'Đường dẫn PDF',
            'Ngày nộp',
            'Trạng thái file'
        ];

        self::createTableHeader(
            $sheet,
            $headers,
            7
        );

        $groupedDocuments = [];

        foreach ($documents as $document) {

            $groupedDocuments[(int) $document['application_id']][] = $document;
        }

        $row = 8;
        $index = 1;

        foreach ($results as $result) {

            $applicationId =
                (int) $result['application_id'];

            foreach (
                $groupedDocuments[$applicationId] ?? []
                as $document
            ) {

                $sheet->setCellValue(
                    'A' . $row,
                    $index++
                );

                $sheet->setCellValue(
                    'B' . $row,
                    (int) $result['rank']
                );

                self::writeText(
                    $sheet,
                    'C' . $row,
                    $result['student_code']
                );

                self::writeText(
                    $sheet,
                    'D' . $row,
                    $result['student_name']
                );

                self::writeText(
                    $sheet,
                    'E' . $row,
                    $document['document_name'] ?? ''
                );

                self::writeText(
                    $sheet,
                    'F' . $row,
                    $document['doc_name']
                );

                self::writeText(
                    $sheet,
                    'G' . $row,
                    (int) $document['is_required'] === 1
                        ? 'Bắt buộc'
                        : 'Không bắt buộc'
                );

                // Đường dẫn tương đối của PDF
                if ($document['available']) {

                    self::writeLink(
                        $sheet,
                        'H' . $row,
                        $document['archive_path'],
                        $document['archive_path']
                    );
                } else {

                    self::writeText(
                        $sheet,
                        'H' . $row,
                        'Không có file'
                    );
                }

                self::writeText(
                    $sheet,
                    'I' . $row,
                    $document['uploaded_at'] ?? ''
                );

                self::writeText(
                    $sheet,
                    'J' . $row,
                    $document['available']
                        ? 'Đã đính kèm'
                        : 'Không tìm thấy file'
                );

                self::styleDataRow(
                    $sheet,
                    $row,
                    'J'
                );

                if (!$document['available']) {

                    $sheet->getStyle('J' . $row)
                        ->getFont()
                        ->getColor()
                        ->setRGB('DC3545');
                }

                $row++;
            }
        }

        $lastRow = max(7, $row - 1);

        $sheet->setAutoFilter(
            "A7:J{$lastRow}"
        );

        $sheet->freezePane('E8');

        self::setColumnWidths($sheet, [
            'A' => 8,
            'B' => 12,
            'C' => 18,
            'D' => 28,
            'E' => 35,
            'F' => 40,
            'G' => 20,
            'H' => 55,
            'I' => 24,
            'J' => 24
        ]);
    }

    // ==========================================
    // GHI DỮ LIỆU VĂN BẢN
    // ==========================================

    private static function writeText(
        Worksheet $sheet,
        string $cell,
        mixed $value
    ): void {
        $sheet->setCellValueExplicit(
            $cell,
            (string) ($value ?? ''),
            DataType::TYPE_STRING
        );
    }

    // ==========================================
    // GHI LIÊN KẾT PDF
    // ==========================================

    private static function writeLink(
        Worksheet $sheet,
        string $cell,
        string $label,
        string $path
    ): void {
        self::writeText(
            $sheet,
            $cell,
            $label
        );

        $sheet->getCell($cell)
            ->getHyperlink()
            ->setUrl($path);

        $sheet->getStyle($cell)
            ->getFont()
            ->setUnderline(true)
            ->getColor()
            ->setRGB(self::PRIMARY);
    }

    // ==========================================
    // GỘP Ô CHỨA THÔNG TIN
    // ==========================================

    private static function mergeText(
        Worksheet $sheet,
        int $row,
        string $lastColumn,
        string $text
    ): void {
        $range =
            "A{$row}:{$lastColumn}{$row}";

        $sheet->mergeCells($range);

        self::writeText(
            $sheet,
            'A' . $row,
            $text
        );

        $sheet->getStyle($range)
            ->getAlignment()
            ->setWrapText(true)
            ->setVertical(
                Alignment::VERTICAL_CENTER
            );

        $sheet->getStyle($range)
            ->getFont()
            ->getColor()
            ->setRGB(self::MUTED);

        $sheet->getRowDimension($row)
            ->setRowHeight(28);
    }

    // ==========================================
    // TẠO TIÊU ĐỀ BÁO CÁO
    // ==========================================

    private static function createHeading(
        Worksheet $sheet,
        string $title,
        array $information,
        string $status,
        string $lastColumn
    ): void {
        $lines = [
            1 => $title,

            2 => 'Học bổng: '
                . $information['scholarship_name'],

            3 => 'Nhà cung cấp: '
                . $information['provider_name'],

            4 => 'Ngày xuất: '
                . date('d/m/Y H:i:s'),

            5 => $status
        ];

        foreach ($lines as $row => $value) {

            $sheet->mergeCells(
                "A{$row}:{$lastColumn}{$row}"
            );

            self::writeText(
                $sheet,
                'A' . $row,
                $value
            );

            $sheet->getRowDimension($row)
                ->setRowHeight(24);
        }

        $sheet->getStyle(
            "A1:{$lastColumn}1"
        )->applyFromArray([

            'font' => [
                'bold' => true,
                'size' => 17,
                'color' => [
                    'rgb' => 'FFFFFF'
                ]
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,

                'startColor' => [
                    'rgb' => self::PRIMARY_DARK
                ]
            ],

            'alignment' => [
                'horizontal' =>
                Alignment::HORIZONTAL_CENTER,

                'vertical' =>
                Alignment::VERTICAL_CENTER
            ]

        ]);

        $sheet->getRowDimension(1)
            ->setRowHeight(38);

        $sheet->getStyle('A5')
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setRGB(
                $status === 'KẾT QUẢ TẠM THỜI'
                    ? 'B45309'
                    : self::PRIMARY_DARK
            );
    }

    // ==========================================
    // TẠO TIÊU ĐỀ BẢNG
    // ==========================================

    private static function createTableHeader(
        Worksheet $sheet,
        array $headers,
        int $row
    ): void {
        foreach ($headers as $index => $header) {

            $column =
                Coordinate::stringFromColumnIndex(
                    $index + 1
                );

            self::writeText(
                $sheet,
                $column . $row,
                $header
            );
        }

        $lastColumn =
            Coordinate::stringFromColumnIndex(
                count($headers)
            );

        $sheet->getStyle(
            "A{$row}:{$lastColumn}{$row}"
        )->applyFromArray([

            'font' => [
                'bold' => true,

                'color' => [
                    'rgb' => 'FFFFFF'
                ]
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,

                'startColor' => [
                    'rgb' => self::PRIMARY
                ]
            ],

            'alignment' => [
                'horizontal' =>
                Alignment::HORIZONTAL_CENTER,

                'vertical' =>
                Alignment::VERTICAL_CENTER,

                'wrapText' => true
            ]

        ]);

        $sheet->getRowDimension($row)
            ->setRowHeight(36);
    }

    // ==========================================
    // ĐỊNH DẠNG DÒNG DỮ LIỆU
    // ==========================================

    private static function styleDataRow(
        Worksheet $sheet,
        int $row,
        string $lastColumn
    ): void {
        $range =
            "A{$row}:{$lastColumn}{$row}";

        $sheet->getStyle($range)
            ->applyFromArray([

                'fill' => [

                    'fillType' => Fill::FILL_SOLID,

                    'startColor' => [
                        'rgb' => $row % 2 === 0
                            ? 'FFFFFF'
                            : self::LIGHT
                    ]

                ],

                'borders' => [

                    'bottom' => [

                        'borderStyle' =>
                        Border::BORDER_THIN,

                        'color' => [
                            'rgb' => self::BORDER
                        ]

                    ]

                ],

                'alignment' => [

                    'vertical' =>
                    Alignment::VERTICAL_CENTER,

                    'wrapText' => true

                ]

            ]);

        $sheet->getRowDimension($row)
            ->setRowHeight(-1);
    }

    // ==========================================
    // THIẾT LẬP ĐỘ RỘNG CỘT
    // ==========================================

    private static function setColumnWidths(
        Worksheet $sheet,
        array $widths
    ): void {
        foreach ($widths as $column => $width) {

            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }
    }
}
