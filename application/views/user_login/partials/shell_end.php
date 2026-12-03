<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
                <p class="auth-copyright">Copyright &copy; <?= date('Y') ?> <a href="<?= base_url() ?>"><?= html_escape(business_name) ?></a>.<br>All Rights Reserved.</p>
            </div>
        </main>
    </div>
    <script>
        var base_url = <?= json_encode(base_url(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        document.addEventListener('DOMContentLoaded', function () {
            const preloader = document.getElementById('preloader');
            window.setTimeout(function () { preloader.setAttribute('data-loaded', ''); }, 100);
        }, { once: true });
    </script>
    <?php $this->load->view('partials/csrf_bootstrap'); ?>
    <script src="<?= base_url('assets/login/js/vendors/jquery-3.6.0.min.js') ?>"></script>
    <?php if (!empty($phone_input)): ?>
        <script src="<?= base_url('assets/general/js/phone_input.js') ?>?v=<?= filemtime(FCPATH . 'assets/general/js/phone_input.js') ?>"></script>
    <?php endif; ?>
    <?php foreach (['assets/general/js/my_functions.js', 'assets/login/js/login.js', 'assets/website/js/home.js'] as $script): ?>
        <script src="<?= base_url($script) ?>?v=<?= filemtime(FCPATH . $script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
