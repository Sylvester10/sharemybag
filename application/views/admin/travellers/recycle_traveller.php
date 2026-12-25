<div class="smb-profile-head">
    <div>
        <a class="btn btn-default smb-back admin-back-btn" data-traveller-back href="<?php echo base_url('admin_travellers/traveller_profile/' . $y->id); ?>"><i class="las la-arrow-left" aria-hidden="true"></i> Back</a>
        <h2>Recycle traveller</h2>
        <div class="smb-profile-sub">Start a new trip for <?php echo html_escape($y->fullname); ?> using their saved details · <?php echo html_escape(implode(' → ', array_filter(array($y->location, $y->destination)))); ?></div>
    </div>
</div>

<?php
echo form_open_multipart('admin_travellers/recycle_traveller_ajax/' . $y->id, 'id="submit_button"', 'target="_blank"'); ?>

<div class="smb-tform smb-tform-split">
<section class="smb-fsec smb-span">
    <header><h3>Itinerary</h3><p>Required for the new trip. JPG or PNG, up to 2MB.</p></header>
    <div class="smb-fgrid">
<div class="smb-full form-group">
            <label class="smb-drop" for="the_image">
                <span class="smb-drop-ic"><i class="las la-upload" aria-hidden="true"></i></span>
                <span class="smb-drop-text"><b>Upload itinerary</b><small data-drop-name>Drag a file here or choose one</small></span>
                <span class="btn btn-default btn-sm smb-drop-btn">Choose file</span>
                <input type="file" name="itinerary_photo" id="the_image" class="smb-drop-input" accept=".jpeg,.jpg,.png" required />
            </label>
        </div>
<div class="smb-full"><?php echo generate_image_preview(); ?></div>
    </div>
</section>
<section class="smb-fsec">
    <header><h3>Personal details</h3></header>
    <div class="smb-fgrid">
<div class="form-group">
            <label class="form-control-label">Full Name * <small>(Surname first)</small></label>
            <input type="text" name="fullname" value="<?php echo set_value('fullname', $y->fullname); ?>" class="form-control" />
            <div class="form-error">
                <?php echo form_error('fullname'); ?>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">Email *</label>
            <input type="email" name="email" class="form-control" value="<?php echo set_value('email', $y->email); ?>" required />
            <div class="form-error">
                <?php echo form_error('email'); ?>
            </div>
        </div>
<div class="form-group">
            <?php $this->load->view('partials/phone_input', array(
                'wrapper_class' => '',
                'field_name' => 'phone',
                'country_code_name' => 'c_code1',
                'country_code_id' => 'travellerCountryCode',
                'input_id' => 'travellerPhone',
                'value' => set_value('phone', $y->phone),
                'label' => 'Phone Number',
                'required' => true,
                'readonly' => true,
            )); ?>
            <div class="form-error">
                <?php echo form_error('c_code1'); ?><?php echo form_error('phone'); ?>
            </div>
        </div>
<div class="form-group">
            <?php $this->load->view('partials/phone_input', array(
                'wrapper_class' => '',
                'field_name' => 'alt_phone',
                'country_code_name' => 'c_code2',
                'country_code_id' => 'travellerAltCountryCode',
                'input_id' => 'travellerAltPhone',
                'value' => set_value('alt_phone', $y->alt_phone),
                'label' => 'Alt Phone Number',
                'readonly' => true,
            )); ?>
            <div class="form-error">
                <?php echo form_error('c_code2'); ?><?php echo form_error('alt_phone'); ?>
            </div>
        </div>
<div class="smb-full form-group">
            <label class="form-control-label">Street Address *</label>
            <input type="text" name="address" value="<?php echo set_value('address', $y->address); ?>" class="form-control" required />
            <div class="form-error">
                <?php echo form_error('address'); ?>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">City of Residence *</label>
            <select class="form-control" name="current_state" required>
                <option selected value="<?php echo $y->current_state; ?>"><?php echo $y->current_state; ?></option>

                <?php
                if ($y->location == 'Nigeria') {
                    $states = ng_cities();
                    foreach ($states as $state) { ?>
                        <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                    <?php }
                } else {
                    $cities = uk_cities();
                    foreach ($cities as $city) { ?>
                        <option value="<?php echo $city; ?>"><?php echo $city; ?></option>
                <?php }
                }
                ?>

            </select>
        </div>
<div class="form-group d-none">
            <label class="form-control-label">Residential Country *</label>
            <input type="text" name="location" id="current_location" value="<?php echo set_value('location', $y->location); ?>" class="form-control" required readonly />
            <div class="form-error">
                <?php echo form_error('location'); ?>
            </div>
        </div>
<div class="form-group d-none">
            <label class="form-control-label">Destination Country *</label>
            <input type="text" name="destination" value="<?php echo set_value('destination', $y->destination); ?>" class="form-control" required readonly />
            <div class="form-error">
                <?php echo form_error('destination'); ?>
            </div>
        </div>
    </div>
</section>
<section class="smb-fsec">
    <header><h3>Travel details</h3></header>
    <div class="smb-fgrid">
<div class="form-group">
            <label class="form-control-label">Bag Space *</label>
            <select class="form-control" name="available_space" required>
                <option selected value="<?php echo $y->available_space; ?>"><?php echo $y->available_space; ?> KG</option>
                <?php
                $available_spaces = kilogram();
                foreach ($available_spaces as $available_space) { ?>
                    <option value="<?php echo $available_space; ?>" <?php echo set_select('available_space', $available_space); ?>>
                        <?php echo $available_space; ?> KG
                    </option>
                <?php } ?>
            </select>
            <div class="form-error">
                <?php echo form_error('available_space'); ?>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">Airline *</label>
            <select class="form-control" name="airline" required>
                <option selected value="<?php echo $y->airline; ?>"><?php echo $y->airline; ?></option>
                <?php
                $airlines = airlines();
                foreach ($airlines as $airline) { ?>
                    <option value="<?php echo $airline; ?>" <?php echo set_select('airline', $airline); ?>><?php echo $airline; ?>
                    </option>
                <?php } ?>
            </select>
            <div class="form-error">
                <?php echo form_error('airline'); ?>
            </div>
        </div>
        <div class="form-group">
            <label class="form-control-label">Direct or Transit *</label>
            <select class="form-control" name="flight_type" required>
                <option value="">Select</option>
                <?php foreach (flight_types() as $type => $label) { ?>
                    <option value="<?php echo $type; ?>" <?php echo set_select('flight_type', $type); ?>><?php echo $label; ?></option>
                <?php } ?>
            </select>
            <div class="form-error"><?php echo form_error('flight_type'); ?></div>
        </div>
            <div class="form-group">
                <input type="hidden" name="in_person_only" value="0">
                <label><input type="checkbox" name="in_person_only" value="1" <?= set_checkbox('in_person_only', '1', false) ?>> Drop off in person only</label>
            </div>
            <div class="form-group">
                <label class="form-control-label">Travel Date *</label>
            <div class="input-group date calendar_date_datepicker">
                <input type="text" class="form-control" name="travel_date" value="<?php echo set_value('travel_date', $y->travel_date); ?>" readonly required />
                <div class="input-group-addon">
                    <i class="las la-calendar"></i>
                </div>
                <div class="form-error">
                    <?php echo form_error('travel_date'); ?>
                </div>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">Arrival Date</label>
            <div class="input-group date calendar_date_datepicker">
                <input type="text" class="form-control" name="arrival_date" value="<?php echo set_value('arrival_date', $y->arrival_date); ?>" readonly required />
                <div class="input-group-addon"> <i class="las la-calendar"></i> </div>
                <div class="form-error">
                    <?php echo form_error('arrival_date'); ?>
                </div>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">Estimated Arrival Time <small>Optional, local time</small></label>
            <input type="time" class="form-control" name="arrival_time" value="<?php echo set_value('arrival_time'); ?>" />
            <div class="form-error"><?php echo form_error('arrival_time'); ?></div>
        </div>
<div class="form-group">
            <label class="form-control-label">Departure Airport*</label>
            <select class="form-control" name="departure_state" required>
                <option selected value="<?php echo $y->departure_state; ?>"><?php echo $y->departure_state; ?></option>

                <?php if ($y->location == 'Nigeria') { ?>

                    <option value="Abuja International Airport">Abuja International Airport</option>
                    <option value="Lagos International Airport">Lagos International Airport</option>

                <?php  } else { ?>

                    <option value="Birmingham Airport">Birmingham Airport</option>
                    <option value="Bristol Airport">Bristol Airport</option>
                    <option value="Cardiff Airport">Cardiff Airport</option>
                    <option value="East Midlands Airport">East Midlands Airport</option>
                    <option value="Liverpool John Lennon Airport">Liverpool John Lennon Airport</option>
                    <option value="London City Airport">London City Airport</option>
                    <option value="London Gatwick Airport">London Gatwick Airport</option>
                    <option value="London Heathrow Airport">London Heathrow Airport</option>
                    <option value="London Luton Airport">London Luton Airport</option>
                    <option value="London Stansted Airport">London Stansted Airport</option>
                    <option value="Manchester Airport">Manchester Airport</option>
                    <option value="Newcastle International Airport">Newcastle International Airport</option>
                    <option value="Southampton Airport">Southampton Airport</option>
                    <option value="Leeds Bradford Airport">Leeds Bradford Airport</option>

                <?php  } ?>

            </select>
        </div>
<?php if ($y->destination == 'Nigeria') { ?>
<div class="form-group">
                <label class="form-control-label">Arrival Airport*</label>
                <select class="form-control" name="arrival_airport">
                    <option selected value="<?php echo $y->arrival_airport; ?>"><?php echo $y->arrival_airport; ?></option>
                    <option value="Abuja International Airport">Abuja International Airport</option>
                    <option value="Lagos International Airport">Lagos International Airport</option>
                </select>
            </div>
<div class="form-group">
                <label class="form-control-label">Final Destination*</label>
                <select class="form-control" name="arrival_state">
                    <option selected value="<?php echo $y->arrival_state; ?>"><?php echo $y->arrival_state; ?></option>
                    <?php
                    $states = ng_cities();
                    foreach ($states as $state) { ?>
                        <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                    <?php } ?>
                </select>
            </div>
<?php } else { ?>
<div class="form-group">
                <label class="form-control-label">Arrival Airport*</label>
                <select class="form-control" name="arrival_airport">
                    <option selected value="<?php echo $y->arrival_airport; ?>"><?php echo $y->arrival_airport; ?></option>
                    <option value="Birmingham Airport">Birmingham Airport</option>
                    <option value="Bristol Airport">Bristol Airport</option>
                    <option value="Cardiff Airport">Cardiff Airport</option>
                    <option value="East Midlands Airport">East Midlands Airport</option>
                    <option value="Liverpool John Lennon Airport">Liverpool John Lennon Airport</option>
                    <option value="London City Airport">London City Airport</option>
                    <option value="London Gatwick Airport">London Gatwick Airport</option>
                    <option value="London Heathrow Airport">London Heathrow Airport</option>
                    <option value="London Luton Airport">London Luton Airport</option>
                    <option value="London Stansted Airport">London Stansted Airport</option>
                    <option value="Manchester Airport">Manchester Airport</option>
                    <option value="Newcastle International Airport">Newcastle International Airport</option>
                    <option value="Southampton Airport">Southampton Airport</option>
                    <option value="Leeds Bradford Airport">Leeds Bradford Airport</option>
                </select>
            </div>
<div class="form-group">
                <label class="form-control-label">Final Destination*</label>
                <select class="form-control" name="arrival_state">
                    <option selected value="<?php echo $y->arrival_state; ?>"><?php echo $y->arrival_state; ?></option>
                    <?php
                    $states = uk_cities();
                    foreach ($states as $state) { ?>
                        <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                    <?php } ?>
                </select>
            </div>
<?php } ?>
<div class="form-group">
            <label class="form-control-label">Final Destination Area <small>Optional</small></label>
            <input type="text" name="destination_area" value="<?php echo set_value('destination_area', isset($y->destination_area) ? $y->destination_area : ''); ?>" class="form-control" maxlength="150" placeholder="e.g. Lekki, Mississauga, Birmingham city centre" />
            <div class="form-error">
                <?php echo form_error('destination_area'); ?>
            </div>
        </div>
    </div>
</section>
<section class="smb-fsec">
    <header><h3>Drop-off</h3><p>Where senders drop parcels with the traveller.</p></header>
    <div class="smb-fgrid">
<div class="form-group">
            <label class="form-control-label"><span>First Drop Off Address *</span><span class="smb-tick"><input type="checkbox" id="populateDropAddress" /> Same as street address</span></label>
            <input type="text" name="drop_address1" value="<?php echo set_value('drop_address1', $y->drop_address1); ?>" class="form-control" />
            <div class="form-error">
                <?php echo form_error('drop_address1'); ?>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">First Drop Off Date (optional)</label>
            <div class="input-group date calendar_date_datepicker" data-date-format="yyyy-mm-dd">
                <input type="text" class="form-control" name="drop_date1" value="<?php echo set_value('drop_date1', $y->drop_date1); ?>" readonly />
                <div class="input-group-addon">
                    <i class="las la-calendar"></i>
                </div>
                <div class="form-error">
                    <?php echo form_error('drop_date1'); ?>
                </div>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label"><span>Last Drop Off Address *</span><span class="smb-tick"><input type="checkbox" id="populateDropAddress2" /> Same as street address</span></label>
            <input type="text" name="drop_address2" value="<?php echo set_value('drop_address2', $y->drop_address2); ?>" class="form-control" />
            <div class="form-error">
                <?php echo form_error('drop_address2'); ?>
            </div>
        </div>
<div class="form-group">
            <label class="form-control-label">Last Drop Off Date *</label>
            <div class="input-group date calendar_date_datepicker" data-date-format="yyyy-mm-dd">
                <input type="text" class="form-control" name="drop_date2" value="<?php echo set_value('drop_date2', $y->drop_date2); ?>" readonly />
                <div class="input-group-addon">
                    <i class="las la-calendar"></i>
                </div>
                <div class="form-error">
                    <?php echo form_error('drop_date2'); ?>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="smb-fsec">
    <header><h3>Other</h3></header>
    <div class="smb-fgrid">
<div class="smb-full form-group">
            <label class="form-control-label">Unwanted Items</label>
            <select multiple class="form-control selectpicker" name="unwanted_items[]">
                <?php
                $selected_items = explode(', ', $y->unwanted_items ?? '');
                $all_items = ['Medication', 'Fish', 'Tobacco', 'Oil', 'Cream', 'Food Items', 'Fresh Items'];
                foreach ($all_items as $item) { ?>
                    <option value="<?php echo $item; ?>" <?php echo in_array($item, $selected_items) ? 'selected' : ''; ?>>
                        <?php echo $item; ?>
                    </option>
                <?php } ?>
            </select>
            <div class="form-error">
                <?php echo form_error('unwanted_items'); ?>
            </div>
        </div>
<div class="smb-full form-group">
            <label class="form-control-label">Additional Information</label>
            <textarea class="form-control t200" name="additional_info" maxlength="100"><?php echo set_value('additional_info', strip_tags($y->additional_info)); ?></textarea>
            <div class="form-error"><?php echo form_error('additional_info'); ?></div>
        </div>
    </div>
</section>
<div class="smb-ffoot">
    <a class="btn btn-default" href="<?php echo base_url('admin_travellers/traveller_profile/' . $y->id); ?>">Cancel</a>
    <button type="submit" id="send_mail_btn" class="btn btn-primary smb-dark">
        <span id="btn_text">Recycle Traveller</span>
        <span id="loading_icon" style="display: none;"><i class="las la-spinner la-spin"></i></span>
    </button>
</div>
</div>

<?php echo form_close(); ?>
