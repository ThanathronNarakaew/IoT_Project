<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Handle search
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sql = "SELECT * FROM water_data";
if (!empty($search)) {
    $sql .= " WHERE name LIKE '%$search%'";
}
$sql .= " ORDER BY id DESC";
$result = $conn->query($sql);
if (!$result) {
    die("Query failed: " . $conn->error);
}

// Prepare modal HTML
$modals = '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>CRUD Water Data</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body { min-height: 100vh; overflow-x: hidden; }
        .sidebar { min-height: 100vh; background-color: #212529; }
        .sidebar a { color: #fff; padding: 12px 20px; display: block; text-decoration: none; }
        .sidebar a:hover { background-color: #343a40; }
        .sidebar .active { background-color: #0d6efd; }
        .content { padding: 20px; }
        .card { margin-bottom: 20px; }
        .sidebar .logout-tab { background-color: #dc3545; }
        .sidebar .logout-tab:hover { background-color: #c82333; }
    </style>
    
</head>
<body>
<div class="row g-0">
    <div class="col-md-3 col-lg-2 sidebar">
        <h4 class="text-white p-3">Admin</h4>
        <a href="admin_dashboard.php">📊 Dashboard</a>
        <a href="user_dashboard.php">👥 Users</a>
        <a href="device_dashboard.php">📦 IoT</a>
        <a href="adjustinfo.php" class="active">💧 Adjust</a>
        <a href="#">🗺️ Maps</a>
        <a href="logout.php" class="logout-tab mt-4">🚪 Logout</a>
    </div>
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
    <div class="col-md-9 col-lg-10 bg-light">
        <div class="content p-4">
            <div class="card border-success">
                <div class="card-body">
                    <h5 class="card-title d-flex justify-content-between align-items-center">
                        💧 Water Data List
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">➕ Add</button>
                    </h5>

                    <form method="GET" class="mb-3 d-flex gap-2">
                        <input type="text" name="search" class="form-control" placeholder="Search by name" value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>

                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Name</th>
                                    <th>pH</th>
                                    <th>TDS</th>
                                    <th>Turbidity</th>
                                    <th>EC</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($row = $result->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= $row['ph'] ?></td>
                                    <td><?= $row['tds'] ?> ppm</td>
                                    <td><?= $row['turbidity'] ?> NTU</td>
                                    <td><?= $row['ec'] ?> mS/cm</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>">Edit</button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $row['id'] ?>">Delete</button>
                                    </td>
                                </tr>

                                <?php
                                // Save modals outside the table
                                $modals .= '
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal'.$row['id'].'" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form action="edit_water.php" method="POST" class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Data</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="id" value="'.$row['id'].'">
                                                <div class="mb-3"><label>Name</label><input type="text" name="name" class="form-control" value="'.htmlspecialchars($row['name']).'" required></div>
                                                <div class="mb-3"><label>pH</label><input type="number" step="0.01" name="ph" class="form-control" value="'.$row['ph'].'" required></div>
                                                <div class="mb-3"><label>TDS (ppm)</label><input type="number" step="0.01" name="tds" class="form-control" value="'.$row['tds'].'" required></div>
                                                <div class="mb-3"><label>Turbidity (NTU)</label><input type="number" step="0.01" name="turbidity" class="form-control" value="'.$row['turbidity'].'" required></div>
                                                <div class="mb-3"><label>EC (mS/cm)</label><input type="number" step="0.01" name="ec" class="form-control" value="'.$row['ec'].'" required></div>
                                            </div>
                                            <div class="modal-footer">
                                                <button class="btn btn-primary" type="submit">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Delete Modal -->
                                <div class="modal fade" id="deleteModal'.$row['id'].'" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form action="delete_water.php" method="POST" class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Delete Data</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="id" value="'.$row['id'].'">
                                                Are you sure you want to delete <strong>'.htmlspecialchars($row['name']).'</strong>?
                                            </div>
                                            <div class="modal-footer">
                                                <button class="btn btn-danger" type="submit">Delete</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>';
                                ?>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="add_water.php" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label>Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3">
                        <label>pH</label>
                        <input type="number" step="1" name="ph" class="form-control" min="0" max="14" required>
                    </div>
                    <div class="mb-3">
                        <label>TDS (ppm)</label>
                        <input type="number" step="0.01" name="tds" class="form-control" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label>Turbidity (NTU)</label>
                        <input type="number" step="0.01" name="turbidity" class="form-control" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label>EC (mS/cm)</label>
                        <input type="number" step="0.01" name="ec" class="form-control" min="0" required>
                    </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-success" type="submit">Add</button>
            </div>
        </form>
    </div>
</div>

<!-- Render all Edit/Delete modals here -->
<?= $modals ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Reset Add Modal form when closed
    const addModal = document.getElementById("addModal");
    if (addModal) {
        addModal.addEventListener("hidden.bs.modal", function () {
            const form = addModal.querySelector("form");
            if (form) form.reset();
        });
    }

    // Reset Edit Modal form when closed
    const editModal = document.getElementById("editModal");
    if (editModal) {
        editModal.addEventListener("hidden.bs.modal", function () {
            const form = editModal.querySelector("form");
            if (form) form.reset(); // clears inputs
        });
    }
});
</script>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
