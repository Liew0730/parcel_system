<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Reports';
$activePage = 'reports';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>Delivery Report</h3>
                <div class="table-toolbar">
                    <input type="date" class="filter-select" id="reportFrom">
                    <input type="date" class="filter-select" id="reportTo">
                    <button class="btn btn-sm btn-primary" onclick="runReport()">Generate</button>
                    <button class="btn btn-sm btn-outline" onclick="window.print()">Print / Export PDF</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Rider</th><th>Total Assigned</th><th>Delivered</th><th>Failed</th><th>In Progress</th></tr>
                        </thead>
                        <tbody id="reportBody">
                            <tr class="empty-row"><td colspan="5">Select a date range and click Generate.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<HTML
<script>
    document.getElementById('reportFrom').value = new Date(Date.now() - 30*86400000).toISOString().slice(0,10);
    document.getElementById('reportTo').value = new Date().toISOString().slice(0,10);

    function runReport() {
        const from = document.getElementById('reportFrom').value;
        const to = document.getElementById('reportTo').value;

        apiRequest(`\${window.APP_BASE_URL}/api/get_reports.php?date_from=\${from}&date_to=\${to}`).then((res) => {
            if (!res.success) return showToast(res.message, 'error');
            const tbody = document.getElementById('reportBody');

            if (res.data.rider_summary.length === 0) {
                tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No data for this range.</td></tr>';
                return;
            }

            tbody.innerHTML = res.data.rider_summary.map(r => `
                <tr>
                    <td>\${r.full_name}</td>
                    <td>\${r.total_assigned || 0}</td>
                    <td>\${r.delivered || 0}</td>
                    <td>\${r.failed || 0}</td>
                    <td>\${r.in_progress || 0}</td>
                </tr>
            `).join('');
        });
    }

    runReport();
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
