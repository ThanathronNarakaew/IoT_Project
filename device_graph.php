<?php
require 'config.php';

// Get device board_id from URL
$device = $_GET['board_id'] ?? '';

// Get start and end dates from GET (if submitted)
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$data = [];

if ($device) {
    // Only fetch first/last dates from DB if user didn't submit them
    if (!$startDate || !$endDate) {
        $res = $conn->query("
            SELECT MIN(DATE(timestamp)) AS first_date, MAX(DATE(timestamp)) AS last_date 
            FROM sensor_log 
            WHERE device='" . $conn->real_escape_string($device) . "'
        ");
        $row = $res->fetch_assoc();
        if (!$startDate)
            $startDate = $row['first_date'] ?? date('Y-m-d');
        if (!$endDate)
            $endDate = $row['last_date'] ?? date('Y-m-d');
    }

    // Fetch sensor log data
    $sql = "SELECT * FROM sensor_log 
            WHERE device=? AND DATE(timestamp) BETWEEN ? AND ?
            ORDER BY timestamp ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $device, $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>📊 Device Graph - <?= htmlspecialchars($device) ?></title>
    <meta http-equiv="refresh" content="300"> <!-- Auto-refresh every 5 minutes -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">
    <div class="container py-4">
        <h3>📊 Device Graph: <?= htmlspecialchars($device) ?></h3>

        <!-- Date Selector -->
        <form method="get" class="row g-3 mb-4">
            <input type="hidden" name="board_id" value="<?= htmlspecialchars($device) ?>">
            <div class="col-md-4">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>

        <?php if (count($data) > 0): ?>
            <div class="row">
                <div class="col-md-6 mb-4"><canvas id="phChart"></canvas></div>
                <div class="col-md-6 mb-4"><canvas id="tdsChart"></canvas></div>
                <div class="col-md-6 mb-4"><canvas id="turbidityChart"></canvas></div>
                <div class="col-md-6 mb-4"><canvas id="ecChart"></canvas></div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">⚠️ No data found for this device and date range.</div>
        <?php endif; ?>
    </div>

    <script>
        const labels = <?= json_encode(array_column($data, 'timestamp')) ?>;
        const datasets = {
            ph: <?= json_encode(array_column($data, 'ph')) ?>,
            tds: <?= json_encode(array_column($data, 'tds')) ?>,
            turbidity: <?= json_encode(array_column($data, 'turbidity')) ?>,
            ec: <?= json_encode(array_column($data, 'ec')) ?>,
        };

        function makeChart(canvasId, label, data, yLabel) {
            new Chart(document.getElementById(canvasId), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: label,
                        data: data,
                        borderWidth: 2,
                        borderColor: 'blue',
                        backgroundColor: 'rgba(0,123,255,0.2)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: { title: { display: true, text: yLabel } },
                        x: { title: { display: true, text: "Timestamp" } }
                    }
                }
            });
        }

        makeChart("phChart", "pH", datasets.ph, "pH Level");
        makeChart("tdsChart", "TDS (ppm)", datasets.tds, "ppm");
        makeChart("turbidityChart", "Turbidity (NTU)", datasets.turbidity, "NTU");
        makeChart("ecChart", "EC (µS/cm)", datasets.ec, "µS/cm");
    </script>
</body>

</html>