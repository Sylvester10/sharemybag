<?php
$status_success = $this->session->flashdata('status_msg_success');
$status_error = $this->session->flashdata('status_msg_error');
?>

<?php if ($status_success): ?>
    <div class="alert alert-success"><?php echo html_escape($status_success); ?></div>
<?php endif; ?>

<?php if ($status_error): ?>
    <div class="alert alert-danger"><?php echo html_escape($status_error); ?></div>
<?php endif; ?>


<?php if (!$pricing_table_ready): ?>
    <div class="alert alert-warning">
        Pricing tables are not available yet. Run the setup SQL or migration before saving changes. The values below are currently the code fallback defaults.
    </div>
<?php endif; ?>

<div class="smb-card">
    <div class="smb-bar">
        <div class="smb-bar-title"><h2>Route pricing</h2><span class="smb-count"><?php echo count($pricing_routes); ?> routes</span></div>
    </div>
    <div class="smb-scroll">
        <table class="table smb-table smb-pin-first smb-pin-last">
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Currency</th>
                        <th class="smb-num">Service Charge<span class="smb-sub">per booking</span></th>
                        <th class="smb-num">Normal Items<span class="smb-sub">per KG</span></th>
                        <th class="smb-num">Fish/Meat &amp; Medication<span class="smb-sub">per KG</span></th>
                        <th class="smb-num">Duty-Free Shopping<span class="smb-sub">per KG</span></th>
                        <th class="smb-num">Documents &amp; Small Electronics<span class="smb-sub">per item</span></th>
                        <th class="smb-num">Laptop<span class="smb-sub">per item</span></th>
                        <th class="smb-num">Normal Items Payout<span class="smb-sub">per KG</span></th>
                        <th class="smb-num">Fish/Meat &amp; Medication Payout<span class="smb-sub">per KG</span></th>
                        <th class="smb-num">Documents &amp; Small Electronics Payout<span class="smb-sub">per item</span></th>
                        <th class="smb-num">Laptop Payout<span class="smb-sub">per item</span></th>
                    <th>Updated</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pricing_routes as $route): ?>
                    <?php $symbol = currency_symbol($route['currency']); ?>
                    <tr>
                        <td><span class="smb-who"><b><?php echo html_escape($route['origin'] . ' → ' . $route['destination']); ?></b></span></td>
                        <td><?php echo html_escape($route['currency']); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['service_charge'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['normal_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['special_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['duty_free_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['premium_small_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['premium_laptop_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['normal_payout_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['special_payout_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['premium_small_payout_rate'], 2); ?></td>
                            <td class="smb-num"><?php echo $symbol . number_format($route['premium_laptop_payout_rate'], 2); ?></td>
                        <td>
                            <span class="smb-who">
                                <b><?php echo $route['updated_at'] ? date('j M Y', strtotime($route['updated_at'])) : 'Default'; ?></b>
                                <?php if (!empty($route['updated_by_name'])): ?>
                                    <span class="smb-sub"><?php echo html_escape($route['updated_by_name']); ?> · <?php echo html_escape(ucwords(str_replace('_', ' ', $route['updated_by_role']))); ?></span>
                                <?php else: ?>
                                    <span class="smb-sub">System default</span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <div class="smb-acts">
                                <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#pricing_<?php echo html_escape($route['route_key']); ?>">
                                    <i class="las la-pen" aria-hidden="true"></i> Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($pricing_routes as $route): ?>
    <?php $route_key = $route['route_key']; ?>
    <?php $symbol = currency_symbol($route['currency']); ?>
    <div class="modal fade admin-form-modal admin-form-modal--wide" id="pricing_<?php echo html_escape($route_key); ?>" role="dialog" aria-modal="true" aria-labelledby="pricingTitle_<?php echo html_escape($route_key); ?>">
        <div class="modal-dialog modal-lg admin-form-modal__dialog">
            <div class="modal-content admin-form-modal__content">
                <div class="modal-header">
                    <h4 class="modal-title admin-form-modal__title" id="pricingTitle_<?php echo html_escape($route_key); ?>">Edit pricing · <?php echo html_escape($route['origin'] . ' → ' . $route['destination']); ?></h4>
                    <button type="button" class="btn btn-sm modal_close_btn" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <?php echo form_open('admin_pricing/update/' . $route_key, 'class="admin-form-modal__form"'); ?>
                <div class="modal-body admin-form-modal__body">
                    <p class="smb-modal-note">All amounts are in <?php echo html_escape($route['currency']); ?> (<?php echo $symbol; ?>). The currency for this route is fixed.</p>
                    <div class="smb-modal-section">
                        <h5>What the sender pays</h5>
                        <div class="smb-modal-grid">
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_service_charge">Service Charge (per booking)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_service_charge" name="service_charge" value="<?php echo html_escape(number_format($route['service_charge'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_normal_rate">Normal Items Rate (per KG)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_normal_rate" name="normal_rate" value="<?php echo html_escape(number_format($route['normal_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_special_rate">Fish/Meat &amp; Medication Rate (per KG)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_special_rate" name="special_rate" value="<?php echo html_escape(number_format($route['special_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_duty_free_rate">Duty-Free Shopping Rate (per KG)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_duty_free_rate" name="duty_free_rate" value="<?php echo html_escape(number_format($route['duty_free_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_premium_small_rate">Documents &amp; Small Electronics Rate (per item)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_premium_small_rate" name="premium_small_rate" value="<?php echo html_escape(number_format($route['premium_small_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_premium_laptop_rate">Laptop Rate (per item)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_premium_laptop_rate" name="premium_laptop_rate" value="<?php echo html_escape(number_format($route['premium_laptop_rate'], 2, '.', '')); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="smb-modal-section">
                        <h5>What the traveller earns</h5>
                        <div class="smb-modal-grid">
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_normal_payout_rate">Normal Items Payout (per KG)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_normal_payout_rate" name="normal_payout_rate" value="<?php echo html_escape(number_format($route['normal_payout_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_special_payout_rate">Fish/Meat &amp; Medication Payout (per KG)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_special_payout_rate" name="special_payout_rate" value="<?php echo html_escape(number_format($route['special_payout_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_premium_small_payout_rate">Documents &amp; Small Electronics Payout (per item)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_premium_small_payout_rate" name="premium_small_payout_rate" value="<?php echo html_escape(number_format($route['premium_small_payout_rate'], 2, '.', '')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="<?php echo html_escape($route_key); ?>_premium_laptop_payout_rate">Laptop Payout (per item)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="<?php echo html_escape($route_key); ?>_premium_laptop_payout_rate" name="premium_laptop_payout_rate" value="<?php echo html_escape(number_format($route['premium_laptop_payout_rate'], 2, '.', '')); ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer admin-form-modal__footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary smb-dark"><i class="las la-save" aria-hidden="true"></i> Save pricing</button>
                </div>
                <?php echo form_close(); ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!empty($royal_mail_rates)):
    $royal_mail_from = array(2 => '1–2 KG', 10 => '3–10 KG', 15 => '11–15 KG');
?>
<div class="smb-card">
    <div class="smb-bar">
        <div class="smb-bar-title"><h2>Royal Mail delivery</h2><span class="smb-count">Nigeria → United Kingdom</span></div>
        <div class="smb-acts" style="margin-left: auto">
            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#royalMailPrices"><i class="las la-pen" aria-hidden="true"></i> Edit</button>
        </div>
    </div>
    <div class="smb-scroll">
        <table class="table smb-table">
            <thead>
                <tr>
                    <th>Service</th>
                    <?php foreach ($royal_mail_from as $label): ?><th class="smb-num"><?php echo $label; ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($royal_mail_rates as $service => $bands): ?>
                    <tr>
                        <td><span class="smb-who"><b><?php echo royal_mail_services()[$service]['label']; ?></b></span></td>
                        <?php foreach ($royal_mail_from as $max_kg => $label): ?>
                            <td class="smb-num"><?php echo isset($bands[$max_kg]) ? '£' . number_format($bands[$max_kg], 2) : '—'; ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade admin-form-modal smb-modal" id="royalMailPrices" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="royalMailPricesTitle">
    <div class="modal-dialog">
        <div class="modal-content">
            <?php echo smb_modal_header('Edit Royal Mail prices', 'Nigeria → United Kingdom', 'royalMailPricesTitle'); ?>
            <?php echo form_open('admin_pricing/update_royal_mail', 'class="admin-form-modal__form"'); ?>
            <div class="modal-body">
                <?php foreach ($royal_mail_rates as $service => $bands): ?>
                    <div class="smb-modal-section">
                        <h5><?php echo royal_mail_services()[$service]['label']; ?></h5>
                        <div class="smb-modal-grid">
                            <?php foreach ($bands as $max_kg => $price): $field = 'royal_mail_' . $service . '_' . $max_kg; ?>
                                <div class="form-group">
                                    <label for="<?php echo $field; ?>"><?php echo $royal_mail_from[$max_kg] ?? 'Up to ' . $max_kg . ' KG'; ?> (£)</label>
                                    <input type="number" step="0.01" min="0.01" max="1000" class="form-control" id="<?php echo $field; ?>" name="price[<?php echo $service; ?>][<?php echo $max_kg; ?>]" value="<?php echo number_format($price, 2, '.', ''); ?>" required>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary smb-dark">Save prices</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php endif; ?>
