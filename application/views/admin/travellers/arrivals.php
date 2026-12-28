<?php
$columns = array();
foreach (array('Actions', 'Arrival date', 'Traveller', 'Destination', 'Bookings', 'Shipping') as $label) {
    $columns[] = array('label' => $label);
}
if (!empty($can_record_payout)) $columns[] = array('label' => 'Payout');

$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => 'arrivals_travellers_table',
    'columns' => $columns,
    'filters' => array(array(
        'id' => 'arrivals_destination_filter',
        'label' => 'Filter arrivals by destination',
        'options' => array('' => 'All Arrivals', 'Nigeria' => 'Nigeria Arrivals', 'United Kingdom' => 'UK Arrivals'),
    )),
    'csrf_hash' => $this->security->get_csrf_hash(),
));
if (!empty($can_record_payout)) {
    $this->load->view('admin/travellers/modal/traveller_payout');
}
?>
<div class="modal fade admin-form-modal smb-modal smb-modal-sm" id="markArrivedModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="markArrivedTitle">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header">
            <div class="smb-mh-text">
                <h4 class="modal-title" id="markArrivedTitle">Mark as arrived?</h4>
                <p class="smb-mh-sub" data-arrived-name></p>
            </div>
            <button type="button" class="smb-mx" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p data-arrived-text></p>
            <p class="admin-lifecycle-guide">This confirms the traveller’s arrival. To confirm a parcel reached its receiver, choose Mark as delivered on that booking and upload the delivery photo.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary smb-dark" id="mark_arrived_submit">Mark arrived</button>
        </div>
    </div></div>
</div>
