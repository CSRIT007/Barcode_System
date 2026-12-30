<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
    (function () {
        var stored = localStorage.getItem('theme');
        var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
        try {
            if (window.matchMedia('(max-width: 760px)').matches) {
                document.documentElement.classList.add('nav-collapsed');
            } else if (localStorage.getItem('navCollapsed') === '1') {
                document.documentElement.classList.add('nav-collapsed');
            }
        } catch (e) {}
    })();
</script>
<title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>Smile Barcode Inventory System</title>
<style>
    :root {
        --bg: #f4f5f7;
        --surface: #ffffff;
        --border: #e3e5e9;
        --border-strong: #d3d6dc;
        --text: #1f2430;
        --muted: #666666;
        --header-bg: #1f2430;
        --header-text: #ffffff;
        --primary: #2f6fed;
        --primary-hover: #2559c6;
        --danger: #c0392b;
        --danger-border: #f0b8b3;
        --danger-bg: #fdeceb;
        --success-bg: #e6f7ec;
        --success-text: #1a7a3e;
        --success-border: #b9e8c8;
        --error-bg: #fdeceb;
        --error-text: #a3241a;
        --error-border: #f5c6c1;
        --row-hover: #f0f1f4;
        --code-bg: #f0f1f4;
        --accent-purple: #8b5cf6;
        --accent-amber: #d97706;
    }
    [data-theme="dark"] {
        --bg: #14161c;
        --surface: #1d2029;
        --border: #2c3040;
        --border-strong: #3a3f52;
        --text: #e7e9f0;
        --muted: #9a9fb0;
        --header-bg: #0e1016;
        --header-text: #ffffff;
        --primary: #5a8dff;
        --primary-hover: #7ba3ff;
        --danger: #ff8a80;
        --danger-border: #6b3a3a;
        --danger-bg: #2a1b1c;
        --success-bg: #16301f;
        --success-text: #7fe0a0;
        --success-border: #285c38;
        --error-bg: #2a1b1c;
        --error-text: #ff8a80;
        --error-border: #6b3a3a;
        --row-hover: #262a36;
        --code-bg: #262a36;
        --accent-purple: #a78bfa;
        --accent-amber: #fbbf24;
    }
    * { box-sizing: border-box; }
    body { font-family: system-ui, sans-serif; margin: 0; background: var(--bg); color: var(--text); transition: background 0.15s ease, color 0.15s ease; }
    .app-sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 230px; z-index: 150; background: var(--header-bg); color: var(--header-text); display: flex; flex-direction: column; overflow-y: auto; box-shadow: 2px 0 8px rgba(0,0,0,0.25); }
    .app-sidebar a { color: var(--header-text); text-decoration: none; }
    .app-sidebar .brand { height: 56px; display: flex; align-items: center; padding: 0 16px; flex-shrink: 0; }
    .app-sidebar .brand h1 { font-size: 1rem; line-height: 1.15; margin: 0; font-weight: 700; }
    .app-sidebar nav { display: flex; flex-direction: column; gap: 0; padding: 24px 8px 12px; }
    .app-sidebar nav a {
        display: flex; align-items: center; gap: 8px;
        padding: 10px 10px; border-radius: 10px;
        opacity: 0.85; background: transparent;
        border: 1px solid transparent;
        white-space: nowrap;
        font-size: 0.92rem;
        transition: background 0.15s ease, opacity 0.15s ease, box-shadow 0.15s ease;
    }
    .app-sidebar nav a:hover { opacity: 1; background: rgba(255,255,255,0.08); }
    .app-sidebar nav a.active {
        opacity: 1;
        margin: 0;
        padding: 10px;
        background: rgba(255,255,255,0.14);
        border-color: rgba(255,255,255,0.16);
        box-shadow: inset 3px 0 0 #5a8dff, 0 4px 12px rgba(0,0,0,0.18);
        font-weight: 600;
    }
    .app-sidebar nav a .nav-ico { width: 16px; height: 16px; flex: 0 0 16px; display: block; opacity: 0.9; }
    .app-sidebar nav a.active .nav-ico { opacity: 1; }
    .app-topbar { position: fixed; top: 0; left: 230px; right: 0; height: 56px; z-index: 180; display: flex; align-items: center; justify-content: flex-end; gap: 16px; padding: 0 24px; background: var(--header-bg); color: var(--header-text); transition: left 0.2s ease; }
    .topbar-search {
        position: relative; width: 240px; flex: 0 0 240px; margin-right: 3.5cm; z-index: 2;
    }
    .topbar-search form { margin: 0; position: relative; display: block; width: 100%; }
    .topbar-search input[type=search] {
        width: 100%; height: 36px; box-sizing: border-box;
        padding: 0 14px 0 38px; border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.22);
        background: rgba(255,255,255,0.1); color: var(--header-text);
        font-size: 0.88rem; outline: none;
    }
    .topbar-search input[type=search]::placeholder { color: rgba(255,255,255,0.55); }
    .topbar-search input[type=search]:focus {
        background: rgba(255,255,255,0.16);
        border-color: rgba(255,255,255,0.4);
    }
    .topbar-search button {
        position: absolute; left: 4px; top: 50%; transform: translateY(-50%);
        width: 30px; height: 30px; padding: 0; border: none; background: transparent;
        color: rgba(255,255,255,0.75); cursor: pointer; display: flex; align-items: center; justify-content: center;
    }
    .topbar-search button svg { width: 16px; height: 16px; display: block; }
    .topbar-suggest {
        display: none; position: absolute; top: calc(100% + 8px); right: 0; left: auto;
        width: 340px; max-height: 380px; overflow-y: auto; z-index: 320;
        background: var(--surface); color: var(--text);
        border: 1px solid var(--border); border-radius: 10px;
        box-shadow: 0 14px 32px rgba(20, 22, 28, 0.18);
    }
    .topbar-suggest.open { display: block; }
    .app-topbar .topbar-suggest a {
        display: block; padding: 9px 12px; text-decoration: none; color: var(--text);
        border-bottom: 1px solid var(--border); opacity: 1;
    }
    .app-topbar .topbar-suggest a:last-child { border-bottom: none; }
    .app-topbar .topbar-suggest a:hover, .app-topbar .topbar-suggest a.active { background: var(--row-hover); text-decoration: none; }
    .topbar-suggest .sg-group { font-size: 0.68rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted); }
    .topbar-suggest .sg-title { font-size: 0.88rem; font-weight: 650; margin-top: 1px; }
    .topbar-suggest .sg-hint { font-size: 0.75rem; color: var(--muted); margin-top: 1px; }
    .topbar-suggest .sg-empty { padding: 12px; font-size: 0.84rem; color: var(--muted); }
    .top-brand { margin: 0; font-size: 1.05rem; font-weight: 700; font-style: italic; white-space: nowrap; color: var(--header-text); text-decoration: none; opacity: 1; display: inline-flex; align-items: center; gap: 8px; max-width: min(52vw, 420px); overflow: hidden; text-overflow: ellipsis; }
    .top-brand img { height: 30px; width: auto; display: block; border-radius: 50%; background: #fff; flex: 0 0 auto; }
    .top-brand:hover { text-decoration: none; opacity: 1; }
    .topbar-left { display: flex; align-items: center; gap: 12px; margin-right: auto; position: relative; z-index: 1; min-width: 0; }
    .topbar-actions { display: flex; align-items: center; gap: 16px; position: relative; z-index: 1; }
    .app-topbar a { color: var(--header-text); text-decoration: none; opacity: 0.85; }
    .app-topbar a:hover { opacity: 1; text-decoration: underline; }
    .top-user { opacity: 0.75; font-size: 0.85rem; white-space: nowrap; }
    #theme-toggle { width: 34px; height: 34px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.25); background: rgba(255,255,255,0.08); color: var(--header-text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    #theme-toggle:hover { background: rgba(255,255,255,0.18); }
    #theme-toggle svg { display: block; width: 18px; height: 18px; }
    #nav-toggle { width: 34px; height: 34px; border: none; border-radius: 0; background: transparent; color: var(--header-text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    #nav-toggle:hover { opacity: 0.85; }
    #nav-toggle svg { display: block; width: 20px; height: 20px; }
    .app-shell { margin-left: 230px; min-height: 100vh; padding-top: 56px; transition: margin-left 0.2s ease; }
    main { max-width: 1000px; margin: 24px auto; padding: 0 20px 70px; }
    main.wide { max-width: 1400px; padding: 0 32px 70px; }
    main.full { max-width: none; padding: 0 28px 70px; }
    footer.site-footer { position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; background: var(--header-bg); color: var(--header-text); text-align: center; padding: 12px 16px; font-size: 0.8rem; opacity: 1; }
    .app-sidebar { transition: transform 0.2s ease; }
    html.nav-collapsed .app-sidebar { transform: translateX(-100%); }
    html.nav-collapsed .app-topbar { left: 0; }
    html.nav-collapsed .app-shell { margin-left: 0; }
    html.nav-collapsed footer.site-footer { left: 0; }
    .nav-backdrop { display: none; }
    @media (max-width: 760px) {
        .app-sidebar {
            width: min(260px, 86vw);
            transform: translateX(-100%);
            z-index: 250;
        }
        html:not(.nav-collapsed) .app-sidebar { transform: translateX(0); }
        .app-topbar,
        html:not(.nav-collapsed) .app-topbar { left: 0; }
        .app-shell,
        html:not(.nav-collapsed) .app-shell { margin-left: 0; }
        footer.site-footer,
        html:not(.nav-collapsed) footer.site-footer { left: 0; }
        html:not(.nav-collapsed) .nav-backdrop {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(15, 18, 28, 0.45);
            z-index: 200;
        }
        main, main.wide, main.full { padding: 0 14px 80px; }
        .top-user { display: none; }
        .top-brand { max-width: min(58vw, 280px); }
        .topbar-search { width: 150px; flex-basis: 150px; }
        .brand-text { display: none; }
        .dash-filters,
        .dash-actions { flex: 1 1 100%; flex-wrap: wrap; width: 100%; margin-left: 0; justify-content: flex-start; }
        .dash-filters input[type=text],
        .dash-filters select,
        .dash-actions select { width: 100%; min-width: 0; }
        .dash-bar { align-items: stretch; }
        .actions { flex-wrap: wrap; }
    }
    @media print {
        .app-sidebar, .app-topbar { display: none !important; }
        .app-shell { margin-left: 0 !important; }
        footer.site-footer { left: 0 !important; }
    }
    .card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 20px; margin-bottom: 20px; overflow-x: auto; }
    .flash { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 0.95rem; }
    .flash.success { background: var(--success-bg); color: var(--success-text); border: 1px solid var(--success-border); }
    .flash.error { background: var(--error-bg); color: var(--error-text); border: 1px solid var(--error-border); }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--border); font-size: 0.92rem; vertical-align: middle; }
    th a { color: var(--text); text-decoration: none; }
    th a:hover { text-decoration: underline; }
    tr.low-stock td.qty { color: var(--danger); font-weight: 600; }
    .btn { display: inline-block; padding: 7px 14px; border-radius: 6px; text-decoration: none; font-size: 0.88rem; cursor: pointer; border: 1px solid transparent; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: var(--primary-hover); }
    .btn-outline { background: var(--surface); border-color: var(--border-strong); color: var(--text); }
    .btn-outline:hover { background: var(--row-hover); }
    .btn-danger { background: var(--surface); border-color: var(--danger-border); color: var(--danger); }
    .btn-danger:hover { background: var(--danger-bg); }
    .actions { display: flex; gap: 6px; flex-wrap: nowrap; white-space: nowrap; }
    td.nowrap, th.nowrap { white-space: nowrap; }
    .actions form { display: inline-flex; margin: 0; }
    .actions .btn { padding: 5px 9px; font-size: 0.8rem; }
    .toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
    .toolbar input[type=text], .toolbar input[type=search], .toolbar input[type=number], .toolbar input[type=date], .toolbar input[type=datetime-local], .toolbar select { padding: 8px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text); height: 38px; box-sizing: border-box; }
    .dash-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: 100%; margin-bottom: 16px; flex-wrap: wrap; }
    .dash-filters, .dash-actions { display: flex; align-items: center; gap: 10px; }
    .dash-filters { flex: 1 1 560px; min-width: 0; }
    .dash-filters input[type=text] { flex: 1 1 auto; width: 100%; min-width: 280px; padding: 8px 12px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text); }
    .dash-filters select, .dash-actions select { padding: 8px 12px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text); }
    .dash-actions { flex: 0 0 auto; margin-left: auto; flex-wrap: wrap; justify-content: flex-end; }
    .dash-actions form { display: flex; align-items: center; gap: 10px; margin: 0; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(188px, 1fr)); gap: 12px; margin-bottom: 20px; }
    .stat {
        --accent: var(--primary);
        --accent-rgb: 47, 111, 237;
        position: relative;
        container-type: inline-size;
        min-width: 0;
        background-color: var(--surface);
        background-image: linear-gradient(155deg, rgba(var(--accent-rgb), 0.22) 0%, rgba(var(--accent-rgb), 0.03) 55%, transparent 75%);
        border: 1px solid var(--border);
        border-top: 3px solid var(--accent);
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 1px 0 rgba(255,255,255,0.4) inset, 0 8px 16px rgba(20,22,28,0.10), 0 2px 4px rgba(20,22,28,0.08);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        overflow: hidden;
    }
    .stat:hover { transform: translateY(-3px); box-shadow: 0 1px 0 rgba(255,255,255,0.4) inset, 0 14px 22px rgba(20,22,28,0.14), 0 4px 8px rgba(20,22,28,0.1); }
    [data-theme="dark"] .stat { box-shadow: 0 1px 0 rgba(255,255,255,0.04) inset, 0 10px 20px rgba(0,0,0,0.5), 0 2px 6px rgba(0,0,0,0.4); }
    [data-theme="dark"] .stat:hover { box-shadow: 0 1px 0 rgba(255,255,255,0.04) inset, 0 16px 26px rgba(0,0,0,0.55), 0 4px 10px rgba(0,0,0,0.45); }
    .stat.stat-products { --accent: var(--primary); --accent-rgb: 47, 111, 237; }
    .stat.stat-value { --accent: var(--success-text); --accent-rgb: 26, 122, 62; }
    .stat.stat-low { --accent: var(--danger); --accent-rgb: 192, 57, 43; }
    .stat.stat-categories { --accent: var(--accent-purple); --accent-rgb: 139, 92, 246; }
    [data-theme="dark"] .stat.stat-products { --accent-rgb: 90, 141, 255; }
    [data-theme="dark"] .stat.stat-value { --accent-rgb: 127, 224, 160; }
    [data-theme="dark"] .stat.stat-low { --accent-rgb: 255, 138, 128; }
    [data-theme="dark"] .stat.stat-categories { --accent-rgb: 167, 139, 250; }
    .stat .icon-badge {
        position: absolute; top: 10px; right: 10px;
        width: 26px; height: 26px; border-radius: 50%;
        background: var(--accent); color: #fff;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 3px 8px rgba(var(--accent-rgb), 0.45);
    }
    .stat .icon-badge svg { width: 13px; height: 13px; }
    .stat .label { font-size: 0.75rem; color: var(--muted); padding-right: 32px; }
    .stat .value {
        font-size: 1.05rem;
        font-size: clamp(0.86rem, 6.6cqi, 1.12rem);
        font-weight: 700;
        margin-top: 4px;
        padding-right: 32px;
        color: var(--accent);
        white-space: nowrap;
        font-variant-numeric: tabular-nums lining-nums;
        letter-spacing: -0.035em;
        line-height: 1.25;
    }
    form.stack label { display: block; margin: 14px 0 6px; font-size: 0.88rem; font-weight: 600; }
    form.stack input, form.stack select { width: 100%; padding: 9px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.95rem; background: var(--surface); color: var(--text); }
    form.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; align-items: start; }
    form.form-grid .full { grid-column: 1 / -1; }
    form.form-grid label { display: block; margin: 8px 0 4px; font-size: 0.85rem; font-weight: 600; }
    form.form-grid label .hint { font-weight: 400; color: var(--muted); font-size: 0.8em; }
    form.form-grid input, form.form-grid select, form.form-grid textarea { width: 100%; padding: 7px 8px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.9rem; background: var(--surface); color: var(--text); font-family: inherit; }
    form.form-grid textarea { resize: vertical; }
    form.form-grid .actions-row { margin-top: 16px; display: flex; gap: 8px; }
    .errors { background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text); padding: 10px 14px; border-radius: 6px; margin-bottom: 10px; }
    .barcode-thumb { background: #ffffff; padding: 2px; border-radius: 4px; }
    code.code { background: var(--code-bg); color: var(--text); padding: 2px 6px; border-radius: 4px; font-size: 0.85rem; }
    .status-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
    .status-badge.status-active { background: var(--success-bg); color: var(--success-text); }
    .status-badge.status-disabled { background: var(--error-bg); color: var(--error-text); }
    .user-hero { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
    .user-hero h2 { margin:0; font-size:1.35rem; }
    .user-hero p { margin:4px 0 0; color:var(--muted); font-size:0.9rem; }
    .user-card { max-width: none; width: 100%; }
    .user-meta { display:grid; grid-template-columns: 1fr 1fr; gap: 0 18px; }
    @media (max-width: 700px) { .user-meta { grid-template-columns: 1fr; } }
    .access-panel { margin: 18px 0 8px; padding: 16px; border: 1px solid var(--border); border-radius: 12px; background: linear-gradient(180deg, rgba(47,111,237,0.06), transparent 70%); }
    .access-panel h3 { margin: 0 0 4px; font-size: 1.02rem; }
    .access-panel .lead { margin: 0 0 12px; color: var(--muted); font-size: 0.84rem; }
    .access-grid { width: 100%; border-collapse: separate; border-spacing: 0; overflow: hidden; border: 1px solid var(--border); border-radius: 10px; background: var(--surface); }
    .access-grid th { font-size: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: var(--muted); background: var(--bg); }
    .access-grid th, .access-grid td { padding: 10px 12px; border-bottom: 1px solid var(--border); }
    .access-grid tr:last-child td { border-bottom: none; }
    .access-grid td.page-name { font-weight: 600; }
    .access-grid td.center { text-align: center; width: 22%; }
    .perm-check { display:inline-flex; align-items:center; justify-content:center; width: 36px; height: 28px; margin: 0 auto; }
    .perm-check input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
    .perm-na { color: var(--muted); opacity: 0.45; }
    .chip { display:inline-flex; align-items:center; gap:6px; padding: 3px 9px; margin: 2px 3px 2px 0; border-radius: 999px; font-size: 0.75rem; font-weight: 600; background: var(--code-bg); color: var(--text); }
    .chip .dots { display:inline-flex; gap: 3px; }
    .chip i { width:7px; height:7px; border-radius:50%; display:inline-block; background: var(--border-strong); }
    .chip i.on-view { background: var(--primary); }
    .chip i.on-edit { background: var(--success-text); }
    .chip i.on-delete { background: var(--danger); }
    .role-pill { display:inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; }
    .role-pill.admin { background: rgba(139,92,246,0.18); color: var(--accent-purple); }
    .role-pill.staff { background: rgba(47,111,237,0.14); color: var(--primary); }
</style>
</head>
<body>
<?php
require_once __DIR__ . '/auth.php';
$navPage = basename($_SERVER['PHP_SELF'] ?? '');
$navIcon = static function (string $name): string {
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'product' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
        'categories' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.2" fill="currentColor" stroke="none"/>',
        'customers' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'warehouses' => '<path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/>',
        'suppliers' => '<path d="M16 3h5v5"/><path d="M21 3l-7 7"/><path d="M8 21H3v-5"/><path d="M3 21l7-7"/>',
        'sale' => '<circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/><path d="M3 3h2l2.4 11.2a2 2 0 0 0 2 1.6h7.4a2 2 0 0 0 2-1.5L21 7H7"/>',
        'return' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/>',
        'receive' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
        'stocktake' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12l2 2 4-4"/>',
        'shift' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
        'scan' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>',
        'reports' => '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 17V9"/><path d="M12 17v-5"/><path d="M16 17V7"/>',
        'movements' => '<path d="M7 7h11l-3-3"/><path d="M17 17H6l3 3"/><path d="M18 7v4H6v6"/>',
        'users' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'expenses' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M7 15h2"/>',
        'activity' => '<path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.2.7.8 1.2 1.5 1.2H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'backup' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/>',
        'scripts' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/>',
    ];
    $body = $paths[$name] ?? $paths['scripts'];
    return '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
};
?>
<header class="app-topbar">
    <div class="topbar-left">
        <button id="nav-toggle" type="button" aria-label="Toggle menu" title="Show or hide the left menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
        </button>
        <a class="top-brand" href="index.php"><img src="assets/logo.png" alt="Smile"><span class="brand-text">Smile Barcode Inventory System</span></a>
    </div>
    <?php if (isLoggedIn()): ?>
    <div class="topbar-search">
        <form action="search.php" method="get" role="search" id="top-search-form">
            <button type="submit" aria-label="Search" title="Search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/></svg>
            </button>
            <input id="top-search-q" type="search" name="q" placeholder="Search products, invoices…" value="<?= e(trim((string) ($_GET['q'] ?? ''))) ?>" autocomplete="off">
        </form>
        <div class="topbar-suggest" id="top-search-suggest" hidden></div>
    </div>
    <?php endif; ?>
    <div class="topbar-actions">
        <?php if (isLoggedIn()): ?>
            <span class="top-user">&#128100; <?= e(currentUser()) ?> (<?= e(roleLabel(currentUserRole() ?? 'staff')) ?>) · <?= e(counterName()) ?></span>
            <a href="password.php">Password</a>
            <a href="logout.php">Log Out</a>
        <?php endif; ?>
        <button id="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle light / dark mode">
            <span id="theme-icon"></span>
        </button>
    </div>
</header>
<aside class="app-sidebar">
    <a class="brand" href="index.php"><h1><em>Smile Group Co., Ltd.</em></h1></a>
    <nav>
        <?php if (canViewPage('dashboard')): ?>
        <a href="index.php"<?= $navPage === 'index.php' ? ' class="active"' : '' ?>><?= $navIcon('dashboard') ?>Dashboard</a>
        <?php endif; ?>
        <?php if (canViewPage('sale')): ?>
        <a href="sale.php"<?= in_array($navPage, ['sale.php', 'return.php'], true) ? ' class="active"' : '' ?>><?= $navIcon('sale') ?>Sale &amp; Return</a>
        <?php endif; ?>
        <?php if (canViewPage('products')): ?>
            <a href="add.php"<?= in_array($navPage, ['add.php', 'categories.php'], true) ? ' class="active"' : '' ?>><?= $navIcon('product') ?>Products &amp; Categories</a>
        <?php endif; ?>
        <?php if (canViewPage('customers')): ?>
            <a href="customers.php"<?= $navPage === 'customers.php' ? ' class="active"' : '' ?>><?= $navIcon('customers') ?>Customers</a>
        <?php endif; ?>
        <?php if (canViewPage('suppliers')): ?>
            <a href="warehouses.php?tab=suppliers"<?= in_array($navPage, ['warehouses.php', 'suppliers.php', 'supplier.php'], true) ? ' class="active"' : '' ?>><?= $navIcon('suppliers') ?>Suppliers-Warehouses</a>
        <?php endif; ?>
        <?php if (canViewPage('receive')): ?>
        <a href="receive.php"<?= $navPage === 'receive.php' ? ' class="active"' : '' ?>><?= $navIcon('receive') ?>Receive</a>
        <?php endif; ?>
        <?php if (canViewPage('stocktake')): ?>
        <a href="stocktake.php"<?= in_array($navPage, ['stocktake.php', 'scan.php'], true) ? ' class="active"' : '' ?>><?= $navIcon('stocktake') ?>Stock Count &amp; Scan</a>
        <?php endif; ?>
        <?php if (canViewPage('shift')): ?>
        <a href="shift.php"<?= $navPage === 'shift.php' ? ' class="active"' : '' ?>><?= $navIcon('shift') ?>Cash Shift</a>
        <?php endif; ?>
        <?php if (canViewPage('reports')): ?>
            <a href="reports.php"<?= $navPage === 'reports.php' ? ' class="active"' : '' ?>><?= $navIcon('reports') ?>Reports</a>
        <?php endif; ?>
        <?php if (canViewPage('movements')): ?>
        <a href="movements.php"<?= $navPage === 'movements.php' ? ' class="active"' : '' ?>><?= $navIcon('movements') ?>Movements</a>
        <?php endif; ?>
        <?php if (canViewPage('expenses')): ?>
            <a href="expenses.php"<?= in_array($navPage, ['expenses.php', 'expense_edit.php', 'expense_delete.php'], true) ? ' class="active"' : '' ?>><?= $navIcon('expenses') ?>Expenses</a>
        <?php endif; ?>
        <?php if (isAdmin() || canViewPage('settings')): ?>
            <?php
            $settingsActive = in_array($navPage, ['settings.php', 'users.php', 'user_add.php', 'user_edit.php', 'activity.php', 'backup.php'], true);
            ?>
            <a href="settings.php"<?= $settingsActive ? ' class="active"' : '' ?>><?= $navIcon('settings') ?>Settings</a>
        <?php endif; ?>
    </nav>
</aside>
<div class="nav-backdrop" id="nav-backdrop"></div>
<div class="app-shell">
<main class="<?= !empty($fullWidth) ? 'full' : (!empty($wideLayout) ? 'wide' : '') ?>">
<?php if (function_exists('sharedDataWarning') && sharedDataWarning() !== ''): ?>
    <div class="flash error"><?= e(sharedDataWarning()) ?></div>
<?php endif; ?>
<?php $flash = getFlash(); if ($flash): ?>
    <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
