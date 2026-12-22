<?php
$this->load->view('admin/finances/summary_cards', array('summary' => $finance_cards, 'sign' => '&pound;', 'currency' => 'GBP', 'payout_summary' => $payout_summary ?? null));
$this->load->view('admin/finances/finance_table', array(
    'table_id' => 'finances_table',
    'suffix' => 'gbp',
    'routes' => array(
        'United Kingdom-Nigeria' => 'United Kingdom - Nigeria',
        'Nigeria-United Kingdom' => 'Nigeria - United Kingdom',
    ),
));
?>

<?php echo form_close(); ?>
