<?php
defined('BASEPATH') or exit('No direct script access allowed');
$illustrations = [
    'address' => ['928aeecd-c6ec-44a1-b854-7aba3d17bbf7/YlYwMN8c8B', 'map-pin'],
    'identity' => ['b3d01a07-111f-4c8b-984f-effae09ea9da/mdwRLRcbfu', 'id'],
    'review' => ['6bf620d7-b72a-4a2c-876f-2e8a025a53f1/SzcSAio8JH', 'clock'],
    'confirmed' => ['3f6b6bf3-6917-4f30-b234-da901f7c8f40/yFd7ZAKz3H', 'circle-check'],
    'empty' => ['764ac1e3-50ac-465b-89a9-8259af46e54b/Qx6tMx1p9G', 'plane-off'],
];
[$asset, $icon] = $illustrations[$illustration];
?>
<div class="sender-illustration sender-illustration-<?= $illustration ?>" aria-hidden="true">
    <i class="ti ti-<?= $icon ?>"></i>
    <dotlottie-wc src="https://lottie.host/<?= $asset ?>.lottie" autoplay<?= $illustration !== 'confirmed' ? ' loop' : '' ?>></dotlottie-wc>
</div>
