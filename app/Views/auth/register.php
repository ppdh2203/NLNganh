
<?php
$registerError = $_SESSION['register_error'] ?? null;
$registerOld = $_SESSION['register_old'] ?? [];

unset(
    $_SESSION['register_error'],
    $_SESSION['register_old']
);

$oldRole = ($registerOld['role'] ?? '') === 'provider'
    ? 'provider'
    : 'student';

$oldValues = is_array($registerOld['values'] ?? null)
    ? $registerOld['values']
    : [];

// Lấy lại dữ liệu đã nhập và chống XSS
$old = static function (
    string $role,
    string $field
) use ($oldRole, $oldValues): string {
    return htmlspecialchars(
        $role === $oldRole
            ? (string) ($oldValues[$field] ?? '')
            : '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};
?>

<section class="register-section">
    <div class="register-container">

        <!-- Tiêu đề -->
        <div class="register-header">
            <h1>Create your account</h1>
            <p>Start your scholarship journey today.</p>
        </div>

        <!-- Thông báo lỗi đăng ký -->
        <?php if (is_string($registerError) && $registerError !== ''): ?>
            <div class="alert alert-danger login-alert d-flex align-items-start gap-2"
                id="register-alert"
                role="alert"
                data-role="<?= $oldRole ?>">

                <i class="bi bi-exclamation-circle flex-shrink-0"></i>

                <div>
                    <?= htmlspecialchars(
                        $registerError,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>

                    <?php if ($oldRole === 'provider'): ?>
                        <div class="small mt-1">
                            Vui lòng nhập lại mật khẩu và chọn lại giấy tờ, logo (nếu có).
                        </div>
                    <?php else: ?>
                        <div class="small mt-1">
                            Vui lòng nhập lại mật khẩu và xác nhận mật khẩu.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="register-forms">

            <!-- =========================
                 FORM STUDENT
            ========================== -->

            <form id="student-form"
                class="register-form"
                action="/register"
                method="POST">

                <!-- CSRF token -->
                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                <input type="hidden"
                    name="role"
                    value="student">

                <div class="form-row">
                    <div class="form-group">
                        <label for="student-full-name">
                            Full name
                        </label>

                        <input type="text"
                            id="student-full-name"
                            name="full_name"
                            placeholder="Enter your full name"
                            value="<?= $old('student', 'full_name') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="student-code">
                            Student code
                        </label>

                        <input type="text"
                            id="student-code"
                            name="student_code"
                            placeholder="Enter your student code"
                            value="<?= $old('student', 'student_code') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="student-address">
                            Address
                        </label>

                        <input type="text"
                            id="student-address"
                            name="address"
                            placeholder="Enter your address"
                            value="<?= $old('student', 'address') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="student-email">
                            Email
                        </label>

                        <input type="email"
                            id="student-email"
                            name="email"
                            placeholder="Enter your email"
                            value="<?= $old('student', 'email') ?>"
                            required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="student-school">
                            School
                        </label>

                        <input type="text"
                            id="student-school"
                            name="school"
                            placeholder="Enter your school"
                            value="<?= $old('student', 'school') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="student-major">
                            Major
                        </label>

                        <input type="text"
                            id="student-major"
                            name="major"
                            placeholder="Enter your major"
                            value="<?= $old('student', 'major') ?>"
                            required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="student-cohort">
                            Cohort
                        </label>

                        <input type="number"
                            id="student-cohort"
                            name="cohort"
                            placeholder="Example: 49"
                            value="<?= $old('student', 'cohort') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="student-phone">
                            Phone number
                        </label>

                        <input type="tel"
                            id="student-phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            value="<?= $old('student', 'phone') ?>"
                            required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="student-password">
                            Password
                        </label>

                        <div class="password-field">
                            <input type="password"
                                id="student-password"
                                name="password"
                                placeholder="Enter your password"
                                required>

                            <button type="button"
                                class="password-toggle"
                                aria-label="Show password">

                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="student-password-confirmation">
                            Confirm password
                        </label>

                        <div class="password-field">
                            <input type="password"
                                id="student-password-confirmation"
                                name="password_confirmation"
                                placeholder="Enter your password again"
                                required>

                            <button type="button"
                                class="password-toggle"
                                aria-label="Show password">

                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="register-submit">
                    Create account
                </button>
            </form>

            <!-- =========================
                 FORM PROVIDER
            ========================== -->

            <form id="provider-form"
                class="register-form"
                action="/register"
                method="POST"
                enctype="multipart/form-data"
                hidden>

                <!-- CSRF token -->
                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                <input type="hidden"
                    name="role"
                    value="provider">

                <div class="form-row">
                    <div class="form-group">
                        <label for="provider-name">
                            Provider name
                        </label>

                        <input type="text"
                            id="provider-name"
                            name="provider_name"
                            placeholder="Enter provider name"
                            value="<?= $old('provider', 'provider_name') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="organization">
                            Organization
                        </label>

                        <input type="text"
                            id="organization"
                            name="organization"
                            placeholder="Enter organization name"
                            value="<?= $old('provider', 'organization') ?>">
                    </div>
                </div>

                <!-- Logo nhà cung cấp -->
                <div class="form-group">
                    <label for="provider-logo">
                        Organization logo (optional)
                    </label>

                    <input type="file"
                        id="provider-logo"
                        name="provider_logo"
                        accept=".jpg,.jpeg,.png">

                    <small>
                        JPG, JPEG or PNG. Maximum 2MB.
                    </small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="provider-email">
                            Login email
                        </label>

                        <input type="email"
                            id="provider-email"
                            name="email"
                            placeholder="Enter your email"
                            value="<?= $old('provider', 'email') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="contact-email">
                            Contact email
                        </label>

                        <input type="email"
                            id="contact-email"
                            name="contact_email"
                            placeholder="Enter contact email"
                            value="<?= $old('provider', 'contact_email') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="provider-phone">
                            Phone number
                        </label>

                        <input type="tel"
                            id="provider-phone"
                            name="phone"
                            placeholder="Enter phone number"
                            value="<?= $old('provider', 'phone') ?>">
                    </div>

                    <div class="form-group">
                        <label for="provider-address">
                            Provider address
                        </label>

                        <input type="text"
                            id="provider-address"
                            name="provider_address"
                            placeholder="Enter provider address"
                            maxlength="255"
                            value="<?= $old('provider', 'provider_address') ?>"
                            required>
                    </div>
                </div>

                <!-- Giấy tờ xác minh -->
                <div class="form-group">
                    <label for="verification-document">
                        Verification document
                    </label>

                    <input type="file"
                        id="verification-document"
                        name="verification_document"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required>

                    <small>
                        PDF, JPG, JPEG or PNG.
                    </small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="provider-password">
                            Password
                        </label>

                        <input type="password"
                            id="provider-password"
                            name="password"
                            placeholder="Enter your password"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="provider-password-confirmation">
                            Confirm password
                        </label>

                        <input type="password"
                            id="provider-password-confirmation"
                            name="password_confirmation"
                            placeholder="Enter your password again"
                            required>
                    </div>
                </div>

                <button type="submit" class="register-submit">
                    Create account
                </button>
            </form>
        </div>

        <!-- Chuyển Student / Provider -->
        <div class="register-switch">
            <button type="button"
                class="register-switch-btn active"
                id="student-switch">

                <i class="bi bi-mortarboard"></i>
                Student
            </button>

            <button type="button"
                class="register-switch-btn"
                id="provider-switch">

                <i class="bi bi-building"></i>
                Scholarship Provider
            </button>
        </div>

        <p class="register-login">
            Already have an account?
            <a href="/login">Log in</a>
        </p>

    </div>
</section>

<script>
    // Lấy form và nút chuyển loại tài khoản
    const studentForm = document.getElementById('student-form');
    const providerForm = document.getElementById('provider-form');
    const studentSwitch = document.getElementById('student-switch');
    const providerSwitch = document.getElementById('provider-switch');

    // Lấy thông báo lỗi
    const registerAlert = document.getElementById('register-alert');

    // Xác định loại tài khoản cần hiển thị
    const params = new URLSearchParams(window.location.search);

    const role = registerAlert
        ? registerAlert.dataset.role
        : params.get('role');

    // Chỉ hiển thị thông báo của đúng loại tài khoản
    function syncRegisterAlert(selectedRole) {
        if (!registerAlert) return;

        const show =
            registerAlert.dataset.role === selectedRole;

        registerAlert.classList.toggle('d-flex', show);
        registerAlert.classList.toggle('d-none', !show);
    }

    // Mở sẵn form Provider nếu được yêu cầu
    if (role === 'provider') {
        studentForm.hidden = true;
        providerForm.hidden = false;

        studentSwitch.classList.remove('active');
        providerSwitch.classList.add('active');
    }

    // Hiển thị form Student
    studentSwitch.addEventListener('click', function() {
        syncRegisterAlert('student');

        studentForm.hidden = false;
        providerForm.hidden = true;

        studentSwitch.classList.add('active');
        providerSwitch.classList.remove('active');
    });

    // Hiển thị form Provider
    providerSwitch.addEventListener('click', function() {
        syncRegisterAlert('provider');

        studentForm.hidden = true;
        providerForm.hidden = false;

        providerSwitch.classList.add('active');
        studentSwitch.classList.remove('active');
    });

    // Bật / tắt hiển thị mật khẩu
    const passwordToggles =
        document.querySelectorAll('.password-toggle');

    passwordToggles.forEach(function(button) {
        button.addEventListener('click', function() {
            const input =
                button.parentElement.querySelector('input');

            const icon = button.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';

                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');

                button.setAttribute(
                    'aria-label',
                    'Hide password'
                );
            } else {
                input.type = 'password';

                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');

                button.setAttribute(
                    'aria-label',
                    'Show password'
                );
            }
        });
    });
</script>
