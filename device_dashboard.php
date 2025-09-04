<?php
require 'config.php';

function isDeviceOnline($ip)
{
    $url = "http://$ip/tds";
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}

// Fetch all devices
$devices = [];
$sql = "SELECT * FROM iot_devices ORDER BY id DESC";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $devices[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Device Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            min-height: 100vh;
            overflow-x: hidden;
        }

        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }

        .sidebar a {
            color: #fff;
            padding: 12px 20px;
            display: block;
            text-decoration: none;
        }

        .sidebar a:hover {
            background-color: #343a40;
        }

        .sidebar .active {
            background-color: #0d6efd;
        }

        .content {
            padding: 20px;
        }

        .device-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-bottom: 1px solid #ddd;
        }

        .device-card-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        .sidebar .logout-tab {
            background-color: #dc3545;
        }

        .sidebar .logout-tab:hover {
            background-color: #c82333;
        }
    </style>
</head>
<!-- Google Translate Element -->
<div id="google_translate_element" style="position: fixed; top: 10px; right: 10px; z-index: 1000;"></div>

<script type="text/javascript">
function googleTranslateElementInit() {
  new google.translate.TranslateElement({
    pageLanguage: 'en',        // your default page language
    includedLanguages: 'en,th', // limit to English and Thai
    layout: google.translate.TranslateElement.InlineLayout.SIMPLE
  }, 'google_translate_element');
}
</script>

<script type="text/javascript" 
  src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit">
</script>

<body>
    <div class="row g-0">
        <div class="col-md-3 col-lg-2 sidebar">
            <h4 class="text-white p-3">Admin</h4>
            <a href="admin_dashboard.php">🔊 Dashboard</a>
            <a href="user_dashboard.php">👥 Users</a>
            <a href="device_dashboard.php" class="active">📦 IoT</a>
            <a href="adjustinfo.php">💧 Adjust</a>
            <a href="#">🗺️ Maps</a>

            <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
        </div>

        <div class="col-md-9 col-lg-10 bg-light">
            <div class="content">
                <h3>📦 IoT Devices</h3>
                <input type="text" id="deviceSearch" class="form-control mb-3" placeholder="Search devices...">

                <?php if (count($devices) === 0): ?>
                    <p>No IoT devices found.</p>
                <?php else: ?>
                    <div class="scroll-container" style="max-height: 720px; overflow-y: auto;">
                        <div class="row" id="deviceContainer">
                            <?php foreach ($devices as $device):
                                $device_img = 'uploads/device_placeholder.png';
                                if (!empty($device['image']) && file_exists('uploads/' . $device['image'])) {
                                    $device_img = 'uploads/' . htmlspecialchars($device['image']);
                                }
                                $online = isDeviceOnline($device['ip_address']);
                                ?>
                                <div class="col-md-4 device-card"
                                    data-boardid="<?= strtolower(htmlspecialchars($device['board_id'])) ?>"
                                    data-name="<?= strtolower(htmlspecialchars($device['name'])) ?>"
                                    data-ip="<?= strtolower(htmlspecialchars($device['ip_address'])) ?>">
                                    <div class="card mb-4 shadow-sm">
                                        <img src="<?= $device_img ?>" alt="Device Image" class="device-image" />
                                        <div class="card-body text-center">
                                            <h5 class="card-title">
                                                <?= htmlspecialchars($device['name'] ?: $device['board_id']) ?></h5>
                                            <p class="card-text">Board ID:
                                                <strong><?= htmlspecialchars($device['board_id']) ?></strong></p>
                                            <p class="card-text">
                                                Status: <span class="status-badge badge bg-secondary"
                                                    data-ip="<?= $device['ip_address'] ?>">Checking...</span>
                                            </p>
                                            <div class="device-card-buttons">
                                                <button class="btn btn-sm btn-info btn-adjust" type="button">
                                                    Adjust
                                                </button>
                                                <button class="btn btn-sm btn-warning btn-edit" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#editModal"
                                                    data-id="<?= $device['id'] ?>"
                                                    data-name="<?= htmlspecialchars($device['name']) ?>"
                                                    data-boardid="<?= htmlspecialchars($device['board_id']) ?>"
                                                    data-ip="<?= htmlspecialchars($device['ip_address']) ?>"
                                                    data-image="<?= $device_img ?>">
                                                    Edit
                                                </button>

                                                <button class="btn btn-sm btn-secondary btn-details" type="button"
                                                    data-name="<?= htmlspecialchars($device['name']) ?>"
                                                    data-boardid="<?= htmlspecialchars($device['board_id']) ?>"
                                                    data-ip="<?= htmlspecialchars($device['ip_address']) ?>"
                                                    data-date="<?= htmlspecialchars($device['date_added']) ?>"
                                                    data-image="<?= $device_img ?>" data-bs-toggle="modal"
                                                    data-bs-target="#deviceDetailsModal">
                                                    Details
                                                </button>

                                                <button class="btn btn-sm btn-danger btn-delete" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                    data-device-id="<?= $device['id'] ?>"
                                                    data-device-name="<?= htmlspecialchars($device['name']) ?>">
                                                    Delete
                                                </button>
                                            </div>

                                        </div>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Device Details Modal -->
    <div class="modal fade" id="deviceDetailsModal" tabindex="-1" aria-labelledby="deviceDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deviceDetailsModalLabel">Device Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="detailImage" src="" alt="Device Image" class="img-fluid mb-3"
                        style="max-height: 200px; object-fit: cover; border-radius: 8px;">
                    <p><strong>Name:</strong> <span id="detailName">-</span></p>
                    <p><strong>Board ID:</strong> <span id="detailBoardId">-</span></p>
                    <p><strong>IP Address:</strong> <span id="detailIP">-</span></p>
                    <p><strong>Added At:</strong> <span id="detailDateAdded">-</span></p>
                    <p><strong>Status:</strong> <span id="detailStatus" class="badge bg-secondary">Checking...</span>
                    </p>
                    <hr>
                    <p><strong>pH:</strong> <span id="detailPH">Loading...</span></p>
                    <p><strong>TDS:</strong> <span id="detailTDS">Loading...</span></p>
                    <p><strong>Turbidity:</strong> <span id="detailTurbidity">Loading...</span></p>
                    <p><strong>EC:</strong> <span id="detailEC">Loading...</span></p>
                    <a id="graphPageLink" class="btn btn-primary mt-3 me-2" href="#" target="_blank">View Graph</a>



                </div>
            </div>
        </div>
    </div>


    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="delete_device_admin.php">
                <input type="hidden" name="device_id" id="deleteDeviceId" />
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete <strong id="deleteDeviceName"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="edit_device.php" enctype="multipart/form-data">
                <input type="hidden" name="device_id" id="editDeviceId" />
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editDeviceName" class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" id="editDeviceName" required />
                    </div>
                    <div class="mb-3">
                        <label for="editBoardId" class="form-label">Board ID</label>
                        <input type="text" class="form-control" name="board_id" id="editBoardId" required />
                    </div>
                    <div class="mb-3">
                        <label for="editIpAddress" class="form-label">IP Address</label>
                        <input type="text" class="form-control" name="ip_address" id="editIpAddress" required />
                    </div>

                    <div class="mb-3">
                        <label for="editImage" class="form-label">Change Image</label>
                        <input type="file" class="form-control" name="image" id="editImage" accept="image/*" />
                    </div>
                    <div class="mb-3 text-center">
                        <label class="form-label d-block">Current / New Image Preview</label>
                        <img id="currentImagePreview" src="" class="img-fluid rounded"
                            style="max-height: 200px; object-fit: cover;" />
                    </div>

                    <img id="currentImagePreview" src="" class="img-fluid rounded mt-2" style="max-height: 200px;" />
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ✅ Update status badges in cards
        function updateStatusBadges() {
            document.querySelectorAll(".status-badge").forEach(statusSpan => {
                const ip = statusSpan.getAttribute("data-ip");
                fetch(`http://${ip}/data`)
                    .then(res => res.json())
                    .then(data => {
                        statusSpan.textContent = "Online";
                        statusSpan.className = "status-badge badge bg-success";
                    })
                    .catch(() => {
                        statusSpan.textContent = "Offline";
                        statusSpan.className = "status-badge badge bg-danger";
                    });
            });
        }

        setInterval(updateStatusBadges, 5000);
        window.onload = updateStatusBadges;

        // ✅ Modern modal logic with full sensor data
        let modalInterval = null;

        document.querySelectorAll('.btn-details').forEach(button => {
            button.addEventListener('click', () => {
                const device = {
                    name: button.getAttribute('data-name'),
                    board_id: button.getAttribute('data-boardid'),
                    ip_address: button.getAttribute('data-ip'),
                    added_at: button.getAttribute('data-date'),
                    image: button.getAttribute('data-image')
                };

                document.getElementById('detailName').textContent = device.name || '-';
                document.getElementById('detailBoardId').textContent = device.board_id || '-';
                document.getElementById('detailIP').textContent = device.ip_address || '-';
                document.getElementById('detailDateAdded').textContent = device.added_at || '-';

document.getElementById('graphPageLink').href = 'device_graph.php?board_id=' + encodeURIComponent(device.board_id);

                document.getElementById('detailImage').src = device.image || 'uploads/device_placeholder.png';
                document.getElementById('detailStatus').textContent = 'Checking...';
                document.getElementById('detailStatus').className = 'badge bg-secondary';

                ['detailPH', 'detailTDS', 'detailTurbidity', 'detailEC'].forEach(id => {
                    document.getElementById(id).textContent = 'Loading...';
                });

                function fetchSensorData() {
                    fetch(`http://${device.ip_address}/data`)
                        .then(res => res.json())
                        .then(data => {
                            // pH
                            let phText = '';
                            if (data.ph < 7) phText = 'Acidic';
                            else if (data.ph > 7) phText = 'Alkaline';
                            else phText = 'Neutral';
                            document.getElementById('detailPH').textContent = `${data.ph} pH (${phText})`;

                            // TDS
                            let tdsText = '';
                            if (data.tds <= 50) tdsText = 'Ideal Drinkable Water';
                            else if (data.tds <= 300) tdsText = 'Drinkable';
                            else tdsText = 'Undrinkable';
                            document.getElementById('detailTDS').textContent = `${data.tds} ppm (${tdsText})`;

                            // Turbidity
                            let turbText = '';
                            if (data.turbidity <= 25) turbText = 'Clean';
                            else if (data.turbidity <= 50) turbText = 'Turbid';
                            else turbText = 'Dirty';
                            document.getElementById('detailTurbidity').textContent = `${data.turbidity} NTU (${turbText})`;

                            // EC
                            let ecText = '';
                            if (data.ec <= 250) ecText = 'Low';
                            else if (data.ec <= 1000) ecText = 'Medium';
                            else ecText = 'High';
                            document.getElementById('detailEC').textContent = `${data.ec} µS/cm (${ecText})`;

                            // Status
                            document.getElementById('detailStatus').textContent = "Online";
                            document.getElementById('detailStatus').className = "badge bg-success";
                        })
                        .catch(() => {
                            document.getElementById('detailPH').textContent = 'Offline';
                            document.getElementById('detailTDS').textContent = 'Offline';
                            document.getElementById('detailTurbidity').textContent = 'Offline';
                            document.getElementById('detailEC').textContent = 'Offline';
                            document.getElementById('detailStatus').textContent = "Offline";
                            document.getElementById('detailStatus').className = "badge bg-danger";
                        });
                }


                fetchSensorData();
                modalInterval = setInterval(fetchSensorData, 5000);

                const modal = new bootstrap.Modal(document.getElementById('deviceDetailsModal'));
                modal.show();
            });
        });


        document.getElementById('deviceDetailsModal').addEventListener('hidden.bs.modal', function () {
            if (modalInterval) {
                clearInterval(modalInterval);
            }
        });

        // ✅ Search filter
        document.getElementById('deviceSearch').addEventListener('input', function () {
            const search = this.value.toLowerCase();
            document.querySelectorAll('.device-card').forEach(card => {
                const matches = ['data-name', 'data-boardid', 'data-ip'].some(attr => {
                    return card.getAttribute(attr).includes(search);
                });
                card.style.display = matches ? '' : 'none';
            });
        });

        // ✅ Delete modal
        document.getElementById('deleteModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('deleteDeviceId').value = button.getAttribute('data-device-id');
            document.getElementById('deleteDeviceName').textContent = button.getAttribute('data-device-name');
        });

        document.querySelectorAll('.btn-edit').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const boardId = button.getAttribute('data-boardid');
                const image = button.getAttribute('data-image');

                document.getElementById('editDeviceId').value = id;
                document.getElementById('editDeviceName').value = name;
                document.getElementById('editBoardId').value = boardId;
                document.getElementById('currentImagePreview').src = image;
            });
        });

        // Show current image when clicking edit
        document.querySelectorAll('.btn-edit').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const boardId = button.getAttribute('data-boardid');
                const ip = button.getAttribute('data-ip'); // <-- get ip attribute from button
                const image = button.getAttribute('data-image');

                document.getElementById('editDeviceId').value = id;
                document.getElementById('editDeviceName').value = name;
                document.getElementById('editBoardId').value = boardId;
                document.getElementById('editIpAddress').value = ip; // <-- set ip field
                document.getElementById('currentImagePreview').src = image;
            });
        });


        // Live preview when selecting new image
        document.getElementById('editImage').addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const preview = document.getElementById('currentImagePreview');
                preview.src = URL.createObjectURL(file);
            }
        });


        document.getElementById('editModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('editImage').value = ''; // clear file input
        });
    </script>

</body>

</html>