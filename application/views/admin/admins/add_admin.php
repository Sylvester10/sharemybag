<!-- views/admin/admins/add_admin.php -->

<a class="btn btn-default btn-sm smb-back" href="<?php echo site_url('all_admins'); ?>"><i class="las la-arrow-left" aria-hidden="true"></i> Back to admins</a>

<div class="smb-form-page">
    <div class="smb-card">
        <div class="smb-bar"><div class="smb-bar-title"><h2>New admin</h2></div></div>
            <?php echo form_open(site_url('add_admin_ajax'), ['id' => 'add_admin_form']); ?>
            <div class="smb-card-body">
                <p class="smb-modal-note">Create internal admin access with a role that matches the exact operational scope.</p>

                <div class="form-group">
                    <label>Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                        placeholder="e.g. Jane Smith" value="<?php echo set_value('name'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control"
                        placeholder="e.g. jane@sharemybag.co.uk" value="<?php echo set_value('email'); ?>" required>
                </div>

                <div class="form-group">
                    <?php $this->load->view('partials/phone_input', array(
                        'wrapper_class' => '',
                        'field_name' => 'phone',
                        'country_code_name' => 'country_code',
                        'country_code_id' => 'adminCountryCode',
                        'input_id' => 'adminPhone',
                        'country_code' => set_value('country_code', '+44'),
                        'local_number' => set_value('phone'),
                        'label' => 'Phone Number',
                        'required' => true,
                    )); ?>
                </div>

                <div class="form-group">
                    <label>Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-control" required>
                        <option value="">— Select Role —</option>
                        <option value="super_admin" <?php echo set_select('role', 'super_admin'); ?>>
                            Super Admin (full access)
                        </option>
                        <option value="customer_support" <?php echo set_select('role', 'customer_support'); ?>>
                            Customer Support (bookings + users + shipping)
                        </option>
                        <option value="traveller_support" <?php echo set_select('role', 'traveller_support'); ?>>
                            Traveller Support (travellers section only)
                        </option>
                    </select>
                    <small class="form-text text-muted" id="role_hint"></small>
                </div>

                <div class="form-group">
                    <input type="hidden" name="can_manage_shipping" value="0">
                    <div>
                        <label class="smb-check" for="canManageShipping">
                            <input type="checkbox" id="canManageShipping" name="can_manage_shipping" value="1"
                                <?php echo set_checkbox('can_manage_shipping', '1'); ?>>
                            Allow access to the Shipping workspace
                        </label>
                    </div>
                </div>

                <hr>

                <div class="form-group">
                    <label>Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" id="password" class="form-control"
                        placeholder="Min. 6 characters" required>
                </div>

                <div class="form-group">
                    <label>Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" name="c_password" class="form-control"
                        placeholder="Repeat password" required>
                </div>
            </div>
            <div class="smb-card-foot">
                    <button type="submit" class="btn btn-primary smb-dark">
                        <i class="las la-plus me-1"></i> Create Admin Account
                    </button>
                </div>
            <?php echo form_close(); ?>
    </div>

    <?php $this->load->view('admin/admins/role_permissions'); ?>
</div>

<script>
    var roleHints = {
        'super_admin': 'Full access to everything including finances and admin management.',
        'customer_support': 'Can manage bookings, users, shipping and permitted upcoming traveller actions. No access to arrivals, finances or admin accounts.',
        'traveller_support': 'Can only view and manage travellers. No access to users, bookings, or finances.'
    };
    var roleSelect = document.querySelector('select[name="role"]');
    var shippingAccess = document.getElementById('canManageShipping');

    function updateAdminAccessFields() {
        document.getElementById('role_hint').textContent = roleHints[roleSelect.value] || '';
        var automaticShipping = roleSelect.value === 'super_admin' || roleSelect.value === 'customer_support';
        if (automaticShipping) {
            shippingAccess.checked = true;
        }
        shippingAccess.disabled = automaticShipping;
    }

    roleSelect.addEventListener('change', updateAdminAccessFields);
    updateAdminAccessFields();
</script>
