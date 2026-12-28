<dialog class="delivery-card" id="delivery-dialog" aria-labelledby="delivery-title">
    <div class="delivery-row">
        <b id="delivery-title">Mark as delivered</b>
        <button type="button" aria-label="Close" data-close>×</button>
    </div>
    <?= form_open_multipart('shipping/mark_delivered/' . ($bookingId ?? 0), 'id="delivery-form"') ?>
        <?php if (!empty($arrivalId)): ?>
            <input type="hidden" name="arrival_id" value="<?= (int) $arrivalId ?>">
        <?php endif; ?>
        <b>Booking reference <span id="delivery-reference"><?= html_escape($record->booking_tracking_id ?? '') ?></span></b>
        <p>Add the rider’s delivery photo. Only admins can see it.</p>
        <label class="delivery-file">
            <input type="file" accept="image/jpeg,image/png" name="photo" required>
            <span>＋ Choose delivery photo</span><br>
            <small>JPG or PNG · Up to 5 MB · 16 MP</small>
        </label>
        <div id="delivery-preview" hidden>
            <img alt="Photo preview" class="delivery-image">
            <button type="button" id="remove-delivery">Remove photo</button>
        </div>
        <label for="delivery-note">Update note (optional)</label>
        <textarea id="delivery-note" name="body" class="form-control" rows="2"></textarea>
        <div role="alert"></div>
        <div class="delivery-row">
            <button type="button" data-close>Cancel</button>
            <button type="submit" disabled>Mark as delivered</button>
        </div>
    <?= form_close() ?>
</dialog>
<script defer src="<?= base_url('assets/website/js/delivery.js') ?>?v=<?= filemtime(FCPATH . 'assets/website/js/delivery.js') ?>"></script>
