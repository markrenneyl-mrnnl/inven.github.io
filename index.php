<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$fullname = htmlspecialchars($_SESSION['fullname'] ?? 'Administrator');
$username = htmlspecialchars($_SESSION['username']);

// Fetch supply officer info from settings table (graceful fallback)
$supply_name = '';
$supply_position = '';
$settingsRes = $conn->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('supply_officer_name','supply_officer_position')");
if ($settingsRes) {
    while ($sRow = $settingsRes->fetch_assoc()) {
        if ($sRow['setting_key'] === 'supply_officer_name')     $supply_name     = htmlspecialchars($sRow['setting_value'] ?? '');
        if ($sRow['setting_key'] === 'supply_officer_position') $supply_position = htmlspecialchars($sRow['setting_value'] ?? '');
    }
}

// Fetch sections from DB
$sections_result = $conn->query("SELECT DISTINCT section FROM users WHERE role='section_user' AND section IS NOT NULL ORDER BY section ASC");
$db_sections = [];
while ($row = $sections_result->fetch_assoc()) {
    $db_sections[] = $row['section'];
}

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    // Add section account
    if ($action === 'add_section') {
        $data = json_decode(file_get_contents('php://input'), true);
        $section_name = trim($data['section_name'] ?? '');
        $username_new = trim($data['username'] ?? '');
        $fullname_new = trim($data['fullname'] ?? '');
        $position_new = trim($data['position'] ?? '');
        $password_new = $data['password'] ?? '';
        
        if (!$section_name || !$username_new || !$password_new || !$fullname_new) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        
        // Check duplicate username
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username_new);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists.']);
            exit;
        }
        
        $hashed = password_hash($password_new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, plain_password, role, section, fullname, position) VALUES (?, ?, ?, 'section_user', ?, ?, ?)");
        $stmt->bind_param("ssssss", $username_new, $hashed, $password_new, $section_name, $fullname_new, $position_new);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Section account created.', 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
        exit;
    }

    // Delete user
    if ($action === 'delete_user') {
        $data     = json_decode(file_get_contents('php://input'), true);
        $id       = intval($data['id'] ?? 0);
        $fullname = trim($data['fullname'] ?? '');
        if ($id === 1) { echo json_encode(['success'=>false,'message'=>'Cannot delete main admin.']); exit; }
        if (!$fullname) {
            $uq = $conn->prepare("SELECT fullname FROM users WHERE id=? LIMIT 1");
            if ($uq) { $uq->bind_param("i",$id); $uq->execute(); $uq->bind_result($fn); $uq->fetch(); $uq->close(); $fullname = $fn ?? ''; }
        }
        // Get requests by this user
        $reqIds = [];
        $rq = $conn->prepare("SELECT id FROM section_requests WHERE requested_by=?");
        if ($rq && $fullname) {
            $rq->bind_param("s",$fullname); $rq->execute();
            $rres = $rq->get_result();
            while ($rrow = $rres->fetch_assoc()) $reqIds[] = (int)$rrow['id'];
            $rq->close();
        }
        // Delete archive files + records
        if (!empty($reqIds)) {
            $pl = implode(',',array_fill(0,count($reqIds),'?'));
            $tp = str_repeat('i',count($reqIds));
            $aq = $conn->prepare("SELECT file_path FROM request_archives WHERE request_id IN ($pl)");
            if ($aq) {
                $aq->bind_param($tp,...$reqIds); $aq->execute();
                $ares = $aq->get_result();
                while ($arow = $ares->fetch_assoc()) {
                    $fp = realpath(__DIR__).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$arow['file_path']);
                    if (file_exists($fp)) @unlink($fp);
                }
                $aq->close();
            }
            $dq = $conn->prepare("DELETE FROM request_archives WHERE request_id IN ($pl)");
            if ($dq) { $dq->bind_param($tp,...$reqIds); $dq->execute(); $dq->close(); }
            $drq = $conn->prepare("DELETE FROM section_requests WHERE requested_by=?");
            if ($drq) { $drq->bind_param("s",$fullname); $drq->execute(); $drq->close(); }
        }
        // Delete user archive folder
        $safeUser = trim(str_replace(' ','_',preg_replace('/[^a-zA-Z0-9_\-\. ]/','', $fullname)));
        $uf = realpath(__DIR__.'/Request_Archives/Users').DIRECTORY_SEPARATOR.$safeUser;
        if (is_dir($uf)) { foreach(glob($uf.'/*') as $f) @unlink($f); @rmdir($uf); }
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role!='admin'");
        $stmt->bind_param("i",$id); $stmt->execute();
        echo json_encode(['success'=>true,'requests_deleted'=>count($reqIds)]);
        exit;
    }

    // Edit user
    if ($action === 'edit_user') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $fullname_e = trim($data['fullname'] ?? '');
        $section_e = trim($data['section'] ?? '');
        $position_e = trim($data['position'] ?? '');
        $stmt = $conn->prepare("UPDATE users SET fullname=?, section=?, position=? WHERE id=?");
        $stmt->bind_param("sssi", $fullname_e, $section_e, $position_e, $id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        exit;
    }

    // Reset password
    if ($action === 'reset_pw') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $new_pw = $data['password'] ?? '';
        if (strlen($new_pw) < 4) { echo json_encode(['success' => false, 'message' => 'Password too short.']); exit; }
        $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=?, plain_password=? WHERE id=?");
        $stmt->bind_param("ssi", $hashed, $new_pw, $id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        exit;
    }

    // Save supply officer settings
    if ($action === 'save_settings') {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = trim($data['supply_officer_name'] ?? '');
        $pos  = trim($data['supply_officer_position'] ?? '');
        // Upsert both keys
        foreach ([['supply_officer_name', $name], ['supply_officer_position', $pos]] as [$key, $val]) {
            $st = $conn->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
            $st->bind_param("sss", $key, $val, $val);
            $st->execute();
        }
        echo json_encode(['success' => true]);
        exit;
    }

    // Get all users (for Users table)
    if ($action === 'get_users') {
        $result = $conn->query("SELECT id, username, fullname, role, section, position, plain_password FROM users ORDER BY role DESC, fullname ASC");
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        echo json_encode(['success' => true, 'data' => $users]);
        exit;
    }

    // Get sections with user count
    if ($action === 'get_sections') {
        $result = $conn->query("SELECT u.section, COUNT(*) as user_count, GROUP_CONCAT(u.username SEPARATOR ', ') as usernames 
            FROM users u WHERE u.role='section_user' AND u.section IS NOT NULL 
            GROUP BY u.section ORDER BY u.section ASC");
        $sections = [];
        while ($row = $result->fetch_assoc()) $sections[] = $row;
        echo json_encode(['success' => true, 'data' => $sections]);
        exit;
    }

    // Delete section — removes users, requests, archives, and folder
    if ($action === 'delete_section') {
        $data    = json_decode(file_get_contents('php://input'), true);
        $section = trim($data['section'] ?? '');
        if (!$section) { echo json_encode(['success'=>false,'message'=>'Section required']); exit; }
        // Get all request IDs for this section
        $reqIds = [];
        $rq = $conn->prepare("SELECT id FROM section_requests WHERE section=?");
        if ($rq) {
            $rq->bind_param("s",$section); $rq->execute();
            $rres = $rq->get_result();
            while ($rrow = $rres->fetch_assoc()) $reqIds[] = (int)$rrow['id'];
            $rq->close();
        }
        // Delete archive files + DB records
        if (!empty($reqIds)) {
            $pl = implode(',', array_fill(0,count($reqIds),'?'));
            $tp = str_repeat('i',count($reqIds));
            $aq = $conn->prepare("SELECT file_path FROM request_archives WHERE request_id IN ($pl)");
            if ($aq) {
                $aq->bind_param($tp,...$reqIds); $aq->execute();
                $ares = $aq->get_result();
                while ($arow = $ares->fetch_assoc()) {
                    $fp = realpath(__DIR__).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$arow['file_path']);
                    if (file_exists($fp)) @unlink($fp);
                }
                $aq->close();
            }
            $dq = $conn->prepare("DELETE FROM request_archives WHERE request_id IN ($pl)");
            if ($dq) { $dq->bind_param($tp,...$reqIds); $dq->execute(); $dq->close(); }
            $drq = $conn->prepare("DELETE FROM section_requests WHERE section=?");
            if ($drq) { $drq->bind_param("s",$section); $drq->execute(); $drq->close(); }
        }
        // Delete section archive folder
        $safeSec = trim(str_replace(' ','_',preg_replace('/[^a-zA-Z0-9_\-\. ]/','', $section)));
        $secFolder = realpath(__DIR__.'/Request_Archives/Section').DIRECTORY_SEPARATOR.$safeSec;
        if (is_dir($secFolder)) { foreach(glob($secFolder.'/*') as $f) @unlink($f); @rmdir($secFolder); }
        // Delete users in section
        $stmt = $conn->prepare("DELETE FROM users WHERE section=? AND role='section_user'");
        $stmt->bind_param("s", $section); $stmt->execute();
        echo json_encode(['success' => true, 'requests_deleted' => count($reqIds)]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    if ($action === 'get_users') {
        $result = $conn->query("SELECT id, username, fullname, role, section, position, plain_password FROM users ORDER BY role DESC, fullname ASC");
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        echo json_encode(['success' => true, 'data' => $users]);
        exit;
    }

    if ($action === 'get_sections') {
        $result = $conn->query("SELECT u.section, COUNT(*) as user_count, GROUP_CONCAT(u.username SEPARATOR ', ') as usernames 
            FROM users u WHERE u.role='section_user' AND u.section IS NOT NULL 
            GROUP BY u.section ORDER BY u.section ASC");
        $sections = [];
        while ($row = $result->fetch_assoc()) $sections[] = $row;
        echo json_encode(['success' => true, 'data' => $sections]);
        exit;
    }

    if ($action === 'get_settings') {
        $result = $conn->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('supply_officer_name','supply_officer_position')");
        $s = ['supply_officer_name'=>'','supply_officer_position'=>''];
        if ($result) { while ($row = $result->fetch_assoc()) $s[$row['setting_key']] = $row['setting_value']; }
        echo json_encode(['success'=>true,'data'=>$s]);
        exit;
    }

    if ($action === 'get_category_stats') {
        $result = $conn->query("
            SELECT c.id, c.name, c.description,
                   COUNT(i.id) AS total_items,
                   COALESCE(SUM(i.quantity), 0) AS total_qty,
                   SUM(CASE WHEN i.quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock,
                   SUM(CASE WHEN i.quantity > 0 AND i.quantity <= i.reorder_level THEN 1 ELSE 0 END) AS low_stock,
                   SUM(CASE WHEN i.quantity > i.reorder_level THEN 1 ELSE 0 END) AS in_stock,
                   MAX(i.created_at) AS last_added
            FROM categories c
            LEFT JOIN inventory i ON i.category = c.name
            GROUP BY c.id, c.name, c.description
            ORDER BY c.name ASC
        ");
        $cats = [];
        if ($result) { while ($row = $result->fetch_assoc()) $cats[] = $row; }
        // Also fetch uncategorized
        $other = $conn->query("
            SELECT COUNT(*) AS total_items, COALESCE(SUM(quantity),0) AS total_qty,
                   SUM(CASE WHEN quantity=0 THEN 1 ELSE 0 END) AS out_of_stock,
                   SUM(CASE WHEN quantity>0 AND quantity<=reorder_level THEN 1 ELSE 0 END) AS low_stock,
                   SUM(CASE WHEN quantity>reorder_level THEN 1 ELSE 0 END) AS in_stock
            FROM inventory
            WHERE category NOT IN (SELECT name FROM categories) OR category IS NULL
        ");
        if ($other) {
            $oRow = $other->fetch_assoc();
            if ($oRow && intval($oRow['total_items']) > 0) {
                $oRow['id'] = 0; $oRow['name'] = 'Others'; $oRow['description'] = 'Items not classified under a specific category.';
                $cats[] = $oRow;
            }
        }
        echo json_encode(['success' => true, 'data' => $cats]);
        exit;
    }

    if ($action === 'get_category_items') {
        $cat = $_GET['cat'] ?? '';
        $stmt = $conn->prepare("SELECT * FROM inventory WHERE category = ? ORDER BY item_name ASC");
        $stmt->bind_param("s", $cat);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        echo json_encode(['success' => true, 'data' => $rows, 'category' => $cat]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DPWH Inventory System — Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* ============================================================
           DPWH INVENTORY — ADMIN CONSOLE
           Enterprise theme · matches the secure sign-in portal
           Plus Jakarta Sans (display) + Inter (UI) · navy / white / orange
           ============================================================ */
        :root {
            /* Brand navy */
            --navy:        #071A33;
            --navy-900:    #071A33;
            --navy-mid:    #0A2342;
            --navy-light:  #13427C;
            --navy-500:    #1C5AA6;
            --navy-300:    #5B8BC9;

            /* Accent orange */
            --orange:       #F97316;
            --orange-light: #FB923C;
            --orange-600:   #E25A00;
            --gold:         #F5A623;

            /* Neutrals */
            --white:    #FFFFFF;
            --bg:       #EEF2F8;
            --card:     #FFFFFF;
            --gray-100: #F4F7FB;
            --gray-200: #E3E9F2;
            --gray-400: #8593AB;
            --gray-600: #5A6A85;
            --gray-800: #1B2A44;

            --success: #16A34A;
            --danger:  #DC2626;
            --warning: #D97706;
            --info:    #1C5AA6;

            --sidebar-w: 274px;
            --ease: cubic-bezier(.16,.84,.44,1);
            --shadow-sm: 0 1px 2px rgba(11,27,51,.06), 0 2px 8px rgba(11,27,51,.04);
            --shadow-md: 0 8px 28px -12px rgba(11,27,51,.18);
            --radius: 18px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background:
                radial-gradient(120% 80% at 100% 0%, rgba(28,90,166,.06) 0%, transparent 50%),
                var(--bg);
            color: var(--gray-800);
            -webkit-font-smoothing: antialiased;
        }
        @media (prefers-reduced-motion: reduce){
            *,*::before,*::after{ animation-duration:.001ms !important; transition-duration:.001ms !important; }
        }
        h1,h2,h3,h4,.stat-num,.brand-text h3 { font-family: 'Plus Jakarta Sans', sans-serif; }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: var(--sidebar-w);
            background:
                radial-gradient(120% 50% at 0% 0%, var(--navy-light) 0%, transparent 60%),
                linear-gradient(180deg, var(--navy-mid) 0%, var(--navy-900) 100%);
            position: fixed; left: 0; top: 0; bottom: 0;
            display: flex; flex-direction: column; z-index: 100;
            box-shadow: 4px 0 30px rgba(7,26,51,.25);
            border-right: 1px solid rgba(255,255,255,.06);
            overflow: hidden;
        }
        .sidebar-brand {
            padding: 22px 20px; border-bottom: 1px solid rgba(255,255,255,.07);
            display: flex; align-items: center; gap: 13px;
        }
        .sidebar-brand .brand-icon, .brand-icon {
            width: 48px; height: 48px;
            background: transparent;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; overflow: hidden;
            animation: logoFloat 4s ease-in-out infinite;
            filter: drop-shadow(0 0 8px rgba(245,166,35,.25));
        }
        .brand-icon img {
            width: 48px; height: 48px;
            object-fit: contain;
            border-radius: 10px;
        }
        @keyframes logoFloat {
            0%,100% { transform: translateY(0);    filter: drop-shadow(0 0 6px rgba(245,166,35,.2)); }
            50%      { transform: translateY(-3px); filter: drop-shadow(0 0 14px rgba(245,166,35,.45)); }
        }
        .sidebar-brand .brand-text h3, .brand-text h3 { font-size: 14px; font-weight: 700; color: #fff; line-height: 1.2; letter-spacing:.2px; }
        .sidebar-brand .brand-text p, .brand-text p { font-size: 10px; color: rgba(255,255,255,.42); margin-top: 3px; }

        .sidebar-user {
            margin: 16px 14px;
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 14px; padding: 14px;
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar-avatar {
            width: 40px; height: 40px;
            background: linear-gradient(150deg, var(--orange), var(--orange-600));
            border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; color: #fff; flex-shrink: 0;
            box-shadow: 0 6px 16px -6px rgba(226,90,0,.6);
        }
        .sidebar-user-info h4, .su-name { font-size: 13px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px; }
        .sidebar-user-info .role-badge, .su-section {
            font-size: 9.5px; background: rgba(249,115,22,.18); color: var(--orange-light);
            padding: 2px 9px; border-radius: 20px; font-weight: 700; letter-spacing: .6px;
            margin-top: 4px; display: inline-block; text-transform: uppercase;
        }
        .su-section { background: rgba(255,255,255,.08); color: rgba(255,255,255,.6); max-width:155px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

        .sidebar-nav { flex: 1; overflow-y: auto; padding: 10px 0; }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.12); border-radius: 2px; }
        .nav-section-label, .nav-label {
            font-size: 9.5px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.6px; color: rgba(255,255,255,.3); padding: 16px 22px 7px;
        }
        .nav-item { margin: 2px 12px; }
        .nav-link {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; color: rgba(255,255,255,.62);
            text-decoration: none; border-radius: 11px;
            font-size: 13.5px; font-weight: 500; cursor: pointer;
            transition: all .2s var(--ease); user-select: none;
            position: relative; border: 1px solid transparent;
        }
        .nav-link i { width: 18px; font-size: 15px; flex-shrink: 0; }
        .nav-link:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-link.active {
            background: linear-gradient(135deg, rgba(249,115,22,.22), rgba(249,115,22,.08));
            color: var(--orange-light);
            border-color: rgba(249,115,22,.28);
        }
        .nav-link.active::before {
            content: ""; position: absolute; left: -12px; top: 50%; transform: translateY(-50%);
            width: 3px; height: 22px; border-radius: 3px;
            background: linear-gradient(180deg, var(--orange), var(--orange-light));
        }
        .nav-link.active i { color: var(--orange-light); }
        .nav-badge {
            margin-left: auto; background: var(--danger); color: #fff;
            border-radius: 10px; padding: 2px 8px; font-size: 10px; font-weight: 700;
            display: none; box-shadow: 0 0 0 3px rgba(220,38,38,.18);
            cursor: default; position: relative;
            animation: badgePulse 2s infinite;
        }
        @keyframes badgePulse {
            0%,100% { box-shadow: 0 0 0 3px rgba(220,38,38,.18); }
            50%      { box-shadow: 0 0 0 6px rgba(220,38,38,.28), 0 0 12px rgba(220,38,38,.3); }
        }

        /* ===== PENDING REQUESTS TOOLTIP ===== */
        #req-tooltip {
            position: fixed;
            left: calc(var(--sidebar-w) + 10px);
            top: 0;
            z-index: 500;
            background: #fff;
            border: 1px solid var(--gray-200);
            border-radius: 16px;
            box-shadow: 0 20px 60px -12px rgba(7,26,51,.28), 0 4px 16px rgba(7,26,51,.1);
            width: 320px;
            overflow: hidden;
            pointer-events: none;
            opacity: 0;
            transform: translateX(-8px);
            transition: opacity .18s ease, transform .18s ease;
        }
        #req-tooltip.visible {
            opacity: 1;
            transform: translateX(0);
        }
        #req-tooltip .rtt-header {
            background: linear-gradient(135deg, var(--danger), #b91c1c);
            color: #fff;
            padding: 12px 16px;
            font-size: 12px;
            font-weight: 700;
            display: flex; align-items: center; gap: 8px;
        }
        #req-tooltip .rtt-header i { font-size: 13px; }
        #req-tooltip .rtt-list {
            max-height: 280px;
            overflow-y: auto;
            padding: 8px 0;
        }
        #req-tooltip .rtt-item {
            display: flex; align-items: flex-start; gap: 11px;
            padding: 10px 16px;
            border-bottom: 1px solid var(--gray-200);
            transition: background .15s;
        }
        #req-tooltip .rtt-item:last-child { border-bottom: none; }
        #req-tooltip .rtt-icon {
            width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
            background: rgba(220,38,38,.1); color: var(--danger);
            display: flex; align-items: center; justify-content: center;
            font-size: 13px;
        }
        #req-tooltip .rtt-body { flex: 1; min-width: 0; }
        #req-tooltip .rtt-section {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .6px; color: var(--gray-400); margin-bottom: 2px;
        }
        #req-tooltip .rtt-name {
            font-size: 13px; font-weight: 700; color: var(--navy-mid);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        #req-tooltip .rtt-desig {
            font-size: 11px; color: var(--gray-600); margin-top: 1px;
        }
        #req-tooltip .rtt-meta {
            font-size: 10px; color: var(--gray-400); margin-top: 3px;
        }
        #req-tooltip .rtt-footer {
            padding: 9px 16px; background: var(--gray-100);
            font-size: 11px; color: var(--gray-400); text-align: center;
            font-weight: 600;
        }

        .sidebar-footer { padding: 14px; border-top: 1px solid rgba(255,255,255,.07); }
        .logout-btn-sidebar, .logout-btn {
            width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px;
            padding: 11px 14px;
            background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.22);
            color: #fca5a5; border-radius: 11px;
            font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all .2s var(--ease);
        }
        .logout-btn-sidebar:hover, .logout-btn:hover { background: rgba(239,68,68,.2); color: #fff; }

        /* ===== MAIN ===== */
        .main-content, .main {
            margin-left: var(--sidebar-w); padding: 26px; min-height: 100vh;
            animation: fadeIn .5s var(--ease) both;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .topbar {
            display: flex; align-items: center; justify-content: space-between;
            background: rgba(255,255,255,.85); backdrop-filter: blur(12px);
            border: 1px solid var(--gray-200);
            padding: 16px 24px; border-radius: var(--radius); margin-bottom: 24px;
            box-shadow: var(--shadow-sm);
        }
        .page-breadcrumb, .page-info { display: flex; align-items: center; gap: 13px; }
        .page-breadcrumb .page-icon, .page-icon-wrap, .page-icon {
            width: 42px; height: 42px;
            background: linear-gradient(150deg, var(--navy-mid), var(--navy-light));
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 17px;
            box-shadow: 0 8px 18px -8px rgba(10,35,66,.5);
        }
        .page-breadcrumb h2, .page-info h2 { font-size: 19px; font-weight: 800; color: var(--navy-mid); letter-spacing: -.3px; }
        .page-breadcrumb p, .page-info p { font-size: 12px; color: var(--gray-400); margin-top: 1px; }
        .section-pill {
            display: flex; align-items: center; gap: 8px;
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            color: #fff; padding: 9px 16px; border-radius: 100px;
            font-size: 12.5px; font-weight: 600;
            box-shadow: 0 8px 18px -8px rgba(10,35,66,.5);
        }
        .section-pill i { color: var(--orange-light); }

        .module { display: none; animation: modIn .45s var(--ease) both; }
        .module.active { display: block; }
        @keyframes modIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Cards */
        .card {
            background: var(--card); border: 1px solid var(--gray-200);
            border-radius: var(--radius); padding: 24px; margin-bottom: 22px;
            box-shadow: var(--shadow-sm); transition: box-shadow .3s var(--ease);
        }
        .card:hover { box-shadow: var(--shadow-md); }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--gray-200);
            gap: 12px; flex-wrap: wrap;
        }
        .card-header h3 {
            font-size: 16px; font-weight: 700; color: var(--navy-mid);
            display: flex; align-items: center; gap: 10px; letter-spacing: -.2px;
        }
        .card-header h3 i { color: var(--orange); }

        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 17px; border: none; border-radius: 11px;
            font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all .2s var(--ease); white-space: nowrap;
        }
        .btn-primary { background: var(--navy-mid); color: #fff; }
        .btn-primary:hover { background: var(--navy-light); transform: translateY(-1px); box-shadow: 0 8px 18px -8px rgba(10,35,66,.5); }
        .btn-orange {
            background: linear-gradient(135deg, var(--orange), var(--orange-600)); color: #fff;
            box-shadow: 0 10px 22px -10px rgba(226,90,0,.6), inset 0 1px 0 rgba(255,255,255,.25);
        }
        .btn-orange:hover { transform: translateY(-1px) scale(1.01); box-shadow: 0 14px 28px -10px rgba(226,90,0,.7); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { filter: brightness(1.06); transform: translateY(-1px); }
        .btn-warning { background: var(--warning); color: #fff; }
        .btn-info { background: var(--info); color: #fff; }
        .btn-info:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn-ghost { background: var(--gray-100); color: var(--gray-600); border: 1px solid var(--gray-200); }
        .btn-ghost:hover { background: var(--gray-200); }
        .btn-sm { padding: 7px 12px; font-size: 12px; }

        /* Tables */
        .table-wrap { overflow-x: auto; border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 13px 15px; text-align: left; }
        th { background: var(--gray-100); font-size: 11px; font-weight: 700; color: var(--gray-600); text-transform: uppercase; letter-spacing: .6px; }
        td { border-bottom: 1px solid var(--gray-200); font-size: 13.5px; }
        tr:last-child td { border-bottom: none; }
        tbody tr { transition: background .15s; }
        tr:hover td { background: var(--gray-100); }

        /* Badges */
        .badge { display: inline-block; padding: 4px 11px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: .2px; }
        .badge-admin { background: rgba(249,115,22,.12); color: var(--orange-600); }
        .badge-section { background: rgba(28,90,166,.12); color: var(--navy-500); }

        /* Stats grid */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px; margin-bottom: 24px;
        }
        .stat-card {
            position: relative; overflow: hidden;
            background: var(--card); border: 1px solid var(--gray-200);
            border-radius: var(--radius); padding: 22px;
            box-shadow: var(--shadow-sm);
            display: flex; align-items: center; gap: 16px;
            transition: transform .3s var(--ease), box-shadow .3s var(--ease);
        }
        .stat-card::after {
            content: ""; position: absolute; right: -30px; top: -30px;
            width: 110px; height: 110px; border-radius: 50%;
            background: radial-gradient(circle, rgba(28,90,166,.06), transparent 70%);
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .stat-icon {
            width: 54px; height: 54px; border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .stat-icon.orange { background: rgba(249,115,22,.12); color: var(--orange-600); }
        .stat-icon.blue   { background: rgba(28,90,166,.12);  color: var(--navy-500); }
        .stat-icon.green  { background: rgba(22,163,74,.12);  color: var(--success); }
        .stat-icon.gold   { background: rgba(217,119,6,.14);  color: var(--warning); }
        .stat-info .stat-num, .stat-num {
            font-size: 28px; font-weight: 800; color: var(--navy-mid); line-height: 1; letter-spacing: -1px;
        }
        .stat-info .stat-label, .stat-label { font-size: 12px; color: var(--gray-400); margin-top: 5px; font-weight: 500; }

        /* Search bar */
        .search-field, .search-bar { position: relative; }
        .search-field i, .search-bar i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--gray-400); font-size: 13px; }
        .search-field input, .search-bar input {
            padding: 10px 14px 10px 38px; border: 1.5px solid var(--gray-200);
            border-radius: 11px; font-family: 'Inter', sans-serif; font-size: 13px;
            color: var(--gray-800); width: 260px; background: var(--gray-100);
            transition: border-color .2s, box-shadow .25s, background .2s;
        }
        .search-bar input { width: 100%; }
        .search-field input:focus, .search-bar input:focus {
            outline: none; border-color: var(--navy-500);
            box-shadow: 0 0 0 4px rgba(28,90,166,.1); background: #fff;
        }
        .filter-select {
            padding: 10px 14px; border: 1.5px solid var(--gray-200); border-radius: 11px;
            font-family: 'Inter', sans-serif; font-size: 13px; color: var(--gray-800);
            background: var(--gray-100); cursor: pointer; transition: border-color .2s;
        }
        .filter-select:focus { outline: none; border-color: var(--navy-500); }

        /* Form groups */
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block; font-size: 11px; font-weight: 600; color: var(--gray-600);
            text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 11px 14px; border: 1.5px solid var(--gray-200);
            border-radius: 11px; font-family: 'Inter', sans-serif; font-size: 13.5px;
            color: var(--gray-800); background: var(--gray-100);
            transition: border-color .2s, box-shadow .25s, background .2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: var(--navy-500);
            box-shadow: 0 0 0 4px rgba(28,90,166,.1); background: #fff;
        }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        /* Modal */
        .modal {
            display: none; position: fixed; inset: 0;
            background: rgba(7,26,51,.6); backdrop-filter: blur(6px);
            z-index: 200; align-items: center; justify-content: center; padding: 20px;
        }
        .modal.open { display: flex; }
        .modal-box {
            background: #fff; border-radius: 22px; width: 100%; max-width: 560px;
            max-height: 90vh; overflow-y: auto;
            box-shadow: 0 40px 90px -30px rgba(7,26,51,.6);
            animation: modalIn .3s var(--ease);
            border: 1px solid rgba(255,255,255,.6);
        }
        @keyframes modalIn { from { opacity: 0; transform: scale(.96) translateY(-12px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header {
            padding: 20px 24px; border-bottom: 1px solid var(--gray-200);
            display: flex; align-items: center; justify-content: space-between;
        }
        .modal-header h3 { font-size: 16px; font-weight: 700; color: var(--navy-mid); display:flex; align-items:center; gap:9px; }
        .modal-close {
            width: 34px; height: 34px; background: var(--gray-100); border: none;
            border-radius: 9px; cursor: pointer; font-size: 17px; color: var(--gray-600);
            display: flex; align-items: center; justify-content: center; transition: all .2s;
        }
        .modal-close:hover { background: var(--danger); color: #fff; }
        .modal-body { padding: 24px; }
        .modal-footer {
            padding: 16px 24px; border-top: 1px solid var(--gray-200);
            display: flex; justify-content: flex-end; gap: 10px;
        }

        /* Toast */
        #toast {
            position: fixed; bottom: 26px; right: 26px; padding: 14px 22px;
            border-radius: 13px; color: #fff; font-size: 13px; font-weight: 600;
            z-index: 9999; display: none; align-items: center; gap: 11px;
            box-shadow: 0 16px 40px -12px rgba(7,26,51,.5);
            animation: slideToast .35s var(--ease);
        }
        @keyframes slideToast { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        #toast.show { display: flex; }
        #toast.success { background: linear-gradient(135deg, #16A34A, #15803D); }
        #toast.error { background: linear-gradient(135deg, #DC2626, #B91C1C); }

        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        .flex-between { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }

        .section-add-form { background: var(--gray-100); border: 1.5px solid var(--gray-200); border-radius: 14px; padding: 20px; margin-bottom: 22px; }
        .section-add-form h4 { font-size: 14px; font-weight: 700; color: var(--navy-mid); margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .section-add-form h4 i { color: var(--orange); }

        .empty-state { text-align: center; padding: 50px 20px; color: var(--gray-400); }
        .empty-state i { font-size: 42px; margin-bottom: 14px; display: block; opacity: .6; }
        .empty-state p { font-size: 14px; }

        /* ===== NEW: enterprise feature components ===== */
        /* Section title for dashboard groupings */
        .dash-section-title {
            font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 700;
            color: var(--navy-mid); margin: 4px 0 14px; display: flex; align-items: center; gap: 9px;
        }
        .dash-section-title i { color: var(--orange); }

        /* Two-column analytics grid */
        .analytics-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 22px; margin-bottom: 22px; }
        @media (max-width: 1100px){ .analytics-grid { grid-template-columns: 1fr; } }

        .chart-card { min-height: 300px; }
        .chart-wrap { position: relative; height: 260px; }

        /* Alert / low-stock list */
        .alert-list { display: flex; flex-direction: column; gap: 10px; max-height: 300px; overflow-y: auto; }
        .alert-row {
            display: flex; align-items: center; gap: 12px; padding: 12px 14px;
            border: 1px solid var(--gray-200); border-radius: 12px; background: var(--gray-100);
            transition: transform .2s var(--ease), border-color .2s;
        }
        .alert-row:hover { transform: translateX(3px); border-color: var(--orange); }
        .alert-row .ar-ico { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; }
        .ar-ico.crit { background: rgba(220,38,38,.12); color: var(--danger); }
        .ar-ico.low  { background: rgba(217,119,6,.14); color: var(--warning); }
        .alert-row .ar-body { flex: 1; min-width: 0; }
        .alert-row .ar-name { font-size: 13px; font-weight: 600; color: var(--navy-mid); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .alert-row .ar-meta { font-size: 11px; color: var(--gray-400); margin-top: 2px; }
        .alert-row .ar-qty { font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: 17px; }
        .ar-qty.crit { color: var(--danger); } .ar-qty.low { color: var(--warning); }

        /* Activity feed */
        .activity-feed { display: flex; flex-direction: column; }
        .activity-item { display: flex; gap: 13px; padding: 12px 0; border-bottom: 1px solid var(--gray-200); }
        .activity-item:last-child { border-bottom: none; }
        .activity-dot { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .activity-body { flex: 1; }
        .activity-title { font-size: 13px; color: var(--gray-800); }
        .activity-title strong { color: var(--navy-mid); font-weight: 600; }
        .activity-time { font-size: 11px; color: var(--gray-400); margin-top: 2px; }

        /* KPI mini cards used inside cards */
        .mini-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        @media (max-width: 700px){ .mini-kpis { grid-template-columns: repeat(2, 1fr); } }
        .mini-kpi { background: var(--gray-100); border: 1px solid var(--gray-200); border-radius: 13px; padding: 15px; text-align: center; }
        .mini-kpi .mk-num { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 23px; font-weight: 800; letter-spacing: -.5px; }
        .mini-kpi .mk-lbl { font-size: 10.5px; color: var(--gray-400); margin-top: 4px; text-transform: uppercase; letter-spacing: .5px; }

        /* ── Excel Import Modal dark theme ── */
        body.theme-dark #excelImportModal .modal-box { background: #162032 !important; border-color: #243650 !important; }
        body.theme-dark #excel-import-stats { background: #1C2C40 !important; border-color: #243650 !important; }
        body.theme-dark #excel-import-tbody tr { border-color: #243650 !important; }
        body.theme-dark #excel-import-tbody td { border-bottom-color: #243650 !important; color: #D6E8F5 !important; }

        /* ── Print styles — hide everything except print windows ── */
        @media print {
            .sidebar, .topbar, .btn, .nav-badge, #toast, .card-header .btn { display: none !important; }
            .main-content, .main { margin-left: 0 !important; padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #ccc; break-inside: avoid; }
            body { background: #fff !important; }
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px){
            :root { --sidebar-w: 0px; }
            .sidebar { transform: translateX(-100%); transition: transform .3s var(--ease); width: 274px; }
            .sidebar.open { transform: translateX(0); }
            .main-content, .main { margin-left: 0; padding: 18px; }
            .mobile-toggle { display: inline-flex !important; }
            .analytics-grid { grid-template-columns: 1fr; }
        }
        .mobile-toggle {
            display: none; width: 42px; height: 42px; border-radius: 11px;
            background: var(--navy-mid); color: #fff; border: none; cursor: pointer;
            font-size: 17px; align-items: center; justify-content: center; margin-right: 4px;
        }
        .sidebar-backdrop { display: none; position: fixed; inset: 0; background: rgba(7,26,51,.5); z-index: 99; }
        .sidebar-backdrop.show { display: block; }
        @media (max-width: 560px){
            .search-field input, .search-bar input { width: 100%; }
            .topbar { padding: 14px 16px; }
            .card { padding: 18px; }
        }

        /* ===== PRINT RECEIPT — handled via popup window, no @media print needed ===== */
        #printReceiptFrame { display: none !important; }
        .receipt-doc {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 16mm 18mm 16mm;
            background: #fff;
            font-family: 'Times New Roman', serif;
            font-size: 11pt;
            color: #000;
            box-sizing: border-box;
        }
        .receipt-doc .rh-logos {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 6px;
        }
        .receipt-doc .rh-logos img { height: 64px; width: auto; }
        .receipt-doc .rh-header-text {
            text-align: center; flex: 1; padding: 0 12px;
        }
        .receipt-doc .rh-header-text .rh-republic {
            font-size: 9pt; letter-spacing: .5px;
        }
        .receipt-doc .rh-header-text .rh-dept {
            font-size: 10pt; font-weight: bold; letter-spacing: .3px;
        }
        .receipt-doc .rh-header-text .rh-office {
            font-size: 11pt; font-weight: bold;
        }
        .receipt-doc .rh-header-text .rh-addr {
            font-size: 9pt;
        }
        .receipt-doc .rh-divider {
            border: none; border-top: 2px solid #000;
            margin: 6px 0 4px;
        }
        .receipt-doc .rh-divider2 {
            border: none; border-top: 1px solid #000;
            margin: 3px 0 10px;
        }
        .receipt-doc .rh-title {
            text-align: center; font-size: 13pt; font-weight: bold;
            text-decoration: underline; margin: 10px 0 14px;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .receipt-doc .rh-meta {
            display: flex; justify-content: space-between;
            margin-bottom: 6px; font-size: 10pt;
        }
        .receipt-doc .rh-meta span { display: inline-block; }
        .receipt-doc table.rh-table {
            width: 100%; border-collapse: collapse;
            margin-bottom: 12px; font-size: 10pt;
        }
        .receipt-doc table.rh-table th {
            border: 1px solid #000; padding: 6px 8px;
            text-align: center; font-weight: bold;
            background: #f0f0f0; font-size: 9.5pt;
        }
        .receipt-doc table.rh-table td {
            border: 1px solid #000; padding: 7px 8px;
            vertical-align: middle; min-height: 22px;
        }
        .receipt-doc table.rh-table td.center { text-align: center; }
        .receipt-doc .rh-purpose-box {
            border: 1px solid #000;
            padding: 8px 10px;
            margin-bottom: 0;
            font-size: 10pt;
            min-height: 44px;
        }
        .receipt-doc .rh-sig-section {
            margin-top: 18px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .receipt-doc .rh-sig-col { font-size: 10pt; }
        .receipt-doc .rh-sig-col .rh-sig-label {
            font-weight: bold; margin-bottom: 22px;
        }
        .receipt-doc .rh-sig-line {
            border-top: 1px solid #000;
            margin-bottom: 4px; margin-top: 30px;
        }
        .receipt-doc .rh-sig-name {
            text-align: center; font-weight: bold; font-size: 10.5pt;
        }
        .receipt-doc .rh-sig-desig {
            text-align: center; font-size: 9.5pt;
        }

        /* ===== ENHANCED DASHBOARD ===== */

        /* Section headings */
        .dash-section-hd {
            display: flex; align-items: center; justify-content: space-between;
            margin: 0 0 14px;
        }
        .dash-section-hd h4 {
            font-size: 13px; font-weight: 700; color: var(--navy-mid);
            display: flex; align-items: center; gap: 8px;
            letter-spacing: -.1px; margin: 0;
        }
        .dash-section-hd h4 i { color: var(--orange); font-size: 14px; }
        .dash-section-hd .dsh-meta {
            font-size: 11px; color: var(--gray-400); font-weight: 500;
        }

        /* Summary card grid */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .sum-card {
            background: #fff;
            border: 1.5px solid var(--gray-200);
            border-radius: 16px;
            padding: 16px 16px 14px;
            display: flex; flex-direction: column;
            gap: 10px;
            transition: transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s;
            cursor: default;
            position: relative; overflow: hidden;
        }
        .sum-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: var(--card-accent, var(--orange));
            border-radius: 16px 16px 0 0;
            opacity: 0; transition: opacity .2s;
        }
        .sum-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 32px -8px rgba(7,26,51,.12);
            border-color: var(--card-accent, var(--orange));
        }
        .sum-card:hover::before { opacity: 1; }
        .sum-card .sc-icon {
            width: 38px; height: 38px; border-radius: 11px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
            background: var(--icon-bg, rgba(249,115,22,.1));
            color: var(--card-accent, var(--orange));
        }
        .sum-card .sc-num {
            font-size: 26px; font-weight: 800; color: var(--navy-mid);
            line-height: 1; font-family: 'Sora', sans-serif;
            letter-spacing: -1px;
        }
        .sum-card .sc-label {
            font-size: 11px; font-weight: 600; color: var(--gray-400);
            text-transform: uppercase; letter-spacing: .5px; line-height: 1.3;
        }
        .sum-card .sc-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 20px; font-size: 10px; font-weight: 700;
            background: var(--badge-bg, rgba(249,115,22,.1));
            color: var(--card-accent, var(--orange));
            align-self: flex-start;
        }
        .sum-card.wide { grid-column: span 2; flex-direction: row; align-items: center; gap: 16px; }
        @media (max-width: 640px) { .sum-card.wide { grid-column: span 1; flex-direction: column; align-items: flex-start; } }

        /* Color variants */
        .sum-c-blue  { --card-accent: var(--navy-500);  --icon-bg: rgba(28,90,166,.1);  --badge-bg: rgba(28,90,166,.08);  }
        .sum-c-green { --card-accent: var(--success);   --icon-bg: rgba(22,163,74,.1);  --badge-bg: rgba(22,163,74,.08);  }
        .sum-c-red   { --card-accent: var(--danger);    --icon-bg: rgba(220,38,38,.1);  --badge-bg: rgba(220,38,38,.08);  }
        .sum-c-gold  { --card-accent: var(--warning);   --icon-bg: rgba(217,119,6,.1);  --badge-bg: rgba(217,119,6,.08);  }
        .sum-c-navy  { --card-accent: var(--navy-mid);  --icon-bg: rgba(10,35,66,.08);  --badge-bg: rgba(10,35,66,.06);   }
        .sum-c-teal  { --card-accent: #0891B2;          --icon-bg: rgba(8,145,178,.1);  --badge-bg: rgba(8,145,178,.08);  }

        /* Progress bar inside card */
        .sc-progress { height: 4px; background: var(--gray-100); border-radius: 4px; overflow: hidden; margin-top: 2px; }
        .sc-progress-fill { height: 100%; border-radius: 4px; background: var(--card-accent, var(--orange)); transition: width .8s var(--ease); }

        /* Dashboard two-col layout */
        .dash-two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 22px; }
        @media (max-width: 900px) { .dash-two-col { grid-template-columns: 1fr; } }

        /* Ranking list inside cards */
        .rank-list { display: flex; flex-direction: column; gap: 8px; }
        .rank-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 11px;
            background: var(--gray-100); transition: background .15s;
        }
        .rank-item:hover { background: var(--gray-200); }
        .rank-num {
            width: 22px; height: 22px; border-radius: 7px; flex-shrink: 0;
            background: var(--card-accent, var(--orange));
            color: #fff; font-size: 10px; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
        }
        .rank-body { flex: 1; min-width: 0; }
        .rank-name { font-size: 13px; font-weight: 700; color: var(--navy-mid); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .rank-meta { font-size: 11px; color: var(--gray-400); margin-top: 1px; }
        .rank-count { font-size: 18px; font-weight: 800; color: var(--navy-mid); font-family: 'Sora', sans-serif; }

        /* Recent requests mini-list */
        .req-mini-list { display: flex; flex-direction: column; gap: 6px; }
        .req-mini-item {
            display: flex; align-items: center; gap: 11px;
            padding: 9px 12px; border-radius: 11px;
            border: 1px solid var(--gray-200); background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }
        .req-mini-item:hover { border-color: var(--orange); box-shadow: 0 2px 8px rgba(249,115,22,.08); }
        .req-mini-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
        .req-mini-body { flex: 1; min-width: 0; }
        .req-mini-name { font-size: 12.5px; font-weight: 700; color: var(--navy-mid); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .req-mini-meta { font-size: 11px; color: var(--gray-400); margin-top: 1px; }
        .req-mini-badge { font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 8px; flex-shrink: 0; }

        /* Divider */
        .dash-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 20px 0 16px; color: var(--gray-400);
            font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;
        }
        .dash-divider::before, .dash-divider::after { content: ''; flex: 1; height: 1px; background: var(--gray-200); }

        /* Supply officer settings — dark card at bottom */
        .supply-settings-card {
            background: linear-gradient(135deg, var(--navy-mid) 0%, var(--navy-light) 100%);
            border-radius: 16px; padding: 20px 22px; margin-bottom: 22px;
        }
        .supply-settings-card .card-header h3 { color: #fff; }
        .supply-settings-card .card-header h3 i { color: var(--orange-light); }
        .supply-settings-card label { color: rgba(255,255,255,.7); font-size: 12px; font-weight: 600; }
        .supply-settings-card input { background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.15); color: #fff; }
        .supply-settings-card input::placeholder { color: rgba(255,255,255,.3); }
        .supply-settings-card input:focus { background: rgba(255,255,255,.12); border-color: var(--orange-light); }
        .supply-settings-card .ss-note { font-size: 11.5px; color: rgba(255,255,255,.45); margin-top: 10px; }

        /* ===== CATEGORY OVERVIEW STYLES ===== */
        .cat-overview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        .cat-card {
            background: #fff;
            border: 1.5px solid var(--gray-200);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform .25s var(--ease), box-shadow .25s var(--ease), border-color .25s;
            cursor: pointer;
            position: relative;
        }
        .cat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 40px -10px rgba(7,26,51,.16);
            border-color: var(--cat-color, var(--orange));
        }
        .cat-card-header {
            padding: 16px 18px 14px;
            display: flex; align-items: center; gap: 13px;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--cat-bg, rgba(249,115,22,.06)), transparent 80%);
        }
        .cat-card-icon {
            width: 44px; height: 44px; border-radius: 13px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            background: var(--cat-bg, rgba(249,115,22,.12));
            color: var(--cat-color, var(--orange));
            box-shadow: 0 4px 12px -4px rgba(0,0,0,.15);
        }
        .cat-card-title { flex: 1; min-width: 0; }
        .cat-card-title h4 {
            font-size: 13.5px; font-weight: 800; color: var(--navy-mid);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            letter-spacing: -.1px;
        }
        .cat-card-title p {
            font-size: 10.5px; color: var(--gray-400); margin-top: 2px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .cat-item-badge {
            flex-shrink: 0; display: flex; align-items: center; justify-content: center;
            min-width: 30px; height: 30px; border-radius: 8px; padding: 0 8px;
            background: var(--cat-color, var(--orange)); color: #fff;
            font-size: 12px; font-weight: 800;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .cat-card-body { padding: 14px 18px 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .cat-stat {
            display: flex; flex-direction: column; gap: 2px;
            padding: 9px 11px; border-radius: 11px; background: var(--gray-100);
            border: 1px solid var(--gray-200); transition: background .15s;
        }
        .cat-card:hover .cat-stat { background: var(--gray-50, #fafafa); }
        .cat-stat .cs-num {
            font-size: 20px; font-weight: 800; letter-spacing: -.5px;
            font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1;
        }
        .cat-stat .cs-lbl { font-size: 10px; font-weight: 600; color: var(--gray-400); text-transform: uppercase; letter-spacing: .4px; }
        .cat-card-footer {
            padding: 9px 18px; background: var(--gray-100);
            border-top: 1px solid var(--gray-200);
            display: flex; align-items: center; justify-content: space-between;
            font-size: 11px; color: var(--gray-400);
        }
        .cat-card-footer .cf-action {
            font-size: 11px; font-weight: 700; color: var(--cat-color, var(--orange));
            display: flex; align-items: center; gap: 5px;
        }

        /* Category top stat bar */
        .cat-top-stats {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .cat-top-stat {
            display: flex; align-items: center; gap: 13px;
            background: #fff; border: 1.5px solid var(--gray-200);
            border-radius: 14px; padding: 14px 16px;
            transition: transform .2s var(--ease), box-shadow .2s var(--ease);
        }
        .cat-top-stat:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
        .cat-ts-icon {
            width: 40px; height: 40px; border-radius: 11px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .cat-ts-info .ct-num {
            font-size: 22px; font-weight: 800; line-height: 1;
            font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -.5px;
        }
        .cat-ts-info .ct-lbl { font-size: 10.5px; color: var(--gray-400); margin-top: 3px; font-weight: 500; }

        /* Category items modal panel */
        .cat-items-panel {
            display: none; position: fixed; inset: 0;
            background: rgba(7,26,51,.6); backdrop-filter: blur(6px);
            z-index: 200; align-items: center; justify-content: center; padding: 20px;
        }
        .cat-items-panel.open { display: flex; }
        .cat-items-box {
            background: #fff; border-radius: 22px; width: 100%; max-width: 700px;
            max-height: 88vh; overflow: hidden; display: flex; flex-direction: column;
            box-shadow: 0 40px 90px -30px rgba(7,26,51,.6);
            animation: modalIn .3s var(--ease);
        }
        .cip-header {
            padding: 18px 24px; border-bottom: 1px solid var(--gray-200);
            display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            color: #fff; border-radius: 22px 22px 0 0;
        }
        .cip-header h3 { font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .cip-body { overflow-y: auto; flex: 1; padding: 0; }
        .cip-foot { padding: 14px 24px; border-top: 1px solid var(--gray-200); flex-shrink: 0; display: flex; gap: 10px; }

        /* ===== PROFESSIONAL SECTION HEADER BADGES ===== */
        .module-header-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 20px; font-size: 10.5px; font-weight: 700;
            letter-spacing: .4px; text-transform: uppercase;
            background: rgba(28,90,166,.08); color: var(--navy-500);
            border: 1px solid rgba(28,90,166,.15);
        }

        /* Enhanced stat cards with animated counter */
        @keyframes countUp { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
        .stat-num { animation: countUp .5s var(--ease) both; }

        /* Divider label */
        .section-divider-label {
            display: flex; align-items: center; gap: 10px;
            margin: 22px 0 16px;
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.2px; color: var(--gray-400);
        }
        .section-divider-label::before, .section-divider-label::after {
            content: ''; flex: 1; height: 1px; background: var(--gray-200);
        }

        /* ===================================================================
           SETTINGS PANEL + TOPBAR ACTIONS + ANIMATIONS
           =================================================================== */

        /* ── Topbar actions right side ── */
        .topbar-actions {
            display: flex; align-items: center; gap: 10px; margin-left: auto;
        }
        .topbar-divider {
            width: 1px; height: 28px; background: var(--gray-200);
        }
        .topbar-action-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 8px 14px;
            background: var(--gray-100); border: 1.5px solid var(--gray-200);
            border-radius: 10px; cursor: pointer;
            font-family: 'Inter', sans-serif; font-size: 12.5px; font-weight: 600;
            color: var(--gray-600);
            transition: all .2s var(--ease);
        }
        .topbar-action-btn:hover {
            background: var(--navy-mid); color: #fff;
            border-color: var(--navy-mid);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px -6px rgba(10,35,66,.4);
        }
        .topbar-action-btn i { font-size: 14px; }
        .topbar-action-btn:hover i { animation: settingsRotate .5s ease; }
        @keyframes settingsRotate { to { transform: rotate(90deg); } }
        .topbar-user-chip {
            display: flex; align-items: center; gap: 9px;
            padding: 6px 12px 6px 6px;
            background: var(--gray-100); border: 1.5px solid var(--gray-200);
            border-radius: 30px;
        }
        .topbar-avatar {
            width: 30px; height: 30px; border-radius: 50%;
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; color: #fff; flex-shrink: 0;
        }
        .topbar-user-info { display: flex; flex-direction: column; }
        .topbar-user-name { font-size: 12px; font-weight: 700; color: var(--navy-mid); line-height: 1.2; }
        .topbar-user-role { font-size: 9.5px; color: var(--gray-400); font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }

        /* ── SETTINGS OVERLAY & PANEL ── */
        #settings-overlay {
            position: fixed; inset: 0; z-index: 800;
            background: rgba(7,26,51,.45);
            backdrop-filter: blur(4px);
            opacity: 0; visibility: hidden;
            transition: opacity .3s ease, visibility .3s ease;
        }
        #settings-overlay.open { opacity: 1; visibility: visible; }

        #settings-panel {
            position: fixed; top: 0; right: 0; bottom: 0;
            width: 440px; max-width: 100vw;
            background: var(--card);
            z-index: 900;
            display: flex; flex-direction: column;
            box-shadow: -20px 0 60px -10px rgba(7,26,51,.3);
            transform: translateX(100%);
            transition: transform .35s cubic-bezier(.16,.84,.44,1);
            border-left: 1px solid var(--gray-200);
        }
        #settings-panel.open { transform: translateX(0); }

        .sp-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 18px 22px; border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            flex-shrink: 0;
        }
        .sp-header-left { display: flex; align-items: center; gap: 12px; }
        .sp-header-ico {
            width: 38px; height: 38px; border-radius: 10px;
            background: rgba(255,255,255,.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; color: #fff;
        }
        .sp-header-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 15px; font-weight: 800; color: #fff; }
        .sp-header-sub { font-size: 10.5px; color: rgba(255,255,255,.5); margin-top: 2px; }
        .sp-close {
            width: 34px; height: 34px; background: rgba(255,255,255,.12);
            border: none; border-radius: 8px; cursor: pointer;
            color: rgba(255,255,255,.8); font-size: 16px;
            display: flex; align-items: center; justify-content: center;
            transition: background .15s;
        }
        .sp-close:hover { background: rgba(255,255,255,.22); color: #fff; }

        .sp-tabs {
            display: flex; border-bottom: 1px solid var(--gray-200);
            background: var(--gray-100); flex-shrink: 0;
            overflow-x: auto;
        }
        .sp-tabs::-webkit-scrollbar { display: none; }
        .sp-tab {
            padding: 11px 16px; border: none; background: transparent;
            font-family: 'Inter', sans-serif; font-size: 12px; font-weight: 600;
            color: var(--gray-400); cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all .15s ease; white-space: nowrap;
            display: flex; align-items: center; gap: 6px;
        }
        .sp-tab:hover { color: var(--navy-mid); }
        .sp-tab.active {
            color: var(--navy-mid);
            border-bottom-color: var(--orange);
            background: #fff;
        }
        .sp-tab i { font-size: 13px; }

        .sp-body {
            flex: 1; overflow-y: auto; padding: 16px;
        }
        .sp-body::-webkit-scrollbar { width: 4px; }
        .sp-body::-webkit-scrollbar-thumb { background: var(--gray-200); border-radius: 2px; }

        .sp-section {
            margin-bottom: 20px;
        }
        .sp-section-title {
            font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 1px; color: var(--gray-400);
            padding: 0 4px; margin-bottom: 10px;
            display: flex; align-items: center; gap: 8px;
        }
        .sp-section-title::after { content:''; flex:1; height:1px; background:var(--gray-200); }

        /* Tab pane visibility */
        .sp-pane { display: none; }
        .sp-pane.active { display: block; }

        /* ── Theme selector grid ── */
        .sp-theme-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .sp-theme-card {
            border: 2px solid var(--gray-200); border-radius: 12px;
            padding: 12px; cursor: pointer;
            transition: all .2s ease; position: relative;
            overflow: hidden;
        }
        .sp-theme-card:hover { border-color: var(--navy-500); transform: translateY(-2px); box-shadow: 0 6px 18px -6px rgba(11,27,51,.15); }
        .sp-theme-card.selected { border-color: var(--orange); }
        .sp-theme-card.selected::after {
            content: '058'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; top: 8px; right: 10px;
            color: var(--orange); font-size: 14px;
        }
        .sp-theme-preview {
            height: 50px; border-radius: 8px; margin-bottom: 8px; overflow: hidden;
            display: flex;
        }
        .sp-theme-preview .stp-sidebar { width: 30%; height: 100%; }
        .sp-theme-preview .stp-main { flex: 1; height: 100%; display: flex; flex-direction: column; gap: 3px; padding: 4px; }
        .stp-bar { border-radius: 2px; height: 8px; }
        .sp-theme-label { font-size: 11.5px; font-weight: 700; color: var(--navy-mid); }
        .sp-theme-sub { font-size: 9.5px; color: var(--gray-400); margin-top: 2px; }

        /* Appearance mode cards */
        .sp-mode-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; }
        .sp-mode-card {
            border: 2px solid var(--gray-200); border-radius: 10px;
            padding: 10px 8px; cursor: pointer; text-align: center;
            transition: all .2s ease; position: relative;
        }
        .sp-mode-card:hover { border-color: var(--navy-500); }
        .sp-mode-card.selected { border-color: var(--orange); }
        .sp-mode-card.selected::after {
            content: '058'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; top: 4px; right: 7px; color: var(--orange); font-size: 11px;
        }
        .sp-mode-ico { font-size: 20px; margin-bottom: 5px; }
        .sp-mode-label { font-size: 11px; font-weight: 700; color: var(--navy-mid); }

        /* Toggle row */
        .sp-toggle-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 14px; background: var(--gray-100);
            border: 1px solid var(--gray-200); border-radius: 10px;
            margin-bottom: 8px; transition: background .15s;
        }
        .sp-toggle-row:hover { background: var(--gray-200); }
        .sp-toggle-left { display: flex; align-items: center; gap: 10px; }
        .sp-toggle-ico {
            width: 32px; height: 32px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; flex-shrink: 0;
        }
        .sp-toggle-name { font-size: 12.5px; font-weight: 600; color: var(--navy-mid); }
        .sp-toggle-desc { font-size: 10.5px; color: var(--gray-400); margin-top: 1px; }
        .sp-toggle {
            position: relative; width: 40px; height: 22px; flex-shrink: 0;
        }
        .sp-toggle input { opacity: 0; width: 0; height: 0; position: absolute; }
        .sp-toggle-track {
            position: absolute; inset: 0; border-radius: 11px;
            background: var(--gray-200); cursor: pointer;
            transition: background .2s ease;
        }
        .sp-toggle-track::after {
            content: ''; position: absolute;
            left: 3px; top: 3px; width: 16px; height: 16px;
            border-radius: 50%; background: #fff;
            transition: transform .2s ease;
            box-shadow: 0 1px 4px rgba(0,0,0,.2);
        }
        .sp-toggle input:checked + .sp-toggle-track { background: var(--success); }
        .sp-toggle input:checked + .sp-toggle-track::after { transform: translateX(18px); }

        /* Select row */
        .sp-select-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 14px; background: var(--gray-100);
            border: 1px solid var(--gray-200); border-radius: 10px; margin-bottom: 8px;
        }
        .sp-select-row select {
            padding: 5px 10px; border: 1.5px solid var(--gray-200); border-radius: 7px;
            font-family: 'Inter', sans-serif; font-size: 12px; color: var(--gray-800);
            background: #fff; cursor: pointer; min-width: 130px;
        }
        .sp-select-row select:focus { outline: none; border-color: var(--navy-500); }

        /* Accent color picker */
        .sp-color-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 14px; background: var(--gray-100);
            border: 1px solid var(--gray-200); border-radius: 10px; margin-bottom: 8px;
        }
        .sp-color-swatches { display: flex; gap: 6px; }
        .sp-swatch {
            width: 24px; height: 24px; border-radius: 50%; cursor: pointer;
            border: 2px solid transparent; transition: transform .15s, border-color .15s;
        }
        .sp-swatch:hover { transform: scale(1.2); }
        .sp-swatch.active { border-color: var(--gray-800); transform: scale(1.15); }

        /* Font size slider */
        .sp-slider-row {
            padding: 10px 14px; background: var(--gray-100);
            border: 1px solid var(--gray-200); border-radius: 10px; margin-bottom: 8px;
        }
        .sp-slider-header { display: flex; justify-content: space-between; margin-bottom: 8px; }
        .sp-slider-name { font-size: 12.5px; font-weight: 600; color: var(--navy-mid); }
        .sp-slider-val { font-size: 12px; font-weight: 700; color: var(--orange); }
        input[type=range].sp-range {
            width: 100%; accent-color: var(--orange);
        }

        /* Account info card */
        .sp-profile-card {
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            border-radius: 14px; padding: 16px 18px; margin-bottom: 14px;
            display: flex; align-items: center; gap: 14px;
        }
        .sp-profile-avatar {
            width: 52px; height: 52px; border-radius: 14px;
            background: rgba(255,255,255,.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: #fff; flex-shrink: 0;
        }
        .sp-profile-name { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 800; color: #fff; }
        .sp-profile-role { font-size: 10.5px; color: rgba(255,255,255,.6); margin-top: 3px; }

        /* Activity log list */
        .sp-activity-list { display: flex; flex-direction: column; gap: 0; }
        .sp-activity-item {
            display: flex; gap: 12px; padding: 10px 0;
            border-bottom: 1px solid var(--gray-200);
        }
        .sp-activity-item:last-child { border-bottom: none; }
        .sp-activity-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 5px; flex-shrink: 0; }
        .sp-activity-body { flex: 1; }
        .sp-activity-text { font-size: 12.5px; color: var(--navy-mid); font-weight: 500; }
        .sp-activity-time { font-size: 10.5px; color: var(--gray-400); margin-top: 2px; }

        .sp-footer {
            padding: 14px 20px; border-top: 1px solid var(--gray-200);
            display: flex; justify-content: flex-end; gap: 10px;
            flex-shrink: 0; background: var(--gray-100);
        }

        /* ===================================================================
           ANIMATION LAYER — Analytics, Tables, Buttons, Cards
           =================================================================== */

        /* ── Card entrance animations ── */
        @keyframes cardSlideUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes cardFadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        @keyframes rowFadeIn {
            from { opacity: 0; transform: translateX(-6px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        /* Stat cards staggered */
        .stats-grid .stat-card {
            animation: cardSlideUp .5s var(--ease) both;
        }
        .stats-grid .stat-card:nth-child(1) { animation-delay: .05s; }
        .stats-grid .stat-card:nth-child(2) { animation-delay: .10s; }
        .stats-grid .stat-card:nth-child(3) { animation-delay: .15s; }
        .stats-grid .stat-card:nth-child(4) { animation-delay: .20s; }

        /* Stat card hover */
        .stat-card {
            transition: transform .25s var(--ease), box-shadow .25s var(--ease) !important;
        }
        .stat-card:hover {
            transform: translateY(-5px) !important;
            box-shadow: 0 18px 36px -12px rgba(11,27,51,.2) !important;
        }

        /* Sum cards */
        .sum-card {
            animation: cardSlideUp .45s var(--ease) both;
            transition: transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s !important;
        }
        .sum-card:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 12px 28px -8px rgba(11,27,51,.15) !important;
        }

        /* Cat cards */
        .cat-card {
            transition: transform .25s var(--ease), box-shadow .25s var(--ease), border-color .25s !important;
        }
        .cat-card:hover {
            transform: translateY(-5px) scale(1.01) !important;
            box-shadow: 0 16px 40px -10px rgba(7,26,51,.18) !important;
        }

        /* Card generic */
        .card {
            animation: cardFadeIn .4s ease both;
            transition: box-shadow .25s var(--ease) !important;
        }
        .card:hover {
            box-shadow: 0 12px 32px -8px rgba(11,27,51,.14) !important;
        }

        /* Module slide-in */
        .module.active {
            animation: cardSlideUp .4s var(--ease) both;
        }

        /* ── Table row animations ── */
        tbody tr {
            transition: background .15s ease !important;
            animation: rowFadeIn .3s ease both;
        }
        tbody tr:hover td {
            background: var(--gray-100) !important;
        }

        /* ── Button animations ── */
        .btn {
            position: relative; overflow: hidden;
            transition: all .2s var(--ease) !important;
        }
        .btn:hover {
            transform: translateY(-1px) !important;
        }
        .btn:active {
            transform: translateY(0) scale(.97) !important;
        }
        /* Ripple */
        .btn::after {
            content: ''; position: absolute;
            width: 0; height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,.3);
            top: 50%; left: 50%;
            transform: translate(-50%,-50%);
            transition: width .4s ease, height .4s ease, opacity .4s ease;
            opacity: 0;
        }
        .btn:active::after {
            width: 200px; height: 200px; opacity: 0;
        }
        /* Glow on important buttons */
        .btn-orange, .btn-success {
            animation: btnGlow 3s ease-in-out infinite alternate;
        }
        @keyframes btnGlow {
            from { box-shadow: 0 4px 14px -6px rgba(249,115,22,.4); }
            to   { box-shadow: 0 6px 20px -6px rgba(249,115,22,.7); }
        }
        .btn-success {
            animation: btnGlowGreen 3s ease-in-out infinite alternate;
        }
        @keyframes btnGlowGreen {
            from { box-shadow: 0 4px 14px -6px rgba(22,163,74,.4); }
            to   { box-shadow: 0 6px 20px -6px rgba(22,163,74,.7); }
        }

        /* Loading state on buttons */
        .btn.loading {
            pointer-events: none; opacity: .8;
        }
        .btn.loading::before {
            content: ''; display: inline-block;
            width: 12px; height: 12px; border-radius: 50%;
            border: 2px solid rgba(255,255,255,.4);
            border-top-color: #fff;
            animation: btnSpin .7s linear infinite;
            margin-right: 6px; vertical-align: middle;
        }
        @keyframes btnSpin { to { transform: rotate(360deg); } }

        /* Nav link transition */
        .nav-link {
            transition: all .2s var(--ease), background .15s ease !important;
        }

        /* ── Modal animation enhancement ── */
        .modal-box {
            animation: modalSlideIn .3s var(--ease) !important;
        }
        @keyframes modalSlideIn {
            from { opacity: 0; transform: scale(.94) translateY(-16px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* ── Progress bars smooth fill ── */
        .sc-progress-fill {
            transition: width 1s var(--ease) !important;
        }

        /* ── Analytics KPI number animation ── */
        .dp-kpi-num, .stat-num, .sc-num, .mk-num {
            transition: color .3s ease;
        }

        /* ── Smooth section transitions ── */
        .topbar {
            animation: cardSlideUp .35s var(--ease) both;
        }

        /* ── Alert/rank rows ── */
        .alert-row, .rank-item, .req-mini-item {
            transition: transform .2s var(--ease), border-color .2s, box-shadow .2s !important;
        }
        .alert-row:hover { transform: translateX(4px) !important; }
        .rank-item:hover { transform: translateX(3px) !important; }

        /* ── Insight cards hover ── */
        .dp-ins-card {
            transition: background .15s ease, transform .2s var(--ease) !important;
        }
        .dp-ins-card:hover {
            transform: translateY(-2px) !important;
        }

        /* ── Sidebar logo area ── */
        .sidebar-brand {
            transition: background .3s ease;
        }
        .sidebar-brand:hover {
            background: rgba(255,255,255,.03);
        }

        /* ══════════════════════════════════════════════════════
           DARK THEME — Full comprehensive coverage
           Every surface, text, border, input, table, modal
           ══════════════════════════════════════════════════════ */
        body.theme-dark {
            /* Core palette overrides */
            --bg:       #0D1520;
            --card:     #162032;
            --gray-100: #1C2C40;
            --gray-200: #243650;
            --gray-400: #6B8CAE;
            --gray-600: #9AB5CC;
            --gray-800: #D6E8F5;
            --white:    #162032;
            --navy-mid: #162032;
            --navy-light: #1E3050;
            --shadow-sm: 0 1px 2px rgba(0,0,0,.3), 0 2px 8px rgba(0,0,0,.2);
            --shadow-md: 0 8px 28px -12px rgba(0,0,0,.5);
        }

        /* Body & background */
        body.theme-dark {
            background: radial-gradient(120% 80% at 100% 0%, rgba(28,90,166,.08) 0%, transparent 50%), #0D1520;
            color: #D6E8F5;
        }

        /* ── Topbar ── */
        body.theme-dark .topbar {
            background: rgba(22,32,50,.92) !important;
            border-color: #243650 !important;
            backdrop-filter: blur(14px);
        }
        body.theme-dark .topbar h2,
        body.theme-dark #page-title { color: #EAF3FB !important; }
        body.theme-dark #page-sub   { color: #6B8CAE !important; }
        body.theme-dark .topbar-action-btn {
            background: #1C2C40 !important;
            border-color: #243650 !important;
            color: #9AB5CC !important;
        }
        body.theme-dark .topbar-action-btn:hover {
            background: #1C5AA6 !important;
            color: #fff !important;
        }

        /* ── Cards ── */
        body.theme-dark .card {
            background: #162032 !important;
            border-color: #243650 !important;
            color: #D6E8F5;
        }
        body.theme-dark .card-header {
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .card-header h3 { color: #EAF3FB !important; }

        /* ── Stat cards ── */
        body.theme-dark .stat-card {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .stat-num,
        body.theme-dark .stat-info .stat-num { color: #EAF3FB !important; }
        body.theme-dark .stat-label,
        body.theme-dark .stat-info .stat-label { color: #6B8CAE !important; }

        /* ── Sum / mini cards ── */
        body.theme-dark .sum-card {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sum-card .sc-num  { color: #EAF3FB !important; }
        body.theme-dark .sum-card .sc-label { color: #6B8CAE !important; }

        /* ── Tables ── */
        body.theme-dark table { color: #D6E8F5; }
        body.theme-dark th {
            background: #1C2C40 !important;
            color: #6B8CAE !important;
            border-bottom-color: #243650 !important;
        }
        body.theme-dark td {
            border-bottom-color: #243650 !important;
            color: #D6E8F5;
        }
        body.theme-dark tbody tr:hover td { background: #1C2C40 !important; }
        body.theme-dark .table-wrap { border-radius: 12px; }

        /* ── Form inputs ── */
        body.theme-dark .form-group input,
        body.theme-dark .form-group select,
        body.theme-dark .form-group textarea,
        body.theme-dark .filter-select,
        body.theme-dark .search-field input,
        body.theme-dark .search-bar input,
        body.theme-dark input[type="text"],
        body.theme-dark input[type="number"],
        body.theme-dark input[type="password"],
        body.theme-dark input[type="date"],
        body.theme-dark select,
        body.theme-dark textarea {
            background: #1C2C40 !important;
            border-color: #243650 !important;
            color: #D6E8F5 !important;
        }
        body.theme-dark .form-group input:focus,
        body.theme-dark .form-group select:focus,
        body.theme-dark .form-group textarea:focus,
        body.theme-dark .search-field input:focus,
        body.theme-dark input:focus,
        body.theme-dark select:focus,
        body.theme-dark textarea:focus {
            background: #243650 !important;
            border-color: var(--orange) !important;
            color: #EAF3FB !important;
        }
        body.theme-dark .form-group label { color: #9AB5CC !important; }
        body.theme-dark ::placeholder { color: #4A6580 !important; }

        /* ── Modals ── */
        body.theme-dark .modal {
            background: rgba(0,0,0,.65) !important;
        }
        body.theme-dark .modal-box {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .modal-header {
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .modal-header h3 { color: #EAF3FB !important; }
        body.theme-dark .modal-footer {
            border-top-color: #243650 !important;
            background: #1C2C40 !important;
        }
        body.theme-dark .modal-close {
            background: #243650 !important;
            color: #9AB5CC !important;
        }
        body.theme-dark .modal-close:hover { background: var(--danger) !important; color: #fff !important; }

        /* ── Buttons ── */
        body.theme-dark .btn-ghost {
            background: #1C2C40 !important;
            border-color: #243650 !important;
            color: #9AB5CC !important;
        }
        body.theme-dark .btn-ghost:hover {
            background: #243650 !important;
            color: #D6E8F5 !important;
        }

        /* ── Navigation (sidebar stays dark naturally) ── */
        body.theme-dark .nav-section-label { color: rgba(255,255,255,.25) !important; }

        /* ── Section headings & labels ── */
        body.theme-dark h2, body.theme-dark h3, body.theme-dark h4 { color: #EAF3FB !important; }
        body.theme-dark p { color: #9AB5CC; }
        body.theme-dark strong { color: #EAF3FB; }
        body.theme-dark .dash-section-title { color: #EAF3FB !important; }
        body.theme-dark .dash-section-hd h4 { color: #EAF3FB !important; }

        /* ── Analytics Panel (dp-*) ── */
        body.theme-dark .dp-body,
        body.theme-dark .dp-insights {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .dp-kpis {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .dp-kpi {
            border-right-color: #243650 !important;
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .dp-kpi:hover { background: #1C2C40 !important; }
        body.theme-dark .dp-kpi-lbl { color: #6B8CAE !important; }
        body.theme-dark .dp-kpi-sub  { color: #4A6580 !important; }
        body.theme-dark .dp-trend-wrap,
        body.theme-dark .dp-sub-card {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .dp-chart-title { color: #EAF3FB !important; }
        body.theme-dark .dp-chart-sub   { color: #6B8CAE !important; }
        body.theme-dark .dp-leg         { color: #9AB5CC !important; }
        body.theme-dark .dp-loading {
            background: rgba(28,44,64,.9) !important;
            color: #6B8CAE !important;
        }
        body.theme-dark .dp-ins-hd {
            background: #1C2C40 !important;
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .dp-ins-title { color: #EAF3FB !important; }
        body.theme-dark .dp-ins-card {
            border-right-color: #243650 !important;
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .dp-ins-card:hover { background: #1C2C40 !important; }
        body.theme-dark .dp-ins-val  { color: #EAF3FB !important; }
        body.theme-dark .dp-ins-lbl  { color: #6B8CAE !important; }
        body.theme-dark .dp-ins-sub  { color: #4A6580 !important; }
        body.theme-dark .dp-list li  { border-bottom-color: #243650 !important; color: #9AB5CC !important; }
        body.theme-dark .dp-list li span { color: #D6E8F5 !important; }
        body.theme-dark .dp-sec-name { color: #D6E8F5 !important; }
        body.theme-dark .dp-sec-track { background: #243650 !important; }
        body.theme-dark .dp-rank-bar  { background: #243650 !important; }
        body.theme-dark .dp-donut-name { color: #9AB5CC !important; }
        body.theme-dark .dp-donut-val  { color: #EAF3FB !important; }
        body.theme-dark .dp-donut-bar-track { background: #243650 !important; }
        body.theme-dark #dp-donut-total { color: #EAF3FB !important; }
        body.theme-dark .dp-donut-lbl   { color: #6B8CAE !important; }

        /* ── Category cards ── */
        body.theme-dark .cat-card {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .cat-card-header { border-bottom-color: #243650 !important; }
        body.theme-dark .cat-card-title h4 { color: #EAF3FB !important; }
        body.theme-dark .cat-card-title p  { color: #6B8CAE !important; }
        body.theme-dark .cat-stat {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .cs-lbl { color: #6B8CAE !important; }
        body.theme-dark .cat-card-footer {
            background: #1C2C40 !important;
            border-top-color: #243650 !important;
            color: #6B8CAE !important;
        }
        body.theme-dark .cat-top-stat {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .ct-num { color: #EAF3FB !important; }
        body.theme-dark .ct-lbl { color: #6B8CAE !important; }

        /* ── Rank / activity lists ── */
        body.theme-dark .rank-item {
            background: #1C2C40 !important;
        }
        body.theme-dark .rank-name  { color: #EAF3FB !important; }
        body.theme-dark .rank-meta  { color: #6B8CAE !important; }
        body.theme-dark .rank-count { color: #EAF3FB !important; }
        body.theme-dark .activity-item { border-bottom-color: #243650 !important; }
        body.theme-dark .activity-title { color: #D6E8F5 !important; }
        body.theme-dark .activity-time  { color: #4A6580 !important; }

        /* ── Alert rows ── */
        body.theme-dark .alert-row {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .ar-name { color: #EAF3FB !important; }
        body.theme-dark .ar-meta { color: #6B8CAE !important; }

        /* ── Mini KPIs ── */
        body.theme-dark .mini-kpi {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .mk-lbl { color: #6B8CAE !important; }

        /* ── Recent request mini-list ── */
        body.theme-dark .req-mini-item {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .req-mini-name { color: #EAF3FB !important; }
        body.theme-dark .req-mini-meta { color: #6B8CAE !important; }

        /* ── Empty state ── */
        body.theme-dark .empty-state { color: #6B8CAE !important; }

        /* ── Section add form ── */
        body.theme-dark .section-add-form {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .section-add-form h4 { color: #EAF3FB !important; }

        /* ── Settings panel ── */
        body.theme-dark #settings-panel {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-tabs {
            background: #1C2C40 !important;
            border-bottom-color: #243650 !important;
        }
        body.theme-dark .sp-tab { color: #6B8CAE !important; }
        body.theme-dark .sp-tab:hover { color: #D6E8F5 !important; }
        body.theme-dark .sp-tab.active {
            background: #162032 !important;
            color: #EAF3FB !important;
        }
        body.theme-dark .sp-body { background: #162032 !important; }
        body.theme-dark .sp-section-title { color: #6B8CAE !important; }
        body.theme-dark .sp-section-title::after { background: #243650 !important; }
        body.theme-dark .sp-toggle-row {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-toggle-row:hover { background: #243650 !important; }
        body.theme-dark .sp-toggle-name { color: #D6E8F5 !important; }
        body.theme-dark .sp-toggle-desc { color: #6B8CAE !important; }
        body.theme-dark .sp-toggle-track { background: #2E4260 !important; }
        body.theme-dark .sp-select-row {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-select-row select {
            background: #243650 !important;
            border-color: #2E4260 !important;
            color: #D6E8F5 !important;
        }
        body.theme-dark .sp-color-row {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-slider-row {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-slider-name { color: #D6E8F5 !important; }
        body.theme-dark .sp-theme-card {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-theme-card:hover { border-color: #1C5AA6 !important; }
        body.theme-dark .sp-theme-label { color: #D6E8F5 !important; }
        body.theme-dark .sp-theme-sub  { color: #6B8CAE !important; }
        body.theme-dark .sp-mode-card {
            background: #1C2C40 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .sp-mode-label { color: #D6E8F5 !important; }
        body.theme-dark .sp-activity-item { border-bottom-color: #243650 !important; }
        body.theme-dark .sp-activity-text { color: #D6E8F5 !important; }
        body.theme-dark .sp-activity-time { color: #4A6580 !important; }
        body.theme-dark .sp-footer {
            background: #1C2C40 !important;
            border-top-color: #243650 !important;
        }

        /* ── Pending tooltip ── */
        body.theme-dark #req-tooltip {
            background: #162032 !important;
            border-color: #243650 !important;
        }
        body.theme-dark .rtt-name   { color: #EAF3FB !important; }
        body.theme-dark .rtt-desig  { color: #9AB5CC !important; }
        body.theme-dark .rtt-meta   { color: #4A6580 !important; }
        body.theme-dark .rtt-footer {
            background: #1C2C40 !important;
            color: #6B8CAE !important;
        }

        /* ── Page icon / breadcrumb ── */
        body.theme-dark #page-sub { color: #6B8CAE !important; }

        /* ── Dividers & misc text ── */
        body.theme-dark .section-divider-label { color: #6B8CAE !important; }
        body.theme-dark .section-divider-label::before,
        body.theme-dark .section-divider-label::after { background: #243650 !important; }
        body.theme-dark .dash-divider { color: #4A6580 !important; }
        body.theme-dark .dash-divider::before,
        body.theme-dark .dash-divider::after { background: #243650 !important; }
        body.theme-dark .module-header-badge {
            background: rgba(28,90,166,.2) !important;
            color: #5B8BC9 !important;
            border-color: rgba(28,90,166,.3) !important;
        }

        /* ── Supply settings dark card ── */
        body.theme-dark .supply-settings-card {
            background: linear-gradient(135deg,#1A2C44,#1E3050) !important;
        }

        /* ── Row backgrounds for status ── */
        body.theme-dark tr[style*="background:#fffbeb"] td { background: rgba(217,119,6,.08) !important; }
        body.theme-dark tr[style*="background:#f0fdf4"] td { background: rgba(22,163,74,.07) !important; }
        body.theme-dark tr[style*="background:#f0f9ff"] td { background: rgba(14,165,233,.07) !important; }

        /* ── Scrollbars ── */
        body.theme-dark ::-webkit-scrollbar { background: #1C2C40; }
        body.theme-dark ::-webkit-scrollbar-thumb { background: #2E4260; border-radius: 4px; }
        /* Request Archives dark mode */
        body.theme-dark .arc-toolbar { background: linear-gradient(135deg,#0A1E35,#0D2540,#1A3A6E) !important; }
        body.theme-dark .arc-filters, body.theme-dark .arc-date-row, body.theme-dark .arc-stats,
        body.theme-dark .arc-table-wrap, body.theme-dark .arc-pager { background: #162032 !important; border-color: #243650 !important; }
        body.theme-dark .arc-search, body.theme-dark .arc-filter-sel, body.theme-dark .arc-date-input { background: #1C2C40 !important; border-color: #243650 !important; color: #D6E8F5 !important; }
        body.theme-dark .arc-table th { background: #1C2C40 !important; color: #6B8CAE !important; }
        body.theme-dark .arc-table td { color: #D6E8F5 !important; border-bottom-color: #243650 !important; }
        body.theme-dark .arc-table tbody tr:hover { background: #1C2C40 !important; }
        body.theme-dark .arc-stat-num { color: #EAF3FB !important; }
        body.theme-dark .arc-stat-lbl { color: #6B8CAE !important; }

        /* ══ Gray Theme ══ */
        body.theme-gray {
            --bg: #F0F2F5; --card: #FAFAFA;
            --navy-mid: #374151; --navy-light: #4B5563;
            --gray-800: #111827;
        }
        body.theme-gray .card,
        body.theme-gray .stat-card { border-color: #D1D5DB !important; }
        body.theme-gray h2, body.theme-gray h3,
        body.theme-gray h4 { color: #111827 !important; }

        /* ══ Minimal Theme ══ */
        body.theme-minimal {
            --bg: #FFFFFF; --card: #FFFFFF;
            --gray-100: #F9FAFB;
        }
        body.font-sm { font-size: 13px; }
        body.font-md { font-size: 14px; }
        body.font-lg { font-size: 15px; }
        body.layout-compact .main-content { padding: 16px; }
        body.layout-compact .card { padding: 16px; }
        body.layout-compact .stat-card { padding: 16px; }
        body.no-animations * { animation: none !important; transition: none !important; }


        /* ── Custom Confirm Dialog ── */
        #idx-confirm-overlay {
            position: fixed; inset: 0; z-index: 9000;
            background: rgba(7,26,51,.55);
            backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; visibility: hidden;
            transition: opacity .22s ease, visibility .22s ease;
        }
        #idx-confirm-overlay.open { opacity: 1; visibility: visible; }
        #idx-confirm-box {
            background: #fff; border-radius: 20px;
            width: 100%; max-width: 420px; margin: 20px;
            box-shadow: 0 30px 80px -20px rgba(7,26,51,.5);
            animation: idxCCIn .25s var(--ease) both;
            overflow: hidden;
        }
        @keyframes idxCCIn {
            from { opacity:0; transform:scale(.93) translateY(-10px); }
            to   { opacity:1; transform:scale(1)   translateY(0); }
        }
        #idx-confirm-box .icc-header { padding: 22px 22px 0; }
        #idx-confirm-box .icc-icon-wrap {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; margin-bottom: 14px;
        }
        #idx-confirm-box .icc-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 17px; font-weight: 800; color: var(--navy-mid); margin-bottom: 6px;
        }
        #idx-confirm-box .icc-body {
            padding: 4px 22px 18px;
            font-size: 13.5px; color: var(--gray-600); line-height: 1.6;
        }
        #idx-confirm-box .icc-meta {
            background: var(--gray-100); border: 1px solid var(--gray-200);
            border-radius: 10px; padding: 9px 14px;
            font-size: 12.5px; color: var(--navy-mid); font-weight: 600; margin-top: 10px;
        }
        #idx-confirm-box .icc-footer {
            padding: 14px 20px; border-top: 1px solid var(--gray-200);
            display: flex; justify-content: flex-end; gap: 10px;
            background: var(--gray-100);
        }
        /* Dark theme support */
        body.theme-dark #idx-confirm-box { background: #162032 !important; border-color: #243650; }
        body.theme-dark #idx-confirm-box .icc-footer { background: #1C2C40 !important; border-color: #243650 !important; }
        body.theme-dark #idx-confirm-box .icc-title { color: #EAF3FB !important; }
        body.theme-dark #idx-confirm-box .icc-body  { color: #9AB5CC !important; }
        body.theme-dark #idx-confirm-box .icc-meta  { background: #243650 !important; border-color: #2E4260 !important; color: #D6E8F5 !important; }

        /* ── Action Loading Overlay ── */
        #idx-loading-overlay {
            position: fixed; inset: 0; z-index: 9500;
            background: rgba(7,26,51,.6);
            backdrop-filter: blur(6px);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 20px;
            opacity: 0; visibility: hidden;
            transition: opacity .2s ease, visibility .2s ease;
        }
        #idx-loading-overlay.open { opacity: 1; visibility: visible; }
        #idx-loading-overlay .ilo-spinner {
            width: 56px; height: 56px;
            border: 4px solid rgba(255,255,255,.2);
            border-top-color: var(--orange);
            border-radius: 50%;
            animation: iloSpin .8s linear infinite;
        }
        @keyframes iloSpin { to { transform: rotate(360deg); } }
        #idx-loading-overlay .ilo-text { font-family: 'Plus Jakarta Sans',sans-serif; font-size:16px; font-weight:700; color:#fff; }
        #idx-loading-overlay .ilo-sub  { font-size:12px; color:rgba(255,255,255,.6); margin-top:-12px; }
    </style>
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><img src="assets/DPWH.png" alt="DPWH" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=&quot;fas fa-hard-hat&quot; style=&quot;font-size:20px;color:#fff&quot;></i>'"></div>
        <div class="brand-text">
            <h3>DPWH Inventory</h3>
            <p>NV 2nd District Engineering Office</p>
        </div>
    </div>

    <!-- Logged-in user card -->
    <div class="sidebar-user">
        <div class="sidebar-avatar"><i class="fas fa-user-shield"></i></div>
        <div class="sidebar-user-info">
            <h4><?= $fullname ?></h4>
            <span class="role-badge">ADMINISTRATOR</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <div class="nav-item">
            <div class="nav-link active" data-module="dashboard">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="inventory">
                <i class="fas fa-boxes"></i> Inventory Management
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="categories">
                <i class="fas fa-layer-group"></i> Inventory Categories
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="requests">
                <i class="fas fa-clipboard-list"></i> Section Requests
                <span class="nav-badge" id="req-badge"
                    onmouseenter="showReqTooltip(this)"
                    onmouseleave="hideReqTooltip()">0</span>
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="waste">
                <i class="fas fa-trash-alt"></i> Waste Materials
            </div>
        </div>

        <div class="nav-section-label">Administration</div>
        <div class="nav-item">
            <div class="nav-link" data-module="office-units">
                <i class="fas fa-sitemap"></i> Office / Unit
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="users">
                <i class="fas fa-users"></i> Users
            </div>
        </div>

        <div class="nav-section-label">Archives</div>
        <div class="nav-item">
            <div class="nav-link" data-module="request-archives">
                <i class="fas fa-archive"></i> Request Archives
            </div>
        </div>
    </nav>

    <div class="sidebar-footer">
        <button class="logout-btn-sidebar" onclick="window.location='logout.php'">
            <i class="fas fa-sign-out-alt"></i> Sign Out
        </button>
    </div>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- Topbar -->
    <div class="topbar">
        <div class="page-breadcrumb">
            <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="fas fa-bars"></i></button>
            <div class="page-icon-wrap"><i class="fas fa-tachometer-alt" id="page-icon-i"></i></div>
            <div>
                <h2 id="page-title">Dashboard</h2>
                <p id="page-sub">Welcome back, <?= $fullname ?> &mdash; DPWH NV 2nd DEO</p>
            </div>
        </div>
        <div class="topbar-actions">
            <button class="topbar-action-btn" onclick="openSettings()" title="Settings" id="settings-btn">
                <i class="fas fa-gear"></i>
                <span class="topbar-action-label">Settings</span>
            </button>
        </div>
    </div>

    <!-- DASHBOARD MODULE -->
    <div class="module active" id="module-dashboard">

        <!-- ── TOP STAT CARDS ── -->
        <div class="stats-grid" id="dash-stats">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-boxes"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-items">—</div>
                    <div class="stat-label">Total Inventory Items</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-users">—</div>
                    <div class="stat-label">Registered Users</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-building"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-sections">—</div>
                    <div class="stat-label">Office / Units</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold"><i class="fas fa-clipboard-check"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="stat-pending">—</div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
        </div>

        <!-- ── ANALYTICS DASHBOARD ── -->
        <?php include __DIR__ . '/analytics_panel.php'; ?>

        <!-- ── INVENTORY CATEGORIES OVERVIEW (Dashboard) ── -->
        <div class="card" style="margin-bottom:18px" id="dash-cat-card">
            <div class="card-header">
                <h3><i class="fas fa-layer-group" style="color:var(--orange)"></i> Inventory Categories Overview</h3>
                <div style="display:flex;align-items:center;gap:10px">
                    <span class="module-header-badge"><i class="fas fa-database"></i> Live Data</span>
                    <button class="btn btn-ghost btn-sm" onclick="switchToModule('categories')"><i class="fas fa-arrow-right"></i> Full View</button>
                </div>
            </div>
            <!-- Category top KPIs -->
            <div class="cat-top-stats" id="cat-top-stats">
                <div class="cat-top-stat">
                    <div class="cat-ts-icon" style="background:rgba(28,90,166,.1);color:var(--navy-500)"><i class="fas fa-tags"></i></div>
                    <div class="cat-ts-info"><div class="ct-num" id="cat-kpi-total">—</div><div class="ct-lbl">Total Categories</div></div>
                </div>
                <div class="cat-top-stat">
                    <div class="cat-ts-icon" style="background:rgba(249,115,22,.1);color:var(--orange)"><i class="fas fa-star"></i></div>
                    <div class="cat-ts-info"><div class="ct-num" id="cat-kpi-most">—</div><div class="ct-lbl">Most Stocked Category</div></div>
                </div>
                <div class="cat-top-stat">
                    <div class="cat-ts-icon" style="background:rgba(217,119,6,.1);color:var(--warning)"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="cat-ts-info"><div class="ct-num" id="cat-kpi-lowcat">—</div><div class="ct-lbl">Categories w/ Low Stock</div></div>
                </div>
                <div class="cat-top-stat">
                    <div class="cat-ts-icon" style="background:rgba(8,145,178,.1);color:#0891B2"><i class="fas fa-clock-rotate-left"></i></div>
                    <div class="cat-ts-info"><div class="ct-num" id="cat-kpi-recent">—</div><div class="ct-lbl">Recently Added (30d)</div></div>
                </div>
            </div>
            <!-- Category Cards Grid -->
            <div class="cat-overview-grid" id="dash-cat-grid">
                <div class="empty-state" style="grid-column:1/-1;padding:30px"><i class="fas fa-spinner fa-spin"></i><p>Loading categories…</p></div>
            </div>
        </div>

        <!-- ── REQUEST MONITORING & ANALYTICS ── -->
        <div class="card" style="margin-bottom:18px">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list" style="color:var(--orange)"></i> Request Monitoring &amp; Analytics</h3>
                <span class="sc-badge sum-c-blue" style="font-size:11px;padding:3px 10px">Live Data</span>
            </div>
            <div class="summary-grid" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr))">
                <div class="sum-card sum-c-navy">
                    <div class="sc-icon"><i class="fas fa-clipboard"></i></div>
                    <div class="sc-num" id="req-sum-total">—</div>
                    <div class="sc-label">Total Requests</div>
                </div>
                <div class="sum-card sum-c-gold">
                    <div class="sc-icon"><i class="fas fa-hourglass-half"></i></div>
                    <div class="sc-num" id="req-sum-pending">—</div>
                    <div class="sc-label">Pending</div>
                </div>
                <div class="sum-card sum-c-green">
                    <div class="sc-icon"><i class="fas fa-circle-check"></i></div>
                    <div class="sc-num" id="req-sum-approved">—</div>
                    <div class="sc-label">Approved</div>
                </div>
                <div class="sum-card sum-c-red">
                    <div class="sc-icon"><i class="fas fa-circle-xmark"></i></div>
                    <div class="sc-num" id="req-sum-rejected">—</div>
                    <div class="sc-label">Rejected</div>
                </div>
                <div class="sum-card sum-c-blue">
                    <div class="sc-icon"><i class="fas fa-calendar-day"></i></div>
                    <div class="sc-num" id="req-sum-daily">—</div>
                    <div class="sc-label">Today</div>
                </div>
                <div class="sum-card sum-c-teal">
                    <div class="sc-icon"><i class="fas fa-calendar-week"></i></div>
                    <div class="sc-num" id="req-sum-weekly">—</div>
                    <div class="sc-label">This Week</div>
                </div>
                <div class="sum-card">
                    <div class="sc-icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="sc-num" id="req-sum-monthly">—</div>
                    <div class="sc-label">This Month</div>
                </div>
                <div class="sum-card sum-c-navy">
                    <div class="sc-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="sc-num" id="req-sum-yearly">—</div>
                    <div class="sc-label">This Year</div>
                </div>
            </div>
        </div>

        <!-- ── SECTION / ALERTS / ACTIVITY ROW ── -->
        <div class="dash-two-col">

            <!-- LEFT: Section activity + most requested -->
            <div style="display:flex;flex-direction:column;gap:18px">

                <!-- Most Active Section -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-trophy" style="color:var(--warning)"></i> Section / Office Activity Summary</h3>
                        <span class="sc-badge sum-c-gold" style="font-size:10px;padding:2px 9px">Top Requesters</span>
                    </div>
                    <div class="rank-list" id="section-rank-list" style="--card-accent:var(--orange)">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

                <!-- Most Requested Item -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-star" style="color:var(--orange)"></i> Most Requested Items</h3>
                        <span class="sc-badge" style="font-size:10px;padding:2px 9px">All Time</span>
                    </div>
                    <div class="rank-list" id="item-rank-list" style="--card-accent:var(--navy-500)">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

                <!-- Most Active User -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-check" style="color:var(--success)"></i> Most Active Users</h3>
                    </div>
                    <div class="rank-list" id="user-rank-list" style="--card-accent:var(--success)">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

            </div>

            <!-- RIGHT: Stock alerts + recent activity -->
            <div style="display:flex;flex-direction:column;gap:18px">

                <!-- Stock Alerts -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-triangle-exclamation"></i> Inventory Stock Notifications</h3>
                        <button class="btn btn-orange btn-sm" onclick="switchToModule('inventory')"><i class="fas fa-boxes"></i> Manage</button>
                    </div>
                    <div class="mini-kpis" style="margin-bottom:16px">
                        <div class="mini-kpi"><div class="mk-num" id="kpi-instock" style="color:var(--success)">—</div><div class="mk-lbl">In Stock</div></div>
                        <div class="mini-kpi"><div class="mk-num" id="kpi-low" style="color:var(--warning)">—</div><div class="mk-lbl">Low Stock</div></div>
                        <div class="mini-kpi"><div class="mk-num" id="kpi-out" style="color:var(--danger)">—</div><div class="mk-lbl">Out of Stock</div></div>
                        <div class="mini-kpi"><div class="mk-num" id="kpi-totalqty" style="color:var(--navy-500)">—</div><div class="mk-lbl">Total Units</div></div>
                    </div>
                    <div class="dash-section-title"><i class="fas fa-bell"></i> Items needing attention</div>
                    <div class="alert-list" id="stockAlertList">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock-rotate-left"></i> Recent System Activities</h3>
                    </div>
                    <div class="activity-feed" id="activityFeed">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

                <!-- Recent Requests quick list -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list-check" style="color:var(--navy-500)"></i> Recent Requests</h3>
                        <button class="btn btn-ghost btn-sm" onclick="switchToModule('requests')"><i class="fas fa-arrow-right"></i> View All</button>
                    </div>
                    <div class="req-mini-list" id="recent-req-list">
                        <div class="empty-state" style="padding:20px"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ── SUPPLY OFFICER SETTINGS (bottom) ── -->
        <div class="supply-settings-card card">
            <div class="card-header" style="border-bottom:1px solid rgba(255,255,255,.1);margin-bottom:16px;padding-bottom:12px">
                <h3><i class="fas fa-id-badge"></i> Supply Officer / OIC-Supply Settings</h3>
                <span style="font-size:11px;color:rgba(255,255,255,.45);background:rgba(255,255,255,.08);padding:4px 10px;border-radius:8px;font-weight:600"><i class="fas fa-lock" style="font-size:10px"></i> Admin only</span>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:14px;align-items:flex-end">
                <div class="form-group" style="margin:0">
                    <label>Officer-in-Charge / Supply Officer Name</label>
                    <input type="text" id="supply-officer-name" placeholder="e.g. JOEL G. CIA" value="<?= $supply_name ?>">
                </div>
                <div class="form-group" style="margin:0">
                    <label>Position / Designation</label>
                    <input type="text" id="supply-officer-position" placeholder="e.g. OIC-Supply Unit" value="<?= $supply_position ?>">
                </div>
                <button class="btn btn-orange" onclick="saveSupplyOfficer()" style="height:44px;white-space:nowrap"><i class="fas fa-save"></i> Save</button>
            </div>
            <div class="ss-note"><i class="fas fa-info-circle"></i> This name and position will appear on the <strong style="color:rgba(255,255,255,.7)">Approved by</strong> section of all printed request receipts. Section users cannot modify this.</div>
        </div>

    </div>

    <!-- INVENTORY MODULE -->
    <div class="module" id="module-inventory">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-boxes"></i> Inventory Management Overview</h3>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button class="btn btn-ghost btn-sm" onclick="printInventoryStockCard()"><i class="fas fa-print"></i> Print Stock Card</button>
                    <button class="btn btn-ghost btn-sm" onclick="document.getElementById('excelImportInput').click()"><i class="fas fa-file-excel"></i> Import from Excel</button>
                    <input type="file" id="excelImportInput" accept=".xlsx,.xls" style="display:none" onchange="importFromExcel(this)">
                    <button class="btn btn-danger btn-sm" onclick="deleteAllInventory()" id="btn-delete-all-inv" title="Delete all inventory items"><i class="fas fa-trash-can"></i> Delete All Items</button>
                    <button class="btn btn-orange" onclick="openInvModal()"><i class="fas fa-plus"></i> Add Item</button>
                </div>
            </div>
            <!-- PR Filter Bar -->
            <div id="pr-filter-bar" style="padding:10px 0 6px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <span style="font-size:12px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px"><i class="fas fa-hashtag"></i> PR Filter:</span>
                <button class="btn btn-sm pr-filter-btn active" data-pr="all" onclick="setPRFilter('all',this)" style="background:var(--navy-mid);color:#fff">All PRs</button>
                <div id="pr-filter-btns" style="display:flex;gap:6px;flex-wrap:wrap"></div>
                <button class="btn btn-ghost btn-sm" onclick="openNewPRModal()" title="Add items under a new PR number" style="margin-left:6px"><i class="fas fa-plus-circle"></i> New PR</button>
            </div>
            <div class="toolbar">
                <div class="search-field" id="inv-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="invSearch" placeholder="Search items..." oninput="loadInventory()">
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Stock No.</th>
                            <th>Item / Category</th>
                            <th>Description</th>
                            <th>Unit of Measurement</th>
                            <th>Balance QTY</th>
                            <th>Re-order Point</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="inv-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- CATEGORIES MODULE -->
    <div class="module" id="module-categories">

        <!-- Top KPIs -->
        <div class="stats-grid" style="margin-bottom:20px" id="cat-module-stats">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-tags"></i></div>
                <div class="stat-info"><div class="stat-num" id="catm-total">—</div><div class="stat-label">Total Categories</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-boxes"></i></div>
                <div class="stat-info"><div class="stat-num" id="catm-items">—</div><div class="stat-label">Total Inventory Items</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold"><i class="fas fa-triangle-exclamation"></i></div>
                <div class="stat-info"><div class="stat-num" id="catm-lowcat">—</div><div class="stat-label">Categories w/ Low Stock</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
                <div class="stat-info"><div class="stat-num" id="catm-healthy">—</div><div class="stat-label">Healthy Categories</div></div>
            </div>
        </div>

        <!-- Header -->
        <div class="card" style="margin-bottom:18px">
            <div class="card-header">
                <h3><i class="fas fa-layer-group" style="color:var(--orange)"></i> Inventory Categories Overview</h3>
                <div style="display:flex;align-items:center;gap:10px">
                    <button class="btn btn-ghost btn-sm" onclick="printInventoryStockCard()"><i class="fas fa-print"></i> Print Stock Card</button>
                    <button class="btn btn-ghost btn-sm" onclick="loadCategoryModule()"><i class="fas fa-sync-alt"></i> Refresh</button>
                    <button class="btn btn-orange" onclick="switchToModule('inventory')"><i class="fas fa-plus"></i> Add Inventory Item</button>
                </div>
            </div>

            <!-- Category Cards -->
            <div class="cat-overview-grid" id="cat-module-grid">
                <div class="empty-state" style="grid-column:1/-1;padding:40px">
                    <i class="fas fa-spinner fa-spin"></i><p>Loading categories…</p>
                </div>
            </div>
        </div>

        <!-- Category Detail Table -->
        <div class="card" id="cat-detail-card" style="display:none">
            <div class="card-header">
                <h3 id="cat-detail-title"><i class="fas fa-list" style="color:var(--orange)"></i> Category Items</h3>
                <div style="display:flex;gap:8px">
                    <span id="cat-detail-count" class="module-header-badge">0 items</span>
                    <button class="btn btn-ghost btn-sm" onclick="closeCatDetail()"><i class="fas fa-times"></i> Close</button>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Stock No.</th>
                            <th>Item Name</th>
                            <th>Description</th>
                            <th>Unit</th>
                            <th style="text-align:center">Balance QTY</th>
                            <th style="text-align:center">Reorder</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="cat-detail-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- REQUESTS MODULE -->
    <div class="module" id="module-requests">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Request Monitoring &amp; Analytics</h3>
                <div style="display:flex;gap:10px;align-items:center">
                    <div class="search-field">
                        <i class="fas fa-search"></i>
                        <input type="text" id="reqSearch" placeholder="Search section, name, req#..." oninput="filterRequests()">
                    </div>
                    <select id="reqStatusFilter" onchange="filterRequests()" style="padding:8px 12px;border:1.5px solid var(--gray-200);border-radius:10px;font-family:'Sora',sans-serif;font-size:13px;color:var(--gray-800);background:white;cursor:pointer">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Stand By">Stand By</option>
                        <option value="Received">Received</option>
                        <option value="Rejected">Rejected</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                    <button class="btn btn-ghost btn-sm" onclick="loadRequests()"><i class="fas fa-sync-alt"></i></button>
                    <button class="btn btn-danger btn-sm" id="reqBulkDeleteBtn" style="display:none" onclick="reqBulkDelete()">
                        <i class="fas fa-trash"></i> Delete Selected (<span id="reqSelCount">0</span>)
                    </button>
                </div>
            </div>
            <!-- Bulk select bar -->
            <div id="reqBulkBar" style="display:none;padding:8px 16px;background:#fee2e2;border-bottom:1px solid #fca5a5;align-items:center;gap:12px;font-size:12.5px;color:#b91c1c">
                <input type="checkbox" id="reqSelectAll" onchange="reqToggleAll(this.checked)" style="width:15px;height:15px;cursor:pointer">
                <label for="reqSelectAll" style="cursor:pointer;font-weight:600">Select All Visible</label>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:36px"><input type="checkbox" id="reqHeadCheck" onchange="reqToggleAll(this.checked)" style="width:15px;height:15px;cursor:pointer"></th>
                            <th>Req #</th><th>Date</th><th>Section</th><th>Requested By</th>
                            <th>Items</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="req-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- WASTE MODULE -->
    <div class="module" id="module-waste">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-recycle"></i></div>
                <div class="stat-info"><div class="stat-num" id="waste-total">0</div><div class="stat-label">Disposal Records</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold"><i class="fas fa-weight-hanging"></i></div>
                <div class="stat-info"><div class="stat-num" id="waste-qty">0</div><div class="stat-label">Total Units Disposed</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-info"><div class="stat-num" id="waste-month">0</div><div class="stat-label">This Month</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-clipboard-check"></i></div>
                <div class="stat-info"><div class="stat-num" id="waste-categories">0</div><div class="stat-label">Categories Logged</div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-trash-can-arrow-up"></i> Log Waste / Disposed Material</h3>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Item / Material Name</label>
                    <input type="text" id="waste-item" placeholder="e.g. Damaged office chair">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select id="waste-cat">
                        <option>Office Supplies</option>
                        <option>IT Equipment</option>
                        <option>Janitorial Supplies</option>
                        <option>Safety Equipment</option>
                        <option>Construction Materials</option>
                        <option>Scrap / Condemned</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" id="waste-quantity" value="1" min="1">
                </div>
                <div class="form-group">
                    <label>Disposal Date</label>
                    <input type="date" id="waste-date">
                </div>
            </div>
            <div class="form-group">
                <label>Reason / Method of Disposal</label>
                <input type="text" id="waste-reason" placeholder="e.g. Beyond economical repair — turned over to GSO">
            </div>
            <button class="btn btn-orange" onclick="addWaste()"><i class="fas fa-plus"></i> Record Disposal</button>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list-check"></i> Disposal Log</h3>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <div class="search-field"><i class="fas fa-search"></i>
                        <input type="text" id="wasteSearch" placeholder="Search disposals..." oninput="renderWaste()"></div>
                    <button class="btn btn-ghost btn-sm" onclick="exportWasteCSV()"><i class="fas fa-file-csv"></i> Export</button>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Item / Material</th><th>Category</th><th>Qty</th><th>Reason</th><th></th></tr></thead>
                    <tbody id="waste-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- OFFICE / UNIT MODULE -->
    <div class="module" id="module-office-units">

        <!-- Add Section Account Form -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-plus-circle"></i> Add Section Account</h3>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Section / Unit Name</label>
                    <input type="text" id="new-section-name" placeholder="e.g. Construction Section">
                </div>
                <div class="form-group">
                    <label>Full Name (Person)</label>
                    <input type="text" id="new-section-fullname" placeholder="e.g. Anthony Sumaling">
                </div>
                <div class="form-group">
                    <label>Position / Designation</label>
                    <input type="text" id="new-section-position" placeholder="e.g. Construction Engineer">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="new-section-username" placeholder="e.g. construction_sec">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="new-section-password" placeholder="Set account password">
                </div>
            </div>
            <div style="margin-top: 6px;">
                <button class="btn btn-orange" onclick="addSectionAccount()">
                    <i class="fas fa-plus"></i> Create Section Account
                </button>
            </div>
        </div>

        <!-- Sections Table -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-sitemap"></i> Office / Units</h3>
                <button class="btn btn-ghost btn-sm" onclick="loadSections()"><i class="fas fa-sync-alt"></i> Refresh</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Section / Unit Name</th>
                            <th>Assigned Users</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sections-body">
                        <tr><td colspan="3" style="text-align:center; padding: 30px; color: var(--gray-400);">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- USERS MODULE -->
    <div class="module" id="module-users">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> System User Management</h3>
                <div style="display:flex;gap:10px;align-items:center;">
                    <div class="search-field">
                        <i class="fas fa-search"></i>
                        <input type="text" id="userSearch" placeholder="Search name or username..." oninput="filterUsers()">
                    </div>
                    <button class="btn btn-ghost btn-sm" onclick="loadUsers()"><i class="fas fa-sync-alt"></i></button>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th><th>Username</th><th>Role</th><th>Section / Unit</th><th>Position</th><th>Password</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="users-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- REQUEST ARCHIVES MODULE -->
    <div class="module" id="module-request-archives">
        <?php include __DIR__ . '/archive_panel.php'; ?>
    </div>

</div><!-- /main-content -->

<!-- ===== MODALS ===== -->

<!-- Edit Section Modal -->
<div class="modal" id="editSectionModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--orange)"></i> Edit Section</h3>
            <button class="modal-close" onclick="closeModal('editSectionModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="edit-section-old">
            <div class="form-group">
                <label>Section / Unit Name</label>
                <input type="text" id="edit-section-name">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('editSectionModal')">Cancel</button>
            <button class="btn btn-orange" onclick="saveEditSection()">Save Changes</button>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal" id="editUserModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit" style="color:var(--orange)"></i> Edit User</h3>
            <button class="modal-close" onclick="closeModal('editUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="edit-user-id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="edit-user-fullname">
            </div>
            <div class="form-group">
                <label>Position / Designation</label>
                <input type="text" id="edit-user-position" placeholder="e.g. Construction Engineer">
            </div>
            <div class="form-group">
                <label>Section / Unit</label>
                <input type="text" id="edit-user-section">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('editUserModal')">Cancel</button>
            <button class="btn btn-orange" onclick="saveEditUser()">Save Changes</button>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal" id="resetPwModal">
    <div class="modal-box" style="max-width:420px">
        <div class="modal-header">
            <h3><i class="fas fa-key" style="color:var(--warning)"></i> Reset Password</h3>
            <button class="modal-close" onclick="closeModal('resetPwModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="reset-user-id">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" id="reset-pw-input" placeholder="Enter new password (min. 4 chars)">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('resetPwModal')">Cancel</button>
            <button class="btn btn-warning" onclick="doResetPw()">Reset Password</button>
        </div>
    </div>
</div>

<!-- Inventory Modal -->
<div class="modal" id="invModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="inv-modal-title"><i class="fas fa-box" style="color:var(--orange)"></i> Add Inventory Item</h3>
            <button class="modal-close" onclick="closeModal('invModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="inv-id">
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Stock No.</label>
                    <input type="text" id="inv-code" placeholder="e.g. OS-001">
                </div>
                <div class="form-group">
                    <label>P.R. Number</label>
                    <input type="text" id="inv-pr-number" placeholder="e.g. 2025-10-099">
                </div>
            </div>
            <div class="form-group">
                <label>Category (Item)</label>
                <select id="inv-cat">
                    <option>Office Supplies</option>
                    <option>IT Equipment</option>
                    <option>Janitorial Supplies</option>
                    <option>Safety Equipment</option>
                    <option>Construction Materials</option>
                </select>
            </div>
            <div class="form-group">
                <label>Item Name *</label>
                <input type="text" id="inv-name" placeholder="e.g. Battery AA">
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" id="inv-desc" placeholder="e.g. Battery A4, 2PCS/PACK">
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Unit of Measurement</label>
                    <input type="text" id="inv-unit" placeholder="e.g. Pack, pc, ream">
                </div>
                <div class="form-group">
                    <label>Balance QTY</label>
                    <input type="number" id="inv-qty" value="0">
                </div>
                <div class="form-group">
                    <label>Re-order Point</label>
                    <input type="number" id="inv-reorder" value="5">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('invModal')">Cancel</button>
            <button class="btn btn-orange" onclick="saveInventory()">Save Item</button>
        </div>
    </div>
</div>

<!-- View Request Modal -->
<div class="modal" id="viewReqModal">
    <div class="modal-box" style="max-width:560px">
        <div class="modal-header">
            <h3><i class="fas fa-file-alt" style="color:var(--info)"></i> Request Details</h3>
            <button class="modal-close" onclick="closeModal('viewReqModal')">&times;</button>
        </div>
        <div class="modal-body" id="view-req-body"></div>
        <div class="modal-footer" id="view-req-footer">
            <button class="btn btn-ghost" onclick="closeModal('viewReqModal')">Close</button>
        </div>
    </div>
</div>

<!-- Stand By Modal -->
<div class="modal" id="standByModal">
    <div class="modal-box" style="max-width:440px">
        <div class="modal-header">
            <h3><i class="fas fa-pause-circle" style="color:var(--warning)"></i> Put Request on Stand By</h3>
            <button class="modal-close" onclick="closeModal('standByModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="standby-req-id">
            <p style="font-size:13px;color:var(--gray-600);margin-bottom:14px;line-height:1.6">
                <i class="fas fa-info-circle" style="color:var(--info)"></i>
                The request will be placed on hold. The section will be notified to wait while the item is being prepared or reviewed.
            </p>
            <div class="form-group">
                <label>Note to Section <span style="font-weight:400;color:var(--gray-400)">(optional)</span></label>
                <textarea id="standby-note-input" rows="3" placeholder="e.g. Item is being restocked, please wait…" style="width:100%;padding:10px 13px;border:1.5px solid var(--gray-200);border-radius:10px;font-family:'Inter',sans-serif;font-size:13px;resize:vertical;transition:border-color .2s" onfocus="this.style.borderColor='var(--navy-500)'" onblur="this.style.borderColor='var(--gray-200)'"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('standByModal')">Cancel</button>
            <button class="btn btn-warning" onclick="doStandByReq()"><i class="fas fa-pause"></i> Confirm Stand By</button>
        </div>
    </div>
</div>

<!-- ===== APPROVAL RECEIPT MODAL ===== -->
<div class="modal" id="approvalReceiptModal">
    <div class="modal-box" style="max-width:860px;width:95vw;max-height:95vh;display:flex;flex-direction:column">
        <div class="modal-header" style="flex-shrink:0">
            <div>
                <h3><i class="fas fa-file-alt" style="color:var(--success)"></i> Request Receipt — Ready to Print</h3>
                <div id="receipt-modal-req-num" style="font-size:11.5px;color:var(--gray-400);margin-top:3px;font-family:'JetBrains Mono',monospace;padding-left:2px"></div>
            </div>
            <button class="modal-close" onclick="closeModal('approvalReceiptModal')">&times;</button>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--gray-200);flex-shrink:0;display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-orange" onclick="printReceiptAndApprove()" style="flex:1;min-width:200px"><i class="fas fa-print"></i> Print &amp; Approve Request</button>
            <button class="btn btn-ghost" onclick="closeModal('approvalReceiptModal')" style="min-width:100px">Cancel</button>
        </div>
        <div style="flex:1;overflow-y:auto;overflow-x:auto;padding:16px;background:#e5e7eb">
            <div id="receiptPreviewWrap" style="background:#fff;box-shadow:0 4px 24px rgba(0,0,0,.18);border-radius:4px;min-width:680px;overflow:hidden">
                <div id="receiptPreviewContent"></div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden print frame (populated before window.print()) -->
<div id="printReceiptFrame" style="display:none"></div>

<!-- New PR Modal -->
<div class="modal" id="newPRModal">
    <div class="modal-box" style="max-width:520px">
        <div class="modal-header">
            <h3><i class="fas fa-hashtag" style="color:var(--orange)"></i> Import Items Under PR Number</h3>
            <button class="modal-close" onclick="closeModal('newPRModal')">&times;</button>
        </div>
        <div class="modal-body">

            <!-- Step 1: PR Number -->
            <div class="form-group">
                <label>PR Number <span style="color:var(--danger)">*</span></label>
                <input type="text" id="new-pr-number" placeholder="e.g. 2025-10-100"
                    oninput="newPRUpdateState()"
                    style="font-family:'JetBrains Mono',monospace;font-weight:700;font-size:15px;letter-spacing:.5px">
                <div style="font-size:11px;color:var(--gray-400);margin-top:5px">
                    <i class="fas fa-info-circle"></i> This PR number will be tagged to all imported items and will override the PR number found inside the Excel file.
                </div>
            </div>

            <!-- Step 2: File picker -->
            <div id="new-pr-file-section" style="margin-top:6px">
                <label style="display:block;font-size:11px;font-weight:600;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">
                    Excel Stock Card File <span style="color:var(--danger)">*</span>
                </label>

                <!-- Drop zone -->
                <div id="new-pr-dropzone"
                    onclick="document.getElementById('new-pr-file-input').click()"
                    ondragover="event.preventDefault();this.style.borderColor='var(--orange)';this.style.background='rgba(249,115,22,.06)'"
                    ondragleave="this.style.borderColor='var(--gray-200)';this.style.background='var(--gray-100)'"
                    ondrop="event.preventDefault();this.style.borderColor='var(--gray-200)';this.style.background='var(--gray-100)';newPRHandleFile(event.dataTransfer.files[0])"
                    style="border:2px dashed var(--gray-200);border-radius:13px;padding:22px 16px;text-align:center;cursor:pointer;background:var(--gray-100);transition:all .2s var(--ease)">
                    <i class="fas fa-file-excel" style="font-size:28px;color:#16A34A;display:block;margin-bottom:8px"></i>
                    <div style="font-size:13px;font-weight:600;color:var(--navy-mid)">Click to choose or drag & drop Excel file</div>
                    <div style="font-size:11.5px;color:var(--gray-400);margin-top:4px">.xlsx or .xls — DPWH Stock Card format</div>
                </div>
                <input type="file" id="new-pr-file-input" accept=".xlsx,.xls" style="display:none" onchange="newPRHandleFile(this.files[0]);this.value=''">

                <!-- Selected file display -->
                <div id="new-pr-file-chosen" style="display:none;margin-top:10px;padding:10px 14px;background:#f0fdf4;border:1.5px solid #6ee7b7;border-radius:11px;display:none;align-items:center;gap:10px">
                    <i class="fas fa-file-excel" style="color:#16A34A;font-size:18px;flex-shrink:0"></i>
                    <div style="flex:1;min-width:0">
                        <div id="new-pr-file-name" style="font-size:13px;font-weight:700;color:var(--navy-mid);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></div>
                        <div id="new-pr-file-meta" style="font-size:11px;color:var(--gray-400);margin-top:1px"></div>
                    </div>
                    <button onclick="newPRClearFile()" style="border:none;background:none;cursor:pointer;color:var(--gray-400);font-size:15px;padding:2px 5px" title="Remove file">✕</button>
                </div>
            </div>

        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('newPRModal')">Cancel</button>
            <button class="btn btn-orange" id="new-pr-import-btn" onclick="applyNewPR()" disabled
                style="opacity:.5;cursor:not-allowed">
                <i class="fas fa-file-excel"></i> Preview &amp; Import
            </button>
        </div>
    </div>
</div>

<!-- Stock Card Print Modal -->
<div class="modal" id="stockCardModal">
    <div class="modal-box" style="max-width:900px;width:96vw;max-height:95vh;display:flex;flex-direction:column">
        <div class="modal-header" style="flex-shrink:0">
            <div>
                <h3><i class="fas fa-print" style="color:var(--navy-mid)"></i> Inventory Stock Card — Ready to Print</h3>
                <div style="font-size:11.5px;color:var(--gray-400);margin-top:3px">A4 format · Office Supplies Inventory</div>
            </div>
            <button class="modal-close" onclick="closeModal('stockCardModal')">&times;</button>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid var(--gray-200);flex-shrink:0;display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-orange" onclick="doPrintStockCard()" style="flex:1;min-width:180px"><i class="fas fa-print"></i> Print Now (A4)</button>
            <button class="btn btn-ghost" onclick="closeModal('stockCardModal')" style="min-width:100px">Cancel</button>
        </div>
        <div style="flex:1;overflow-y:auto;overflow-x:auto;padding:16px;background:#e5e7eb">
            <div id="stockCardPreview" style="background:#fff;box-shadow:0 4px 24px rgba(0,0,0,.18);border-radius:4px;min-width:700px;overflow:hidden;padding:0"></div>
        </div>
    </div>
</div>

<!-- ===== EXCEL IMPORT PREVIEW MODAL ===== -->
<div class="modal" id="excelImportModal">
    <div class="modal-box" style="max-width:960px;width:97vw;max-height:94vh;display:flex;flex-direction:column">
        <div class="modal-header" style="flex-shrink:0">
            <div>
                <h3><i class="fas fa-file-excel" style="color:#16A34A"></i> Import Items from Stock Card Excel</h3>
                <div id="excel-import-subtitle" style="font-size:11.5px;color:var(--gray-400);margin-top:3px"></div>
            </div>
            <button class="modal-close" onclick="closeModal('excelImportModal')">&times;</button>
        </div>
        <!-- Stats bar -->
        <div id="excel-import-stats" style="padding:10px 20px;background:var(--gray-100);border-bottom:1px solid var(--gray-200);flex-shrink:0;display:flex;gap:18px;align-items:center;flex-wrap:wrap">
            <span style="font-size:12px;font-weight:700;color:var(--navy-mid)"><i class="fas fa-boxes" style="color:var(--orange)"></i> <span id="ei-total">0</span> items found</span>
            <span style="font-size:12px;color:var(--success);font-weight:600"><i class="fas fa-plus-circle"></i> <span id="ei-new">0</span> new</span>
            <span style="font-size:12px;color:var(--info);font-weight:600"><i class="fas fa-sync-alt"></i> <span id="ei-update">0</span> will update</span>
            <span style="font-size:12px;color:var(--gray-400);font-weight:600;display:flex;align-items:center;gap:5px"><i class="fas fa-hashtag"></i> PR: <span id="ei-pr" style="display:inline-flex;align-items:center;gap:4px"></span></span>
            <div style="margin-left:auto;display:flex;gap:8px;align-items:center">
                <label style="font-size:12px;font-weight:600;color:var(--gray-600);display:flex;align-items:center;gap:5px;cursor:pointer">
                    <input type="checkbox" id="ei-replace-mode" checked style="width:14px;height:14px" onchange="eiUpdateCounts()">
                    <span id="ei-replace-label" style="color:var(--danger);font-weight:700"><i class="fas fa-exclamation-triangle"></i> Replace mode — clear all inventory first</span>
                </label>
            </div>
        </div>
        <!-- Table -->
        <div style="flex:1;overflow-y:auto;padding:0">
            <table style="width:100%;border-collapse:collapse">
                <thead style="position:sticky;top:0;z-index:2">
                    <tr>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200);width:36px">
                            <input type="checkbox" id="ei-check-all" checked onchange="eiToggleAll(this.checked)" style="width:14px;height:14px;cursor:pointer">
                        </th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200)">#</th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200)">Description / Item Name</th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200);text-align:center">Unit</th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200);text-align:center">Balance Qty</th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200);text-align:center">Re-order</th>
                        <th style="padding:10px 12px;background:var(--gray-100);font-size:10.5px;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-200);text-align:center">Status</th>
                    </tr>
                </thead>
                <tbody id="excel-import-tbody"></tbody>
            </table>
        </div>
        <!-- Footer -->
        <div class="modal-footer" style="flex-shrink:0">
            <div style="font-size:12px;color:var(--gray-400);flex:1"><i class="fas fa-info-circle"></i> Unchecked rows will be skipped. Green = new item, Blue = existing item will be updated. <span style="color:var(--danger);font-weight:600">Replace mode deletes ALL current inventory before importing.</span></div>
            <button class="btn btn-ghost" onclick="closeModal('excelImportModal')">Cancel</button>
            <button class="btn btn-success" id="ei-confirm-btn" onclick="doExcelImport()"><i class="fas fa-upload"></i> Import Selected Items</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast"><i class="fas fa-check-circle"></i> <span id="toast-msg"></span></div>

<script>
// ===== MODULE NAV =====
const navLinks = document.querySelectorAll('.nav-link[data-module]');
let allUsersCache = [];

navLinks.forEach(link => {
    link.addEventListener('click', () => {
        navLinks.forEach(l => l.classList.remove('active'));
        link.classList.add('active');
        const mod = link.dataset.module;
        document.querySelectorAll('.module').forEach(m => m.classList.remove('active'));
        document.getElementById('module-' + mod).classList.add('active');
        // Update topbar
        const icons = { dashboard:'tachometer-alt', inventory:'boxes', categories:'layer-group', requests:'clipboard-list', waste:'trash-alt', 'office-units':'sitemap', users:'users', 'request-archives':'archive' };
        const titles = { dashboard:'Dashboard Overview', inventory:'Inventory Management Overview', categories:'Inventory Categories Overview', requests:'Request Monitoring & Analytics', waste:'Waste Materials Management', 'office-units':'Office / Unit Management', users:'System User Management', 'request-archives':'Request Archives' };
        document.getElementById('page-title').textContent = titles[mod] || mod;
        document.getElementById('page-icon-i').className = 'fas fa-' + (icons[mod] || 'circle');
        // Load data
        if (mod === 'office-units') loadSections();
        if (mod === 'users') loadUsers();
        if (mod === 'inventory') loadInventory();
        if (mod === 'requests') loadRequests();
        if (mod === 'categories') loadCategoryModule();
        if (mod === 'dashboard') { loadDashboard(); loadDashboardAnalytics(); }
        if (mod === 'request-archives') { if(typeof arcLoad==='function') arcLoad(); }
    });
});

function toast(msg, type='success') {
    const t = document.getElementById('toast');
    t.className = 'show ' + type;
    document.getElementById('toast-msg').textContent = msg;
    setTimeout(() => t.className = '', 3000);
}
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// ===== DASHBOARD =====
async function loadDashboard() {
    try {
        const [invRes, usersRes, sectionsRes] = await Promise.all([
            fetch('api/inventory_api.php?action=list'),
            fetch('index.php?action=get_users'),
            fetch('index.php?action=get_sections')
        ]);
        const [inv, users, sections] = await Promise.all([invRes.json(), usersRes.json(), sectionsRes.json()]);
        document.getElementById('stat-items').textContent = inv.data?.length || 0;
        document.getElementById('stat-users').textContent = users.data?.length || 0;
        document.getElementById('stat-sections').textContent = sections.data?.length || 0;
    } catch(e) {}
    // Pending requests count
    try {
        const r = await fetch('api/section_requests_api.php?action=get_pending_counts');
        const d = await r.json();
        if (d.success) {
            const total = d.counts['__total__'] || 0;
            document.getElementById('stat-pending').textContent = total;
            const badge = document.getElementById('req-badge');
            if (total > 0) { badge.textContent = total; badge.style.display = 'inline-block'; }
            else { badge.style.display = 'none'; }
        }
    } catch(e) {}
}

// ===== SECTIONS =====
async function loadSections() {
    const tbody = document.getElementById('sections-body');
    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:30px;color:var(--gray-400)"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
    const res = await fetch('index.php?action=get_sections');
    const data = await res.json();
    if (!data.data || data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3"><div class="empty-state"><i class="fas fa-building"></i><p>No sections found. Create one above.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = data.data.map(s => `
        <tr>
            <td><strong>${s.section}</strong></td>
            <td style="color:var(--gray-600)">${s.usernames || '—'}</td>
            <td>
                <button class="btn btn-ghost btn-sm" onclick="openEditSection('${encodeURIComponent(s.section)}')"><i class="fas fa-edit"></i> Edit</button>
                <button class="btn btn-danger btn-sm" onclick="deleteSection('${encodeURIComponent(s.section)}')"><i class="fas fa-trash"></i> Delete</button>
            </td>
        </tr>
    `).join('');
}

async function addSectionAccount() {
    const section_name = document.getElementById('new-section-name').value.trim();
    const fullname = document.getElementById('new-section-fullname').value.trim();
    const position = document.getElementById('new-section-position').value.trim();
    const username = document.getElementById('new-section-username').value.trim();
    const password = document.getElementById('new-section-password').value;
    if (!section_name || !fullname || !username || !password) { toast('All fields are required.','error'); return; }
    if (password.length < 4) { toast('Password must be at least 4 characters.','error'); return; }
    const res = await fetch('index.php?action=add_section', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({section_name, fullname, position, username, password})
    });
    const data = await res.json();
    if (data.success) {
        toast('Section account created successfully!');
        document.getElementById('new-section-name').value = '';
        document.getElementById('new-section-fullname').value = '';
        document.getElementById('new-section-position').value = '';
        document.getElementById('new-section-username').value = '';
        document.getElementById('new-section-password').value = '';
        loadSections();
        loadUsers();
    } else {
        toast(data.message || 'Error creating account.','error');
    }
}

function openEditSection(encodedSection) {
    const s = decodeURIComponent(encodedSection);
    document.getElementById('edit-section-old').value = s;
    document.getElementById('edit-section-name').value = s;
    openModal('editSectionModal');
}

async function saveEditSection() {
    const oldName = document.getElementById('edit-section-old').value;
    const newName = document.getElementById('edit-section-name').value.trim();
    if (!newName) { toast('Section name required','error'); return; }
    // Update all users in that section
    const res = await fetch('api/update_section_name.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({old_name: oldName, new_name: newName})
    });
    const data = await res.json();
    if (data.success) {
        toast('Section renamed successfully!');
        closeModal('editSectionModal');
        loadSections();
        loadUsers();
    } else {
        toast(data.message || 'Error updating section.','error');
    }
}

async function deleteSection(encodedSection) {
    const s = decodeURIComponent(encodedSection);
    idxConfirm({
        title: 'Delete Section',
        icon: '<i class="fas fa-trash-can"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: 'This will permanently delete all accounts, requests, and archive files under this section.',
        meta: `Section: <strong>${s}</strong>`,
        okLabel: 'Delete Everything', okClass: 'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting section…', 'Removing accounts, requests & archives');
            const res = await fetch('index.php?action=delete_section', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({section: s})
            });
            const data = await res.json();
            idxHideLoading();
            if (data.success) { toast(`Section deleted. ${data.requests_deleted||0} request(s) removed.`); loadSections(); loadUsers(); }
            else toast(data.message||'Error deleting section.','error');
        }
    });
}

// ===== USERS =====
async function loadUsers() {
    const tbody = document.getElementById('users-body');
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:30px;color:var(--gray-400)"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
    const res = await fetch('index.php?action=get_users');
    const data = await res.json();
    allUsersCache = data.data || [];
    renderUsers(allUsersCache);
}

function renderUsers(users) {
    const tbody = document.getElementById('users-body');
    if (!users.length) {
        tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-users"></i><p>No users found.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = users.map(u => {
        const pwId = `pw-${u.id}`;
        const hasPw = u.plain_password && u.plain_password.trim() !== '';
        const pwCell = u.role === 'admin'
            ? `<span style="color:var(--gray-400);font-size:12px;font-style:italic">— hidden —</span>`
            : hasPw
                ? `<span style="display:inline-flex;align-items:center;gap:7px">
                    <span id="${pwId}" style="font-family:'JetBrains Mono',monospace;font-size:13px;letter-spacing:2px">••••••••</span>
                    <button onclick="togglePwView('${pwId}','${u.plain_password.replace(/'/g,"\\'")}',this)"
                        style="background:none;border:none;cursor:pointer;color:var(--gray-400);padding:2px 5px;border-radius:5px;transition:.2s"
                        title="Show/Hide password">
                        <i class="fas fa-eye"></i>
                    </button>
                   </span>`
                : `<span style="color:var(--orange);font-size:12px"><i class="fas fa-exclamation-triangle"></i> Not set yet</span>`;
        return `
        <tr>
            <td><strong>${u.fullname}</strong></td>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px">${u.username}</td>
            <td><span class="badge ${u.role === 'admin' ? 'badge-admin' : 'badge-section'}">${u.role === 'admin' ? 'Admin' : 'Section'}</span></td>
            <td style="color:var(--gray-600)">${u.section || '—'}</td>
            <td style="color:var(--gray-600);font-size:12px">${u.position || '—'}</td>
            <td>${pwCell}</td>
            <td>
                <button class="btn btn-ghost btn-sm" onclick='openEditUser(${JSON.stringify(u)})'><i class="fas fa-edit"></i></button>
                <button class="btn btn-warning btn-sm" onclick="openResetPw(${u.id})"><i class="fas fa-key"></i></button>
                ${u.role !== 'admin' ? `<button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>` : ''}
            </td>
        </tr>`;
    }).join('');
}

function togglePwView(spanId, plainPw, btn) {
    const span = document.getElementById(spanId);
    const icon = btn.querySelector('i');
    const isHidden = span.textContent === '••••••••';
    span.textContent = isHidden ? plainPw : '••••••••';
    icon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    btn.style.color = isHidden ? 'var(--orange)' : 'var(--gray-400)';
}

function filterUsers() {
    const q = document.getElementById('userSearch').value.toLowerCase();
    const filtered = allUsersCache.filter(u =>
        u.fullname.toLowerCase().includes(q) ||
        u.username.toLowerCase().includes(q) ||
        (u.section || '').toLowerCase().includes(q)
    );
    renderUsers(filtered);
}

function openEditUser(u) {
    document.getElementById('edit-user-id').value = u.id;
    document.getElementById('edit-user-fullname').value = u.fullname;
    document.getElementById('edit-user-position').value = u.position || '';
    document.getElementById('edit-user-section').value = u.section || '';
    openModal('editUserModal');
}

async function saveEditUser() {
    const id = document.getElementById('edit-user-id').value;
    const fullname = document.getElementById('edit-user-fullname').value.trim();
    const position = document.getElementById('edit-user-position').value.trim();
    const section = document.getElementById('edit-user-section').value.trim();
    const res = await fetch('index.php?action=edit_user', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({id, fullname, position, section})
    });
    const data = await res.json();
    if (data.success) { toast('User updated.'); closeModal('editUserModal'); loadUsers(); }
    else toast('Error updating user.','error');
}

function openResetPw(id) {
    document.getElementById('reset-user-id').value = id;
    document.getElementById('reset-pw-input').value = '';
    openModal('resetPwModal');
}

async function doResetPw() {
    const id = document.getElementById('reset-user-id').value;
    const password = document.getElementById('reset-pw-input').value;
    if (password.length < 4) { toast('Password too short.','error'); return; }
    const res = await fetch('index.php?action=reset_pw', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({id, password})
    });
    const data = await res.json();
    if (data.success) { toast('Password reset successfully!'); closeModal('resetPwModal'); }
    else toast('Error resetting password.','error');
}

async function deleteUser(id) {
    const user = allUsersCache.find(u => u.id == id) || {};
    const name = user.fullname || '';
    idxConfirm({
        title: 'Delete User Account',
        icon: '<i class="fas fa-user-minus"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: 'This will permanently delete the user account, all their requests, and archive files.',
        meta: name ? `User: <strong>${name}</strong>` : '',
        okLabel: 'Delete User', okClass: 'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting user…', 'Removing requests & archives');
            const res = await fetch('index.php?action=delete_user', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({id, fullname: name})
            });
            const data = await res.json();
            idxHideLoading();
            if (data.success) { toast(`User deleted. ${data.requests_deleted||0} request(s) removed.`); loadUsers(); loadSections(); }
            else toast(data.message||'Error deleting user.','error');
        }
    });
}

// ===== INVENTORY =====
async function loadInventory() {
    const q = document.getElementById('invSearch')?.value || '';
    const res = await fetch(`api/inventory_api.php?action=list&q=${encodeURIComponent(q)}`);
    const data = await res.json();
    const tbody = document.getElementById('inv-body');

    if (!data.data || !data.data.length) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--gray-400)">No items found.</td></tr>';
        return;
    }

    // Update PR filter bar with known PRs from data
    updatePRFilterBar(data.data);

    // Apply PR filter
    const filtered = _activePR && _activePR !== 'all'
        ? data.data.filter(i => (i.pr_number||'') === _activePR)
        : data.data;

    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--gray-400)">No items for this PR filter.</td></tr>';
        return;
    }

    tbody.innerHTML = filtered.map(i => {
        const qty = parseInt(i.quantity) || 0;
        const reorder = parseInt(i.reorder_level) || 0;
        let statusBadge, statusClass;
        if (qty === 0) {
            statusBadge = 'Out of Stock';
            statusClass = 'background:#fee2e2;color:#b91c1c';
        } else if (qty <= reorder) {
            statusBadge = 'Low Stock';
            statusClass = 'background:#fef3c7;color:#92400e';
        } else {
            statusBadge = 'In Stock';
            statusClass = 'background:#d1fae5;color:#065f46';
        }
        const qtyDisplay = qty === 0 ? '<span style="color:#b91c1c;font-weight:700">0</span>' : `<strong>${qty}</strong>`;
        const reorderDisplay = reorder || '—';
        const desc = i.description ? `<span style="font-size:12px;color:var(--gray-600)">${i.description}</span>` : '<span style="color:var(--gray-400);font-size:12px">—</span>';
        const prTag = i.pr_number ? `<span style="font-size:10px;background:rgba(28,90,166,.1);color:var(--navy-500);padding:1px 6px;border-radius:5px;font-weight:600">${i.pr_number}</span>` : '';
        return `
        <tr>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--gray-600)">${i.item_code||'N/A'}</td>
            <td>
                <strong style="display:block">${i.item_name}</strong>
                <span style="font-size:11px;color:var(--gray-400);text-transform:uppercase;letter-spacing:.4px">${i.category||'—'}</span>
                ${prTag}
            </td>
            <td>${desc}</td>
            <td style="font-size:13px">${i.unit||'—'}</td>
            <td style="font-family:'JetBrains Mono',monospace;text-align:center">${qtyDisplay}</td>
            <td style="font-family:'JetBrains Mono',monospace;text-align:center">${reorderDisplay}</td>
            <td><span class="badge" style="${statusClass}">${statusBadge}</span></td>
            <td>
                <button class="btn btn-ghost btn-sm" onclick='openInvModal(${JSON.stringify(i)})'><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="deleteInv(${i.id})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    }).join('');
}

function openInvModal(item=null) {
    document.getElementById('inv-modal-title').innerHTML = item
        ? '<i class="fas fa-box" style="color:var(--orange)"></i> Edit Inventory Item'
        : '<i class="fas fa-box" style="color:var(--orange)"></i> Add Inventory Item';
    document.getElementById('inv-id').value = item?.id || '';
    document.getElementById('inv-code').value = item?.item_code || '';
    document.getElementById('inv-name').value = item?.item_name || '';
    document.getElementById('inv-desc').value = item?.description || '';
    document.getElementById('inv-cat').value = item?.category || 'Office Supplies';
    document.getElementById('inv-unit').value = item?.unit || '';
    document.getElementById('inv-qty').value = item?.quantity || 0;
    document.getElementById('inv-reorder').value = item?.reorder_level || 5;
    // PR number: use item's PR, or the active PR filter, or the default PR set via New PR modal
    const prField = document.getElementById('inv-pr-number');
    if (prField) {
        prField.value = item?.pr_number || (_activePR !== 'all' ? _activePR : '') || (window._defaultPR||'');
    }
    openModal('invModal');
}

async function saveInventory() {
    const id = document.getElementById('inv-id').value;
    const payload = {
        id: id || undefined,
        item_code: document.getElementById('inv-code').value,
        item_name: document.getElementById('inv-name').value,
        description: document.getElementById('inv-desc').value,
        category: document.getElementById('inv-cat').value,
        unit: document.getElementById('inv-unit').value,
        quantity: document.getElementById('inv-qty').value,
        reorder_level: document.getElementById('inv-reorder').value,
        pr_number: (document.getElementById('inv-pr-number')?.value || '').trim(),
    };
    if (!payload.item_name) { toast('Item name is required.','error'); return; }
    const action = id ? 'update' : 'add';
    const res = await fetch(`api/inventory_api.php?action=${action}`, {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) { toast('Item saved!'); closeModal('invModal'); loadInventory(); }
    else toast(data.message||'Error saving item.','error');
}

async function deleteInv(id) {
    idxConfirm({
        title: 'Delete Inventory Item',
        icon: '<i class="fas fa-box"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: 'This will permanently remove the item from inventory.',
        okLabel: 'Delete Item', okClass: 'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting item…', 'Please wait');
            const res = await fetch(`api/inventory_api.php?action=delete`, {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({id})
            });
            const data = await res.json();
            idxHideLoading();
            if (data.success) { toast('Item deleted.'); loadInventory(); }
            else toast('Error deleting item.','error');
        }
    });
}

async function saveSupplyOfficer() {
    const name = document.getElementById('supply-officer-name').value.trim();
    const pos  = document.getElementById('supply-officer-position').value.trim();
    const res = await fetch('index.php?action=save_settings', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({supply_officer_name: name, supply_officer_position: pos})
    });
    const d = await res.json();
    if (d.success) {
        _supplyOfficerName = name;
        _supplyOfficerPos  = pos;
        toast('Supply officer settings saved! Will appear on all receipts.','success');
    } else {
        toast('Error saving settings.','error');
    }
}

// ===== REQUESTS =====
let allRequestsCache = [];

const reqStatusColors = {
    Pending:   '#fef3c7;color:#92400e',
    Approved:  '#d1fae5;color:#065f46',
    Received:  '#dbeafe;color:#1e40af',
    Rejected:  '#fee2e2;color:#b91c1c',
    Cancelled: '#f3f4f6;color:#6b7280',
    'Stand By':'#e0f2fe;color:#0369a1'
};

async function loadRequests() {
    const tbody = document.getElementById('req-body');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--gray-400)"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
    const res = await fetch('api/section_requests_api.php?action=get_all');
    const data = await res.json();
    allRequestsCache = data.data || [];
    renderRequests(allRequestsCache);
}

function filterRequests() {
    const q = (document.getElementById('reqSearch')?.value || '').toLowerCase();
    const status = document.getElementById('reqStatusFilter')?.value || '';
    const filtered = allRequestsCache.filter(r =>
        (!status || r.status === status) &&
        (!q || r.req_number.toLowerCase().includes(q) || r.section.toLowerCase().includes(q) || r.requested_by.toLowerCase().includes(q))
    );
    renderRequests(filtered);
}

function renderRequests(rows) {
    const tbody = document.getElementById('req-body');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--gray-400)">No requests found.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(r => {
        const items = JSON.parse(r.items_json||'[]');
        const sc = reqStatusColors[r.status] || '#f3f4f6;color:#6b7280';
        const itemPreview = items.slice(0,2).map(i => `<span style="font-size:11px;background:var(--gray-100);border-radius:5px;padding:2px 7px;display:inline-block;margin:1px">${i.item_name}</span>`).join('') + (items.length > 2 ? `<span style="font-size:11px;color:var(--gray-400);margin-left:3px">+${items.length-2}</span>` : '');

        let actions = `<button class="btn btn-info btn-sm" onclick="viewAdminReq(${r.id})" title="View Details"><i class="fas fa-eye"></i> View</button> <button class="btn btn-danger btn-sm" onclick="reqDeleteOne(${r.id},'${r.req_number}')"><i class="fas fa-trash"></i></button> `;

        if (r.status === 'Pending') {
            actions += `
                <button class="btn btn-success btn-sm" onclick="approveReq(${r.id})" title="Approve"><i class="fas fa-check"></i> Approve</button>
                <button class="btn btn-warning btn-sm" onclick="openStandByModal(${r.id})" title="Stand By"><i class="fas fa-pause"></i> Stand By</button>`;
        } else if (r.status === 'Stand By') {
            actions += `<button class="btn btn-success btn-sm" onclick="approveReq(${r.id})" title="Approve"><i class="fas fa-check"></i> Approve</button>`;
        } else if (r.status === 'Approved') {
            actions += `<button class="btn btn-sm" style="background:#065f46;color:white;font-weight:700" onclick="receiveReq(${r.id},'${r.req_number}')" title="Mark as Received"><i class="fas fa-box-open"></i> Receive</button>`;
        }

        const rowStyle = r.status === 'Pending' ? 'style="background:#fffbeb"'
            : r.status === 'Approved' ? 'style="background:#f0fdf4"'
            : r.status === 'Stand By' ? 'style="background:#f0f9ff"' : '';

        return `<tr ${rowStyle} data-req-id="${r.id}">
            <td style="text-align:center;width:36px"><input type="checkbox" class="req-chk" value="${r.id}" onchange="reqUpdateSelCount()"></td>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600">${r.req_number}</td>
            <td style="font-size:12px;color:var(--gray-600)">${r.req_date}</td>
            <td><strong style="font-size:13px">${r.section}</strong></td>
            <td style="font-size:13px">${r.requested_by}</td>
            <td>${itemPreview}</td>
            <td><span class="badge" style="background:${sc}">${r.status}</span></td>
            <td style="white-space:nowrap">${actions}</td>
        </tr>`;
    }).join('');
}

async function viewAdminReq(id) {
    const res = await fetch(`api/section_requests_api.php?action=get_one&id=${id}`);
    const d = await res.json();
    if (!d.success) { toast('Could not load request.','error'); return; }
    const r = d.data;
    const items = JSON.parse(r.items_json||'[]');
    const sc = reqStatusColors[r.status] || '#f3f4f6;color:#6b7280';
    const statusIcons = { Pending:'<i class="fas fa-clock"></i>', Approved:'<i class="fas fa-check-circle"></i>', Received:'<i class="fas fa-dolly"></i>', Rejected:'<i class="fas fa-times-circle"></i>', Cancelled:'<i class="fas fa-ban"></i>' };

    document.getElementById('view-req-body').innerHTML = `
        <div style="background:linear-gradient(135deg,var(--navy),var(--navy-light));color:white;border-radius:14px;padding:18px 20px;margin-bottom:18px">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
                <div>
                    <div style="font-family:'JetBrains Mono',monospace;font-size:15px;font-weight:700">${r.req_number}</div>
                    <div style="font-size:12px;opacity:.7;margin-top:4px">
                        <i class="fas fa-calendar-alt"></i> ${r.req_date}
                        &bull; <i class="fas fa-building"></i> ${r.section}
                        &bull; <i class="fas fa-user"></i> ${r.requested_by}
                        ${r.designation ? `<span style="opacity:.6"> — ${r.designation}</span>` : ''}
                    </div>
                </div>
                <span class="badge" style="background:${sc};white-space:nowrap;font-size:12px">${statusIcons[r.status]||''} ${r.status}</span>
            </div>
            ${r.purpose ? `<div style="margin-top:10px;padding:10px 12px;background:rgba(255,255,255,0.1);border-radius:9px;font-size:12px"><i class="fas fa-align-left" style="margin-right:6px;opacity:.7"></i><em>${r.purpose}</em></div>` : ''}
        </div>

        ${r.status === 'Received' ? `<div style="margin-bottom:14px;padding:12px 16px;background:#dbeafe;border-radius:10px;font-size:13px;color:#1e40af;font-weight:600"><i class="fas fa-dolly"></i> Received on: ${r.received_at ? r.received_at.slice(0,10) : '—'}</div>` : ''}
        ${r.rejection_reason ? `<div style="margin-bottom:14px;padding:12px 16px;background:#e0f2fe;border-radius:10px;font-size:13px;color:#0369a1"><i class="fas fa-pause-circle"></i> <strong>${r.status === 'Stand By' ? 'Stand By note' : 'Note'}:</strong> ${r.rejection_reason}</div>` : ''}

        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-600);margin-bottom:8px"><i class="fas fa-box"></i> Requested Items (${items.length})</div>
        <div style="border:1.5px solid var(--gray-200);border-radius:12px;overflow:hidden">
            <table style="margin:0;font-size:13px">
                <thead><tr>
                    <th style="width:28px;text-align:center">#</th>
                    <th>Item Name</th>
                    <th style="text-align:center">Unit</th>
                    <th style="text-align:center">Qty</th>
                </tr></thead>
                <tbody>
                    ${items.map((i,idx) => `<tr>
                        <td style="text-align:center;color:var(--gray-400);font-size:11px">${idx+1}</td>
                        <td><strong>${i.item_name}</strong>${i.description?`<div style="font-size:11px;color:var(--gray-400)">${i.description}</div>`:''}</td>
                        <td style="text-align:center;font-size:12px;color:var(--gray-600)">${i.unit||'—'}</td>
                        <td style="text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700;color:var(--navy-mid)">${i.quantity}</td>
                    </tr>`).join('')}
                </tbody>
                <tfoot>
                    <tr style="background:var(--gray-100)">
                        <td colspan="3" style="text-align:right;font-size:12px;font-weight:700;color:var(--gray-600);padding:10px 13px">Total Qty:</td>
                        <td style="text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700;color:var(--orange);font-size:15px">${items.reduce((s,i)=>s+(parseInt(i.quantity)||0),0)}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;

    // Footer action buttons based on status
    const footer = document.getElementById('view-req-footer');
    let footerBtns = '<button class="btn btn-ghost" onclick="closeModal(\'viewReqModal\')">Close</button>';
    if (r.status === 'Pending') {
        footerBtns += `
            <button class="btn btn-success" onclick="closeModal('viewReqModal');approveReq(${r.id})"><i class="fas fa-check"></i> Approve</button>
            <button class="btn btn-warning" onclick="closeModal('viewReqModal');openStandByModal(${r.id})"><i class="fas fa-pause"></i> Stand By</button>`;
    } else if (r.status === 'Stand By') {
        footerBtns += `<button class="btn btn-success" onclick="closeModal('viewReqModal');approveReq(${r.id})"><i class="fas fa-check"></i> Approve</button>`;
    } else if (r.status === 'Approved') {
        footerBtns += `<button class="btn" style="background:#065f46;color:white;font-weight:700" onclick="closeModal('viewReqModal');receiveReq(${r.id},'${r.req_number}')"><i class="fas fa-box-open"></i> Mark as Received</button>`;
    }
    footer.innerHTML = footerBtns;

    openModal('viewReqModal');
}

// ===== APPROVAL RECEIPT SYSTEM =====
let _pendingApproveId = null;
let _supplyOfficerName = '<?= addslashes($supply_name) ?>';
let _supplyOfficerPos  = '<?= addslashes($supply_position) ?>';

async function approveReq(id) {
    const res = await fetch(`api/section_requests_api.php?action=get_one&id=${id}`);
    const d = await res.json();
    if (!d.success) { toast('Could not load request details.','error'); return; }

    _pendingApproveId = id;

    const supName = _supplyOfficerName || 'Administrator';
    const supPos  = _supplyOfficerPos  || 'OIC-Supply Unit';

    // Build preview (shown in modal)
    document.getElementById('receiptPreviewContent').innerHTML = buildReceiptHTML(d.data, supName, supPos);

    // Show req number below modal title (not IN the title)
    const rnEl = document.getElementById('receipt-modal-req-num');
    if (rnEl) rnEl.textContent = d.data.req_number ? '# ' + d.data.req_number : '';

    openModal('approvalReceiptModal');
}

async function printReceiptAndApprove() {
    // Get supply officer info
    const supName = _supplyOfficerName || 'Administrator';
    const supPos  = _supplyOfficerPos  || 'OIC-Supply Unit';

    // Fetch request data fresh for printing
    const res0 = await fetch(`api/section_requests_api.php?action=get_one&id=${_pendingApproveId}`);
    const d0   = await res0.json();
    if (!d0.success) { toast('Could not load receipt data.','error'); return; }

    // Open dedicated print window with full self-contained HTML
    const printWin = window.open('', '_blank', 'width=900,height=700');
    if (!printWin) { toast('Popup blocked — please allow popups for this site.','error'); return; }

    printWin.document.write(buildPrintableReceipt(d0.data, supName, supPos));
    printWin.document.close();

    // Wait for images to load then trigger print
    printWin.onload = function() {
        setTimeout(() => {
            printWin.focus();
            printWin.print();
        }, 400);
    };
    // Fallback if onload doesn't fire
    setTimeout(() => {
        try { printWin.focus(); printWin.print(); } catch(e) {}
    }, 1200);

    // Approve in background after short delay
    setTimeout(async () => {
        const res = await fetch('api/section_requests_api.php?action=approve', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({id: _pendingApproveId})
        });
        const d = await res.json();
        closeModal('approvalReceiptModal');
        if (d.success) {
            toast('Request approved! Receipt printed.','success');
            loadRequests();
            loadDashboard();
        } else {
            toast(d.message||'Approval error','error');
        }
        _pendingApproveId = null;
    }, 800);
}

function buildReceiptHTML(r, supplyName, supplyPos) {
    let items = [];
    try { items = JSON.parse(r.items_json||'[]'); } catch(e) {}
    const purpose  = r.purpose || '';
    const today    = new Date().toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'});
    const reqBy    = r.requested_by || '';
    const reqDesig = r.requester_position || r.designation || '';
    const appName  = supplyName || 'Administrator';
    const appPos   = supplyPos  || 'OIC-Supply Unit';

    // How many data rows to show (min 8)
    const totalRows = Math.max(8, items.length);
    let itemRows = '';
    for (let idx = 0; idx < totalRows; idx++) {
        const item = items[idx] || null;
        if (item) {
            const descText  = item.item_name + (item.description ? ', ' + item.description : '');
            const reqQty    = parseInt(item.quantity) || 0;
            const balance   = (item.balance !== undefined && item.balance !== null) ? parseInt(item.balance) : '';
            const avail     = (balance !== '' && balance > 0) ? 'Yes' : (balance === 0 ? 'No' : '');
            const availStyle= avail === 'No'  ? 'color:#c00;font-weight:bold' :
                              avail === 'Yes' ? 'color:#006400;font-weight:bold' : '';
            itemRows += `<tr>
                <td class="center" style="width:5%">${idx+1}</td>
                <td class="center" style="width:8%">N/A</td>
                <td style="width:33%">${descText}</td>
                <td class="center" style="width:10%">${item.unit||''}</td>
                <td class="center" style="width:9%">${balance !== '' ? balance : ''}</td>
                <td class="center" style="width:9%">${reqQty || ''}</td>
                <td class="center" style="width:11%;${availStyle}">${avail}</td>
                <td class="center" style="width:15%">N/A</td>
            </tr>`;
        } else {
            itemRows += `<tr>
                <td class="center">&nbsp;</td><td class="center">&nbsp;</td>
                <td>&nbsp;</td><td class="center">&nbsp;</td>
                <td class="center">&nbsp;</td><td class="center">&nbsp;</td>
                <td class="center">&nbsp;</td><td>&nbsp;</td>
            </tr>`;
        }
    }

    const dpwhLogo   = `<img src="assets/DPWH.png" alt="DPWH" style="height:64px;width:auto" onerror="this.style.display='none'">`;
    const bagongLogo = `<img src="assets/BAGONGPILIPINAS.png" alt="Bagong Pilipinas" style="height:64px;width:auto" onerror="this.style.display='none'">`;

    return `
    <div class="receipt-doc">
        <div class="rh-logos">
            ${dpwhLogo}
            <div class="rh-header-text">
                <div class="rh-republic">Republic of the Philippines</div>
                <div class="rh-dept">DEPARTMENT OF PUBLIC WORKS AND HIGHWAYS</div>
                <div class="rh-office">NUEVA VIZCAYA 2ND DISTRICT ENGINEERING OFFICE</div>
                <div class="rh-addr">Sitio Model, Dupax del Norte, Nueva Vizcaya</div>
            </div>
            ${bagongLogo}
        </div>
        <hr class="rh-divider">
        <hr class="rh-divider2">
        <div class="rh-title">Requested Items</div>
        <div class="rh-meta">
            <span><strong>Request No.:</strong>&nbsp;${r.req_number||''}</span>
            <span><strong>Date:</strong>&nbsp;${r.req_date||today}</span>
            <span><strong>Section:</strong>&nbsp;${r.section||''}</span>
        </div>
        <table class="rh-table">
            <thead>
                <tr>
                    <th>NO.</th><th>Stock No.</th><th>Description</th>
                    <th>Unit of<br>Measurement</th><th>Balance</th>
                    <th>Balance<br>QTY</th><th>Available<br>(Yes/No)</th><th>Remarks</th>
                </tr>
            </thead>
            <tbody>${itemRows}</tbody>
        </table>
        <div class="rh-footer-block">
            <div style="font-size:10pt;margin-bottom:5px"><strong>Purpose:</strong></div>
            <div class="rh-purpose-box">${purpose}</div>
            <div style="height:20px"></div>
            <div class="rh-sig-section">
                <div class="rh-sig-col">
                    <div class="rh-sig-label">Requested by:</div>
                    <div class="rh-sig-line"></div>
                    <div class="rh-sig-name">${reqBy}</div>
                    <div class="rh-sig-desig">${reqDesig}</div>
                </div>
                <div class="rh-sig-col">
                    <div class="rh-sig-label">Approved by:</div>
                    <div class="rh-sig-line"></div>
                    <div class="rh-sig-name">${appName}</div>
                    <div class="rh-sig-desig">${appPos}</div>
                </div>
            </div>
        </div>
    </div>`;
}

function buildPrintableReceipt(r, supplyName, supplyPos) {
    const inner = buildReceiptHTML(r, supplyName, supplyPos);
    return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DPWH — Requested Items</title>
<style>
*,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
html, body { background:#fff; font-family:'Times New Roman',serif; color:#000; }

@page {
    size: A4 portrait;
    margin: 12mm 14mm 14mm 14mm;
}

/* One clean page: no forced min-height, let content be natural */
.receipt-doc {
    width: 100%;
    font-family: 'Times New Roman', serif;
    font-size: 10.5pt;
    color: #000;
    line-height: 1.35;
}

/* Header */
.rh-logos { display:flex; align-items:center; justify-content:space-between; margin-bottom:5px; }
.rh-logos img { height:60px; width:auto; }
.rh-header-text { text-align:center; flex:1; padding:0 10px; }
.rh-republic { font-size:8.5pt; letter-spacing:.4px; }
.rh-dept  { font-size:9.5pt; font-weight:bold; letter-spacing:.2px; }
.rh-office { font-size:10pt; font-weight:bold; }
.rh-addr  { font-size:8.5pt; }
.rh-divider  { border:none; border-top:2px solid #000; margin:5px 0 3px; }
.rh-divider2 { border:none; border-top:1px solid #000; margin:2px 0 7px; }
.rh-title { text-align:center; font-size:12pt; font-weight:bold; text-decoration:underline; margin:7px 0 10px; text-transform:uppercase; letter-spacing:1px; }
.rh-meta  { display:flex; justify-content:space-between; margin-bottom:5px; font-size:9.5pt; }
.rh-meta span { display:inline-block; }

/* Table — no fixed row height so content breathes naturally */
table.rh-table { width:100%; border-collapse:collapse; margin-bottom:8px; font-size:9pt; }
table.rh-table th { border:1px solid #000; padding:4px 5px; text-align:center; font-weight:bold; background:#f0f0f0; font-size:8.5pt; }
table.rh-table td { border:1px solid #000; padding:4px 5px; vertical-align:middle; height:20px; }
table.rh-table td.center { text-align:center; }

/* Footer block: keep Purpose + Signatures together on same page as last table row */
.rh-footer-block {
    page-break-inside: avoid;
    break-inside: avoid;
}
.rh-purpose-box { border:1px solid #000; padding:6px 8px; font-size:9.5pt; min-height:38px; }
.rh-sig-section { margin-top:14px; display:grid; grid-template-columns:1fr 1fr; gap:20px; }
.rh-sig-col { font-size:9.5pt; }
.rh-sig-col .rh-sig-label { font-weight:bold; margin-bottom:18px; }
.rh-sig-line { border-top:1px solid #000; margin-bottom:3px; margin-top:26px; }
.rh-sig-name  { text-align:center; font-weight:bold; font-size:10pt; }
.rh-sig-desig { text-align:center; font-size:9pt; }

/* When table spans multiple pages: repeat header, keep footer with last row */
table.rh-table thead { display:table-header-group; }
table.rh-table tbody tr { page-break-inside: avoid; break-inside: avoid; }
</style>
</head>
<body>
${inner}
</body>
</html>`;
}

function openStandByModal(id) {
    document.getElementById('standby-req-id').value = id;
    document.getElementById('standby-note-input').value = '';
    openModal('standByModal');
}

async function doStandByReq() {
    const id = document.getElementById('standby-req-id').value;
    const note = document.getElementById('standby-note-input').value.trim();
    const res = await fetch('api/section_requests_api.php?action=stand_by', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({id, note})
    });
    const d = await res.json();
    if (d.success) {
        toast('Request put on stand by. Section has been notified.', 'success');
        closeModal('standByModal');
        loadRequests();
        loadDashboard();
    } else toast(d.message||'Error','error');
}

async function receiveReq(id, reqNum) {
    idxConfirm({
        title: 'Mark as Received',
        icon: '<i class="fas fa-box-open"></i>',
        iconBg: 'rgba(22,163,74,.1)', iconColor: '#16A34A',
        message: 'This will deduct items from inventory and move the request to history.',
        meta: `Request: <span style="font-family:'JetBrains Mono',monospace">${reqNum||id}</span>`,
        okLabel: '✓ Mark as Received', okClass: 'btn-success',
        onOk: async () => {
            idxShowLoading('Marking as received…', 'Deducting items from inventory');
            const res = await fetch('api/section_requests_api.php?action=receive', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
            const d = await res.json();
            idxHideLoading();
            if (d.success) {
                toast('Marked as received! Items deducted from inventory.','success');
                loadRequests();
                loadDashboard();
            } else toast(d.message||'Error','error');
        }
    });
}

// ===== Sidebar (mobile) =====
function toggleSidebar(){
    document.querySelector('.sidebar').classList.toggle('open');
    document.getElementById('sidebarBackdrop').classList.toggle('show');
}
// Programmatic module switch (used by dashboard buttons)
function switchToModule(mod){
    const link = document.querySelector('.nav-link[data-module="'+mod+'"]');
    if (link) link.click();
}

// ===== Enhanced dashboard analytics =====
let _categoryChart = null, _statusChart = null;
let _trendChart = null, _donutChart = null, _barChart = null, _reqAreaChart = null;
let _invCache = [];        // cached inventory for export + charts
let _reqCacheDash = [];    // cached requests for charts + activity
let _currentPeriod = 'daily';

const CHART_COLORS = ['#1C5AA6','#F97316','#16A34A','#D97706','#5B8BC9','#DC2626','#0A2342','#FB923C'];

// Destroy Chart.js instance safely
function destroyChart(ref) { try { if (ref) ref.destroy(); } catch(e){} return null; }

async function loadDashboardAnalytics(){
    try {
        const [invRes, reqRes] = await Promise.all([
            fetch('api/inventory_api.php?action=list'),
            fetch('api/section_requests_api.php?action=get_all')
        ]);
        const inv = await invRes.json();
        const req = await reqRes.json();
        _invCache      = inv.data || [];
        _reqCacheDash  = req.data || [];

        renderRequestSummary(_reqCacheDash);
        renderStockKpis(_invCache);
        renderStockAlerts(_invCache);
        renderActivityFeed(_reqCacheDash);
        renderSectionRank(_reqCacheDash);
        renderItemRank(_reqCacheDash);
        renderUserRank(_reqCacheDash);
        renderRecentReqs(_reqCacheDash);
        renderDashCategoryCards();

        // Update recently added KPI for category panel
        setTimeout(() => {
            const now = new Date(); const thirtyDaysAgo = new Date(now - 30*86400000);
            const recent = _invCache.filter(i => i.created_at && new Date(i.created_at) >= thirtyDaysAgo).length;
            const el = document.getElementById('cat-kpi-recent');
            if (el) el.textContent = recent;
        }, 200);

        // Analytics panel (analytics_panel.php) handles its own refresh via dpwhRefreshAll()
        if (typeof dpwhRefreshAll === 'function') dpwhRefreshAll();
    } catch(e){ console.error('Dashboard analytics error', e); }
}

function renderRequestSummary(reqs){
    const set = (id,v) => { const el=document.getElementById(id); if(el) el.textContent=v; };
    const now    = new Date();
    const todayStr  = now.toISOString().slice(0,10);
    const weekStart = new Date(now); weekStart.setDate(now.getDate() - now.getDay());
    const monthStr  = now.toISOString().slice(0,7);
    const yearStr   = String(now.getFullYear());

    set('req-sum-total',   reqs.length);
    set('req-sum-pending', reqs.filter(r=>r.status==='Pending').length);
    set('req-sum-approved',reqs.filter(r=>r.status==='Approved'||r.status==='Received').length);
    set('req-sum-rejected',reqs.filter(r=>r.status==='Rejected').length);
    set('req-sum-daily',   reqs.filter(r=>(r.req_date||r.created_at||'').slice(0,10)===todayStr).length);
    set('req-sum-weekly',  reqs.filter(r=>new Date(r.req_date||r.created_at||0)>=weekStart).length);
    set('req-sum-monthly', reqs.filter(r=>(r.req_date||r.created_at||'').slice(0,7)===monthStr).length);
    set('req-sum-yearly',  reqs.filter(r=>(r.req_date||r.created_at||'').slice(0,4)===yearStr).length);
}

function renderSectionRank(reqs){
    const box = document.getElementById('section-rank-list'); if(!box) return;
    const counts = {};
    reqs.forEach(r=>{ if(r.section){ counts[r.section]=(counts[r.section]||0)+1; } });
    const sorted = Object.entries(counts).sort((a,b)=>b[1]-a[1]).slice(0,5);
    if(!sorted.length){ box.innerHTML='<div class="empty-state" style="padding:16px"><i class="fas fa-building"></i><p>No data yet.</p></div>'; return; }
    box.innerHTML = sorted.map(([sec,cnt],i)=>`
        <div class="rank-item">
            <div class="rank-num">${i+1}</div>
            <div class="rank-body">
                <div class="rank-name">${sec}</div>
                <div class="rank-meta">${cnt} request${cnt!==1?'s':''}</div>
            </div>
            <div class="rank-count">${cnt}</div>
        </div>`).join('');
}

function renderItemRank(reqs){
    const box = document.getElementById('item-rank-list'); if(!box) return;
    const counts = {};
    reqs.forEach(r=>{
        let items=[]; try{items=JSON.parse(r.items_json||'[]');}catch(e){}
        items.forEach(it=>{ const n=it.item_name||'Unknown'; counts[n]=(counts[n]||0)+(parseInt(it.quantity)||1); });
    });
    const sorted = Object.entries(counts).sort((a,b)=>b[1]-a[1]).slice(0,5);
    if(!sorted.length){ box.innerHTML='<div class="empty-state" style="padding:16px"><i class="fas fa-box-open"></i><p>No data yet.</p></div>'; return; }
    box.innerHTML = sorted.map(([name,qty],i)=>`
        <div class="rank-item" style="--card-accent:var(--navy-500)">
            <div class="rank-num" style="background:var(--navy-500)">${i+1}</div>
            <div class="rank-body">
                <div class="rank-name">${name}</div>
                <div class="rank-meta">Total qty requested: ${qty}</div>
            </div>
            <div class="rank-count" style="font-size:15px">${qty}</div>
        </div>`).join('');
}

function renderUserRank(reqs){
    const box = document.getElementById('user-rank-list'); if(!box) return;
    const counts = {};
    const desigs = {};
    reqs.forEach(r=>{
        const u=r.requested_by||'Unknown';
        counts[u]=(counts[u]||0)+1;
        if(r.designation && !desigs[u]) desigs[u]=r.designation;
    });
    const sorted = Object.entries(counts).sort((a,b)=>b[1]-a[1]).slice(0,5);
    if(!sorted.length){ box.innerHTML='<div class="empty-state" style="padding:16px"><i class="fas fa-user"></i><p>No data yet.</p></div>'; return; }
    box.innerHTML = sorted.map(([user,cnt],i)=>`
        <div class="rank-item" style="--card-accent:var(--success)">
            <div class="rank-num" style="background:var(--success)">${i+1}</div>
            <div class="rank-body">
                <div class="rank-name">${user}</div>
                <div class="rank-meta">${desigs[user]||''}</div>
            </div>
            <div class="rank-count" style="font-size:15px;color:var(--success)">${cnt}</div>
        </div>`).join('');
}

function renderRecentReqs(reqs){
    const box = document.getElementById('recent-req-list'); if(!box) return;
    const dotColors = {
        Pending:'#D97706', Approved:'#16A34A', Received:'#1C5AA6',
        Rejected:'#DC2626', Cancelled:'#8593AB', 'Stand By':'#8B5CF6'
    };
    const badgeBg = {
        Pending:'background:#fef3c7;color:#92400e',
        Approved:'background:#d1fae5;color:#065f46',
        Received:'background:#dbeafe;color:#1e40af',
        Rejected:'background:#fee2e2;color:#b91c1c',
        Cancelled:'background:#f3f4f6;color:#6b7280',
        'Stand By':'background:#ede9fe;color:#5b21b6'
    };
    const recent = [...reqs].sort((a,b)=>String(b.created_at||'').localeCompare(String(a.created_at||''))).slice(0,6);
    if(!recent.length){ box.innerHTML='<div class="empty-state" style="padding:16px"><i class="fas fa-clipboard"></i><p>No requests yet.</p></div>'; return; }
    box.innerHTML = recent.map(r=>`
        <div class="req-mini-item">
            <div class="req-mini-dot" style="background:${dotColors[r.status]||'#8593AB'}"></div>
            <div class="req-mini-body">
                <div class="req-mini-name">${r.requested_by||'—'} — ${r.section||'—'}</div>
                <div class="req-mini-meta"><i class="fas fa-hashtag" style="font-size:9px"></i> ${r.req_number||''} &nbsp;·&nbsp; ${(r.req_date||r.created_at||'').slice(0,10)}</div>
            </div>
            <span class="req-mini-badge" style="${badgeBg[r.status]||''}">${r.status}</span>
        </div>`).join('');
}

function renderStockKpis(items){
    let inStock=0, low=0, out=0, totalQty=0;
    items.forEach(i=>{
        const q=parseInt(i.quantity)||0, r=parseInt(i.reorder_level)||0;
        totalQty+=q;
        if(q===0) out++; else if(q<=r) low++; else inStock++;
    });
    const set=(id,v)=>{ const el=document.getElementById(id); if(el) el.textContent=v; };
    set('kpi-instock',inStock); set('kpi-low',low); set('kpi-out',out);
    set('kpi-totalqty', totalQty.toLocaleString());
}

function renderStockAlerts(items){
    const box=document.getElementById('stockAlertList'); if(!box) return;
    const flagged = items.filter(i=>{
        const q=parseInt(i.quantity)||0, r=parseInt(i.reorder_level)||0;
        return q===0 || q<=r;
    }).sort((a,b)=>(parseInt(a.quantity)||0)-(parseInt(b.quantity)||0)).slice(0,8);
    if(!flagged.length){
        box.innerHTML='<div class="empty-state" style="padding:24px"><i class="fas fa-circle-check" style="color:var(--success)"></i><p>All items are well stocked.</p></div>';
        return;
    }
    box.innerHTML = flagged.map(i=>{
        const q=parseInt(i.quantity)||0, r=parseInt(i.reorder_level)||0;
        const crit = q===0;
        return `<div class="alert-row">
            <div class="ar-ico ${crit?'crit':'low'}"><i class="fas fa-${crit?'circle-xmark':'triangle-exclamation'}"></i></div>
            <div class="ar-body">
                <div class="ar-name">${i.item_name||'—'}</div>
                <div class="ar-meta">${i.category||'Uncategorized'} · reorder at ${r||'—'}</div>
            </div>
            <div class="ar-qty ${crit?'crit':'low'}">${q}</div>
        </div>`;
    }).join('');
}

function renderActivityFeed(reqs){
    const feed=document.getElementById('activityFeed'); if(!feed) return;
    const recent=[...reqs].sort((a,b)=>String(b.created_at||'').localeCompare(String(a.created_at||''))).slice(0,7);
    if(!recent.length){ feed.innerHTML='<div class="empty-state" style="padding:24px"><i class="fas fa-wind"></i><p>No recent activity.</p></div>'; return; }
    const meta={
        Pending:{i:'clock',c:'rgba(217,119,6,.14)',ic:'#D97706',t:'submitted a request'},
        Approved:{i:'check',c:'rgba(22,163,74,.12)',ic:'#16A34A',t:'request approved'},
        Received:{i:'dolly',c:'rgba(28,90,166,.12)',ic:'#1C5AA6',t:'items received'},
        Rejected:{i:'xmark',c:'rgba(220,38,38,.12)',ic:'#DC2626',t:'request rejected'},
        Cancelled:{i:'ban',c:'rgba(133,147,171,.14)',ic:'#8593AB',t:'request cancelled'}
    };
    feed.innerHTML=recent.map(r=>{
        const m=meta[r.status]||meta.Pending;
        const when=(r.created_at||'').slice(0,16).replace('T',' ');
        return `<div class="activity-item">
            <div class="activity-dot" style="background:${m.c};color:${m.ic}"><i class="fas fa-${m.i}"></i></div>
            <div class="activity-body">
                <div class="activity-title"><strong>${r.section||'—'}</strong> — ${m.t} <span style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--gray-400)">${r.req_number||''}</span></div>
                <div class="activity-time"><i class="fas fa-clock" style="font-size:9px"></i> ${when||'recently'}</div>
            </div>
        </div>`;
    }).join('');
}

// ===== CSV exports =====
function downloadCSV(filename, rows){
    const csv=rows.map(r=>r.map(c=>{
        const s=String(c==null?'':c).replace(/"/g,'""');
        return /[",\\n]/.test(s)?`"${s}"`:s;
    }).join(',')).join('\\n');
    const blob=new Blob(['\\ufeff'+csv],{type:'text/csv;charset=utf-8;'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a');
    a.href=url; a.download=filename; a.click();
    URL.revokeObjectURL(url);
}
async function exportInventoryCSV(){
    let data=_invCache;
    if(!data.length){ const r=await fetch('api/inventory_api.php?action=list'); data=(await r.json()).data||[]; }
    if(!data.length){ toast('No inventory to export.','error'); return; }
    const rows=[['Stock No','Item Name','Description','Category','Unit','Balance Qty','Reorder Point']];
    data.forEach(i=>rows.push([i.item_code,i.item_name,i.description,i.category,i.unit,i.quantity,i.reorder_level]));
    downloadCSV('DPWH_inventory_'+new Date().toISOString().slice(0,10)+'.csv',rows);
    toast('Inventory exported.');
}
async function exportRequestsCSV(){
    let data=allRequestsCache;
    if(!data.length){ const r=await fetch('api/section_requests_api.php?action=get_all'); data=(await r.json()).data||[]; }
    if(!data.length){ toast('No requests to export.','error'); return; }
    const rows=[['Req #','Date','Section','Requested By','Designation','Status','Items','Total Qty','Purpose']];
    data.forEach(r=>{
        let items=[]; try{items=JSON.parse(r.items_json||'[]');}catch(e){}
        const names=items.map(i=>`${i.item_name} (${i.quantity})`).join('; ');
        const tot=items.reduce((s,i)=>s+(parseInt(i.quantity)||0),0);
        rows.push([r.req_number,r.req_date,r.section,r.requested_by,r.designation,r.status,names,tot,r.purpose]);
    });
    downloadCSV('DPWH_requests_'+new Date().toISOString().slice(0,10)+'.csv',rows);
    toast('Requests exported.');
}

// ===== PR NUMBER FILTER SYSTEM =====
let _activePR = 'all';
let _knownPRs = new Set();

function setPRFilter(pr, btn) {
    _activePR = pr;
    document.querySelectorAll('.pr-filter-btn').forEach(b => {
        b.classList.remove('active');
        b.style.background = '';
        b.style.color = '';
    });
    // Reset all pill group borders
    document.querySelectorAll('.pr-pill-group').forEach(w => w.style.borderColor = 'var(--gray-200)');
    if (btn) {
        btn.classList.add('active');
        btn.style.background = 'var(--navy-mid)';
        btn.style.color = '#fff';
        // Highlight the parent pill group border if it's a PR pill
        const pillGroup = btn.closest('.pr-pill-group');
        if (pillGroup) pillGroup.style.borderColor = 'var(--navy-mid)';
    }
    loadInventory();
}

function updatePRFilterBar(items) {
    const prs = new Set();
    items.forEach(i => { if (i.pr_number && i.pr_number.trim()) prs.add(i.pr_number.trim()); });
    _knownPRs = prs;
    const container = document.getElementById('pr-filter-btns');
    if (!container) return;
    container.innerHTML = '';
    prs.forEach(pr => {
        // Wrapper pill group
        const wrap = document.createElement('div');
        wrap.className = 'pr-pill-group';
        wrap.style.cssText = 'display:inline-flex;align-items:stretch;border-radius:10px;overflow:hidden;border:1.5px solid var(--gray-200);background:var(--gray-100);transition:border-color .2s';

        // Filter button (left side)
        const btn = document.createElement('button');
        btn.className = 'btn btn-ghost btn-sm pr-filter-btn';
        btn.dataset.pr = pr;
        btn.style.cssText = 'border-radius:0;border:none;background:transparent;padding:6px 11px;font-size:12px;font-weight:700';
        btn.textContent = pr;
        if (_activePR === pr) {
            btn.style.background = 'var(--navy-mid)';
            btn.style.color = '#fff';
            btn.classList.add('active');
            wrap.style.borderColor = 'var(--navy-mid)';
        }
        btn.onclick = () => {
            setPRFilter(pr, btn);
            // Update pill border
            document.querySelectorAll('.pr-pill-group').forEach(w => w.style.borderColor = 'var(--gray-200)');
            if (_activePR === pr) wrap.style.borderColor = 'var(--navy-mid)';
        };

        // Divider
        const div = document.createElement('span');
        div.style.cssText = 'width:1px;background:var(--gray-200);flex-shrink:0;';

        // Delete button (right side — red ×)
        const del = document.createElement('button');
        del.title = 'Delete all items under PR ' + pr;
        del.style.cssText = 'border:none;background:transparent;cursor:pointer;padding:6px 9px;color:var(--danger);font-size:11px;font-weight:700;display:flex;align-items:center;gap:3px;transition:background .15s;white-space:nowrap;';
        del.innerHTML = '<i class="fas fa-trash-can" style="font-size:10px"></i>';
        del.onmouseenter = () => { del.style.background = 'rgba(220,38,38,.1)'; };
        del.onmouseleave = () => { del.style.background = 'transparent'; };
        del.onclick = (e) => { e.stopPropagation(); deletePRInventory(pr); };

        wrap.appendChild(btn);
        wrap.appendChild(div);
        wrap.appendChild(del);
        container.appendChild(wrap);
    });
}

// ── Delete all inventory items under a specific PR number ──
async function deletePRInventory(pr) {
    // Count items under this PR first
    let count = 0;
    try {
        const r = await fetch(`api/inventory_api.php?action=list&q=`);
        const d = await r.json();
        count = (d.data || []).filter(i => (i.pr_number || '').trim() === pr).length;
    } catch(e) {}

    if (count === 0) { toast(`No items found under PR ${pr}.`, 'error'); return; }

    idxConfirm({
        title: 'Delete PR Items',
        icon: '<i class="fas fa-hashtag"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: `This will permanently delete all inventory items under this PR number.`,
        meta: `PR: <strong style="font-family:'JetBrains Mono',monospace">${pr}</strong> &nbsp;·&nbsp; ${count} item(s)`,
        okLabel: `Delete ${count} Item${count !== 1 ? 's' : ''}`, okClass: 'btn-danger',
        onOk: async () => {
            idxShowLoading(`Deleting PR ${pr}…`, 'Removing items from inventory');
            const res = await fetch('api/inventory_api.php?action=delete_all', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pr_number: pr })
            });
            const d = await res.json();
            idxHideLoading();
            if (d.success) {
                // If currently filtered on this PR, reset to All PRs
                if (_activePR === pr) {
                    _activePR = 'all';
                    document.querySelector('.pr-filter-btn[data-pr="all"]')?.click();
                }
                toast(`Deleted ${d.deleted} item(s) under PR ${pr}.`, 'success');
                loadInventory();
                loadDashboard();
                loadDashboardAnalytics();
            } else {
                toast(d.message || 'Error deleting PR items.', 'error');
            }
        }
    });
}

function openNewPRModal() {
    document.getElementById('new-pr-number').value = '';
    newPRClearFile();
    newPRUpdateState();
    openModal('newPRModal');
}

// Track the chosen file for the New PR modal
let _newPRFile = null;

function newPRHandleFile(file) {
    if (!file) return;
    _newPRFile = file;
    // Show chosen file info
    const chosen = document.getElementById('new-pr-file-chosen');
    const nameEl = document.getElementById('new-pr-file-name');
    const metaEl = document.getElementById('new-pr-file-meta');
    if (chosen) {
        chosen.style.display = 'flex';
        nameEl.textContent = file.name;
        const kb = (file.size / 1024).toFixed(1);
        metaEl.textContent = `${kb} KB · ${file.type || 'Excel file'}`;
    }
    // Hide dropzone once file chosen
    const dz = document.getElementById('new-pr-dropzone');
    if (dz) dz.style.display = 'none';
    newPRUpdateState();
}

function newPRClearFile() {
    _newPRFile = null;
    const chosen = document.getElementById('new-pr-file-chosen');
    if (chosen) chosen.style.display = 'none';
    const dz = document.getElementById('new-pr-dropzone');
    if (dz) dz.style.display = '';
    newPRUpdateState();
}

function newPRUpdateState() {
    const pr  = (document.getElementById('new-pr-number')?.value || '').trim();
    const btn = document.getElementById('new-pr-import-btn');
    if (!btn) return;
    const ready = pr.length > 0 && _newPRFile !== null;
    btn.disabled = !ready;
    btn.style.opacity  = ready ? '1' : '.5';
    btn.style.cursor   = ready ? 'pointer' : 'not-allowed';
}

async function applyNewPR() {
    const pr = (document.getElementById('new-pr-number')?.value || '').trim();
    if (!pr)        { toast('PR number is required.', 'error'); return; }
    if (!_newPRFile){ toast('Please select an Excel file.', 'error'); return; }

    // Store as the active default PR
    window._defaultPR = pr;
    _activePR = pr;

    closeModal('newPRModal');

    // Re-use the existing importFromExcel pipeline,
    // but pass the chosen file and force-override the PR number.
    await importFromExcelFile(_newPRFile, pr);
    _newPRFile = null;
}

// ===== EXCEL IMPORT FROM STOCK CARD =====
let _excelImportItems = [];   // items parsed from Excel, ready to import
let _excelExistingMap = {};   // name→DB row map for duplicate detection

// Called by the header <input type="file"> (no forced PR)
async function importFromExcel(input) {
    const file = input.files[0];
    if (!file) return;
    input.value = '';
    await importFromExcelFile(file, null);
}

// Core pipeline — forcePR overrides whatever is embedded in the file
async function importFromExcelFile(file, forcePR) {

    // Lazy-load SheetJS from CDN if not already loaded
    if (!window.XLSX) {
        idxShowLoading('Loading Excel library…', 'One moment');
        await new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
            s.onload = resolve;
            s.onerror = () => reject(new Error('Failed to load SheetJS'));
            document.head.appendChild(s);
        });
        idxHideLoading();
    }

    idxShowLoading('Reading Excel file…', 'Parsing ' + file.name);

    try {
        const ab = await file.arrayBuffer();
        const wb = XLSX.read(ab, { type: 'array', cellDates: true, raw: false });

        // Filter out 'blank' template sheet
        const sheetNames = wb.SheetNames.filter(n => n.trim().toLowerCase() !== 'blank');
        if (!sheetNames.length) {
            idxHideLoading();
            toast('No item sheets found in this Excel file.', 'error');
            return;
        }

        // ── Extract global metadata from the FIRST item sheet ──
        let prNumber = '';
        let poNumber = '';
        let deliveredBy = '';
        let invoiceDate = '';

        const metaRows = XLSX.utils.sheet_to_json(wb.Sheets[sheetNames[0]], { header: 1, defval: '' });
        for (let r = 0; r < Math.min(30, metaRows.length); r++) {
            const col2 = String(metaRows[r][2] || '').trim();
            if (col2.startsWith('P.R. Number:'))  prNumber    = col2.replace('P.R. Number:', '').trim();
            if (col2.startsWith('P.O. Number:'))  poNumber    = col2.replace('P.O. Number:', '').trim();
            if (col2.startsWith('Delivered by:')) deliveredBy = col2.replace('Delivered by:', '').trim();
            if (col2.startsWith('Date:') && !invoiceDate) invoiceDate = col2.replace('Date:', '').trim();
        }

        // ── Parse each sheet ──
        const items = [];
        for (const shName of sheetNames) {
            const ws   = wb.Sheets[shName];
            const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', raw: true });

            let description = '';
            let unit        = '';
            let initialQty  = 0;
            let stockNo     = '';

            // ── Pass 1: header rows (1–24) — description, unit, stock no ──
            for (let r = 0; r < Math.min(25, rows.length); r++) {
                const row = rows[r];
                const b   = String(row[1] || '').trim();   // Column B (index 1)
                const c   = String(row[2] || '').trim();   // Column C (index 2)
                const g   = String(row[6] || '').trim();   // Column G (index 6)
                const h   = String(row[7] || '').trim();   // Column H (index 7)

                // Description — Col B starts with "Description"
                if (b.startsWith('Description')) {
                    description = c;
                }

                // Unit of Measurement
                // Format A: "Unit of Measurement : PACK"  (value in same cell)
                // Format B: "Unit of Measurement :"  Col C = "PACK"
                if (b.startsWith('Unit of Measurement')) {
                    if (b.includes(':')) {
                        const after = b.split(':').slice(1).join(':').trim();
                        unit = after || c;
                    } else {
                        unit = c;
                    }
                }

                // Stock No — Col G contains "Stock No", value in Col H
                if (g.includes('Stock No')) {
                    stockNo = h;
                }
            }

            // ── Pass 2: data rows (row 25 onward) — find LAST balance in col G ──
            // Col G (index 6) = Balance Qty — decreases with each issue row.
            // The LAST non-null numeric value in col G is the current balance.
            let lastBalanceQty = null;
            for (let r = 24; r < rows.length; r++) {   // row 25 = index 24
                const row   = rows[r];
                const colG  = row[6];   // Balance Qty column
                if (colG !== null && colG !== undefined && colG !== '') {
                    const parsed = parseInt(String(colG).replace(/[^0-9]/g, ''));
                    if (!isNaN(parsed)) lastBalanceQty = parsed;
                }
            }
            initialQty = lastBalanceQty !== null ? lastBalanceQty : 0;

            // Skip sheets with no description
            if (!description) continue;

            items.push({
                item_code:    stockNo || '',
                item_name:    description,
                description:  description,
                category:     'Office Supplies',
                unit:         unit || 'pc',
                quantity:     initialQty,
                reorder_level: 5,
                pr_number:    forcePR || prNumber   // forcePR wins if supplied
            });
        }

        idxHideLoading();

        if (!items.length) {
            toast('No items could be parsed from this Excel file.', 'error');
            return;
        }

        // ── Fetch existing inventory for duplicate detection ──
        idxShowLoading('Checking existing inventory…', 'Comparing items');
        const existRes  = await fetch('api/inventory_api.php?action=list');
        const existData = await existRes.json();
        idxHideLoading();

        _excelExistingMap = {};
        (existData.data || []).forEach(e => {
            _excelExistingMap[e.item_name.trim().toLowerCase()] = e;
        });

        _excelImportItems = items;

        // ── Show the preview modal ──
        // Use forcePR if provided, else fall back to what was in the file
        buildExcelImportPreview(items, forcePR || prNumber, file.name, !!forcePR);
        openModal('excelImportModal');

    } catch (err) {
        idxHideLoading();
        console.error('Excel import error:', err);
        toast('Error reading Excel file: ' + err.message, 'error');
    }
}

function buildExcelImportPreview(items, prNumber, filename, prLocked) {
    // Update header subtitle
    document.getElementById('excel-import-subtitle').textContent =
        filename + (prNumber ? '  ·  PR: ' + prNumber : '');

    // PR field — editable so user can correct it before importing
    const prEl = document.getElementById('ei-pr');
    if (prEl) {
        prEl.innerHTML = `<input id="ei-pr-input" type="text"
            value="${prNumber || ''}"
            placeholder="Enter PR number…"
            oninput="eiOverridePR(this.value)"
            style="font-family:'JetBrains Mono',monospace;font-weight:700;font-size:12.5px;
                   padding:3px 8px;border:1.5px solid ${prLocked ? 'var(--orange)' : 'var(--gray-200)'};
                   border-radius:7px;background:${prLocked ? 'rgba(249,115,22,.07)' : 'var(--gray-100)'};
                   color:var(--navy-mid);width:160px;outline:none"
            title="Edit the PR number that will be tagged to all imported items">
        ${prLocked ? '<span style="font-size:10px;color:var(--orange);font-weight:700;margin-left:4px"><i class="fas fa-lock"></i> Locked</span>' : ''}`;
    }

    const newCount    = items.filter(i => !_excelExistingMap[i.item_name.trim().toLowerCase()]).length;
    const updateCount = items.length - newCount;

    document.getElementById('ei-total').textContent  = items.length;
    document.getElementById('ei-new').textContent    = newCount;
    document.getElementById('ei-update').textContent = updateCount;

    const tbody = document.getElementById('excel-import-tbody');
    tbody.innerHTML = items.map((item, idx) => {
        const key      = item.item_name.trim().toLowerCase();
        const existing = _excelExistingMap[key];
        const isNew    = !existing;

        const rowBg = isNew
            ? 'background:rgba(22,163,74,.04)'
            : 'background:rgba(28,90,166,.04)';

        const statusBadge = isNew
            ? `<span style="font-size:10px;font-weight:700;background:rgba(22,163,74,.12);color:#15803d;padding:2px 8px;border-radius:6px"><i class="fas fa-plus-circle"></i> NEW</span>`
            : `<span style="font-size:10px;font-weight:700;background:rgba(28,90,166,.12);color:#1C5AA6;padding:2px 8px;border-radius:6px"><i class="fas fa-sync-alt"></i> UPDATE</span>`;

        const existNote = existing
            ? `<div style="font-size:10.5px;color:var(--info);margin-top:2px"><i class="fas fa-database" style="font-size:9px"></i> Current qty: <strong>${existing.quantity}</strong> → will add <strong>${item.quantity}</strong></div>`
            : '';

        return `<tr style="${rowBg}" data-idx="${idx}">
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);text-align:center">
                <input type="checkbox" class="ei-row-chk" data-idx="${idx}" checked style="width:14px;height:14px;cursor:pointer" onchange="eiUpdateCounts()">
            </td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);font-size:12px;color:var(--gray-400);font-family:'JetBrains Mono',monospace">${idx + 1}</td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200)">
                <div style="font-size:13.5px;font-weight:600;color:var(--navy-mid)">${item.description}</div>
                ${existNote}
                ${item.item_code ? `<div style="font-size:10.5px;color:var(--gray-400);margin-top:1px">Stock No: ${item.item_code}</div>` : ''}
            </td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);text-align:center;font-size:13px">${item.unit || '—'}</td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700;font-size:14px;color:var(--navy-mid)">${item.quantity}</td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);text-align:center;font-size:13px;color:var(--gray-400)">${item.reorder_level}</td>
            <td style="padding:9px 12px;border-bottom:1px solid var(--gray-200);text-align:center">${statusBadge}</td>
        </tr>`;
    }).join('');

    eiUpdateCounts();
}

function eiToggleAll(checked) {
    document.querySelectorAll('.ei-row-chk').forEach(cb => cb.checked = checked);
    eiUpdateCounts();
}

// Live-update PR number on all parsed items when user edits it in the preview bar
function eiOverridePR(newPR) {
    _excelImportItems.forEach(item => { item.pr_number = newPR.trim(); });
    // Update subtitle
    const sub = document.getElementById('excel-import-subtitle');
    if (sub) {
        const parts = sub.textContent.split('  ·  PR:');
        sub.textContent = parts[0] + (newPR.trim() ? '  ·  PR: ' + newPR.trim() : '');
    }
}

function eiUpdateCounts() {
    const checked = [...document.querySelectorAll('.ei-row-chk:checked')];
    const selectedItems = checked.map(cb => _excelImportItems[parseInt(cb.dataset.idx)]);
    const newCount    = selectedItems.filter(i => !_excelExistingMap[i.item_name.trim().toLowerCase()]).length;
    const updateCount = selectedItems.length - newCount;
    document.getElementById('ei-total').textContent  = checked.length;
    document.getElementById('ei-new').textContent    = newCount;
    document.getElementById('ei-update').textContent = updateCount;

    const allChk = document.getElementById('ei-check-all');
    const total  = document.querySelectorAll('.ei-row-chk').length;
    allChk.indeterminate = checked.length > 0 && checked.length < total;
    allChk.checked = checked.length === total;

    const btn = document.getElementById('ei-confirm-btn');
    if (btn) btn.innerHTML = `<i class="fas fa-upload"></i> Import ${checked.length} Selected Item${checked.length !== 1 ? 's' : ''}`;

    // Toggle replace label color based on checkbox
    const replaceChk   = document.getElementById('ei-replace-mode');
    const replaceLabel = document.getElementById('ei-replace-label');
    if (replaceChk && replaceLabel) {
        replaceLabel.style.color = replaceChk.checked ? 'var(--danger)' : 'var(--gray-600)';
        replaceLabel.innerHTML   = replaceChk.checked
            ? '<i class="fas fa-exclamation-triangle"></i> Replace mode — clear all inventory first'
            : 'Add/merge mode — keep existing items';
    }
}

async function doExcelImport() {
    const checkedBoxes = [...document.querySelectorAll('.ei-row-chk:checked')];
    if (!checkedBoxes.length) { toast('No items selected.', 'error'); return; }

    const selectedItems = checkedBoxes.map(cb => _excelImportItems[parseInt(cb.dataset.idx)]);
    const replaceMode   = document.getElementById('ei-replace-mode')?.checked !== false;

    closeModal('excelImportModal');

    // ── Replace mode: confirm before clearing ──
    if (replaceMode) {
        idxConfirm({
            title: 'Replace All Inventory?',
            icon: '<i class="fas fa-triangle-exclamation"></i>',
            iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
            message: `This will <strong>delete all current inventory items</strong> first, then import the <strong>${selectedItems.length} selected item(s)</strong> from the Excel file. This cannot be undone.`,
            meta: `${selectedItems.length} item(s) will be imported`,
            okLabel: 'Yes, Replace Everything', okClass: 'btn-danger',
            onOk: async () => {
                idxShowLoading('Clearing inventory…', 'Deleting all existing items');
                // Step 1: delete all
                const delRes = await fetch('api/inventory_api.php?action=delete_all', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                const delData = await delRes.json();
                if (!delData.success) {
                    idxHideLoading();
                    toast('Error clearing inventory: ' + (delData.message || 'Unknown error'), 'error');
                    return;
                }
                // Step 2: import selected
                await _doImportItems(selectedItems);
            }
        });
    } else {
        // Add-only mode (no clear)
        idxShowLoading('Importing ' + selectedItems.length + ' items…', 'Writing to inventory database');
        await _doImportItems(selectedItems);
    }
}

// Internal: import items after optional clear
async function _doImportItems(items) {
    idxShowLoading('Importing ' + items.length + ' items…', 'Writing to inventory database');

    // Refresh the existing map (in case inventory was just cleared)
    const existRes  = await fetch('api/inventory_api.php?action=list');
    const existData = await existRes.json();
    const freshMap  = {};
    (existData.data || []).forEach(e => {
        freshMap[e.item_name.trim().toLowerCase()] = e;
    });

    let added = 0, updated = 0, errors = 0;

    for (const item of items) {
        try {
            const key      = item.item_name.trim().toLowerCase();
            const existing = freshMap[key];

            if (existing) {
                // Restock (add qty on top)
                const res = await fetch('api/inventory_api.php?action=restock', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: existing.id, quantity: item.quantity })
                });
                const d = await res.json();
                if (d.success) updated++; else errors++;
            } else {
                // Brand new item
                const res = await fetch('api/inventory_api.php?action=add', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(item)
                });
                const d = await res.json();
                if (d.success) added++; else errors++;
            }
        } catch (e) {
            errors++;
        }
    }

    idxHideLoading();

    let msg = `Import complete: ${added} added`;
    if (updated) msg += `, ${updated} updated`;
    if (errors)  msg += `, ${errors} errors`;

    toast(msg, errors ? 'error' : 'success');
    loadInventory();
    loadDashboard();
    _excelImportItems  = [];
    _excelExistingMap  = {};
}

// ===== DELETE ALL INVENTORY =====
async function deleteAllInventory() {
    // Get current count for confirmation
    let count = 0;
    try {
        const r = await fetch('api/inventory_api.php?action=list');
        const d = await r.json();
        count = (d.data || []).length;
    } catch(e) {}

    if (count === 0) { toast('Inventory is already empty.', 'error'); return; }

    idxConfirm({
        title: 'Delete All Inventory Items',
        icon: '<i class="fas fa-trash-can"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: `This will <strong>permanently delete all ${count} inventory item(s)</strong>. This cannot be undone. Use this before importing a new stock card Excel file.`,
        meta: `${count} item(s) will be deleted`,
        okLabel: `Delete All ${count} Items`, okClass: 'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting all inventory…', 'Please wait');
            const res = await fetch('api/inventory_api.php?action=delete_all', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({})
            });
            const d = await res.json();
            idxHideLoading();
            if (d.success) {
                toast(`All ${d.deleted} inventory item(s) deleted.`, 'success');
                loadInventory();
                loadDashboard();
                loadDashboardAnalytics();
            } else {
                toast(d.message || 'Error deleting inventory.', 'error');
            }
        }
    });
}

// ===== INVENTORY STOCK CARD PRINT =====
async function printInventoryStockCard() {
    idxShowLoading('Loading inventory…', 'Preparing stock card');
    let data = _invCache;
    if (!data.length) {
        const r = await fetch('api/inventory_api.php?action=list');
        data = (await r.json()).data || [];
    }
    idxHideLoading();

    if (!data.length) { toast('No inventory items to print.', 'error'); return; }

    // Filter by active PR if set
    const filtered = _activePR && _activePR !== 'all'
        ? data.filter(i => (i.pr_number||'') === _activePR)
        : data;

    const html = buildStockCardHTML(filtered, _activePR && _activePR !== 'all' ? _activePR : null);
    document.getElementById('stockCardPreview').innerHTML = html;
    openModal('stockCardModal');
}

function buildStockCardHTML(items, prFilter) {
    const today = new Date().toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'});
    const totalItems = items.length;
    const totalQty = items.reduce((s,i) => s + (parseInt(i.quantity)||0), 0);

    // Group by category for better display
    const grouped = {};
    items.forEach(i => {
        const cat = i.category || 'Uncategorized';
        if (!grouped[cat]) grouped[cat] = [];
        grouped[cat].push(i);
    });

    let itemRows = '';
    let rowNum = 1;
    Object.entries(grouped).forEach(([cat, catItems]) => {
        // Category separator row
        itemRows += `<tr style="background:#f0f4f8">
            <td colspan="7" style="font-weight:bold;font-size:9pt;letter-spacing:.5px;text-transform:uppercase;padding:5px 8px;color:#0A2342">
                ${cat}
            </td>
        </tr>`;
        catItems.forEach(i => {
            const qty = parseInt(i.quantity)||0;
            const reorder = parseInt(i.reorder_level)||0;
            let statusTxt = qty === 0 ? 'OUT' : qty <= reorder ? 'LOW' : 'OK';
            let statusColor = qty === 0 ? '#c00' : qty <= reorder ? '#b45309' : '#065f46';
            itemRows += `<tr>
                <td class="c" style="width:4%;font-size:8.5pt">${rowNum++}</td>
                <td style="width:10%;font-size:8.5pt">${i.item_code||'N/A'}</td>
                <td style="width:32%;font-size:8.5pt">${i.description||i.item_name}</td>
                <td class="c" style="width:11%;font-size:8.5pt">${i.unit||'—'}</td>
                <td class="c" style="width:11%;font-size:8.5pt">${qty}</td>
                <td class="c" style="width:11%;font-size:8.5pt">${reorder||'—'}</td>
                <td class="c" style="width:11%;font-size:8.5pt;color:${statusColor};font-weight:bold">${statusTxt}</td>
            </tr>`;
        });
    });

    const dpwhLogo   = `<img src="assets/DPWH.png" alt="DPWH" style="height:56px;width:auto" onerror="this.style.display='none'">`;
    const bagongLogo = `<img src="assets/BAGONGPILIPINAS.png" alt="Bagong Pilipinas" style="height:56px;width:auto" onerror="this.style.display='none'">`;

    return `<div class="sc-doc" style="font-family:'Times New Roman',serif;font-size:10pt;color:#000;padding:14mm 16mm 14mm;width:100%;box-sizing:border-box">
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px">
            ${dpwhLogo}
            <div style="text-align:center;flex:1;padding:0 10px">
                <div style="font-size:8.5pt">Republic of the Philippines</div>
                <div style="font-size:9.5pt;font-weight:bold">DEPARTMENT OF PUBLIC WORKS AND HIGHWAYS</div>
                <div style="font-size:10.5pt;font-weight:bold">NUEVA VIZCAYA 2ND DISTRICT ENGINEERING OFFICE</div>
                <div style="font-size:8.5pt">Sitio Model, Dupax del Norte, Nueva Vizcaya</div>
            </div>
            ${bagongLogo}
        </div>
        <hr style="border:none;border-top:2px solid #000;margin:4px 0 2px">
        <hr style="border:none;border-top:1px solid #000;margin:2px 0 8px">
        <div style="text-align:center;font-size:13pt;font-weight:bold;text-decoration:underline;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px">INVENTORY STOCK CARD</div>

        <!-- Meta row -->
        <div style="display:flex;justify-content:space-between;font-size:9.5pt;margin-bottom:4px">
            <span><strong>Item Category:</strong> OFFICE SUPPLIES</span>
            ${prFilter ? `<span><strong>P.R. Number:</strong> ${prFilter}</span>` : ''}
            <span><strong>Date Printed:</strong> ${today}</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:9pt;margin-bottom:10px;color:#555">
            <span><i>COA CIRCULAR: 2015-007-S2015</i></span>
            <span><i>QMS ADMIN - SPU, FORM NO. 16, S2016</i></span>
            <span><strong>Total Items:</strong> ${totalItems} &nbsp; <strong>Total Units:</strong> ${totalQty}</span>
        </div>

        <!-- Table -->
        <table style="width:100%;border-collapse:collapse;font-size:9.5pt;margin-bottom:10px">
            <thead>
                <tr style="background:#e8eef5">
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:4%">NO.</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:10%">Stock No.</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:left;width:32%">Description</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:11%">Unit of<br>Measurement</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:11%">Balance<br>Qty</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:11%">Re-order<br>Point</th>
                    <th style="border:1px solid #000;padding:5px 6px;text-align:center;width:11%">Status</th>
                </tr>
            </thead>
            <tbody>
                ${itemRows}
                <!-- Totals -->
                <tr style="background:#f8f8f8;font-weight:bold">
                    <td colspan="4" style="border:1px solid #000;padding:5px 8px;text-align:right;font-size:9pt">TOTAL</td>
                    <td style="border:1px solid #000;padding:5px 6px;text-align:center;font-size:10pt">${totalQty}</td>
                    <td style="border:1px solid #000;padding:5px 6px"></td>
                    <td style="border:1px solid #000;padding:5px 6px;text-align:center;font-size:9pt">${totalItems} items</td>
                </tr>
            </tbody>
        </table>

        <div style="font-size:8.5pt;color:#555;border-top:1px solid #ccc;padding-top:6px;text-align:center">
            This document is computer-generated · DPWH Nueva Vizcaya 2nd District Engineering Office · Printed: ${today}
        </div>
    </div>`;
}

function doPrintStockCard() {
    const html = document.getElementById('stockCardPreview').innerHTML;
    const win = window.open('', '_blank', 'width=900,height=700');
    if (!win) { toast('Popup blocked — allow popups for this site.', 'error'); return; }
    win.document.write(`<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>DPWH Inventory Stock Card</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{background:#fff;font-family:'Times New Roman',serif;color:#000}
@page{size:A4 portrait;margin:10mm 12mm 12mm 12mm}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #000;padding:4px 6px}
.c{text-align:center}
tr{page-break-inside:avoid}
thead{display:table-header-group}
</style></head><body>${html}</body></html>`);
    win.document.close();
    win.onload = () => setTimeout(() => { win.focus(); win.print(); }, 400);
    setTimeout(() => { try{win.focus();win.print();}catch(e){} }, 1200);
}

// ===== Waste / disposal tracker (session log + CSV) =====
let _wasteLog = [];
function initWasteDate(){ const d=document.getElementById('waste-date'); if(d&&!d.value) d.value=new Date().toISOString().slice(0,10); }
function addWaste(){
    const item=document.getElementById('waste-item').value.trim();
    const cat=document.getElementById('waste-cat').value;
    const qty=parseInt(document.getElementById('waste-quantity').value)||0;
    const date=document.getElementById('waste-date').value||new Date().toISOString().slice(0,10);
    const reason=document.getElementById('waste-reason').value.trim();
    if(!item){ toast('Item / material name is required.','error'); return; }
    if(qty<1){ toast('Quantity must be at least 1.','error'); return; }
    _wasteLog.unshift({id:Date.now(),item,cat,qty,date,reason});
    document.getElementById('waste-item').value='';
    document.getElementById('waste-quantity').value='1';
    document.getElementById('waste-reason').value='';
    renderWaste();
    toast('Disposal recorded.');
}
function deleteWaste(id){
    _wasteLog=_wasteLog.filter(w=>w.id!==id);
    renderWaste();
}
function renderWaste(){
    const tbody=document.getElementById('waste-body'); if(!tbody) return;
    const q=(document.getElementById('wasteSearch')?.value||'').toLowerCase();
    const rows=_wasteLog.filter(w=>!q||w.item.toLowerCase().includes(q)||w.cat.toLowerCase().includes(q)||(w.reason||'').toLowerCase().includes(q));
    // KPIs
    const set=(id,v)=>{const el=document.getElementById(id); if(el) el.textContent=v;};
    const month=new Date().toISOString().slice(0,7);
    set('waste-total',_wasteLog.length);
    set('waste-qty',_wasteLog.reduce((s,w)=>s+w.qty,0));
    set('waste-month',_wasteLog.filter(w=>String(w.date).slice(0,7)===month).length);
    set('waste-categories',new Set(_wasteLog.map(w=>w.cat)).size);
    if(!rows.length){
        tbody.innerHTML='<tr><td colspan="6"><div class="empty-state" style="padding:30px"><i class="fas fa-recycle"></i><p>No disposal records yet. Log one above.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML=rows.map(w=>`<tr>
        <td style="font-size:12px;color:var(--gray-600)">${w.date}</td>
        <td><strong>${w.item}</strong></td>
        <td><span class="badge badge-section">${w.cat}</span></td>
        <td style="font-family:'JetBrains Mono',monospace;text-align:center;font-weight:700">${w.qty}</td>
        <td style="font-size:12px;color:var(--gray-600)">${w.reason||'—'}</td>
        <td><button class="btn btn-danger btn-sm" onclick="deleteWaste(${w.id})"><i class="fas fa-trash"></i></button></td>
    </tr>`).join('');
}
function exportWasteCSV(){
    if(!_wasteLog.length){ toast('No disposal records to export.','error'); return; }
    const rows=[['Disposal Date','Item / Material','Category','Quantity','Reason / Method']];
    _wasteLog.forEach(w=>rows.push([w.date,w.item,w.cat,w.qty,w.reason]));
    downloadCSV('DPWH_waste_log_'+new Date().toISOString().slice(0,10)+'.csv',rows);
    toast('Disposal log exported.');
}

// Hook waste module load into nav (module loads are handled in the nav listener above;
// we also wire it here to ensure first render & date default)
document.addEventListener('click',function(e){
    const link=e.target.closest('.nav-link[data-module="waste"]');
    if(link){ initWasteDate(); renderWaste(); }
});

// ===== CATEGORY DATA & RENDERING =====

// Category visual config — FA6 Free verified icons
const CAT_CONFIG = {
    'Office Supplies':        { icon:'fa-pen-to-square',   color:'#1C5AA6', bg:'rgba(28,90,166,.1)'   },
    'IT Equipment':           { icon:'fa-laptop',          color:'#0891B2', bg:'rgba(8,145,178,.1)'   },
    'Janitorial Supplies':    { icon:'fa-broom',           color:'#16A34A', bg:'rgba(22,163,74,.1)'   },
    'Safety Equipment':       { icon:'fa-shield',          color:'#D97706', bg:'rgba(217,119,6,.1)'   },
    'Construction Materials': { icon:'fa-hard-hat',        color:'#F97316', bg:'rgba(249,115,22,.1)'  },
    'Medical Supplies':       { icon:'fa-briefcase-medical', color:'#EF4444', bg:'rgba(239,68,68,.1)'  },
    'Electrical':             { icon:'fa-bolt',            color:'#EAB308', bg:'rgba(234,179,8,.1)'   },
    'Furniture':              { icon:'fa-couch',           color:'#8B5CF6', bg:'rgba(139,92,246,.1)'  },
    'Plumbing':               { icon:'fa-faucet',          color:'#06B6D4', bg:'rgba(6,182,212,.1)'   },
    'Tools & Equipment':      { icon:'fa-wrench',          color:'#6B7280', bg:'rgba(107,114,128,.1)' },
    'Printing Supplies':      { icon:'fa-print',           color:'#10B981', bg:'rgba(16,185,129,.1)'  },
    'Communication':          { icon:'fa-phone',           color:'#3B82F6', bg:'rgba(59,130,246,.1)'  },
    'Uncategorized':          { icon:'fa-box',             color:'#9CA3AF', bg:'rgba(156,163,175,.1)' },
    'Others':                 { icon:'fa-ellipsis',        color:'#8593AB', bg:'rgba(133,147,171,.12)'}
};

function getCatConfig(name) {
    if (CAT_CONFIG[name]) return CAT_CONFIG[name];
    // Generate a consistent color from category name for unrecognized categories
    const fallbackIcons = ['fa-box','fa-cube','fa-layer-group','fa-tag','fa-star','fa-folder','fa-database','fa-list'];
    const fallbackColors = ['#5B8BC9','#7C3AED','#0D9488','#D97706','#DC2626','#16A34A','#F59E0B','#6366F1'];
    let hash = 0;
    for (let i = 0; i < (name||'').length; i++) hash = (hash * 31 + name.charCodeAt(i)) & 0xFFFFFF;
    const idx = Math.abs(hash) % fallbackIcons.length;
    const color = fallbackColors[idx];
    return {
        icon: fallbackIcons[idx],
        color: color,
        bg: color.replace('#','rgba(') // approximate — will just use opacity
            .replace(/([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i, (m,r,g,b) =>
                `rgba(${parseInt(r,16)},${parseInt(g,16)},${parseInt(b,16)},.1)`)
    };
}

function buildCatCard(cat, forDash) {
    const cfg = getCatConfig(cat.name);
    const total   = parseInt(cat.total_items)   || 0;
    const inStock = parseInt(cat.in_stock)      || 0;
    const low     = parseInt(cat.low_stock)     || 0;
    const outOf   = parseInt(cat.out_of_stock)  || 0;
    const totalQty= parseInt(cat.total_qty)     || 0;
    const lastDate = cat.last_added ? cat.last_added.slice(0,10) : '—';

    // Health percent for mini-bar
    const healthPct = total > 0 ? Math.round(inStock / total * 100) : 0;
    let healthColor = '#16A34A';
    if (healthPct < 50) healthColor = '#DC2626';
    else if (healthPct < 80) healthColor = '#D97706';

    // Status badge
    let statusBadge = '';
    if (outOf > 0)       statusBadge = `<span style="position:absolute;top:10px;right:10px;font-size:9px;font-weight:800;background:rgba(220,38,38,.12);color:#DC2626;padding:2px 7px;border-radius:10px;letter-spacing:.5px">${outOf} OUT</span>`;
    else if (low > 0)    statusBadge = `<span style="position:absolute;top:10px;right:10px;font-size:9px;font-weight:800;background:rgba(217,119,6,.12);color:#D97706;padding:2px 7px;border-radius:10px;letter-spacing:.5px">${low} LOW</span>`;
    else if (total > 0)  statusBadge = `<span style="position:absolute;top:10px;right:10px;font-size:9px;font-weight:800;background:rgba(22,163,74,.12);color:#16A34A;padding:2px 7px;border-radius:10px;letter-spacing:.5px">HEALTHY</span>`;

    const style = `--cat-color:${cfg.color};--cat-bg:${cfg.bg}`;
    const clickFn = forDash
        ? `onclick="switchToModule('categories');setTimeout(()=>openCatDetail('${cat.name.replace(/'/g,"\\'")}'),300)"`
        : `onclick="openCatDetail('${cat.name.replace(/'/g,"\\'")}')"`  ;

    return `
    <div class="cat-card" style="${style}" ${clickFn} title="View ${cat.name} items">
        <div class="cat-card-header" style="position:relative">
            <div class="cat-card-icon"><i class="fas ${cfg.icon}"></i></div>
            <div class="cat-card-title">
                <h4>${cat.name}</h4>
                <p>${cat.description || 'Inventory category'}</p>
            </div>
            <div class="cat-item-badge">${total}</div>
            ${statusBadge}
        </div>
        <div class="cat-card-body">
            <div class="cat-stat">
                <div class="cs-num" style="color:var(--success)">${inStock}</div>
                <div class="cs-lbl">Available</div>
            </div>
            <div class="cat-stat">
                <div class="cs-num" style="color:var(--warning)">${low}</div>
                <div class="cs-lbl">Low Stock</div>
            </div>
            <div class="cat-stat">
                <div class="cs-num" style="color:var(--danger)">${outOf}</div>
                <div class="cs-lbl">Out of Stock</div>
            </div>
            <div class="cat-stat">
                <div class="cs-num" style="color:var(--navy-500);font-size:13px">${lastDate}</div>
                <div class="cs-lbl">Last Added</div>
            </div>
        </div>
        <div style="padding:0 18px 12px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px">
                <span style="font-size:9.5px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px">Stock Health</span>
                <span style="font-size:10px;font-weight:800;color:${healthColor}">${healthPct}%</span>
            </div>
            <div style="height:5px;background:var(--gray-200);border-radius:3px;overflow:hidden">
                <div style="height:100%;width:${healthPct}%;background:${healthColor};border-radius:3px;transition:width 1s ease"></div>
            </div>
        </div>
        <div class="cat-card-footer">
            <span><i class="fas fa-database" style="font-size:10px"></i> ${totalQty.toLocaleString()} total units</span>
            <span class="cf-action"><i class="fas fa-arrow-right"></i> View Items</span>
        </div>
    </div>`;
}

async function loadCategoryData() {
    const res  = await fetch('index.php?action=get_category_stats');
    const data = await res.json();
    return data.success ? data.data : [];
}

async function renderDashCategoryCards() {
    const grid = document.getElementById('dash-cat-grid'); if (!grid) return;
    try {
        const cats = await loadCategoryData();
        if (!cats.length) {
            grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding:30px"><i class="fas fa-tags"></i><p>No categories found.</p></div>';
            return;
        }
        // Top KPIs
        const total   = cats.length;
        const lowCats = cats.filter(c => parseInt(c.low_stock) > 0 || parseInt(c.out_of_stock) > 0).length;
        const most    = cats.reduce((a,b) => parseInt(b.total_items) > parseInt(a.total_items) ? b : a, cats[0]);
        // Recently added (30d from inventory)
        const recentEl = document.getElementById('cat-kpi-recent');
        if (recentEl) recentEl.textContent = '—'; // filled by inventory summary

        const set = (id,v) => { const el=document.getElementById(id); if(el) el.textContent=v; };
        set('cat-kpi-total',   total);
        set('cat-kpi-most',    most ? most.name.split(' ')[0] : '—');
        set('cat-kpi-lowcat',  lowCats);

        grid.innerHTML = cats.map(c => buildCatCard(c, true)).join('');
    } catch(e) {
        grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding:30px"><i class="fas fa-exclamation-circle"></i><p>Could not load categories.</p></div>';
    }
}

async function loadCategoryModule() {
    const grid = document.getElementById('cat-module-grid'); if (!grid) return;
    grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding:40px"><i class="fas fa-spinner fa-spin"></i><p>Loading categories…</p></div>';
    closeCatDetail();
    try {
        const cats = await loadCategoryData();
        if (!cats.length) {
            grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding:40px"><i class="fas fa-tags"></i><p>No categories found.</p></div>';
            return;
        }
        // Update module stats
        const set = (id,v) => { const el=document.getElementById(id); if(el) el.textContent=v; };
        set('catm-total',   cats.length);
        set('catm-items',   cats.reduce((s,c) => s + (parseInt(c.total_items)||0), 0));
        set('catm-lowcat',  cats.filter(c => parseInt(c.low_stock) > 0 || parseInt(c.out_of_stock) > 0).length);
        set('catm-healthy', cats.filter(c => parseInt(c.low_stock) === 0 && parseInt(c.out_of_stock) === 0).length);

        grid.innerHTML = cats.map(c => buildCatCard(c, false)).join('');
    } catch(e) {
        grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding:40px"><i class="fas fa-exclamation-circle"></i><p>Error loading categories.</p></div>';
    }
}

async function openCatDetail(catName) {
    const card  = document.getElementById('cat-detail-card'); if (!card) return;
    const tbody = document.getElementById('cat-detail-body');
    const title = document.getElementById('cat-detail-title');
    const count = document.getElementById('cat-detail-count');

    const cfg = getCatConfig(catName);
    title.innerHTML = `<i class="fas ${cfg.icon}" style="color:${cfg.color}"></i> ${catName} — Item Inventory`;
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--gray-400)"><i class="fas fa-spinner fa-spin"></i> Loading…</td></tr>';
    card.style.display = 'block';
    card.scrollIntoView({ behavior:'smooth', block:'start' });

    const res  = await fetch(`index.php?action=get_category_items&cat=${encodeURIComponent(catName)}`);
    const data = await res.json();
    const items = data.data || [];
    count.textContent = items.length + ' item' + (items.length !== 1 ? 's' : '');

    if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:30px"><i class="fas fa-box-open"></i><p>No items in this category.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = items.map(i => {
        const qty = parseInt(i.quantity)||0, reorder = parseInt(i.reorder_level)||0;
        let sLabel, sStyle;
        if (qty === 0)          { sLabel='Out of Stock'; sStyle='background:#fee2e2;color:#b91c1c'; }
        else if (qty <= reorder){ sLabel='Low Stock';    sStyle='background:#fef3c7;color:#92400e'; }
        else                    { sLabel='In Stock';     sStyle='background:#d1fae5;color:#065f46'; }
        const qtyDisp = qty === 0 ? '<span style="color:#b91c1c;font-weight:700">0</span>' : `<strong>${qty}</strong>`;
        return `<tr>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--gray-600)">${i.item_code||'N/A'}</td>
            <td><strong>${i.item_name}</strong></td>
            <td style="font-size:12px;color:var(--gray-600)">${i.description||'—'}</td>
            <td style="font-size:13px">${i.unit||'—'}</td>
            <td style="text-align:center;font-family:'JetBrains Mono',monospace">${qtyDisp}</td>
            <td style="text-align:center;font-family:'JetBrains Mono',monospace">${reorder||'—'}</td>
            <td><span class="badge" style="${sStyle}">${sLabel}</span></td>
        </tr>`;
    }).join('');
}

function closeCatDetail() {
    const card = document.getElementById('cat-detail-card');
    if (card) card.style.display = 'none';
}

// ===== BULK DELETE REQUESTS =====
function reqUpdateSelCount() {
    const checked  = document.querySelectorAll('.req-chk:checked');
    const count    = checked.length;
    const allChks  = document.querySelectorAll('.req-chk');
    const btn      = document.getElementById('reqBulkDeleteBtn');
    const bar      = document.getElementById('reqBulkBar');
    const selCount = document.getElementById('reqSelCount');
    const headChk  = document.getElementById('reqHeadCheck');
    if (selCount) selCount.textContent = count;
    if (btn) btn.style.display = count > 0 ? '' : 'none';
    if (bar) bar.style.display = count > 0 ? 'flex' : 'none';
    if (headChk) { headChk.indeterminate = count > 0 && count < allChks.length; headChk.checked = count > 0 && count === allChks.length; }
}
function reqToggleAll(checked) {
    document.querySelectorAll('.req-chk').forEach(cb => cb.checked = checked);
    const hdr = document.getElementById('reqHeadCheck');
    if (hdr) hdr.checked = checked;
    reqUpdateSelCount();
}
async function reqDeleteOne(id, reqNum) {
    idxConfirm({
        title:'Delete Request', icon:'<i class="fas fa-trash"></i>',
        iconBg:'rgba(220,38,38,.1)', iconColor:'#DC2626',
        message:'Permanently delete this request and its archive files?',
        meta:`Request: <span style="font-family:'JetBrains Mono',monospace">${reqNum}</span>`,
        okLabel:'Delete', okClass:'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting request…','Removing archive files');
            const r = await fetch('api/requests_delete_api.php?action=delete_requests', {
                method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ids:[id]})
            });
            const d = await r.json(); idxHideLoading();
            if (d.success) { toast('Request deleted.','success'); loadRequests(); loadDashboard(); }
            else toast(d.message||'Error','error');
        }
    });
}
async function reqBulkDelete() {
    const ids = [...document.querySelectorAll('.req-chk:checked')].map(cb=>parseInt(cb.value));
    if (!ids.length) return;
    idxConfirm({
        title:'Delete Selected Requests', icon:'<i class="fas fa-trash-can"></i>',
        iconBg:'rgba(220,38,38,.1)', iconColor:'#DC2626',
        message:`Permanently delete <strong>${ids.length} request${ids.length!==1?'s':''}</strong> and all archive files?`,
        meta:`${ids.length} request${ids.length!==1?'s':''} selected`,
        okLabel:`Delete ${ids.length}`, okClass:'btn-danger',
        onOk: async () => {
            idxShowLoading('Deleting…','Removing archive files');
            const r = await fetch('api/requests_delete_api.php?action=delete_requests', {
                method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ids})
            });
            const d = await r.json(); idxHideLoading();
            if (d.success) { toast(`${d.deleted} request(s) deleted.`,'success'); reqToggleAll(false); loadRequests(); loadDashboard(); }
            else toast(d.message||'Error','error');
        }
    });
}

// ===== Init =====
loadDashboard();
loadDashboardAnalytics();

// ===== PENDING REQUESTS HOVER TOOLTIP =====
let _pendingTooltipData = [];
let _tooltipHideTimer   = null;

async function showReqTooltip(badgeEl) {
    clearTimeout(_tooltipHideTimer);
    const tooltip = document.getElementById('req-tooltip');
    if (!tooltip) return;

    // Position tooltip next to badge
    const rect = badgeEl.getBoundingClientRect();
    tooltip.style.top  = Math.max(10, rect.top - 10) + 'px';

    // Show immediately with loading state
    tooltip.classList.add('visible');

    // Fetch pending requests if not cached
    if (!_pendingTooltipData.length) {
        try {
            const res  = await fetch('api/section_requests_api.php?action=get_all');
            const data = await res.json();
            _pendingTooltipData = (data.data || []).filter(r => r.status === 'Pending');
        } catch(e) { _pendingTooltipData = []; }
    }

    const pending = _pendingTooltipData;

    if (!pending.length) {
        tooltip.querySelector('.rtt-list').innerHTML =
            '<div style="padding:20px 16px;text-align:center;color:var(--gray-400);font-size:12px"><i class="fas fa-check-circle" style="font-size:22px;display:block;margin-bottom:8px;color:var(--success)"></i>No pending requests</div>';
        tooltip.querySelector('.rtt-footer').textContent = 'All clear';
        tooltip.classList.add('visible');
        return;
    }

    tooltip.querySelector('.rtt-header').innerHTML =
        `<i class="fas fa-bell"></i> ${pending.length} Pending Request${pending.length > 1 ? 's' : ''}`;

    tooltip.querySelector('.rtt-list').innerHTML = pending.map(r => {
        const when = (r.created_at||'').slice(0,10);
        return `<div class="rtt-item">
            <div class="rtt-icon"><i class="fas fa-clipboard-list"></i></div>
            <div class="rtt-body">
                <div class="rtt-section">${r.section || '—'}</div>
                <div class="rtt-name">${r.requested_by || '—'}</div>
                <div class="rtt-desig">${r.designation || ''}</div>
                <div class="rtt-meta"><i class="fas fa-hashtag" style="font-size:9px"></i> ${r.req_number||''} &nbsp;·&nbsp; ${when}</div>
            </div>
        </div>`;
    }).join('');

    tooltip.querySelector('.rtt-footer').textContent =
        `Hover over Section Requests to manage`;
}

function hideReqTooltip() {
    _tooltipHideTimer = setTimeout(() => {
        const tooltip = document.getElementById('req-tooltip');
        if (tooltip) tooltip.classList.remove('visible');
        // Clear cache so next hover re-fetches fresh data
        _pendingTooltipData = [];
    }, 120);
}


// ===================================================================
// SETTINGS PANEL JAVASCRIPT
// ===================================================================
(function() {
'use strict';

// Load saved prefs on init
const PREFS_KEY = 'dpwh_settings_v1';
let prefs = {};
try { prefs = JSON.parse(localStorage.getItem(PREFS_KEY) || '{}'); } catch(e) {}

function savePref(key, val) { prefs[key] = val; localStorage.setItem(PREFS_KEY, JSON.stringify(prefs)); }
function getPref(key, def) { return prefs.hasOwnProperty(key) ? prefs[key] : def; }

// ── Open / Close ──
window.openSettings = function() {
    document.getElementById('settings-overlay').classList.add('open');
    document.getElementById('settings-panel').classList.add('open');
    document.body.style.overflow = 'hidden';
    spLogActivity('Opened Settings panel');
};
window.closeSettings = function() {
    document.getElementById('settings-overlay').classList.remove('open');
    document.getElementById('settings-panel').classList.remove('open');
    document.body.style.overflow = '';
};

// ── Tab switching ──
window.spTab = function(name, btn) {
    document.querySelectorAll('.sp-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.sp-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const pane = document.getElementById('sp-pane-' + name);
    if (pane) pane.classList.add('active');
};

// ── Theme ──
window.spTheme = function(theme, card) {
    document.querySelectorAll('.sp-theme-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    document.body.classList.remove('theme-dark','theme-gray','theme-minimal');
    if (theme !== 'default') document.body.classList.add('theme-' + theme);
    savePref('theme', theme);
    spLogActivity('Theme changed to ' + theme);
};

// ── Mode ──
window.spMode = function(mode, card) {
    document.querySelectorAll('.sp-mode-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    if (mode === 'dark') {
        document.body.classList.add('theme-dark');
    } else if (mode === 'system') {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.body.classList.toggle('theme-dark', prefersDark);
    } else {
        document.body.classList.remove('theme-dark');
    }
    savePref('mode', mode);
};

// ── Accent color ──
window.spAccent = function(color, swatch) {
    document.querySelectorAll('.sp-swatch').forEach(s => s.classList.remove('active'));
    swatch.classList.add('active');
    document.documentElement.style.setProperty('--orange', color);
    document.documentElement.style.setProperty('--orange-light', color);
    savePref('accent', color);
    spLogActivity('Accent color changed');
};

// ── Font size ──
const fontLabels = {1:'Small', 2:'Medium', 3:'Large'};
const fontClasses = {1:'font-sm', 2:'font-md', 3:'font-lg'};
window.spFontSize = function(val) {
    const el = document.getElementById('sp-font-val');
    if (el) el.textContent = fontLabels[val] || 'Medium';
    document.body.classList.remove('font-sm','font-md','font-lg');
    document.body.classList.add(fontClasses[val] || 'font-md');
    savePref('fontSize', val);
};

// ── Layout ──
window.spLayout = function(val) {
    document.body.classList.remove('layout-compact','layout-standard');
    document.body.classList.add('layout-' + val);
    savePref('layout', val);
};

// ── Animations ──
window.spAnimations = function(enabled) {
    document.body.classList.toggle('no-animations', !enabled);
    const t = document.getElementById('sp-anim-toggle');
    const s = document.getElementById('sp-anim-sys');
    if (t) t.checked = enabled;
    if (s) s.checked = enabled;
    savePref('animations', enabled);
};

// ── Widget show/hide ──
window.spWidget = function(id, show) {
    const el = document.getElementById(id);
    if (el) el.style.display = show ? '' : 'none';
    savePref('widget_' + id, show);
};
window.spWidgetReqs = function(show) {
    // Hide the Request Monitoring card (first card after dash-cat-card in dashboard)
    const cards = document.querySelectorAll('#module-dashboard .card');
    cards.forEach(c => {
        if (c.querySelector && c.querySelector('h3') && (c.querySelector('h3').textContent||'').includes('Request Monitoring')) {
            c.style.display = show ? '' : 'none';
        }
    });
    savePref('widget_reqmon', show);
};
window.spWidgetClass = function(cls, show, tag) {
    // For alerts card - find by header text
    document.querySelectorAll('#module-dashboard .card').forEach(c => {
        const h = c.querySelector('h3');
        if (h && (h.textContent||'').includes('Stock Notifications')) {
            c.style.display = show ? '' : 'none';
        }
    });
    savePref('widget_' + tag, show);
};

// ── Auto-refresh ──
let _refreshTimer = null;
window.spAutoRefresh = function(seconds) {
    if (_refreshTimer) clearInterval(_refreshTimer);
    if (parseInt(seconds) > 0) {
        _refreshTimer = setInterval(() => {
            if (typeof loadDashboard === 'function') loadDashboard();
            if (typeof dpRefresh === 'function') dpRefresh();
        }, parseInt(seconds) * 1000);
    }
    savePref('refreshInterval', seconds);
};

// ── Rows per page (store for future use) ──
window.spRowsPerPage = function(val) { savePref('rowsPerPage', val); };

// ── Clear cache ──
window.spClearCache = function() {
    if (window._invCache) window._invCache = [];
    if (window._reqCacheDash) window._reqCacheDash = [];
    if (window.allRequestsCache) window.allRequestsCache = [];
    toast('Dashboard cache cleared!', 'success');
    spLogActivity('Cache cleared');
};

// ── Reset all ──
window.spResetAll = function() {
    idxConfirm({
        title: 'Reset Settings',
        icon: '<i class="fas fa-rotate-left"></i>',
        iconBg: 'rgba(217,119,6,.1)', iconColor: '#D97706',
        message: 'This will reset all appearance, dashboard, and system settings to their defaults.',
        okLabel: 'Reset to Defaults', okClass: 'btn-warning',
        onOk: () => {
            localStorage.removeItem(PREFS_KEY);
            prefs = {};
            document.body.classList.remove('theme-dark','theme-gray','theme-minimal','font-sm','font-md','font-lg','layout-compact','no-animations');
            document.documentElement.style.removeProperty('--orange');
            document.documentElement.style.removeProperty('--orange-light');
            document.querySelectorAll('.sp-theme-card').forEach(c => c.classList.remove('selected'));
            const defTheme = document.querySelector('[data-theme="default"]');
            if (defTheme) defTheme.classList.add('selected');
            document.querySelectorAll('.sp-mode-card').forEach(c => c.classList.remove('selected'));
            const defMode = document.querySelector('[data-mode="light"]');
            if (defMode) defMode.classList.add('selected');
            document.querySelectorAll('.sp-swatch').forEach(s => s.classList.remove('active'));
            const defSwatch = document.querySelector('[data-color="#F97316"]');
            if (defSwatch) defSwatch.classList.add('active');
            toast('Settings reset to defaults!', 'success');
        }
    });
}

// ── Save ──
window.spSaveSettings = function() {
    // Collect all toggle states
    ['sp-widget-analytics','sp-widget-cats','sp-widget-alerts','sp-widget-reqs',
     'notif-low','notif-out','notif-req','notif-approve','notif-sys','sp-auto-refresh'].forEach(id => {
        const el = document.getElementById(id);
        if (el) savePref('toggle_' + id, el.checked);
    });
    toast('Settings saved successfully!', 'success');
    spLogActivity('Settings saved');
    setTimeout(closeSettings, 800);
};

// ── Activity log ──
function spLogActivity(text) {
    const log = document.getElementById('sp-activity-log');
    if (!log) return;
    const now = new Date().toLocaleTimeString();
    const item = document.createElement('div');
    item.className = 'sp-activity-item';
    item.innerHTML = `<div class="sp-activity-dot" style="background:var(--orange)"></div>
        <div class="sp-activity-body">
            <div class="sp-activity-text">${text}</div>
            <div class="sp-activity-time">${now}</div>
        </div>`;
    log.insertBefore(item, log.firstChild);
    if (log.children.length > 8) log.removeChild(log.lastChild);
}

// ── Apply saved prefs on load ──
function applyPrefs() {
    const theme = getPref('theme', 'default');
    if (theme !== 'default') {
        document.body.classList.add('theme-' + theme);
        const tc = document.querySelector('[data-theme="' + theme + '"]');
        if (tc) { document.querySelectorAll('.sp-theme-card').forEach(c=>c.classList.remove('selected')); tc.classList.add('selected'); }
    }
    const accent = getPref('accent', null);
    if (accent) {
        document.documentElement.style.setProperty('--orange', accent);
        document.documentElement.style.setProperty('--orange-light', accent);
        document.querySelectorAll('.sp-swatch').forEach(s => s.classList.toggle('active', s.dataset.color === accent));
    }
    const fontSize = getPref('fontSize', 2);
    const fsEl = document.getElementById('sp-font-slider');
    if (fsEl) { fsEl.value = fontSize; spFontSize(fontSize); }
    const anim = getPref('animations', true);
    if (!anim) document.body.classList.add('no-animations');
    const animEl = document.getElementById('sp-anim-toggle');
    const animSys = document.getElementById('sp-anim-sys');
    if (animEl) animEl.checked = anim;
    if (animSys) animSys.checked = anim;
    const layout = getPref('layout', 'standard');
    document.body.classList.add('layout-' + layout);
    // Restore auto-refresh
    const ri = getPref('refreshInterval', 300);
    const riEl = document.getElementById('sp-refresh-interval');
    if (riEl) { riEl.value = ri; if (parseInt(ri) > 0) spAutoRefresh(ri); }
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', applyPrefs);
else applyPrefs();

// Close on Escape
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && document.getElementById('settings-panel').classList.contains('open')) closeSettings();
});

})();


// ===== CUSTOM CONFIRM DIALOG (index.php) =====
function idxConfirm({ title, icon, iconBg, iconColor, message, meta, okLabel, okClass, onOk }) {
    const overlay = document.getElementById('idx-confirm-overlay');
    document.getElementById('icc-title').textContent   = title || 'Confirm';
    document.getElementById('icc-message').innerHTML   = message || '';
    const metaEl = document.getElementById('icc-meta');
    if (meta) { metaEl.innerHTML = meta; metaEl.style.display = ''; }
    else metaEl.style.display = 'none';
    const iconWrap = document.getElementById('icc-icon-wrap');
    iconWrap.innerHTML    = icon    || '<i class="fas fa-question-circle"></i>';
    iconWrap.style.background = iconBg || 'rgba(28,90,166,.1)';
    iconWrap.style.color      = iconColor || 'var(--navy-500)';
    const okBtn = document.getElementById('icc-ok-btn');
    okBtn.textContent = okLabel || 'Confirm';
    okBtn.className   = 'btn ' + (okClass || 'btn-orange');
    overlay.classList.add('open');
    okBtn.onclick = () => { overlay.classList.remove('open'); if (typeof onOk==='function') onOk(); };
    document.getElementById('icc-cancel-btn').onclick = () => overlay.classList.remove('open');
}
document.getElementById('idx-confirm-overlay').addEventListener('click', function(e){
    if (e.target === this) this.classList.remove('open');
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.getElementById('idx-confirm-overlay').classList.remove('open');
});

function idxShowLoading(text, sub) {
    document.getElementById('ilo-text').textContent = text || 'Processing…';
    document.getElementById('ilo-sub').textContent  = sub  || 'Please wait';
    document.getElementById('idx-loading-overlay').classList.add('open');
}
function idxHideLoading() {
    document.getElementById('idx-loading-overlay').classList.remove('open');
}

</script>


<!-- ── Custom Confirm Dialog (index.php) ── -->
<div id="idx-confirm-overlay">
    <div id="idx-confirm-box">
        <div class="icc-header">
            <div class="icc-icon-wrap" id="icc-icon-wrap"></div>
            <div class="icc-title" id="icc-title">Confirm</div>
        </div>
        <div class="icc-body">
            <div id="icc-message"></div>
            <div class="icc-meta" id="icc-meta" style="display:none"></div>
        </div>
        <div class="icc-footer">
            <button class="btn btn-ghost" id="icc-cancel-btn">Cancel</button>
            <button class="btn" id="icc-ok-btn">Confirm</button>
        </div>
    </div>
</div>

<!-- ── Action Loading Overlay (index.php) ── -->
<div id="idx-loading-overlay">
    <div class="ilo-spinner"></div>
    <div class="ilo-text" id="ilo-text">Processing…</div>
    <div class="ilo-sub"  id="ilo-sub">Please wait</div>
</div>
<!-- Pending Requests Hover Tooltip -->
<div id="req-tooltip">
    <div class="rtt-header"><i class="fas fa-bell"></i> Pending Requests</div>
    <div class="rtt-list">
        <div style="padding:20px 16px;text-align:center;color:var(--gray-400);font-size:12px">
            <i class="fas fa-spinner fa-spin" style="font-size:18px;display:block;margin-bottom:8px"></i>Loading...
        </div>
    </div>
    <div class="rtt-footer">Loading...</div>
</div>


<!-- ===================================================================
     SETTINGS OVERLAY + PANEL
     =================================================================== -->
<div id="settings-overlay" onclick="closeSettings()"></div>

<div id="settings-panel">
    <div class="sp-header">
        <div class="sp-header-left">
            <div class="sp-header-ico"><i class="fas fa-gear"></i></div>
            <div>
                <div class="sp-header-title">System Settings</div>
                <div class="sp-header-sub">DPWH Inventory Management Platform</div>
            </div>
        </div>
        <button class="sp-close" onclick="closeSettings()"><i class="fas fa-times"></i></button>
    </div>

    <!-- Tabs -->
    <div class="sp-tabs">
        <button class="sp-tab active" onclick="spTab('appearance',this)"><i class="fas fa-palette"></i> Appearance</button>
        <button class="sp-tab" onclick="spTab('dashboard',this)"><i class="fas fa-tachometer-alt"></i> Dashboard</button>
        <button class="sp-tab" onclick="spTab('notifications',this)"><i class="fas fa-bell"></i> Notifications</button>
        <button class="sp-tab" onclick="spTab('system',this)"><i class="fas fa-sliders"></i> System</button>
        <button class="sp-tab" onclick="spTab('account',this)"><i class="fas fa-user"></i> Account</button>
    </div>

    <div class="sp-body">

        <!-- ── APPEARANCE TAB ── -->
        <div class="sp-pane active" id="sp-pane-appearance">

            <div class="sp-section">
                <div class="sp-section-title">Display Mode</div>
                <div class="sp-mode-grid">
                    <div class="sp-mode-card selected" data-mode="light" onclick="spMode('light',this)">
                        <div class="sp-mode-ico" style="color:#F5A623">☀️</div>
                        <div class="sp-mode-label">Light</div>
                    </div>
                    <div class="sp-mode-card" data-mode="dark" onclick="spMode('dark',this)">
                        <div class="sp-mode-ico">🌙</div>
                        <div class="sp-mode-label">Dark</div>
                    </div>
                    <div class="sp-mode-card" data-mode="system" onclick="spMode('system',this)">
                        <div class="sp-mode-ico">⚙️</div>
                        <div class="sp-mode-label">System</div>
                    </div>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Dashboard Theme</div>
                <div class="sp-theme-grid">
                    <div class="sp-theme-card selected" data-theme="default" onclick="spTheme('default',this)">
                        <div class="sp-theme-preview">
                            <div class="stp-sidebar" style="background:#0A2342"></div>
                            <div class="stp-main" style="background:#EEF2F8">
                                <div class="stp-bar" style="background:#1C5AA6;width:60%"></div>
                                <div class="stp-bar" style="background:#F97316;width:40%"></div>
                            </div>
                        </div>
                        <div class="sp-theme-label">DPWH Blue</div>
                        <div class="sp-theme-sub">Official brand theme</div>
                    </div>
                    <div class="sp-theme-card" data-theme="dark" onclick="spTheme('dark',this)">
                        <div class="sp-theme-preview">
                            <div class="stp-sidebar" style="background:#0F1923"></div>
                            <div class="stp-main" style="background:#1A2535">
                                <div class="stp-bar" style="background:#3B82F6;width:60%"></div>
                                <div class="stp-bar" style="background:#F59E0B;width:40%"></div>
                            </div>
                        </div>
                        <div class="sp-theme-label">Government Dark</div>
                        <div class="sp-theme-sub">Dark enterprise</div>
                    </div>
                    <div class="sp-theme-card" data-theme="gray" onclick="spTheme('gray',this)">
                        <div class="sp-theme-preview">
                            <div class="stp-sidebar" style="background:#374151"></div>
                            <div class="stp-main" style="background:#F0F2F5">
                                <div class="stp-bar" style="background:#4B5563;width:60%"></div>
                                <div class="stp-bar" style="background:#F97316;width:40%"></div>
                            </div>
                        </div>
                        <div class="sp-theme-label">Professional Gray</div>
                        <div class="sp-theme-sub">Neutral tone</div>
                    </div>
                    <div class="sp-theme-card" data-theme="minimal" onclick="spTheme('minimal',this)">
                        <div class="sp-theme-preview">
                            <div class="stp-sidebar" style="background:#0A2342"></div>
                            <div class="stp-main" style="background:#FFFFFF">
                                <div class="stp-bar" style="background:#E5E7EB;width:60%"></div>
                                <div class="stp-bar" style="background:#1C5AA6;width:40%"></div>
                            </div>
                        </div>
                        <div class="sp-theme-label">Minimal White</div>
                        <div class="sp-theme-sub">Clean &amp; light</div>
                    </div>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Accent Color</div>
                <div class="sp-color-row">
                    <div>
                        <div class="sp-toggle-name">Dashboard Accent</div>
                        <div class="sp-toggle-desc">Primary highlight color</div>
                    </div>
                    <div class="sp-color-swatches">
                        <div class="sp-swatch active" style="background:#F97316" data-color="#F97316" onclick="spAccent('#F97316',this)" title="DPWH Orange"></div>
                        <div class="sp-swatch" style="background:#1C5AA6" data-color="#1C5AA6" onclick="spAccent('#1C5AA6',this)" title="Navy Blue"></div>
                        <div class="sp-swatch" style="background:#16A34A" data-color="#16A34A" onclick="spAccent('#16A34A',this)" title="Green"></div>
                        <div class="sp-swatch" style="background:#DC2626" data-color="#DC2626" onclick="spAccent('#DC2626',this)" title="Red"></div>
                        <div class="sp-swatch" style="background:#7C3AED" data-color="#7C3AED" onclick="spAccent('#7C3AED',this)" title="Purple"></div>
                        <div class="sp-swatch" style="background:#0891B2" data-color="#0891B2" onclick="spAccent('#0891B2',this)" title="Teal"></div>
                    </div>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Typography &amp; Layout</div>
                <div class="sp-slider-row">
                    <div class="sp-slider-header">
                        <span class="sp-slider-name">Font Size</span>
                        <span class="sp-slider-val" id="sp-font-val">Medium</span>
                    </div>
                    <input type="range" class="sp-range" id="sp-font-slider" min="1" max="3" value="2" step="1" oninput="spFontSize(this.value)">
                </div>
                <div class="sp-select-row">
                    <div>
                        <div class="sp-toggle-name">Layout Density</div>
                        <div class="sp-toggle-desc">Content spacing</div>
                    </div>
                    <select onchange="spLayout(this.value)">
                        <option value="standard">Standard</option>
                        <option value="compact">Compact</option>
                    </select>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(139,92,246,.1);color:#7C3AED"><i class="fas fa-wand-magic-sparkles"></i></div>
                        <div>
                            <div class="sp-toggle-name">Enable Animations</div>
                            <div class="sp-toggle-desc">Cards, counters, transitions</div>
                        </div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-anim-toggle" checked onchange="spAnimations(this.checked)"><span class="sp-toggle-track"></span></label>
                </div>
            </div>
        </div>

        <!-- ── DASHBOARD TAB ── -->
        <div class="sp-pane" id="sp-pane-dashboard">
            <div class="sp-section">
                <div class="sp-section-title">Dashboard Widgets</div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(28,90,166,.1);color:var(--navy-500)"><i class="fas fa-chart-line"></i></div>
                        <div><div class="sp-toggle-name">Analytics Panel</div><div class="sp-toggle-desc">Trend charts &amp; insights</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-widget-analytics" checked onchange="spWidget('analytics-panel',this.checked)"><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(22,163,74,.1);color:var(--success)"><i class="fas fa-tags"></i></div>
                        <div><div class="sp-toggle-name">Category Overview</div><div class="sp-toggle-desc">Inventory categories grid</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-widget-cats" checked onchange="spWidget('dash-cat-card',this.checked)"><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(220,38,38,.1);color:var(--danger)"><i class="fas fa-triangle-exclamation"></i></div>
                        <div><div class="sp-toggle-name">Stock Alerts</div><div class="sp-toggle-desc">Low &amp; out-of-stock items</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-widget-alerts" checked onchange="spWidgetClass('card',this.checked,'alerts')"><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(245,166,35,.1);color:#F5A623"><i class="fas fa-clipboard-list"></i></div>
                        <div><div class="sp-toggle-name">Request Monitoring</div><div class="sp-toggle-desc">Section request analytics</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-widget-reqs" checked onchange="spWidgetReqs(this.checked)"><span class="sp-toggle-track"></span></label>
                </div>
            </div>
            <div class="sp-section">
                <div class="sp-section-title">Auto-Refresh</div>
                <div class="sp-select-row">
                    <div><div class="sp-toggle-name">Refresh Interval</div><div class="sp-toggle-desc">Auto reload dashboard data</div></div>
                    <select id="sp-refresh-interval" onchange="spAutoRefresh(this.value)">
                        <option value="0">Off</option>
                        <option value="60">1 minute</option>
                        <option value="300" selected>5 minutes</option>
                        <option value="600">10 minutes</option>
                        <option value="1800">30 minutes</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ── NOTIFICATIONS TAB ── -->
        <div class="sp-pane" id="sp-pane-notifications">
            <div class="sp-section">
                <div class="sp-section-title">Alert Preferences</div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(217,119,6,.1);color:var(--warning)"><i class="fas fa-triangle-exclamation"></i></div>
                        <div><div class="sp-toggle-name">Low Stock Alerts</div><div class="sp-toggle-desc">Notify when items drop below reorder level</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="notif-low" checked><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(220,38,38,.1);color:var(--danger)"><i class="fas fa-circle-xmark"></i></div>
                        <div><div class="sp-toggle-name">Out of Stock Alerts</div><div class="sp-toggle-desc">Notify when items reach zero</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="notif-out" checked><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(28,90,166,.1);color:var(--navy-500)"><i class="fas fa-clipboard-list"></i></div>
                        <div><div class="sp-toggle-name">New Request Notifications</div><div class="sp-toggle-desc">When a section submits a request</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="notif-req" checked><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(22,163,74,.1);color:var(--success)"><i class="fas fa-check-circle"></i></div>
                        <div><div class="sp-toggle-name">Approval Notifications</div><div class="sp-toggle-desc">When requests are approved or received</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="notif-approve" checked><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(139,92,246,.1);color:#7C3AED"><i class="fas fa-gear"></i></div>
                        <div><div class="sp-toggle-name">System Notifications</div><div class="sp-toggle-desc">Database &amp; system alerts</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="notif-sys"><span class="sp-toggle-track"></span></label>
                </div>
            </div>
        </div>

        <!-- ── SYSTEM TAB ── -->
        <div class="sp-pane" id="sp-pane-system">
            <div class="sp-section">
                <div class="sp-section-title">Table Display</div>
                <div class="sp-select-row">
                    <div><div class="sp-toggle-name">Rows Per Page</div><div class="sp-toggle-desc">Default table row count</div></div>
                    <select id="sp-rows-per-page" onchange="spRowsPerPage(this.value)">
                        <option value="10">10 rows</option>
                        <option value="25" selected>25 rows</option>
                        <option value="50">50 rows</option>
                        <option value="100">100 rows</option>
                    </select>
                </div>
                <div class="sp-select-row">
                    <div><div class="sp-toggle-name">Date Format</div><div class="sp-toggle-desc">How dates are displayed</div></div>
                    <select id="sp-date-format">
                        <option value="Y-m-d" selected>YYYY-MM-DD</option>
                        <option value="m/d/Y">MM/DD/YYYY</option>
                        <option value="d/m/Y">DD/MM/YYYY</option>
                        <option value="M j, Y">Month D, YYYY</option>
                    </select>
                </div>
            </div>
            <div class="sp-section">
                <div class="sp-section-title">Performance</div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(8,145,178,.1);color:#0891B2"><i class="fas fa-rotate"></i></div>
                        <div><div class="sp-toggle-name">Auto-Refresh Dashboard</div><div class="sp-toggle-desc">Periodically reload live data</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-auto-refresh" checked><span class="sp-toggle-track"></span></label>
                </div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(245,166,35,.1);color:#F5A623"><i class="fas fa-wand-magic-sparkles"></i></div>
                        <div><div class="sp-toggle-name">Smooth Animations</div><div class="sp-toggle-desc">CSS transitions &amp; effects</div></div>
                    </div>
                    <label class="sp-toggle"><input type="checkbox" id="sp-anim-sys" checked onchange="spAnimations(this.checked)"><span class="sp-toggle-track"></span></label>
                </div>
            </div>
            <div class="sp-section">
                <div class="sp-section-title">Data Management</div>
                <div class="sp-toggle-row" style="cursor:default">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(220,38,38,.1);color:var(--danger)"><i class="fas fa-trash-can"></i></div>
                        <div><div class="sp-toggle-name">Clear Cache</div><div class="sp-toggle-desc">Reset local dashboard data</div></div>
                    </div>
                    <button class="btn btn-ghost btn-sm" onclick="spClearCache()"><i class="fas fa-broom"></i> Clear</button>
                </div>
            </div>
        </div>

        <!-- ── ACCOUNT TAB ── -->
        <div class="sp-pane" id="sp-pane-account">
            <div class="sp-profile-card">
                <div class="sp-profile-avatar"><i class="fas fa-user-shield"></i></div>
                <div>
                    <div class="sp-profile-name"><?= $fullname ?></div>
                    <div class="sp-profile-role">System Administrator · DPWH NV 2nd DEO</div>
                    <div style="margin-top:6px">
                        <span style="font-size:10.5px;background:rgba(249,115,22,.2);color:#FB923C;padding:2px 9px;border-radius:10px;font-weight:700">ADMIN</span>
                        <span style="font-size:10.5px;color:rgba(255,255,255,.4);margin-left:8px"><?= $username ?></span>
                    </div>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Account Actions</div>
                <div class="sp-toggle-row" style="cursor:pointer" onclick="switchToModule('users');closeSettings()">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(28,90,166,.1);color:var(--navy-500)"><i class="fas fa-users"></i></div>
                        <div><div class="sp-toggle-name">Manage Users</div><div class="sp-toggle-desc">Add, edit or remove accounts</div></div>
                    </div>
                    <i class="fas fa-chevron-right" style="color:var(--gray-400);font-size:12px"></i>
                </div>
                <div class="sp-toggle-row" style="cursor:pointer" onclick="openResetPw(1);closeSettings()">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(217,119,6,.1);color:var(--warning)"><i class="fas fa-key"></i></div>
                        <div><div class="sp-toggle-name">Change Password</div><div class="sp-toggle-desc">Update administrator password</div></div>
                    </div>
                    <i class="fas fa-chevron-right" style="color:var(--gray-400);font-size:12px"></i>
                </div>
                <div class="sp-toggle-row" style="cursor:pointer" onclick="switchToModule('office-units');closeSettings()">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(22,163,74,.1);color:var(--success)"><i class="fas fa-building"></i></div>
                        <div><div class="sp-toggle-name">Office / Units</div><div class="sp-toggle-desc">Manage section accounts</div></div>
                    </div>
                    <i class="fas fa-chevron-right" style="color:var(--gray-400);font-size:12px"></i>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Recent Activity</div>
                <div class="sp-activity-list" id="sp-activity-log">
                    <div class="sp-activity-item">
                        <div class="sp-activity-dot" style="background:var(--success)"></div>
                        <div class="sp-activity-body">
                            <div class="sp-activity-text">Logged in successfully</div>
                            <div class="sp-activity-time">Just now</div>
                        </div>
                    </div>
                    <div class="sp-activity-item">
                        <div class="sp-activity-dot" style="background:var(--navy-500)"></div>
                        <div class="sp-activity-body">
                            <div class="sp-activity-text">Dashboard loaded</div>
                            <div class="sp-activity-time">Just now</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sp-section">
                <div class="sp-section-title">Danger Zone</div>
                <div class="sp-toggle-row">
                    <div class="sp-toggle-left">
                        <div class="sp-toggle-ico" style="background:rgba(220,38,38,.1);color:var(--danger)"><i class="fas fa-right-from-bracket"></i></div>
                        <div><div class="sp-toggle-name">Sign Out</div><div class="sp-toggle-desc">End your current session</div></div>
                    </div>
                    <button class="btn btn-danger btn-sm" onclick="window.location='logout.php'"><i class="fas fa-sign-out-alt"></i> Sign Out</button>
                </div>
            </div>
        </div>

    </div><!-- /sp-body -->

    <div class="sp-footer">
        <button class="btn btn-ghost btn-sm" onclick="spResetAll()"><i class="fas fa-rotate-left"></i> Reset Defaults</button>
        <button class="btn btn-orange btn-sm" onclick="spSaveSettings()"><i class="fas fa-floppy-disk"></i> Save Settings</button>
    </div>
</div>
<!-- /settings panel -->

</body>
</html>