<?php $this->load->view('user_login/partials/shell_start', ['title' => 'Reset password']); ?>
<?php if (!$valid_code || empty($y)): ?>
    <?php $this->load->view('user_login/partials/state_icon', ['icon' => 'expired']); ?>
    <h1>This link has expired</h1>
    <p class="auth-muted">Use the link in your latest reset email.</p>
    <a class="auth-button" href="<?= base_url('forgot-password') ?>">Get a new link</a>
<?php else: ?>
    <?php $this->load->view('user_login/partials/state_icon', ['icon' => 'email', 'id' => 'resetCodeIcon']); ?>
    <h1 id="resetTitle" aria-live="polite">Reset password</h1>
    <?= form_open('recover_password/change_password_ajax', ['id' => 'change_pass_form', 'class' => 'auth-stack']) ?>
        <input type="hidden" name="email" value="<?= html_escape($y->email) ?>">
        <div class="auth-stack" data-reset-code-panel>
            <p class="auth-muted" id="resetIntro">Enter the code sent to <strong><?= html_escape(registration_email_hint($y->email)) ?></strong>.</p>
            <?php $this->load->view('user_login/partials/otp_inputs', [
                'hidden_name' => 'pass_reset_code', 'hidden_id' => 'resetCode', 'input_id_prefix' => 'resetOtp',
                'group_label' => 'Password reset code', 'described_by' => 'resetIntro', 'auto_submit' => true,
            ]); ?>
            <a class="auth-link" href="<?= base_url('forgot-password') ?>">Request a new code</a>
        </div>
        <fieldset class="auth-stack d-none" data-reset-password-panel disabled aria-label="New password">
            <?php $this->load->view('user_login/partials/password', ['label' => 'New password', 'name' => 'password', 'id' => 'password', 'minlength' => 6]); ?>
            <?php $this->load->view('user_login/partials/password', ['label' => 'Confirm password', 'name' => 'confirm_password', 'id' => 'confirmPassword', 'minlength' => 6]); ?>
            <?php $this->load->view('user_login/partials/password_rules', ['minlength' => 6]); ?>
        </fieldset>
        <div id="status_msg" role="status" aria-live="polite"></div>
        <?php $this->load->view('user_login/partials/submit', ['label' => 'Save password', 'code_step' => true]); ?>
        <button type="button" class="auth-link d-none" data-reset-back>Use a different code</button>
    <?= form_close() ?>
<?php endif; ?>
<a class="auth-link" href="<?= base_url('signin') ?>">Back to sign in</a>
<?php $this->load->view('user_login/partials/shell_end'); ?>
