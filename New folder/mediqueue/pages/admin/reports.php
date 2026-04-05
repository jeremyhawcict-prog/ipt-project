<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

$pageTitle = 'Reports & Analytics';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-wrapper">
	<aside class="sidebar" id="admin-sidebar">
		<div class="sidebar-header">
			<h4>Admin Panel</h4>
		</div>
		<ul class="sidebar-nav">
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/users.php"><i class="fa-solid fa-users"></i> Users</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/appointments.php"><i class="fa-solid fa-calendar-check"></i> Appointments</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/doctors.php"><i class="fa-solid fa-user-doctor"></i> Doctors</a></li>
			<li class="sidebar-item active"><a href="<?php echo BASE_URL; ?>pages/admin/reports.php"><i class="fa-solid fa-chart-column"></i> Reports</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/audit-logs.php"><i class="fa-solid fa-clipboard-list"></i> Audit Logs</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>pages/admin/settings.php"><i class="fa-solid fa-gear"></i> Settings</a></li>
			<li class="sidebar-item"><a href="<?php echo BASE_URL; ?>api/auth/logout.php" class="text-danger"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a></li>
		</ul>
	</aside>

	<button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle Sidebar"><i class="fa-solid fa-bars"></i></button>
	<div class="sidebar-overlay" id="sidebar-overlay"></div>

	<main class="dashboard-main fade-in-up">
		<nav class="breadcrumb">
			<a href="<?php echo BASE_URL; ?>pages/admin/dashboard.php">Dashboard</a>
			<span class="breadcrumb-sep">/</span>
			<span class="breadcrumb-current">Reports</span>
		</nav>

		<div class="d-flex justify-content-between align-items-center mb-4">
			<div>
				<h1 class="m-0">Appointment Summary Report</h1>
				<p class="text-muted m-0">Generate and review appointment trends for any date range.</p>
			</div>
			<button class="btn btn-outline" id="btn-export-csv"><i class="fa-solid fa-file-csv"></i> Export CSV</button>
		</div>

		<div class="card mb-4">
			<div class="card-body d-flex align-items-end gap-3" style="flex-wrap:wrap;">
				<div class="form-group" style="min-width:220px;">
					<label class="form-label">From</label>
					<input type="date" id="report-from" class="form-control">
				</div>
				<div class="form-group" style="min-width:220px;">
					<label class="form-label">To</label>
					<input type="date" id="report-to" class="form-control">
				</div>
				<button class="btn btn-primary" id="btn-generate"><i class="fa-solid fa-play"></i> Generate Report</button>
			</div>
		</div>

		<div class="grid-4 gap-3 mb-4">
			<div class="stat-card"><div class="stat-title">Total</div><div class="stat-value" id="sum-total">0</div></div>
			<div class="stat-card"><div class="stat-title">Pending</div><div class="stat-value" id="sum-pending">0</div></div>
			<div class="stat-card"><div class="stat-title">Confirmed</div><div class="stat-value" id="sum-confirmed">0</div></div>
			<div class="stat-card"><div class="stat-title">Completed</div><div class="stat-value" id="sum-completed">0</div></div>
		</div>

		<div class="card mb-4">
			<div class="card-header"><h3 class="m-0">Appointments Trend</h3></div>
			<div class="card-body" style="height:340px;">
				<canvas id="summary-chart"></canvas>
			</div>
		</div>

		<div class="card">
			<div class="card-header"><h3 class="m-0">Daily Breakdown</h3></div>
			<div class="card-body table-responsive">
				<table class="table table-striped table-hover" id="summary-table">
					<thead>
						<tr>
							<th>Date</th>
							<th>Total</th>
							<th>Pending</th>
							<th>Confirmed</th>
							<th>Completed</th>
							<th>Cancelled</th>
						</tr>
					</thead>
					<tbody></tbody>
				</table>
			</div>
		</div>
	</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
	const BASE = '<?php echo BASE_URL; ?>';
	let summaryChart = null;

	document.getElementById('sidebar-toggle').addEventListener('click', () => {
		document.getElementById('admin-sidebar').classList.toggle('sidebar--open');
		document.getElementById('sidebar-overlay').classList.toggle('active');
	});

	const today = new Date();
	const past = new Date();
	past.setDate(today.getDate() - 30);

	document.getElementById('report-to').value = today.toISOString().split('T')[0];
	document.getElementById('report-from').value = past.toISOString().split('T')[0];

	function loadReport() {
		const from = document.getElementById('report-from').value;
		const to = document.getElementById('report-to').value;

		const btn = document.getElementById('btn-generate');
		utils.btnLoading(btn, true);

		utils.apiGet(`${BASE}api/reports/summary.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`, function(err, res) {
			utils.btnLoading(btn, false);

			if (err || !res.success) {
				utils.showAlert(res ? res.message : 'Failed to generate report.', 'danger');
				return;
			}

			const totals = res.data.totals;
			document.getElementById('sum-total').textContent = totals.total;
			document.getElementById('sum-pending').textContent = totals.pending;
			document.getElementById('sum-confirmed').textContent = totals.confirmed;
			document.getElementById('sum-completed').textContent = totals.completed;

			const tbody = document.querySelector('#summary-table tbody');
			tbody.innerHTML = '';

			if (!res.data.daily.length) {
				tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No data for the selected range.</td></tr>';
			} else {
				res.data.daily.forEach(function(row) {
					const tr = document.createElement('tr');
					tr.innerHTML = `
						<td>${utils.formatDate(row.date)}</td>
						<td>${row.total}</td>
						<td>${row.pending}</td>
						<td>${row.confirmed}</td>
						<td>${row.completed}</td>
						<td>${row.cancelled}</td>
					`;
					tbody.appendChild(tr);
				});
			}

			if (summaryChart) {
				summaryChart.destroy();
			}

			summaryChart = new Chart(document.getElementById('summary-chart'), {
				type: 'line',
				data: {
					labels: res.data.chart.labels,
					datasets: [{
						label: 'Appointments',
						data: res.data.chart.data,
						borderColor: '#3D6A8A',
						backgroundColor: 'rgba(13,148,136,0.16)',
						fill: true,
						tension: 0.3
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { display: false }
					}
				}
			});
		});
	}

	document.getElementById('btn-generate').addEventListener('click', loadReport);
	document.getElementById('btn-export-csv').addEventListener('click', function() {
		utils.exportTableToCSV('summary-table', 'appointment-summary.csv');
	});

	loadReport();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
