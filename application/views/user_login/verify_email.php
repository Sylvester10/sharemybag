<?php
$this->load->view('user_login/partials/shell_start', ['title' => 'Verify your email']);
$this->load->view('user_login/partials/progress', ['step' => 3]);
?>
<h1 data-registration-verification-title aria-live="polite">Check your email</h1>
<p class="auth-muted" id="verification_intro">Enter the 6-digit code sent to <strong><?= html_escape(registration_email_hint($verification_email)) ?></strong>.</p>

<?= form_open('registration/verify_email_ajax', ['id' => 'verify_email_form', 'class' => 'auth-stack', 'data-auth-verification-step' => 'code']) ?>
    <input type="hidden" name="resume_token" id="resume_token" value="<?= html_escape($resume_token) ?>">
    <input type="hidden" name="verification_step" value="code">
    <div data-registration-code-panel>
        <?php $this->load->view('user_login/partials/otp_inputs', [
            'hidden_name' => 'verification_code', 'hidden_id' => 'verificationCode', 'input_id_prefix' => 'otp',
            'group_label' => 'Email verification code', 'autofocus' => true, 'auto_submit' => true,
            'described_by' => 'verification_intro',
        ]); ?>
    </div>
    <fieldset class="auth-stack d-none" data-registration-password-panel disabled aria-label="Create a password">
        <?php $this->load->view('user_login/partials/password', ['label' => 'Password', 'name' => 'password', 'id' => 'password', 'minlength' => 8]); ?>
        <?php $this->load->view('user_login/partials/password', ['label' => 'Confirm password', 'name' => 'confirm_password', 'id' => 'confirmPassword', 'minlength' => 8]); ?>
        <?php $this->load->view('user_login/partials/password_rules', ['minlength' => 8]); ?>
    </fieldset>
    <div id="status_msg" role="status" aria-live="polite"></div>
    <?php $this->load->view('user_login/partials/submit', ['label' => 'Create account', 'code_step' => true]); ?>
<?= form_close() ?>

<div class="auth-muted" id="resend_verification_email" data-cooldown="<?= (int) $resend_cooldown_seconds ?>">
    <button type="button" class="auth-link resend-link">Resend code</button>
    <span class="d-none resend-countdown"></span>
    <span class="spinner-border spinner-border-sm d-none" id="search-spinners" role="status" aria-label="Resending code"></span>
</div>
<?php $this->load->view('user_login/partials/shell_end'); ?>
