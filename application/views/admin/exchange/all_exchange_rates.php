<?php require "application/views/admin/exchange/modal/new_exchange.php"; ?>

<?php
$this->load->view('admin/partials/smb_datatable', array(
    'table_id' => 'exchange_table',
    'actions' => '<button type="button" class="btn btn-primary smb-dark" data-toggle="modal" data-target="#new_exchange">Add rate</button>',
    'columns' => array(
        array('label' => 'Currency'),
        array('label' => 'Rate', 'num' => true),
        array('label' => 'Date added'),
    ),
    'csrf_hash' => $this->security->get_csrf_hash(),
));
?>

<?php echo form_close(); ?>
