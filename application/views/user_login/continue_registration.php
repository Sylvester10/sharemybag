<?php $this->load->view('user_login/partials/shell_start', ['title' => 'Finish signing up']); ?>
<?php $this->load->view('user_login/partials/state_icon', ['icon' => $expired_link ? 'expired' : 'email']); ?>
<h1>Finish signing up</h1>
<?php if ($resume_token): ?>
    <p class="auth-muted">Your details are saved. We’ll send a new code to <strong><?= html_escape($email_hint) ?></strong>.</p>
<?php elseif ($expired_link): ?>
    <p class="auth-muted">This link has expired. Enter your email to continue.</p>
<?php endif; ?>

<?= form_open($resume_token ? 'registration/resend_verification_email_ajax' : 'registration/start_ajax', ['id' => 'registration_recovery_form', 'class' => 'auth-stack']) ?>
    <?php if ($resume_token): ?>
        <input type="hidden" name="resume_token" value="<?= html_escape($resume_token) ?>">
    <?php else: ?>
        <div class="auth-field">
            <label for="recovery_email">Email</label>
            <input type="email" class="form-control" id="recovery_email" name="email" required autocomplete="email">
        </div>
    <?php endif; ?>
    <div id="status_msg" role="status" aria-live="polite"></div>
    <?php $this->load->view('user_login/partials/submit', ['label' => $resume_token ? 'Send code' : 'Continue']); ?>
<?= form_close() ?>
<?php if ($resume_token): ?>
    <a class="auth-link" href="<?= base_url('continue-registration') ?>">Use a different email</a>
<?php endif; ?>
<p class="auth-foot">Already finished? <a href="<?= base_url('signin') ?>">Sign in</a></p>
<?php $this->load->view('user_login/partials/shell_end'); ?>
