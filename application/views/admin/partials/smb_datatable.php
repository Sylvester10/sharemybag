<?php
/**
 * Card-style DataTable shell (redesigned admin tables).
 *
 * $table_id   string  table element id (the JS initialises it by this id)
 * $columns    array   [['label' => 'Total', 'num' => true], ...]
 * $groups     array   optional group header row: [['label' => '', 'span' => 3], ...]
 * $filters    array   optional [['id' => 'month_filter_gbp', 'label' => 'Month', 'options' => [...]], ...]
 * $actions    string  optional toolbar HTML (e.g. a "New exchange rate" button)
 * $pin_first  bool    keep the first column in view while scrolling sideways
 * $table_attrs string optional extra attributes for the <table> (e.g. data-user-id="5")
 * $csrf_hash  string
 */
$groups = $groups ?? array();
$filters = $filters ?? array();
$table_class = 'table smb-table' . (!empty($pin_first) ? ' smb-pin-first' : '');
?>
<input type="hidden" id="csrf_hash" value="<?php echo html_escape($csrf_hash); ?>" />
<div class="smb-card smb-booting">
    <?php if (!empty($filters)): ?>
        <div id="<?php echo html_escape($table_id); ?>_filters" hidden>
            <?php foreach ($filters as $filter): ?>
                <label class="smb-filter">
                    <span class="sr-only"><?php echo html_escape($filter['label'] ?? 'Filter'); ?></span>
                    <select id="<?php echo html_escape($filter['id']); ?>" class="smb-select">
                        <?php foreach ($filter['options'] as $value => $text): ?>
                            <option value="<?php echo html_escape($value); ?>"><?php echo html_escape($text); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($actions)): ?>
        <div id="<?php echo html_escape($table_id); ?>_actions" hidden><?php echo $actions; ?></div>
    <?php endif; ?>
    <table id="<?php echo html_escape($table_id); ?>" class="<?php echo $table_class; ?>" style="width:100%"<?php echo !empty($table_attrs) ? ' ' . $table_attrs : ''; ?>>
        <thead>
            <?php if (!empty($groups)): ?>
                <tr>
                    <?php foreach ($groups as $group): ?>
                        <th colspan="<?php echo (int) $group['span']; ?>" class="<?php echo $group['label'] === '' ? 'smb-group-blank' : 'smb-group'; ?>"><?php echo html_escape($group['label']); ?></th>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
            <tr>
                <?php foreach ($columns as $column): ?>
                    <th<?php echo !empty($column['num']) ? ' class="smb-num"' : ''; ?>><?php if (!empty($column['select_all'])): ?><input class="select_all" type="checkbox" aria-label="Select all rows on this page"><?php else: ?><?php echo html_escape($column['label']); ?><?php endif; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
