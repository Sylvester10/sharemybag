<div class="modal fade admin-form-modal smb-modal smb-modal-md" id="notReceivedModal" tabindex="-1" role="dialog" aria-labelledby="notReceivedTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= smb_modal_header('Parcel Not Received', '', 'notReceivedTitle') ?>
            <?= form_open('shipping/mark_not_received') ?>
                <input type="hidden" name="arrival_id" value="<?= (int) $trip_id ?>">
                <input type="hidden" name="booking_id">
                <div class="modal-body">
                    <p>Close booking <strong class="smb-mono" data-reference></strong> permanently?</p>
                    <p>The booking stays on this trip. It will no longer require shipping or count towards the traveller’s payout.</p>
                    <p>The sender will see <strong>Parcel Not Received</strong> in Past bookings and tracking. There is no refund or transfer to another traveller.</p>
                    <label><input type="checkbox" name="confirm" value="yes" required> I confirm the traveller never received this parcel. This cannot be undone.</label>
                </div>
                <div class="modal-footer admin-form-modal__footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><i class="las la-times"></i> Go back</button>
                    <button type="submit" class="btn btn-danger"><i class="las la-ban"></i> Close booking</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
