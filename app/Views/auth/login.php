
<section class="login-section">
    <div class="login-container">

        <?php
        // Lấy thông báo từ session
        $loginError = $_SESSION['login_error'] ?? null;

        $loginSuccess =
            $_SESSION['login_success_message'] ?? null;

        $loginOldEmail =
            $_SESSION['login_old_email'] ?? '';

        // Hỗ trợ thông báo đăng ký thành công
        if (empty($loginSuccess)) {
            if (!empty($_SESSION['provider_register_pending'])) {
                $loginSuccess =
                    'Đăng ký thành công. Tài khoản nhà cung cấp đang chờ quản trị viên phê duyệt.';

            } elseif (!empty($_SESSION['register_success'])) {
                $loginSuccess =
                    'Đăng ký tài khoản thành công. Vui lòng đăng nhập.';
            }
        }

        // Xóa flash message sau khi lấy
        unset(
            $_SESSION['login_error'],
            $_SESSION['login_success_message'],
            $_SESSION['login_old_email'],
            $_SESSION['register_success'],
            $_SESSION['provider_register_pending']
        );
        ?>

        <!-- Tiêu đề -->
        <div class="login-header">
            <h1>Welcome back</h1>
            <p>Log in to continue your scholarship journey.</p>
        </div>

        <!-- Thông báo thành công -->
        <?php if (
            !empty($loginSuccess) &&
            !is_array($loginError)
        ): ?>

            <div class="alert alert-success login-alert d-flex align-items-start gap-2"
                role="status">

                <i class="bi bi-check-circle-fill flex-shrink-0"></i>

                <span>
                    <?= htmlspecialchars(
                        (string) $loginSuccess,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </span>
            </div>

        <?php endif; ?>

        <!-- Thông báo lỗi -->
        <?php if (is_array($loginError)): ?>

            <div class="alert alert-<?= ($loginError['type'] ?? '') === 'warning'
                    ? 'warning'
                    : 'danger' ?> login-alert d-flex align-items-start gap-2"
                role="alert">

                <i class="bi bi-exclamation-circle flex-shrink-0"></i>

                <span>
                    <?= htmlspecialchars(
                        (string) ($loginError['message'] ?? ''),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </span>
            </div>

        <?php endif; ?>

        <!-- Form đăng nhập -->
        <form action="/login"
            method="POST"
            class="login-form">

            <!-- CSRF token -->
            <input type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">

            <!-- Email -->
            <div class="form-group">
                <label for="login-email">
                    Email
                </label>

                <input type="email"
                    id="login-email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars(
                        (string) $loginOldEmail,
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                    required>
            </div>

            <!-- Mật khẩu -->
            <div class="form-group">
                <div class="login-password-label">
                    <label for="login-password">
                        Password
                    </label>

                    <a href="/forgot-password">
                        Forgot password?
                    </a>
                </div>

                <div class="password-field">
                    <input type="password"
                        id="login-password"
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

            <button type="submit" class="login-submit">
                Log in
            </button>
        </form>

        <p class="login-register">
            Don't have an account?
            <a href="/register">Sign up</a>
        </p>

    </div>
</section>

<script>
    // Bật / tắt hiển thị mật khẩu
    const passwordToggle =
        document.querySelector('.password-toggle');

    const passwordInput =
        document.getElementById('login-password');

    passwordToggle.addEventListener('click', function() {
        const icon = passwordToggle.querySelector('i');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';

            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');

            passwordToggle.setAttribute(
                'aria-label',
                'Hide password'
            );
        } else {
            passwordInput.type = 'password';

            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');

            passwordToggle.setAttribute(
                'aria-label',
                'Show password'
            );
        }
    });
</script>
