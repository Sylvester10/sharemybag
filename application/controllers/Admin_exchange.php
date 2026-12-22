<?php
defined('BASEPATH') or die('Direct access not allowed');


/* ===== Documentation =====
Name: Admin_exchange
Role: Controller
Description: Controls access to Exchange pages and functions in admin panel
Models: Exchange_model
Date Created: 10th May, 2023
*/



class Admin_exchange extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->admin_restricted(); //allow only logged in users to access this class
		$this->customer_support_restricted();
		$this->load->model('exchange_model');
		$this->admin_details = $this->common_model->get_admin_details($this->session->admin_email);
	}



	/* ========== All Exchange Rates ========== */
	public function index()
	{
		$inner_page_title = 'All Exchange Rates';
		$this->admin_header('Admin', $inner_page_title, true);
		$this->load->view('admin/exchange/all_exchange_rates');
		$this->admin_footer();
	}


	public function all_exchange_rates()
	{
		$this->load->model('ajax/exchange/exchange_ajax', 'current_model');
		$list = $this->current_model->get_records();
		// The newest rate per currency is current; older ones are marked "previous".
		$latest = array();
		foreach ($this->db->select('currency, MAX(id) AS id', false)->group_by('currency')->get('exchange_rates')->result() as $l) {
			$latest[$l->currency] = (int) $l->id;
		}
		$data = array();
		foreach ($list as $y) {
			$code = currency_code_normalize($y->currency);
			$is_previous = isset($latest[$y->currency]) && (int) $y->id !== $latest[$y->currency];
			$currency = '<span class="smb-who"><b>' . html_escape($code) . ' → NGN</b>'
				. '<span class="smb-sub">' . ($is_previous ? 'previous' : html_escape(currency_label($code))) . '</span></span>';

			$row = array();
			$row[] = $currency;
			$row[] = number_format((float) $y->rate, 2);
			$row[] = date('j M Y', strtotime($y->date_added));
			$data[] = $row;
		}
		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->current_model->count_all_records(),
			"recordsFiltered" => $this->current_model->count_filtered_records(),
			"data" => $data,
			"csrf_hash" => $this->security->get_csrf_hash(),
		);
		//output to json format
		echo json_encode($output);
	}


	public function add_exchange_rate()
	{
		$this->form_validation->set_rules('currency', 'Currency', 'trim|required');
		$this->form_validation->set_rules('rate', 'Exchange Rate', 'trim|required');

		if ($this->form_validation->run()) {
			$this->exchange_model->add_exchange_rate();
			$this->session->set_flashdata('status_msg', "Exchange Rate added successfully.");
			redirect($this->agent->referrer());
		} else {
			echo validation_errors();
		}
	}
}
