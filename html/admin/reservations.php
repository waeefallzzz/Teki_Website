<?php
// ============================================================
//  admin/reservations.php — Admin panel for Teki Monkey Studio
//  Simple password-protected page to view & manage bookings.
//  Access: http://localhost/teki-monkey/admin/reservations.php
// ============================================================

session_start();

// ── Simple admin password (change this!) ──
// For production, use a hashed password and a proper user table.
define('ADMIN_PASSWORD', 'tekimonkey2026');

// ── Handle login ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_pass'])) {
    if ($_POST['admin_pass'] === ADMIN_PASSWORD) {
        $_SESSION['teki_admin'] = true;
    } else {
        $login_error = 'Incorrect password.';
    }
}

// ── Handle logout ──
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: reservations.php');
    exit;
}

// ── Redirect if not logged in ──
$logged_in = !empty($_SESSION['teki_admin']);

// ── Handle status update (mark as confirmed / cancelled) ──
if ($logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    require_once __DIR__ . '/../../config.php';
    $allowed_statuses = ['pending', 'proof_uploaded', 'confirmed', 'cancelled'];
    $new_status = $_POST['new_status'] ?? '';
    $res_id     = (int)($_POST['res_id'] ?? 0);

    if (in_array($new_status, $allowed_statuses, true) && $res_id > 0) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("UPDATE reservations SET payment_status = :status WHERE id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $res_id]);
        $update_msg = 'Status updated successfully.';
    }
}

// ── Fetch reservations if logged in ──
$reservations = [];
if ($logged_in) {
    require_once __DIR__ . '/../../config.php';
    $pdo = getDB();

    // Filter by status
    $filter_status = $_GET['status'] ?? '';
    $allowed_statuses = ['pending', 'proof_uploaded', 'confirmed', 'cancelled'];

    if ($filter_status && in_array($filter_status, $allowed_statuses, true)) {
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE payment_status = :s ORDER BY session_date ASC, session_time ASC");
        $stmt->execute([':s' => $filter_status]);
    } else {
        $stmt = $pdo->query("SELECT * FROM reservations ORDER BY session_date ASC, session_time ASC");
    }
    $reservations = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teki Monkey — Admin</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', sans-serif; background: #0d0d0d; color: #ddd; min-height: 100vh; }
    /* Login */
    .login-wrap { display:flex; justify-content:center; align-items:center; min-height:100vh; }
    .login-box { background:#1a1a1a; border:1px solid #333; border-radius:12px; padding:36px; width:320px; text-align:center; }
    .login-box h2 { color:#FAC601; font-size:22px; margin-bottom:20px; }
    .login-box input { width:100%; padding:11px; border-radius:8px; border:1.5px solid #333; background:#242424; color:white; font-size:15px; margin-bottom:14px; }
    .login-box button { width:100%; padding:12px; background:#FAC601; color:#000; border:none; border-radius:8px; font-size:16px; font-weight:700; cursor:pointer; }
    .login-error { color:#F62917; font-size:13px; margin-bottom:10px; }
    /* Admin layout */
    header.admin { background:#1a1a1a; border-bottom:3px solid #FAC601; padding:14px 28px; display:flex; justify-content:space-between; align-items:center; }
    header.admin h1 { color:#FAC601; font-size:20px; }
    header.admin a { color:#aaa; font-size:13px; text-decoration:none; }
    .container { padding:28px; }
    /* Filters */
    .filters { margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .filters a { padding:8px 18px; border-radius:20px; border:1.5px solid #333; color:#888; font-size:13px; text-decoration:none; }
    .filters a.active, .filters a:hover { border-color:#FAC601; color:#FAC601; }
    /* Stats bar */
    .stats { display:flex; gap:16px; margin-bottom:22px; flex-wrap:wrap; }
    .stat-card { background:#1a1a1a; border-radius:10px; padding:14px 22px; border:1px solid #333; text-align:center; min-width:110px; }
    .stat-card .num { font-size:28px; font-weight:700; color:#FAC601; }
    .stat-card .lbl { font-size:11px; color:#666; margin-top:2px; }
    /* Table */
    .table-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; font-size:13px; }
    th { background:#1a1a1a; color:#FAC601; padding:12px 14px; text-align:left; white-space:nowrap; border-bottom:2px solid #333; }
    td { padding:11px 14px; border-bottom:1px solid #222; vertical-align:middle; }
    tr:hover td { background:#161616; }
    /* Status badges */
    .badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; letter-spacing:0.4px; }
    .badge-pending        { background:rgba(250,198,1,0.15);   color:#FAC601; border:1px solid #FAC601; }
    .badge-proof_uploaded { background:rgba(9,168,239,0.15);   color:#09A8EF; border:1px solid #09A8EF; }
    .badge-confirmed      { background:rgba(156,175,136,0.15); color:#9CAF88; border:1px solid #9CAF88; }
    .badge-cancelled      { background:rgba(246,41,23,0.15);   color:#F62917; border:1px solid #F62917; }
    /* Status update form */
    .status-form select { background:#242424; color:white; border:1px solid #333; border-radius:6px; padding:5px 8px; font-size:12px; }
    .status-form button { background:#FAC601; color:#000; border:none; border-radius:6px; padding:5px 10px; font-size:12px; cursor:pointer; font-weight:700; margin-left:4px; }
    /* Proof image */
    .proof-link { color:#09A8EF; font-size:12px; text-decoration:underline; }
    .no-data { text-align:center; padding:40px; color:#444; }
    .msg-ok { color:#9CAF88; margin-bottom:16px; font-size:14px; }
</style>
</head>
<body>

<?php if (!$logged_in): ?>
<!-- ── LOGIN FORM ── -->
<div class="login-wrap">
  <div class="login-box">
    <h2>🎸 Admin Login</h2>
    <?php if (!empty($login_error)): ?>
      <p class="login-error"><?= htmlspecialchars($login_error) ?></p>
    <?php endif; ?>
    <form method="POST">
      <input type="password" name="admin_pass" placeholder="Enter admin password" autofocus>
      <button type="submit">LOG IN</button>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ── ADMIN PANEL ── -->
<header class="admin">
  <h1>🎸 Teki Monkey — Reservations Admin</h1>
  <a href="?logout=1">Logout</a>
</header>

<div class="container">

  <?php if (!empty($update_msg)): ?>
    <p class="msg-ok">✓ <?= htmlspecialchars($update_msg) ?></p>
  <?php endif; ?>

  <?php
  // ── Stats ──
  $pdo = getDB();
  $counts = $pdo->query(
    "SELECT payment_status, COUNT(*) as cnt FROM reservations GROUP BY payment_status"
  )->fetchAll();
  $stat = ['pending'=>0,'proof_uploaded'=>0,'confirmed'=>0,'cancelled'=>0,'total'=>0];
  foreach ($counts as $c) {
    if (isset($stat[$c['payment_status']])) $stat[$c['payment_status']] = $c['cnt'];
    $stat['total'] += $c['cnt'];
  }
  ?>

  <div class="stats">
    <div class="stat-card"><div class="num"><?= $stat['total'] ?></div><div class="lbl">TOTAL</div></div>
    <div class="stat-card"><div class="num"><?= $stat['pending'] ?></div><div class="lbl">PENDING</div></div>
    <div class="stat-card"><div class="num"><?= $stat['proof_uploaded'] ?></div><div class="lbl">PROOF UPLOADED</div></div>
    <div class="stat-card"><div class="num"><?= $stat['confirmed'] ?></div><div class="lbl">CONFIRMED</div></div>
    <div class="stat-card"><div class="num"><?= $stat['cancelled'] ?></div><div class="lbl">CANCELLED</div></div>
  </div>

  <!-- Filters -->
  <div class="filters">
    <strong style="color:#888; font-size:13px;">Filter:</strong>
    <a href="reservations.php" <?= empty($_GET['status']) ? 'class="active"' : '' ?>>All</a>
    <a href="?status=pending"        <?= ($_GET['status']??'')==='pending'        ? 'class="active"':'' ?>>Pending</a>
    <a href="?status=proof_uploaded" <?= ($_GET['status']??'')==='proof_uploaded' ? 'class="active"':'' ?>>Proof Uploaded</a>
    <a href="?status=confirmed"      <?= ($_GET['status']??'')==='confirmed'      ? 'class="active"':'' ?>>Confirmed</a>
    <a href="?status=cancelled"      <?= ($_GET['status']??'')==='cancelled'      ? 'class="active"':'' ?>>Cancelled</a>
  </div>

  <!-- Reservations Table -->
  <div class="table-wrap">
    <?php if (empty($reservations)): ?>
      <p class="no-data">No reservations found.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Booking Ref</th>
          <th>Date</th>
          <th>Time</th>
          <th>Duration</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Band / Artist</th>
          <th>Notes</th>
          <th>Payment Status</th>
          <th>Proof</th>
          <th>Created</th>
          <th>Update Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($reservations as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:#FAC601"><?= htmlspecialchars($r['booking_ref']) ?></strong></td>
          <td><?= htmlspecialchars($r['session_date']) ?></td>
          <td><?= htmlspecialchars($r['session_time']) ?></td>
          <td><?= htmlspecialchars($r['duration']) ?></td>
          <td><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></td>
          <td><?= htmlspecialchars($r['email']) ?></td>
          <td><?= htmlspecialchars($r['phone']) ?></td>
          <td><?= htmlspecialchars($r['band_name']) ?></td>
          <td style="max-width:150px; color:#666"><?= htmlspecialchars($r['notes'] ?: '—') ?></td>
          <td>
            <span class="badge badge-<?= htmlspecialchars($r['payment_status']) ?>">
              <?= strtoupper(str_replace('_',' ', $r['payment_status'])) ?>
            </span>
          </td>
          <td>
            <?php if ($r['proof_filename']): ?>
              <a class="proof-link"
                 href="../uploads/payment_proofs/<?= htmlspecialchars($r['proof_filename']) ?>"
                 target="_blank">View</a>
            <?php else: ?>
              <span style="color:#444">None</span>
            <?php endif; ?>
          </td>
          <td style="color:#555; white-space:nowrap"><?= htmlspecialchars($r['created_at']) ?></td>
          <td>
            <!-- Quick status update form -->
            <form class="status-form" method="POST" style="display:flex; align-items:center; gap:4px;">
              <input type="hidden" name="res_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="update_status" value="1">
              <select name="new_status">
                <option value="pending"        <?= $r['payment_status']==='pending'        ?'selected':'' ?>>Pending</option>
                <option value="proof_uploaded" <?= $r['payment_status']==='proof_uploaded' ?'selected':'' ?>>Proof Uploaded</option>
                <option value="confirmed"      <?= $r['payment_status']==='confirmed'      ?'selected':'' ?>>Confirmed</option>
                <option value="cancelled"      <?= $r['payment_status']==='cancelled'      ?'selected':'' ?>>Cancelled</option>
              </select>
              <button type="submit">✓</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php endif; ?>
</body>
</html>