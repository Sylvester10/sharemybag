<?php
defined('BASEPATH') or exit('No direct script access allowed');
$pickup = $party === 'agent';
$id = $pickup ? 'agent' : 'receiver';
$group = $pickup ? 'parcel_status' : 'receiver_status';
$options = $pickup ? ['parcelWithMe' => 'with_me', 'parcelWithSomeone' => 'with_someone']
    : ['receiverIsMe' => 'me', 'receiverIsSomeoneElse' => 'someone_else'];
$fields = [
    ['name', 'Name', 'Full name', 'text', 'name'],
    ['email', 'Email', 'Email', 'email', 'email'],
    ['address', 'Address', $pickup ? 'Address' : 'Delivery address', 'text', 'street-address'],
    ['locality', 'City', 'City', 'text', 'address-level2'],
    ['postcode', 'Postcode', 'Postcode', 'text', 'postal-code'],
];
?>
<h1 tabindex="-1"><?= $pickup ? 'Who has the parcel?' : 'Who receives it?' ?></h1>
<?php if ($pickup): ?><p class="book-pickup-note">This person hands it to the traveller.</p><?php endif; ?>
<div class="sender-card book-card">
<div class="booking-choice-options" role="group" aria-label="<?= $pickup ? 'Parcel holder' : 'Parcel recipient' ?>">
    <?php foreach ($options as $choice_id => $value): ?>
        <input class="booking-choice-input" type="radio" name="<?= $group ?>" id="<?= $choice_id ?>" value="<?= $value ?>" <?= $choice_id === array_key_last($options) ? 'checked' : '' ?>>
        <label class="booking-choice-card" for="<?= $choice_id ?>"><?= $choice_id === array_key_first($options) ? 'Me' : 'Someone else' ?></label>
    <?php endforeach; ?>
</div>
<div class="book-party-fields">
    <?php foreach ($fields as [$name, $suffix, $label, $type, $autocomplete]): ?>
        <div class="book-field book-field-<?= $name ?>">
            <label for="<?= $id . $suffix ?>"><?= $label ?><?php if ($name === 'postcode'): ?> <span class="book-meta">optional</span><?php endif; ?></label>
            <input name="<?= $party . '_' . $name ?>" id="<?= $id . $suffix ?>" type="<?= $type ?>"
                class="form-control<?= $name !== 'postcode' ? ' required' : '' ?>" autocomplete="section-<?= $id ?> <?= $autocomplete ?>"
                <?= !$pickup && $name === 'address' ? 'aria-describedby="book-delivery-note"' : '' ?>>
            <?php if (!$pickup && $name === 'address'): ?><small id="book-delivery-note">Can’t be changed after payment.</small><?php endif; ?>
        </div>
        <?php if ($name === 'email'): ?>
            <?php $this->load->view('partials/phone_input', [
                'wrapper_class' => 'book-field book-field-phone', 'field_name' => $party . '_phone',
                'country_code_name' => $party . '_country_code', 'country_code_id' => $id . 'CountryCode',
                'input_id' => $id . 'Phone', 'country_code' => set_value($party . '_country_code', '+44'),
                'local_number' => set_value($party . '_phone'), 'label' => 'Phone', 'required' => true,
                'show_required_marker' => false, 'input_class' => 'required form-control smb-phone-input__number',
            ]); ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
</div>
