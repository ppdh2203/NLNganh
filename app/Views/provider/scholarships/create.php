<?php

declare(strict_types=1);

$oldScholarship = is_array($oldScholarship ?? null) ? $oldScholarship : [];
$hasOldScholarship = (bool) ($hasOldScholarship ?? false);
$documents = $documents ?? [];
$criteria = $criteria ?? [];
$formError = $formError ?? null;
$e = static fn($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>

<main class="student-saved-page provider-create-page">

    <!-- Tiêu đề trang -->
    <section class="student-saved-hero">
        <div class="container">

            <a href="/provider/scholarships"
                class="text-decoration-none d-inline-block">
                <i class="bi bi-arrow-left me-1"></i>
                Quay lại
            </a>

            <h1 class="h4 fw-bold mt-3 mb-2">
                ĐĂNG HỌC BỔNG MỚI
            </h1>

        </div>
    </section>

    <!-- Nội dung trang -->
    <section class="student-saved-content provider-dashboard">
        <div class="container">

            <?php if (is_string($formError) && $formError !== ''): ?>
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-circle flex-shrink-0"></i>
                <span><?= $e($formError) ?></span>
            </div>
            <?php endif; ?>

            <form action="/provider/scholarships/create"
                method="POST"
                id="scholarshipForm">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <!-- 1. Thông tin học bổng -->
                <div class="provider-card mb-4">
                    <h3 class="h6 fw-bold mb-4">
                        <i class="bi bi-mortarboard me-2"></i>
                        Thông tin học bổng
                    </h3>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">
                                Tên học bổng
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                name="scholarship_name"
                                class="form-control"
                                maxlength="255"
                                required
                                value="<?= $e($oldScholarship['scholarship_name'] ?? '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">
                                Giá trị học bổng (VNĐ)
                                <span class="text-danger">*</span>
                            </label>

                            <input type="number"
                                name="amount"
                                class="form-control"
                                min="1"
                                step="1"
                                required
                                value="<?= $e($oldScholarship['amount'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Ngày bắt đầu
                                <span class="text-danger">*</span>
                            </label>

                            <input type="date"
                                name="start_date"
                                class="form-control"
                                required
                                value="<?= $e($oldScholarship['start_date'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Hạn nộp hồ sơ
                                <span class="text-danger">*</span>
                            </label>

                            <input type="date"
                                name="end_date"
                                class="form-control"
                                required
                                value="<?= $e($oldScholarship['end_date'] ?? '') ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label">
                                Mô tả học bổng
                                <span class="text-danger">*</span>
                            </label>

                            <textarea name="description"
                                class="form-control"
                                rows="5"
                                required><?= $e($oldScholarship['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- 2. Điều kiện ứng tuyển -->
                <div class="provider-card mb-4">
                    <h3 class="h6 fw-bold mb-4">
                        <i class="bi bi-clipboard-check me-2"></i>
                        Điều kiện ứng tuyển
                    </h3>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">
                                GPA tối thiểu (thang 4)
                            </label>

                            <input type="number"
                                name="required_gpa"
                                class="form-control"
                                min="0"
                                max="4"
                                step="0.01"
                                value="<?= $e($oldScholarship['required_gpa'] ?? '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">
                                Năm học
                            </label>

                            <input type="text"
                                name="required_year"
                                class="form-control"
                                maxlength="50"
                                placeholder="Ví dụ: 2,3,4 hoặc >=2"
                                value="<?= $e($oldScholarship['required_year'] ?? '') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">
                                Ngành học
                            </label>

                            <input type="text"
                                name="required_major"
                                class="form-control"
                                maxlength="255"
                                placeholder="Ví dụ: Công nghệ thông tin"
                                value="<?= $e($oldScholarship['required_major'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- 3. Giấy tờ yêu cầu -->
                <div class="provider-card mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 fw-bold mb-0">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Giấy tờ yêu cầu
                        </h3>

                        <button type="button"
                            class="btn btn-outline-primary btn-sm"
                            id="addDocument">

                            <i class="bi bi-plus-lg me-1"></i>
                            Thêm giấy tờ
                        </button>
                    </div>

                    <p class="text-muted small">
                        Có thể thêm giấy tờ bắt buộc hoặc không bắt buộc.
                    </p>

                    <div id="documentList"></div>
                </div>

                <!-- 4. Thiết lập tiêu chí chấm điểm -->
                <div class="provider-card mb-4">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                        <h3 class="h6 fw-bold mb-0">
                            <i class="bi bi-list-check me-2"></i>
                            Thiết lập tiêu chí chấm điểm
                        </h3>
                    </div>

                    <p class="text-muted small mb-3">
                        Tiêu chí chính được tạo tự động. Tất cả tiêu chí sử dụng thang điểm 10.
                    </p>

                    <div class="bg-light rounded-3 p-3 mb-4 small">

                        <div class="mb-2">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Quy định chấm điểm</strong>
                        </div>

                        <ul class="mb-0 ps-3">
                            <li>
                                Tổng trọng số các tiêu chí chính
                                phải bằng 100%.
                            </li>

                            <li>
                                GPA được hệ thống tính điểm tự động.
                                Provider có thể điều chỉnh khi đánh giá.
                            </li>

                            <li>
                                Tiêu chí chính tự tạo từ GPA và giấy tờ bắt buộc. Bỏ chọn Tính điểm nếu chỉ dùng để xác minh.
                            </li>

                            <li>
                                Tiêu chí liên kết với giấy tờ không bắt buộc
                                được tính vào điểm cộng.
                            </li>

                            <li>
                                Sinh viên không có minh chứng không bắt buộc
                                sẽ không bị trừ điểm chính.
                            </li>
                        </ul>
                    </div>

                    <!-- Tiêu chí chính -->
                    <h4 class="h6 fw-semibold mb-3">
                        Tiêu chí chính
                    </h4>

                    <div id="mainCriteriaList"></div>

                    <p id="mainCriteriaEmpty"
                        class="text-muted small">
                        Chưa có tiêu chí chính.
                    </p>

                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3 mb-4">

                        <span class="fw-semibold">
                            Tổng trọng số tiêu chí chính
                        </span>

                        <span id="mainWeightTotal"
                            class="fw-bold text-danger">
                            0/100%
                        </span>

                    </div>

                    <!-- Tiêu chí điểm cộng -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="h6 fw-semibold mb-0">Tiêu chí điểm cộng</h4>
                        <button type="button" id="addCriterion" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Thêm tiêu chí phụ</button>
                    </div>

                    <div id="bonusCriteriaList"></div>

                    <p id="bonusCriteriaEmpty"
                        class="text-muted small">
                        Chưa có tiêu chí điểm cộng.
                    </p>

                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3">

                        <span class="fw-semibold">
                            Tổng điểm cộng tối đa
                        </span>

                        <span id="bonusWeightTotal"
                            class="fw-bold text-success">
                            +0 điểm
                        </span>

                    </div>

                    <!-- Thông báo lỗi -->
                    <div id="criteriaError"
                        class="alert alert-danger mt-3 mb-0 d-none"
                        role="alert">
                    </div>

                </div>

                <!-- Nút thao tác -->
                <div class="d-flex justify-content-end gap-2 mb-4">

                    <a href="/provider/scholarships"
                        class="btn btn-outline-secondary">
                        Hủy
                    </a>

                    <button type="submit"
                        class="btn btn-provider">

                        <i class="bi bi-send me-1"></i>
                        Gửi xét duyệt
                    </button>

                </div>

            </form>
        </div>
    </section>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const form = document.getElementById('scholarshipForm');

        const documentList =
            document.getElementById('documentList');

        const addDocumentButton =
            document.getElementById('addDocument');

        const mainCriteriaList =
            document.getElementById('mainCriteriaList');

        const bonusCriteriaList =
            document.getElementById('bonusCriteriaList');

        const mainWeightTotal =
            document.getElementById('mainWeightTotal');

        const bonusWeightTotal =
            document.getElementById('bonusWeightTotal');

        const mainCriteriaEmpty =
            document.getElementById('mainCriteriaEmpty');

        const bonusCriteriaEmpty =
            document.getElementById('bonusCriteriaEmpty');

        const criteriaError =
            document.getElementById('criteriaError');

        let documentIndex = 0;
        let criterionIndex = 0;

        const existingDocuments = <?= json_encode(
                                        $documents,
                                        JSON_HEX_TAG | JSON_HEX_AMP |
                                            JSON_HEX_APOS | JSON_HEX_QUOT |
                                            JSON_INVALID_UTF8_SUBSTITUTE
                                    ) ?>;

        const existingCriteria = <?= json_encode(
                                        $criteria,
                                        JSON_HEX_TAG | JSON_HEX_AMP |
                                            JSON_HEX_APOS | JSON_HEX_QUOT |
                                            JSON_INVALID_UTF8_SUBSTITUTE
                                    ) ?>;

        const hasOldScholarship = <?= $hasOldScholarship ? 'true' : 'false' ?>;
        const documentIdMap = new Map();
        let initializing = true;

        // ==========================================
        // 1. CÁC HÀM HỖ TRỢ
        // ==========================================

        function getCriterionRows() {
            return [
                ...[...mainCriteriaList.querySelectorAll('.criterion-row')].filter(row => row.querySelector('.criterion-enabled').checked),
                ...bonusCriteriaList.querySelectorAll('.criterion-row')
            ];
        }

        function showError(message) {
            criteriaError.textContent = message;
            criteriaError.classList.remove('d-none');
        }

        function clearError() {
            criteriaError.textContent = '';
            criteriaError.classList.add('d-none');
        }

        function formatNumber(value) {
            return Number(value.toFixed(2)).toString();
        }

        // ==========================================
        // 2. LẤY DANH SÁCH GIẤY TỜ HIỆN TẠI
        // ==========================================

        function getDocuments() {

            return [
                ...documentList.querySelectorAll('.document-row')
            ].map(row => {

                return {
                    index: row.dataset.documentIndex,

                    name: row.querySelector(
                        '.document-name'
                    ).value.trim(),

                    required: row.querySelector(
                        '.document-required'
                    ).checked
                };

            }).filter(item => item.name !== '');
        }

        // ==========================================
        // 3. THÊM GIẤY TỜ
        // ==========================================

        function addDocument(doc = {}) {
            if (documentList.children.length >= 30) {
                alert('Chỉ được thêm tối đa 30 giấy tờ.');
                return;
            }

            const index = documentIndex++;

            const row = document.createElement('div');

            row.className =
                'document-row border rounded-3 p-3 mb-3';

            row.dataset.documentIndex = index;

            row.innerHTML = `
                <div class="row g-3 align-items-end">

                    <div class="col-md-5">
                        <label class="form-label">
                            Tên giấy tờ
                        </label>

                        <input type="text"
                            name="document_name[${index}]"
                            class="form-control document-name"
                            maxlength="255"
                            placeholder="Ví dụ: Bảng điểm"
                            required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">
                            Mô tả
                        </label>

                        <input type="text"
                            name="document_description[${index}]"
                            class="form-control document-description"
                            placeholder="Ví dụ: Bảng điểm gần nhất">
                    </div>

                    <div class="col-md-2">
                        <div class="form-check mb-2">

                            <input type="hidden"
                                name="document_required[${index}]"
                                value="0">

                            <input type="checkbox"
                                name="document_required[${index}]"
                                id="documentRequired${index}"
                                value="1"
                                class="form-check-input document-required"
                                checked>

                            <label class="form-check-label"
                                for="documentRequired${index}">
                                Bắt buộc
                            </label>

                        </div>
                    </div>

                    <div class="col-md-1">
                        <button type="button"
                            class="btn btn-outline-danger btn-sm remove-document"
                            title="Xóa giấy tờ"
                            aria-label="Xóa giấy tờ">

                            <i class="bi bi-trash"></i>

                        </button>
                    </div>

                </div>
            `;

            // Cập nhật danh sách minh chứng khi đổi tên
            row.querySelector('.document-name')
                .addEventListener('input', function() {

                    refreshDocumentOptions();
                    clearError();

                });

            // Cập nhật loại tiêu chí khi đổi bắt buộc
            row.querySelector('.document-required')
                .addEventListener('change', function() {

                    refreshDocumentOptions();
                    clearError();

                });

            // Xóa giấy tờ
            row.querySelector('.remove-document')
                .addEventListener('click', function() {

                    const linkedCriteria = getCriterionRows()
                        .filter(criterion => {

                            return criterion.querySelector(
                                '.criterion-document'
                            ).value === String(index);

                        });

                    if (linkedCriteria.length > 0) {

                        const confirmed = confirm(
                            'Giấy tờ này đang được liên kết với tiêu chí chấm điểm. ' +
                            'Bạn có muốn xóa và chọn lại minh chứng không?'
                        );

                        if (!confirmed) {
                            return;
                        }
                    }

                    row.remove();

                    refreshDocumentOptions();

                    if (linkedCriteria.length > 0) {
                        showError(
                            'Vui lòng kiểm tra lại minh chứng của các tiêu chí.'
                        );
                    } else {
                        clearError();
                    }

                });

            // Khôi phục thông tin giấy tờ đã lưu
            row.querySelector('.document-name').value =
                doc.document_name ?? '';

            row.querySelector('.document-description').value =
                doc.description ?? '';

            row.querySelector('.document-required').checked =
                doc.is_required === undefined ?
                true :
                Number(doc.is_required) === 1;

            // Ánh xạ ID giấy tờ trong CSDL sang index trên form
            if (doc.required_documents_id != null) {
                documentIdMap.set(
                    String(doc.required_documents_id),
                    String(index)
                );
            }

            documentList.appendChild(row);

            if (!initializing) {
                refreshDocumentOptions();
            }
        }

        // ==========================================
        // 4. CẬP NHẬT DANH SÁCH MINH CHỨNG
        // ==========================================

        const gpaInput = form.querySelector('[name="required_gpa"]');
        const mainState = new Map();
        const addCriterionButton = document.getElementById('addCriterion');

        function refreshDocumentOptions() {
            const docs = getDocuments();
            const sources = docs.filter(d => d.required).map(d => ({
                ...d,
                key: 'doc-' + d.index
            }));
            if (gpaInput.value !== '') sources.unshift({
                key: 'gpa',
                index: '',
                name: 'GPA'
            });
            const keys = new Set(sources.map(d => d.key));
            [...mainCriteriaList.children].forEach(row => {
                if (!keys.has(row.dataset.key)) row.remove();
            });
            sources.forEach(doc => {
                let row = [...mainCriteriaList.children].find(r => r.dataset.key === doc.key);
                if (!row) {
                    const index = criterionIndex++;
                    row = document.createElement('div');
                    row.className = 'criterion-row border rounded-3 p-3 mb-3';
                    row.dataset.key = doc.key;
                    row.dataset.isBonus = '0';
                    row.innerHTML = `
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6"><strong class="criterion-title"></strong><div class="form-text">${doc.key === 'gpa' ? 'Tự động tính điểm GPA' : 'Provider đánh giá'}</div></div>
                            <div class="col-md-3"><label class="form-check-label"><input type="checkbox" class="form-check-input me-2 criterion-enabled" checked> Tính điểm</label></div>
                            <div class="col-md-3"><label class="form-label">Trọng số (%)</label><input type="number" name="criteria[${index}][weight]" class="form-control criterion-weight" min="0.01" max="100" step="0.01" required></div>
                        </div>
                        <input type="hidden" name="criteria[${index}][name]" class="criterion-name">
                        <input type="hidden" name="criteria[${index}][code]" class="criterion-code">
                        <input type="hidden" name="criteria[${index}][max_score]" class="criterion-max-score" value="10">
                        <input type="hidden" name="criteria[${index}][document_index]" class="criterion-document">`;
                    const enabled = row.querySelector('.criterion-enabled');
                    const weight = row.querySelector('.criterion-weight');
                    const state = mainState.get(doc.key);
                    enabled.checked = state?.enabled ?? true;
                    weight.value = state?.weight ?? '';
                    const sync = () => {
                        row.querySelectorAll('[name]').forEach(el => el.disabled = !enabled.checked);
                        mainState.set(doc.key, {
                            enabled: enabled.checked,
                            weight: weight.value
                        });
                        updateTotals();
                        clearError();
                    };
                    enabled.addEventListener('change', sync);
                    weight.addEventListener('input', sync);
                    mainCriteriaList.appendChild(row);
                    sync();
                }
                row.querySelector('.criterion-title').textContent = doc.name;
                row.querySelector('.criterion-name').value = doc.name;
                row.querySelector('.criterion-code').value = doc.key === 'gpa' ? 'GPA' : '';
                row.querySelector('.criterion-document').value = doc.index;
            });
            [...bonusCriteriaList.children].forEach(row => {
                const select = row.querySelector('.criterion-document');
                const old = select.value;
                select.replaceChildren(new Option('-- Chọn giấy tờ không bắt buộc --', ''));
                docs.filter(d => !d.required).forEach(d => select.add(new Option(d.name, d.index)));
                select.value = [...select.options].some(o => o.value === old) ? old : '';
            });
            updateTotals();
        }

        function addCriterion(criterion = {}, restoring = false) {
            if (!restoring && getCriterionRows().length >= 30) return showError('Chỉ được thiết lập tối đa 30 tiêu chí.');
            if (!restoring && !getDocuments().some(d => !d.required)) return showError('Vui lòng thêm giấy tờ không bắt buộc trước.');
            const index = criterionIndex++;
            const row = document.createElement('div');
            row.className = 'criterion-row border rounded-3 p-3 mb-3';
            row.dataset.isBonus = '1';
            row.innerHTML = `
                <div class="row g-3 align-items-end">
                    <div class="col-md-4"><label class="form-label">Tên tiêu chí</label><input name="criteria[${index}][name]" class="form-control criterion-name" maxlength="255" required></div>
                    <div class="col-md-4"><label class="form-label">Giấy tờ minh chứng</label><select name="criteria[${index}][document_index]" class="form-select criterion-document" required></select></div>
                    <div class="col-md-3"><label class="form-label">Điểm cộng tối đa</label><input type="number" name="criteria[${index}][weight]" class="form-control criterion-weight" min="0.01" max="100" step="0.01" required></div>
                    <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm remove-criterion" aria-label="Xóa tiêu chí"><i class="bi bi-trash"></i></button></div>
                </div>
                <input type="hidden" name="criteria[${index}][code]" class="criterion-code" value="">
                <input type="hidden" name="criteria[${index}][max_score]" class="criterion-max-score" value="10">`;
            row.querySelector('.remove-criterion').addEventListener('click', () => {
                row.remove();
                updateTotals();
                clearError();
            });
            row.addEventListener('input', () => {
                updateTotals();
                clearError();
            });
            row.querySelector('.criterion-name').value =
                criterion.criteria_name ?? '';

            row.querySelector('.criterion-weight').value =
                criterion.weight ?? '';

            bonusCriteriaList.appendChild(row);

            refreshDocumentOptions();

            // Khôi phục giấy tờ minh chứng đã lưu
            if (criterion.required_document_id != null) {
                const mappedIndex = documentIdMap.get(
                    String(criterion.required_document_id)
                );

                if (mappedIndex !== undefined) {
                    row.querySelector('.criterion-document').value =
                        mappedIndex;
                }
            }

            updateTotals();
            clearError();
        }
        gpaInput.addEventListener('input', () => {
            refreshDocumentOptions();
            clearError();
        });

        function updateTotals() {

            let mainTotal = 0;
            let bonusTotal = 0;

            getCriterionRows().forEach(row => {

                const weight = Number(
                    row.querySelector('.criterion-weight').value
                );

                if (
                    !Number.isFinite(weight) ||
                    weight <= 0
                ) {
                    return;
                }

                // Dùng số nguyên để tránh sai số thập phân
                const units = Math.round(weight * 100);

                if (row.dataset.isBonus === '1') {

                    bonusTotal += units;

                } else {

                    mainTotal += units;
                }

            });

            mainWeightTotal.textContent =
                formatNumber(mainTotal / 100) + '/100%';

            bonusWeightTotal.textContent =
                '+' + formatNumber(bonusTotal / 100) + ' điểm';

            mainWeightTotal.classList.toggle(
                'text-success',
                mainTotal === 10000
            );

            mainWeightTotal.classList.toggle(
                'text-danger',
                mainTotal !== 10000
            );

            mainCriteriaEmpty.classList.toggle(
                'd-none',
                mainCriteriaList.children.length > 0
            );

            bonusCriteriaEmpty.classList.toggle(
                'd-none',
                bonusCriteriaList.children.length > 0
            );

            return {
                main: mainTotal,
                bonus: bonusTotal
            };
        }

        // ==========================================
        // 9. KIỂM TRA TRƯỚC KHI GỬI XÉT DUYỆT
        // ==========================================

        // Hiển thị lỗi ngay dưới ô nhập bằng Bootstrap.
        let attemptedSubmit = false;
        let feedbackIndex = 0;
        const fieldFeedback = new WeakMap();
        const fieldNames = {
            scholarship_name: 'tên học bổng', amount: 'giá trị học bổng',
            start_date: 'ngày bắt đầu', end_date: 'hạn nộp hồ sơ',
            description: 'mô tả học bổng', required_gpa: 'GPA',
            required_year: 'năm học', required_major: 'ngành học'
        };

        function getFieldError(field) {
            if (!field.willValidate) return '';
            const value = field.value.trim();
            const name = field.name;
            const validity = field.validity;

            if (validity.badInput) return 'Vui lòng nhập giá trị hợp lệ.';
            if (field.required && value === '') {
                if (field.classList.contains('document-name')) return 'Tên giấy tờ không được để trống.';
                if (field.classList.contains('criterion-name')) return 'Tên tiêu chí không được để trống.';
                if (field.classList.contains('criterion-weight')) return 'Vui lòng nhập trọng số hoặc điểm cộng.';
                if (field.classList.contains('criterion-document')) return 'Vui lòng chọn giấy tờ minh chứng.';
                return 'Vui lòng nhập ' + (fieldNames[name] || 'thông tin bắt buộc') + '.';
            }
            if (value === '') return '';

            if (name === 'amount') {
                if (Number(value) <= 0) return 'Số tiền học bổng phải lớn hơn 0.';
                if (!/^\d{1,15}$/.test(value)) return 'Số tiền học bổng phải là số nguyên dương, tối đa 15 chữ số.';
            }
            if (name === 'required_gpa') {
                if (Number(value) < 0 || Number(value) > 4) return 'GPA phải nằm trong khoảng từ 0 đến 4.';
                if (!/^\d+(?:\.\d{1,2})?$/.test(value)) return 'GPA chỉ được có tối đa 2 chữ số thập phân.';
            }
            if (name === 'end_date') {
                const start = form.elements.namedItem('start_date').value;
                if (start && value < start) return 'Hạn nộp không được trước ngày bắt đầu.';
            }
            if (name === 'required_year') {
                const year = value.replace(/\s+/g, '');
                const unit = '(?:[1-9]|1[0-9]|20)';
                const simple = new RegExp('^(?:>=|<=)?' + unit + '$');
                const range = new RegExp('^(' + unit + ')-(' + unit + ')$');
                const list = new RegExp('^' + unit + '(?:,' + unit + ')+$');
                const match = year.match(range);
                if (!simple.test(year) && !list.test(year) && !(match && Number(match[1]) <= Number(match[2]))) {
                    return 'Năm học không hợp lệ. Ví dụ: 2, 2,3,4, >=2, <=3 hoặc 2-4.';
                }
            }
            if (field.classList.contains('criterion-weight')) {
                if (Number(value) <= 0 || Number(value) > 100 || !/^\d{1,3}(?:\.\d{1,2})?$/.test(value)) {
                    return 'Trọng số hoặc điểm cộng phải lớn hơn 0, không vượt quá 100 và có tối đa 2 chữ số thập phân.';
                }
            }
            if (field.maxLength >= 0 && value.length > field.maxLength) {
                return 'Thông tin vượt quá ' + field.maxLength + ' ký tự.';
            }
            if (!validity.valid) return 'Vui lòng nhập giá trị hợp lệ.';
            return '';
        }

        function renderFieldError(field, message) {
            let feedback = fieldFeedback.get(field);
            if (!message) {
                field.classList.remove('is-invalid');
                field.removeAttribute('aria-invalid');
                if (feedback) {
                    const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== feedback.id);
                    if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
                    else field.removeAttribute('aria-describedby');
                    feedback.remove();
                    fieldFeedback.delete(field);
                }
                return;
            }
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.id = 'scholarship-feedback-' + (++feedbackIndex);
                feedback.className = 'invalid-feedback d-block';
                field.insertAdjacentElement('afterend', feedback);
                fieldFeedback.set(field, feedback);
                field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), feedback.id].filter(Boolean).join(' '));
            }
            feedback.textContent = message;
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
        }

        function validateFields() {
            let firstInvalid = null;
            for (const field of form.elements) {
                if (!field.matches('input, textarea, select') || field.type === 'hidden') continue;
                const message = getFieldError(field);
                renderFieldError(field, message);
                if (message && !firstInvalid) firstInvalid = field;
            }
            if (firstInvalid) {
                firstInvalid.focus({preventScroll: true});
                firstInvalid.scrollIntoView({behavior: 'smooth', block: 'center'});
                return false;
            }
            return true;
        }

        function updateFieldFeedback(event) {
            const field = event.target;
            if (!field.matches('input, textarea, select') || field.type === 'hidden') return;
            if (attemptedSubmit || field.classList.contains('is-invalid') ||
                ['amount', 'required_gpa', 'required_year', 'end_date'].includes(field.name)) {
                if (field.value !== '' || attemptedSubmit || event.type === 'focusout' || field.validity.badInput) {
                    renderFieldError(field, getFieldError(field));
                } else {
                    renderFieldError(field, '');
                }
            }
            if (field.name === 'start_date') {
                const end = form.elements.namedItem('end_date');
                if (end.value || attemptedSubmit) renderFieldError(end, getFieldError(end));
            }
            // Bỏ tính điểm thì không giữ thông báo lỗi ở ô trọng số đã vô hiệu hóa.
            if (field.classList.contains('criterion-enabled')) {
                const weight = field.closest('.criterion-row').querySelector('.criterion-weight');
                if (weight.disabled) renderFieldError(weight, '');
                else if (attemptedSubmit) renderFieldError(weight, getFieldError(weight));
            }
        }

        function validateCriteria() {

            clearError();

            const rows = getCriterionRows();

            if (rows.length === 0) {

                showError(
                    'Vui lòng thiết lập ít nhất một tiêu chí chấm điểm.'
                );

                return false;
            }

            if (rows.length > 30) {
                showError('Chỉ được thiết lập tối đa 30 tiêu chí.');
                return false;
            }
            const usedNames = new Set();

            for (const row of rows) {

                const name = row.querySelector(
                    '.criterion-name'
                ).value.trim();

                const code = row.querySelector(
                    '.criterion-code'
                ).value;

                const maxScore = Number(
                    row.querySelector(
                        '.criterion-max-score'
                    ).value
                );

                const weight = Number(
                    row.querySelector(
                        '.criterion-weight'
                    ).value
                );

                const selectedDocument = row.querySelector(
                    '.criterion-document'
                ).value;

                if (name === '') {

                    showError(
                        'Tên tiêu chí không được để trống.'
                    );

                    return false;
                }

                const normalizedName = name.toLowerCase();
                if (normalizedName === 'gpa' && code !== 'GPA') {
                    showError('Tên GPA dành riêng cho tiêu chí GPA tự động.');
                    return false;
                }

                if (usedNames.has(normalizedName)) {

                    showError(
                        'Tên tiêu chí chấm điểm không được trùng nhau.'
                    );

                    return false;
                }

                usedNames.add(normalizedName);

                if (maxScore !== 10) {
                    showError(
                        'Tất cả tiêu chí phải sử dụng thang điểm 10.'
                    );

                    return false;
                }

                if (
                    !Number.isFinite(weight) ||
                    weight <= 0 ||
                    weight > 100
                ) {

                    showError(
                        'Trọng số hoặc điểm cộng phải lớn hơn 0 và không vượt quá 100.'
                    );

                    return false;
                }

                if (
                    code !== 'GPA' &&
                    selectedDocument === ''
                ) {

                    showError(
                        'Vui lòng chọn giấy tờ minh chứng cho tiêu chí: ' +
                        name
                    );

                    return false;
                }

                if (
                    selectedDocument !== '' &&
                    !getDocuments().some(item =>
                        item.index === selectedDocument
                    )
                ) {

                    showError(
                        'Giấy tờ minh chứng không hợp lệ.'
                    );

                    return false;
                }
            }

            const totals = updateTotals();

            if (totals.main !== 10000) {

                showError(
                    'Tổng trọng số tiêu chí chính phải bằng 100%. ' +
                    'Hiện tại: ' +
                    formatNumber(totals.main / 100) +
                    '%.'
                );

                return false;
            }

            return true;
        }

        // ==========================================
        // 10. ĐĂNG KÝ SỰ KIỆN
        // ==========================================

        addDocumentButton.addEventListener(
            'click',
            function() {
                addDocument();
            }
        );

        addCriterionButton.addEventListener(
            'click',
            function() {

                addCriterion();

            }
        );

        form.addEventListener('submit', function(event) {

            // Đồng bộ trạng thái tiêu chí chính trước khi gửi form
            mainCriteriaList.querySelectorAll('.criterion-row')
                .forEach(row => {

                    const enabled = row.querySelector(
                        '.criterion-enabled'
                    ).checked;

                    row.querySelectorAll('[name]').forEach(input => {
                        input.disabled = !enabled;
                    });
                });

            attemptedSubmit = true;
            clearError();
            if (!validateFields()) {
                event.preventDefault();
                return;
            }

            // Kiểm tra dữ liệu trước khi lưu
            if (!validateCriteria()) {

                event.preventDefault();

                criteriaError.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        });

        // ==========================================
        // 11. KHỞI TẠO GIAO DIỆN
        // ==========================================

        // Bước 1: Khôi phục giấy tờ đã lưu
        existingDocuments.forEach(doc => {
            addDocument(doc);
        });

        // Bước 2: Xác định các tiêu chí chính đã lưu
        const savedMainCriteria = new Map();

        existingCriteria.forEach(criterion => {

            if (Number(criterion.is_bonus) === 1) {
                return;
            }

            if (criterion.criteria_code === 'GPA') {
                savedMainCriteria.set('gpa', criterion);
                return;
            }

            if (criterion.required_document_id != null) {
                const mappedIndex = documentIdMap.get(
                    String(criterion.required_document_id)
                );

                if (mappedIndex !== undefined) {
                    savedMainCriteria.set(
                        'doc-' + mappedIndex,
                        criterion
                    );
                }
            }
        });

        // Bước 3: Khôi phục trạng thái tính điểm GPA
        if (gpaInput.value !== '') {

            const savedGpa = savedMainCriteria.get('gpa');

            mainState.set('gpa', {
                enabled: (!hasOldScholarship && existingCriteria.length === 0) || !!savedGpa,
                weight: savedGpa?.weight ?? ''
            });
        }

        // Bước 4: Khôi phục trạng thái tính điểm giấy tờ
        getDocuments()
            .filter(doc => doc.required)
            .forEach(doc => {

                const key = 'doc-' + doc.index;
                const savedCriterion = savedMainCriteria.get(key);

                mainState.set(key, {
                    enabled: (!hasOldScholarship && existingCriteria.length === 0) || !!savedCriterion,
                    weight: savedCriterion?.weight ?? ''
                });
            });

        // Bước 5: Hiển thị tiêu chí chính
        initializing = false;
        refreshDocumentOptions();

        // Bước 6: Khôi phục tiêu chí điểm cộng
        existingCriteria
            .filter(criterion => Number(criterion.is_bonus) === 1)
            .forEach(criterion => {
                addCriterion(criterion, true);
            });

        // Bước 7: Cập nhật tổng trọng số
        updateTotals();

        if (!hasOldScholarship && existingCriteria.length === 0 && <?= isset($scholarship) ? 'true' : 'false' ?>) {
            showError(
                'Học bổng này chưa có tiêu chí chấm điểm. ' +
                'Vui lòng thiết lập tiêu chí trước khi lưu.'
            );
        }
        form.addEventListener('input', updateFieldFeedback);
        form.addEventListener('change', updateFieldFeedback);
        form.addEventListener('focusout', updateFieldFeedback);
        form.noValidate = true;
    });
</script>