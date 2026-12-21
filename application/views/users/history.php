<?php
defined('BASEPATH') or exit('No direct script access allowed');
$tabs = ['active' => 'Active', 'past' => 'Past', 'all' => 'All'];
$steps = ['Paid', 'Drop off', 'In transit', 'Delivered'];
$route_label = static function ($row) {
    if ($row['from'] === '' || $row['to'] === '') {
        return html_escape($row['route']);
    }
    $flag = static function ($country) {
        $code = country_to_code($country);
        return $code !== 'unknown' ? ' <i class="cf-16 cf-' . html_escape($code) . '" aria-hidden="true"></i>' : '';
    };
    return '<span class="bk-country">' . html_escape($row['from']) . $flag($row['from']) . '</span> <span class="bk-arrow">→</span> <span class="bk-country">' . html_escape($row['to']) . $flag($row['to']) . '</span>';
};
?>
<div class="bk" id="booking-history" data-bookings data-filter="<?= html_escape($filter) ?>" data-open="<?= (int) $open_id ?>">
    <header class="bk-head">
        <h1>Bookings</h1>
        <?php if ($rows): ?>
            <div class="bk-tools">
                <div class="bk-tabs" role="group" aria-label="Show bookings">
                    <?php foreach ($tabs as $key => $label): ?>
                        <a href="<?= base_url('history?filter=' . $key) ?>" data-bookings-tab="<?= $key ?>" <?= $filter === $key ? 'aria-current="true"' : '' ?>>
                            <?= $label ?><?php if ($key !== 'all' && $counts[$key]): ?><span class="bk-count">· <?= (int) $counts[$key] ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <label class="bk-search">
                    <i class="ti ti-search" aria-hidden="true"></i>
                    <span class="visually-hidden">Search bookings</span>
                    <input type="search" placeholder="Search reference, city, name" autocomplete="off" data-bookings-search>
                </label>
            </div>
        <?php endif; ?>
    </header>

    <?php if (!$rows): ?>
        <section class="sender-card bk-empty">
            <div class="sender-illustration bk-empty-art" aria-hidden="true">
                <i class="ti ti-package"></i>
                <dotlottie-wc src="https://lottie.host/764ac1e3-50ac-465b-89a9-8259af46e54b/Qx6tMx1p9G.lottie" autoplay loop></dotlottie-wc>
            </div>
            <h2>No bookings yet</h2>
            <p>Your parcels will show up here.</p>
            <a class="sender-button" href="<?= base_url('user_bookings') ?>"><i class="ti ti-briefcase" aria-hidden="true"></i>Send a parcel</a>
        </section>
    <?php else: ?>
        <section class="sender-card bk-list">
            <div class="bk-row bk-row-head" aria-hidden="true">
                <span>Reference</span><span>Route</span><span>Traveller</span><span>Weight</span><span class="bk-end">Total</span><span class="bk-end">Status</span>
            </div>
            <ul class="bk-rows" role="list">
                <?php foreach ($rows as $row): ?>
                    <li class="bk-row" data-history-row data-booking-id="<?= $row['id'] ?>" data-group="<?= $row['group'] ?>" data-search="<?= html_escape($row['search']) ?>" <?= $filter !== 'all' && $row['group'] !== $filter ? 'hidden' : '' ?>>
                        <span class="bk-ref"><?= html_escape($row['reference']) ?></span>
                        <span class="bk-route">
                            <button type="button" class="bk-open" data-bookings-open aria-haspopup="dialog" aria-controls="bk-detail"><?= $route_label($row) ?></button>
                            <small class="bk-sub"><span class="bk-mobile-meta"><?= html_escape($row['size'] . ' · ' . $row['total'] . ' · ' . $row['reference']) ?></span><span class="bk-desktop-meta"><?= html_escape($row['schedule'] ?: 'Booked ' . $row['booked']) ?></span></small>
                        </span>
                        <span class="bk-traveller"><?= $row['traveller'] !== '' ? html_escape($row['traveller']) : '<span class="bk-muted">—</span>' ?></span>
                        <span class="bk-num"><?= html_escape($row['size']) ?></span>
                        <span class="bk-num bk-end"><?= html_escape($row['total']) ?></span>
                        <span class="bk-status bk-end">
                            <span data-history-status><span class="badge bk-pill bk-pill-<?= $row['tone'] ?>"><?= html_escape($row['status']) ?></span></span>
                            <?php if ($row['recovery']): ?>
                                <span class="bk-recovery" data-booking-recovery data-checkout-token="<?= html_escape($resume_token ?? '') ?>">
                                    <?php if (empty($row['recovery']['review_required'])): ?>
                                        <button type="button" class="sender-button sender-button-small bk-resume" data-booking-resume data-booking-mode="<?= !empty($row['recovery']['checking_payment']) ? 'check' : 'resume' ?>" data-expiry-checking="<?= !empty($row['recovery']['expiry_checking_payment']) ? 'true' : 'false' ?>" data-booking-hash="<?= html_escape($row['hash']) ?>" <?= !empty($row['recovery']['resume_until']) ? 'data-resume-until="' . (int) $row['recovery']['resume_until'] . '"' : '' ?> disabled>
                                            <span data-booking-resume-label><?= !empty($row['recovery']['checking_payment']) ? 'Check payment' : 'Resume booking' ?></span>
                                            <span class="spinner-border spinner-border-sm d-none" data-booking-resume-spinner aria-hidden="true"></span>
                                        </button>
                                    <?php endif; ?>
                                    <small class="bk-recovery-status" data-booking-recovery-status role="status" aria-live="polite"><?= html_escape($row['recovery']['message'] ?? '') ?></small>
                                </span>
                            <?php endif; ?>
                        </span>

                        <template data-bookings-detail>
                            <header class="bk-detail-head">
                                <div>
                                    <h2 id="bk-detail-title"><?= $route_label($row) ?></h2>
                                    <p class="bk-muted"><?= html_escape($row['reference']) ?> · Booked <?= html_escape($row['booked']) ?></p>
                                </div>
                                <button type="button" class="bk-close" data-bookings-close aria-label="Close booking details"><i class="ti ti-x" aria-hidden="true"></i></button>
                            </header>
                            <div class="bk-detail-body">
                                <?php if ($row['paid']): ?>
                                    <ol class="bk-steps" aria-label="Progress">
                                        <?php foreach ($steps as $index => $step): ?>
                                            <li class="<?= $index < $row['stage'] || $row['stage'] === 3 ? 'is-done' : ($index === $row['stage'] ? 'is-now' : '') ?>" <?= $index === $row['stage'] ? 'aria-current="step"' : '' ?>><?= $step ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php elseif ($row['tone'] !== 'red'): ?>
                                    <p class="bk-note"><span class="badge bk-pill bk-pill-<?= $row['tone'] ?>"><?= html_escape($row['status']) ?></span> Traveller details show once payment is complete.</p>
                                <?php endif; ?>

                                <?php if ($row['flight']): ?>
                                    <section class="bk-section">
                                        <h3>Traveller</h3>
                                        <dl class="bk-kv">
                                            <?php foreach ($row['flight'] as $label => [$value, $note]): ?>
                                                <div><dt><?= html_escape($label) ?></dt><dd><?= html_escape($value) ?><?php if ($note !== ''): ?><small><?= html_escape($note) ?></small><?php endif; ?></dd></div>
                                            <?php endforeach; ?>
                                        </dl>
                                    </section>
                                <?php endif; ?>

                                <?php if ($row['dropoffs']): ?>
                                    <section class="bk-section">
                                        <div class="bk-section-head"><h3>Drop off</h3><?php if ($row['due']): ?><span class="badge bk-pill bk-pill-orange">By <?= html_escape($row['due']) ?></span><?php endif; ?></div>
                                        <dl class="bk-kv">
                                            <?php foreach ($row['dropoffs'] as $index => $drop): ?>
                                                <div><dt><?= $index ? 'Second address' : 'First address' ?></dt><dd><?= html_escape($drop['address']) ?><?php if ($drop['date']): ?><small><?= $drop['date']->format('D j M') ?></small><?php endif; ?></dd></div>
                                            <?php endforeach; ?>
                                        </dl>
                                        <ul class="bk-rules" role="list">
                                            <li><i class="ti ti-alert-circle" aria-hidden="true"></i>Missed drop-offs can’t be refunded or moved to another traveller.</li>
                                            <li><i class="ti ti-tag" aria-hidden="true"></i>If you are posting your items, label your parcel like this: name of traveller + SMB[sender’s name].</li>
                                            <li><i class="ti ti-home" aria-hidden="true"></i>Remember to include a return address.</li>
                                            <li><i class="ti ti-truck-delivery" aria-hidden="true"></i>Send us tracking details if you are sending your items via Royal Mail or Evri.</li>
                                        </ul>
                                    </section>
                                <?php endif; ?>

                                <section class="bk-section">
                                    <h3>Parcel</h3>
                                    <dl class="bk-kv">
                                        <?php foreach ($row['items'] as $item): ?>
                                            <div><dt><?= html_escape(implode(' · ', array_filter([$item['name'], $item['category']]))) ?></dt><dd class="bk-num"><?= html_escape($item['size'] . ' · ' . $item['price']) ?></dd></div>
                                        <?php endforeach; ?>
                                        <?php if (!$row['items']): ?><div><dt>Space</dt><dd class="bk-num"><?= html_escape($row['size']) ?></dd></div><?php endif; ?>
                                        <?php if ($row['pickup'] !== ''): ?><div><dt>Pickup</dt><dd><?= html_escape($row['pickup']) ?><?php foreach ($row['pickup_details'] as $detail): ?><small><?= html_escape($detail) ?></small><?php endforeach; ?></dd></div><?php endif; ?>
                                        <?php if ($row['receiver'] !== ''): ?><div><dt>Receiver</dt><dd><?= html_escape($row['receiver']) ?></dd></div><?php endif; ?>
                                    </dl>
                                </section>

                                <section class="bk-section">
                                    <h3>Payment</h3>
                                    <dl class="bk-kv">
                                        <?php foreach ($row['payment'] as $label => $amount): ?>
                                            <div><dt><?= html_escape($label) ?></dt><dd class="bk-num"><?= html_escape($amount) ?></dd></div>
                                        <?php endforeach; ?>
                                        <div class="bk-total"><dt><?= $row['paid'] ? 'Total paid' : 'Total' ?></dt><dd class="bk-num"><?= html_escape($row['total']) ?></dd></div>
                                    </dl>
                                </section>
                            </div>
                            <?php if ($row['invoice'] || $row['help']): ?>
                                <footer class="bk-detail-foot">
                                    <?php if ($row['invoice']): ?><a class="sender-button sender-button-secondary" href="<?= html_escape($row['invoice']) ?>" target="_blank" rel="noopener"><i class="ti ti-file-invoice" aria-hidden="true"></i>Invoice</a><?php endif; ?>
                                    <?php if ($row['help']): ?><a class="sender-button sender-button-chat" href="<?= html_escape($row['help']) ?>" target="_blank" rel="noopener noreferrer"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i>Help with this parcel</a><?php endif; ?>
                                </footer>
                            <?php endif; ?>
                        </template>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="bk-none" data-bookings-none <?= array_filter($rows, static function ($row) use ($filter) { return $filter === 'all' || $row['group'] === $filter; }) ? 'hidden' : '' ?>>
                <span data-bookings-none-text><?= $filter === 'active' ? 'No active bookings.' : 'No past bookings yet.' ?></span>
            </p>
            <nav class="bk-pager" aria-label="Bookings pages" data-bookings-pager hidden>
                <span class="bk-pager-status" data-bookings-page aria-live="polite"></span>
                <button type="button" class="bk-pager-button" data-bookings-prev aria-label="Previous page"><i class="ti ti-chevron-left" aria-hidden="true"></i></button>
                <button type="button" class="bk-pager-button" data-bookings-next aria-label="Next page"><i class="ti ti-chevron-right" aria-hidden="true"></i></button>
            </nav>
        </section>

        <dialog class="bk-detail" id="bk-detail" aria-labelledby="bk-detail-title"></dialog>
    <?php endif; ?>
</div>
