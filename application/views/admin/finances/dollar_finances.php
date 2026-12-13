<?php
$this->load->view('admin/finances/summary_cards', array('summary' => $finance_cards, 'sign' => '$', 'currency' => 'CAD', 'payout_summary' => $payout_summary ?? null));
$this->load->view('admin/finances/finance_table', array(
    'table_id' => 'finances_cad_table',
    'suffix' => 'cad',
    'routes' => array(
        'Canada-Nigeria' => 'Canada - Nigeria',
        'Nigeria-Canada' => 'Nigeria - Canada',
    ),
));
?>

<?php echo form_close(); ?>
