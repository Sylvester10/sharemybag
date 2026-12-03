<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
        </main>
    </div>
    <script>
        const base_url = <?= json_encode(base_url(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        document.addEventListener('DOMContentLoaded', function () {
            const loader = document.getElementById('preloader');
            window.setTimeout(function () { loader.setAttribute('data-loaded', ''); }, 100);
        }, { once: true });
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const player = document.createElement('script');
            player.type = 'module';
            player.src = 'https://unpkg.com/@lottiefiles/dotlottie-wc@0.9.14/dist/dotlottie-wc.js';
            document.head.appendChild(player);
        }
    </script>
    <?php if ($current_page === 'send'): ?>
        <?php $this->load->view('partials/csrf_bootstrap'); ?>
        <script src="<?= base_url('assets/general/js/jquery-3.7.1.min.js') ?>"></script>
        <script src="<?= base_url('assets/users/js/plugins/toastr-init.js') ?>?v=<?= filemtime(FCPATH . 'assets/users/js/plugins/toastr-init.js') ?>"></script>
        <script src="<?= base_url('assets/users/libs/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
        <script src="<?= base_url('assets/general/js/my_functions.js') ?>?v=<?= filemtime(FCPATH . 'assets/general/js/my_functions.js') ?>"></script>
        <script src="<?= base_url('assets/users/js/search.js') ?>?v=<?= filemtime(FCPATH . 'assets/users/js/search.js') ?>"></script>
    <?php elseif ($current_page === 'checkout'): ?>
        <?php $this->load->view('partials/csrf_bootstrap'); ?>
        <?php foreach ([
            'assets/general/js/jquery-3.7.1.min.js',
            'assets/users/js/plugins/toastr-init.js',
            'assets/users/libs/jquery-steps/build/jquery.steps.min.js',
            'assets/users/libs/jquery-validation/dist/jquery.validate.min.js',
            'assets/users/js/users_custom.js',
            'assets/general/js/my_functions.js',
            'assets/general/js/phone_input.js',
            'assets/users/js/pricing_payout.js',
            'assets/users/js/booking.js',
            'assets/users/js/book-space.js',
        ] as $script): ?>
            <script src="<?= base_url($script) ?>?v=<?= filemtime(FCPATH . $script) ?>"></script>
        <?php endforeach; ?>
    <?php elseif ($current_page === 'bookings'): ?>
        <?php $this->load->view('partials/csrf_bootstrap'); ?>
        <?php foreach ([
            'assets/general/js/jquery-3.7.1.min.js',
            'assets/users/js/plugins/toastr-init.js',
            'assets/general/js/my_functions.js',
            'assets/users/js/booking-recovery.js',
            'assets/users/js/booking-history.js',
        ] as $script): ?>
            <script src="<?= base_url($script) ?>?v=<?= filemtime(FCPATH . $script) ?>"></script>
        <?php endforeach; ?>
    <?php elseif ($current_page === 'profile'): ?>
        <?php $this->load->view('partials/csrf_bootstrap'); ?>
        <?php foreach ([
            'assets/general/js/jquery-3.7.1.min.js',
            'assets/users/js/plugins/toastr-init.js',
            'assets/general/js/my_functions.js',
            'assets/general/js/phone_input.js',
            'assets/login/js/login.js',
            'assets/users/js/profile_auth.js',
        ] as $script): ?>
            <script src="<?= base_url($script) ?>?v=<?= filemtime(FCPATH . $script) ?>"></script>
        <?php endforeach; ?>
    <?php elseif ($current_page === 'kyc'): ?>
        <?php $this->load->view('partials/csrf_bootstrap'); ?>
        <?php foreach ([
            'assets/general/js/jquery-3.7.1.min.js',
            'assets/users/js/plugins/toastr-init.js',
            'assets/general/js/my_functions.js',
            'assets/users/js/kyc.js',
        ] as $script): ?>
            <script src="<?= base_url($script) ?>?v=<?= filemtime(FCPATH . $script) ?>"></script>
        <?php endforeach; ?>
    <?php elseif (!empty($sender_toasts)): ?>
        <script src="<?= base_url('assets/general/js/jquery-3.7.1.min.js') ?>"></script>
        <script src="<?= base_url('assets/users/js/plugins/toastr-init.js') ?>?v=<?= filemtime(FCPATH . 'assets/users/js/plugins/toastr-init.js') ?>"></script>
    <?php endif; ?>
    <?php if (!empty($sender_toasts)): ?>
        <script>
            window.addEventListener('load', function () {
                <?= json_encode($sender_toasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.forEach(function (toast) {
                    toastr[toast.type](toast.msg, toast.title, { progressBar: true, timeOut: toast.timeout });
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
