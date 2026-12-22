<div class="new-item admin-page-actions" role="group" aria-label="Arrivals destination">
    <button type="button" class="btn btn-primary btn-sm button-adjust" data-arrivals-destination="Nigeria" aria-pressed="true" aria-controls="arrivals_travellers_table">Nigeria Arrivals</button>
    <button type="button" class="btn btn-default btn-sm button-adjust" data-arrivals-destination="United Kingdom" aria-pressed="false" aria-controls="arrivals_travellers_table">UK Arrivals</button>
    <button type="button" class="btn btn-default btn-sm button-adjust" data-arrivals-destination="" aria-pressed="false" aria-controls="arrivals_travellers_table">All Arrivals</button>
</div>
<input type="hidden" id="arrivals_destination_filter" value="Nigeria">
<?php
$filters = array(
    array(
        'id' => 'arrivals_lifecycle_filter',
        'label' => 'Filter by Lifecycle:',
        'options' => array(
            '' => 'All Arrivals',
            'Needs Shipping' => 'Needs Shipping',
            'Partially Arranged' => 'Partially Arranged',
            'Fully Arranged' => 'Fully Arranged',
            'Cleared' => 'Cleared Arrivals',
        ),
        'wrapper_class' => 'col-md-3',
    ),
);

$columns = array(
    array('label' => 'Actions', 'class' => 'min-w-120'),
    array('label' => 'Arrival Date', 'class' => 'min-w-150'),
    array('label' => 'Name', 'class' => 'min-w-180'),
    array('label' => 'Phone', 'class' => 'min-w-150'),
    array('label' => 'Email', 'class' => 'min-w-200'),
    array('label' => 'Destination', 'class' => 'min-w-180'),
    array('label' => 'Bookings', 'class' => 'min-w-100'),
);

$this->load->view('admin/partials/filter_row', array('filters' => $filters));

$this->load->view('admin/partials/datatable_shell', array(
    'table_id' => 'arrivals_travellers_table',
    'columns' => $columns,
    'csrf_hash' => $this->security->get_csrf_hash(),
));
if (!empty($can_record_payout)) {
    $this->load->view('admin/travellers/modal/traveller_payout');
}
?>

<div class="modal fade admin-form-modal admin-form-modal--compact" id="markArrivedModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="markArrivedModalTitle">
    <div class="modal-dialog modal-md admin-form-modal__dialog">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header">
                <div class="pull-right">
                    <button type="button" class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close" title="Close">&times;</button>
                </div>
                <h4 class="modal-title admin-form-modal__title" id="markArrivedModalTitle">Mark as arrived: <span data-arrived-name></span></h4>
            </div>
            <div class="modal-body admin-form-modal__body">
                <p data-arrived-text></p>
                <div class="alert alert-danger" data-arrived-error hidden></div>
            </div>
            <div class="modal-footer admin-form-modal__footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="mark_arrived_submit">Mark arrived</button>
            </div>
        </div>
    </div>
</div>
