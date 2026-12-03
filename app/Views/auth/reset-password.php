<?php

/**
 * @var bool $valid
 * @var string|null $error
 */

?>

<section class="login-section">

    <div class="login-container">

        <div class="login-header">

            <h1>Reset password</h1>

            <p>
                Create a new password for your account.
            </p>

        </div>

        <?php if (!empty($error)): ?>

            <div class="alert alert-danger login-alert"
                role="alert">

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>

        <?php if (!$valid): ?>

            <div class="alert alert-warning">

                Đường dẫn không hợp lệ, đã hết hạn
                hoặc đã được sử dụng.

            </div>

            <p class="login-register">

                <a href="/forgot-password">
                    Request a new link
                </a>

            </p>

        <?php else: ?>

            <form action="/reset-password"
                method="POST"
                class="login-form">

                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                <!-- Mật khẩu mới -->

                <div class="form-group">

                    <label for="new-password">
                        New password
                    </label>

                    <div class="password-field">

                        <input type="password"
                            id="new-password"
                            name="password"
                            placeholder="Enter new password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required>

                        <button type="button"
                            class="password-toggle"
                            aria-label="Show password">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                    <small>
                        Password must be at least 8 characters.
                    </small>

                </div>

                <!-- Xác nhận mật khẩu -->

                <div class="form-group">

                    <label for="confirm-password">
                        Confirm password
                    </label>

                    <div class="password-field">

                        <input type="password"
                            id="confirm-password"
                            name="password_confirmation"
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required>

                        <button type="button"
                            class="password-toggle"
                            aria-label="Show password">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <button type="submit"
                    class="login-submit">

                    Reset password

                </button>

            </form>

        <?php endif; ?>

        <p class="login-register">

            <a href="/login">

                <i class="bi bi-arrow-left"></i>

                Back to login

            </a>

        </p>

    </div>

</section>

<script>
    // Bật / tắt hiển thị mật khẩu
    document.querySelectorAll(
        '.login-form .password-toggle'
    ).forEach(button => {

        button.addEventListener('click', () => {

            const input = button.parentElement
                .querySelector('input');

            const icon = button.querySelector('i');

            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';

            icon.className = show
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

            button.setAttribute(
                'aria-label',
                show ? 'Hide password' : 'Show password'
            );

        });

    });
</script>