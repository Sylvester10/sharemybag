<?php
$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => 'shipping_records_table',
    'actions' => '<button type="button" class="btn btn-primary smb-dark open-create-shipping" data-booking-id="0"><i class="las la-truck" aria-hidden="true"></i> Add shipping</button>',
    'filters' => array(
        array('id' => 'shipping_status_filter', 'label' => 'Status', 'options' => array('' => 'All statuses') + $status_options),
        array('id' => 'shipping_country_filter', 'label' => 'Country', 'options' => array('' => 'All countries') + $country_options),
    ),
    'columns' => array_map(static function ($label) {
        return array('label' => $label);
    }, array('Actions', 'Status', 'Booking reference', 'Courier', 'User', 'Traveller', 'Pickup → drop-off', 'Country', 'Added', 'Staff')),
    'csrf_hash' => $this->security->get_csrf_hash(),
));
?>

<?php $this->load->view('admin/shipping/modal/manage_shipping', array(
    'staff_options' => $staff_options,
    'courier_options' => $courier_options,
)); ?>

<div class="modal fade admin-form-modal" id="shippingActions" tabindex="-1" role="dialog" aria-labelledby="shippingActionsTitle">
    <div class="modal-dialog"><div class="modal-content modal-width">
        <div class="modal-header">
            <h4 class="modal-title" id="shippingActionsTitle">Actions · <span class="shipping-action-reference"></span></h4>
            <button type="button" class="btn btn-default modal_close_btn" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p><a class="btn btn-default btn-sm btn-block action-btn shipping-action-view"><i class="las la-eye" aria-hidden="true"></i> View shipping</a></p>
            <p><button type="button" class="btn btn-default btn-sm btn-block action-btn" data-shipping-action="edit"><i class="las la-pen" aria-hidden="true"></i> Edit shipping</button></p>
            <p><button type="button" class="btn btn-default btn-sm btn-block action-btn" data-shipping-action="update"><i class="las la-sync" aria-hidden="true"></i> Update status</button></p>
            <p class="d-none"><button type="button" class="btn btn-default btn-sm btn-block action-btn" data-shipping-action="deliver"><i class="las la-camera" aria-hidden="true"></i> Mark as delivered</button></p>
            <p><button type="button" class="btn btn-danger btn-sm btn-block action-btn" data-shipping-action="delete"><i class="las la-trash" aria-hidden="true"></i> Delete shipping</button></p>
        </div>
    </div></div>
</div>
<?php echo $delete_modal; ?>

<link rel="stylesheet" href="<?= base_url('assets/website/css/delivery.css') ?>">
<?php require __DIR__ . '/modal/delivery.php'; ?>
