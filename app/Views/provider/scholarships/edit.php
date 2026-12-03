<?php

declare(strict_types=1);

/** @var array $scholarship */
/** @var array|false $requirements */
/** @var array $documents */
/** @var array $criteria */

$e = static fn($value): string =>
htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$id = (int) $scholarship['scholarship_id'];
$criteria = $criteria ?? [];

$isRejected = $scholarship['status'] === 'Rejected';
?>

<section class="provider-dashboard">
    <div class="mb-4">
        <a href="/provider/scholarships/<?= $id ?>"
            class="text-decoration-none text-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại chi tiết học bổng
        </a>
        <h2 class="h4 fw-bold mt-3">Chỉnh sửa học bổng</h2>
        <p class="text-muted">
            <?= $isRejected
                ? 'Cập nhật thông tin theo lý do từ chối và gửi Admin xét duyệt lại.'
                : 'Cập nhật thông tin học bổng trước khi Admin xét duyệt.' ?>
        </p>
    </div>

    <form action="/provider/scholarships/<?= $id ?>/edit"
        method="POST"
        id="scholarshipForm">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="provider-card mb-4">
            <h3 class="h6 fw-bold mb-4">
                <i class="bi bi-mortarboard me-2"></i>Thông tin học bổng
            </h3>

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Tên học bổng <span class="text-danger">*</span></label>
                    <input type="text"
                        name="scholarship_name"
                        class="form-control"
                        maxlength="255"
                        value="<?= $e($scholarship['scholarship_name'] ?? '') ?>"
                        required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Giá trị học bổng (VNĐ) <span class="text-danger">*</span></label>
                    <input type="number"
                        name="amount"
                        class="form-control"
                        min="1"
                        step="1"
                        value="<?= $e(number_format((float) $scholarship['amount'], 0, '.', '')) ?>"
                        required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Ngày bắt đầu <span class="text-danger">*</span></label>
                    <input type="date"
                        name="start_date"
                        class="form-control"
                        value="<?= $e(substr((string) ($scholarship['start_date'] ?? ''), 0, 10)) ?>"
                        required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Hạn nộp hồ sơ <span class="text-danger">*</span></label>
                    <input type="date"
                        name="end_date"
                        class="form-control"
                        value="<?= $e(substr((string) ($scholarship['end_date'] ?? ''), 0, 10)) ?>"
                        required>
                </div>

                <div class="col-12">
                    <label class="form-label">Mô tả học bổng <span class="text-danger">*</span></label>
                    <textarea name="description"
                        class="form-control"
                        rows="5"
                        required><?= $e($scholarship['description']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="provider-card mb-4">
            <h3 class="h6 fw-bold mb-4">
                <i class="bi bi-clipboard-check me-2"></i>Điều kiện ứng tuyển
            </h3>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">GPA tối thiểu (thang 4)</label>
                    <input type="number"
                        name="required_gpa"
                        class="form-control"
                        min="0" max="4" step="0.01"
                        value="<?= $e($requirements['required_gpa'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Năm học</label>
                    <input type="text"
                        name="required_year"
                        class="form-control"
                        maxlength="50"
                        placeholder="Ví dụ: 2,3,4 hoặc >=2"
                        value="<?= $e($requirements['required_year'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Ngành học</label>
                    <input type="text"
                        name="required_major"
                        class="form-control"
                        value="<?= $e($requirements['required_major'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="provider-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i>Giấy tờ yêu cầu
                </h3>

                <button type="button" class="btn btn-outline-primary btn-sm"
                    id="addDocument">
                    <i class="bi bi-plus-lg me-1"></i> Thêm giấy tờ
                </button>
            </div>

            <p class="text-muted small">
                Có thể thêm giấy tờ bắt buộc hoặc không bắt buộc.
            </p>

            <div id="documentList"></div>
        </div>


        <!-- 4. Thiết lập tiêu chí chấm điểm -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <h3 class="h6 fw-bold mb-0">
                <i class="bi bi-list-check me-2"></i>
                Thiết lập tiêu chí chấm điểm
            </h3>

        </div>

        <p class="text-muted small mb-3">
            Tiêu chí chính được tạo tự động.
            Tất cả tiêu chí sử dụng thang điểm 10.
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
                    Tiêu chí chính tự tạo từ GPA và giấy tờ bắt buộc.
                    Bỏ chọn Tính điểm nếu chỉ dùng để xác minh.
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
            <h4 class="h6 fw-semibold mb-0">
                Tiêu chí điểm cộng
            </h4>

            <button type="button"
                id="addCriterion"
                class="btn btn-outline-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                Thêm tiêu chí phụ
            </button>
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

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="/provider/scholarships/<?= $id ?>"
                class="btn btn-outline-secondary">
                Hủy
            </a>
            <button type="submit" class="btn btn-provider">
                <i class="bi <?= $isRejected
                                    ? 'bi-arrow-repeat'
                                    : 'bi-save' ?> me-1"></i>

                <?= $isRejected
                    ? 'Lưu và gửi duyệt lại'
                    : 'Lưu thay đổi' ?>
            </button>
        </div>
    </form>
</section>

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

        function addCriterion(criterion = {}) {
            if (getCriterionRows().length >= 30) return showError('Chỉ được thiết lập tối đa 30 tiêu chí.');
            if (!getDocuments().some(d => !d.required)) return showError('Vui lòng thêm giấy tờ không bắt buộc trước.');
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
                enabled: existingCriteria.length === 0 || !!savedGpa,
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
                    enabled: existingCriteria.length === 0 || !!savedCriterion,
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
                addCriterion(criterion);
            });

        // Bước 7: Cập nhật tổng trọng số
        updateTotals();

        if (existingCriteria.length === 0) {
            showError(
                'Học bổng này chưa có tiêu chí chấm điểm. ' +
                'Vui lòng thiết lập tiêu chí trước khi lưu.'
            );
        }
    });
</script>