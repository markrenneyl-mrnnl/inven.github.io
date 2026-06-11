<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_user') {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$fullname    = htmlspecialchars($_SESSION['fullname'] ?? '');
$userSection = htmlspecialchars($_SESSION['section'] ?? '');
$username    = htmlspecialchars($_SESSION['username']);
$userId      = (int)$_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DPWH Inventory — <?= $userSection ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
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
            width: 44px; height: 44px;
            background: linear-gradient(150deg, var(--navy-500), var(--navy-light));
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-size: 19px; color: #fff; flex-shrink: 0;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.18);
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
        .page-breadcrumb .page-icon, .page-icon-wrap {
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

        /* Print styles */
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

        /* ===== SECTION-SPECIFIC COMPONENTS (restyled) ===== */
        /* Tabs */
        .tab-btns { display: flex; gap: 8px; margin-bottom: 18px; background: var(--gray-100); padding: 5px; border-radius: 13px; border: 1px solid var(--gray-200); width: fit-content; }
        .tab-btn {
            padding: 9px 20px; border: none; background: transparent; border-radius: 9px;
            font-family: 'Inter', sans-serif; font-size: 13px; font-weight: 600; color: var(--gray-600);
            cursor: pointer; transition: all .2s var(--ease);
        }
        .tab-btn.active { background: linear-gradient(135deg, var(--orange), var(--orange-600)); color: #fff; box-shadow: 0 8px 18px -8px rgba(226,90,0,.55); }

        /* Item search inside request modal */
        .item-search-wrap { position: relative; margin-bottom: 8px; }
        .item-search-wrap .search-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--gray-400); font-size: 13px; pointer-events: none; }
        .item-search-input {
            width: 100%; padding: 11px 14px; border: 1.5px solid var(--gray-200); border-radius: 11px;
            font-family: 'Inter', sans-serif; font-size: 13px; color: var(--gray-800); background: var(--gray-100);
            transition: border-color .2s, box-shadow .25s, background .2s; box-sizing: border-box;
        }
        .item-search-input:focus { outline: none; border-color: var(--navy-500); box-shadow: 0 0 0 4px rgba(28,90,166,.1); background: #fff; }
        .item-search-count { font-size: 11px; color: var(--gray-400); margin-bottom: 7px; min-height: 16px; }

        /* Item checklist */
        .items-list { max-height: 300px; overflow-y: auto; overflow-x: hidden; border: 1.5px solid var(--gray-200); border-radius: 12px; }
        .item-row.hidden { display: none; }
        .item-row { display: grid; grid-template-columns: 20px 1fr auto auto; align-items: center; gap: 10px; padding: 11px 14px; border-bottom: 1px solid var(--gray-200); box-sizing: border-box; width: 100%; transition: background .15s; }
        .item-row:last-child { border-bottom: none; }
        .item-row:hover { background: var(--gray-100); }
        .item-check { width: 16px; height: 16px; accent-color: var(--orange); cursor: pointer; margin: 0; }
        .item-info { min-width: 0; }
        .item-name-text { font-size: 13px; font-weight: 600; color: var(--navy-mid); display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .item-meta { font-size: 11px; color: var(--gray-400); display: block; }
        .item-stock { font-size: 11px; white-space: nowrap; text-align: right; }
        .item-qty { width: 60px; padding: 6px; border: 1.5px solid var(--gray-200); border-radius: 8px; font-family: 'JetBrains Mono', monospace; font-size: 13px; text-align: center; display: none; }
        .item-qty:focus { outline: none; border-color: var(--navy-500); }

        /* Confirmation box */
        .confirm-box { background: #F0FBF4; border: 1.5px solid var(--success); border-radius: 14px; padding: 18px; margin: 14px 0; display: none; }
        .confirm-box h4 { font-size: 14px; color: var(--success); margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        #toast.info { background: linear-gradient(135deg, #1C5AA6, #13427C); }

        .req-detail-header { background: linear-gradient(135deg, var(--navy-mid), var(--navy-light)); color: #fff; border-radius: 14px; padding: 18px 20px; margin-bottom: 18px; }
        .req-detail-header .req-num { font-family: 'JetBrains Mono', monospace; font-size: 15px; font-weight: 700; }
        .req-detail-meta { font-size: 12px; opacity: .8; margin-top: 4px; }
        .btn-view { background: rgba(28,90,166,.1); color: var(--navy-500); border: 1px solid rgba(28,90,166,.2); }
        .btn-view:hover { background: var(--navy-500); color: #fff; }


        /* ── Custom Confirm Dialog ── */
        #custom-confirm-overlay {
            position: fixed; inset: 0; z-index: 9000;
            background: rgba(7,26,51,.55);
            backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; visibility: hidden;
            transition: opacity .22s ease, visibility .22s ease;
        }
        #custom-confirm-overlay.open { opacity: 1; visibility: visible; }
        #custom-confirm-box {
            background: #fff; border-radius: 20px;
            width: 100%; max-width: 420px; margin: 20px;
            box-shadow: 0 30px 80px -20px rgba(7,26,51,.5);
            animation: ccSlideIn .25s var(--ease) both;
            overflow: hidden;
        }
        @keyframes ccSlideIn {
            from { opacity:0; transform:scale(.93) translateY(-10px); }
            to   { opacity:1; transform:scale(1)  translateY(0); }
        }
        #custom-confirm-box .cc-header {
            padding: 20px 22px 0;
        }
        #custom-confirm-box .cc-icon-wrap {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; margin-bottom: 14px;
        }
        #custom-confirm-box .cc-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 17px; font-weight: 800;
            color: var(--navy-mid); margin-bottom: 8px;
        }
        #custom-confirm-box .cc-body {
            padding: 0 22px 18px;
            font-size: 13.5px; color: var(--gray-600); line-height: 1.6;
        }
        #custom-confirm-box .cc-meta {
            background: var(--gray-100); border: 1px solid var(--gray-200);
            border-radius: 10px; padding: 10px 14px;
            font-size: 12.5px; color: var(--navy-mid);
            font-weight: 600; margin-top: 10px;
        }
        #custom-confirm-box .cc-footer {
            padding: 14px 20px; border-top: 1px solid var(--gray-200);
            display: flex; justify-content: flex-end; gap: 10px;
            background: var(--gray-100);
        }

        /* ── Action Loading Overlay ── */
        #action-loading-overlay {
            position: fixed; inset: 0; z-index: 9500;
            background: rgba(7,26,51,.6);
            backdrop-filter: blur(6px);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 20px;
            opacity: 0; visibility: hidden;
            transition: opacity .2s ease, visibility .2s ease;
        }
        #action-loading-overlay.open { opacity: 1; visibility: visible; }
        .alo-spinner {
            width: 56px; height: 56px;
            border: 4px solid rgba(255,255,255,.2);
            border-top-color: var(--orange);
            border-radius: 50%;
            animation: aloSpin .8s linear infinite;
        }
        @keyframes aloSpin { to { transform: rotate(360deg); } }
        .alo-text {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px; font-weight: 700; color: #fff;
        }
        .alo-sub {
            font-size: 12px; color: rgba(255,255,255,.6); margin-top: -12px;
        }

        /* ── Button loading state ── */
        .btn.loading { pointer-events:none; opacity:.75; }
        .btn.loading::before {
            content:''; display:inline-block; width:12px; height:12px;
            border-radius:50%; border:2px solid rgba(255,255,255,.4);
            border-top-color:#fff; animation:btnSpin .7s linear infinite;
            margin-right:6px; vertical-align:middle;
        }
        @keyframes btnSpin { to{transform:rotate(360deg)} }

        /* ── Item row clickable + selected highlight ── */
        .item-row {
            cursor: pointer;
            transition: background .15s ease;
        }
        .item-row:hover { background: rgba(249,115,22,.05) !important; }
        .item-row.item-selected {
            background: rgba(249,115,22,.08) !important;
            border-left: 3px solid var(--orange);
        }
        .item-row.item-selected .item-name-text { color: var(--orange-600) !important; }

        /* ── Selected items live summary bar ── */
        .selected-summary-bar {
            display: flex; align-items: center; justify-content: space-between;
            background: linear-gradient(135deg, var(--navy-mid), var(--navy-light));
            color: #fff; border-radius: 12px; padding: 10px 16px;
            margin-top: 10px; font-size: 13px; font-weight: 600;
            opacity: 0; transform: translateY(6px);
            transition: opacity .25s ease, transform .25s ease;
        }
        .selected-summary-bar.visible { opacity: 1; transform: translateY(0); }
        .ssb-count {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 800; color: var(--orange-light);
        }

        /* ── Confirm box enhanced ── */
        .confirm-box {
            border-radius: 14px; animation: ccFadeIn .3s ease;
        }
        @keyframes ccFadeIn {
            from { opacity:0; transform:translateY(6px); }
            to   { opacity:1; transform:translateY(0); }
        }
    </style>
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-hard-hat"></i></div>
        <div class="brand-text">
            <h3>DPWH Inventory</h3>
            <p>NV 2nd District Engineering Office</p>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-avatar"><i class="fas fa-user"></i></div>
        <div>
            <div class="su-name"><?= $fullname ?></div>
            <div class="su-section"><?= $userSection ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Navigation</div>
        <div class="nav-item">
            <div class="nav-link active" data-module="dashboard">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="my-requests">
                <i class="fas fa-clipboard-list"></i> My Requests
            </div>
        </div>
        <div class="nav-item">
            <div class="nav-link" data-module="inventory">
                <i class="fas fa-boxes"></i> View Inventory
            </div>
        </div>
    </nav>

    <div class="sidebar-footer">
        <button class="logout-btn" onclick="window.location='logout.php'">
            <i class="fas fa-sign-out-alt"></i> Sign Out
        </button>
    </div>
</div>

<!-- MAIN -->
<div class="main">

    <!-- Topbar -->
    <div class="topbar">
        <div class="page-info">
            <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Menu"><i class="fas fa-bars"></i></button>
            <div class="page-icon-wrap"><i class="fas fa-tachometer-alt" id="page-icon-i"></i></div>
            <div>
                <h2 id="page-title">Dashboard</h2>
                <p id="page-sub">Section Portal</p>
            </div>
        </div>
        <div class="section-pill">
            <i class="fas fa-building"></i>
            <?= $userSection ?>
        </div>
    </div>

    <!-- DASHBOARD MODULE -->
    <div class="module active" id="module-dashboard">

        <!-- Approved alert banner (hidden by default, shown if any approved requests exist) -->
        <div id="approved-alert" style="display:none;background:linear-gradient(135deg,#065f46,#047857);color:white;border-radius:16px;padding:16px 22px;margin-bottom:20px;display:none;align-items:center;gap:16px;box-shadow:0 8px 24px rgba(6,95,70,.25)">
            <div style="font-size:28px"><i class="fas fa-box-open"></i></div>
            <div style="flex:1">
                <div style="font-weight:700;font-size:15px">Items Ready for Pick-up!</div>
                <div style="font-size:13px;opacity:.85" id="approved-alert-text">You have approved requests waiting to be received.</div>
            </div>
            <button class="btn" onclick="switchModule('my-requests')"
                style="background:white;color:#065f46;font-weight:700;white-space:nowrap">
                <i class="fas fa-arrow-right"></i> Go to My Requests
            </button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-clipboard-list"></i></div>
                <div><div class="stat-num" id="stat-total">—</div><div class="stat-label">Total Requests</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold"><i class="fas fa-clock"></i></div>
                <div><div class="stat-num" id="stat-pending">—</div><div class="stat-label">Pending</div></div>
            </div>
            <div class="stat-card" style="cursor:pointer" onclick="switchModule('my-requests')">
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                <div><div class="stat-num" id="stat-received">—</div><div class="stat-label">Received</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-boxes"></i></div>
                <div><div class="stat-num" id="stat-inv">—</div><div class="stat-label">Available Items</div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-info-circle"></i> Section Portal — <?= $userSection ?></h3>
                <button class="btn btn-orange" onclick="openReqModal()">
                    <i class="fas fa-plus"></i> New Request
                </button>
            </div>
            <p style="color:var(--gray-600);font-size:14px;line-height:1.8;">
                Welcome, <strong><?= $fullname ?></strong>. You are logged in as <strong><?= $userSection ?></strong>.
                Use this portal to submit supply requests, track their status, and view available inventory items.
            </p>
        </div>

        <!-- Approved / For Pickup -->
        <div class="card" id="dash-approved-card" style="display:none">
            <div class="card-header">
                <h3 style="color:#065f46"><i class="fas fa-box-open"></i> Approved — For Pick-up</h3>
                <span class="badge" id="dash-approved-count" style="background:#d1fae5;color:#065f46;font-size:13px"></span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Req #</th><th>Date</th><th>Items</th><th>Purpose</th><th></th></tr></thead>
                    <tbody id="dash-approved-body"></tbody>
                </table>
            </div>
        </div>

        <!-- Recent requests preview with search bar -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Recent Requests</h3>
                <button class="btn btn-ghost btn-sm" onclick="switchModule('my-requests')">View All</button>
            </div>
            <div class="flex-between" style="margin-bottom: 12px;">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" id="dashboardRecentSearch" placeholder="Search by Req #, Item name, or Status...">
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Req #</th><th>Date</th><th>Items</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="dash-req-body"></tbody>
                </table>
            </div>
        </div>

        <!-- Recently Received -->
        <div class="card" id="dash-received-card" style="display:none">
            <div class="card-header">
                <h3 style="color:#1e40af"><i class="fas fa-dolly"></i> Recently Received Items</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Req #</th><th>Date Received</th><th>Items</th><th>Details</th></tr></thead>
                    <tbody id="dash-received-body"></tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- MY REQUESTS MODULE -->
    <div class="module" id="module-my-requests">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> My Requests — <?= $userSection ?></h3>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button class="btn btn-ghost btn-sm" onclick="exportMyRequestsCSV()"><i class="fas fa-file-csv"></i> Export</button>
                    <button class="btn btn-ghost btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    <button class="btn btn-orange" onclick="openReqModal()"><i class="fas fa-plus"></i> New Request</button>
                </div>
            </div>
            <div class="tab-btns">
                <button class="tab-btn active" onclick="showTab('active',this)">Active</button>
                <button class="tab-btn"         onclick="showTab('history',this)">History</button>
            </div>
            <!-- Active Tab with Search and Status Filter -->
            <div id="tab-active">
                <div class="flex-between" style="margin-bottom: 16px;">
                    <div class="search-bar" style="flex: 1; max-width: 280px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="activeSearchInput" placeholder="Search by Req #, Item name, or Status...">
                    </div>
                    <select id="activeStatusFilter" class="filter-select">
                        <option value="all">All Statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Received">Received</option>
                        <option value="Rejected">Rejected</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Req #</th><th>Date</th><th>Items</th><th>Purpose</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody id="active-body"></tbody>
                    </table>
                </div>
            </div>
            <!-- History Tab with Search and Status Filter -->
            <div id="tab-history" style="display:none">
                <div class="flex-between" style="margin-bottom: 16px;">
                    <div class="search-bar" style="flex: 1; max-width: 280px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="historySearchInput" placeholder="Search by Req #, Item name, or Status...">
                    </div>
                    <select id="historyStatusFilter" class="filter-select">
                        <option value="all">All Statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Received">Received</option>
                        <option value="Rejected">Rejected</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Req #</th><th>Date</th><th>Items</th><th>Status</th><th>Completed</th><th>Actions</th></tr></thead>
                        <tbody id="history-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- INVENTORY VIEW MODULE with Search -->
    <div class="module" id="module-inventory">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-boxes"></i> Available Inventory</h3>
                <button class="btn btn-orange btn-sm" onclick="openReqModal()"><i class="fas fa-plus"></i> New Request</button>
            </div>
            <div class="flex-between" style="margin-bottom: 16px;">
                <div class="search-bar" style="flex: 1; max-width: 300px;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="inventorySearchInput" placeholder="Search by name, category, or status...">
                </div>
                <button class="btn btn-ghost btn-sm" onclick="document.getElementById('inventorySearchInput').value=''; filterInventory();">
                    <i class="fas fa-sync-alt"></i> Reset
                </button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Code</th><th>Item Name</th><th>Category</th><th>Unit</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody id="inv-body"></tbody>
                </table>
            </div>
        </div>
    </div>

</div><!-- /main -->

<!-- REQUEST MODAL -->
<div class="modal" id="reqModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-clipboard-plus" style="color:var(--orange)"></i> <span id="req-modal-title">New Supply Request</span></h3>
            <button class="modal-close" onclick="closeModal('reqModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="req-edit-id">
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Request #</label>
                    <input type="text" id="req-number" readonly style="background:var(--gray-100)">
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" id="req-date">
                </div>
                <div class="form-group">
                    <label>Requested By</label>
                    <input type="text" id="req-by" value="<?= $fullname ?>" readonly style="background:var(--gray-100)">
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" id="req-designation" placeholder="Your designation">
                </div>
            </div>
            <div class="form-group">
                <label>Purpose</label>
                <textarea id="req-purpose" rows="2" placeholder="Purpose of request..."></textarea>
            </div>
            <div class="form-group">
                <label>Select Items</label>
                <div class="item-search-wrap">
                   
                    <input type="text" class="item-search-input" id="item-search-input"
                        placeholder="Search items by name or category..."
                        oninput="filterItems(this.value)">
                </div>
                <div class="item-search-count" id="item-search-count"></div>
                <div class="items-list" id="items-list">
                    <div style="text-align:center;padding:20px;color:var(--gray-400)">
                        <i class="fas fa-spinner fa-spin"></i> Loading items...
                    </div>
                </div>
            </div>
            <p style="font-size:12px;color:var(--gray-400);margin-top:6px;">
                <i class="fas fa-info-circle"></i> Click an item or its checkbox to select. Enter quantity. Out-of-stock items are disabled.
            </p>
            <!-- Live selection summary bar -->
            <div class="selected-summary-bar" id="selected-summary-bar">
                <div><span class="ssb-count" id="ssb-count-num">0</span> <span id="ssb-label">items selected</span></div>
                <div style="font-size:12px;opacity:.8">Click Review &amp; Submit when ready</div>
            </div>

            <!-- Confirmation box -->
            <div class="confirm-box" id="confirm-box">
                <h4><i class="fas fa-check-circle"></i> Confirm Your Request</h4>
                <div id="confirm-summary"></div>
                <p style="margin-top:10px;font-size:13px;color:var(--gray-600)">
                    Total items: <strong id="confirm-total">0</strong>
                </p>
            </div>
        </div>
        <div class="modal-footer" id="modal-footer-main">
            <button class="btn btn-ghost" onclick="closeModal('reqModal')">Cancel</button>
            <button class="btn btn-orange" id="review-submit-btn" onclick="showConfirm()"><i class="fas fa-eye"></i> Review &amp; Submit</button>
        </div>
        <div class="modal-footer" id="modal-footer-confirm" style="display:none">
            <button class="btn btn-ghost" onclick="closeModal('reqModal')">Cancel</button>
            <button class="btn btn-ghost" onclick="addMoreItems()"><i class="fas fa-plus"></i> Add More Items</button>
            <button class="btn btn-orange" onclick="submitRequest()" id="submit-req-btn"><i class="fas fa-paper-plane"></i> Submit Request</button>
        </div>
    </div>
</div>

<!-- VIEW REQUEST DETAIL MODAL -->
<div class="modal" id="viewModal">
    <div class="modal-box" style="max-width:500px">
        <div class="modal-header">
            <h3><i class="fas fa-file-alt" style="color:var(--info)"></i> Request Details</h3>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="modal-body" id="view-modal-body"></div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('viewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast"><i class="fas fa-check-circle"></i><span id="toast-msg"></span></div>

<script>
const USER_SECTION = <?= json_encode($userSection) ?>;
const USER_FULLNAME = <?= json_encode($fullname) ?>;

const statusColors = {
    Pending:   '#fef3c7;color:#92400e',
    Approved:  '#d1fae5;color:#065f46',
    Received:  '#dbeafe;color:#1e40af',
    Rejected:  '#fee2e2;color:#b91c1c',
    Cancelled: '#f3f4f6;color:#6b7280',
    'Stand By':'#e0f2fe;color:#0369a1'
};

// ===== HTML ESCAPE HELPERS (prevents item names with quotes from breaking layout) =====
function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
function escAttr(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

// ===== NAV =====
const navLinks = document.querySelectorAll('.nav-link[data-module]');
navLinks.forEach(link => {
    link.addEventListener('click', () => {
        switchModule(link.dataset.module);
    });
});

function switchModule(mod) {
    navLinks.forEach(l => l.classList.remove('active'));
    document.querySelector(`.nav-link[data-module="${mod}"]`)?.classList.add('active');
    document.querySelectorAll('.module').forEach(m => m.classList.remove('active'));
    document.getElementById('module-' + mod).classList.add('active');
    const titles = { dashboard:'Dashboard', 'my-requests':'My Requests', inventory:'View Inventory' };
    const icons  = { dashboard:'tachometer-alt', 'my-requests':'clipboard-list', inventory:'boxes' };
    document.getElementById('page-title').textContent = titles[mod] || mod;
    document.getElementById('page-icon-i').className = 'fas fa-' + (icons[mod] || 'circle');
    if (mod === 'my-requests') { loadActiveRequests(); }
    if (mod === 'inventory')   { loadInventory(); }
    if (mod === 'dashboard')   { loadDashboard(); }
}

function toast(msg, type='success') {
    const t = document.getElementById('toast');
    t.className = 'show ' + type;
    document.getElementById('toast-msg').textContent = msg;
    setTimeout(() => t.className = '', 3200);
}
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// ===== DASHBOARD =====
let allDashboardRequests = []; // Store for filtering
async function loadDashboard() {
    try {
        const res = await fetch(`api/section_requests_api.php?action=get_by_section&section=${encodeURIComponent(USER_SECTION)}`);
        const data = await res.json();
        const active  = data.active  || [];
        const history = data.history || [];
        const all = [...active, ...history];
        allDashboardRequests = all; // Store for search

        // Stats
        document.getElementById('stat-total').textContent    = all.length;
        document.getElementById('stat-pending').textContent  = all.filter(r => r.status==='Pending').length;
        document.getElementById('stat-received').textContent = all.filter(r => r.status==='Received').length;

        const sc = {Pending:'#fef3c7;color:#92400e',Approved:'#d1fae5;color:#065f46',Received:'#dbeafe;color:#1e40af',Rejected:'#fee2e2;color:#b91c1c',Cancelled:'#f3f4f6;color:#6b7280'};

        // ── Approved / for pick-up banner & card ──
        const approved = active.filter(r => r.status === 'Approved');
        const alertEl  = document.getElementById('approved-alert');
        const approvedCard = document.getElementById('dash-approved-card');
        if (approved.length > 0) {
            alertEl.style.display = 'flex';
            document.getElementById('approved-alert-text').textContent =
                `You have ${approved.length} approved request${approved.length>1?'s':''} ready for pick-up. Please confirm receipt.`;
            approvedCard.style.display = '';
            document.getElementById('dash-approved-count').textContent = approved.length + ' request' + (approved.length>1?'s':'');
            document.getElementById('dash-approved-body').innerHTML = approved.map(r => {
                const items = JSON.parse(r.items_json||'[]');
                return `<tr style="background:#f0fdf4">
                    <td style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700">${r.req_number}</td>
                    <td>${r.req_date}</td>
                    <td>${items.length} item(s)</td>
                    <td style="font-size:12px;color:var(--gray-600)">${r.purpose||'—'}</td>
                    <td>
                        <button class="btn btn-info btn-sm" onclick="viewRequest(${r.id})"><i class="fas fa-eye"></i> View</button>
                        <button class="btn btn-sm" style="background:#065f46;color:white" onclick="confirmReceive(${r.id},'${r.req_number}')">
                            <i class="fas fa-check-double"></i> Confirm Receipt
                        </button>
                    </td>
                </tr>`;
            }).join('');
        } else {
            alertEl.style.display = 'none';
            approvedCard.style.display = 'none';
        }

        // ── Recent 5 requests ──
        filterDashboardRecent();

        // ── Recently Received (last 5) ──
        const received = history.filter(r => r.status === 'Received')
                                .sort((a,b) => new Date(b.received_at) - new Date(a.received_at))
                                .slice(0, 5);
        const receivedCard = document.getElementById('dash-received-card');
        if (received.length > 0) {
            receivedCard.style.display = '';
            document.getElementById('dash-received-body').innerHTML = received.map(r => {
                const items = JSON.parse(r.items_json||'[]');
                const dateStr = r.received_at ? r.received_at.slice(0,10) : '—';
                const itemSummary = items.slice(0,2).map(i=>i.item_name).join(', ') + (items.length>2?` +${items.length-2} more`:'');
                return `<tr>
                    <td style="font-family:'JetBrains Mono',monospace;font-size:12px">${r.req_number}</td>
                    <td style="font-size:13px">${dateStr}</td>
                    <td style="font-size:13px">${items.length} item(s)</td>
                    <td><span style="font-size:12px;color:var(--gray-600)">${itemSummary}</span></td>
                </tr>`;
            }).join('');
        } else {
            receivedCard.style.display = 'none';
        }

    } catch(e) { console.error(e); }

    try {
        const invRes = await fetch('api/inventory_api.php?action=list');
        const invData = await invRes.json();
        document.getElementById('stat-inv').textContent = (invData.data||[]).filter(i=>parseInt(i.quantity)>0).length;
    } catch(e) {}
}

function filterDashboardRecent() {
    const searchTerm = document.getElementById('dashboardRecentSearch')?.value.toLowerCase() || '';
    const recent = allDashboardRequests.slice(0, 10);
    const filtered = recent.filter(r => {
        if (!searchTerm) return true;
        const items = JSON.parse(r.items_json||'[]');
        const itemNames = items.map(i => i.item_name.toLowerCase()).join(' ');
        return r.req_number.toLowerCase().includes(searchTerm) ||
               itemNames.includes(searchTerm) ||
               r.status.toLowerCase().includes(searchTerm);
    });
    const tbody = document.getElementById('dash-req-body');
    const sc = {Pending:'#fef3c7;color:#92400e',Approved:'#d1fae5;color:#065f46',Received:'#dbeafe;color:#1e40af',Rejected:'#fee2e2;color:#b91c1c',Cancelled:'#f3f4f6;color:#6b7280'};
    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--gray-400)">No matching requests found.</td></tr>';
        return;
    }
    tbody.innerHTML = filtered.map(r => {
        const items = JSON.parse(r.items_json||'[]');
        const c = sc[r.status]||'#f3f4f6;color:#6b7280';
        const itemPreview = items.slice(0,2).map(i => `<span style="font-size:11px;background:var(--gray-100);border-radius:5px;padding:2px 6px;display:inline-block;margin:1px">${i.item_name}</span>`).join('') + (items.length > 2 ? `<span style="font-size:11px;color:var(--gray-400);margin-left:3px">+${items.length-2} more</span>` : '');
        return `<tr>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600">${r.req_number}</td>
            <td style="font-size:12px;color:var(--gray-600)">${r.req_date}</td>
            <td>${itemPreview}</td>
            <td><span class="badge" style="background:${c}">${r.status}</span></td>
            <td><button class="btn btn-view btn-sm" onclick="viewRequest(${r.id})"><i class="fas fa-eye"></i> View</button></td>
        </tr>`;
    }).join('');
}

// Add event listener for dashboard search
document.addEventListener('DOMContentLoaded', function() {
    const dashSearch = document.getElementById('dashboardRecentSearch');
    if (dashSearch) {
        dashSearch.addEventListener('input', filterDashboardRecent);
    }
});

// ===== REQUESTS =====
let allActiveRequests = [];
let allHistoryRequests = [];

async function loadActiveRequests() {
    const res = await fetch(`api/section_requests_api.php?action=get_by_section&section=${encodeURIComponent(USER_SECTION)}`);
    const data = await res.json();
    allActiveRequests = data.active || [];
    allHistoryRequests = data.history || [];
    renderActive();
    renderHistory();
}

function renderActive() {
    const searchTerm = document.getElementById('activeSearchInput')?.value.toLowerCase() || '';
    const statusFilter = document.getElementById('activeStatusFilter')?.value || 'all';
    let filtered = [...allActiveRequests];
    if (searchTerm) {
        filtered = filtered.filter(r => {
            const items = JSON.parse(r.items_json||'[]');
            const itemNames = items.map(i => i.item_name.toLowerCase()).join(' ');
            return r.req_number.toLowerCase().includes(searchTerm) ||
                   itemNames.includes(searchTerm) ||
                   r.status.toLowerCase().includes(searchTerm);
        });
    }
    if (statusFilter !== 'all') {
        filtered = filtered.filter(r => r.status === statusFilter);
    }
    const tbody = document.getElementById('active-body');
    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-clipboard"></i><p>No active requests match your criteria.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = filtered.map(r => {
        const items = JSON.parse(r.items_json||'[]');
        const c = statusColors[r.status]||'#f3f4f6;color:#6b7280';
        const itemPreview = items.slice(0,2).map(i => `<span style="font-size:11px;background:var(--gray-100);border-radius:5px;padding:2px 7px;display:inline-block;margin:1px">${i.item_name}</span>`).join('') + (items.length > 2 ? `<span style="font-size:11px;color:var(--gray-400);margin-left:3px">+${items.length-2} more</span>` : '');
        const actions = `
            <button class="btn btn-view btn-sm" onclick="viewRequest(${r.id})" title="View Details"><i class="fas fa-eye"></i> View</button>
            ${r.status==='Pending' ? `
                <button class="btn btn-ghost btn-sm" onclick="editRequest(${r.id})" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="cancelRequest(${r.id})" title="Cancel"><i class="fas fa-times"></i></button>
            ` : ''}
            ${r.status==='Approved' ? `
                <button class="btn btn-sm" style="background:#065f46;color:white;font-weight:700"
                    onclick="confirmReceive(${r.id},'${r.req_number}')">
                    <i class="fas fa-check-double"></i> Confirm Receipt
                </button>
            ` : ''}
        `;
        return `<tr ${r.status==='Approved'?'style="background:#f0fdf4"':''}>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600">${r.req_number}</td>
            <td style="font-size:12px;color:var(--gray-600)">${r.req_date}</td>
            <td>${itemPreview}</td>
            <td style="color:var(--gray-600);font-size:12px">${r.purpose||'—'}</td>
            <td><span class="badge" style="background:${c}">${r.status}</span></td>
            <td style="white-space:nowrap">${actions}</td>
        </tr>`;
    }).join('');
}

function renderHistory() {
    const searchTerm = document.getElementById('historySearchInput')?.value.toLowerCase() || '';
    const statusFilter = document.getElementById('historyStatusFilter')?.value || 'all';
    let filtered = [...allHistoryRequests];
    if (searchTerm) {
        filtered = filtered.filter(r => {
            const items = JSON.parse(r.items_json||'[]');
            const itemNames = items.map(i => i.item_name.toLowerCase()).join(' ');
            return r.req_number.toLowerCase().includes(searchTerm) ||
                   itemNames.includes(searchTerm) ||
                   r.status.toLowerCase().includes(searchTerm);
        });
    }
    if (statusFilter !== 'all') {
        filtered = filtered.filter(r => r.status === statusFilter);
    }
    const tbody = document.getElementById('history-body');
    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-history"></i><p>No history requests match your criteria.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = filtered.map(r => {
        const items = JSON.parse(r.items_json||'[]');
        const c = statusColors[r.status]||'#f3f4f6;color:#6b7280';
        const dateLabel = r.status === 'Received'
            ? (r.received_at ? r.received_at.slice(0,10) : '—')
            : r.status === 'Rejected'
                ? (r.approved_at ? r.approved_at.slice(0,10) : '—')
                : (r.created_at ? r.created_at.slice(0,10) : '—');
        const icon = r.status === 'Received'
            ? '<i class="fas fa-dolly" style="color:#1e40af"></i>'
            : r.status === 'Rejected'
                ? '<i class="fas fa-times-circle" style="color:#b91c1c"></i>'
                : '<i class="fas fa-ban" style="color:#6b7280"></i>';
        const itemPreview = items.slice(0,2).map(i => `<span style="font-size:11px;background:var(--gray-100);border-radius:5px;padding:2px 7px;display:inline-block;margin:1px">${i.item_name}</span>`).join('') + (items.length > 2 ? `<span style="font-size:11px;color:var(--gray-400);margin-left:3px">+${items.length-2} more</span>` : '');
        return `<tr>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600">${r.req_number}</td>
            <td style="font-size:12px;color:var(--gray-600)">${r.req_date}</td>
            <td>${itemPreview}</td>
            <td><span class="badge" style="background:${c}">${icon} ${r.status}</span></td>
            <td style="font-size:12px;color:var(--gray-600)">${dateLabel}</td>
            <td>
                <button class="btn btn-view btn-sm" onclick="viewRequest(${r.id})" title="View Details">
                    <i class="fas fa-eye"></i> View
                </button>
            </td>
        </tr>`;
    }).join('');
}

// Add event listeners for my-requests filters
function setupMyRequestsFilters() {
    const activeSearch = document.getElementById('activeSearchInput');
    const activeFilter = document.getElementById('activeStatusFilter');
    const historySearch = document.getElementById('historySearchInput');
    const historyFilter = document.getElementById('historyStatusFilter');
    if (activeSearch) activeSearch.addEventListener('input', renderActive);
    if (activeFilter) activeFilter.addEventListener('change', renderActive);
    if (historySearch) historySearch.addEventListener('input', renderHistory);
    if (historyFilter) historyFilter.addEventListener('change', renderHistory);
}

function showTab(tab, btn) {
    document.getElementById('tab-active').style.display  = tab==='active'  ? '' : 'none';
    document.getElementById('tab-history').style.display = tab==='history' ? '' : 'none';
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    // Re-render the visible tab to apply any pending filters
    if (tab === 'active') renderActive();
    else renderHistory();
}

async function cancelRequest(id) {
    customConfirm({
        title: 'Cancel Request',
        icon: '<i class="fas fa-times-circle"></i>',
        iconBg: 'rgba(220,38,38,.1)', iconColor: '#DC2626',
        message: 'Are you sure you want to cancel this request? This cannot be undone.',
        okLabel: 'Yes, Cancel', okClass: 'btn-danger',
        onOk: async () => {
            showLoading('Cancelling request…', 'Please wait');
            const res = await fetch('api/section_requests_api.php?action=cancel', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({id})
            });
            const d = await res.json();
            hideLoading();
            if (d.success) { toast('Request cancelled.'); loadActiveRequests(); loadDashboard(); }
            else toast(d.message||'Error','error');
        }
    });
}

async function confirmReceive(id, reqNum) {
    customConfirm({
        title: 'Confirm Receipt',
        icon: '<i class="fas fa-box-open"></i>',
        iconBg: 'rgba(22,163,74,.1)', iconColor: '#16A34A',
        message: 'This will mark the items as received and deduct them from inventory.',
        meta: `Request: <span style="font-family:'JetBrains Mono',monospace">${reqNum}</span>`,
        okLabel: '✓ Confirm Receipt', okClass: 'btn-success',
        onOk: async () => {
            showLoading('Confirming receipt…', 'Deducting items from inventory');
            const res = await fetch('api/section_requests_api.php?action=receive', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({id})
            });
            const d = await res.json();
            hideLoading();
            if (d.success) {
                toast('Items marked as received! Request moved to history.', 'success');
                loadActiveRequests();
                loadDashboard();
            } else {
                toast(d.message || 'Error confirming receipt.', 'error');
            }
        }
    });
}

async function viewRequest(id) {
    const res = await fetch(`api/section_requests_api.php?action=get_one&id=${id}`);
    const d = await res.json();
    if (!d.success) { toast('Could not load request.','error'); return; }
    const r = d.data;
    const items = JSON.parse(r.items_json||'[]');
    const sc = statusColors[r.status]||'#f3f4f6;color:#6b7280';

    const statusIconMap = {
        Pending:   '<i class="fas fa-clock"></i>',
        Approved:  '<i class="fas fa-check-circle"></i>',
        Received:  '<i class="fas fa-dolly"></i>',
        Rejected:  '<i class="fas fa-times-circle"></i>',
        Cancelled: '<i class="fas fa-ban"></i>'
    };

    document.getElementById('view-modal-body').innerHTML = `
        <!-- Request Header -->
        <div class="req-detail-header">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
                <div>
                    <div class="req-num">${r.req_number}</div>
                    <div class="req-detail-meta">
                        <i class="fas fa-calendar-alt"></i> ${r.req_date}
                        &nbsp;&bull;&nbsp;
                        <i class="fas fa-user"></i> ${r.requested_by}
                        ${r.designation ? `<span style="opacity:.6"> — ${r.designation}</span>` : ''}
                    </div>
                </div>
                <span class="badge" style="background:${sc};white-space:nowrap;font-size:12px">
                    ${statusIconMap[r.status]||''} ${r.status}
                </span>
            </div>
            ${r.purpose ? `<div style="margin-top:10px;padding:10px 12px;background:rgba(255,255,255,0.1);border-radius:9px;font-size:12px">
                <i class="fas fa-align-left" style="margin-right:6px;opacity:.7"></i><em>${r.purpose}</em>
            </div>` : ''}
        </div>

        <!-- Status-specific notices -->
        ${r.status === 'Approved' ? `
        <div style="margin-bottom:14px;padding:14px;background:#f0fdf4;border:2px solid #6ee7b7;border-radius:12px">
            <p style="font-size:13px;color:#065f46;font-weight:700;margin-bottom:10px">
                <i class="fas fa-box-open"></i> This request is approved and ready for pick-up.
            </p>
            <button class="btn" style="background:#065f46;color:white;font-weight:700;width:100%"
                onclick="closeModal('viewModal');confirmReceive(${r.id},'${r.req_number}')">
                <i class="fas fa-check-double"></i> Confirm Receipt of Items
            </button>
        </div>` : ''}

        ${r.status === 'Received' ? `
        <div style="margin-bottom:14px;padding:12px 16px;background:#dbeafe;border-radius:10px;font-size:13px;color:#1e40af;font-weight:600">
            <i class="fas fa-dolly"></i> Received on: ${r.received_at ? r.received_at.slice(0,10) : '—'}
        </div>` : ''}

        ${r.rejection_reason ? `
        <div style="margin-bottom:14px;padding:12px 16px;background:${r.status==='Stand By'?'#e0f2fe':'#fee2e2'};border-radius:10px;font-size:13px;color:${r.status==='Stand By'?'#0369a1':'#b91c1c'}">
            <i class="fas fa-${r.status==='Stand By'?'pause-circle':'times-circle'}"></i>
            <strong>${r.status==='Stand By'?'Admin note':'Rejection reason'}:</strong> ${r.rejection_reason}
        </div>` : ''}

        <!-- Items Table -->
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-600);margin-bottom:8px">
            <i class="fas fa-box"></i> Requested Items (${items.length})
        </div>
        <div style="border:1.5px solid var(--gray-200);border-radius:12px;overflow:hidden;margin-bottom:4px">
            <table class="req-items-table" style="margin:0;font-size:13px">
                <thead>
                    <tr>
                        <th style="width:32px;text-align:center">#</th>
                        <th>Item Name</th>
                        <th style="text-align:center">Unit</th>
                        <th style="text-align:center">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    ${items.map((i, idx) => `<tr>
                        <td style="text-align:center;color:var(--gray-400);font-size:11px">${idx+1}</td>
                        <td>
                            <strong>${i.item_name}</strong>
                            ${i.description ? `<div style="font-size:11px;color:var(--gray-400)">${i.description}</div>` : ''}
                        </td>
                        <td style="text-align:center;font-size:12px;color:var(--gray-600)">${i.unit||'—'}</td>
                        <td style="text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700;font-size:14px;color:var(--navy-mid)">${i.quantity}</td>
                    </tr>`).join('')}
                </tbody>
                <tfoot>
                    <tr style="background:var(--gray-100)">
                        <td colspan="3" style="text-align:right;font-size:12px;font-weight:700;color:var(--gray-600);padding:10px 13px">Total Qty:</td>
                        <td style="text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700;color:var(--orange);font-size:15px">${items.reduce((sum, i) => sum + (parseInt(i.quantity)||0), 0)}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;
    openModal('viewModal');
}

// ===== REQUEST FORM =====
let invItemsCache = [];
let selectedItems = [];

async function openReqModal(editId=null) {
    // Reset
    document.getElementById('req-edit-id').value = editId || '';
    document.getElementById('req-modal-title').textContent = editId ? 'Edit Request' : 'New Supply Request';
    document.getElementById('req-purpose').value = '';
    document.getElementById('req-designation').value = '';
    hideConfirm();

    // Reset search box
    const searchInput = document.getElementById('item-search-input');
    if (searchInput) { searchInput.value = ''; }
    const countEl = document.getElementById('item-search-count');
    if (countEl) { countEl.textContent = ''; }

    // Generate request number
    if (!editId) {
        const rand = Math.floor(Math.random()*900)+100;
        const today = new Date().toISOString().slice(0,10).replace(/-/g,'');
        document.getElementById('req-number').value = `REQ-${today}-${rand}`;
        document.getElementById('req-date').value = new Date().toISOString().slice(0,10);
    }

    // Load inventory
    document.getElementById('items-list').innerHTML = '<div style="text-align:center;padding:20px;color:var(--gray-400)"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    openModal('reqModal');

    const res = await fetch('api/inventory_api.php?action=list');
    const data = await res.json();
    invItemsCache = data.data || [];

    if (!invItemsCache.length) {
        document.getElementById('items-list').innerHTML = '<p style="text-align:center;padding:20px;color:var(--gray-400)">No inventory items available.</p>';
        return;
    }

    document.getElementById('items-list').innerHTML = invItemsCache.map(item => {
        const outOfStock = item.quantity == 0;
        const stockLabel = outOfStock
            ? `<span style="color:var(--danger)">Out of stock</span>`
            : item.quantity <= item.reorder_level
                ? `<span style="color:var(--warning)">Low (${item.quantity})</span>`
                : `<span style="color:var(--success)">In stock (${item.quantity})</span>`;
        const nameAttr = escAttr(item.item_name);
        const unitAttr = escAttr(item.unit||'');
        const nameText = escHtml(item.item_name);
        const catText  = escHtml(item.category||'');
        const disabledStyle = outOfStock ? 'opacity:0.45' : '';
        const disabledClick = outOfStock ? 'pointer-events:none' : '';
        return `<div class="item-row${outOfStock ? '' : ' item-clickable'}" id="row-${item.id}"
            style="${outOfStock ? 'opacity:.45;cursor:not-allowed' : 'cursor:pointer'}"
            onclick="${outOfStock ? '' : `toggleItemRow(${item.id})`}">
            <input type="checkbox" class="item-check"
                data-id="${item.id}" data-name="${nameAttr}"
                data-unit="${unitAttr}" data-max="${item.quantity}"
                ${outOfStock ? 'disabled' : ''}
                onclick="event.stopPropagation()"
                onchange="toggleQty(${item.id}, this.checked)">
            <div class="item-info">
                <span class="item-name-text">${nameText}</span>
                <span class="item-meta">${catText}</span>
            </div>
            <div class="item-stock">${stockLabel}</div>
            <input type="number" class="item-qty" id="qty-${item.id}"
                min="1" max="${item.quantity}" value="1" placeholder="Qty"
                onclick="event.stopPropagation()">
        </div>`;
    }).join('');

    // Update search count label
    const searchCountEl = document.getElementById('item-search-count');
    if (searchCountEl) searchCountEl.textContent = `${invItemsCache.length} item${invItemsCache.length !== 1 ? 's' : ''} available`;

    // If editing, pre-fill
    if (editId) {
        const r = await fetch(`api/section_requests_api.php?action=get_one&id=${editId}`);
        const rd = await r.json();
        if (rd.success) {
            const req = rd.data;
            document.getElementById('req-number').value = req.req_number;
            document.getElementById('req-date').value = req.req_date;
            document.getElementById('req-designation').value = req.designation||'';
            document.getElementById('req-purpose').value = req.purpose||'';
            const existingItems = JSON.parse(req.items_json||'[]');
            existingItems.forEach(ei => {
                const inv = invItemsCache.find(i => i.item_name === ei.item_name);
                if (inv) {
                    const chk = document.querySelector(`.item-check[data-id="${inv.id}"]`);
                    if (chk && !chk.disabled) {
                        chk.checked = true;
                        toggleQty(inv.id, true);
                        document.getElementById('qty-'+inv.id).value = ei.quantity;
                    }
                }
            });
        }
    }
}

async function editRequest(id) {
    await openReqModal(id);
}

// ── Toggle quantity input visibility ──
function toggleQty(itemId, checked) {
    const qtyInput = document.getElementById('qty-' + itemId);
    const row = document.getElementById('row-' + itemId);
    if (qtyInput) {
        qtyInput.style.display = checked ? 'block' : 'none';
        if (checked) { setTimeout(() => qtyInput.focus(), 50); }
    }
    if (row) {
        row.classList.toggle('item-selected', checked);
    }
    updateSelectedSummary();
}

// ── Clicking anywhere on a row toggles it ──
function toggleItemRow(itemId) {
    const chk = document.querySelector(`.item-check[data-id="${itemId}"]`);
    if (!chk || chk.disabled) return;
    chk.checked = !chk.checked;
    toggleQty(itemId, chk.checked);
}

// ── Live selected items count bar ──
function updateSelectedSummary() {
    const checked = document.querySelectorAll('.item-check:checked');
    const bar = document.getElementById('selected-summary-bar');
    if (!bar) return;
    if (checked.length > 0) {
        bar.classList.add('visible');
        document.getElementById('ssb-count-num').textContent = checked.length;
        document.getElementById('ssb-label').textContent = checked.length === 1 ? 'item selected' : 'items selected';
        // Also live-update confirm box if visible
        if (document.getElementById('confirm-box').style.display !== 'none') {
            refreshConfirmBox();
        }
    } else {
        bar.classList.remove('visible');
    }
}

function refreshConfirmBox() {
    const checks = document.querySelectorAll('.item-check:checked');
    if (!checks.length) { hideConfirm(); return; }
    let html = '<table style="width:100%;font-size:13px;border-collapse:collapse">';
    html += '<thead><tr><th style="text-align:left;padding:5px 8px;background:var(--gray-100)">Item</th><th style="padding:5px 8px;background:var(--gray-100)">Unit</th><th style="padding:5px 8px;background:var(--gray-100)">Qty</th></tr></thead><tbody>';
    let totalQty = 0;
    checks.forEach(chk => {
        const id  = chk.dataset.id;
        const qty = parseInt(document.getElementById('qty-'+id)?.value || 1);
        totalQty += qty;
        html += `<tr><td style="padding:5px 8px;font-weight:600">${chk.dataset.name}</td><td style="padding:5px 8px;text-align:center">${chk.dataset.unit}</td><td style="padding:5px 8px;text-align:center;font-family:'JetBrains Mono',monospace">${qty}</td></tr>`;
    });
    html += '</tbody></table>';
    document.getElementById('confirm-summary').innerHTML = html;
    document.getElementById('confirm-total').textContent = totalQty;
}

function filterItems(query) {
    const q = query.toLowerCase().trim();
    const rows = document.querySelectorAll('#items-list .item-row');
    let visible = 0;
    rows.forEach(row => {
        const name = (row.querySelector('.item-name-text')?.textContent || '').toLowerCase();
        const cat  = (row.querySelector('.item-meta')?.textContent || '').toLowerCase();
        const match = !q || name.includes(q) || cat.includes(q);
        row.classList.toggle('hidden', !match);
        if (match) visible++;
    });
    const countEl = document.getElementById('item-search-count');
    if (countEl) {
        countEl.textContent = q
            ? `${visible} item${visible !== 1 ? 's' : ''} found`
            : (rows.length ? `${rows.length} items available` : '');
    }
}

function showConfirm() {
    selectedItems = [];
    const checks = document.querySelectorAll('.item-check:checked');
    let valid = true;
    checks.forEach(chk => {
        const id  = chk.dataset.id;
        const qty = parseInt(document.getElementById('qty-'+id)?.value || 0);
        const max = parseInt(chk.dataset.max);
        if (qty <= 0) { toast(`Enter a valid quantity for "${chk.dataset.name}"`, 'error'); valid = false; return; }
        if (qty > max) { toast(`"${chk.dataset.name}": only ${max} in stock`, 'error'); valid = false; return; }
        selectedItems.push({ item_name: chk.dataset.name, unit: chk.dataset.unit, quantity: qty, max });
    });
    if (!valid) return;
    if (!selectedItems.length) { toast('Please select at least one item.','error'); return; }

    refreshConfirmBox();
    document.getElementById('confirm-box').style.display = 'block';
    document.getElementById('modal-footer-main').style.display = 'none';
    document.getElementById('modal-footer-confirm').style.display = 'flex';
    // Scroll confirm box into view
    setTimeout(() => document.getElementById('confirm-box').scrollIntoView({behavior:'smooth',block:'nearest'}), 50);
}

function hideConfirm() {
    document.getElementById('confirm-box').style.display = 'none';
    document.getElementById('modal-footer-main').style.display = 'flex';
    document.getElementById('modal-footer-confirm').style.display = 'none';
}

// ── Add More Items: hide confirm, show item list again ──
function addMoreItems() {
    document.getElementById('confirm-box').style.display = 'none';
    document.getElementById('modal-footer-main').style.display = 'flex';
    document.getElementById('modal-footer-confirm').style.display = 'none';
    // Scroll back to items list
    setTimeout(() => document.getElementById('items-list').scrollIntoView({behavior:'smooth',block:'start'}), 50);
    toast('Add more items and click Review & Submit again.', 'info');
}

async function submitRequest() {
    // Re-collect from current checked state
    selectedItems = [];
    let valid = true;
    document.querySelectorAll('.item-check:checked').forEach(chk => {
        const id  = chk.dataset.id;
        const qty = parseInt(document.getElementById('qty-'+id)?.value || 0);
        const max = parseInt(chk.dataset.max);
        if (qty <= 0 || qty > max) { valid = false; return; }
        selectedItems.push({ item_name: chk.dataset.name, unit: chk.dataset.unit, quantity: qty, max });
    });
    if (!valid || !selectedItems.length) { toast('Please check your quantities.','error'); return; }

    const editId  = document.getElementById('req-edit-id').value;
    const purpose = document.getElementById('req-purpose').value.trim();
    const desig   = document.getElementById('req-designation').value.trim();

    const payload = {
        id: editId || undefined,
        section: USER_SECTION,
        req_number: document.getElementById('req-number').value,
        req_date: document.getElementById('req-date').value,
        requested_by: USER_FULLNAME,
        designation: desig,
        purpose: purpose,
        items: selectedItems.map(i => ({ item_name: i.item_name, unit: i.unit, quantity: i.quantity }))
    };

    // Disable button, show loading
    const btn = document.getElementById('submit-req-btn');
    if (btn) { btn.disabled = true; btn.classList.add('loading'); }
    showLoading(editId ? 'Updating request…' : 'Submitting request…', 'Saving your request');

    const action = editId ? 'update' : 'add';
    const res = await fetch(`api/section_requests_api.php?action=${action}`, {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify(payload)
    });
    const d = await res.json();

    hideLoading();
    if (btn) { btn.disabled = false; btn.classList.remove('loading'); }

    if (d.success) {
        toast(editId ? 'Request updated!' : 'Request submitted successfully!', 'success');
        closeModal('reqModal');
        loadDashboard();
        loadActiveRequests();
    } else {
        toast(d.message || 'Error submitting request.','error');
    }
}

// ===== INVENTORY VIEW with search =====
let allInventoryItems = [];
async function loadInventory() {
    const res = await fetch('api/inventory_api.php?action=list');
    const data = await res.json();
    allInventoryItems = data.data || [];
    filterInventory();
}

/* filterInventory is defined in the enhanced block below */

// Setup event listeners after DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    setupMyRequestsFilters();
    const inventorySearch = document.getElementById('inventorySearchInput');
    if (inventorySearch) {
        inventorySearch.addEventListener('input', filterInventory);
    }
});

// ===== Sidebar (mobile) =====
function toggleSidebar(){
    document.querySelector('.sidebar').classList.toggle('open');
    document.getElementById('sidebarBackdrop').classList.toggle('show');
}

// ===== Enhanced inventory view: low-stock highlight + quick request =====
// (overrides the original filterInventory with a richer renderer; same IDs/data)
function filterInventory() {
    const searchTerm = document.getElementById('inventorySearchInput')?.value.toLowerCase() || '';
    const filtered = allInventoryItems.filter(item => {
        if (!searchTerm) return true;
        const statusText = item.quantity == 0 ? 'out of stock' :
                           (item.quantity <= item.reorder_level ? 'low stock' : 'in stock');
        return item.item_name.toLowerCase().includes(searchTerm) ||
               (item.category || '').toLowerCase().includes(searchTerm) ||
               statusText.includes(searchTerm);
    });
    const tbody = document.getElementById('inv-body');
    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-boxes"></i><p>No inventory items match your search.</p></div></td></tr>';
        return;
    }
    tbody.innerHTML = filtered.map(i => {
        const q = parseInt(i.quantity)||0, r = parseInt(i.reorder_level)||0;
        const out = q===0, low = !out && q<=r;
        const status = out
            ? '<span class="badge" style="background:#fee2e2;color:#b91c1c">Out of Stock</span>'
            : low
                ? '<span class="badge" style="background:#fef3c7;color:#92400e">Low Stock</span>'
                : '<span class="badge" style="background:#d1fae5;color:#065f46">In Stock</span>';
        const reqBtn = out
            ? '<span style="font-size:11px;color:var(--gray-400)">Unavailable</span>'
            : `<button class="btn btn-orange btn-sm" onclick="quickRequest(${escAttr(JSON.stringify(i.item_name))})"><i class="fas fa-plus"></i> Request</button>`;
        const rowBg = out ? 'style="background:#fff5f5"' : (low ? 'style="background:#fffbeb"' : '');
        return `<tr ${rowBg}>
            <td style="font-family:'JetBrains Mono',monospace;font-size:12px">${escHtml(i.item_code)||'—'}</td>
            <td><strong>${escHtml(i.item_name)}</strong></td>
            <td>${escHtml(i.category)||'—'}</td>
            <td>${escHtml(i.unit)||'—'}</td>
            <td style="font-family:'JetBrains Mono',monospace;text-align:center">${q}</td>
            <td>${status}</td>
            <td>${reqBtn}</td>
        </tr>`;
    }).join('');
}

// Quick request: open the request modal, then pre-check the chosen item once items render
async function quickRequest(itemName){
    await openReqModal();
    let tries = 0;
    const timer = setInterval(()=>{
        tries++;
        const checks = document.querySelectorAll('#items-list .item-check');
        if (checks.length){
            clearInterval(timer);
            let matched = false;
            checks.forEach(cb=>{
                if (!cb.disabled && (cb.dataset.name||'').trim() === String(itemName).trim()){
                    cb.checked = true;
                    toggleQty(cb.dataset.id, true);
                    const row = document.getElementById('row-'+cb.dataset.id);
                    if (row){ row.scrollIntoView({behavior:'smooth',block:'center'}); row.style.background = '#fff3e8'; }
                    matched = true;
                }
            });
            if (matched) toast('Item added to your request — set the quantity and submit.','info');
        }
        if (tries > 25) clearInterval(timer);
    }, 120);
}

// ===== Export my request history to CSV =====
function downloadCSV(filename, rows){
    const csv=rows.map(r=>r.map(c=>{
        const s=String(c==null?'':c).replace(/"/g,'""');
        return /[",\\n]/.test(s)?`"${s}"`:s;
    }).join(',')).join('\\n');
    const blob=new Blob(['\\ufeff'+csv],{type:'text/csv;charset=utf-8;'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a'); a.href=url; a.download=filename; a.click();
    URL.revokeObjectURL(url);
}
function exportMyRequestsCSV(){
    const all=[...(allActiveRequests||[]),...(allHistoryRequests||[])];
    if(!all.length){ toast('No requests to export.','error'); return; }
    const rows=[['Req #','Date','Status','Items','Total Qty','Purpose']];
    all.forEach(r=>{
        let items=[]; try{items=JSON.parse(r.items_json||'[]');}catch(e){}
        const names=items.map(i=>`${i.item_name} (${i.quantity})`).join('; ');
        const tot=items.reduce((s,i)=>s+(parseInt(i.quantity)||0),0);
        rows.push([r.req_number,r.req_date,r.status,names,tot,r.purpose]);
    });
    downloadCSV('My_Requests_'+new Date().toISOString().slice(0,10)+'.csv',rows);
    toast('Your requests were exported.');
}

// ===== CUSTOM CONFIRM DIALOG =====
let _ccResolve = null;
function customConfirm({ title, icon, iconBg, iconColor, message, meta, okLabel, okClass, onOk }) {
    const overlay = document.getElementById('custom-confirm-overlay');
    document.getElementById('cc-title').textContent = title || 'Confirm';
    document.getElementById('cc-message').innerHTML = message || '';
    const metaEl = document.getElementById('cc-meta');
    if (meta) { metaEl.innerHTML = meta; metaEl.style.display = ''; }
    else metaEl.style.display = 'none';
    const iconWrap = document.getElementById('cc-icon-wrap');
    iconWrap.innerHTML = icon || '<i class="fas fa-question-circle"></i>';
    iconWrap.style.background = iconBg || 'rgba(28,90,166,.1)';
    iconWrap.style.color      = iconColor || 'var(--navy-500)';
    const okBtn = document.getElementById('cc-ok-btn');
    okBtn.textContent = okLabel || 'Confirm';
    okBtn.className = 'btn ' + (okClass || 'btn-orange');
    overlay.classList.add('open');
    // Wire buttons
    okBtn.onclick = () => {
        overlay.classList.remove('open');
        if (typeof onOk === 'function') onOk();
    };
    document.getElementById('cc-cancel-btn').onclick = () => {
        overlay.classList.remove('open');
    };
}
// Close on backdrop click
document.getElementById('custom-confirm-overlay').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
});

// ===== LOADING OVERLAY =====
function showLoading(text, sub) {
    document.getElementById('alo-text').textContent = text || 'Processing…';
    document.getElementById('alo-sub').textContent  = sub  || 'Please wait';
    document.getElementById('action-loading-overlay').classList.add('open');
}
function hideLoading() {
    document.getElementById('action-loading-overlay').classList.remove('open');
}

// ===== Init =====
loadDashboard();
loadActiveRequests(); // Pre-load requests so history is ready when user navigates
</script>'''


<!-- ── Custom Confirm Dialog ── -->
<div id="custom-confirm-overlay">
    <div id="custom-confirm-box">
        <div class="cc-header">
            <div class="cc-icon-wrap" id="cc-icon-wrap"></div>
            <div class="cc-title" id="cc-title">Confirm Action</div>
        </div>
        <div class="cc-body">
            <div id="cc-message"></div>
            <div class="cc-meta" id="cc-meta" style="display:none"></div>
        </div>
        <div class="cc-footer">
            <button class="btn btn-ghost" id="cc-cancel-btn">Cancel</button>
            <button class="btn" id="cc-ok-btn">Confirm</button>
        </div>
    </div>
</div>

<!-- ── Action Loading Overlay ── -->
<div id="action-loading-overlay">
    <div class="alo-spinner"></div>
    <div class="alo-text" id="alo-text">Processing…</div>
    <div class="alo-sub" id="alo-sub">Please wait</div>
</div>
</body>
</html>