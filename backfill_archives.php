<?php
/**
 * backfill_archives.php — Run ONCE, then delete.
 * Place at: inven/backfill_archives.php
 * Open: localhost/inven/backfill_archives.php
 */
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('<h2 style="color:red;font-family:sans-serif">Access denied. <a href="index.php">Log in as admin first.</a></h2>');
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auto_archive_hook.php';

$result   = $conn->query("SELECT id, req_number, status FROM section_requests ORDER BY id ASC");
$requests = [];
while ($row = $result->fetch_assoc()) $requests[] = $row;
$total = count($requests);

$done = 0; $errors = [];
foreach ($requests as $req) {
    $trigger = 'submitted';
    if (in_array($req['status'], ['Received', 'Rejected', 'Cancelled'])) $trigger = 'received';
    elseif ($req['status'] === 'Approved') $trigger = 'approved';

    try {
        autoArchive($conn, (int)$req['id'], $trigger);
        $done++;
    } catch (Throwable $e) {
        $errors[] = "#{$req['id']} {$req['req_number']}: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Archive Backfill — DPWH</title>
<style>
body{font-family:'Segoe UI',sans-serif;max-width:700px;margin:40px auto;padding:0 20px;background:#f4f7fb}
.card{background:#fff;border-radius:14px;padding:28px 32px;box-shadow:0 4px 20px rgba(0,0,0,.08)}
h2{color:#071A33;margin-bottom:6px}
.sub{color:#8593AB;font-size:13px;margin-bottom:24px}
.stat{display:flex;gap:20px;margin-bottom:24px}
.stat-box{flex:1;background:#F4F7FB;border-radius:10px;padding:16px;text-align:center}
.stat-num{font-size:32px;font-weight:800;color:#071A33}
.stat-lbl{font-size:11px;color:#8593AB;font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-top:4px}
.ok{color:#16A34A}.err{color:#DC2626}
.msg{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:16px}
.msg.success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.msg.warning{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.error-list{background:#fee2e2;border-radius:8px;padding:12px 16px;font-size:12px;font-family:monospace;color:#b91c1c;max-height:240px;overflow-y:auto}
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;background:#071A33;color:#fff;border-radius:10px;text-decoration:none;font-size:13px;font-weight:600;margin-top:16px}
.btn:hover{background:#13427C}
.warn-box{margin-top:20px;padding:12px 16px;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;font-size:12px;color:#856404}
code{background:#eee;padding:2px 6px;border-radius:4px;font-size:11px}
</style>
</head>
<body>
<div class="card">
    <h2>✅ Archive Backfill Complete</h2>
    <div class="sub">All existing requests have been processed.</div>

    <div class="stat">
        <div class="stat-box">
            <div class="stat-num"><?= $total ?></div>
            <div class="stat-lbl">Total Requests</div>
        </div>
        <div class="stat-box">
            <div class="stat-num ok"><?= $done ?></div>
            <div class="stat-lbl">Successfully Archived</div>
        </div>
        <div class="stat-box">
            <div class="stat-num err"><?= count($errors) ?></div>
            <div class="stat-lbl">Errors</div>
        </div>
    </div>

    <?php if ($done === $total): ?>
        <div class="msg success">🎉 All <?= $total ?> requests archived! Go to <strong>Request Archives</strong> in the sidebar to see them.</div>
    <?php else: ?>
        <div class="msg warning">⚠️ <?= $done ?> of <?= $total ?> archived. <?= count($errors) ?> failed — see errors below.</div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="error-list"><?= implode("<br>", array_map('htmlspecialchars', $errors)) ?></div>
    <?php endif; ?>

    <div class="warn-box">
        ⚠️ <strong>Delete this file after use:</strong><br>
        <code>C:\xampp\htdocs\inven\backfill_archives.php</code>
    </div>

    <a href="index.php" class="btn">← Back to Dashboard</a>
</div>
</body>
</html>