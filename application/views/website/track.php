<main class="smb-traveller-page smb-tracking container">
    <div class="section-title smb-tracking-heading">
        <div>
            <h1>Track my parcel</h1>
            <p>Find your booking reference in your confirmation email or Booking History.</p>
        </div>
        <svg viewBox="0 0 210 120" fill="none" aria-hidden="true"><ellipse cx="117" cy="107" rx="76" ry="6" fill="#ebe9e4"/><path d="M8 89Q87 94 57 54T27 54Q35 78 112 26" stroke="#d86829" stroke-dasharray="4 5" stroke-width="2"/><path d="M76 37l53-22 53 22v51l-53 21-53-21Z" fill="#ffb27c"/><path d="M76 37l53 21v51L76 88Z" fill="#ff863b"/><path d="M129 58l53-21v51l-53 21Z" fill="#e65d12"/><path d="M96 29l53 21v21l13-5V45l-53-21Z" fill="#fff1d8"/><path d="M85 66l25 10v13L85 79Z" fill="white"/><circle cx="179" cy="29" r="23" fill="#191919"/><path d="M169 29l7 7 13-14" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <section class="smb-public-card">
        <?= form_open('track', ['id' => 'parcel-lookup']) ?>
            <div class="smb-standard-field">
                <input id="reference" name="reference" aria-label="Booking reference" value="<?= html_escape($reference) ?>" placeholder="Enter your booking reference" autocomplete="off" autocapitalize="characters" maxlength="24" required>
            </div>
            <button class="smb-traveller-button" type="submit" aria-controls="tracking-result">
                <span>Track item <i class="las la-arrow-right" aria-hidden="true"></i></span>
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            </button>
        <?= form_close() ?>
    </section>
    <div id="tracking-result" aria-live="polite" aria-atomic="true">
        <?php require __DIR__ . '/tracking_result.php'; ?>
    </div>
</main>
<script defer src="<?= base_url('assets/website/js/parcel-lookup.js') ?>?v=<?= filemtime(FCPATH . 'assets/website/js/parcel-lookup.js') ?>"></script>
