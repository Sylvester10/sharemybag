<ol class="parcel-progress" aria-label="Parcel progress">
    <?php foreach (sender_steps() as $index => $step): ?>
        <li class="<?= $index < $stage || $stage === 5 ? 'done' : ($index === $stage ? 'now' : '') ?>" <?= $index === $stage ? 'aria-current="step"' : '' ?>><?= html_escape($step) ?></li>
    <?php endforeach; ?>
</ol>
