<?php
echo flash_message_success('status_msg');
echo flash_message_danger('status_msg_error');
echo custom_validation_errors();

$support = get_instance()->get_admin_role() === 'customer_support';
if (!$support) {
    echo modal_bulk_actions('admin_users/bulk_actions_user', array(
        'verify' => 'Verify', 'unverify' => 'Un-verify', 'block' => 'Block', 'unblock' => 'Unblock', 'delete' => 'Delete',
    ));
}
$labels = array('', 'Actions', 'User');
if (!$support) $labels[] = 'Utility bill';
$labels = array_merge($labels, array('Contact', 'Country'));
$columns = array();
foreach (array_merge($labels, array('Verification', 'Account', 'Last login', 'Registered')) as $label) {
    $columns[] = array('label' => $label, 'select_all' => $label === '' && !$support);
}
$filters = array();
if ($table_id === 'users_table') {
    $filters[] = array('id' => 'user_verification', 'label' => 'Verification', 'options' => array(
        '' => 'All verification statuses', VERIFY_NONE => 'Unverified', VERIFY_PENDING => 'Pending', VERIFY_APPROVED => 'Verified',
    ));
}
$countries = array('' => 'All countries');
foreach (countries() as $country) $countries[$country] = $country;
$filters[] = array('id' => 'user_country', 'label' => 'Country', 'options' => $countries);
$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => $table_id, 'columns' => $columns, 'filters' => $filters, 'csrf_hash' => $this->security->get_csrf_hash(),
));
if (!$support) echo form_close();
if (!$support) $this->load->view('admin/users/documents_modal');
if ($table_id === 'users_table'): ?>
<script src="<?= base_url('assets/admin/custom/js/registration_recovery.js') ?>" defer></script>
<?php endif; ?>
