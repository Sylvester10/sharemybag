<?php
$activityUserId = (int) $y->id;
$user = $y;
$is_support = get_instance()->get_admin_role() === 'customer_support';
$value = function ($text) {
    $text = trim((string) $text);
    return $text === '' ? '<span class="smb-na">N/A</span>' : html_escape($text);
};
$name = trim($user->firstname . ' ' . $user->lastname);
$initials = mb_strtoupper(mb_substr(trim((string) $user->firstname), 0, 1) . mb_substr(trim((string) $user->lastname), 0, 1));
$selfie = $is_support ? '' : smb_protected_file('selfie', $user->selfie ?? '');
$id_card = $is_support ? '' : smb_protected_file('id_cards', $user->id_card ?? '');
$utility = $is_support ? '' : smb_protected_file('utility', $user->utility ?? '');
$social = smb_social($user->platform ?? '', $user->socials ?? '');
$last_login = trim((string) ($user->last_login ?? '')) !== '' ? get_last_login_ago($user->last_login) : '';
$summary = array_filter(array(
    'Registered ' . x_date($user->date_registered),
    $last_login !== '' ? 'Last login ' . $last_login : '',
));
?>
<?php echo flash_message_success('status_msg'); ?>
<?php echo flash_message_danger('status_msg_error'); ?>
<?php echo custom_validation_errors(); ?>

<div class="smb-profile smb-user-profile">
    <div class="smb-profile-head">
        <div class="smb-profile-bar">
            <a class="btn btn-default smb-back admin-back-btn" href="<?php echo base_url('admin_users'); ?>"><i class="las la-arrow-left" aria-hidden="true"></i> Users</a>
            <div class="smb-profile-btns admin-page-actions">
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#userActivityHistory"><i class="las la-history" aria-hidden="true"></i> Activity History</button>
                <button type="button" class="btn btn-primary smb-dark" data-toggle="modal" data-target="#update<?= (int) $user->id ?>"><i class="las la-pen" aria-hidden="true"></i> Update Details</button>
            </div>
        </div>
        <div class="smb-profile-title smb-user-title">
            <?php if ($selfie !== ''): ?>
                <span class="smb-av smb-av-photo smb-av-lg"><img src="<?= html_escape($selfie) ?>" alt="<?= html_escape($name) ?>"></span>
            <?php else: ?>
                <span class="smb-av smb-av-lg" role="img" aria-label="Client initials"><?= html_escape($initials) ?></span>
            <?php endif; ?>
            <div>
                <h2><?= html_escape($name) ?></h2>
                <div class="smb-profile-sub"><?= html_escape(implode(' · ', $summary)) ?></div>
            </div>
        </div>
    </div>

    <?php if (registration_can_resume($user)): ?>
        <div class="smb-profile-strip">
            <i class="las la-envelope" aria-hidden="true"></i>
            <div class="smb-grow"><b>Registration not finished</b>Last registration email: <?= html_escape($last_registration_email ?: 'Not sent yet') ?></div>
            <?= registration_email_action($user) ?>
        </div>
    <?php endif; ?>

    <div class="smb-profile-cards">
        <section class="smb-info">
            <h3><i class="las la-user" aria-hidden="true"></i> Contact</h3>
            <dl>
                <dt>Email</dt><dd><?= $value($user->email) ?></dd>
                <dt>Phone</dt><dd><?= $value($user->number) ?></dd>
                <dt>Social</dt><dd><?= $social !== '' ? $social : '<span class="smb-na">N/A</span>' ?></dd>
                <dt>Country</dt><dd><?= trim((string) $user->country) !== '' ? smb_country($user->country) : '<span class="smb-na">N/A</span>' ?></dd>
                <dt>Address</dt><dd><?= $value($user->address) ?></dd>
                <dt>City</dt><dd><?= $value($user->state) ?></dd>
                <dt>Postal code</dt><dd><?= $value($user->post_code) ?></dd>
            </dl>
        </section>
        <section class="smb-info">
            <h3><i class="las la-shield-alt" aria-hidden="true"></i> Account</h3>
            <dl>
                <dt>Verification</dt><dd><?= user_verification_badge($user->is_verified ?? 0) ?></dd>
                <dt>Account status</dt><dd><?= account_status_badge($user->account_status ?? 1, $user->is_verified) ?></dd>
                <dt>Registered</dt><dd><?= html_escape(x_date($user->date_registered)) ?></dd>
                <dt>Last login</dt><dd><?= $last_login !== '' ? html_escape($last_login) : '<span class="smb-na">Never</span>' ?></dd>
                <?php if (!$is_support): ?>
                    <dt>Selfie &amp; ID card</dt>
                    <dd><?php if ($selfie !== '' || $id_card !== ''): ?>
                        <button type="button" class="smb-doc-link" data-user-documents data-name="<?= html_escape($name) ?>" data-selfie="<?= html_escape($selfie) ?>" data-id-card="<?= html_escape($id_card) ?>"><i class="las la-id-card" aria-hidden="true"></i>View documents</button>
                    <?php else: ?><span class="smb-na">Not uploaded</span><?php endif; ?></dd>
                    <dt>Utility bill</dt>
                    <dd><?php if ($utility !== ''): ?>
                        <a class="smb-doc-link" href="<?= html_escape($utility) ?>" target="_blank" rel="noopener"><i class="las <?= preg_match('/\.pdf$/i', (string) $user->utility) ? 'la-file-pdf' : 'la-file-image' ?>" aria-hidden="true"></i>Open utility bill</a>
                    <?php else: ?><span class="smb-na">Not uploaded</span><?php endif; ?></dd>
                <?php endif; ?>
            </dl>
        </section>
    </div>

    <?php
    $table_id = 'user_bookings_table';
    $table_attrs = 'data-user-id="' . (int) $user->id . '"';
    $bulk_options = array('confirm' => 'Confirm');
    $is_super_admin = !empty($is_super_admin); // Super Admin-only Move/Cancel modals
    require APPPATH . 'views/admin/bookings/booking_list.php';
    ?>
</div>

<div class="modal fade admin-form-modal smb-modal smb-modal-lg admin-user-details-modal" id="update<?= (int) $user->id ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="updateUserTitle<?= (int) $user->id ?>">
    <div class="modal-dialog">
        <div class="modal-content">
            <?= smb_modal_header('Update details', html_escape($name), 'updateUserTitle' . (int) $user->id) ?>
            <?php echo form_open_multipart('admin_users/update_user_ajax/' . $user->id, 'id="user_update_form_' . (int) $user->id . '" class="admin-form-modal__form" data-user-details-form'); ?>
            <div class="modal-body">
                <div class="smb-mgrid">
                    <div class="form-group">
                        <label for="userFirstname">First name *</label>
                        <input type="text" name="firstname" id="userFirstname" value="<?php echo set_value('firstname', $user->firstname); ?>" class="form-control" minlength="2" maxlength="500" required>
                    </div>
                    <div class="form-group">
                        <label for="userLastname">Last name *</label>
                        <input type="text" name="lastname" id="userLastname" value="<?php echo set_value('lastname', $user->lastname); ?>" class="form-control" minlength="2" maxlength="500" required>
                    </div>
                    <div class="form-group">
                        <label for="userEmail">Email *</label>
                        <input type="email" name="email" id="userEmail" value="<?php echo set_value('email', $user->email); ?>" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <?php $this->load->view('partials/phone_input', array(
                            'wrapper_class' => '',
                            'field_name' => 'number',
                            'country_code_name' => 'country_code',
                            'country_code_id' => 'userCountryCode',
                            'input_id' => 'userPhoneNumber',
                            'value' => set_value('number', $user->number),
                            'label' => 'Phone',
                            'required' => !empty($user->number),
                            'input_class' => 'form-controls smb-phone-input__number',
                            'select_class' => 'form-controls smb-phone-input__country',
                        )); ?>
                        <input type="hidden" name="clear_phone" value="0">
                        <button type="button" class="smb-link-danger" data-clear-phone>Clear phone number</button>
                        <p class="smb-hint" data-phone-reset-notice hidden>Phone number will be cleared when you click Update.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-control-label" for="userCountry">Country *</label>
                        <select class="form-control" name="country" id="userCountry" required>
                            <option selected value="<?php echo html_escape($user->country); ?>"><?php echo html_escape($user->country); ?></option>
                            <?php foreach (countries() as $country): ?>
                                <option value="<?php echo html_escape($country); ?>"><?php echo html_escape($country); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="userCity">City *</label>
                        <input type="text" name="state" id="userCity" value="<?php echo set_value('state', $user->state); ?>" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="userAddress">Address *</label>
                        <input type="text" name="address" id="userAddress" value="<?php echo set_value('address', $user->address); ?>" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="userPostCode">Postal code *</label>
                        <input type="text" name="post_code" id="userPostCode" value="<?php echo set_value('post_code', $user->post_code); ?>" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" id="send_mail_btn" class="btn btn-primary smb-dark">
                    <span id="btn_text">Update</span>
                    <span id="loading_icon" style="display: none;"><i class="las la-spinner la-spin"></i></span>
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<?php if (!$is_support) $this->load->view('admin/users/documents_modal'); ?>

<div class="modal fade smb-modal smb-modal-lg" id="userActivityHistory" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="userActivityTitle" data-user-activity-modal data-history-url="<?= html_escape(site_url('admin_users/activity_history/' . $activityUserId)) ?>">
    <div class="modal-dialog">
        <div class="modal-content">
            <?= smb_modal_header('Activity history', html_escape($name), 'userActivityTitle') ?>
            <div class="modal-body smb-activity">
                <ul class="nav smb-seg" role="tablist" aria-label="Activity type">
                    <li class="active" role="presentation"><a href="#" role="tab" aria-selected="true" data-activity-type="details"><i class="las la-user-edit" aria-hidden="true"></i> Details changes</a></li>
                    <li role="presentation"><a href="#" role="tab" aria-selected="false" data-activity-type="signin"><i class="las la-sign-in-alt" aria-hidden="true"></i> Sign-in activity</a></li>
                </ul>
                <div class="smb-activity-body" data-activity-body role="tabpanel" aria-live="polite"></div>
            </div>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/admin/custom/js/user_activity.js') ?>" defer></script>
<script src="<?= base_url('assets/admin/custom/js/registration_recovery.js') ?>" defer></script>
