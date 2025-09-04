<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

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

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sort = isset($_GET['sort']) && in_array(strtoupper($_GET['sort']), ['ASC', 'DESC']) ? strtoupper($_GET['sort']) : 'ASC';

// Prioritize non-alphabetic usernames first using a CASE expression
$sql = "SELECT * FROM users";
if (!empty($search)) {
    $sql .= " WHERE username LIKE '%$search%' OR email LIKE '%$search%'";
}
$sql .= " ORDER BY 
            CASE 
                WHEN username REGEXP '^[A-Za-z]' THEN 1
                ELSE 0
            END ASC, 
            username $sort
        LIMIT 12";

$result = $conn->query($sql);
if (!$result) {
    die("Query failed: " . $conn->error);
}

?>
<!DOCTYPE html>
<html>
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

<head>
    <title>User Dashboard</title>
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

        .rounded-img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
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
    <div class="row g-0">
        <div class="col-md-3 col-lg-2 sidebar">
            <h4 class="text-white p-3">Admin</h4>
            <a href="admin_dashboard.php">📊 Dashboard</a>
            <a href="user_dashboard.php" class="active">👥 Users</a>
            <a href="device_dashboard.php">📦 IoT</a>
            <a href="adjustinfo.php">💧 Adjust</a>
            <a href="#">🗺️ Maps</a>

            <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
        </div>
        <div class="col-md-9 col-lg-10 bg-light">
            <div class="content">
                <div class="card border-success">
                    <div class="card-body">
                        <h5 class="card-title">👥 User List</h5>

                        <form method="GET" class="mb-3 d-flex gap-2">
                            <input type="text" name="search" class="form-control" placeholder="Search by username or email" value="<?= htmlspecialchars($search) ?>">

                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>


                        <div class="user-list-container" style="max-height: 700px; overflow-y: auto;">
                            <ul class="list-group">
                                <?php while ($user = $result->fetch_assoc()) { ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <img src="uploads/<?= htmlspecialchars($user['profile_pic']) ?>" alt="profile" class="me-3 rounded-img">
                                            <div>
                                                <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                                                <small><?= htmlspecialchars($user['email']) ?></small>
                                            </div>
                                        </div>
                                        <span>
                                            <a href="#" class="text-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $user['id'] ?>">Edit</a> |
                                            <a href="#" class="text-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal<?= $user['id'] ?>">Delete</a>
                                        </span>
                                    </li>

                                    <!-- Edit Modal -->
                                    <div class="modal fade" id="editUserModal<?= $user['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form action="edit_user.php" method="POST" class="modal-content" enctype="multipart/form-data">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit User</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                    <div class="mb-3">
                                                        <label>Username</label>
                                                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label>Email</label>
                                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label>New Password (leave blank to keep current)</label>
                                                        <input type="password" name="password" class="form-control">
                                                    </div>
                                                    <div class="mb-3 text-center">
                                                        <label class="form-label d-block">Profile Picture</label>
                                                        <img id="preview<?= $user['id'] ?>" src="uploads/<?= htmlspecialchars($user['profile_pic']) ?>" class="mb-2 rounded border d-block mx-auto" width="300" alt="Current Picture" style="border-radius: 50%;">
                                                        <input type="file" name="profile_pic" class="form-control" accept="image/*" onchange="previewImage(event, <?= $user['id'] ?>)">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">

                                                    <button class="btn btn-primary" type="submit">Save Changes</button>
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
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                    Are you sure you want to delete <strong><?= htmlspecialchars($user['username']) ?></strong>?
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

    <script>
        function previewImage(event, userId) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('preview' + userId);
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>