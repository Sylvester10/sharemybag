<?php
// views/admin/admins/all_admins.php

$role_labels = [
    'super_admin'       => ['Super Admin', 'smb-pill-info'],
    'customer_support'  => ['Customer Support', 'smb-pill-mute'],
    'traveller_support' => ['Traveller Support', 'smb-pill-mute'],
];
$current_email = $this->session->admin_email;
?>

<div id="admins-table_filters" hidden>
    <label class="smb-filter">
        <span class="sr-only">Role</span>
        <select id="admins_role_filter" class="smb-select">
            <option value="">All roles</option>
            <?php foreach ($role_labels as $role_label): ?>
                <option value="<?php echo html_escape($role_label[0]); ?>"><?php echo html_escape($role_label[0]); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</div>
<div id="admins-table_actions" hidden>
    <a href="<?php echo site_url('add-admin'); ?>" class="btn btn-primary smb-dark"><i class="las la-plus" aria-hidden="true"></i> Add admin</a>
</div>

<div class="smb-card">
    <table class="table smb-table" id="admins-table" style="width:100%">
        <thead>
            <tr>
                <th>Admin</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Shipping access</th>
                <th>Added</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admins as $a): ?>
                <?php
                $name = trim((string) $a->name);
                $parts = preg_split('/\s+/', $name);
                $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
                $role = $role_labels[$a->role] ?? [ucwords(str_replace('_', ' ', (string) $a->role)), 'smb-pill-mute'];
                ?>
                <tr>
                    <td data-order="<?php echo html_escape($name); ?>">
                        <span class="smb-idc">
                            <span class="smb-av" aria-hidden="true"><?php echo html_escape($initials); ?></span>
                            <span class="smb-who"><b><?php echo html_escape($name); ?></b></span>
                        </span>
                    </td>
                    <td><?php echo html_escape($a->email); ?></td>
                    <td><?php echo html_escape($a->phone ?: '—'); ?></td>
                    <td><span class="smb-pill <?php echo $role[1]; ?>"><?php echo html_escape($role[0]); ?></span></td>
                    <td>
                        <?php if (admin_shipping_access_allowed($a)): ?>
                            <span class="smb-pill smb-pill-ok">Yes</span>
                        <?php else: ?>
                            <span class="smb-no">No</span>
                        <?php endif; ?>
                    </td>
                    <td data-order="<?php echo isset($a->date_added) ? html_escape($a->date_added) : ''; ?>"><?php echo isset($a->date_added) ? date('j M Y', strtotime($a->date_added)) : '—'; ?></td>
                    <td>
                        <div class="smb-acts">
                            <a href="<?php echo site_url('edit-admin/' . $a->id); ?>" class="btn btn-default btn-sm"><i class="las la-pen" aria-hidden="true"></i> Edit</a>
                            <?php if ($a->email !== $current_email): ?>
                                <a href="<?php echo site_url('delete-admin/' . $a->id); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this admin account? This cannot be undone.');"><i class="las la-trash" aria-hidden="true"></i> Delete</a>
                            <?php else: ?>
                                <span class="smb-muted">(You)</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
