<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** The private page where a traveller photographs a parcel to confirm they have it. No sign-in: the link is the key. */
class Parcel_photo extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('parcel_handover_model');
        $this->load->helper('sender');
        $this->output->set_header('Referrer-Policy: no-referrer');
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store');
    }

    public function index($token = '')
    {
        $booking = $this->parcel_handover_model->find_by_token($token);
        if (!$booking) { $this->output->set_status_header(404); }
        $this->load->view('users/parcel_photo', array('booking' => $booking, 'token' => $token));
    }

    public function submit($token = '')
    {
        $booking = $this->input->method() === 'post' ? $this->parcel_handover_model->find_by_token($token) : null;
        if (!$booking) { return $this->reply(false, 'This link no longer works. Ask ShareMyBag for a new one.'); }
        if ($booking->received_at) { return $this->reply(true); }
        if (empty($_FILES['photo']['name'])) { return $this->reply(false, 'Take a photo of the parcel first.'); }

        $this->load->library('upload');
        $error = $this->upload_file('photo', './assets/parcel_photos', 'jpg|jpeg|png');
        if ($error !== '') {
            log_message('error', 'Parcel photo upload failed for booking ' . (int) $booking->id . ': ' . strip_tags($error));
            return $this->reply(false, 'We couldn’t save the photo. Please take it again.');
        }
        $file = $this->upload->data();
        if (!$this->parcel_handover_model->receive($token, $file['file_name'])) {
            // A second tap or another tab got there first; keep the photo already saved.
            unlink($file['full_path']);
        }
        return $this->reply(true);
    }

    private function reply($status, $message = '')
    {
        $this->output->set_content_type('application/json')->set_output(json_encode(array(
            'status' => $status, 'msg' => $message, 'csrf_hash' => $this->security->get_csrf_hash(),
        )));
    }
}
