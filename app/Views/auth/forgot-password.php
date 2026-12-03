<?php

/** @var string|null $message */

?>

<section class="login-section">

    <div class="login-container">

        <div class="login-header">

            <h1>Forgot password?</h1>

            <p>
                Enter your registered email to receive
                a password reset link.
            </p>

        </div>

        <?php if (!empty($message)): ?>

            <div class="alert alert-info login-alert"
                role="status">

                <?= htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>

        <form action="/forgot-password"
            method="POST"
            class="login-form">

            <input type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">

            <div class="form-group">

                <label for="reset-email">
                    Email
                </label>

                <input type="email"
                    id="reset-email"
                    name="email"
                    placeholder="Enter your email"
                    autocomplete="email"
                    maxlength="255"
                    required>

            </div>

            <button type="submit"
                class="login-submit">

                Send reset link

            </button>

        </form>

        <p class="login-register">

            <a href="/login">

                <i class="bi bi-arrow-left"></i>

                Back to login

            </a>

        </p>

    </div>

</section>