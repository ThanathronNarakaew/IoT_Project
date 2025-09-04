<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE)
    session_start();

// Uncomment this in production
// if (!isset($_SESSION['user_id'])) {
//     header("Location: login.php");
//     exit;
// }

// Get user count
$user_count = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($row = $result->fetch_assoc()) {
    $user_count = $row['count'];
}

$iot_count = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM iot_devices");
if ($row = $result->fetch_assoc()) {
    $iot_count = $row['count'];
}

$water_count = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM water_data");
if ($row = $result->fetch_assoc()) {
    $water_count = $row['count'];
}
?>



<!DOCTYPE html>
<html>
<?php
// Fetch latest 20 logs
$onlineData = [];
$sql = "SELECT * FROM device_status_logs ORDER BY timestamp DESC LIMIT 20";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $onlineData[] = $row;
}
$onlineData = array_reverse($onlineData); // chronological order
?>
<?php
// Assuming $onlineData is already fetched from DB
$limitedData = array_slice($onlineData, -10); // Get last 10 entries
?>

<head>
    <title>Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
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

        .card {
            margin-bottom: 20px;
        }

        iframe.map {
            width: 100%;
            height: 300px;
            border: 0;
        }

        .sidebar .logout-tab {
            background-color: #dc3545;
        }

        .sidebar .logout-tab:hover {
            background-color: #c82333;
        }
    </style>
</head>

<body>
<div id="google_translate_element" style="position: fixed; top: 10px; right: 10px; z-index: 1000;"></div>

    <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar">
            <h4 class="text-white p-3">Admin</h4>
            <a href="admin_dashboard.php" class="active">📊 Dashboard</a>
            <a href="user_dashboard.php">👥 Users</a>
            <a href="device_dashboard.php">📦 IoT</a>
            <a href="adjustinfo.php">💧 Adjust</a>
            <a href="#">🗺️ Maps</a>
            <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
        </div>

        <!-- Main content -->
        <div class="col-md-9 col-lg-10 bg-light">
            <div class="content">
                <div class="row">
                    <!-- Card 1: Total Users -->
                    <div class="col-md-6">
                        <div class="card border-primary">
                            <div class="card-body">
                                <h5 class="card-title">👤 Total Users</h5>
                                <p class="card-text display-6"><?= $user_count ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Total IoT  -->
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-body">
                                <h5 class="card-title">📦 Total IoT Devices</h5>
                                <p class="card-text display-6"><?= $iot_count ?></p>
                            </div>
                        </div>
                    </div>

                                        <!-- Card 3: Total IoT  -->
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-body">
                                <h5 class="card-title">💧 Total Water Quality Option</h5>
                                <p class="card-text display-6"><?= $water_count ?></p>
                            </div>
                        </div>
                    </div>

                                        <!-- Card 4: Active Devices -->
                    <div class="col-md-6">
                        <div class="card border-warning">
                            <div class="card-body">
                                <h5 class="card-title">📈 Active IoT Devices</h5>
                                <p class="card-text display-6">
                                    <?php
                                    if (!empty($onlineData)) {
                                        $lastEntry = end($onlineData);
                                        $lastTime = strtotime($lastEntry['timestamp']);
                                        $now = time();

                                        if (($now - $lastTime) > 3) {
                                            echo 0; // No update for more than 3 seconds
                                        } else {
                                            echo $lastEntry['online_count']; // Latest value
                                        }
                                    } else {
                                        echo 0;
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card 3: User List -->
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-body">
                                <h5 class="card-title">👥 User List</h5>
                                <div class="user-list-container" style="max-height: 475px; overflow-y: auto;">
                                    <ul class="list-group">
                                        <?php
                                        $result = $conn->query("SELECT * FROM users");
                                        while ($user = $result->fetch_assoc()) {
                                            ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                                                    <small><?= htmlspecialchars($user['email']) ?></small>
                                                </div>
                                                <span>
                                                    <a href="#" class="text-primary" data-bs-toggle="modal"
                                                        data-bs-target="#editUserModal<?= $user['id'] ?>">Edit</a> |
                                                    <a href="#" class="text-danger" data-bs-toggle="modal"
                                                        data-bs-target="#deleteUserModal<?= $user['id'] ?>">Delete</a>
                                                </span>
                                            </li>

                                            <!-- Edit Modal -->
                                            <div class="modal fade" id="editUserModal<?= $user['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form action="edit_user.php" method="POST" class="modal-content"
                                                        enctype="multipart/form-data">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Edit User</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">

                                                            <div class="mb-3">
                                                                <label>Username</label>
                                                                <input type="text" name="username" class="form-control"
                                                                    value="<?= htmlspecialchars($user['username']) ?>"
                                                                    required>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label>Email</label>
                                                                <input type="email" name="email" class="form-control"
                                                                    value="<?= htmlspecialchars($user['email']) ?>"
                                                                    required>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label>New Password (leave blank to keep current)</label>
                                                                <input type="password" name="password" class="form-control">
                                                            </div>

                                                            <div class="mb-3 text-center">
                                                                <label class="form-label d-block">Profile Picture</label>
                                                                <img id="preview<?= $user['id'] ?>"
                                                                    src="uploads/<?= htmlspecialchars($user['profile_pic']) ?>"
                                                                    width="300" class="mb-2 rounded border d-block mx-auto"
                                                                    alt="Current Picture">
                                                                <input type="file" name="profile_pic" class="form-control"
                                                                    accept="image/*"
                                                                    onchange="previewImage(event, <?= $user['id'] ?>)">
                                                            </div>


                                                        </div>

                                                        <div class="modal-footer">

                                                            <button class="btn btn-primary" type="submit">Save
                                                                Changes</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>


                                            <!-- Delete Modal -->
                                            <div class="modal fade" id="deleteUserModal<?= $user['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form action="delete_user.php" method="POST" class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Delete User</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            Are you sure you want to delete
                                                            <strong><?= htmlspecialchars($user['username']) ?></strong>?
                                                        </div>
                                                        <div class="modal-footer">

                                                            <button class="btn btn-danger" type="submit">Delete</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>







                    <!-- Card 5: IoT Devices -->
                    <div class="col-md-6">
                        <div class="card border-secondary">
                            <div class="card-body">
                                <h5 class="card-title">🔌 IoT Devices</h5>
                                <div class="iot-list-container" style="max-height: 270px; overflow-y: auto;">
                                    <ul class="list-group">
                                        <?php
                                        $result = $conn->query("SELECT * FROM iot_devices ORDER BY id DESC");
                                        while ($device = $result->fetch_assoc()) {
                                            ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?= htmlspecialchars($device['board_id']) ?></strong><br>
                                                    <?= htmlspecialchars($device['name']) ?><br>
                                                    <small
                                                        class="text-muted"><?= htmlspecialchars($device['ip_address']) ?></small>
                                                </div>
                                                <span>
                                                    <a href="#" class="text-primary" data-bs-toggle="modal"
                                                        data-bs-target="#detailDeviceModal<?= $device['id'] ?>">Details</a>
                                                    |
                                                    <a href="#" class="text-danger" data-bs-toggle="modal"
                                                        data-bs-target="#deleteDeviceModal<?= $device['id'] ?>">Delete</a>
                                                </span>
                                            </li>

                                            <!-- Details Modal (centered content) -->
                                            <div class="modal fade" id="detailDeviceModal<?= $device['id'] ?>"
                                                tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content text-center">
                                                        <div class="modal-header justify-content-center">
                                                            <h5 class="modal-title w-100">Device Details</h5>
                                                            <button type="button"
                                                                class="btn-close position-absolute end-0 me-2"
                                                                data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Board
                                                                    ID:</strong><br><?= htmlspecialchars($device['board_id']) ?>
                                                            </p>
                                                            <p><strong>Name:</strong><br><?= htmlspecialchars($device['name']) ?>
                                                            </p>
                                                            <p><strong>IP
                                                                    Address:</strong><br><?= htmlspecialchars($device['ip_address']) ?>
                                                            </p>
                                                            <?php if (!empty($device['image'])): ?>
                                                                <p><strong>Image:</strong><br>
                                                                    <img src="uploads/<?= htmlspecialchars($device['image']) ?>"
                                                                        class="img-fluid rounded border"
                                                                        style="max-width: 100%;">
                                                                </p>
                                                            <?php endif; ?>
                                                            <p><strong>Added
                                                                    At:</strong><br><?= htmlspecialchars($device['date_added']) ?>
                                                            </p>
                                                        </div>
                                                        <div class="modal-footer justify-content-center">
                                                            <button class="btn btn-secondary"
                                                                data-bs-dismiss="modal">Close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Delete Modal -->
                                            <div class="modal fade" id="deleteDeviceModal<?= $device['id'] ?>"
                                                tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form action="delete_device_dashboard.php" method="POST"
                                                        class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Delete Device</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?= $device['id'] ?>">
                                                            Are you sure you want to delete device
                                                            <strong><?= htmlspecialchars($device['name']) ?></strong>
                                                            (<?= $device['board_id'] ?>)?
                                                        </div>
                                                        <div class="modal-footer">

                                                            <button class="btn btn-danger" type="submit">Delete</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>

                                        <?php } ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- /.main content -->
    </div>

    <script>
        function previewImage(event, userId) {
            const reader = new FileReader();
            reader.onload = function () {
                const output = document.getElementById('preview' + userId);
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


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
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>