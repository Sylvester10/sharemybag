<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="auth-field">
    <label for="<?= html_escape($id) ?>"><?= html_escape($label) ?></label>
    <div class="input-group auth-password">
        <input type="password" class="form-control" name="<?= html_escape($name) ?>" id="<?= html_escape($id) ?>"
               autocomplete="<?= empty($minlength) ? 'current-password' : 'new-password' ?>"
               <?php if (!empty($minlength)): ?>required minlength="<?= (int) $minlength ?>"<?php endif; ?>>
        <button type="button" class="toggle-password" data-target="<?= html_escape($id) ?>" aria-label="Show <?= html_escape(strtolower($label)) ?>" aria-pressed="false">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
                <circle cx="12" cy="12" r="2.5"/>
                <path class="auth-eye-slash" d="M3 3l18 18" stroke-linecap="round"/>
            </svg>
        </button>
    </div>
</div>
