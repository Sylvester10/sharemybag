<?php defined('BASEPATH') or exit('No direct script access allowed');
$events = array('details_updated' => 'Details updated', 'phone_cleared' => 'Phone cleared',
    'phone_verified' => 'Phone verified', 'signin_methods_updated' => 'Sign-in methods updated', 'phone_signin_updated' => 'Phone sign-in updated',
    'identity_updated' => 'Identity details updated', 'signed_in' => 'Signed in',
    'signed_out' => 'Signed out', 'admin_access' => 'Admin accessed account',
    'registration_email_sent'=>'Registration email sent', 'registration_email_failed'=>'Registration email failed');
$methods = array('registration'=>'Registration', 'password' => 'Password', 'email_code' => 'Email code',
    'whatsapp_code' => 'WhatsApp code', 'sms_code' => 'SMS code');
$format = function ($field, $value) {
    if ($value === null || $value === '') { return '—'; }
    if ($field === 'phone_signin_enabled') { return (int) $value ? 'Enabled' : 'Disabled'; }
    if ($field === 'signin_code_methods') {
        $labels = array();
        foreach (array(1 => 'Email', 2 => 'WhatsApp', 4 => 'SMS') as $bit => $label) { if (((int) $value & $bit) !== 0) { $labels[] = $label; } }
        return implode(', ', $labels);
    }
    if ($field === 'phone_otp_channel') { return $value === 'whatsapp' ? 'WhatsApp' : 'SMS'; }
    if ($field === 'is_verified') { return array(0 => 'Unverified', 1 => 'Pending', 2 => 'Approved')[(int) $value] ?? (string) $value; }
    if ($field === 'account_status') { return (int) $value ? 'Active' : 'Blocked'; }
    return (string) $value;
};
$icons = array('details_updated' => 'la-pen', 'identity_updated' => 'la-id-card', 'phone_cleared' => 'la-phone-slash',
    'phone_verified' => 'la-phone', 'signin_methods_updated' => 'la-key', 'phone_signin_updated' => 'la-key',
    'signed_in' => 'la-sign-in-alt', 'signed_out' => 'la-sign-out-alt', 'admin_access' => 'la-user-shield',
    'registration_email_sent' => 'la-envelope', 'registration_email_failed' => 'la-exclamation-circle');
$when = function ($raw) {
    $time = strtotime((string) $raw);
    return $time ? date('j M Y, g:i A', $time) : (string) $raw;
}; ?>
<?php if (!$available): ?>
    <div class="smb-tl-empty"><i class="las la-history" aria-hidden="true"></i><span>Activity History is not available yet.</span></div>
<?php elseif (!$rows): ?>
    <div class="smb-tl-empty"><i class="las la-history" aria-hidden="true"></i><span>No activity recorded yet.</span></div>
<?php else: ?>
    <ol class="smb-tl">
    <?php foreach ($rows as $entry): ?>
        <?php
        $changes = json_decode((string) $entry->changes, true);
        $failed = $entry->event === 'registration_email_failed';
        ?>
        <li class="smb-tl-item<?= $failed ? ' is-failed' : '' ?>">
            <span class="smb-tl-dot"><i class="las <?= $icons[$entry->event] ?? 'la-user-edit' ?>" aria-hidden="true"></i></span>
            <div class="smb-tl-body">
                <div class="smb-tl-head">
                    <b><?= html_escape($events[$entry->event] ?? 'Account updated') ?></b>
                    <time datetime="<?= html_escape($entry->date_added) ?>"><?= html_escape($when($entry->date_added)) ?></time>
                </div>
                <div class="smb-tl-meta">
                    <?= html_escape(ucfirst($entry->actor_type)) ?>: <?= html_escape($entry->actor_name) ?>
                    <?php if ($entry->method): ?> &middot; <?= html_escape($methods[$entry->method] ?? $entry->method) ?><?php endif; ?>
                </div>
                <?php if (is_array($changes) && $changes): ?>
                    <div class="smb-tl-changes">
                        <?php foreach ($changes as $field => $values): ?>
                            <?php if (!isset(User_activity_model::FIELDS[$field])) { continue; } ?>
                            <div class="smb-tl-change">
                                <span class="smb-tl-field"><?= html_escape(User_activity_model::FIELDS[$field]) ?></span>
                                <span class="smb-tl-values">
                                    <span class="smb-tl-old"><?= html_escape($format($field, $values['before'] ?? null)) ?></span>
                                    <i class="las la-arrow-right" aria-label="changed to"></i>
                                    <span class="smb-tl-new"><?= html_escape($format($field, $values['after'] ?? null)) ?></span>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php if ($page > 1 || $more): ?>
<div class="smb-tl-pager">
    <?php if ($page > 1): ?><button type="button" class="btn btn-default btn-sm" data-activity-page="<?= $page - 1 ?>"><i class="las la-angle-left" aria-hidden="true"></i> Newer</button><?php endif; ?>
    <?php if ($more): ?><button type="button" class="btn btn-default btn-sm" data-activity-page="<?= $page + 1 ?>">Older <i class="las la-angle-right" aria-hidden="true"></i></button><?php endif; ?>
</div>
<?php endif; ?>
