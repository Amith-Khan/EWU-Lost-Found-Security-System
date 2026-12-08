<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$msg = '';
$msg_type = 'success';

// --- ADMIN ACTIONS ---
if ($_SESSION['role'] === 'Security Admin') {
    // 1. Create Found Item
    if (isset($_POST['add_found'])) {
        $stmt = $pdo->prepare("INSERT INTO FOUND_ITEM (officer_id, loc_id, item_name, category, found_date) VALUES (?, ?, ?, ?, CURDATE())");
        $stmt->execute([$_SESSION['user_id'], $_POST['loc_id'], $_POST['item_name'], $_POST['category']]);
        $msg = "Found item logged successfully!";
    }

    // 2. Update Found Item (Full CRUD support)
    if (isset($_POST['update_found'])) {
        $stmt = $pdo->prepare("UPDATE FOUND_ITEM SET item_name = ?, category = ?, loc_id = ?, status = ? WHERE item_id = ?");
        $stmt->execute([$_POST['edit_item_name'], $_POST['edit_category'], $_POST['edit_loc_id'], $_POST['edit_status'], $_POST['edit_item_id']]);
        $msg = "Found item updated successfully!";
        $msg_type = "info";
    }

    // 3. Delete Found Item
    if (isset($_GET['delete_found'])) {
        $stmt = $pdo->prepare("DELETE FROM FOUND_ITEM WHERE item_id = ?");
        $stmt->execute([$_GET['delete_found']]);
        $msg = "Found item deleted from inventory!";
        $msg_type = "warning";
    }

    // 4. Approve Claim (Fires Trigger on FOUND_ITEM & rejects duplicate claims)
    if (isset($_GET['approve_claim'])) {
        $cid = $_GET['approve_claim'];
        $stmt = $pdo->prepare("UPDATE CLAIM_REQUEST SET claim_status = 'Approved' WHERE claim_id = ?");
        $stmt->execute([$cid]);

        $stmt2 = $pdo->prepare("UPDATE CLAIM_REQUEST SET claim_status = 'Rejected' 
                                WHERE item_id = (SELECT item_id FROM (SELECT item_id FROM CLAIM_REQUEST WHERE claim_id = ?) AS t) 
                                AND claim_id <> ? AND claim_status = 'Pending'");
        $stmt2->execute([$cid, $cid]);

        $msg = "Claim Approved! Database trigger updated item status to 'Claimed' & rejected competing claims.";
    }

    // 5. Issue Visitor Pass (Fires Trigger trg_prevent_duplicate_visitor_pass)
    if (isset($_POST['add_pass'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO VISITOR_PASS (officer_id, host_user_id, visitor_name, nid_or_phone, purpose, entry_time) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], $_POST['host_user_id'], $_POST['visitor_name'], $_POST['nid_or_phone'], $_POST['purpose']]);
            $msg = "Visitor Gate Pass issued successfully!";
        } catch (PDOException $e) {
            $msg = "Database Trigger Blocked Action: " . $e->getMessage();
            $msg_type = "danger";
        }
    }

    // 6. Update Visitor Exit Time
    if (isset($_GET['checkout_pass'])) {
        $stmt = $pdo->prepare("UPDATE VISITOR_PASS SET exit_time = NOW() WHERE pass_id = ?");
        $stmt->execute([$_GET['checkout_pass']]);
        $msg = "Visitor exit time recorded!";
        $msg_type = "info";
    }
}

// --- CAMPUS USER ACTIONS ---
if (isset($_POST['submit_claim'])) {
    $stmt = $pdo->prepare("INSERT INTO CLAIM_REQUEST (user_id, item_id, claim_date, proof_details) VALUES (?, ?, CURDATE(), ?)");
    $stmt->execute([$_SESSION['user_id'], $_POST['item_id'], $_POST['proof']]);
    $msg = "Claim request submitted to EWU Security!";
}

// Fetch Data
$found_items = $pdo->query("SELECT f.*, l.building_name, l.floor_room FROM FOUND_ITEM f JOIN CAMPUS_LOCATION l ON f.loc_id = l.loc_id ORDER BY f.item_id DESC")->fetchAll(PDO::FETCH_ASSOC);
$locations = $pdo->query("SELECT * FROM CAMPUS_LOCATION")->fetchAll(PDO::FETCH_ASSOC);

// Summary Stats
$unclaimed_count = $pdo->query("SELECT COUNT(*) FROM FOUND_ITEM WHERE status = 'Unclaimed'")->fetchColumn();
$claimed_count = $pdo->query("SELECT COUNT(*) FROM FOUND_ITEM WHERE status = 'Claimed'")->fetchColumn();
$pending_claims_count = $pdo->query("SELECT COUNT(*) FROM CLAIM_REQUEST WHERE claim_status = 'Pending'")->fetchColumn();
$active_visitors_count = $pdo->query("SELECT COUNT(*) FROM VISITOR_PASS WHERE exit_time IS NULL")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EWU Security & Lost-Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f4f8;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .ewu-navbar {
            background-color: #0b2545;
            border-bottom: 3px solid #d4af37;
            padding: 13px 28px;
        }
        .brand-title {
            font-weight: 700;
            letter-spacing: 0.5px;
            font-size: 1.05rem;
            color: #ffffff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-pill {
            background: rgba(255, 255, 255, 0.12);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.88rem;
            color: #f8fafc;
        }
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(11, 37, 69, 0.06);
            transition: transform 0.2s;
            background: #ffffff;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        .panel-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(11, 37, 69, 0.07);
            background: #ffffff;
            overflow: hidden;
        }
        .panel-header {
            background-color: #0b2545;
            color: #ffffff;
            padding: 13px 20px;
            font-weight: 600;
            font-size: 0.98rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .table thead th {
            background-color: #16325c;
            color: #ffffff;
            font-weight: 600;
            font-size: 0.86rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border: none;
            padding: 12px 14px;
        }
        .table tbody td {
            vertical-align: middle;
            padding: 11px 14px;
            font-size: 0.92rem;
        }
        .btn-ewu {
            background-color: #0b2545;
            color: #ffffff;
            border: none;
            font-weight: 600;
        }
        .btn-ewu:hover {
            background-color: #163d6e;
            color: #ffffff;
        }
    </style>
</head>
<body>

<nav class="ewu-navbar shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="dashboard.php" class="brand-title">
        <i class="bi bi-shield-lock-fill text-warning fs-4"></i>
        <span>EWU LOST &amp; FOUND CAMPUS SECURITY CLEARANCE</span>
    </a>
    <div class="d-flex align-items-center gap-3">
        <span class="user-pill">
            <i class="bi bi-person-circle text-warning me-1"></i>
            <?= htmlspecialchars($_SESSION['name']) ?> <strong>(<?= htmlspecialchars($_SESSION['role']) ?>)</strong>
        </span>
        <a href="logout.php" class="btn btn-sm btn-warning fw-semibold px-3">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
        </a>
    </div>
</nav>

<div class="container py-4">

    <?php if ($msg): ?>
        <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show shadow-sm d-flex align-items-center" role="alert">
            <i class="bi bi-info-circle-fill me-2 fs-5"></i>
            <div><?= htmlspecialchars($msg) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- KPI SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-box-seam-fill"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Unclaimed Items</div>
                    <h4 class="mb-0 fw-bold"><?= $unclaimed_count ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle-fill"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Returned / Claimed</div>
                    <h4 class="mb-0 fw-bold"><?= $claimed_count ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-25 text-warning"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Pending Claims</div>
                    <h4 class="mb-0 fw-bold"><?= $pending_claims_count ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-person-badge-fill"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Visitors Inside Campus</div>
                    <h4 class="mb-0 fw-bold"><?= $active_visitors_count ?></h4>
                </div>
            </div>
        </div>
    </div>

    <?php if ($_SESSION['role'] === 'Security Admin'): ?>
        <!-- ADMIN ACTION FORMS -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <span><i class="bi bi-plus-circle-fill text-warning me-2"></i> Log New Found Item</span>
                        <span class="badge bg-light text-dark">CREATE</span>
                    </div>
                    <div class="p-4">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Item Name</label>
                                <input name="item_name" placeholder="e.g., Dell 65W Laptop Charger" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Category</label>
                                <input name="category" placeholder="Electronics / ID / Personal / Accessories" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Found Location</label>
                                <select name="loc_id" class="form-select">
                                    <?php foreach ($locations as $loc): ?>
                                        <option value="<?= $loc['loc_id'] ?>"><?= htmlspecialchars($loc['building_name'] . ' — ' . $loc['floor_room']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="add_found" class="btn btn-success w-100 fw-semibold">
                                <i class="bi bi-save me-1"></i> Save Found Item
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <span><i class="bi bi-person-vcard-fill text-warning me-2"></i> Issue Visitor Gate Pass</span>
                        <span class="badge bg-warning text-dark">TRIGGER PROTECTED</span>
                    </div>
                    <div class="p-4">
                        <form method="POST">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Visitor Full Name</label>
                                    <input name="visitor_name" placeholder="e.g., Tanvir Hasan" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Phone / NID</label>
                                    <input name="nid_or_phone" placeholder="01512345682 (Trigger test)" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Host EWU ID (Student/Faculty/Staff)</label>
                                <input name="host_user_id" placeholder="e.g., FAC-CSE-09 or 2023-1-60-011" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Purpose of Visit</label>
                                <input name="purpose" placeholder="e.g., Guardian Visit / Seminar Guest" class="form-control" required>
                            </div>
                            <button type="submit" name="add_pass" class="btn btn-ewu w-100">
                                <i class="bi bi-shield-check me-1"></i> Issue Gate Pass
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABLE 1: FOUND ITEMS INVENTORY -->
        <div class="panel-card mb-4">
            <div class="panel-header">
                <span><i class="bi bi-archive-fill text-warning me-2"></i> Found Items Inventory</span>
                <span class="badge bg-light text-dark">READ • UPDATE • DELETE</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>ID</th><th>Item Name</th><th>Category</th><th>Found Location</th><th>Date</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($found_items as $i): ?>
                        <tr>
                            <td class="fw-bold">#<?= $i['item_id'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($i['item_name']) ?></td>
                            <td><span class="badge bg-secondary bg-opacity-10 text-dark border"><?= htmlspecialchars($i['category']) ?></span></td>
                            <td><?= htmlspecialchars($i['building_name'] . ' (' . $i['floor_room'] . ')') ?></td>
                            <td><?= htmlspecialchars($i['found_date']) ?></td>
                            <td>
                                <?php if ($i['status'] === 'Unclaimed'): ?>
                                    <span class="badge bg-warning text-dark">Unclaimed</span>
                                <?php elseif ($i['status'] === 'Claimed'): ?>
                                    <span class="badge bg-success">Claimed</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Archived</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $i['item_id'] ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <a href="?delete_found=<?= $i['item_id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this item permanently?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Modal for Full CRUD -->
                        <div class="modal fade" id="editModal<?= $i['item_id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                    <div class="modal-header bg-dark text-white">
                                        <h6 class="modal-title">Update Found Item #<?= $i['item_id'] ?></h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="edit_item_id" value="<?= $i['item_id'] ?>">
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold">Item Name</label>
                                            <input name="edit_item_name" value="<?= htmlspecialchars($i['item_name']) ?>" class="form-control" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold">Category</label>
                                            <input name="edit_category" value="<?= htmlspecialchars($i['category']) ?>" class="form-control" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold">Location</label>
                                            <select name="edit_loc_id" class="form-select">
                                                <?php foreach ($locations as $loc): ?>
                                                    <option value="<?= $loc['loc_id'] ?>" <?= $loc['loc_id'] == $i['loc_id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($loc['building_name'] . ' - ' . $loc['floor_room']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold">Status</label>
                                            <select name="edit_status" class="form-select">
                                                <option value="Unclaimed" <?= $i['status'] === 'Unclaimed' ? 'selected' : '' ?>>Unclaimed</option>
                                                <option value="Claimed" <?= $i['status'] === 'Claimed' ? 'selected' : '' ?>>Claimed</option>
                                                <option value="Archived" <?= $i['status'] === 'Archived' ? 'selected' : '' ?>>Archived</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" name="update_found" class="btn btn-ewu btn-sm">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TABLE 2: CLAIM REQUESTS -->
        <?php
        $claims = $pdo->query("SELECT c.*, u.full_name, f.item_name FROM CLAIM_REQUEST c JOIN CAMPUS_USER u ON c.user_id = u.user_id JOIN FOUND_ITEM f ON c.item_id = f.item_id ORDER BY c.claim_id DESC")->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div class="panel-card mb-4">
            <div class="panel-header">
                <span><i class="bi bi-clipboard-check-fill text-warning me-2"></i> Ownership Claim Requests</span>
                <span class="badge bg-warning text-dark">AUTO-REJECT TRIGGER ON APPROVE</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Claim ID</th><th>Item</th><th>Claimant</th><th>Ownership Proof</th><th>Status</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($claims as $c): ?>
                        <tr>
                            <td class="fw-bold">#<?= $c['claim_id'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($c['item_name']) ?></td>
                            <td><?= htmlspecialchars($c['full_name']) ?></td>
                            <td><?= htmlspecialchars($c['proof_details']) ?></td>
                            <td>
                                <?php if ($c['claim_status'] === 'Pending'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php elseif ($c['claim_status'] === 'Approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($c['claim_status'] === 'Pending'): ?>
                                    <a href="?approve_claim=<?= $c['claim_id'] ?>" class="btn btn-success btn-sm">
                                        <i class="bi bi-check2-circle me-1"></i> Approve
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Processed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TABLE 3: VISITOR GATE PASSES -->
        <?php
        $passes = $pdo->query("SELECT * FROM VISITOR_PASS ORDER BY pass_id DESC")->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div class="panel-card">
            <div class="panel-header">
                <span><i class="bi bi-door-open-fill text-warning me-2"></i> Visitor Gate Pass Log</span>
                <span class="badge bg-light text-dark">ENTRY &amp; EXIT TRACKING</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Pass ID</th><th>Visitor Name</th><th>Phone / NID</th><th>Host ID</th><th>Purpose</th><th>Entry Time</th><th>Exit Status</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($passes as $p): ?>
                        <tr>
                            <td class="fw-bold">#<?= $p['pass_id'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($p['visitor_name']) ?></td>
                            <td><code><?= htmlspecialchars($p['nid_or_phone']) ?></code></td>
                            <td><?= htmlspecialchars($p['host_user_id']) ?></td>
                            <td><?= htmlspecialchars($p['purpose']) ?></td>
                            <td><?= htmlspecialchars($p['entry_time']) ?></td>
                            <td>
                                <?php if ($p['exit_time']): ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($p['exit_time']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inside Campus</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (!$p['exit_time']): ?>
                                    <a href="?checkout_pass=<?= $p['pass_id'] ?>" class="btn btn-warning btn-sm fw-semibold">
                                        <i class="bi bi-box-arrow-right me-1"></i> Mark Exit
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Checked Out</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- CAMPUS USER VIEW -->
        <div class="panel-card">
            <div class="panel-header">
                <span><i class="bi bi-search text-warning me-2"></i> Found Items at EWU Security Desk</span>
                <span class="badge bg-light text-dark">SUBMIT CLAIM</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>ID</th><th>Item</th><th>Category</th><th>Found Location</th><th>Date</th><th>Status</th><th>Claim Item</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($found_items as $i): ?>
                        <tr>
                            <td class="fw-bold">#<?= $i['item_id'] ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($i['item_name']) ?></td>
                            <td><?= htmlspecialchars($i['category']) ?></td>
                            <td><?= htmlspecialchars($i['building_name'] . ' (' . $i['floor_room'] . ')') ?></td>
                            <td><?= htmlspecialchars($i['found_date']) ?></td>
                            <td>
                                <span class="badge <?= $i['status'] === 'Unclaimed' ? 'bg-warning text-dark' : 'bg-success' ?>">
                                    <?= $i['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($i['status'] === 'Unclaimed'): ?>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="item_id" value="<?= $i['item_id'] ?>">
                                        <input name="proof" placeholder="Describe proof (color, serial, marks)..." class="form-control form-control-sm" required>
                                        <button type="submit" name="submit_claim" class="btn btn-ewu btn-sm">Claim</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small"><i class="bi bi-lock-fill"></i> Already Claimed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>