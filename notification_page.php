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





function isDeviceOnline($ip)
{
    $url = "http://$ip/tds";
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}

?>
<?php

// mark only this user's notifications as seen
$user_email = $_SESSION['email'];
$stmt = $conn->prepare("
    UPDATE notifications n
    JOIN iot_devices d ON n.board_id = d.board_id
    SET n.seen = 1
    WHERE d.user_email = ?
");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$stmt->close();


// fetch only notifications for this user
$stmt = $conn->prepare("
    SELECT n.*, w.name AS water_name 
    FROM notifications n
    LEFT JOIN water_data w ON n.water_id = w.id
    JOIN iot_devices d ON n.board_id = d.board_id
    WHERE d.user_email = ?
    ORDER BY n.created_at DESC
");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

?>


<!DOCTYPE html>
<html>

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

        .scrollable-notifications {
            max-height: 700px;
            overflow-y: auto;
            border: 1px solid #ccc;
            /* light gray border */
            border-radius: 8px;
            /* rounded corners */
            padding: 10px;
            /* space inside */
            background-color: #fff;
            /* optional, white background */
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
                <a href="welcome.php">📦 My IoT</a>
                <a href="notification_page.php" class="active">🔔 Notification</a>
            </div>

            <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
        </div>

        <!-- Main content -->
        <div class="col-md-9 col-lg-10 bg-light">
            <!-- Topbar -->
            <div class="topbar d-flex justify-content-between align-items-center">
                <input type="text" id="deviceSearch" class="form-control mb-3" placeholder="Search devices notification...">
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
                <?php if (count($rows) == 0): ?>
                    <h2>Welcome, <?= $username ?>!</h2>
                    <p>You currently have no notifications.</p>
                <?php else: ?>
                    <h2>Your Notifications</h2>
                    <div class="container mt-3 scrollable-notifications">
                        <?php
                        $displayLimit = 100;
                        $count = 0;
                        foreach ($rows as $r):
                            if ($count++ >= $displayLimit) break;
                        ?>
                            <div class="card mb-2">
                                <div class="card-body">
                                    <?= $r['board_id'] ? "Device: " . htmlspecialchars($r['board_id']) . "<br>" : "" ?>
                                    <?= $r['water_name'] ? "Water Data: " . $r['water_name'] . "<br>" : "" ?>
                                    <?= htmlspecialchars($r['message']) ?><br>
                                    <small class="text-muted"><?= $r['created_at'] ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>


                <?php endif; ?>
            </div>


        </div>
    </div>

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

</body>

</html>