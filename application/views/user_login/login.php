<?php
$auth_options = ['title' => 'Sign in to your account', 'phone_input' => true];
$this->load->view('user_login/partials/shell_start', $auth_options);
?>
<h1 class="auth-centered" id="loginTitle" aria-live="polite">Sign in to your account</h1>
<p class="auth-muted d-none" id="loginSubtitle" aria-live="polite"></p>

<?= form_open('user_login/login_ajax', ['id' => 'user_login_form', 'class' => 'auth-stack', 'data-passwordless-request-form' => '']) ?>
    <input type="hidden" name="identifier_type" id="login_identifier_type" value="email">
    <input type="hidden" id="requested_page" value="<?= html_escape($this->session->is_requested ? $this->session->requested_page : base_url('dashboard')) ?>">
    <div class="auth-segment" role="group" aria-label="Sign-in method" data-identifier-tabs="email">
        <button type="button" data-login-identifier-toggle="email" aria-pressed="true">Email</button>
        <button type="button" data-login-identifier-toggle="phone" aria-pressed="false">Phone</button>
    </div>
    <div class="auth-stack" data-login-credentials-panel>
        <div class="auth-field" data-login-email-panel>
            <label for="login_email">Email</label>
            <input type="email" class="form-control" name="email" id="login_email" autocomplete="username" required>
        </div>
        <div class="auth-field d-none" data-login-phone-panel>
            <?php $this->load->view('partials/phone_input', [
                'field_name' => 'phone', 'country_code_name' => 'country_code',
                'country_code_id' => 'login_country_code', 'input_id' => 'login_phone_number',
                'country_code' => '+234', 'wrapper_class' => 'auth-field', 'label' => 'Phone', 'show_required_marker' => false, 'required' => true, 'disabled' => true,
            ]); ?>
        </div>
        <div class="auth-stack d-none" id="login-password-panel" data-password-panel>
            <?php $this->load->view('user_login/partials/password', ['label' => 'Password', 'name' => 'password', 'id' => 'password']); ?>
            <a class="auth-forgot" href="<?= base_url('forgot-password') ?>">Forgot password?</a>
        </div>
        <div id="status_msg" role="status" aria-live="polite"></div>
        <?php $this->load->view('user_login/partials/submit', ['label' => 'Email me a code', 'label_hook' => 'data-login-submit-label']); ?>
        <div class="auth-divider" aria-hidden="true">or</div>
        <button type="button" class="auth-button auth-button-accent" data-password-mode-toggle aria-expanded="false" aria-controls="login-password-panel">Sign in with password</button>
    </div>
<?= form_close() ?>

<?= form_open('user_login/passwordless_verify_ajax', ['id' => 'passwordless_code_form', 'class' => 'auth-stack d-none', 'data-passwordless-code-panel' => '']) ?>
    <input type="hidden" name="challenge_token" data-challenge-token>
    <?php $this->load->view('user_login/partials/otp_inputs', [
        'hidden_name' => 'code', 'hidden_id' => 'passwordlessCode', 'input_id_prefix' => 'passwordlessOtp',
        'group_label' => 'One-time sign-in code', 'described_by' => 'loginSubtitle', 'auto_submit' => true,
    ]); ?>
    <div class="auth-muted d-none" id="passwordless_code_status" role="status">
        <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Verifying code…
    </div>
    <div class="auth-links">
        <div data-passwordless-resend data-cooldown="30">
            <button type="button" class="auth-link" data-passwordless-resend-button disabled>
                <span data-passwordless-resend-label data-passwordless-resend-countdown>Resend code</span>
            </button>
            <span class="spinner-border spinner-border-sm d-none" id="passwordless-resend-spinner" role="status" aria-label="Resending code"></span>
        </div>
        <button type="button" class="auth-link" data-change-identifier>Use a different email</button>
    </div>
<?= form_close() ?>
<p class="auth-foot" data-login-footer>New here? <a href="<?= base_url('registration') ?>">Create an account</a></p>
<?php $this->load->view('user_login/partials/shell_end', $auth_options); ?>
