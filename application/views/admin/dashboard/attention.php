<section class="panel panel-default admin-dashboard-panel">
    <div class="panel-heading admin-dashboard-heading"><h4><i class="las la-bell" aria-hidden="true"></i> Needs Attention</h4></div>
    <div class="admin-attention-list">
        <?php foreach ($overview['attention'] as $item):
            $icon = strpos($item['url'], 'shipping') === 0 ? 'la-box' : (strpos($item['url'], 'admin_travellers') === 0 ? 'la-plane' : 'la-user'); ?>
        <a class="admin-attention-item" href="<?= base_url($item['url']) ?>" aria-label="<?= html_escape('View ' . $item['label']) ?>">
            <span class="smb-attn-ic"><i class="las <?= $icon ?>" aria-hidden="true"></i></span>
            <span><?= html_escape($item['label']) ?></span>
            <strong><?= number_format($item['count']) ?></strong>
            <i class="las la-angle-right smb-attn-go" aria-hidden="true"></i>
        </a>
        <?php endforeach; ?>
        <?php if (empty($overview['attention'])): ?><div class="admin-dashboard-empty"><i class="las la-check-circle f-s-30" aria-hidden="true"></i><span>Nothing to show</span></div><?php endif; ?>
    </div>
</section>
