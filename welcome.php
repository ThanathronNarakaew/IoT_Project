<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$username = htmlspecialchars($_SESSION['username']);

// Fetch devices with image and date_added
$user_email = $_SESSION['email'];
$sql = "SELECT * FROM iot_devices WHERE user_email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();

$devices = [];
while ($row = $result->fetch_assoc()) {
    $devices[] = $row;
}


function isDeviceOnline($ip)
{
    $url = "http://$ip/tds";
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}

?>

<!DOCTYPE html>
<html>
<?php if (isset($_SESSION['success'])): ?>
  <div class="alert alert-success">
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
  </div>
<?php endif; ?>

<head>
    <title>Welcome Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            overflow-x: hidden;
        }

        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
        }

        .sidebar a {
            color: #fff;
            padding: 10px 20px;
            display: block;
            text-decoration: none;
        }

        .sidebar a:hover {
            background-color: #495057;
        }

        .sidebar .active {
            background-color: #007bff;
        }

        .sidebar .logout-tab {
            background-color: #dc3545;
        }

        .sidebar .logout-tab:hover {
            background-color: #c82333;
        }

        .collapse-item {
            padding-left: 40px;
        }

        .content {
            padding: 20px;
        }

        .topbar {
            background-color: #ffffff;
            border-bottom: 1px solid #ddd;
            padding: 10px 20px;
        }

        .profile-box {
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .profile-box img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
        }

        .floating-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background-color: #0d6efd;
            color: white;
            border-radius: 50%;
            font-size: 32px;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999;
            transition: background-color 0.3s ease;
        }

        .floating-btn:hover {
            background-color: #0b5ed7;
            cursor: pointer;
        }

        #settingsPanel {
            position: fixed;
            top: 70px;
            right: -350px;
            width: 300px;
            background-color: white;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.2);
            border-left: 2px solid #dee2e6;
            padding: 20px;
            z-index: 9999;
            transition: right 0.3s ease;
            border-radius: 10px 0 0 10px;
        }

        #settingsPanel.show {
            right: 0;
        }

        /* New styles for device card buttons */
        .device-card-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        /* Device image style */
        .device-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-bottom: 1px solid #ddd;
        }

        /* Add Device Modal Image Preview */
        #imgPreview {
            width: 100%;
            height: 180px;
            object-fit: cover;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            display: none;
        }
    </style>
</head>

<body>
    <!-- Google Translate Element -->
    <div id="google_translate_element" style="position: fixed; top: 250px; left: 10px; z-index: 1000;"></div>

    <script type="text/javascript">
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'en', // your default page language
                includedLanguages: 'en,th', // limit to English and Thai
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE
            }, 'google_translate_element');
        }
    </script>

    <script type="text/javascript"
        src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit">
    </script>

    <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar">
            <h4 class="text-white p-3">IoT Dashboard</h4>
            <div class="collapse show" id="homeMenu">
                <a href="welcome.php" class="active">📦 My IoT</a>
                <?php
                $result = $conn->query("SELECT COUNT(*) AS cnt FROM notifications WHERE seen=0");
                $row = $result->fetch_assoc();
                $count = $row['cnt'] ?? 0;
                ?>
                <li class="nav-item">
                    <a href="notification_page.php" class="nav-link">
                        Notifications
                        <?php if ($count > 0): ?>
                            <span class="badge bg-danger">!</span>
                        <?php endif; ?>
                    </a>
                </li>
            </div>

            <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
        </div>

        <!-- Main content -->
        <div class="col-md-9 col-lg-10 bg-light">
            <!-- Topbar -->
            <div class="topbar d-flex justify-content-between align-items-center">
                <input type="text" id="deviceSearch" class="form-control mb-3" placeholder="Search devices...">
                <div class="profile-box">
                    <?php
                    $img_path = 'uploads/default.png'; // fallback
                    $stmt = $conn->prepare("SELECT profile_pic FROM users WHERE id=?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $stmt->bind_result($profile_pic);
                    if ($stmt->fetch() && !empty($profile_pic)) {
                        $img_path = "uploads/" . htmlspecialchars($profile_pic);
                    }
                    $stmt->close();
                    ?>
                    <img src="<?= $img_path ?>" alt="Profile" width="40" height="40" class="rounded-circle me-2" style="object-fit: cover;">
                    <span class="me-3"><?= $username ?></span>
                    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSettings()">⚙️ Settings</button>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (count($devices) == 0): ?>
                    <h2>Welcome, <?= $username ?>!</h2>
                    <p>This is your dashboard. Use the sidebar to navigate or use the floating + to add IoT devices.</p>
                <?php else: ?>
                    <h2>Your Devices</h2>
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
                                            <h5 class="card-title"><?= htmlspecialchars($device['name'] ?: $device['board_id']) ?></h5>
                                            <p class="card-text">Board ID: <strong><?= htmlspecialchars($device['board_id']) ?></strong></p>
                                            <p class="card-text">
                                                Status: <span class="status-badge badge bg-secondary" data-ip="<?= $device['ip_address'] ?>">Checking...</span>
                                            </p>
                                            <div class="device-card-buttons">
                                                <!-- Adjust Button -->
                                                <button class="btn btn-primary adjust-btn"
                                                    data-boardid="<?= htmlspecialchars($device['board_id']) ?>"
                                                    data-device-name="<?= htmlspecialchars($device['name']) ?>">
                                                    Adjust
                                                </button>

                                                <button class="btn btn-sm btn-warning btn-edit"
                                                    type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    data-id="<?= $device['id'] ?>"
                                                    data-name="<?= htmlspecialchars($device['name']) ?>"
                                                    data-boardid="<?= htmlspecialchars($device['board_id']) ?>"
                                                    data-ip="<?= htmlspecialchars($device['ip_address']) ?>"
                                                    data-image="<?= $device_img ?>">
                                                    Edit
                                                </button>

                                                <button class="btn btn-sm btn-secondary btn-details"
                                                    type="button"
                                                    data-name="<?= htmlspecialchars($device['name']) ?>"
                                                    data-boardid="<?= htmlspecialchars($device['board_id']) ?>"
                                                    data-ip="<?= htmlspecialchars($device['ip_address']) ?>"
                                                    data-date="<?= htmlspecialchars($device['date_added']) ?>"
                                                    data-image="<?= $device_img ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deviceDetailsModal">
                                                    Details
                                                </button>

                                                <button class="btn btn-sm btn-danger btn-delete"
                                                    type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal"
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
    
    <!-- Adjust Modal -->
    <div class="modal fade" id="adjustModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adjust Water Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="searchWater" class="form-label">Search for Water Profile</label>
                    <input type="text" id="searchWater" class="form-control mb-2" placeholder="Type to search pond data... (e.g., บ่อกุ้ง)">
                    <ul id="searchResults" class="list-group"></ul>
                    <div id="selectedData" class="mt-3"></div>

                    <!-- hidden inputs to store selections -->
                    <input type="hidden" class="water-id-input" value="">
                    <input type="hidden" class="board-id-input" value="">
                </div>
                <div class="modal-body">
                    <label for="waterAmount" class="form-label">Water Amount (mL)</label>
                    <input type="number" class="form-control water-amount-input" id="waterAmount"
                        placeholder="Enter amount in milliliters" min="1">
                </div>
                <!-- Status Div for feedback -->
                <div class="modal-body">
                    <div id="adjustmentStatus" class="mt-3 alert" style="display: none;"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmAdjustBtn">Confirm & Start Adjustment</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Floating + Button -->
    <a href="#" class="floating-btn" title="Add IoT Device" data-bs-toggle="modal" data-bs-target="#addDeviceModal">+</a>

    <!-- Settings Floating Panel -->
    <div id="settingsPanel">
        <div class="text-center">
            <?php
            $img_path = 'uploads/default.png';
            if (!empty($_SESSION['user_id'])) {
                $stmt = $conn->prepare("SELECT profile_pic FROM users WHERE id=?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $stmt->bind_result($profile_pic);
                if ($stmt->fetch() && !empty($profile_pic)) {
                    $img_path = "uploads/" . $profile_pic;
                }
                $stmt->close();
            }
            ?>
            <!-- Image that will be updated live -->
            <img id="profilePreview" src="<?= $img_path ?>" width="100" class="rounded-circle mb-2" style="object-fit: cover;">
            <h5><?= $username ?></h5>
        </div>
        <hr>
        <form method="POST" action="edit_profile.php" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="newName" class="form-label">Change Name</label>
                <input type="text" name="name" id="newName" class="form-control" placeholder="New name">
            </div>
            <div class="mb-3">
                <label for="newPic" class="form-label">Change Picture</label>
                <input type="file" name="profile_pic" id="newPic" class="form-control" accept="image/*" onchange="previewProfilePic(event)">
            </div>
            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#confirmProfileModal">
                Update Profile
            </button>

        </form>
    </div>

    <!-- Add this script just before </body> -->
    <script>
        function previewProfilePic(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('profilePreview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>


    <!-- Add Device Modal -->
    <div class="modal fade" id="addDeviceModal" tabindex="-1" aria-labelledby="addDeviceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="add_device_process.php" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDeviceModalLabel">Add IoT Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Image upload and preview -->
                    <label for="device_image" class="form-label">Device Image</label>
                    <input type="file" class="form-control mb-3" id="device_image" name="device_image" accept="image/*">
                    <img id="imgPreview" alt="Image Preview">

                    <div class="mb-3">
                        <label for="board_id" class="form-label">Board ID</label>
                        <input type="text" class="form-control" id="board_id" name="board_id" required>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Device Name</label>
                        <input type="text" class="form-control" id="name" name="name">
                    </div>
                    <div class="mb-3">
                        <label for="ip_address" class="form-label">IP Address</label>
                        <input type="text" class="form-control" id="ip_address" name="ip_address" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Device</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Device Details Modal -->
    <div class="modal fade" id="deviceDetailsModal" tabindex="-1" aria-labelledby="deviceDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deviceDetailsModalLabel">Device Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="detailImage" src="" alt="Device Image" class="img-fluid mb-3" style="max-height: 200px; object-fit: cover; border-radius: 8px;">
                    <p><strong>Name:</strong> <span id="detailName">-</span></p>
                    <p><strong>Board ID:</strong> <span id="detailBoardId">-</span></p>
                    <p><strong>IP Address:</strong> <span id="detailIP">-</span></p>
                    <p><strong>Added At:</strong> <span id="detailDateAdded">-</span></p>
                    <p><strong>Status:</strong> <span id="detailStatus" class="badge bg-secondary">Checking...</span></p>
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
            <form class="modal-content" method="POST" action="edit_device_user.php" enctype="multipart/form-data">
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
                        <img id="currentImagePreview" src="" class="img-fluid rounded" style="max-height: 200px; object-fit: cover;" />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirm Profile Modal -->
    <div class="modal fade" id="confirmProfileModal" tabindex="-1" aria-labelledby="confirmProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Profile Update</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to update your profile?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <!-- Submit the form manually via JavaScript -->
                    <button type="button" class="btn btn-primary" onclick="submitProfileForm()">Yes, Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let modalInterval = null;
        let currentDeviceIP = null;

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

                document.getElementById('graphPageLink').href = 'device_graph.php?name=' + encodeURIComponent(device.name);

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
                            document.getElementById('detailPH').textContent = `${data.ph.toFixed(2)} pH`;
                            document.getElementById('detailTDS').textContent = `${data.tds.toFixed(2)} ppm`;
                            document.getElementById('detailTurbidity').textContent = `${data.turbidity.toFixed(2)} NTU`;
                            document.getElementById('detailEC').textContent = `${data.ec.toFixed(2)} µS/cm`;
                            document.getElementById('detailStatus').textContent = "Online";
                            document.getElementById('detailStatus').className = "badge bg-success";
                        })
                        .catch(() => {
                            ['detailPH', 'detailTDS', 'detailTurbidity', 'detailEC'].forEach(id => document.getElementById(id).textContent = 'Offline');
                            document.getElementById('detailStatus').textContent = "Offline";
                            document.getElementById('detailStatus').className = "badge bg-danger";
                        });
                }


                fetchSensorData();
                modalInterval = setInterval(fetchSensorData, 5000);
            });
        });
        
        document.getElementById('deviceDetailsModal').addEventListener('hidden.bs.modal', function () {
            if (modalInterval) clearInterval(modalInterval);
        });

        function submitProfileForm() {
            document.querySelector('#settingsPanel form').submit();
        }


        function toggleSettings() {
            document.getElementById("settingsPanel").classList.toggle("show");
        }

        document.getElementById('device_image')?.addEventListener('change', function() {
            const file = this.files[0];
            const imgPreview = document.getElementById('imgPreview');
            if (file) {
                const reader = new FileReader();
                imgPreview.style.display = "block";
                reader.onload = () => imgPreview.setAttribute("src", reader.result);
                reader.readAsDataURL(file);
            }
        });

        function updateStatusBadges() {
            document.querySelectorAll(".status-badge").forEach(statusSpan => {
                const ip = statusSpan.getAttribute("data-ip");
                fetch(`http://${ip}/data`).then(res => res.ok ? "Online" : "Offline")
                    .then(status => {
                        statusSpan.textContent = status;
                        statusSpan.className = `status-badge badge bg-${status === 'Online' ? 'success' : 'danger'}`;
                    }).catch(() => {
                        statusSpan.textContent = "Offline";
                        statusSpan.className = "status-badge badge bg-danger";
                    });
            });
        }
        setInterval(updateStatusBadges, 10000);
        window.onload = updateStatusBadges;
        
        document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('deleteDeviceId').value = button.getAttribute('data-device-id');
            document.getElementById('deleteDeviceName').textContent = button.getAttribute('data-device-name');
        });

        document.querySelectorAll('.btn-edit').forEach(button => {
            button.addEventListener('click', () => {
                document.getElementById('editDeviceId').value = button.getAttribute('data-id');
                document.getElementById('editDeviceName').value = button.getAttribute('data-name');
                document.getElementById('editBoardId').value = button.getAttribute('data-boardid');
                document.getElementById('editIpAddress').value = button.getAttribute('data-ip');
                document.getElementById('currentImagePreview').src = button.getAttribute('data-image');
            });
        });

        document.getElementById('deviceSearch').addEventListener('input', function() {
            const search = this.value.toLowerCase();
            document.querySelectorAll('.device-card').forEach(card => {
                const isMatch = ['data-name', 'data-boardid', 'data-ip'].some(attr => card.getAttribute(attr).includes(search));
                card.style.display = isMatch ? '' : 'none';
            });
        });
        
        document.getElementById('editImage').addEventListener('change', function() {
            if (this.files[0]) document.getElementById('currentImagePreview').src = URL.createObjectURL(this.files[0]);
        });
        
        let selectedWaterId = null;

        // Open modal when clicking Adjust
        document.querySelectorAll('.adjust-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const boardId = this.dataset.boardid;
                const modal = document.getElementById('adjustModal');
                modal.querySelector('.board-id-input').value = boardId;
                modal.querySelector('.water-id-input').value = '';
                selectedWaterId = null;
                modal.querySelector('#selectedData').innerHTML = '';
                modal.querySelector('#searchWater').value = '';
                modal.querySelector('.water-amount-input').value = '';
                modal.querySelector('#adjustmentStatus').style.display = 'none';
                new bootstrap.Modal(modal).show();
            });
        });

        // Search Water
        document.getElementById("searchWater").addEventListener("keyup", function() {
            const q = this.value;
            if (q.length < 1) {
                document.getElementById("searchResults").innerHTML = "";
                return;
            }
            fetch("search_water.php?q=" + encodeURIComponent(q))
                .then(res => res.json())
                .then(data => {
                    let html = data.map(row => 
                        `<li class="list-group-item list-group-item-action" onclick='selectWater(${row.id}, "${row.name}", ${row.ph}, ${row.tds}, ${row.turbidity}, ${row.ec})'>${row.name}</li>`
                    ).join('');
                    document.getElementById("searchResults").innerHTML = html;
                });
        });

        // Select water
        function selectWater(id, name, ph, tds, turbidity, ec) {
            selectedWaterId = id;
            const modal = document.getElementById('adjustModal');
            modal.querySelector('.water-id-input').value = id;
            document.getElementById("selectedData").innerHTML = `<h6>Selected: ${name}</h6><p>pH: ${ph}, TDS: ${tds}, Turbidity: ${turbidity}, EC: ${ec}</p>`;
            document.getElementById("searchResults").innerHTML = ''; // Clear search results
        }

        // Confirm Adjust
        document.getElementById("confirmAdjustBtn").addEventListener("click", function() {
            const modal = document.getElementById('adjustModal');
            const confirmBtn = this;
            const statusDiv = modal.querySelector('#adjustmentStatus');
            const waterId = modal.querySelector('.water-id-input').value;
            const boardId = modal.querySelector('.board-id-input').value;
            const waterAmount = modal.querySelector('.water-amount-input').value;

            statusDiv.style.display = 'none';
            statusDiv.className = 'mt-3 alert';

            if (!waterId) {
                statusDiv.textContent = 'Please select a water profile first!';
                statusDiv.classList.add('alert-danger');
                statusDiv.style.display = 'block';
                return;
            }
            if (!waterAmount || waterAmount <= 0) {
                statusDiv.textContent = 'Please enter a valid water amount in mL!';
                statusDiv.classList.add('alert-danger');
                statusDiv.style.display = 'block';
                return;
            }
            
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Processing...';
            statusDiv.textContent = 'Saving notification and sending commands...';
            statusDiv.classList.add('alert-info');
            statusDiv.style.display = 'block';

            // 1. Save notification
            fetch("save_notification.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `action=start&water_id=${encodeURIComponent(waterId)}&board_id=${encodeURIComponent(boardId)}&water_amount_ml=${encodeURIComponent(waterAmount)}`
            })
            .then(res => { if (!res.ok) throw new Error('Failed to save notification.'); return res.text(); })
            .then(() => {
                // 2. Trigger adjustment
                return fetch("process_adjustment.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: `board_id=${encodeURIComponent(boardId)}&water_id=${encodeURIComponent(waterId)}`
                });
            })
            .then(res => { if (!res.ok) throw new Error('Adjustment script returned an error.'); return res.json(); })
            .then(adjResponse => {
                if (adjResponse.status === 'success') {
                    statusDiv.textContent = 'Adjustment commands sent successfully! The page will now reload.';
                    statusDiv.className = 'mt-3 alert alert-success';
                    setTimeout(() => {
                        bootstrap.Modal.getInstance(modal).hide();
                        location.reload();
                    }, 2500);
                } else {
                    throw new Error(adjResponse.message || 'An unknown error occurred during adjustment.');
                }
            })
            .catch(error => {
                console.error("Error during adjustment:", error);
                statusDiv.textContent = "Error: " + error.message;
                statusDiv.className = 'mt-3 alert alert-danger';
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm & Start Adjustment';
            });
        });

    </script>
</body>
</html>
