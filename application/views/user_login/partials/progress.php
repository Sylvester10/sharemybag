<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="auth-progress" data-auth-progress="<?= (int) $step ?>" role="progressbar" aria-label="Sign-up progress"
     aria-valuemin="0" aria-valuemax="4" aria-valuenow="<?= (int) $step ?>">
    <span></span>
</div>
<div class="auth-step-row">
    <?php if (!empty($back_button)): ?>
        <button type="button" class="auth-back d-none" id="signup_change_email" aria-label="Back to email">←</button>
    <?php endif; ?>
    <span class="auth-step-label" data-auth-step-label>Step <?= (int) $step ?> of 4</span>
</div>
