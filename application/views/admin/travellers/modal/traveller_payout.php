<div class="modal fade admin-form-modal smb-modal smb-modal-md" id="travellerPayoutModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="travellerPayoutTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="smb-mh-text">
                    <h4 class="modal-title" id="travellerPayoutTitle">Payout history</h4>
                    <p class="smb-mh-sub"><span id="traveller_payout_name"></span></p>
                </div>
                <button type="button" class="smb-mx" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <form id="travellerPayoutForm" class="admin-form-modal__form" novalidate>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="traveller_payout_error" role="alert"></div>
                    <div id="traveller_payout_loading" role="status"><i class="las la-spinner la-spin" aria-hidden="true"></i> Loading payout details...</div>
                    <div id="traveller_payout_details" class="d-none">
                        <div id="traveller_payout_amounts" class="trip-payout-cards smb-totals">
                            <div><span>Earned</span><strong data-total="earned"></strong></div>
                            <div><span>Paid</span><strong data-total="paid"></strong></div>
                            <div><span>Outstanding</span><strong data-total="amount"></strong></div>
                        </div>
                        <p id="traveller_payout_eligibility" class="text-muted"></p>
                        <div class="form-group" id="traveller_payout_confirmation">
                            <label class="smb-check-row" for="traveller_payout_confirm_paid"><input type="checkbox" id="traveller_payout_confirm_paid" name="confirm_paid" value="1" required> I confirm this traveller has been paid.</label>
                        </div>
                        <div id="traveller_payout_history" class="d-none">
                            <h5 class="smb-msec-title">History</h5>
                            <div class="smb-mtable"><table class="table">
                                <thead><tr><th>Recorded</th><th>Amount</th><th>Type</th><th>By</th></tr></thead>
                                <tbody id="traveller_payout_history_rows"></tbody>
                            </table></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary smb-dark" id="traveller_payout_submit" disabled><i class="las la-check"></i> Mark as Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>
