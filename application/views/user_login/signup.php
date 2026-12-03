<?php
$auth_options = ['title' => 'Create your account', 'phone_input' => true];
$this->load->view('user_login/partials/shell_start', $auth_options);
$this->load->view('user_login/partials/progress', ['step' => 1, 'back_button' => true]);
?>
<h1 data-signup-title aria-live="polite">Create your account</h1>

<?= form_open('registration/signup', ['id' => 'signup_form', 'class' => 'auth-stack']) ?>
    <div class="auth-field" data-signup-email>
        <label for="email">Email</label>
        <input type="email" class="form-control" name="email" id="email" required autocomplete="email">
    </div>
    <fieldset class="auth-stack d-none" data-signup-details disabled aria-label="Your details">
        <div class="auth-columns">
            <div class="auth-field">
                <label for="firstname">First name</label>
                <input type="text" class="form-control" name="firstname" id="firstname" required autocomplete="given-name">
            </div>
            <div class="auth-field">
                <label for="lastname">Last name</label>
                <input type="text" class="form-control" name="lastname" id="lastname" required autocomplete="family-name">
            </div>
        </div>
        <div class="auth-field">
            <label for="country">Country</label>
            <select class="form-select" id="country" name="country" autocomplete="country-name" required>
                <option value="">Select country</option>
                <?php foreach (countries() as $country): ?>
                    <option value="<?= html_escape($country) ?>"><?= html_escape($country) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php $this->load->view('partials/phone_input', [
            'field_name' => 'phone', 'country_code_name' => 'country_code',
            'country_code_id' => 'country_code', 'input_id' => 'phone_number',
            'country_code' => set_value('country_code', '+44'), 'local_number' => set_value('phone'),
            'wrapper_class' => 'auth-field', 'label' => 'Phone', 'required' => true,
        ]); ?>
        <div class="auth-columns">
            <div class="auth-field">
                <label for="captcha_code">CAPTCHA code</label>
                <input type="text" class="form-control" id="captcha_code" value="<?= html_escape($captcha_code) ?>" readonly>
            </div>
            <div class="auth-field">
                <label for="captcha_answer">Enter the code</label>
                <input type="text" inputmode="numeric" class="form-control" name="c_captcha_code" id="captcha_answer" required>
            </div>
        </div>
        <label class="auth-consent">
            <input type="checkbox" required>
            <span>I agree to the <a href="<?= base_url('terms-and-conditions') ?>" target="_blank" rel="noopener">Terms and Conditions</a>.</span>
        </label>
    </fieldset>
    <div id="status_msg" role="status" aria-live="polite"></div>
    <?php $this->load->view('user_login/partials/submit', ['label' => 'Continue', 'label_hook' => 'data-signup-submit-label']); ?>
<?= form_close() ?>
<p class="auth-foot" data-signup-legal>Read our <a href="<?= base_url('terms-and-conditions') ?>">Terms</a> and <a href="<?= base_url('privacy-policy') ?>">Privacy Policy</a>.</p>
<p class="auth-foot">Have an account? <a href="<?= base_url('signin') ?>">Sign in</a></p>
<?php $this->load->view('user_login/partials/shell_end'); ?>
