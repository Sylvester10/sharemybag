<div class="modal fade admin-form-modal smb-modal smb-modal-sm" id="travellerCollectionAddressModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="travellerCollectionAddressTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="smb-mh-text">
                    <h4 class="modal-title" id="travellerCollectionAddressTitle">Edit Collection Address</h4>
                    <p class="smb-mh-sub"><?php echo html_escape((string) ($y->fullname ?? '')); ?></p>
                </div>
                <button type="button" class="smb-mx" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <form id="travellerCollectionAddressForm" class="admin-form-modal__form" data-traveller-id="<?php echo (int) $y->id; ?>" novalidate>
                <div class="modal-body">
                    <div id="traveller_collection_address_form_error" class="alert alert-danger d-none" role="alert"></div>
                    <input type="hidden" name="address_token" value="<?php echo hash('sha256', (string) $y->additional_info); ?>">
                    <div class="form-group">
                        <label for="traveller_collection_address">Traveler's Collection Address</label>
                        <textarea id="traveller_collection_address" name="collection_address" class="form-control" rows="3" maxlength="100" required><?php echo html_escape((string) $y->additional_info); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary smb-dark" id="traveller_collection_address_submit"><i class="las la-check"></i> Save Address</button>
                </div>
            </form>
        </div>
    </div>
</div>
