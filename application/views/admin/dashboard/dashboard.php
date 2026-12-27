<?php
// Session-owned intent token also protects these forms when global CSRF is disabled.
$mail_token = (string) $this->session->userdata('admin_mail_token');
if ($mail_token === '') {
    $mail_token = bin2hex(random_bytes(32));
    $this->session->set_userdata('admin_mail_token', $mail_token);
}
$mail_hidden = array('admin_mail_token' => $mail_token);
// Activity Overview and Recent Activity are suspended; keep the view for restoration.
// $this->load->view('admin/dashboard/activity', array('overview' => $overview));
?>
<div class="smb-dash">

<?php if (!empty($overview['tiles'])): ?>
<div class="admin-dashboard-summary smb-stats">
    <?php foreach ($overview['tiles'] as $tile): ?>
        <?php if (!empty($tile['url'])): ?>
            <a class="smb-stat" href="<?= html_escape(base_url($tile['url'])) ?>">
        <?php else: ?>
            <div class="smb-stat">
        <?php endif; ?>
            <span><?= html_escape($tile['label']) ?></span>
            <b><?= $tile['value'] ?></b>
            <i class="<?= html_escape($tile['icon']) ?>" aria-hidden="true"></i>
        <?= !empty($tile['url']) ? '</a>' : '</div>' ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row admin-dashboard-row">
<?php if ($can_message): ?>
<div class="col-md-8 col-sm-12">
<div class="panel panel-default admin-dashboard-panel admin-messaging-panel">
	<div class="panel-heading admin-dashboard-heading admin-recent-heading">
		<h4><i class="las la-envelope" aria-hidden="true"></i> Messaging</h4>
		<ul class="nav nav-tabs admin-messaging-tabs" role="tablist">
			<li class="active"><a href="#quick_email" data-toggle="tab" role="tab">Quick Mail</a></li>
			<li><a href="#bulk_email" data-toggle="tab" role="tab">Bulk Mail</a></li>
		</ul>
	</div>
	<div class="panel-body">
		<div class="tab-content">

			<div class="tab-pane active" id="quick_email">
				<?php echo form_open('message/send_email', 'id="submit_button"', $mail_hidden); ?>
				<div class="smb-form-row">
					<div class="form-group">
						<label class="form-control-label" for="quickMailEmail">Email</label>
						<input type="email" name="email" id="quickMailEmail" class="form-control" placeholder="name@example.com" required />
					</div>
					<div class="form-group">
						<label class="form-control-label" for="quickMailSubject">Subject</label>
						<input type="text" name="subject" id="quickMailSubject" class="form-control" required />
					</div>
				</div>
				<div class="form-group">
					<label class="form-control-label" for="email_message">Message</label>
					<textarea id="email_message" name="message" class="form-control t100" required></textarea>
				</div>
				<div id="q_status_msg"></div>
				<div class="smb-dash-submit">
					<button type="submit" id="send_mail_btn" class="btn btn-primary smb-dark">
						<span id="btn_text">Send Mail</span>
						<span id="loading_icon" style="display: none;"><i class="las la-spinner la-spin"></i></span>
					</button>
				</div>
				<?php echo form_close(); ?>
			</div>

			<div class="tab-pane fade" id="bulk_email">
				<?php echo form_open('message/send_bulk_mail', 'id="submit_buttons"', $mail_hidden); ?>
				<div class="smb-form-row">
					<div class="form-group">
						<label class="form-control-label" for="bulkMailList">Mailing List</label>
						<select class="form-control" name="mailing_list" id="bulkMailList" required>
							<option value="">Select Mailing List</option>
							<option value="all_users">All Users (<?php echo $all_users; ?>)</option>
							<option value="approved_users">Approved Users (<?php echo $approved_users; ?>)</option>
						</select>
					</div>
					<div class="form-group">
						<label class="form-control-label" for="bulkMailSubject">Subject</label>
						<input type="text" name="subject" id="bulkMailSubject" class="form-control" required />
					</div>
				</div>
				<div class="form-group">
					<label class="form-control-label" for="email_messages">Message</label>
					<textarea id="email_messages" name="message" class="form-control t100" required></textarea>
				</div>
				<div id="b_status_msg"></div>
				<div class="smb-dash-submit">
					<button type="submit" id="send_mail_btns" class="btn btn-primary smb-dark">
						<span id="btn_texts">Queue Mail</span>
						<span id="loading_icons" style="display: none;"><i class="las la-spinner la-spin"></i></span>
					</button>
				</div>
				<?php echo form_close(); ?>
			</div>

		</div>
	</div>
</div>
</div>
<?php endif; ?>
<div class="<?php echo $can_message ? 'col-md-4' : 'col-md-12'; ?> col-sm-12">
    <?php $this->load->view('admin/dashboard/attention', array('overview' => $overview)); ?>
</div>
</div>

</div>
