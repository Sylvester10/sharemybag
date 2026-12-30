<!DOCTYPE html>
<html lang="en">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<!-- No Javascript -->
	<?php echo check_javascript_enabled(); ?>

	<link rel="icon" href="<?php echo business_favicon; ?>" type="image/png" />

	<title><?php echo $title; ?> | <?php echo $inner_page_title; ?> </title>

	<?php require "application/views/admin/layout/includes/header_assets.php"; ?>

	<style>
		button.disabled {
			cursor: not-allowed;
			opacity: .4;
		}
		.admin-sidebar-count {
			background: #ffc107;
			border-radius: 10px;
			color: #332701;
			display: inline-block;
			font-size: 11px;
			font-weight: 600;
			line-height: 1.4;
			margin-left: 5px;
			min-width: 19px;
			padding: 1px 5px;
			text-align: center;
		}
	</style>

</head>

<body class="nav-md" data-admin-role="<?= html_escape($admin_details->role ?? 'super_admin') ?>">
	<div class="container body">
		<div class="main_container">
			<div class="col-md-3 left_col">
				<div class="left_col scroll-view">
					<div class="navbar nav_title" style="border: 0;">
						<a href="<?php echo base_url(); ?>" class="site_title admin-sidebar-brand" target="_blank" rel="noopener" aria-label="Visit ShareMyBag">
							<img class="admin-sidebar-mark" src="<?php echo base_url('assets/general/logo/icon_logo.svg'); ?>" alt="">
							<img class="admin-sidebar-wordmark" src="<?php echo base_url('assets/general/logo/name_white_logo.svg'); ?>" alt="ShareMyBag">
						</a>
						<button type="button" class="admin-drawer-close" aria-label="Close menu">&times;</button>
					</div>

					<div class="clearfix"></div>

					<?php $role = $admin_details->role ?? 'super_admin'; ?>

					<!-- sidebar menu -->
					<div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
						<div class="menu_section">
							<ul class="nav side-menu">

								<!-- Visit Site — everyone -->
								<li>
									<a href="<?php echo base_url(); ?>" target="_blank">
										<i class="las la-home"></i> Visit Site
									</a>
								</li>

								<!-- Dashboard — everyone -->
								<li>
									<a href="<?php echo base_url('admin'); ?>">
										<i class="las la-tachometer-alt"></i> Dashboard
									</a>
								</li>

								<?php if (in_array($role, ['super_admin'])): ?>
									<!-- Exchange Rate — super_admin only -->
									<li>
										<a><i class="las la-exchange-alt"></i> Exchange Rate <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<li><a href="<?php echo base_url('admin_exchange'); ?>">All Exchange Rates</a></li>
										</ul>
									</li>
								<?php endif; ?>

								<?php if (in_array($role, ['super_admin', 'customer_support'])): ?>
									<?php
									$users_menu_count = $role === 'super_admin' ? $pending_users_count : $new_signups_count;
									$users_menu_count_label = $role === 'super_admin' ? 'pending users' : 'new signups in the last 5 days';
									?>
									<!-- Users — super_admin + customer_support -->
									<li>
										<a><i class="las la-user"></i> Users <?php if ($users_menu_count > 0): ?><span class="admin-sidebar-count" title="<?php echo html_escape($users_menu_count_label); ?>" aria-label="<?php echo $users_menu_count . ' ' . html_escape($users_menu_count_label); ?>"><?php echo $users_menu_count; ?></span><?php endif; ?> <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<li><a href="<?php echo base_url('admin_users'); ?>"> All Users<?php if ($new_signups_count > 0): ?> <span class="admin-sidebar-count" title="New signups in the last 5 days" aria-label="<?php echo $new_signups_count; ?> new signups in the last 5 days"><?php echo $new_signups_count; ?></span><?php endif; ?></a></li>
											<?php if ($role === 'super_admin'): ?>
											<li><a href="<?php echo base_url('admin_users/approved_users'); ?>"> Approved Users</a></li>
											<li><a href="<?php echo base_url('admin_users/pending_users'); ?>"> Pending Users<?php if ($pending_users_count > 0): ?> <span class="admin-sidebar-count" aria-label="<?php echo $pending_users_count; ?> pending users"><?php echo $pending_users_count; ?></span><?php endif; ?></a></li>
											<?php endif; ?>
										</ul>
									</li>
								<?php endif; ?>

								<?php $can_manage_travellers = in_array($role, ['super_admin', 'traveller_support', 'customer_support']); ?>
								<?php $can_manage_shipping = $ci->admin_can_manage_shipping(); ?>
								<?php if ($can_manage_travellers || $can_manage_shipping): ?>
									<!-- Travellers — super_admin + traveller_support + customer_support -->
									<li>
										<a><i class="las la-plane"></i> Travellers <?php if ($can_manage_travellers && $pending_travellers_count > 0): ?><span class="admin-sidebar-count" aria-label="<?php echo $pending_travellers_count; ?> pending travellers"><?php echo $pending_travellers_count; ?></span><?php endif; ?> <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<?php if ($can_manage_travellers): ?><li><a href="<?php echo base_url('admin_travellers'); ?>">Upcoming Travellers</a></li><?php endif; ?>
											<?php if ($can_manage_shipping && $role !== 'customer_support'): ?><li><a href="<?php echo base_url('shipping/arrivals'); ?>">Arrivals</a></li><?php endif; ?>
											<?php if ($can_manage_travellers && $role !== 'customer_support'): ?><li><a href="<?php echo base_url('admin_travellers/approved_travellers'); ?>">All Travellers</a></li><?php endif; ?>
											<?php if ($can_manage_travellers && $role !== 'customer_support'): ?><li><a href="<?php echo base_url('admin_travellers/pending_travellers'); ?>">Pending Travellers<?php if ($pending_travellers_count > 0): ?> <span class="admin-sidebar-count" aria-label="<?php echo $pending_travellers_count; ?> pending travellers"><?php echo $pending_travellers_count; ?></span><?php endif; ?></a></li><?php endif; ?>
										</ul>
									</li>
								<?php endif; ?>

								<?php if (in_array($role, ['super_admin', 'customer_support'])): ?>
									<!-- Bookings — super_admin + customer_support -->
									<li>
							<a><i class="las la-book"></i> Bookings <?php if ($new_completed_bookings_count > 0): ?><span class="admin-sidebar-count" aria-label="<?php echo $new_completed_bookings_count; ?> new completed bookings"><?php echo $new_completed_bookings_count; ?></span><?php endif; ?> <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<li><a href="<?php echo base_url('admin_bookings'); ?>">All Bookings</a></li>
								<li><a href="<?php echo base_url('admin_bookings/completed_bookings'); ?>">Completed Bookings<?php if ($new_completed_bookings_count > 0): ?> <span class="admin-sidebar-count" aria-label="<?php echo $new_completed_bookings_count; ?> new completed bookings"><?php echo $new_completed_bookings_count; ?></span><?php endif; ?></a></li>
											<li><a href="<?php echo base_url('admin_bookings/canceled_bookings'); ?>">Canceled Bookings</a></li>
										</ul>
									</li>
								<?php endif; ?>

								<?php if ($ci->admin_can_manage_shipping()): ?>
									<li>
										<a href="<?php echo base_url('shipping'); ?>">
											<i class="las la-truck"></i> Shipping
										</a>
									</li>
								<?php endif; ?>

								<?php if ($role === 'super_admin'): ?>
									<!-- Finances — super_admin only -->
									<li>
										<a><i class="las la-coins"></i> Finances <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<li><a href="<?php echo base_url('admin_finances'); ?>">UK / Nigeria</a></li>
											<li><a href="<?php echo base_url('admin_finances/cad_finances'); ?>">Canada</a></li>
										</ul>
									</li>

									<li>
										<a href="<?php echo base_url('admin_pricing'); ?>">
											<i class="las la-tags"></i> Pricing
										</a>
									</li>



									<!-- Admin Accounts — super_admin only -->
									<li>
										<a><i class="las la-user-shield"></i> Admins <span class="las la-angle-down"></span></a>
										<ul class="nav child_menu">
											<li><a href="<?php echo base_url('all_admins'); ?>">All Admin Accounts</a></li>
											<li><a href="<?php echo base_url('add-admin'); ?>">Add New Admin</a></li>
										</ul>
									</li>
								<?php endif; ?>

								<!-- Messages — everyone (if applicable) -->
								<!-- Uncomment if messages section exists:
								<li>
									<a href="<?php echo base_url('message'); ?>">
										<i class="las la-envelope"></i> Messages
									</a>
								</li>
								-->

								<!-- Logout — everyone -->
								<li>
									<a href="<?php echo base_url('admin_logout'); ?>">
										<i class="las la-sign-out-alt"></i> Logout
									</a>
								</li>

							</ul>
						</div>
					</div><!-- /sidebar menu -->
				</div>
			</div>

			<dialog id="admin-drawer" aria-label="Admin navigation"></dialog>

			<!-- top navigation -->
			<div class="top_nav">
				<div class="nav_menu">
					<nav>
						<div class="nav toggle">
							<button type="button" class="admin-drawer-open" aria-controls="admin-drawer" aria-expanded="false">
								<i class="las la-bars" aria-hidden="true"></i><span class="text-bold f-s-22"> MENU</span>
							</button>
							<a id="menu_toggle" title="Toggle Sidebar Menu">
								<i class="las la-bars"></i><span class="text-bold f-s-22"> MENU</span>
							</a>
						</div>

						<ul class="nav navbar-nav navbar-right">
							<li class="">
								<a href="javascript:;" class="user-profile dropdown-toggle"
									data-toggle="dropdown" aria-expanded="false">
									<?php if ($admin_details->photo != NULL): ?>
										<img src="<?php echo base_url('assets/uploads/photos/admins/' . $admin_details->photo_thumb); ?>" alt="...">
									<?php else: ?>
										<img src="<?php echo user_avatar; ?>">
									<?php endif; ?>
									<?php echo $admin_details->name; ?>
									<span class="las la-angle-down"></span>
								</a>
								<ul class="dropdown-menu dropdown-usermenu pull-right">
									<li>
										<a href="<?php echo base_url('admin_logout'); ?>">
											<i class="las la-sign-out-alt pull-right"></i> Log Out
										</a>
									</li>
								</ul>
							</li>
						</ul>
					</nav>
				</div>
			</div><!-- /top navigation -->


			<div class="right_col" role="main">

				<div class="smb-topbar">
					<h3 class="text-bold admin-brand-heading">
						<a href="<?php echo base_url('admin'); ?>" title="Dashboard"><?php echo business_name; ?></a> <span class="smb-brand-sep" aria-hidden="true">&raquo;</span>
						<span class="smb-brand-role"><?php echo html_escape(ucwords(str_replace('_', ' ', $role))); ?></span>
					</h3>
					<div class="smb-dateline">
						<p><?php echo date('l, j F Y'); ?></p>
						<p><span id="current_ime"></span></p>
					</div>
				</div>

				<div class="x_panel<?php echo !empty($smb_plain) ? ' smb-page' : ''; ?>">
					<?php if (empty($smb_plain)): ?>
					<div class="x_title">
						<h2 class="page_title"><?php echo $inner_page_title; ?></h2>
						<div class="clearfix"></div>
					</div>
					<?php endif; ?>
					<div class="x_content">
						<!-- page content -->

						<?php echo flash_message_success('status_msg'); ?>
						<?php echo flash_message_danger('status_msg_error'); ?>
						<?php echo custom_validation_errors(); ?>
