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
        $closes = $booking ? parcel_link_closes_at($booking->travel_date) : null;
        $this->load->view('users/parcel_photo', array(
            'booking' => $booking, 'token' => $token, 'closes' => $closes, 'closed' => parcel_link_closed($closes),
            'items' => $booking ? $this->items($booking) : array(),
        ));
    }

    public function submit($token = '')
    {
        $booking = $this->input->method() === 'post' ? $this->parcel_handover_model->find_by_token($token) : null;
        if (!$booking) { return $this->reply(false, 'This link no longer works. Ask ShareMyBag for a new one.'); }
        if (parcel_link_closed(parcel_link_closes_at($booking->travel_date))) { return $this->reply(false, 'This link has closed. Contact ShareMyBag for help.'); }
        if (empty($_FILES['photo']['name']) || empty($_FILES['photo']['tmp_name'])) { return $this->reply(false, 'Take a photo of the parcel first.'); }

        $keys = array_filter((array) $this->input->post('items'), 'is_string');
        $chosen = array_intersect_key(parcel_item_list($booking->items), array_flip($keys));
        if (!$keys) { return $this->reply(false, 'Choose what has arrived first.'); }
        if (count($chosen) !== count(array_unique($keys))) { return $this->reply(false, 'This booking’s items have changed. Refresh the page and try again.'); }

        // Until the photos table exists a link takes one photo, as before.
        if (!$this->parcel_handover_model->photos_ready() && $booking->received_at) { return $this->reply(false, 'We already have a photo for this booking.'); }

        // The same photo sent again, for example after a dropped connection, is not a second parcel.
        $hash = (string) md5_file($_FILES['photo']['tmp_name']);
        if ($this->parcel_handover_model->photos_ready() && $this->parcel_handover_model->has_photo($booking->handover_id, $hash)) { return $this->saved($token); }

        $this->load->library('upload');
        $error = $this->upload_file('photo', './assets/parcel_photos', 'jpg|jpeg|png');
        if ($error !== '') {
            log_message('error', 'Parcel photo upload failed for booking ' . (int) $booking->id . ': ' . strip_tags($error));
            return $this->reply(false, 'We couldn’t save the photo. Please take it again.');
        }
        $file = $this->upload->data();
        if (!$this->parcel_handover_model->receive($booking->handover_id, $file['file_name'], $hash, $chosen)) {
            // A second tap or another tab got there first; keep the photo already saved.
            unlink($file['full_path']);
        }
        return $this->saved($token);
    }

    /** The booking's items, each with the parcels received for it so far. */
    private function items($booking)
    {
        $handover = (object) array('id' => $booking->handover_id, 'photo' => $booking->photo, 'received_at' => $booking->received_at);
        $photos = $this->parcel_handover_model->photos(array($handover))[(int) $handover->id];
        return array_filter(parcel_items_received($booking->items, $photos), static function ($item) { return $item['listed']; });
    }

    private function saved($token)
    {
        $booking = $this->parcel_handover_model->find_by_token($token);
        return $this->reply(true, '', array('received' => array_map(static function ($item) { return parcel_received_text($item['photos']); }, $this->items($booking))));
    }

    private function reply($status, $message = '', array $extra = array())
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($extra + array(
            'status' => $status, 'msg' => $message, 'csrf_hash' => $this->security->get_csrf_hash(),
        )));
    }
}
