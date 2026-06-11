<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please select a user account and enter your password.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role, section, fullname FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['section']  = $user['section'];
            $_SESSION['fullname'] = $user['fullname'];
            if ($user['role'] === 'admin') {
                header('Location: index.php');
            } else {
                header('Location: section.php');
            }
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}

$users_query = $conn->query("SELECT username, fullname, role, section FROM users ORDER BY role DESC, fullname ASC");
$all_users = [];
while ($u = $users_query->fetch_assoc()) {
    $all_users[] = $u;
}
$admin_users   = array_filter($all_users, fn($u) => $u['role'] === 'admin');
$section_users = array_filter($all_users, fn($u) => $u['role'] === 'section_user');

// Fetch admin fullname and position for the "Contact Administrator" modal
$admin_info_res = $conn->query("SELECT u.fullname, u.position FROM users u WHERE u.role='admin' LIMIT 1");
$admin_info = $admin_info_res ? $admin_info_res->fetch_assoc() : null;
$admin_display_name = htmlspecialchars($admin_info['fullname'] ?? 'System Administrator');
$admin_display_pos  = htmlspecialchars($admin_info['position']  ?? 'Administrator');

// Fetch supply officer info from app_settings
$sup_name = ''; $sup_pos = '';
$supRes = $conn->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('supply_officer_name','supply_officer_position')");
if ($supRes) {
    while ($sr = $supRes->fetch_assoc()) {
        if ($sr['setting_key'] === 'supply_officer_name')     $sup_name = htmlspecialchars($sr['setting_value'] ?? '');
        if ($sr['setting_key'] === 'supply_officer_position') $sup_pos  = htmlspecialchars($sr['setting_value'] ?? '');
    }
}
$contact_name = $sup_name ?: $admin_display_name;
$contact_pos  = $sup_pos  ?: $admin_display_pos;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0A2342">
<title>DPWH Inventory Management Platform — Secure Sign In</title>

<!-- Fonts: Plus Jakarta Sans (display) + Inter (body/UI) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
/* ============================================================
   DPWH INVENTORY MANAGEMENT PLATFORM — LOGIN
   Design system: refined institutional minimalism
   Palette: deep navy / pure white / restrained orange accent
   ============================================================ */
:root{
    /* Brand — deep blue */
    --navy-900:#071A33;
    --navy-800:#0A2342;
    --navy-700:#0E3360;
    --navy-600:#13427C;
    --navy-500:#1C5AA6;
    --navy-300:#5B8BC9;

    /* Accent — orange (used sparingly) */
    --orange-600:#E25A00;
    --orange-500:#F97316;
    --orange-400:#FB923C;

    /* Neutrals */
    --white:#FFFFFF;
    --paper:#F7F9FC;
    --ink-900:#0B1B33;
    --ink-700:#33425C;
    --ink-500:#5A6A85;
    --ink-400:#8593AB;
    --line-200:#E3E9F2;
    --line-100:#EEF2F8;

    /* Semantic */
    --success:#16A34A;
    --warning:#D97706;
    --danger:#DC2626;

    --radius-card:24px;
    --radius-field:12px;
    --shadow-card:0 32px 80px -24px rgba(7,26,51,.55), 0 8px 24px -12px rgba(7,26,51,.35);
    --ease:cubic-bezier(.16,.84,.44,1);
}

*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
html{-webkit-text-size-adjust:100%;}

body{
    font-family:'Inter',system-ui,sans-serif;
    background:var(--navy-800);
    color:var(--ink-700);
    min-height:100vh;
    display:flex;
    flex-direction:column;
    overflow-x:hidden;
    -webkit-font-smoothing:antialiased;
    text-rendering:optimizeLegibility;
}

/* ── Reduced motion ── */
@media (prefers-reduced-motion: reduce){
    *,*::before,*::after{
        animation-duration:.001ms !important;
        animation-iteration-count:1 !important;
        transition-duration:.001ms !important;
    }
}

/* ============================================================
   SPLASH SCREEN
   ============================================================ */
#splash {
    position: fixed; inset: 0; z-index: 9999;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    overflow: hidden;
    /* Deep navy radial base */
    background:
        radial-gradient(ellipse 80% 60% at 50% 0%,   var(--navy-600) 0%, transparent 60%),
        radial-gradient(ellipse 60% 80% at 100% 100%, rgba(28,90,166,.35) 0%, transparent 60%),
        radial-gradient(ellipse 50% 70% at 0% 80%,   rgba(249,115,22,.08) 0%, transparent 55%),
        linear-gradient(170deg, var(--navy-800) 0%, var(--navy-900) 100%);
    /* Fade-out transition */
    transition: opacity .7s cubic-bezier(.4,0,.2,1), visibility .7s cubic-bezier(.4,0,.2,1);
}
#splash.hidden { opacity: 0; visibility: hidden; pointer-events: none; }

/* ── Subtle grid texture ── */
#splash::before {
    content: '';
    position: absolute; inset: 0; pointer-events: none;
    background-image:
        linear-gradient(rgba(255,255,255,.018) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,.018) 1px, transparent 1px);
    background-size: 52px 52px;
    mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, #000 20%, transparent 80%);
    -webkit-mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, #000 20%, transparent 80%);
}

/* ── Ambient glow blobs ── */
.sp-glow {
    position: absolute; border-radius: 50%;
    pointer-events: none; filter: blur(70px);
    animation: spGlowPulse 5s ease-in-out infinite alternate;
}
.sp-glow-a {
    width: 480px; height: 480px;
    top: -160px; left: 50%; transform: translateX(-50%);
    background: radial-gradient(circle, rgba(28,90,166,.22) 0%, transparent 70%);
    animation-delay: 0s;
}
.sp-glow-b {
    width: 360px; height: 360px;
    bottom: -100px; right: -80px;
    background: radial-gradient(circle, rgba(249,115,22,.12) 0%, transparent 70%);
    animation-delay: 2s;
}
.sp-glow-c {
    width: 280px; height: 280px;
    bottom: -60px; left: -60px;
    background: radial-gradient(circle, rgba(28,90,166,.15) 0%, transparent 70%);
    animation-delay: 1s;
}
@keyframes spGlowPulse {
    from { opacity: .6; transform: scale(1) translateX(var(--tx, 0)); }
    to   { opacity: 1;  transform: scale(1.12) translateX(var(--tx, 0)); }
}

/* ── Logo container ── */
.sp-logo-wrap {
    position: relative; z-index: 2;
    display: flex; align-items: center; justify-content: center;
    /* Phase 1: fade + scale in */
    animation: spLogoIn .9s cubic-bezier(.16,.84,.44,1) .2s both;
}
@keyframes spLogoIn {
    from { opacity: 0; transform: scale(.78); }
    to   { opacity: 1; transform: scale(1); }
}

/* ── Outer slow ring ── */
.sp-ring-outer {
    position: absolute;
    width: 200px; height: 200px;
    border-radius: 50%;
    border: 1.5px solid rgba(255,255,255,.07);
    border-top-color: rgba(249,115,22,.45);
    border-right-color: rgba(249,115,22,.18);
    animation: spRingSpin 3.6s linear infinite;
}
/* ── Inner faster ring ── */
.sp-ring-inner {
    position: absolute;
    width: 160px; height: 160px;
    border-radius: 50%;
    border: 1.5px solid rgba(255,255,255,.05);
    border-bottom-color: rgba(28,90,166,.7);
    border-left-color: rgba(28,90,166,.3);
    animation: spRingSpin 2.2s linear infinite reverse;
}
/* ── Innermost accent ring ── */
.sp-ring-accent {
    position: absolute;
    width: 124px; height: 124px;
    border-radius: 50%;
    border: 1px solid transparent;
    border-top-color: rgba(249,115,22,.6);
    animation: spRingSpin 1.6s linear infinite;
}
@keyframes spRingSpin { to { transform: rotate(360deg); } }

/* ── Glow halo behind logo ── */
.sp-halo {
    position: absolute;
    width: 110px; height: 110px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(249,115,22,.14) 0%, rgba(28,90,166,.10) 50%, transparent 75%);
    filter: blur(10px);
    animation: spHaloPulse 2.8s ease-in-out infinite alternate;
}
@keyframes spHaloPulse {
    from { transform: scale(.92); opacity: .7; }
    to   { transform: scale(1.12); opacity: 1; }
}

/* ── Logo image ── */
.sp-logo-img {
    position: relative; z-index: 3;
    width: 92px; height: 92px;
    object-fit: contain; object-position: center;
    /* Float up-down */
    animation: spFloat 3.4s ease-in-out infinite;
    /* Soft drop shadow */
    filter: drop-shadow(0 10px 28px rgba(7,26,51,.55))
            drop-shadow(0 0 18px rgba(249,115,22,.22));
}
@keyframes spFloat {
    0%, 100% { transform: translateY(0px); }
    50%       { transform: translateY(-8px); }
}

/* ── Corner dots ── */
.sp-corner {
    position: absolute;
    width: 6px; height: 6px;
    border-radius: 50%;
    background: rgba(249,115,22,.55);
    animation: spCornerPulse 2s ease-in-out infinite alternate;
}
.sp-corner-tl { top: -96px; left: -96px;  animation-delay: 0s; }
.sp-corner-tr { top: -96px; right: -96px; animation-delay: .5s; }
.sp-corner-bl { bottom: -96px; left: -96px; animation-delay: 1s; }
.sp-corner-br { bottom: -96px; right: -96px; animation-delay: 1.5s; }
@keyframes spCornerPulse {
    from { opacity: .3; transform: scale(.8); }
    to   { opacity: .9; transform: scale(1.3); }
}

/* ── Agency name ── */
.sp-agency {
    position: relative; z-index: 2;
    margin-top: 36px;
    text-align: center;
    animation: spTextIn .8s cubic-bezier(.16,.84,.44,1) .55s both;
}
@keyframes spTextIn {
    from { opacity: 0; transform: translateY(12px); }
    to   { opacity: 1; transform: translateY(0); }
}
.sp-agency-main {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(13px, 2vw, 15px);
    font-weight: 800;
    color: #fff;
    letter-spacing: .5px;
    line-height: 1.3;
}
.sp-agency-sub {
    font-family: 'Inter', sans-serif;
    font-size: clamp(10px, 1.5vw, 11.5px);
    font-weight: 500;
    color: rgba(255,255,255,.45);
    letter-spacing: 1.8px;
    text-transform: uppercase;
    margin-top: 4px;
}

/* ── Progress bar ── */
.sp-progress-wrap {
    position: relative; z-index: 2;
    margin-top: 32px;
    width: clamp(180px, 35vw, 260px);
    animation: spTextIn .8s cubic-bezier(.16,.84,.44,1) .75s both;
}
.sp-progress-track {
    width: 100%; height: 2px;
    background: rgba(255,255,255,.08);
    border-radius: 2px; overflow: hidden;
    position: relative;
}
.sp-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--navy-500), var(--orange-500), var(--orange-400));
    border-radius: 2px;
    width: 0%;
    animation: spFill 2s cubic-bezier(.4,0,.2,1) .8s forwards;
}
@keyframes spFill {
    0%   { width: 0%; }
    40%  { width: 55%; }
    70%  { width: 78%; }
    90%  { width: 92%; }
    100% { width: 100%; }
}
/* Login-specific fill: builds suspense, stalls near end waiting for server */
@keyframes spFillLogin {
    0%   { width: 0%; }
    20%  { width: 38%; }
    45%  { width: 62%; }
    65%  { width: 74%; }
    80%  { width: 83%; }
    92%  { width: 91%; }
    100% { width: 96%; }
}
/* Travelling shimmer on bar */
.sp-progress-fill::after {
    content: '';
    position: absolute; top: 0; right: 0;
    width: 60px; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.6), transparent);
    animation: spShimmer 1.5s ease-in-out .9s infinite;
}
@keyframes spShimmer {
    from { transform: translateX(-60px); }
    to   { transform: translateX(60px); }
}

/* ── Loading dots ── */
.sp-dots {
    position: relative; z-index: 2;
    display: flex; align-items: center; gap: 6px;
    margin-top: 14px;
    animation: spTextIn .8s cubic-bezier(.16,.84,.44,1) .9s both;
}
.sp-dot {
    width: 5px; height: 5px; border-radius: 50%;
    background: rgba(255,255,255,.3);
    animation: spDotBounce 1.4s ease-in-out infinite;
}
.sp-dot:nth-child(1) { animation-delay: 0s; }
.sp-dot:nth-child(2) { animation-delay: .2s; }
.sp-dot:nth-child(3) { animation-delay: .4s; }
@keyframes spDotBounce {
    0%, 60%, 100% { background: rgba(255,255,255,.25); transform: scale(1); }
    30%           { background: var(--orange-400);     transform: scale(1.5); }
}

/* ── Status text ── */
.sp-status {
    position: relative; z-index: 2;
    font-family: 'Inter', sans-serif;
    font-size: 10px; font-weight: 600;
    color: rgba(255,255,255,.35);
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-top: 10px;
    animation: spTextIn .8s cubic-bezier(.16,.84,.44,1) 1s both;
}

/* ── Footer mark ── */
.sp-footer {
    position: absolute; bottom: 28px;
    left: 50%; transform: translateX(-50%);
    z-index: 2;
    display: flex; align-items: center; gap: 8px;
    animation: spTextIn .8s cubic-bezier(.16,.84,.44,1) 1.1s both;
}
.sp-footer-line {
    width: 28px; height: 1px;
    background: rgba(255,255,255,.15);
}
.sp-footer-text {
    font-family: 'Inter', sans-serif;
    font-size: 9.5px; font-weight: 600;
    color: rgba(255,255,255,.2);
    letter-spacing: 2px; text-transform: uppercase;
    white-space: nowrap;
}

/* Responsive */
@media (max-width: 480px) {
    .sp-logo-img { width: 76px; height: 76px; }
    .sp-ring-outer { width: 168px; height: 168px; }
    .sp-ring-inner { width: 136px; height: 136px; }
    .sp-ring-accent { width: 106px; height: 106px; }
    .sp-agency-main { font-size: 13px; }
}

/* ============================================================
   LAYOUT — SPLIT SCREEN
   ============================================================ */
.shell{flex:1; display:flex; min-height:100vh;}

/* ─────────── LEFT / BRAND PANEL ─────────── */
.brand-panel{
    flex:0 0 56%;
    position:relative; overflow:hidden;
    background:
        radial-gradient(140% 100% at 0% 0%, var(--navy-600) 0%, transparent 55%),
        radial-gradient(120% 120% at 100% 100%, var(--navy-700) 0%, transparent 50%),
        linear-gradient(155deg, var(--navy-800) 0%, var(--navy-900) 100%);
    display:flex; flex-direction:column;
    padding:48px 60px 40px;
}

/* layered atmosphere */
.bp-grid{
    position:absolute; inset:0; pointer-events:none;
    background-image:
        linear-gradient(rgba(255,255,255,.022) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,.022) 1px, transparent 1px);
    background-size:46px 46px;
    mask-image:radial-gradient(120% 100% at 30% 30%, #000 40%, transparent 90%);
    -webkit-mask-image:radial-gradient(120% 100% at 30% 30%, #000 40%, transparent 90%);
}
.bp-glow{
    position:absolute; border-radius:50%; pointer-events:none; filter:blur(8px);
}
.bp-glow.a{top:-140px; right:-100px; width:480px; height:480px;
    background:radial-gradient(circle, rgba(249,115,22,.10) 0%, transparent 68%);}
.bp-glow.b{bottom:-160px; left:-120px; width:520px; height:520px;
    background:radial-gradient(circle, rgba(28,90,166,.30) 0%, transparent 68%);}
canvas#particles{position:absolute; inset:0; pointer-events:none; z-index:1;}

/* abstract skyline / infrastructure outline */
.bp-skyline{
    position:absolute; left:0; right:0; bottom:0; height:230px;
    z-index:1; pointer-events:none; opacity:.5;
}
.bp-skyline svg{width:100%; height:100%; display:block;}

/* ── brand header (top) ── */
.bp-head{
    position:relative; z-index:3;
    display:flex; align-items:center; gap:14px;
    animation:rise .7s var(--ease) both;
}
.bp-seal{
    width:100px; height:100px; border-radius:50%; flex-shrink:0;
    background:transparent;
    display:flex; align-items:center; justify-content:center;
    overflow:visible; padding:0;
    filter:drop-shadow(0 0 10px rgba(255,255,255,.55)) drop-shadow(0 0 22px rgba(28,90,166,.7)) drop-shadow(0 4px 18px rgba(0,0,0,.5));
}
.bp-seal img{
    width:100px; height:100px;
    border-radius:50%;
    object-fit:contain; display:block;
    outline:2.5px solid rgba(255,255,255,.35);
    outline-offset:3px;
    box-shadow:0 0 0 5px rgba(28,90,166,.35), 0 0 28px 6px rgba(249,115,22,.18), 0 8px 32px -8px rgba(0,0,0,.7);
}
.bp-head-text .org{font-family:'Plus Jakarta Sans',sans-serif; font-weight:800; font-size:30px; color:#fff; letter-spacing:.2px; line-height:1.25; text-shadow:0 2px 12px rgba(0,0,0,.4);}
.bp-head-text .sub{font-size:14px; font-weight:500; color:rgba(255,255,255,.72); letter-spacing:.4px; margin-top:4px; text-shadow:0 1px 6px rgba(0,0,0,.3);}

/* ── brand body (center) ── */
.bp-body{
    position:relative; z-index:3;
    margin:auto 0;
    max-width:600px;
}
.bp-eyebrow{
    display:inline-flex; align-items:center; gap:8px;
    background:rgba(255,255,255,.06);
    border:1px solid rgba(255,255,255,.12);
    color:rgba(255,255,255,.82);
    font-size:11px; font-weight:600; letter-spacing:1.2px; text-transform:uppercase;
    padding:7px 14px; border-radius:100px;
    backdrop-filter:blur(8px);
    margin-top:25px;
    margin-bottom:20px;
    animation:rise .7s .05s var(--ease) both;
}
.bp-eyebrow .dot{width:6px; height:6px; border-radius:50%; background:var(--orange-500); box-shadow:0 0 0 4px rgba(249,115,22,.2); animation:livePulse 2s ease-in-out infinite;}
@keyframes livePulse{0%,100%{box-shadow:0 0 0 3px rgba(249,115,22,.18);}50%{box-shadow:0 0 0 7px rgba(249,115,22,0);}}

/* ── shimmer keyframes ── */
@keyframes titleShimmer{
    0%   { background-position: -200% center; }
    100% { background-position: 200% center; }
}
@keyframes accentShimmer{
    0%   { background-position: -200% center; }
    100% { background-position: 200% center; }
}

.bp-title{
    font-family:'Plus Jakarta Sans',sans-serif;
    font-weight:800; font-size:clamp(30px,3.4vw,46px);
    line-height:1.08; letter-spacing:-1px;
    margin-bottom:18px;
    animation:rise .7s .12s var(--ease) both;

    /* left-to-right shimmer on the white text */
    background: linear-gradient(
        100deg,
        rgba(255,255,255,.82) 0%,
        rgba(255,255,255,.82) 30%,
        rgba(255,255,255,1)   45%,
        rgba(220,235,255,1)   50%,
        rgba(255,255,255,1)   55%,
        rgba(255,255,255,.82) 70%,
        rgba(255,255,255,.82) 100%
    );
    background-size: 200% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation:
        rise .7s .12s var(--ease) both,
        titleShimmer 4s linear 1.2s infinite alternate;
}

.bp-title .accent{
    /* orange shimmer — moves with the title wave */
    background: linear-gradient(
        100deg,
        var(--orange-400)          0%,
        var(--orange-400)          25%,
        #FFC87A                    42%,
        #FFE0B0                    50%,
        #FFC87A                    58%,
        var(--orange-500)          75%,
        var(--orange-500)          100%
    );
    background-size: 200% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: accentShimmer 4s linear 1.2s infinite alternate;
}
.bp-lede{
    font-size:15px; line-height:1.7; color:rgba(255,255,255,.62);
    max-width:480px; margin-bottom:34px;
    animation:rise .7s .18s var(--ease) both;
}
.bp-lede strong{color:rgba(255,255,255,.85); font-weight:600;}

/* ── feature cards grid ── */
.feature-grid{
    display:grid; grid-template-columns:repeat(3,1fr); gap:14px;
    margin-bottom:30px;
}
.feature{
    position:relative;
    background:rgba(255,255,255,.045);
    border:1px solid rgba(255,255,255,.09);
    border-radius:16px;
    padding:18px 16px;
    overflow:hidden;
    transition:transform .35s var(--ease), background .3s, border-color .3s, box-shadow .35s;
    animation:rise .6s var(--ease) both;
    backdrop-filter:blur(6px);
}
.feature:nth-child(1){animation-delay:.24s;}
.feature:nth-child(2){animation-delay:.30s;}
.feature:nth-child(3){animation-delay:.36s;}
.feature:nth-child(4){animation-delay:.42s;}
.feature:nth-child(5){animation-delay:.48s;}
.feature:nth-child(6){animation-delay:.54s;}
.feature::before{
    content:""; position:absolute; left:0; top:0; bottom:0; width:3px;
    background:linear-gradient(180deg, var(--orange-500), var(--orange-400));
    transform:scaleY(0); transform-origin:top; transition:transform .35s var(--ease);
}
.feature:hover{
    transform:translateY(-5px);
    background:rgba(255,255,255,.08);
    border-color:rgba(255,255,255,.18);
    box-shadow:0 20px 40px -18px rgba(0,0,0,.6);
}
.feature:hover::before{transform:scaleY(1);}
.feature-ico{
    width:40px; height:40px; border-radius:11px;
    background:linear-gradient(150deg, rgba(28,90,166,.5), rgba(14,51,96,.5));
    border:1px solid rgba(255,255,255,.1);
    display:flex; align-items:center; justify-content:center;
    font-size:16px; color:#fff;
    margin-bottom:12px;
    transition:transform .4s var(--ease), background .3s;
}
.feature:hover .feature-ico{
    transform:translateY(-3px) rotate(-4deg);
    background:linear-gradient(150deg, var(--orange-500), var(--orange-600));
}
.feature-title{font-family:'Plus Jakarta Sans',sans-serif; font-size:13px; font-weight:700; color:rgba(255,255,255,.92); margin-bottom:3px; letter-spacing:.1px;}
.feature-desc{font-size:11px; color:rgba(255,255,255,.46); line-height:1.45;}

/* ── live stats strip ── */
.stats-strip{
    display:flex;
    background:rgba(255,255,255,.04);
    border:1px solid rgba(255,255,255,.09);
    border-radius:14px; overflow:hidden;
    animation:rise .6s .6s var(--ease) both;
}
.stat{
    flex:1; padding:16px 14px; text-align:center;
    border-right:1px solid rgba(255,255,255,.08);
    position:relative;
}
.stat:last-child{border-right:none;}
.stat-num{
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:22px; font-weight:800; color:#fff; line-height:1;
    letter-spacing:-.5px;
}
.stat-num .suf{color:var(--orange-400);}
.stat-lbl{font-size:10px; font-weight:500; color:rgba(255,255,255,.42); margin-top:6px; letter-spacing:.6px; text-transform:uppercase;}

/* ── brand footer (bottom) ── */
.bp-foot{
    position:relative; z-index:3; margin-top:34px;
    display:flex; align-items:center; justify-content:space-between;
    font-size:11px; color:rgba(255,255,255,.4);
    animation:rise .6s .66s var(--ease) both;
}
.bp-foot .links{display:flex; align-items:center; gap:16px;}
.bp-foot a{color:rgba(255,255,255,.5); text-decoration:none; transition:color .2s;}
.bp-foot a:hover{color:#fff;}

/* ── background panel drift ── */
@keyframes bgDrift{
    0%   { transform:translateX(0)   scale(1.08); }
    50%  { transform:translateX(-3%) scale(1.08); }
    100% { transform:translateX(0)   scale(1.08); }
}

/* ─────────── RIGHT / AUTH PANEL ─────────── */
.auth-panel{
    flex:1;
    background:
        radial-gradient(120% 80% at 50% 0%, rgba(28,90,166,.18) 0%, transparent 60%),
        var(--navy-900);
    display:flex; align-items:center; justify-content:center;
    padding:48px 40px;
    position:relative;
    overflow:hidden;
}

/* animated FRONTVIEW background — sits below the grid overlay, above the dark base */
.auth-panel::after{
    content:"";
    position:absolute; inset:0;
    background:url('assets/FRONTVIEW.png') center center / cover no-repeat;
    opacity:0.28;
    pointer-events:none;
    z-index:0;
    transform:scale(1.08);
    animation:bgDrift 18s ease-in-out infinite alternate;
    will-change:transform;
}

.auth-panel::before{
    content:""; position:absolute; inset:0; pointer-events:none;
    background-image:
        linear-gradient(rgba(255,255,255,.015) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,.015) 1px, transparent 1px);
    background-size:40px 40px;
    mask-image:radial-gradient(100% 100% at 50% 50%, #000 0%, transparent 85%);
    -webkit-mask-image:radial-gradient(100% 100% at 50% 50%, #000 0%, transparent 85%);
    z-index:1;
}

.login-card{
    position:relative; z-index:2;
    width:100%; max-width:420px;
    background:rgba(255,255,255,.96);
    backdrop-filter:blur(20px) saturate(140%);
    border:1px solid rgba(255,255,255,.6);
    border-radius:var(--radius-card);
    padding:38px 38px 30px;
    box-shadow:var(--shadow-card);
    animation:cardIn .8s .15s var(--ease) both;
}
@keyframes cardIn{
    from{opacity:0; transform:translateY(28px) scale(.985);}
    to{opacity:1; transform:translateY(0) scale(1);}
}

/* card brand head */
.card-head{display:flex; align-items:center; gap:14px; margin-bottom:24px;}
.card-logo{
    width:52px; height:52px; border-radius:15px; flex-shrink:0;
    background:linear-gradient(150deg, var(--navy-600), var(--navy-800));
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:23px;
    box-shadow:0 12px 28px -10px rgba(10,35,66,.6), inset 0 1px 0 rgba(255,255,255,.2);
}
.card-pill{
    display:inline-flex; align-items:center; gap:6px;
    background:#EAF1FB; color:var(--navy-600);
    font-size:10px; font-weight:700; letter-spacing:.6px; text-transform:uppercase;
    padding:4px 10px; border-radius:100px; margin-bottom:6px;
}
.card-pill i{font-size:10px;}
.card-title{font-family:'Plus Jakarta Sans',sans-serif; font-size:24px; font-weight:800; color:var(--ink-900); line-height:1; letter-spacing:-.5px;}
.card-subtitle{font-size:13px; color:var(--ink-500); margin-top:16px; line-height:1.5;}

.card-rule{height:1px; background:linear-gradient(90deg,transparent,var(--line-200) 20%,var(--line-200) 80%,transparent); margin:22px 0;}

/* alert (error) */
.alert-box{
    display:flex; align-items:flex-start; gap:10px;
    background:#FEF2F2; border:1px solid #FECACA; border-left:3px solid var(--danger);
    color:#B91C1C; padding:12px 14px; border-radius:10px;
    font-size:12.5px; line-height:1.45; margin-bottom:18px;
    animation:shake .45s var(--ease) both;
}
.alert-box i{font-size:14px; margin-top:1px;}
@keyframes shake{0%,100%{transform:translateX(0);}20%{transform:translateX(-7px);}40%{transform:translateX(6px);}60%{transform:translateX(-4px);}80%{transform:translateX(3px);}}

/* form fields */
.field{margin-bottom:18px;}
.field-label{
    display:flex; align-items:center; gap:6px;
    font-size:11px; font-weight:600; color:var(--ink-700);
    letter-spacing:.3px; margin-bottom:8px;
}
.field-label i{font-size:11px; color:var(--navy-500);}
.req{color:var(--orange-500); font-weight:700;}

.input-wrap{position:relative;}
.input-wrap > .lead-ico{
    position:absolute; left:14px; top:50%; transform:translateY(-50%);
    color:var(--ink-400); font-size:14px; pointer-events:none; transition:color .2s;
    z-index:2;
}
.input-wrap input{
    width:100%; padding:13px 14px 13px 42px;
    border:1.5px solid var(--line-200); border-radius:var(--radius-field);
    font-family:'Inter',sans-serif; font-size:14px; font-weight:500; color:var(--ink-900);
    background:var(--paper);
    transition:border-color .2s, box-shadow .25s, background .2s;
    outline:none;
}
.input-wrap input::placeholder{color:var(--ink-400); font-weight:400;}
.input-wrap input:focus{
    border-color:var(--navy-500);
    box-shadow:0 0 0 4px rgba(28,90,166,.12);
    background:#fff;
}
.input-wrap input:focus ~ .lead-ico{color:var(--navy-500);}

/* valid / invalid states */
.field.is-valid .input-wrap input{border-color:var(--success);}
.field.is-valid .input-wrap input:focus{box-shadow:0 0 0 4px rgba(22,163,74,.12);}
.field.is-invalid .input-wrap input{border-color:var(--danger);}
.field.is-invalid .input-wrap input:focus{box-shadow:0 0 0 4px rgba(220,38,38,.12);}
.field-msg{display:none; font-size:11px; margin-top:6px; align-items:center; gap:5px;}
.field.is-invalid .field-msg{display:flex; color:var(--danger);}
.field.is-valid .field-msg.ok{display:flex; color:var(--success);}

/* eye toggle */
.eye-toggle{
    position:absolute; right:14px; top:50%; transform:translateY(-50%);
    width:28px; height:28px; display:flex; align-items:center; justify-content:center;
    color:var(--ink-400); font-size:14px; cursor:pointer; border-radius:8px;
    transition:color .2s, background .2s; z-index:2; background:none; border:none;
}
.eye-toggle:hover{color:var(--navy-600); background:var(--line-100);}
.eye-toggle:focus-visible{outline:2px solid var(--navy-500); outline-offset:2px;}

/* ── Custom account dropdown ── */
.real-select{position:absolute; opacity:0; width:1px; height:1px; pointer-events:none;}
.select-wrap{position:relative;}
.select-trigger{
    width:100%; padding:13px 42px 13px 42px;
    border:1.5px solid var(--line-200); border-radius:var(--radius-field);
    font-family:'Inter',sans-serif; font-size:14px; font-weight:500; color:var(--ink-400);
    background:var(--paper); cursor:pointer; text-align:left;
    display:flex; align-items:center;
    transition:border-color .2s, box-shadow .25s, background .2s;
    position:relative;
}
.select-trigger:focus-visible{outline:none; border-color:var(--navy-500); box-shadow:0 0 0 4px rgba(28,90,166,.12);}
.select-trigger.has-value{color:var(--ink-900);}
.select-trigger.open{border-color:var(--navy-500); box-shadow:0 0 0 4px rgba(28,90,166,.12); background:#fff;}
.select-trigger .lead-ico{position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--ink-400); font-size:14px; pointer-events:none;}
.select-trigger.open .lead-ico, .select-trigger.has-value .lead-ico{color:var(--navy-500);}
.select-trigger .st-text{flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;}
.select-trigger .st-arrow{position:absolute; right:14px; top:50%; transform:translateY(-50%); color:var(--ink-400); font-size:12px; transition:transform .25s var(--ease); pointer-events:none;}
.select-trigger.open .st-arrow{transform:translateY(-50%) rotate(180deg);}

.dropdown{
    position:absolute; top:calc(100% + 6px); left:0; right:0; z-index:50;
    background:#fff; border:1px solid var(--line-200);
    border-radius:14px; overflow:hidden;
    box-shadow:0 24px 48px -16px rgba(10,35,66,.3), 0 0 0 1px rgba(10,35,66,.04);
    max-height:0; opacity:0; visibility:hidden;
    transition:max-height .3s var(--ease), opacity .25s, visibility .25s, transform .3s var(--ease);
    transform:translateY(-8px);
}
.dropdown.open{max-height:280px; opacity:1; visibility:visible; transform:translateY(0); overflow-y:auto;}
.dropdown::-webkit-scrollbar{width:6px;}
.dropdown::-webkit-scrollbar-track{background:var(--line-100);}
.dropdown::-webkit-scrollbar-thumb{background:var(--line-200); border-radius:3px;}
.dd-group{
    padding:10px 16px 5px;
    font-size:10px; font-weight:700; letter-spacing:.7px; text-transform:uppercase;
    color:var(--navy-500);
    background:linear-gradient(180deg,var(--paper),transparent);
    display:flex; align-items:center; gap:7px;
    position:sticky; top:0;
}
.dd-group i{font-size:11px;}
.dd-option{
    padding:11px 16px; font-size:13.5px; color:var(--ink-700); cursor:pointer;
    display:flex; align-items:center; gap:10px;
    transition:background .15s, color .15s; font-weight:500;
}
.dd-option .avatar{
    width:30px; height:30px; border-radius:9px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
    background:var(--line-100); color:var(--navy-600); font-size:12px;
}
.dd-option:hover{background:var(--paper);}
.dd-option.selected{background:#EAF1FB; color:var(--navy-700); font-weight:600;}
.dd-option.selected .avatar{background:var(--navy-600); color:#fff;}
.dd-meta{display:flex; flex-direction:column; line-height:1.25; overflow:hidden;}
.dd-meta .nm{overflow:hidden; text-overflow:ellipsis; white-space:nowrap;}
.dd-meta .rl{font-size:10.5px; color:var(--ink-400); font-weight:500;}

/* password strength */
.pw-strength{margin-top:9px;}
.pw-bars{display:flex; gap:5px;}
.pw-bar{flex:1; height:4px; border-radius:3px; background:var(--line-200); transition:background .35s var(--ease);}
.pw-label{font-size:10.5px; font-weight:600; margin-top:6px; letter-spacing:.2px; color:var(--ink-400); transition:color .3s; height:13px;}

/* remember / forgot */
.row-between{display:flex; align-items:center; justify-content:space-between; gap:10px 14px; flex-wrap:wrap; margin:20px 0;}
.remember{display:flex; align-items:center; gap:8px; font-size:12.5px; color:var(--ink-700); cursor:pointer; user-select:none;}
.remember input{position:absolute; opacity:0; width:0; height:0;}
.remember .box{
    width:18px; height:18px; border-radius:5px; border:1.5px solid var(--line-200);
    background:#fff; display:flex; align-items:center; justify-content:center;
    transition:background .2s, border-color .2s; flex-shrink:0;
}
.remember .box i{font-size:10px; color:#fff; opacity:0; transform:scale(.5); transition:opacity .2s, transform .2s;}
.remember input:checked ~ .box{background:var(--navy-600); border-color:var(--navy-600);}
.remember input:checked ~ .box i{opacity:1; transform:scale(1);}
.remember input:focus-visible ~ .box{box-shadow:0 0 0 3px rgba(28,90,166,.18);}
.forgot{font-size:12.5px; font-weight:600; color:var(--navy-600); text-decoration:none; transition:color .2s;}
.forgot:hover{color:var(--orange-600); text-decoration:underline;}

/* sign-in button */
.sign-btn{
    position:relative; width:100%; padding:15px;
    background:linear-gradient(135deg, var(--orange-500) 0%, var(--orange-600) 100%);
    color:#fff; border:none; border-radius:14px;
    font-family:'Plus Jakarta Sans',sans-serif; font-size:15px; font-weight:700; letter-spacing:.2px;
    cursor:pointer; overflow:hidden;
    display:flex; align-items:center; justify-content:center; gap:10px;
    box-shadow:0 14px 30px -10px rgba(226,90,0,.6), inset 0 1px 0 rgba(255,255,255,.25);
    transition:transform .25s var(--ease), box-shadow .25s, filter .25s;
}
.sign-btn::after{
    content:""; position:absolute; top:0; left:-120%; width:60%; height:100%;
    background:linear-gradient(100deg, transparent, rgba(255,255,255,.35), transparent);
    transform:skewX(-20deg);
}
.sign-btn:hover{transform:scale(1.02); box-shadow:0 20px 38px -10px rgba(226,90,0,.7), inset 0 1px 0 rgba(255,255,255,.3);}
.sign-btn:hover::after{animation:sheen .8s var(--ease);}
@keyframes sheen{to{left:130%;}}
.sign-btn:active{transform:scale(.99);}
.sign-btn:focus-visible{outline:none; box-shadow:0 0 0 4px rgba(249,115,22,.35), 0 14px 30px -10px rgba(226,90,0,.6);}
.sign-btn.loading{pointer-events:none; filter:saturate(.85);}
.sign-btn .spinner{display:none; width:18px; height:18px; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; animation:spin .7s linear infinite;}
.sign-btn.loading .spinner{display:block;}
.sign-btn.loading .btn-content{display:none;}

/* security badges */
.security-row{display:flex; align-items:center; justify-content:center; gap:18px; margin:20px 0 0;}
.sec-badge{display:flex; align-items:center; gap:6px; font-size:11px; color:var(--ink-500); font-weight:500;}
.sec-badge i{font-size:12px; color:var(--success);}

.card-foot{
    margin-top:22px; padding-top:18px; border-top:1px solid var(--line-100);
    text-align:center; font-size:11px; color:var(--ink-400); line-height:1.7;
}
.card-foot strong{color:var(--navy-700); font-weight:700; font-family:'Plus Jakarta Sans',sans-serif;}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width:1180px){
    .brand-panel{flex:0 0 52%; padding:40px 44px 34px;}
    .auth-panel{padding:40px 32px;}
}
@media (max-width:1024px){
    .brand-panel{flex:0 0 50%;}
    .feature-grid{grid-template-columns:repeat(2,1fr);}
    .bp-skyline{display:none;}
}
@media (max-width:860px){
    .shell{flex-direction:column;}
    .brand-panel{flex:none; min-height:auto; padding:36px 32px 30px;}
    .bp-body{margin:28px 0;}
    .stats-strip{margin-bottom:6px;}
    .auth-panel{flex:none; padding:36px 24px 48px;}
    .login-card{margin-top:-8px;}
}
@media (max-width:560px){
    .brand-panel{padding:28px 22px 24px;}
    .bp-foot{flex-direction:column; gap:10px; align-items:flex-start;}
    .feature-grid{gap:10px;}
    .feature{padding:15px 13px;}
    .login-card{padding:30px 24px 26px; border-radius:20px;}
    .card-title{font-size:21px;}
    .security-row{gap:12px; flex-wrap:wrap;}
}
@media (max-width:380px){
    .feature-grid{grid-template-columns:1fr;}
    .stat-num{font-size:18px;}
}

/* ============================================================
   FORGOT PASSWORD MODAL
   ============================================================ */
.fp-overlay{
    position:fixed; inset:0; z-index:8000;
    background:rgba(7,26,51,.75);
    backdrop-filter:blur(6px);
    -webkit-backdrop-filter:blur(6px);
    display:flex; align-items:center; justify-content:center;
    padding:16px;
    opacity:0; visibility:hidden;
    transition:opacity .28s var(--ease), visibility .28s;
    overflow-y:auto;
}
.fp-overlay.open{opacity:1; visibility:visible;}

.fp-modal{
    background:#fff;
    border-radius:20px;
    box-shadow:0 32px 80px -16px rgba(7,26,51,.55), 0 8px 24px rgba(7,26,51,.18);
    width:100%; max-width:440px;
    /* Critical: flex column so body can scroll independently */
    display:flex; flex-direction:column;
    /* Constrain height to viewport with breathing room */
    max-height:calc(100vh - 32px);
    /* Prevent the modal box itself from overflowing */
    overflow:hidden;
    transform:translateY(16px) scale(.97);
    transition:transform .3s var(--ease);
    /* Keep modal within the overlay even when overlay scrolls */
    margin:auto;
    flex-shrink:0;
}
.fp-overlay.open .fp-modal{transform:translateY(0) scale(1);}

/* Header — fixed, never scrolls */
.fp-modal-head{
    background:linear-gradient(135deg, var(--navy-800) 0%, var(--navy-600) 100%);
    padding:22px 22px 18px;
    position:relative;
    flex-shrink:0;
}
.fp-modal-head .fp-icon{
    width:44px; height:44px; border-radius:13px;
    background:rgba(249,115,22,.18);
    border:1px solid rgba(249,115,22,.35);
    display:flex; align-items:center; justify-content:center;
    font-size:19px; color:var(--orange-400);
    margin-bottom:11px;
}
.fp-modal-head h2{
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:17px; font-weight:800; color:#fff;
    margin-bottom:4px;
}
.fp-modal-head p{
    font-size:12px; color:rgba(255,255,255,.55);
    line-height:1.5; margin:0;
}
.fp-close{
    position:absolute; top:14px; right:14px;
    width:30px; height:30px; border-radius:9px;
    background:rgba(255,255,255,.1); border:none;
    color:rgba(255,255,255,.65); font-size:15px;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; transition:background .2s, color .2s;
    flex-shrink:0;
}
.fp-close:hover{background:rgba(255,255,255,.2); color:#fff;}

/* Body — scrolls when content is taller than available space */
.fp-modal-body{
    padding:20px 22px 22px;
    overflow-y:auto;
    overflow-x:hidden;
    flex:1;
    /* Custom scrollbar */
    scrollbar-width:thin;
    scrollbar-color:var(--line-200) transparent;
}
.fp-modal-body::-webkit-scrollbar{ width:4px; }
.fp-modal-body::-webkit-scrollbar-thumb{ background:var(--line-200); border-radius:4px; }

.fp-contact-card{
    background:var(--paper);
    border:1.5px solid var(--line-200);
    border-radius:14px;
    padding:14px 16px;
    display:flex; align-items:center; gap:13px;
    margin-bottom:16px;
}
.fp-contact-avatar{
    width:46px; height:46px; border-radius:12px; flex-shrink:0;
    background:linear-gradient(150deg, var(--navy-700), var(--navy-500));
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:18px;
    box-shadow:0 6px 16px -6px rgba(10,35,66,.4);
}
.fp-contact-info{flex:1; min-width:0;}
.fp-contact-name{
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:14px; font-weight:800;
    color:var(--navy-800); margin-bottom:2px;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.fp-contact-pos{
    font-size:11px; font-weight:600;
    color:var(--orange-600);
    text-transform:uppercase; letter-spacing:.5px;
}
.fp-contact-tag{
    display:inline-flex; align-items:center; gap:5px;
    background:rgba(22,163,74,.1); color:var(--success);
    border:1px solid rgba(22,163,74,.25);
    border-radius:20px; padding:2px 9px;
    font-size:9.5px; font-weight:700;
    margin-top:4px; letter-spacing:.4px;
}

.fp-steps{
    display:flex; flex-direction:column; gap:9px;
    margin-bottom:16px;
}
.fp-step{
    display:flex; align-items:flex-start; gap:11px;
    padding:11px 13px;
    background:var(--paper);
    border:1px solid var(--line-200);
    border-radius:11px;
}
.fp-step-num{
    width:24px; height:24px; border-radius:7px; flex-shrink:0;
    background:linear-gradient(135deg, var(--navy-700), var(--navy-500));
    color:#fff; font-size:10px; font-weight:800;
    display:flex; align-items:center; justify-content:center;
    margin-top:1px;
}
.fp-step-text strong{
    display:block; font-size:12.5px; font-weight:700;
    color:var(--ink-900); margin-bottom:2px;
}
.fp-step-text span{
    font-size:11px; color:var(--ink-500); line-height:1.45;
}

.fp-notice{
    background:rgba(249,115,22,.07);
    border:1px solid rgba(249,115,22,.22);
    border-radius:11px;
    padding:10px 13px;
    font-size:11px; color:var(--ink-700);
    display:flex; align-items:flex-start; gap:8px;
    line-height:1.5; margin-bottom:0;
}
.fp-notice i{color:var(--orange-500); margin-top:1px; flex-shrink:0;}

.fp-dismiss{
    display:block; width:100%; margin-top:16px;
    padding:12px;
    background:linear-gradient(135deg, var(--navy-800), var(--navy-600));
    color:#fff; border:none; border-radius:12px;
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:13.5px; font-weight:700;
    cursor:pointer; letter-spacing:.2px;
    transition:transform .2s, box-shadow .2s, filter .2s;
    box-shadow:0 8px 20px -6px rgba(10,35,66,.4);
    flex-shrink:0;
}
.fp-dismiss:hover{transform:translateY(-1px); box-shadow:0 12px 24px -6px rgba(10,35,66,.5);}
.fp-dismiss:active{transform:scale(.99);}
</style>
</head>
<body>

<!-- ════════════ SPLASH SCREEN ════════════ -->
<div id="splash" role="status" aria-label="Loading — DPWH Inventory System">

    <!-- Ambient glow blobs -->
    <div class="sp-glow sp-glow-a"></div>
    <div class="sp-glow sp-glow-b"></div>
    <div class="sp-glow sp-glow-c"></div>

    <!-- Logo + rings assembly -->
    <div class="sp-logo-wrap">
        <!-- Halo glow behind logo -->
        <div class="sp-halo"></div>

        <!-- Rings -->
        <div class="sp-ring-outer"></div>
        <div class="sp-ring-inner"></div>
        <div class="sp-ring-accent"></div>

        <!-- Corner accent dots -->
        <div class="sp-corner sp-corner-tl"></div>
        <div class="sp-corner sp-corner-tr"></div>
        <div class="sp-corner sp-corner-bl"></div>
        <div class="sp-corner sp-corner-br"></div>

        <!-- DPWH Logo -->
        <img
            src="assets/DPWH.png"
            alt="DPWH Logo"
            class="sp-logo-img"
            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
        >
        <!-- Fallback icon if image missing -->
        <div style="display:none; position:relative; z-index:3;
                    width:92px; height:92px; border-radius:50%;
                    background:linear-gradient(150deg,var(--navy-600),var(--navy-800));
                    align-items:center; justify-content:center;
                    font-size:36px; color:#fff;
                    box-shadow:0 10px 28px rgba(7,26,51,.5);">
            <i class="fas fa-hard-hat"></i>
        </div>
    </div>

    <!-- Agency name -->
    <div class="sp-agency">
        <div class="sp-agency-main">Department of Public Works and Highways</div>
        <div class="sp-agency-sub">Nueva Vizcaya 2nd District Engineering Office</div>
    </div>

    <!-- Progress -->
    <div class="sp-progress-wrap">
        <div class="sp-progress-track">
            <div class="sp-progress-fill"></div>
        </div>
    </div>

    <!-- Bouncing dots -->
    <div class="sp-dots">
        <div class="sp-dot"></div>
        <div class="sp-dot"></div>
        <div class="sp-dot"></div>
    </div>

    <!-- Status label -->
    <div class="sp-status">Initializing Secure Session</div>

    <!-- Footer -->
    <div class="sp-footer">
        <div class="sp-footer-line"></div>
        <div class="sp-footer-text">DPWH — NV2DEO Inventory &amp; Asset Platform</div>
        <div class="sp-footer-line"></div>
    </div>

</div>

<div class="shell">

    <!-- ════════════ LEFT — BRAND PANEL ════════════ -->
    <section class="brand-panel" aria-label="Platform overview">
        <div class="bp-grid"></div>
        <div class="bp-glow a"></div>
        <div class="bp-glow b"></div>
        <canvas id="particles"></canvas>

        <!-- abstract infrastructure skyline -->
        <div class="bp-skyline" aria-hidden="true">
            <svg viewBox="0 0 1200 230" preserveAspectRatio="xMidYEnd slice" xmlns="http://www.w3.org/2000/svg">
                <g fill="none" stroke="rgba(255,255,255,.10)" stroke-width="1.5">
                    <path d="M0 230 L0 150 L70 150 L70 110 L130 110 L130 150 L200 150 L200 70 L215 60 L230 70 L230 150 L300 150 L300 120 L360 120 L360 150 L430 150 L430 90 L500 90 L500 150 L560 150 L560 40 L575 30 L590 40 L590 150 L660 150 L660 110 L730 110 L730 150 L800 150 L800 80 L870 80 L870 150 L940 150 L940 120 L1010 120 L1010 150 L1080 150 L1080 100 L1150 100 L1150 150 L1200 150 L1200 230 Z"/>
                </g>
                <g fill="rgba(255,255,255,.04)">
                    <rect x="200" y="70" width="30" height="80"/><rect x="560" y="40" width="30" height="110"/>
                    <rect x="800" y="80" width="70" height="70"/><rect x="430" y="90" width="70" height="60"/>
                </g>
                <g fill="rgba(249,115,22,.22)">
                    <rect x="208" y="78" width="4" height="4"/><rect x="218" y="88" width="4" height="4"/>
                    <rect x="568" y="50" width="4" height="4"/><rect x="578" y="64" width="4" height="4"/>
                    <rect x="812" y="92" width="4" height="4"/><rect x="846" y="100" width="4" height="4"/>
                </g>
            </svg>
        </div>

        <!-- brand header -->
        <header class="bp-head">
            <div class="bp-seal"><img src="assets/DPWH.png" alt="DPWH Logo" style="width:100%;height:100%;object-fit:contain;display:block;"></div>
            <div class="bp-head-text">
                <div class="org">Department of Public Works and Highways</div>
                <div class="sub">Republic of the Philippines</div>
            </div>
        </header>

        <!-- brand body -->
        <div class="bp-body">
            <span class="bp-eyebrow"><span class="dot"></span> Enterprise Asset Platform</span>
            <h1 class="bp-title">Digital Asset &amp;<br><span class="accent">Inventory Management</span> Platform</h1>
            <p class="bp-lede">
                A centralized command system for resource governance, asset lifecycle, and supply operations of the
                <strong>Nueva Vizcaya 2nd District Engineering Office</strong> — built to international government standards.
            </p>

            <!-- feature cards -->
            <div class="feature-grid">
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-boxes-stacked"></i></div>
                    <div class="feature-title">Inventory Monitoring</div>
                    <div class="feature-desc">Real-time stock levels &amp; alerts</div>
                </div>
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-barcode"></i></div>
                    <div class="feature-title">Asset Tracking</div>
                    <div class="feature-desc">Lifecycle &amp; valuation records</div>
                </div>
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-clipboard-check"></i></div>
                    <div class="feature-title">Supply Requests</div>
                    <div class="feature-desc">Streamlined requisition flow</div>
                </div>
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-chart-line"></i></div>
                    <div class="feature-title">Analytics &amp; Reports</div>
                    <div class="feature-desc">Utilization insights &amp; KPIs</div>
                </div>
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-screwdriver-wrench"></i></div>
                    <div class="feature-title">Equipment Management</div>
                    <div class="feature-desc">Maintenance &amp; status logs</div>
                </div>
                <div class="feature">
                    <div class="feature-ico"><i class="fas fa-recycle"></i></div>
                    <div class="feature-title">Waste Monitoring</div>
                    <div class="feature-desc">Disposal &amp; compliance</div>
                </div>
            </div>

            <!-- live stats -->
            <div class="stats-strip">
                <div class="stat"><div class="stat-num" data-count="6">0</div><div class="stat-lbl">Core Modules</div></div>
                <div class="stat"><div class="stat-num" data-count="99" data-suffix=".9%">0</div><div class="stat-lbl">Uptime SLA</div></div>
                <div class="stat"><div class="stat-num" data-count="256" data-suffix="-bit">0</div><div class="stat-lbl">Encryption</div></div>
                <div class="stat"><div class="stat-num" data-text="ISO">0</div><div class="stat-lbl">Compliant</div></div>
            </div>
        </div>

        <!-- brand footer -->
        <footer class="bp-foot">
            <div>&copy; <?= date('Y') ?> DPWH — NV 2nd DEO. All rights reserved.</div>
            <div class="links">
                <a href="#">Privacy</a>
                <a href="#">Terms</a>
                <a href="#">Support</a>
            </div>
        </footer>
    </section>

    <!-- ════════════ RIGHT — AUTH PANEL ════════════ -->
    <section class="auth-panel" aria-label="Sign in">
        <main class="login-card" role="main">

            <div class="card-head">
                <div class="card-logo"><i class="fas fa-cubes"></i></div>
                <div>
                    <span class="card-pill"><i class="fas fa-shield-halved"></i> Secure Portal</span>
                    <h2 class="card-title">Welcome Back</h2>
                </div>
            </div>
            <p class="card-subtitle">Secure access to the Inventory Management Portal. Please authenticate to continue.</p>

            <div class="card-rule"></div>

            <?php if ($error): ?>
            <div class="alert-box" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="post" id="loginForm" novalidate>

                <!-- User Account -->
                <div class="field" id="userField">
                    <label class="field-label" for="selectTrigger">
                        <i class="fas fa-id-badge"></i> User Account <span class="req">*</span>
                    </label>

                    <!-- accessible real select (visually hidden, submitted) -->
                    <select name="username" id="realSelect" class="real-select" required aria-hidden="true" tabindex="-1">
                        <option value="" disabled selected></option>
                        <?php foreach ($admin_users as $u): ?>
                        <option value="<?= htmlspecialchars($u['username']) ?>"><?= htmlspecialchars($u['fullname']) ?></option>
                        <?php endforeach; ?>
                        <?php foreach ($section_users as $u): ?>
                        <option value="<?= htmlspecialchars($u['username']) ?>"><?= htmlspecialchars($u['fullname']) ?> — <?= htmlspecialchars($u['section']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <!-- custom visual dropdown -->
                    <div class="select-wrap">
                        <button type="button" class="select-trigger" id="selectTrigger"
                                aria-haspopup="listbox" aria-expanded="false" aria-label="Select user account">
                            <i class="fas fa-user lead-ico"></i>
                            <span class="st-text" id="selectText">Select your account</span>
                            <i class="fas fa-chevron-down st-arrow"></i>
                        </button>
                        <div class="dropdown" id="dropdown" role="listbox" aria-label="User accounts">
                            <?php if (!empty($admin_users)): ?>
                            <div class="dd-group"><i class="fas fa-user-shield"></i> Administrator</div>
                            <?php foreach ($admin_users as $u): ?>
                            <div class="dd-option" role="option" tabindex="0" data-value="<?= htmlspecialchars($u['username']) ?>" data-label="<?= htmlspecialchars($u['fullname']) ?>">
                                <span class="avatar"><i class="fas fa-user-tie"></i></span>
                                <span class="dd-meta">
                                    <span class="nm"><?= htmlspecialchars($u['fullname']) ?></span>
                                    <span class="rl">System Administrator</span>
                                </span>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            <?php if (!empty($section_users)): ?>
                            <div class="dd-group"><i class="fas fa-users"></i> Section / Unit Accounts</div>
                            <?php foreach ($section_users as $u): ?>
                            <div class="dd-option" role="option" tabindex="0" data-value="<?= htmlspecialchars($u['username']) ?>" data-label="<?= htmlspecialchars($u['fullname']) ?> — <?= htmlspecialchars($u['section']) ?>">
                                <span class="avatar"><i class="fas fa-user"></i></span>
                                <span class="dd-meta">
                                    <span class="nm"><?= htmlspecialchars($u['fullname']) ?></span>
                                    <span class="rl"><?= htmlspecialchars($u['section']) ?></span>
                                </span>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="field-msg"><i class="fas fa-circle-exclamation"></i> Please select a user account.</span>
                </div>

                <!-- Password -->
                <div class="field" id="pwField">
                    <label class="field-label" for="password">
                        <i class="fas fa-lock"></i> Password <span class="req">*</span>
                    </label>
                    <div class="input-wrap">
                        <i class="fas fa-key lead-ico"></i>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="eye-toggle" id="togglePw" aria-label="Show password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="pw-strength" id="pwStrength" hidden>
                        <div class="pw-bars">
                            <div class="pw-bar" data-bar="1"></div>
                            <div class="pw-bar" data-bar="2"></div>
                            <div class="pw-bar" data-bar="3"></div>
                            <div class="pw-bar" data-bar="4"></div>
                        </div>
                        <div class="pw-label" id="pwLabel"></div>
                    </div>
                    <span class="field-msg"><i class="fas fa-circle-exclamation"></i> Please enter your password.</span>
                </div>

                <!-- remember / forgot -->
                <div class="row-between">
                    <label class="remember">
                        <input type="checkbox" name="remember">
                        <span class="box"><i class="fas fa-check"></i></span>
                        Remember this device
                    </label>
                    <a href="#" class="forgot" id="forgotLink" onclick="openForgotModal(event)">
                        <i class="fas fa-key" style="font-size:10px;margin-right:3px"></i>Forgot password?
                    </a>
                </div>

                <!-- submit -->
                <button type="submit" class="sign-btn" id="signBtn">
                    <span class="btn-content"><i class="fas fa-arrow-right-to-bracket"></i> Sign In to System</span>
                    <span class="spinner" aria-hidden="true"></span>
                </button>
            </form>

            <!-- security indicators -->
            <div class="security-row">
                <span class="sec-badge"><i class="fas fa-lock"></i> SSL / TLS</span>
                <span class="sec-badge"><i class="fas fa-shield-halved"></i> Gov Compliant</span>
                <span class="sec-badge"><i class="fas fa-fingerprint"></i> Encrypted</span>
            </div>

            <div class="card-foot">
                <strong>DPWH-NV2DEO Inventory System</strong><br>
                Restricted to authorized government personnel. Contact your system administrator for account access.
            </div>
        </main>
    </section>

</div>

<!-- Bootstrap JS (bundle) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- ════════════ FORGOT PASSWORD MODAL ════════════ -->
<div class="fp-overlay" id="fpOverlay" role="dialog" aria-modal="true" aria-labelledby="fpTitle">
    <div class="fp-modal">
        <div class="fp-modal-head">
            <div class="fp-icon"><i class="fas fa-key"></i></div>
            <h2 id="fpTitle">Forgot Your Password?</h2>
            <p>Password resets are managed by the System Administrator.<br>Please approach them personally or through official communication.</p>
            <button class="fp-close" onclick="closeForgotModal()" aria-label="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="fp-modal-body">

            <!-- Contact card -->
            <div class="fp-contact-card">
                <div class="fp-contact-avatar"><i class="fas fa-user-shield"></i></div>
                <div class="fp-contact-info">
                    <div class="fp-contact-name"><?= $contact_name ?></div>
                    <div class="fp-contact-pos"><?= $contact_pos ?></div>
                    <div class="fp-contact-tag"><i class="fas fa-circle" style="font-size:6px"></i>&nbsp;System Administrator</div>
                </div>
            </div>

            <!-- Steps -->
            <div class="fp-steps">
                <div class="fp-step">
                    <div class="fp-step-num">1</div>
                    <div class="fp-step-text">
                        <strong>Approach the Administrator</strong>
                        <span>Locate and speak with <strong><?= $contact_name ?></strong> in person or through official channels.</span>
                    </div>
                </div>
                <div class="fp-step">
                    <div class="fp-step-num">2</div>
                    <div class="fp-step-text">
                        <strong>Verify your identity</strong>
                        <span>Provide your full name, section, and account username to confirm ownership.</span>
                    </div>
                </div>
                <div class="fp-step">
                    <div class="fp-step-num">3</div>
                    <div class="fp-step-text">
                        <strong>Request a password reset</strong>
                        <span>The administrator will reset or create a new password for your account in the <em>User Management</em> panel.</span>
                    </div>
                </div>
                <div class="fp-step">
                    <div class="fp-step-num">4</div>
                    <div class="fp-step-text">
                        <strong>Sign in with your new password</strong>
                        <span>Use the new temporary password provided and keep it confidential.</span>
                    </div>
                </div>
            </div>

            <!-- Notice -->
            <div class="fp-notice">
                <i class="fas fa-triangle-exclamation"></i>
                <div>For security, passwords can only be reset by an authorized administrator. Do <strong>not</strong> share your password or login credentials with anyone.</div>
            </div>

            <button class="fp-dismiss" onclick="closeForgotModal()">
                <i class="fas fa-check"></i>&nbsp; Understood — Close
            </button>

        </div>
    </div>
</div>

<script>
(function(){
    'use strict';

    /* ── Splash screen dismiss ── */
    window.addEventListener('load', function(){
        // Let animations play out for ~2.4s then fade out
        setTimeout(function(){
            var splash = document.getElementById('splash');
            if (splash) splash.classList.add('hidden');
        }, 2400);
    });

    /* ── Animated stat counters ── */
    function animateCounters(){
        document.querySelectorAll('.stat-num').forEach(function(el){
            if (el.dataset.text){ el.textContent = el.dataset.text; return; }
            var target = parseInt(el.dataset.count, 10);
            var suffix = el.dataset.suffix || '';
            var dur = 1100, start = null;
            function step(ts){
                if (!start) start = ts;
                var p = Math.min((ts - start) / dur, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                el.firstChild ? null : null;
                el.innerHTML = Math.floor(eased * target) + (p === 1 ? '<span class="suf">'+suffix+'</span>' : '');
                if (p < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    }
    setTimeout(animateCounters, 1500);

    /* ── Password show / hide ── */
    var togglePw = document.getElementById('togglePw');
    var pw = document.getElementById('password');
    togglePw.addEventListener('click', function(){
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        var icon = togglePw.querySelector('i');
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
        togglePw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });

    /* ── Password strength ── */
    var pwStrength = document.getElementById('pwStrength');
    var pwLabel = document.getElementById('pwLabel');
    var bars = Array.prototype.slice.call(document.querySelectorAll('.pw-bar'));
    var META = [
        { color:'#DC2626', text:'Weak password' },
        { color:'#D97706', text:'Fair password' },
        { color:'#2563EB', text:'Good password' },
        { color:'#16A34A', text:'Strong password' }
    ];
    pw.addEventListener('input', function(){
        var v = pw.value;
        pwStrength.hidden = v.length === 0;
        var score = 0;
        if (v.length >= 6) score++;
        if (v.length >= 10) score++;
        if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        bars.forEach(function(b, i){
            b.style.background = i < score ? META[Math.max(score-1,0)].color : '#E3E9F2';
        });
        if (score > 0){
            pwLabel.textContent = META[score-1].text;
            pwLabel.style.color = META[score-1].color;
        } else { pwLabel.textContent = ''; }
        if (v.length) clearError(document.getElementById('pwField'));
    });

    /* ── Custom dropdown ── */
    var trigger   = document.getElementById('selectTrigger');
    var dropdown  = document.getElementById('dropdown');
    var selectTxt = document.getElementById('selectText');
    var realSel   = document.getElementById('realSelect');
    var userField = document.getElementById('userField');
    var options   = Array.prototype.slice.call(document.querySelectorAll('.dd-option'));

    function openDropdown(){ dropdown.classList.add('open'); trigger.classList.add('open'); trigger.setAttribute('aria-expanded','true'); }
    function closeDropdown(){ dropdown.classList.remove('open'); trigger.classList.remove('open'); trigger.setAttribute('aria-expanded','false'); }

    trigger.addEventListener('click', function(e){
        e.stopPropagation();
        dropdown.classList.contains('open') ? closeDropdown() : openDropdown();
    });

    function chooseOption(opt){
        selectTxt.textContent = opt.dataset.label;
        trigger.classList.add('has-value');
        realSel.value = opt.dataset.value;
        options.forEach(function(o){ o.classList.remove('selected'); o.setAttribute('aria-selected','false'); });
        opt.classList.add('selected'); opt.setAttribute('aria-selected','true');
        closeDropdown();
        clearError(userField);
        trigger.focus();
    }
    options.forEach(function(opt){
        opt.addEventListener('click', function(){ chooseOption(opt); });
        opt.addEventListener('keydown', function(e){
            if (e.key === 'Enter' || e.key === ' '){ e.preventDefault(); chooseOption(opt); }
        });
    });

    trigger.addEventListener('keydown', function(e){
        if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' '){
            e.preventDefault(); openDropdown();
            if (options[0]) options[0].focus();
        }
    });
    document.addEventListener('click', function(e){
        if (!e.target.closest('.select-wrap')) closeDropdown();
    });
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') closeDropdown();
    });

    /* ── Form validation feedback ── */
    function setError(field){ field.classList.add('is-invalid'); field.classList.remove('is-valid'); }
    function clearError(field){ field.classList.remove('is-invalid'); }

    var form = document.getElementById('loginForm');
    var signBtn = document.getElementById('signBtn');

    form.addEventListener('submit', function(e){
        var ok = true;
        if (!realSel.value){ setError(userField); ok = false; }
        if (!pw.value.trim()){ setError(document.getElementById('pwField')); ok = false; }

        if (!ok){
            e.preventDefault();
            var firstErr = form.querySelector('.is-invalid');
            if (firstErr) firstErr.scrollIntoView({ behavior:'smooth', block:'center' });
            return;
        }
        /* Show splash screen while the server processes the login */
        var splash  = document.getElementById('splash');
        var status  = splash ? splash.querySelector('.sp-status')  : null;
        var fill    = splash ? splash.querySelector('.sp-progress-fill') : null;
        var agSub   = splash ? splash.querySelector('.sp-agency-sub')    : null;
        if (splash) {
            // Update copy to reflect sign-in state
            if (status)  status.textContent  = 'Verifying Credentials…';
            if (agSub)   agSub.textContent   = 'Authenticating — Please wait';
            // Restart progress bar with a login-specific animation
            if (fill) {
                fill.style.animation = 'none';
                fill.style.width     = '0%';
                // Force reflow so the reset takes effect before re-adding animation
                void fill.offsetWidth;
                fill.style.animation = 'spFillLogin 3.5s cubic-bezier(.4,0,.2,1) forwards';
            }
            // Remove hidden class (in case it was already dismissed) and show
            splash.classList.remove('hidden');
        }
        /* Also put the button into loading state */
        signBtn.classList.add('loading');
    });

    /* ── Particle animation (infrastructure motes) ── */
    var canvas = document.getElementById('particles');
    if (canvas){
        var ctx = canvas.getContext('2d');
        var host = canvas.parentElement;
        function resize(){ canvas.width = host.offsetWidth; canvas.height = host.offsetHeight; }
        resize();
        window.addEventListener('resize', resize);
        var motes = Array.from({ length: 30 }, function(){
            return {
                x: Math.random() * canvas.width,
                y: canvas.height + Math.random() * 160,
                r: Math.random() * 2.2 + 0.7,
                speed: Math.random() * 0.5 + 0.18,
                drift: (Math.random() - 0.5) * 0.4,
                alpha: Math.random() * 0.14 + 0.03,
                warm: Math.random() > 0.78
            };
        });
        (function loop(){
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            motes.forEach(function(p){
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = p.warm
                    ? 'rgba(249,140,60,' + (p.alpha + 0.06) + ')'
                    : 'rgba(255,255,255,' + p.alpha + ')';
                ctx.fill();
                p.y -= p.speed; p.x += p.drift;
                if (p.y < -10){ p.y = canvas.height + 10; p.x = Math.random() * canvas.width; }
            });
            requestAnimationFrame(loop);
        })();
    }

    /* ── Forgot Password Modal ── */
    var fpOverlay = document.getElementById('fpOverlay');

    window.openForgotModal = function(e) {
        if (e) e.preventDefault();
        fpOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        // Focus the dismiss button for accessibility
        setTimeout(function(){
            var btn = fpOverlay.querySelector('.fp-dismiss');
            if (btn) btn.focus();
        }, 300);
    };

    window.closeForgotModal = function() {
        fpOverlay.classList.remove('open');
        document.body.style.overflow = '';
        // Return focus to the forgot link
        var link = document.getElementById('forgotLink');
        if (link) link.focus();
    };

    // Close on backdrop click
    fpOverlay.addEventListener('click', function(e){
        if (e.target === fpOverlay) window.closeForgotModal();
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape' && fpOverlay.classList.contains('open')) {
            window.closeForgotModal();
        }
    });

})();
</script>
</body>
</html>