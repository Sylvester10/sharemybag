<?php
defined('BASEPATH') or exit('No direct script access allowed');


require_once __DIR__ . '/User_list_query.php';

class Approved_users_model_ajax extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('admin_user_model');
        $this->load->model('user_read_model');
    }

    use User_list_query;

    private $verification_scope = VERIFY_APPROVED;

    public function actions($user)
    {
        $y = is_object($user) ? $user : $this->user_read_model->get_user_details_by_id($user);
        $id = $y->id;

        if ($y->account_status == 1) {
            $block_action = '<p><a type="button" href="' . base_url('admin_users/block_user/' . $y->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-times" style="color: red"></i> &nbsp; Block User </a></p>';
        } else {
            $block_action = '<p><a type="button" href="' . base_url('admin_users/unblock_user/' . $y->id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-check" style="color: green"></i> &nbsp; Unblock User </a></p>';
        };

        if ($y->is_verified == VERIFY_NONE) {

            $verify_action = null;
        } elseif ($y->is_verified == VERIFY_PENDING) {

            $verify_action = '<p><a type="button" href="' . base_url('admin_users/verify_user/' . $id) . '" class="btn btn-default btn-sm btn-block action-btn clickable admin-verification-action" data-loading-text="Verifying..."> <i class="las la-check" style="color: green"></i> &nbsp; Verify Account </a></p>';
        } elseif ($y->is_verified == VERIFY_APPROVED) {

            $verify_action = $this->unverify_action_button($id);
        }

        return '<p><a type="button" href="' . base_url('admin_users/user_login_admin/' . $id) . '" class="btn btn-default btn-sm btn-block action-btn clickable" target="_blank"> <i class="las la-sign-in-alt text-success"></i> Login as Super User </a></p>

		' . $verify_action . '

		<p><a type="button" href="' . base_url('admin_users/user_profile/' . $id) . '" class="btn btn-default btn-sm btn-block action-btn clickable"> <i class="las la-user" style="color: green"></i> &nbsp; View Profile </a></p>

		' . $block_action . '

		<p><a type="button" href="#" class="btn btn-default btn-sm btn-block action-btn clickable" data-toggle="modal" data-target="#delete' . $id . '"> <i class="las la-trash" style="color: red"></i> &nbsp; Delete </a></p>';
    }


    public function options($id)
    {

        return '<button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#options' . (int) $id
            . '" aria-label="More user actions"><i class="las la-ellipsis-v" aria-hidden="true"></i></button>';
    }


    public function modal_options($user)
    {
        $y = is_object($user) ? $user : $this->user_read_model->get_user_details_by_id($user);
        $id = $y->id;
        return '<div class="modal fade" id="options' . $id . '" role="dialog">
			<div class="modal-dialog">
				<div class="modal-content modal-width">
					<div class="modal-header">
						<div class="pull-right">
							<button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" class="close" title="Close"> &times;</button>
						</div>
						<h4 class="modal-title">Actions: ' . html_escape(trim(($y->firstname ?? '') . ' ' . ($y->lastname ?? ''))) . '</h4>
					</div><!--/.modal-header-->
					<div class="modal-body">'
            . $this->actions($y) .
            '</div>
				</div>
			</div>
		</div>';
    }


    public function message_admin_form($id)
    {
        $y = $this->user_read_model->get_user_details_by_id($id);
        return form_open('admin_users/message_admin/' . $y->id, 'class="admin-form-modal__form"') .
            '<div class="modal-body admin-form-modal__body">
				<div class="admin-form-modal__section">
					<label for="approved_user_message_' . $y->id . '">Message *</label>
					<textarea class="form-control t200 w-100" id="approved_user_message_' . $y->id . '" name="message" placeholder="Your message" required></textarea>
				</div>
			</div>
			<div class="modal-footer admin-form-modal__footer">
				<button type="submit" class="btn btn-primary"> <i class="las la-arrow-circle-right"></i> Send Message</button>
			</div>'
            . form_close();
    }


    public function modal_message_admin($id)
    {
        $y = $this->user_read_model->get_user_details_by_id($id);
        return '<div class="modal fade admin-form-modal admin-form-modal--compact" id="message' . $id . '" role="dialog" aria-modal="true" aria-labelledby="approved_user_message_title_' . $id . '">
					<div class="modal-dialog admin-form-modal__dialog">
						<div class="modal-content modal-form admin-form-modal__content">
							<div class="modal-header ">
								<div class="pull-right">
									<button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" class="close" title="Close"> &times;</button>
								</div>
								<h4 class="modal-title admin-form-modal__title" id="approved_user_message_title_' . $id . '">Message: ' . $y->firstname . '</h4>
							</div><!--/.modal-header-->
							' . $this->message_admin_form($id) . '
						</div>
					</div>
				</div>';
    }


    private function unverify_action_button($id)
    {
        return '<p><a type="button" href="#" class="btn btn-default btn-sm btn-block action-btn clickable" data-toggle="modal" data-target="#unverify' . $id . '"> <i class="las la-times" style="color: red"></i> &nbsp; Un-verify Account </a></p>';
    }


    private function modal_unverify($user)
    {
        $y = is_object($user) ? $user : $this->user_read_model->get_user_details_by_id($user);
        $id = $y->id;
        $options = verification_rejection_reason_options();
        $reason_options = '<option value="">Select a reason</option>';
        foreach ($options as $value => $label) {
            $reason_options .= '<option value="' . html_escape($value) . '">' . html_escape($label) . '</option>';
        }

        return '
			<div class="modal fade admin-form-modal admin-form-modal--compact admin-parcel-modal" id="unverify' . $id . '" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="approved_unverify_title_' . $id . '">
				<div class="modal-dialog modal-md admin-form-modal__dialog" role="document">
					<div class="modal-content admin-form-modal__content">
						<div class="modal-header ">
							<div class="pull-right">
								<button class="btn btn-danger btn-sm modal_close_btn" data-dismiss="modal" class="close" title="Close"> &times;</button>
							</div>
							<h4 class="modal-title admin-form-modal__title" id="approved_unverify_title_' . $id . '">Un-verify: ' . html_escape($y->firstname) . '</h4>
						</div>
							' . form_open('admin_users/unverify_user/' . $id, 'class="admin-verification-form admin-form-modal__form"') . '
						<div class="modal-body admin-form-modal__body admin-parcel-modal__body">
							<div class="admin-form-modal__section">
							<div class="admin-parcel-modal__grid">
								<div class="admin-parcel-field">
									<label class="admin-parcel-field__label" for="approved_unverify_reason_' . $id . '">Reason *</label>
									<select name="rejection_reason" id="approved_unverify_reason_' . $id . '" class="form-control" required>' . $reason_options . '</select>
								</div>
								<div class="admin-parcel-field admin-parcel-field--full">
									<label class="admin-parcel-field__label" for="approved_unverify_note_' . $id . '">Additional note</label>
									<textarea name="rejection_note" id="approved_unverify_note_' . $id . '" class="form-control admin-parcel-field__input admin-parcel-field__textarea w-100" rows="3" placeholder="Optional notes for user to correct issues with their verification"></textarea>
								</div>
							</div>
							</div>
						</div>
						<div class="modal-footer admin-form-modal__footer admin-parcel-modal__footer">
								<button type="submit" class="btn btn-danger admin-verification-submit" data-loading-text="Sending feedback..."> Send Feedback </button>
						</div>
						' . form_close() . '
					</div>
				</div>
			</div>
		';
    }


    public function modals($user)
    {
        $y = is_object($user) ? $user : $this->user_read_model->get_user_details_by_id($user);
        $modal_delete_confirm = modal_delete_confirm($y->id, $y->firstname, 'user', 'admin_users/delete_user');
        return     $this->modal_options($y) .
            $this->modal_unverify($y) .
            $modal_delete_confirm;
    }
}
