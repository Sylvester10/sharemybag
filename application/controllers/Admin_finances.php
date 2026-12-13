<?php
defined('BASEPATH') or die('Direct access not allowed');


/* ===== Documentation =====
Name: Admin_finances
Role: Controller
Description: Controls access to Booking pages and functions in admin panel
Models: Bookings_model
Date Created: 10th May, 2023

UPDATED: Added role restriction — finances pages are super_admin only.
*/



class Admin_finances extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->admin_restricted();
        // Finances are sensitive — only super_admin can access them
        $this->admin_role_restricted(['super_admin']);
        $this->load->model('bookings_model');
        $this->load->model('shipping_model');
        $this->load->model('travellers_model');
        $this->load->model('finance_read_model');
        $this->load->model('traveller_payout_model');
        $this->load->library('booking_presenter');
        $this->admin_details = $this->common_model->get_admin_details($this->session->admin_email);
    }



    /* ========== All Finances (Pounds/GBP) ========== */
    public function index()
    {
        $inner_page_title = 'All GBP Finances';
        $this->admin_header('Admin', $inner_page_title, true);

        $data['finance_cards'] = $this->finance_read_model->get_finance_cards('GBP');
        $data['payout_summary'] = $this->traveller_payout_model->get_outstanding_summary();

        $this->load->view('admin/finances/pound_finances', $data);
        $this->admin_footer();
    }


    public function all_finances_ajax()
    {
        $this->load->model('ajax/finances/finances_ajax', 'current_model');
        $month = $this->input->post('month');
        $year = $this->input->post('year');
        $route = $this->input->post('route');
        $draw = (int) $this->input->post('draw');

        $list = $this->current_model->get_records($month, $year, $route);

        $data = array();
        foreach ($list as $y) {
            $sign = '&pound;';
            $payment_status = $this->booking_presenter->format_payment_status_text($y->payment_status);
            $metrics = $this->booking_presenter->collect_item_metrics($y->items);
            $traveller_commission = booking_stored_traveller_commission($y);
            $finance_metrics = $this->booking_presenter->collect_finance_metrics(
                $y->items,
                $y->selected_space,
                $y->selected_price,
                $traveller_commission
            );
            $commission = payment_status_normalize($y->payment_status) == 'completed'
                ? $this->booking_presenter->format_money_with_sign($sign, $traveller_commission)
                : 'N/A';
            $payment_method = $this->payment_method_label($y->payment_method);
            $exchange_rate = strtolower(trim((string) $y->payment_method)) === 'paystack'
                ? $this->format_exchange_rate($y->paystack_exchange_rate, $sign)
                : '—';

            // Booking ID first (kept in view while scrolling); then the same columns as before.
            $row = array();
            $row[] = '<span class="smb-mono">' . (!empty($y->tracking_id) ? html_escape($y->tracking_id) : 'N/A') . '</span>';
            $row[] = $y->traveller_departure_date ? date('j M Y', strtotime($y->traveller_departure_date)) : 'N/A';
            $row[] = $this->traveller_with_route($y);
            $row[] = $this->format_kg_offered($y->traveller_kg_offered ?? null);
            $row[] = $finance_metrics['total_kg'] . 'KG';
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->total_amount);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->service_charge);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $metrics['special_fee']);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $finance_metrics['premium_item_amount']);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->insurance);
            $row[] = $finance_metrics['commission_per_kg'] === null
                ? 'N/A'
                : $this->signed_money($sign, $finance_metrics['commission_per_kg']);
            $row[] = $this->signed_money($sign, $finance_metrics['total_commission']);
            $row[] = $commission;
            $row[] = $exchange_rate;
            $row[] = $payment_method;
            $data[] = $row;
        }

        $output = array(
            "draw" => $draw,
            "recordsTotal" => $this->current_model->count_all_records($month, $year, $route),
            "recordsFiltered" => $this->current_model->count_filtered_records($month, $year, $route),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );
        echo json_encode($output);
    }


    /* ========== CAD Finances ========== */
    public function cad_finances()
    {
        $inner_page_title = 'All CAD Finances'; // Updated title
        $this->admin_header('Admin', $inner_page_title, true);

        $data['finance_cards'] = $this->finance_read_model->get_finance_cards('CAD');
        $data['payout_summary'] = $this->traveller_payout_model->get_outstanding_summary();

        $this->load->view('admin/finances/dollar_finances', $data);
        $this->admin_footer();
    }


    public function all_cad_finances_ajax()
    {
        $this->load->model('ajax/finances/finances_cad_ajax', 'current_model');
        $month = $this->input->post('month');
        $year = $this->input->post('year');
        $route = $this->input->post('route');
        $draw = (int) $this->input->post('draw');

        $list = $this->current_model->get_records($month, $year, $route);

        $data = array();
        foreach ($list as $y) {
            $sign = '$';
            $payment_status = $this->booking_presenter->format_payment_status_text($y->payment_status);
            $metrics = $this->booking_presenter->collect_item_metrics($y->items);
            $traveller_commission = booking_stored_traveller_commission($y);
            $finance_metrics = $this->booking_presenter->collect_finance_metrics(
                $y->items,
                $y->selected_space,
                $y->selected_price,
                $traveller_commission
            );
            $commission = payment_status_normalize($y->payment_status) == 'completed'
                ? $this->booking_presenter->format_money_with_sign($sign, $traveller_commission)
                : 'N/A';
            $payment_method = $this->payment_method_label($y->payment_method);
            $exchange_rate = strtolower(trim((string) $y->payment_method)) === 'paystack'
                ? $this->format_exchange_rate($y->paystack_exchange_rate, $sign)
                : '—';

            // Booking ID first (kept in view while scrolling); then the same columns as before.
            $row = array();
            $row[] = '<span class="smb-mono">' . (!empty($y->tracking_id) ? html_escape($y->tracking_id) : 'N/A') . '</span>';
            $row[] = $y->traveller_departure_date ? date('j M Y', strtotime($y->traveller_departure_date)) : 'N/A';
            $row[] = $this->traveller_with_route($y);
            $row[] = $this->format_kg_offered($y->traveller_kg_offered ?? null);
            $row[] = $finance_metrics['total_kg'] . 'KG';
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->total_amount);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->service_charge);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $metrics['special_fee']);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $finance_metrics['premium_item_amount']);
            $row[] = $this->booking_presenter->format_money_with_sign($sign, $y->insurance);
            $row[] = $finance_metrics['commission_per_kg'] === null
                ? 'N/A'
                : $this->signed_money($sign, $finance_metrics['commission_per_kg']);
            $row[] = $this->signed_money($sign, $finance_metrics['total_commission']);
            $row[] = $commission;
            $row[] = $exchange_rate;
            $row[] = $payment_method;
            $data[] = $row;
        }

        $output = array(
            "draw" => $draw,
            "recordsTotal" => $this->current_model->count_all_records($month, $year, $route),
            "recordsFiltered" => $this->current_model->count_filtered_records($month, $year, $route),
            "data" => $data,
            "csrf_hash" => $this->security->get_csrf_hash(),
        );

        echo json_encode($output);
    }


    // Traveller's full name with the trip route underneath.
    private function traveller_with_route($y)
    {
        $route = trim((string) ($y->traveller_route_origin ?? '')) !== '' && trim((string) ($y->traveller_route_destination ?? '')) !== ''
            ? '<span class="smb-route">' . smb_country($y->traveller_route_origin) . ' <span aria-hidden="true">→</span> ' . smb_country($y->traveller_route_destination) . '</span>'
            : '';
        return '<span class="smb-who"><b>' . html_escape($y->traveller_name) . '</b>'
            . ($route !== '' ? '<span class="smb-sub">' . $route . '</span>' : '') . '</span>';
    }


    private function payment_method_label($method)
    {
        $method = strtolower(trim((string) $method));
        $labels = array('stripe' => 'Stripe', 'paystack' => 'Paystack');
        return $labels[$method] ?? 'Bank';
    }


    // Negative amounts show in red so they can't be missed.
    private function signed_money($sign, $value)
    {
        $text = $this->booking_presenter->format_money_with_sign($sign, $value);
        return (float) $value < 0 ? '<span class="smb-neg">' . $text . '</span>' : $text;
    }


    private function format_kg_offered($value)
    {
        if ($value === null || !is_numeric($value) || (float) $value < 0) {
            return 'N/A';
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') . 'KG';
    }


    private function format_exchange_rate($rate, $currency_sign)
    {
        if ($rate === null || !is_numeric($rate) || (float) $rate <= 0) {
            return 'N/A';
        }

        return '&#8358;' . number_format((float) $rate, 2) . ' = ' . $currency_sign . '1';
    }


    /* ========== View Finance ========== */
    public function view_finance($id)
    {
        //check bookings exists
        $this->check_data_exists($id, 'id', 'bookings', 'admin');
        $this->load->model('booking_read_model');
        $bookings_details = $this->booking_read_model->get_booking_details_by_id($id);
        $page_title = 'Booking Info: ' . $bookings_details->agent_name;
        $this->admin_header($page_title, $page_title);
        $data['y'] = $bookings_details;
        $this->load->view('admin/bookings/view_booking', $data);
        $this->admin_footer();
    }
}
