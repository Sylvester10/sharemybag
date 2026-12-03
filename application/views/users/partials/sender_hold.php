<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<section class="sender-banner">
    <h2>Your account is on hold</h2>
    <p>You can’t book right now.</p>
    <?php if ($support_url): ?>
        <a class="sender-button" href="<?= html_escape($support_url) ?>">Message us</a>
    <?php endif; ?>
</section>
