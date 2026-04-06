<?php
/**
 * Layout: Header - Used by every authenticated page (dashboard, lists, forms)
 *
 * Starts HTML document, defines all dashboard CSS variables and component styles,
 * then opens the app container and includes the sidebar. The view that included
 * this file is responsible for setting $page_title before including header.
 */
if (session_status() == PHP_SESSION_NONE) session_start();
$current_user_role = $_SESSION['user_role'] ?? null;
$current_user_name = $_SESSION['user_name'] ?? 'Guest';
$page_title = $page_title ?? 'Dashboard';
$sidebar_current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthicsTrack - <?= htmlspecialchars($page_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* --------------------------------------------------
           Sidebar & Header + Main content – darker, vibrant palette
           -------------------------------------------------- */
        :root {
            /* Sidebar & header – reverted lighter purple gradient */
            --sidebar-bg: linear-gradient(180deg, #3730A3 0%, #5B21B6 50%, #4C1D95 100%);
            --sidebar-active: #2563EB;
            --header-primary: #4C1D95;
            --header-border: #E6EEF9;
            /* Main content – vibrant, matching sidebar */
            --color-primary: #2563EB; /* vivid admin blue */
            --color-primary-light: #60A5FA;
            --color-active: #1E40AF;
            --color-active-bg: #DBEAFE;
            --color-accent-purple: #7C3AED; /* stronger purple to match sidebar */
            --color-accent-purple-bg: rgba(124, 58, 237, 0.18);
            --color-success: #10B981; /* emerald */
            --color-warning: #F59E0B; /* amber */
            --color-error: #EF4444; /* red-500 */
            --color-bg-main: #F8FAFF;
            --color-card-bg: #FFFFFF;
            --color-text-primary: #0B1220;
            --color-text-secondary: #475569;
            --color-border: #D6E4FF;
            --radius-card: 16px;
            --radius-btn: 10px;
            --shadow-soft: 0 8px 32px rgba(37, 99, 235, 0.14);
            --shadow-card: 0 6px 18px rgba(16,24,40,0.06);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 16px;
            background: var(--color-bg-main);
            min-height: 100vh;
            padding: 0;
            color: var(--color-text-primary);
        }
        .app-container {
            width: 100%;
            max-width: 100%;
            margin: 0;
            min-height: 100vh;
            background: var(--color-card-bg);
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            display: flex;
            flex-direction: row;
        }
        /* Sidebar – original (unchanged) */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: white;
            transition: width 0.3s ease, left 0.3s ease;
            overflow: hidden;
            flex-shrink: 0;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            height: 100vh;
            z-index: 30;
        }
        .sidebar.collapsed { width: 72px; }
        .sidebar .sidebar-header { padding: 20px; display: flex; align-items: center; justify-content: space-between; }
        .sidebar .logo { display: flex; align-items: center; gap: 12px; }
        .sidebar .logo i { font-size: 24px; opacity: 0.95; }
        .sidebar .logo span { font-weight: 700; font-size: 19px; white-space: nowrap; letter-spacing: -0.02em; }
        .sidebar .toggle-btn { background: rgba(255,255,255,0.2); border: none; color: white; cursor: pointer; font-size: 18px; width: 40px; height: 40px; border-radius: var(--radius-btn); transition: background 0.2s; }
        .sidebar .toggle-btn:hover { background: rgba(255,255,255,0.3); }
        .sidebar-nav { list-style: none; padding: 16px 0; }
        .sidebar-nav li { margin: 4px 12px; border-radius: 12px; overflow: hidden; }
        .sidebar-nav li a { color: rgba(255,255,255,0.9); text-decoration: none; display: flex; align-items: center; gap: 12px; padding: 12px 16px; font-size: 15px; transition: color 0.2s, background 0.2s; }
        .sidebar-nav li a i { width: 22px; font-size: 18px; text-align: center; }
        /* Semantic icon colors for sidebar items */
        /* Brighter semantic icon colors (higher contrast against dark sidebar) */
        .sidebar-nav li a i.fa-tachometer-alt { color: #60A5FA; }
        .sidebar-nav li a i.fa-users { color: #34D399; }
        .sidebar-nav li a i.fa-file-alt { color: #A78BFA; }
        .sidebar-nav li a i.fa-clock { color: #FBBF24; }
        .sidebar-nav li a i.fa-exclamation-triangle { color: #FB7185; }
        .sidebar-nav li a i.fa-tasks { color: #C084FC; }
        .sidebar-nav li a i.fa-star { color: #F59E0B; }
        .sidebar-nav li a i.fa-upload { color: #60A5FA; }
        .sidebar-nav li a i.fa-list { color: #60A5FA; }
        .sidebar-nav li a i.fa-inbox { color: #C084FC; }
        .sidebar-nav li a i.fa-check-circle { color: #34D399; }

        /* Keep icon contrast when item is active (white bg) */
        .sidebar-nav li.active a i { filter: none; }
        /* add subtle outline to sidebar buttons and brighter hover */
        .sidebar-nav li a { border: 1px solid rgba(255,255,255,0.04); border-left: 4px solid transparent; }
        .sidebar-nav li a:hover { color: white; background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.08); }
        .sidebar-nav li.active a,
        .sidebar-nav li.active a:link,
        .sidebar-nav li.active a:visited,
        .sidebar-nav li.active a:hover {
            background: white;
            color: var(--color-primary);
            font-weight: 700;
            box-shadow: 0 8px 30px rgba(16,24,40,0.06);
            border-radius: 12px;
            border-color: rgba(0,0,0,0.04);
        }
        .sidebar-nav li.active a:hover { opacity: 0.98; }
        .sidebar.collapsed .logo span, .sidebar.collapsed .sidebar-nav li a span { display: none; }
        .sidebar.collapsed .sidebar-nav li { margin: 4px 8px; }
        .sidebar.collapsed .sidebar-nav li a { padding: 12px; justify-content: center; }

          /* Allow the main content area to be slightly smaller than the full viewport
              so fixed header/footer and other chrome don't cause internal content
              (tables) to overflow under the footer. Adjust the subtraction if your
              header/footer padding changes. */
          .main { flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 0; margin-left: 260px; transition: margin-left 0.3s ease; min-height: calc(100vh - 72px); }
        /* When sidebar is collapsed, reduce left margin so main content fills remaining space */
        .sidebar.collapsed + .main { margin-left: 72px; }
        /* Header – original (unchanged) */
        .header {
            background: var(--color-card-bg);
            padding: 20px 32px;
            border-bottom: 1px solid var(--header-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        .header .page-title h1 { font-size: 1.5rem; font-weight: 700; color: var(--header-primary); letter-spacing: -0.02em; }
        .header .user-info { display: flex; align-items: center; gap: 16px; }
        .header .user-info span { color: var(--header-primary); font-weight: 500; font-size: 1rem; }
        .header .user-info a {
            color: var(--header-primary);
            text-decoration: none;
            padding: 8px 10px;
            border: 2px solid var(--header-primary);
            border-radius: var(--radius-btn);
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s, color 0.2s;
        }
        .header .user-info a:hover { background: var(--header-primary); color: white; }
        .content {
            padding: 24px 28px;
            padding-bottom: 96px; /* ensure space for fixed footer so controls (buttons) remain visible */
            flex: 1;
            overflow: visible; /* let individual components (tables) handle scrolling */
            background: var(--color-bg-main);
        }
        .footer {
            background: var(--color-card-bg);
            text-align: center;
            padding: 14px 32px;
            color: var(--color-text-secondary);
            font-size: 14px;
            border-top: 1px solid var(--color-border);
            flex-shrink: 0;
            position: fixed;
            bottom: 0;
            left: 260px; /* align with main content */
            right: 0;
            z-index: 20;
            box-shadow: 0 -6px 18px rgba(16,24,40,0.04);
        }

        /* Cards */
        .card {
            background: var(--color-card-bg);
            border-radius: var(--radius-card);
            box-shadow: var(--shadow-soft);
            padding: 24px;
            margin-bottom: 24px;
            border: 1px solid var(--color-border);
        }
        .card-center { max-width: 700px; margin-left: auto; margin-right: auto; }
        .card-center.wide { max-width: 700px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .card-header h2 { color: var(--color-text-primary); font-size: 1.25rem; font-weight: 700; }
        .card-actions { text-align: right; margin-top: 16px; }

        /* Buttons */
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: var(--radius-btn);
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-family: inherit;
        }
        .btn-primary { background: var(--color-primary); color: white; border: none; }
        .btn-primary:hover { opacity: 0.95; transform: translateY(-1px); }
        .btn-secondary { background: var(--color-card-bg); color: var(--color-primary); border: 2px solid var(--color-primary); }
        .btn-secondary:hover { background: var(--color-active-bg); }
        .btn-teal { background: var(--color-primary); color: white; }
        .btn-teal:hover { opacity: 0.95; transform: translateY(-1px); }
        .btn-danger { background: var(--color-error); color: white; }
        .btn-danger:hover { filter: brightness(1.1); transform: translateY(-1px); }
        .btn-warning { background: var(--color-warning); color: white; }
        .btn-warning:hover { filter: brightness(1.1); transform: translateY(-1px); }
        .btn-sm { padding: 6px 12px; font-size: 14px; }

        /* Active state for toggle buttons (e.g., role chooser) */
        .btn.active,
        .btn:active {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(16, 24, 40, 0.12);
        }
        .btn-outline-primary.active,
        .btn-outline-primary:active {
            background: var(--color-primary);
            color: white;
            border: none;
        }
        .btn-outline-warning.active,
        .btn-outline-warning:active,
        .btn-outline-secondary.active,
        .btn-outline-secondary:active {
            background: var(--color-primary);
            color: white;
            border: none;
        }

        /* Tables */
        table { width: 100%; border-collapse: collapse; }
        th {
            background: var(--color-bg-main);
            color: var(--color-text-secondary);
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            padding: 14px 16px;
            border-bottom: 1px solid var(--color-border);
            vertical-align: middle;
        }
        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--color-border);
            font-size: 15px;
            color: var(--color-text-primary);
            vertical-align: middle;
        }
        tr:hover { background: var(--color-bg-main); }

        /* Badges */
        .badge {
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-success { background: rgba(21, 128, 61, 0.2); color: var(--color-success); }
        .badge-warning { background: rgba(194, 65, 12, 0.2); color: var(--color-warning); }
        .badge-error,
        .badge-danger { background: rgba(185, 28, 28, 0.18); color: var(--color-error); }
        .badge-info { background: var(--color-active-bg); color: var(--color-primary); }

        /* Modals */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(31, 41, 55, 0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center; }
        .modal-content { background: var(--color-card-bg); border-radius: 0; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.2); border: 1px solid var(--color-border); }
        .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { color: var(--color-text-primary); font-weight: 700; }
        .modal-header .close { font-size: 24px; cursor: pointer; color: var(--color-text-secondary); }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 20px 24px; border-top: 1px solid var(--color-border); text-align: right; }

        /* Actions dropdown (global) */
        .actions-dropdown { position: relative; display: inline-block; }
        .actions-btn { background: transparent; border: none; font-size: 18px; padding: 10px; cursor: pointer; color: var(--color-text-primary); border-radius: 8px; }
        .actions-btn:hover { background: rgba(0,0,0,0.04); }
        .actions-menu { position: absolute; right: 0; top: 40px; background: var(--color-card-bg); border: 1px solid var(--color-border); box-shadow: 0 8px 24px rgba(16,24,40,0.08); border-radius: 10px; min-width: 220px; display: none; z-index: 40; }
        .actions-menu a, .actions-menu button { display: block; padding: 12px 14px; text-decoration: none; color: var(--color-text-primary); background: transparent; border: none; width: 100%; text-align: left; font-size: 15px; cursor: pointer; }
        .actions-menu a:hover, .actions-menu button:hover { background: var(--color-bg-main); }
        .actions-menu a.danger { color: var(--color-error); }
        .actions-menu .disabled { opacity: 0.6; cursor: not-allowed; }
        .actions-dropdown.open .actions-menu { display: block; }
        /* Resizable table helpers */
        .table-responsive { overflow: auto; }
        /* Limit table wrapper height so only table content scrolls while header/footer remain fixed */
        .table-responsive {
            /* Reduce max-height so the table area always leaves room for the fixed footer.
               If your footer height changes, adjust the subtraction value below. */
            /* lowered table area height to reduce visible table height */
            max-height: calc(100vh - 440px); /* account for header, footer and extra bottom padding */
            overflow: auto;
            padding-bottom: 8px; /* small inner gap so last row doesn't butt up to the edge */
        }
        /* let the table auto-size based on content initially, then JS will set explicit widths when needed */
        .resizable-table table { table-layout: auto; width: 100%; }
        .resizable-table th { position: relative; }
        .resizer {
            position: absolute;
            right: 0;
            top: 0;
            width: 18px; /* wider hit area for easier grabbing */
            cursor: col-resize;
            user-select: none;
            height: 100%;
            transform: translateX(50%);
            touch-action: none;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        /* visible vertical divider inside the larger hit area */
        .resizer::after {
            content: '';
            display: block;
            width: 2px;
            height: 60%;
            background: var(--color-border);
            border-radius: 2px;
            transition: background 0.15s, height 0.15s;
        }
        /* make hover/focus state more visible */
        .resizer:hover, .resizer:focus {
            background: rgba(0,0,0,0.04);
        }
        .resizer:hover::after, .resizer:focus::after {
            background: var(--color-primary);
            height: 80%;
        }
        .table-toolbar { display: flex; gap: 12px; align-items: center; margin-bottom: 12px; }
        .table-toolbar .search { padding: 8px 12px; border: 1px solid var(--color-border); border-radius: 8px; min-width: 220px; }
        /* Controls container to align filters, search and action buttons and show a visible card */
        .table-controls {
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 12px;
            background: var(--color-card-bg);
            border: 1px solid var(--color-border);
            padding: 10px 12px;
            border-radius: 12px;
            box-shadow: var(--shadow-soft);
            font-size: 14px; /* slightly larger controls font */
        }
        .table-controls .controls-left { display: flex; gap: 12px; align-items: center; flex: 1 1 auto; min-width: 0; }
        .table-controls .controls-right { display: flex; gap: 12px; align-items: center; justify-content: flex-end; flex: 0 0 auto; }
        /* normalize heights and spacing for controls inside the card */
        .table-controls .search,
        .table-controls .form-control,
        .table-controls .btn,
        .table-controls select { height: 40px; box-sizing: border-box; font-size: 14px; }
        .table-controls h3 { margin: 0; font-size: 1.05rem; }
        /* ensure long filter groups wrap nicely on small screens */
        @media (max-width: 720px) {
            .table-controls { padding: 8px; gap: 8px; }
            .table-controls .controls-right { width: 100%; justify-content: flex-end; }
            .table-controls .controls-left { width: 100%; }
        }

        /* Center table subtitles (h3) vertically within their containers */
        .table-container h3,
        .table-controls h3 {
            display: flex;
            align-items: center;
            margin: 0;
            height: 40px;
        }

        /* Forms */
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; color: var(--color-text-primary); font-weight: 600; font-size: 15px; }
        .form-control { width: 100%; padding: 12px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-btn); font-size: 15px; font-family: inherit; background: var(--color-card-bg); color: var(--color-text-primary); transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus { outline: none; border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.28); }
        .row { display: flex; gap: 16px; flex-wrap: wrap; }
        .col { flex: 1; min-width: 0; }
        .alert { padding: 14px 20px; border-radius: var(--radius-btn); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 15px; }
        .alert-success { background: rgba(21, 128, 61, 0.2); color: var(--color-success); border: 1px solid var(--color-success); }
        .alert-danger { background: rgba(185, 28, 28, 0.18); color: var(--color-error); border: 1px solid var(--color-error); }

        /* Toast notifications (top-right) — modern, high-contrast style */
        .toast-container {
            position: fixed;
            top: 22px;
            right: 22px;
            z-index: 1400;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
            width: auto;
            max-width: calc(100% - 48px);
        }
        .toast {
            pointer-events: auto;
            min-width: 320px;
            max-width: 420px;
            color: white;
            border-radius: 12px;
            padding: 12px 14px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
            box-shadow: 0 12px 30px rgba(2,6,23,0.18);
            overflow: hidden;
            transform-origin: top right;
            animation: toast-slide-in 320ms cubic-bezier(.2,.9,.2,1);
        }
        .toast .toast-icon {
            width: 44px; height: 44px; border-radius: 10px; display:flex; align-items:center; justify-content:center; flex:0 0 44px; font-size:18px;
        }
        .toast .toast-content { flex: 1; min-width: 0; }
        .toast .toast-title { font-weight: 700; font-size: 14px; margin-bottom: 4px; }
        .toast .toast-message { font-size: 13px; opacity: 0.95; line-height:1.25; }
        .toast .toast-close { background: transparent; border: none; color: rgba(255,255,255,0.9); font-size: 18px; cursor: pointer; padding: 6px; margin-left: 8px; }
        .toast--success { background: linear-gradient(135deg, #059669 0%, #10B981 100%); }
        .toast--error { background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%); }
        .toast--info { background: linear-gradient(135deg, #0EA5E9 0%, #0284C7 100%); }
        .toast .toast-progress { height: 4px; width: 100%; background: rgba(255,255,255,0.12); border-radius: 2px; margin-top: 10px; overflow: hidden; }
        .toast .toast-progress > i { display:block; height:100%; background: rgba(255,255,255,0.9); width:100%; transform-origin: left; animation: progressBar linear forwards; }
        @keyframes progressBar { from { transform: scaleX(1); } to { transform: scaleX(0); } }
        @keyframes toast-slide-in { from { opacity:0; transform: translateY(-10px) scale(0.985); } to { opacity:1; transform: translateY(0) scale(1); } }
        @keyframes toast-slide-out { from { opacity:1; transform: translateY(0) scale(1); } to { opacity:0; transform: translateY(-8px) scale(0.985); } }

        /* Dashboard stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: var(--color-card-bg);
            border-radius: var(--radius-card);
            padding: 22px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(29, 78, 216, 0.2); }
        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: rgba(29, 78, 216, 0.18);
            color: var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .stat-icon.stat-icon--purple { background: var(--color-accent-purple-bg); color: var(--color-accent-purple); }
        .stat-icon.stat-icon--orange { background: rgba(194, 65, 12, 0.18); color: var(--color-warning); }
        .stat-icon.stat-icon--green { background: rgba(21, 128, 61, 0.18); color: var(--color-success); }
        .stat-content h3 { font-size: 14px; color: var(--color-text-secondary); font-weight: 500; margin-bottom: 4px; }
        .stat-content .stat-number { font-size: 30px; font-weight: 700; color: var(--color-text-primary); line-height: 1.2; }
        .stat-content .stat-desc { font-size: 13px; color: var(--color-text-secondary); }
        .stat-link { color: inherit; text-decoration: none; }
        .stat-link:hover { text-decoration: underline; }
        .quick-actions { display: flex; flex-wrap: wrap; gap: 12px; }

        .welcome-section { margin-bottom: 28px; }
        .welcome-section h2 { color: var(--color-text-primary); font-size: 1.625rem; font-weight: 700; margin-bottom: 6px; }
        .welcome-section p { color: var(--color-text-secondary); font-size: 16px; }

        .table-container {
            background: var(--color-card-bg);
            border-radius: var(--radius-card);
            padding: 24px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--color-border);
            margin-bottom: 28px;
        }
        .table-container h3 { color: var(--color-text-primary); font-size: 1.1rem; font-weight: 700; margin-bottom: 16px; display: flex; align-items: center; gap: 10px; }
        .table-container h3 i { color: var(--color-primary); }
        .table-container table { margin-bottom: 0; }
        .table-container th { background: var(--color-bg-main); }
        .table-container .view-link { color: var(--color-primary); text-decoration: none; font-weight: 600; }
        .table-container .view-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            body { padding: 0; }
            .app-container { min-height: 100vh; flex-direction: column; }
            /* On small screens the sidebar should be in normal flow */
            .sidebar { position: relative; width: 100%; height: auto; }
            .sidebar.collapsed { width: 100%; }
            .sidebar.collapsed .logo span, .sidebar.collapsed .sidebar-nav li a span { display: inline; }
            .main { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr; }
            .header, .content { padding-left: 20px; padding-right: 20px; }
        }
    </style>
    <link rel="stylesheet" href="assets/css/ui-modern.css">
    <script src="assets/js/ui-enhancements.js" defer></script>
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar.php'; ?>
        <div class="main">
            <div class="header">
                <div class="page-title">
                    <h1><?= htmlspecialchars($page_title) ?></h1>
                </div>
                <div class="user-info">
                    <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($current_user_name); ?> (<?= ucfirst($current_user_role ?? 'Guest'); ?>)</span>
                    <a href="index.php?page=logout" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('a.logout-link, a[href*="page=logout"]').forEach(function(el) {
                    el.addEventListener('click', function(e) {
                        if (!confirm('Are you sure you want to log out?')) {
                            e.preventDefault();
                        }
                    });
                });
            });
            </script>

            <div class="content">
                <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

                <script>
                (function(){
                    function showToast(message, options) {
                        options = options || {};
                        var type = options.type || 'success';
                        var title = options.title || (type === 'success' ? 'Success' : (type === 'error' ? 'Error' : 'Notice'));
                        var duration = typeof options.duration === 'number' ? options.duration : 5000;
                        var iconHTML = '';
                        if (options.icon) iconHTML = options.icon;
                        else if (type === 'success') iconHTML = '<i class="fas fa-check"></i>';
                        else if (type === 'error') iconHTML = '<i class="fas fa-times"></i>';
                        else iconHTML = '<i class="fas fa-info-circle"></i>';

                        var container = document.getElementById('toast-container');
                        if (!container) return;

                        var toast = document.createElement('div');
                        toast.className = 'toast toast--' + type;
                        toast.setAttribute('role','status');
                        toast.setAttribute('aria-live','polite');

                        var iconBox = document.createElement('div');
                        iconBox.className = 'toast-icon';
                        iconBox.innerHTML = iconHTML;

                        var content = document.createElement('div');
                        content.className = 'toast-content';
                        content.innerHTML = '<div class="toast-title">' + title + '</div>' +
                                            '<div class="toast-message">' + (message || '') + '</div>' +
                                            '<div class="toast-progress"><i></i></div>';

                        var closeBtn = document.createElement('button');
                        closeBtn.className = 'toast-close';
                        closeBtn.setAttribute('aria-label','Close notification');
                        closeBtn.innerHTML = '&times;';

                        toast.appendChild(iconBox);
                        toast.appendChild(content);
                        toast.appendChild(closeBtn);

                        // configure progress animation length
                        var progressEl = content.querySelector('.toast-progress > i');
                        progressEl.style.animationDuration = (duration / 1000) + 's';

                        container.appendChild(toast);

                        // remove after duration
                        var hideTimeout = setTimeout(function(){
                            toast.style.animation = 'toast-slide-out 220ms ease forwards';
                            setTimeout(function(){ toast.remove(); }, 240);
                        }, duration);

                        closeBtn.addEventListener('click', function(){
                            clearTimeout(hideTimeout);
                            toast.style.animation = 'toast-slide-out 220ms ease forwards';
                            setTimeout(function(){ toast.remove(); }, 240);
                        });

                        // return element for optional chaining
                        return toast;
                    }

                    window.showToast = showToast;
                    window.showSuccess = function(m, o){ return showToast(m, Object.assign({type:'success'}, o)); };
                    window.showError = function(m, o){ return showToast(m, Object.assign({type:'error'}, o)); };
                    window.showInfo = function(m, o){ return showToast(m, Object.assign({type:'info'}, o)); };
                })();
                </script>

                <?php if (isset($_SESSION['success'])): $__msg = $_SESSION['success']; unset($_SESSION['success']); ?>
                    <script>document.addEventListener('DOMContentLoaded', function(){ showToast(<?= json_encode($__msg) ?>, {type:'success', title:'Success', duration:5000}); });</script>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): $__err = $_SESSION['error']; unset($_SESSION['error']); ?>
                    <script>document.addEventListener('DOMContentLoaded', function(){ showToast(<?= json_encode($__err) ?>, {type:'error', title:'Error', duration:6000}); });</script>
                <?php endif; ?>