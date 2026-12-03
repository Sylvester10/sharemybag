<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<button type="submit" id="submit" class="auth-button <?= !empty($code_step) ? 'auth-code-submit' : '' ?>">
    <span class="auth-submit-label" <?= empty($label_hook) ? '' : $label_hook ?>><?= html_escape($label) ?></span>
    <?php if (!empty($code_step)): ?><span class="auth-code-busy">Verifying code…</span><?php endif; ?>
    <span class="spinner-border spinner-border-sm d-none" id="search-spinner" aria-hidden="true"></span>
</button>
