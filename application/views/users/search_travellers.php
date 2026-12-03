<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if ($account_on_hold): ?>
    <?php $this->load->view('users/partials/sender_hold', ['support_url' => $support_url]); ?>
<?php else: ?>
    <section class="sender-banner sender-search" aria-labelledby="sender-search-title" data-destination="<?= html_escape($selected_route['to'] ?? '') ?>">
        <?php foreach (['United Kingdom', 'Canada', 'Nigeria'] as $landmark): ?>
            <?php $this->load->view('users/partials/sender_landmark', ['country' => $landmark, 'key' => true]); ?>
        <?php endforeach; ?>
        <h1 id="sender-search-title">Send a parcel</h1>
        <?= form_open('user_bookings/search', ['id' => 'search_form', 'data-search-prefilled' => $selected_route ? 'true' : 'false']) ?>
            <div class="sender-route-fields">
                <div class="sender-route-field">
                    <label class="visually-hidden" for="select_location">From</label>
                    <i class="cf-16" data-route-flag="select_location" aria-hidden="true" hidden></i>
                    <select class="form-select" name="location" id="select_location" required>
                        <option value="">From</option>
                        <?php foreach (countries() as $country): ?>
                            <option value="<?= html_escape($country) ?>" <?= ($selected_route['from'] ?? '') === $country ? 'selected' : '' ?>><?= html_escape($country) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="sender-swap" type="button" data-swap-route aria-label="Swap origin and destination" title="Swap">
                    <span class="sender-swap-track" aria-hidden="true"><i class="ti ti-plane sender-swap-plane"></i></span>
                    <i class="ti ti-arrows-exchange sender-swap-icon" aria-hidden="true"></i>
                </button>
                <div class="sender-route-field">
                    <label class="visually-hidden" for="select_destination">To</label>
                    <i class="cf-16" data-route-flag="select_destination" aria-hidden="true" hidden></i>
                    <select class="form-select" name="destination" id="select_destination" required>
                        <option value="">To</option>
                        <?php foreach (countries() as $country): ?>
                            <option value="<?= html_escape($country) ?>" <?= ($selected_route['to'] ?? '') === $country ? 'selected' : '' ?>><?= html_escape($country) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="sender-button traveller-search-submit" type="submit">
                    <span data-search-label>Search</span>
                </button>
            </div>
        <?= form_close() ?>
    </section>


    <p class="sender-notice d-none" id="sender-search-error" role="alert"></p>
    <span class="visually-hidden" id="sender-search-status" role="status"></span>
    <div class="sender-card sender-stage" data-search-stage>
        <section class="sender-stage-start" data-search-recent aria-labelledby="sender-recent-title">
            <?php if ($recent_routes): ?>
                <h2 id="sender-recent-title">Recent routes</h2>
                <?php $this->load->view('users/partials/sender_route_chips', ['routes' => $recent_routes]); ?>
            <?php else: ?>
                <i class="ti ti-route sender-stage-icon" aria-hidden="true"></i>
                <h2 id="sender-recent-title">Choose a route to see travellers</h2>
            <?php endif; ?>
        </section>
        <div class="traveller-search-loading d-none" id="search-spinner" role="status" aria-live="polite">
            <svg class="traveller-book" viewBox="0 0 96 80" width="96" height="80" aria-hidden="true" focusable="false">
                <path class="traveller-book-cover" d="M7 27Q28 22 48 32Q68 22 89 27V69Q68 65 48 73Q28 65 7 69Z" />
                <path class="traveller-book-paper" d="M11 23Q31 18 48 30V67Q30 57 11 63Z" />
                <path class="traveller-book-paper" d="M48 30Q65 18 85 23V63Q66 57 48 67Z" />
                <path class="traveller-book-spine" d="M48 30V69" />
                <g class="traveller-book-page traveller-book-page--back">
                    <path d="M48 29Q63 15 82 19V58Q63 55 48 67Z" />
                </g>
                <g class="traveller-book-page traveller-book-page--front">
                    <path d="M48 29Q56 9 72 6V44Q57 49 48 67Z" />
                </g>
            </svg>
            <p>Searching for travellers…</p>
            <span class="sender-search-progress" aria-hidden="true"></span>
        </div>
        <div class="search-results-card d-none">
            <div id="search-results"></div>
        </div>
    </div>
    <template id="sender-search-empty">
        <div class="sender-search-empty">
            <?php $this->load->view('users/partials/sender_illustration', ['illustration' => 'empty']); ?>
            <div><h2>No travellers on this route yet</h2><p>Try another route, or check again later.</p></div>
        </div>
    </template>

    <?php
    $profile_gap = sender_profile_gap($user_details) ?? ['title' => 'Add your address first', 'copy' => 'Add your address to book a traveller.', 'action' => 'Add address', 'path' => 'profile'];
    $gates = [
        ['id' => 'goToProfile', 'title' => $profile_gap['title'], 'copy' => $profile_gap['copy'],
            'illustration' => 'address', 'action' => $profile_gap['action'], 'path' => $profile_gap['path']],
        ['id' => 'verifyID', 'title' => 'Verify your ID to book', 'copy' => 'We check every sender before they book a traveller. You’ll only do this once.',
            'illustration' => 'identity', 'action' => 'Verify ID', 'path' => 'kyc'],
        ['id' => 'verifyPending', 'title' => 'Your ID is in review', 'copy' => 'You can book this route once your ID is approved.',
            'illustration' => 'review', 'action' => '', 'path' => ''],
    ];
    ?>
    <?php foreach ($gates as $gate): ?>
        <div class="modal fade sender-gate" id="<?= $gate['id'] ?>" tabindex="-1" aria-labelledby="<?= $gate['id'] ?>Title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body">
                        <span class="sender-sheet-handle" aria-hidden="true"></span>
                        <?php $this->load->view('users/partials/sender_illustration', ['illustration' => $gate['illustration']]); ?>
                        <div class="sender-gate-description">
                            <h2 id="<?= $gate['id'] ?>Title"><?= $gate['title'] ?></h2>
                            <p><?= $gate['copy'] ?></p>
                        </div>
                        <div class="sender-gate-actions">
                            <?php if ($gate['path']): ?><a class="sender-button" href="<?= base_url($gate['path']) ?>"><?= $gate['action'] ?></a><?php endif; ?>
                            <button type="button" class="sender-button sender-button-secondary" data-bs-dismiss="modal"><?= $gate['path'] ? 'Not now' : 'Close' ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
