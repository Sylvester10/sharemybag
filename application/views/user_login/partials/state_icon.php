<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="auth-state-icon" <?php if (!empty($id)): ?>id="<?= html_escape($id) ?>"<?php endif; ?> aria-hidden="true">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
        <?php if ($icon === 'expired'): ?>
            <circle cx="12" cy="12" r="8.5"/>
            <path d="M12 7.5V12l3 2"/>
        <?php else: ?>
            <rect x="3" y="5" width="18" height="14" rx="2"/>
            <path d="m4 7 8 6 8-6"/>
        <?php endif; ?>
    </svg>
</div>
