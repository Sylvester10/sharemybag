<div class="modal fade admin-form-modal admin-form-modal--compact admin-parcel-modal smb-modal smb-modal-md booking-parcel-action" id="moveParcelModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="moveParcelModalLabel">
    <div class="modal-dialog modal-md admin-form-modal__dialog" role="document">
        <div class="modal-content admin-form-modal__content">
            <div class="modal-header">
                <h4 class="modal-title" id="moveParcelModalLabel">
                    Move parcel <span class="smb-mono" id="move_parcel_reference">—</span>
                </h4>
                <button type="button" class="btn btn-default modal_close_btn" data-dismiss="modal" aria-label="Close">×</button>
            </div>
            <div class="modal-body admin-form-modal__body admin-parcel-modal__body">
                <input type="hidden" id="move_booking_id">

                <div id="move_parcel_context" class="admin-parcel-note">
                    <i class="las la-spinner la-spin"></i> Loading eligible travellers...
                </div>

                <div class="admin-parcel-modal__grid">
                    <div class="admin-parcel-field admin-parcel-field--full">
                        <label class="admin-parcel-field__label" for="move_target_traveller_id">Move To *</label>
                        <select id="move_target_traveller_id" required class="form-control admin-parcel-field__input" disabled>
                            <option value="">Loading eligible travellers...</option>
                        </select>
                        <small id="move_target_traveller_error" class="admin-form-field-error d-none" aria-live="polite"></small>
                        <small class="admin-form-modal__note">Only approved, unlocked travellers on the same route with enough available space are shown.</small>
                    </div>

                    <div class="admin-parcel-field admin-parcel-field--full">
                        <label class="admin-parcel-field__label" for="move_parcel_reason">Reason for Move *</label>
                        <textarea id="move_parcel_reason" required class="form-control admin-parcel-field__input admin-parcel-field__textarea" rows="3" maxlength="500" placeholder="Explain why this parcel is being reassigned"></textarea>
                        <small id="move_parcel_reason_error" class="admin-form-field-error d-none" aria-live="polite"></small>
                    </div>

                    <div class="admin-parcel-field admin-parcel-field--full">
                        <label class="booking-parcel-confirmation">
                            <input type="checkbox" id="confirm_move_parcel" required> I confirm that the parcel should be moved to the selected traveller.
                        </label>
                        <small id="confirm_move_parcel_error" class="admin-form-field-error d-none" aria-live="polite"></small>
                    </div>
                </div>

                <div id="move_parcel_error" class="alert alert-danger d-none admin-parcel-alert"></div>
            </div>
            <div class="modal-footer admin-form-modal__footer admin-parcel-modal__footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><i class="las la-times" aria-hidden="true"></i> Close</button>
                <button type="button" class="btn btn-primary smb-dark" id="confirmMoveParcel" disabled>
                    <i class="las la-exchange-alt"></i> Move parcel
                </button>
            </div>
        </div>
    </div>
</div>
