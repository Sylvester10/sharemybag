<?php
defined('BASEPATH') or exit('No direct script access allowed');
$user = $user_details;
$name = trim($user->firstname . ' ' . $user->lastname);
$initials = mb_strtoupper(mb_substr(trim((string) $user->firstname), 0, 1) . mb_substr(trim((string) $user->lastname), 0, 1));
$flag = country_to_code((string) $user->country);
$phone = $phone_verified ? $user->verified_phone_e164 : trim((string) $user->number);
$methods = ['email' => 'Email', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS'];
?>
<div class="pf" id="profile" data-profile data-phone-verified="<?= $phone_verified ? '1' : '0' ?>" data-methods="<?= html_escape(json_encode(array_values($signin_methods))) ?>">
    <header class="pf-head">
        <span class="sender-avatar pf-avatar" aria-hidden="true"><?= html_escape($initials) ?></span>
        <div class="pf-head-copy">
            <h1><?= html_escape($name) ?></h1>
            <p><span class="pf-email"><?= html_escape($user->email) ?></span></p>
        </div>
    </header>

    <div class="pf-grid">
        <div class="pf-col">
            <section class="pf-group" aria-labelledby="pf-account">
                <h2 id="pf-account">Account</h2>
                <dl class="sender-card pf-rows">
                    <div class="pf-row"><dt>Name</dt><dd><?= html_escape($name) ?></dd></div>
                    <div class="pf-row"><dt>Email</dt><dd><?= html_escape($user->email) ?></dd></div>
                    <div class="pf-row"><dt>Country</dt><dd class="pf-country"><?= html_escape($user->country) ?><?php if ($flag !== 'unknown'): ?> <i class="cf-16 cf-<?= html_escape($flag) ?>" aria-hidden="true"></i><?php endif; ?></dd></div>
                    <div class="pf-row" data-profile-phone-row>
                        <dt>Phone</dt>
                        <dd class="pf-num" data-profile-phone><?= $phone !== '' ? html_escape($phone) : '<span class="pf-muted">Not added</span>' ?></dd>
                        <?php if ($phone_verified): ?>
                            <span class="pf-verified"><i class="ti ti-check" aria-hidden="true"></i>Verified</span>
                        <?php else: ?>
                            <button type="button" class="sender-button sender-button-secondary pf-small" data-profile-open="pf-phone"><?= $phone !== '' ? 'Verify' : 'Add' ?></button>
                        <?php endif; ?>
                    </div>
                    <?php if (!$address_missing): ?>
                        <div class="pf-row"><dt>Street</dt><dd><?= html_escape($user->address) ?></dd></div>
                        <div class="pf-row"><dt>City</dt><dd><?= html_escape($user->state) ?></dd></div>
                        <div class="pf-row"><dt>Postcode</dt><dd><?= html_escape($user->post_code) ?></dd></div>
                    <?php endif; ?>
                </dl>
            </section>

            <?php if ($address_missing): ?>
                <section class="sender-card pf-address-form" aria-labelledby="pf-address-title">
                    <h2 id="pf-address-title">Add your address</h2>
                    <form action="<?= base_url('profile/profile_ajax/' . (int) $user->id) ?>" class="form-ajax pf-form" method="post" redirect="<?= base_url((int) $user->is_verified === VERIFY_NONE && trim((string) $user->number) !== '' ? 'kyc' : 'profile') ?>">
                        <div class="pf-field">
                            <label for="pf-street">Street</label>
                            <input type="text" id="pf-street" name="address" class="required" autocomplete="street-address" value="<?= html_escape($user->address) ?>">
                        </div>
                        <div class="pf-pair">
                            <div class="pf-field">
                                <label for="pf-city">City</label>
                                <input type="text" id="pf-city" name="state" class="required" autocomplete="address-level2" value="<?= html_escape($user->state) ?>">
                            </div>
                            <div class="pf-field">
                                <label for="pf-postcode">Postcode</label>
                                <input type="text" id="pf-postcode" name="post_code" class="required" autocomplete="postal-code" value="<?= html_escape($user->post_code) ?>">
                            </div>
                        </div>
                        <p class="pf-hint"><i class="ti ti-info-circle" aria-hidden="true"></i>Once saved, only support can change it.</p>
                        <button type="submit" class="sender-button pf-save">Save address</button>
                    </form>
                </section>
            <?php endif; ?>
        </div>

        <div class="pf-col">
            <section class="pf-group" aria-labelledby="pf-signin">
                <h2 id="pf-signin">Sign-in</h2>
                <div class="sender-card pf-rows">
                    <button type="button" class="pf-row pf-link" data-profile-open="pf-password">
                        <span class="pf-grow">Password</span><span class="pf-muted">Change</span><i class="ti ti-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </section>

            <section class="pf-group" aria-labelledby="pf-codes">
                <h2 id="pf-codes">2FA</h2>
                <div class="sender-card pf-rows" role="group" aria-labelledby="pf-codes">
                    <?php foreach ($methods as $method => $label): ?>
                        <label class="pf-row pf-toggle-row" for="pf-method-<?= $method ?>">
                            <span class="pf-grow"><?= $label ?></span>
                            <input type="checkbox" role="switch" class="pf-switch" id="pf-method-<?= $method ?>" data-method="<?= $method ?>" <?= in_array($method, $signin_methods, true) ? 'checked' : '' ?> <?= $method !== 'email' && !$phone_verified ? 'disabled' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="pf-note" data-profile-codes-note><?= $phone_verified ? 'Where we send your sign-in codes. Choose up to two.' : 'Where we send your sign-in codes. Verify your phone to use WhatsApp or SMS.' ?></p>
            </section>

            <section class="pf-group" aria-labelledby="pf-appearance">
                <h2 id="pf-appearance">Appearance</h2>
                <div class="sender-card pf-rows">
                    <label class="pf-row pf-toggle-row" for="pf-dark-mode">
                        <span class="pf-grow">Dark mode</span>
                        <input type="checkbox" role="switch" class="pf-switch" id="pf-dark-mode" autocomplete="off" <?= ($_COOKIE['smb_theme'] ?? '') === 'dark' ? 'checked' : '' ?>>
                    </label>
                </div>
            </section>

            <?php if ((int) $user->is_verified === VERIFY_NONE && !$address_missing && trim((string) $user->number) !== ''): ?>
                <a class="sender-card pf-card-link" href="<?= base_url('kyc') ?>">
                    <span class="pf-grow"><strong>Verify your identity</strong><small>Needed before you can book a space</small></span>
                    <i class="ti ti-chevron-right" aria-hidden="true"></i>
                </a>
            <?php endif; ?>

            <div class="sender-card pf-rows pf-mobile-only">
                <?php if ($support_url): ?>
                    <a class="pf-row pf-link" href="<?= html_escape($support_url) ?>" target="_blank" rel="noopener"><span class="pf-grow">Help</span><i class="ti ti-chevron-right" aria-hidden="true"></i></a>
                <?php endif; ?>
                <a class="pf-row pf-link pf-signout" href="<?= base_url('logout') ?>"><span class="pf-grow">Sign out</span></a>
            </div>
        </div>
    </div>

    <p class="pf-note pf-foot">To change your account details<?php if ($support_url): ?>, <a href="<?= html_escape($support_url) ?>" target="_blank" rel="noopener">contact support</a><?php else: ?>, contact support<?php endif; ?>.</p>

    <?php if (!$phone_verified): ?>
        <dialog class="pf-dialog" id="pf-phone" aria-labelledby="pf-phone-title">
            <div class="pf-dialog-head">
                <div>
                    <h2 id="pf-phone-title">Verify your phone</h2>
                    <p class="pf-muted" data-phone-step-copy>We’ll send you a 6-digit code.</p>
                </div>
                <button type="button" class="pf-close" data-profile-close aria-label="Close"><i class="ti ti-x" aria-hidden="true"></i></button>
            </div>
            <div class="pf-step" data-phone-step="number">
                <?php $this->load->view('partials/phone_input', [
                    'wrapper_class' => 'pf-field',
                    'group_class' => 'smb-phone-input input-group',
                    'field_name' => 'number',
                    'country_code_name' => 'country_code',
                    'country_code_id' => 'profileCountryCode',
                    'input_id' => 'profilePhoneNumber',
                    'value' => $user->number,
                    'label' => 'Phone number',
                    'placeholder' => '7911123456',
                    'required' => true,
                    'show_required_marker' => false,
                    'input_class' => 'form-control smb-phone-input__number',
                    'select_class' => 'form-control smb-phone-input__country',
                ]); ?>
                <button type="button" class="sender-button pf-wide" id="requestPhoneVerification" disabled>
                    <span>Send code</span><span class="spinner-border spinner-border-sm d-none" data-phone-spinner aria-hidden="true"></span>
                </button>
            </div>
            <form class="pf-step" data-phone-step="code" id="verifyPhoneNumberForm" action="<?= base_url('profile/verify_phone_ajax') ?>" method="post" hidden>
                <input type="hidden" name="challenge_token" id="phoneVerificationChallengeToken">
                <?php $this->load->view('user_login/partials/otp_inputs', [
                    'hidden_name' => 'code',
                    'hidden_id' => 'phoneVerificationCode',
                    'auto_submit' => true,
                    'input_id_prefix' => 'phoneVerificationOtp',
                    'group_label' => 'Enter your verification code',
                    'described_by' => 'phoneVerificationStatus',
                ]); ?>
                <p class="pf-status" id="phoneVerificationStatus" role="status" aria-live="polite"></p>
                <div class="pf-code-actions">
                    <button type="button" class="pf-text-button" data-phone-resend disabled>Resend code</button>
                    <button type="button" class="pf-text-button" data-phone-change>Change number</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>

    <dialog class="pf-dialog" id="pf-password" aria-labelledby="pf-password-title">
        <form action="<?= base_url('profile/change_password/' . (int) $user->id) ?>" class="form-ajax pf-form" method="post" redirect="<?= base_url('profile') ?>">
            <div class="pf-dialog-head">
                <h2 id="pf-password-title">Change password</h2>
                <button type="button" class="pf-close" data-profile-close aria-label="Close"><i class="ti ti-x" aria-hidden="true"></i></button>
            </div>
            <?php foreach ([['New password', 'password', 'profileNewPassword'], ['Confirm password', 'confirm_password', 'profileConfirmPassword']] as [$label, $field, $id]): ?>
                <div class="pf-field">
                    <label for="<?= $id ?>"><?= $label ?></label>
                    <div class="pf-password">
                        <input type="password" name="<?= $field ?>" id="<?= $id ?>" class="required" autocomplete="new-password" required minlength="6">
                        <button type="button" class="toggle-password" data-target="<?= $id ?>" aria-label="Show <?= strtolower($label) ?>" aria-pressed="false"><i class="ti ti-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
            <?php endforeach; ?>
            <ul class="pf-rules" aria-label="Password guidance" data-password-rules>
                <li data-rule="length">6 or more characters</li>
                <li data-rule="upper">One capital letter (recommended)</li>
                <li data-rule="number">One number (recommended)</li>
            </ul>
            <div class="pf-dialog-actions">
                <button type="button" class="sender-button sender-button-secondary" data-profile-close>Cancel</button>
                <button type="submit" class="sender-button">Save</button>
            </div>
        </form>
    </dialog>
</div>
