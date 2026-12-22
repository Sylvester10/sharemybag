<!-- views/admin/admins/edit_admin.php -->

<a class="btn btn-default btn-sm smb-back" href="<?php echo site_url('all_admins'); ?>"><i class="las la-arrow-left" aria-hidden="true"></i> Back to admins</a>

<div class="smb-form-page">
    <div class="smb-card">
        <div class="smb-bar"><div class="smb-bar-title"><h2>Edit admin</h2></div></div>
            <?php echo form_open(site_url('edit_admin_ajax/' . $y->id), ['id' => 'edit_admin_form']); ?>
            <div class="smb-card-body">
                <p class="smb-modal-note">Role changes take effect on the admin straight away.</p>

                <div class="form-group">
                    <label>Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                        value="<?php echo htmlspecialchars(set_value('name', $y->name)); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control"
                        value="<?php echo htmlspecialchars(set_value('email', $y->email)); ?>" required>
                </div>

                <div class="form-group">
                    <?php $this->load->view('partials/phone_input', array(
                        'wrapper_class' => '',
                        'field_name' => 'phone',
                        'country_code_name' => 'country_code',
                        'country_code_id' => 'adminCountryCode',
                        'input_id' => 'adminPhone',
                        'value' => set_value('phone', $y->phone ?? ''),
                        'label' => 'Phone Number',
                        'required' => true,
                    )); ?>
                </div>

                <div class="form-group">
                    <label>Role <span class="text-danger">*</span></label>
                    <?php
                    // Prevent super_admin from accidentally downgrading themselves
                    $is_self = ($y->email === $this->session->admin_email);
                    if ($is_self): ?>
                        <input type="hidden" name="role" value="super_admin">
                        <input type="text" class="form-control" value="Super Admin (your own account)" disabled>
                        <small class="text-muted">You cannot change your own role.</small>
                    <?php else: ?>
                        <select name="role" class="form-control" required>
                            <option value="super_admin"
                                <?php echo (set_value('role', $y->role) === 'super_admin') ? 'selected' : ''; ?>>
                                Super Admin (full access)
                            </option>
                            <option value="customer_support"
                                <?php echo (set_value('role', $y->role) === 'customer_support') ? 'selected' : ''; ?>>
                                Customer Support (bookings + users + shipping)
                            </option>
                            <option value="traveller_support"
                                <?php echo (set_value('role', $y->role) === 'traveller_support') ? 'selected' : ''; ?>>
                                Traveller Support (travellers section only)
                            </option>
                        </select>
                        <small class="form-text text-muted" id="role_hint_edit"></small>
                    <?php endif; ?>
                </div>

                <?php
                $selected_role = set_value('role', $y->role);
                $stored_shipping_access = property_exists($y, 'can_manage_shipping')
                    ? (int) $y->can_manage_shipping === 1
                    : in_array($y->role, array('super_admin', 'customer_support'), true);
                $automatic_shipping = in_array($selected_role, array('super_admin', 'customer_support'), true);
                $shipping_access_checked = $automatic_shipping
                    || set_value('can_manage_shipping', $stored_shipping_access ? '1' : '0') === '1';
                ?>
                <div class="form-group">
                    <input type="hidden" name="can_manage_shipping" value="0">
                    <div>
                        <label class="smb-check" for="canManageShippingEdit">
                            <input type="checkbox" id="canManageShippingEdit" name="can_manage_shipping" value="1"
                                <?php echo $shipping_access_checked ? 'checked' : ''; ?>
                                <?php echo $automatic_shipping ? 'disabled' : ''; ?>>
                            Allow access to the Shipping workspace
                        </label>
                    </div>
                    <small class="form-text text-muted">Shipping is included for Super Admin and Customer Support. Traveller Support access is account-specific.</small>
                </div>

                <hr>
                <p class="text-muted small">
                    <i class="las la-info-circle"></i>
                    Leave password fields blank to keep the current password unchanged.
                </p>

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" id="password" class="form-control"
                        placeholder="Leave blank to keep current password">
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="c_password" class="form-control"
                        placeholder="Repeat new password">
                </div>
            </div>
            <div class="smb-card-foot">
                    <button type="submit" class="btn btn-primary smb-dark">
                        <i class="las la-save me-1"></i> Save Changes
                    </button>
                    <a href="<?php echo site_url('all_admins'); ?>" class="btn btn-default">Cancel</a>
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
    var shippingAccess = document.getElementById('canManageShippingEdit');
    if (roleSelect) {
        var hintEl = document.getElementById('role_hint_edit');

        function updateHint() {
            hintEl.textContent = roleHints[roleSelect.value] || '';
            var automaticShipping = roleSelect.value === 'super_admin' || roleSelect.value === 'customer_support';
            if (automaticShipping) {
                shippingAccess.checked = true;
            }
            shippingAccess.disabled = automaticShipping;
        }
        roleSelect.addEventListener('change', updateHint);
        updateHint(); // show on load
    }
</script>
