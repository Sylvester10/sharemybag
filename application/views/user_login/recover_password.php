<?php $this->load->view('user_login/partials/shell_start', ['title' => 'Reset your password']); ?>
<?php $this->load->view('user_login/partials/state_icon', ['icon' => 'email']); ?>
<h1 id="recoveryTitle" tabindex="-1">Reset your password</h1>
<p class="auth-muted" data-reset-request-intro>Enter the email address on your account.</p>
<?= form_open('recover_password/password_recovery_ajax', ['id' => 'recover_password_form', 'class' => 'auth-stack']) ?>
    <div class="auth-field">
        <label for="email">Email</label>
        <input type="email" class="form-control" name="email" id="email" required autocomplete="email">
    </div>
    <div id="status_msg" role="status" aria-live="polite"></div>
    <?php $this->load->view('user_login/partials/submit', ['label' => 'Send reset code']); ?>
<?= form_close() ?>
<p class="auth-muted d-none" data-reset-request-sent role="status">We sent password reset instructions to <strong></strong>.</p>
<a class="auth-link" href="<?= base_url('signin') ?>">Back to sign in</a>
<?php $this->load->view('user_login/partials/shell_end'); ?>
