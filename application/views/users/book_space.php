<?php
defined('BASEPATH') or exit('No direct script access allowed');
$route_pricing = booking_route_pricing($traveller_details->location, $traveller_details->destination);
$max_space = (float) $traveller_details->available_space;
$categories = ['Normal' => ['Normal', 'normal_rate']];
if ($traveller_details->destination === 'Nigeria') {
    $categories['Duty Free'] = ['Duty Free Shopping', 'duty_free_rate'];
}
$categories += [
    'Fish/Meat' => ['Fish/Meat (special)', 'special_rate'],
    'Medication' => ['Medication (special)', 'special_rate'],
    'Documents/Small Electronics' => ['Documents/Small Electronics (premium)', 'premium_small_rate'],
    'Laptop' => ['Laptop (premium)', 'premium_laptop_rate'],
];
$protections = [
    '' => ['Standard', 20, 'Included'],
    '3.99' => ['Parcel Protection', 100, ''],
    '13.99' => ['Parcel Protection Plus', 300, ''],
];
$user_phone = split_phone_number($user_details->number);
$dropoff_dates = array_filter([strtotime((string) $traveller_details->drop_date1), strtotime((string) $traveller_details->drop_date2)]);
$last_dropoff = $dropoff_dates ? max($dropoff_dates) : null;
?>
<div class="book-layout" data-book-layout>
    <?php if (!empty($traveller_details->in_person_only)): ?>
        <span class="smb-dropoff-badge">Drop off in person only</span>
    <?php endif; ?>
    <section class="book-restrictions-banner" data-book-restrictions aria-labelledby="book-restrictions-title">
        <div class="book-restrictions-copy">
            <h2 id="book-restrictions-title"><i class="ti ti-alert-triangle" aria-hidden="true"></i>Sending restrictions</h2>
            <p><strong>Bar soaps are not allowed</strong> in your parcel unless purchased by ShareMyBag.</p>
        </div>
        <ul class="book-restrictions-list">
            <?php foreach (['biohazard' => 'Biohazards', 'cannabis' => 'Illegal drugs', 'bomb' => 'Explosives', 'flame' => 'Flammables', 'ban' => 'Bar soaps'] as $icon => $label): ?>
                <li><i class="ti ti-<?= $icon ?>" aria-hidden="true"></i><?= $label ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <form action="<?= base_url('user_bookings/add_booking_ajax') ?>" class="form-wizard-ajax booking-wizard-form" id="booking_form"
        key="<?= (int) $traveller_details->id ?>" method="post">
        <input type="hidden" name="booking_checkout_token" value="<?= html_escape($resume_token ?? '') ?>">
        <input type="hidden" name="booking_request_id" value="<?= html_escape($booking_request_id ?? '') ?>">
        <input type="hidden" name="resume_booking_hash" value="<?= html_escape($resume_booking->hash ?? '') ?>">
        <input type="hidden" name="booking_quote_token" value="<?= html_escape($booking_quote_token ?? '') ?>">
        <input type="hidden" name="_booking_step" value="0">
        <input type="hidden" name="traveller_id" value="<?= (int) $traveller_details->id ?>">
        <input type="hidden" name="rate" value="<?= html_escape($currency === 'GBP' ? $one_pound : $one_dollar) ?>">
        <input type="hidden" name="currency" value="<?= html_escape($currency) ?>">
        <input type="hidden" name="price_calculations" id="price_calculations">
        <input type="hidden" id="paystack_reference" name="paystack_reference">
        <input type="hidden" id="payment_method">
        <input type="hidden" name="items" id="items_input">
        <?php if (!empty($booking_restore)): ?>
            <script type="application/json" id="booking-restore-data"><?= json_encode($booking_restore, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
        <?php endif; ?>
        <div id="user-details" hidden
            data-name="<?= html_escape($user_details->firstname . ' ' . $user_details->lastname) ?>"
            data-email="<?= html_escape($user_details->email) ?>"
            data-phone="<?= html_escape($user_details->number) ?>"
            data-phone-country-code="<?= html_escape($user_phone['country_code']) ?>"
            data-phone-local-number="<?= html_escape($user_phone['local_number']) ?>"
            data-address="<?= html_escape($user_details->address) ?>"
            data-city="<?= html_escape($user_details->state) ?>"
            data-postcode="<?= html_escape($user_details->post_code) ?>"></div>

        <h3>Parcel</h3>
        <fieldset>
            <h1 tabindex="-1">What are you sending?</h1>
            <div class="sender-card book-card">
            <p class="book-note book-weight-note"><i class="ti ti-info-circle" aria-hidden="true"></i><span>If you don’t know the exact weight of your item, you should book an underestimated weight. You can pay the difference once the traveller confirms the weight.</span></p>
            <p class="book-note book-weight-note"><i class="ti ti-package" aria-hidden="true"></i><span>If you want your items to arrive in their boxes, you will be charged by volume, not by weight, subject to space availability.</span></p>
            <section class="book-item-editor" id="item-options" aria-label="Add an item">
                <div class="book-field book-item-name">
                    <label for="item-name">Item</label>
                    <input name="item" id="item-name" type="text" class="form-control" placeholder="e.g. Phone charger">
                </div>
                <div class="book-field">
                    <label for="select1">Category</label>
                    <select name="category" id="select1" class="form-select">
                        <option value="">Select</option>
                        <?php foreach ($categories as $category => [$label, $price_key]): ?>
                            <option value="<?= html_escape($category) ?>" data-price="<?= round($route_pricing[$price_key], 2) ?>"><?= html_escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="book-field">
                    <label for="select2" id="weight-label">Weight</label>
                    <select name="size" id="select2" class="form-select" data-max-space="<?= $max_space ?>" data-unit="KG">
                        <option value="">Select</option>
                        <?php for ($i = 1; $i <= $max_space; $i++): ?><option value="<?= $i ?>"><?= $i ?> KG</option><?php endfor; ?>
                    </select>
                </div>
                <p id="category-advisory" class="book-note book-warning book-advisory"></p>
                <button type="button" class="sender-button sender-button-orange" id="add-me" disabled>Add item</button>
                <p class="book-field-message" id="book-item-error" role="alert"></p>
                <p id="weight-rounding-notice" class="book-meta d-none" aria-live="polite" aria-hidden="true">If an item is 0.2 kg or more over the weight booked, its weight is rounded up to the next whole kilogram. We’ll let you know about any difference before processing.</p>
            </section>

            <section class="book-items" aria-labelledby="book-items-heading">
                <div class="book-line"><h2 id="book-items-heading">Your items</h2><span class="book-capacity-text" data-book-item-capacity><strong>0 KG</strong> of <?= $max_space ?> KG</span></div>
                <span class="book-capacity-bar" aria-hidden="true"><span data-book-capacity-fill></span></span>
                <p class="book-items-empty" data-book-items-empty>No items added</p>
                <div id="item-list" aria-label="Items in your parcel"></div>
            </section>
            </div>

        </fieldset>

        <h3>Pickup</h3>
        <fieldset><?php $this->load->view('users/partials/booking_party', ['party' => 'agent']); ?></fieldset>

        <h3>Delivery</h3>
        <fieldset><?php $this->load->view('users/partials/booking_party', ['party' => 'receiver']); ?></fieldset>

        <h3>Pay</h3>
        <fieldset>
            <h1 tabindex="-1">Review and pay</h1>
            <div class="sender-card book-card">
            <?php if (!empty($royal_mail_rates)): ?>
                <section class="book-protection book-royal-mail" data-royal-mail="<?= html_escape(json_encode($royal_mail_rates)) ?>" aria-labelledby="book-royal-mail-heading">
                    <div>
                        <h2 id="book-royal-mail-heading">Add Royal Mail delivery?</h2>
                        <p class="book-meta">Royal Mail takes your parcel from the traveller to the receiver once it arrives in the UK.</p>
                    </div>
                    <div class="book-plans" role="group" aria-labelledby="book-royal-mail-heading">
                        <label class="sender-card book-option">
                            <input type="radio" name="royal_mail" value="" checked>
                            <span><strong>No thanks</strong><small>I’ll arrange delivery myself</small></span>
                            <span><?= $symbol ?>0</span>
                        </label>
                        <?php foreach (royal_mail_services() as $service => $details): ?>
                            <label class="sender-card book-option" data-royal-mail-option hidden>
                                <input type="radio" name="royal_mail" value="<?= $service ?>">
                                <span><strong><?= $details['label'] ?></strong><small><?= $details['promise'] ?></small></span>
                                <span data-royal-mail-price></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="book-field" data-royal-mail-postcode hidden>
                        <label for="royalMailPostcode">Receiver’s postcode</label>
                        <input name="royal_mail_postcode" id="royalMailPostcode" type="text" class="form-control required" autocomplete="off" disabled>
                        <small>Royal Mail needs this to deliver.</small>
                    </div>
                    <p class="book-note" data-royal-mail-fragile hidden>We recommend Special Delivery for laptops and phones because they can break. The price covers the weight of 2 laptops or 2 phones.</p>
                    <p class="book-note" data-royal-mail-split hidden></p>
                </section>
            <?php endif; ?>
            <section class="book-protection" aria-labelledby="book-protection-heading">
                <h2 id="book-protection-heading">Protection</h2>
                <select hidden name="insurance" id="insuranceBox" aria-label="Selected protection">
                    <?php foreach ($protections as $value => [$label, $coverage]): ?>
                        <option value="<?= $value ?>"<?php if ($value !== ''): ?> data-insurance="<?= $value ?>" data-coverage="<?= $coverage ?>" data-protection-label="<?= html_escape($label) ?>"<?php endif; ?>><?= html_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="book-plans" role="group" aria-labelledby="book-protection-heading">
                    <?php foreach ($protections as $value => [$label, $coverage, $included]): ?>
                        <label class="sender-card book-option">
                            <input type="radio" name="book_protection_ui" value="<?= $value ?>" <?= $value === '' ? 'checked' : '' ?>>
                            <span><strong><?= $value === '3.99' ? 'Protection' : ($value === '13.99' ? 'Protection+' : 'Standard') ?></strong>
                                <small>Up to <span data-book-plan-coverage="<?= $coverage ?>"><?= $symbol . $coverage ?></span><?= $included ? ', included' : '' ?></small>
                            </span>
                            <span data-book-plan-price="<?= $value ?>"><?= $symbol . ($value === '' ? '0' : $value) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <p id="parcel-guarantee-notice" class="book-note d-none" data-currency-symbol="<?= html_escape(currency_symbol_text($currency)) ?>" role="status">
                        <strong id="parcel-protection-name"></strong> covers your parcel up to <strong id="parcel-guarantee-coverage"></strong> when you buy it for <strong id="parcel-guarantee-price"></strong>, in case of loss or avoidable damage during the traveller’s journey. Perishables excluded.
                    </p>
                </div>
            </section>
            <section class="book-payment" aria-labelledby="book-payment-heading">
                <h2 id="book-payment-heading">Pay with</h2>
                <div class="booking-payment-options book-payment-options" role="group" aria-labelledby="book-payment-heading">
                    <label class="sender-card book-option booking-payment-card">
                        <input class="booking-payment-input" type="radio" name="payment_method" id="stripe" value="stripe">
                        <span><strong>Stripe</strong><small>Card · <?= html_escape($currency) ?></small></span>
                        <img class="book-pay-logo" src="<?= base_url('assets/general/stripe.svg') ?>" alt="">
                    </label>
                    <label class="sender-card book-option booking-payment-card">
                        <input class="booking-payment-input" type="radio" name="payment_method" id="paystack" value="paystack" checked>
                        <span><strong>Paystack</strong><small>Card or transfer <span data-book-vat-copy hidden>· VAT applies</span></small></span>
                        <img class="book-pay-logo is-paystack" src="<?= base_url('assets/general/paystack.svg') ?>" alt="">
                    </label>
                </div>
                <p class="book-meta">Pay with your own card. Paying with someone else’s card requires extra ID checks.</p>
            </section>
            </div>
            <div class="book-note book-warning book-mobile-warning" data-book-dropoff></div>
        </fieldset>
    </form>

    <div class="book-summary-slot">
        <aside class="sender-card book-summary" id="booking-summary" aria-labelledby="booking-summary-title">
            <div class="book-line">
                <h2 id="booking-summary-title">Summary</h2>
                <button class="book-text-button" type="button" data-book-edit hidden>Edit</button>
                <button class="book-text-button book-sheet-close" type="button" data-book-sheet-close aria-label="Close summary"><i class="ti ti-x" aria-hidden="true"></i></button>
            </div>
            <dl class="book-summary-lines book-summary-items" data-book-item-lines hidden></dl>
            <dl class="book-summary-lines" data-book-details hidden>
                <div data-book-items-caption hidden><dt>Items</dt><dd data-book-summary-items></dd></div>
                <div data-book-pickup hidden><dt>Pickup</dt><dd id="agentNameValue"></dd></div>
                <div data-book-receiver hidden><dt>Receiver</dt><dd id="receiverNameValue"></dd></div>
            </dl>
            <dl class="book-summary-lines book-summary-fees">
                <div><dt>Space <span data-book-summary-weight></span></dt><dd data-book-space-price></dd></div>
                <div class="service_charge" charge="<?= round($route_pricing['service_charge'], 2) ?>"><dt>Service charge</dt><dd><span><span></span></span></dd></div>
                <div class="insurance" hidden><dt>Protection</dt><dd id="insurance-value"></dd></div>
                <div class="royal_mail" hidden><dt>Royal Mail</dt><dd id="royal-mail-value"></dd></div>
                <div class="vat_row"><dt>VAT</dt><dd id="vat-value"></dd></div>
                <div class="special_charge" hidden><dt>Special charge</dt><dd id="special-charge-value"></dd></div>
            </dl>
            <div class="book-line book-summary-total"><strong>Total</strong><strong id="total-price"></strong></div>
            <p class="book-payment-currency book-meta" id="totalAmountDisplay" hidden></p>
            <div class="book-note book-warning book-desktop-warning" data-book-dropoff hidden></div>
            <div class="book-summary-actions">
                <button class="sender-button" type="button" data-book-advance><i class="ti ti-credit-card" aria-hidden="true" hidden></i><span>Continue</span></button>
            </div>
        </aside>
    </div>

    <footer class="book-mobile-actions">
        <button class="book-mobile-total" type="button" id="sign-in" aria-haspopup="dialog" aria-expanded="false" aria-controls="booking-summary-sheet">
            <span>Total <i class="ti ti-chevron-up" aria-hidden="true"></i></span>
            <strong data-book-mobile-total></strong>
        </button>
        <button class="sender-button" type="button" data-book-advance><i class="ti ti-credit-card" aria-hidden="true" hidden></i><span>Continue</span></button>
    </footer>

    <dialog id="booking-summary-sheet" class="book-summary-sheet" aria-labelledby="booking-summary-title"></dialog>
    <template id="book-dropoff-copy">
        <strong><?= $last_dropoff ? 'Drop off by ' . date('D j M', $last_dropoff) : 'Drop-off deadline' ?></strong>
        <p>Please drop your items off with the traveller by your region’s last drop-off date. There will be no refund or transfer of service to another traveller.</p>
    </template>
    <dialog class="book-leave" id="book-leave" aria-labelledby="book-leave-title">
        <span class="sender-sheet-handle" aria-hidden="true"></span>
        <h2 id="book-leave-title">Leave this booking?</h2>
        <p>You’ll lose your progress.</p>
        <div class="book-leave-actions">
            <button class="sender-button sender-button-secondary" type="button" data-book-leave-stay>Stay</button>
            <a class="sender-button" href="#" data-book-leave-go>Leave</a>
        </div>
    </dialog>
    <span hidden id="availableSpace" class="available_space" space="<?= $max_space ?>"></span>
    <span hidden id="agentAddressValue"></span><span hidden id="receiverAddressValue"></span>
    <span hidden id="holdThisInfo"
        currency="<?= html_escape($currency) ?>" vat_rate="<?= booking_vat_rate() ?>"
        pound_sign="&pound;" dollar_sign="$" naira_sign="&#8358;"
        one_pound="<?= html_escape($one_pound) ?>" one_dollar="<?= html_escape($one_dollar) ?>"
        symbol="<?= html_escape(currency_symbol_text($currency)) ?>" route_key="<?= html_escape($route_pricing['route_key']) ?>"
        normal_payout="<?= html_escape($route_pricing['normal_payout_rate']) ?>"
        special_payout="<?= html_escape($route_pricing['special_payout_rate']) ?>"
        premium_small_payout="<?= html_escape($route_pricing['premium_small_payout_rate']) ?>"
        premium_laptop_payout="<?= html_escape($route_pricing['premium_laptop_payout_rate']) ?>"></span>
</div>
