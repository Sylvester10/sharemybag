<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<ul class="auth-password-rules" aria-label="Password guidance">
    <li class="auth-password-rule" data-password-length="<?= (int) $minlength ?>"><?= (int) $minlength ?> or more characters</li>
    <li class="auth-password-rule" data-password-uppercase>One capital letter (recommended)</li>
    <li class="auth-password-rule" data-password-number>One number (recommended)</li>
</ul>
