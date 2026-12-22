<div class="modal fade admin-form-modal smb-modal smb-modal-sm" id="new_exchange" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="newExchangeTitle">
    <div class="modal-dialog">
        <div class="modal-content">
            <?php echo smb_modal_header('Add rate', '', 'newExchangeTitle'); ?>
            <?php echo form_open('admin_exchange/add_exchange_rate/', 'class="admin-form-modal__form"'); ?>
            <div class="modal-body">
                <div class="smb-form-row">
                    <div class="form-group">
                        <label class="form-control-label" for="exchangeCurrency">Currency</label>
                        <select class="form-control" name="currency" id="exchangeCurrency" required>
                            <option value="">Select</option>
                            <option value="CAD">Canadian Dollar (CAD)</option>
                            <option value="GBP">British Pound (GBP)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-control-label" for="exchangeRate">Rate</label>
                        <input type="text" name="rate" class="form-control" id="exchangeRate" inputmode="decimal" autocomplete="off" required />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary smb-dark">Save rate</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
