<link href="{{ parse_url(asset('css/fonts.css'), PHP_URL_PATH) }}" rel="stylesheet">
<style>
:root {
    color-scheme: light;
    --soft-canvas: #F8F9FA;
    --soft-surface: #FFFFFF;
    --soft-ink: #344767;
    --soft-muted: #67748E;
    --soft-border: #D2D6DA;
    --soft-line: #E9ECEF;
    --soft-shadow: 0 20px 27px 0 rgba(0, 0, 0, 0.05);
    --soft-shadow-sm: 0 4px 7px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.05);
    --soft-radius-xl: 16px;
    --soft-radius-lg: 12px;
    --soft-radius-md: 10px;
    --soft-grad-emerald: linear-gradient(135deg, #17AD37 0%, #98EC2D 100%);
    --soft-grad-indigo: linear-gradient(135deg, #7928CA 0%, #FF0080 100%);
    --soft-grad-info: linear-gradient(135deg, #2152FF 0%, #21D4FD 100%);
    --soft-grad-amber: linear-gradient(135deg, #F53939 0%, #FBCF33 100%);
    --soft-grad-dark: linear-gradient(135deg, #141727 0%, #3A416F 100%);
}
*, *::before, *::after { box-sizing: border-box; }
body {
    margin: 0;
    background: var(--soft-canvas);
    color: var(--soft-ink);
    font-family: "Plus Jakarta Sans", "Inter", "Noto Nastaliq Urdu", "Noto Naskh Arabic", Tahoma, "Segoe UI", Arial, sans-serif;
    font-size: 14px;
    line-height: 1.55;
    -webkit-font-smoothing: antialiased;
}
.tabular-nums, .metric-value, .kpi-value, .soft-kpi-value, .balance, .detail-value, .item-line-total, .line-total {
    font-variant-numeric: tabular-nums;
}
.skip-link {
    position: fixed; top: 8px; left: 8px; z-index: 2000;
    transform: translateY(-160%); background: #fff; color: var(--soft-ink);
    padding: 10px 16px; border-radius: 10px; box-shadow: var(--soft-shadow-sm); font-weight: 700;
}
.skip-link:focus { transform: translateY(0); }

/* Layout Shell & Sidebar */
.shell { min-height: 100vh; }
.sidebar {
    position: fixed; inset: 0 auto 0 0; width: 256px; z-index: 1030;
    background: var(--soft-canvas); border-right: 0;
    padding: 20px 14px 16px; display: flex; flex-direction: column; overflow-y: auto;
    scrollbar-width: thin; scrollbar-color: rgba(103,116,142,.22) transparent;
}
.brand {
    display: flex; align-items: center; gap: 12px; padding: 6px 12px 18px;
    margin-bottom: 8px; border-bottom: 1px solid rgba(210, 214, 218, 0.55);
    color: var(--soft-ink); font-size: 16px; font-weight: 800; letter-spacing: -0.02em; text-decoration: none;
}
.brandmark {
    width: 36px; height: 36px; border-radius: 10px; flex: 0 0 36px;
    background: var(--soft-grad-dark); color: #fff; display: grid; place-items: center;
    font-size: 16px; box-shadow: 0 4px 10px rgba(20, 23, 39, 0.18);
}
.brand small { color: var(--soft-muted) !important; font-size: 10px !important; font-weight: 600; letter-spacing: 0.04em !important; }
.nav-label {
    font-size: 11px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.08em; color: var(--soft-muted); padding: 14px 12px 6px; opacity: 0.85;
}
.side-link {
    display: flex; align-items: center; gap: 11px; padding: 8px 12px; margin: 2px 0;
    border-radius: 12px; color: var(--soft-muted); text-decoration: none;
    font-size: 13px; font-weight: 600; transition: all 0.18s ease;
}
.side-link .side-icon {
    width: 32px; height: 32px; flex: 0 0 32px; border-radius: 8px;
    background: var(--soft-surface); color: var(--soft-ink);
    display: grid; place-items: center; font-size: 14px;
    box-shadow: 0 4px 7px -1px rgba(0,0,0,0.06), 0 2px 4px -1px rgba(0,0,0,0.03);
    transition: all 0.18s ease;
}
.side-link:hover { color: var(--soft-ink); background: rgba(255, 255, 255, 0.65); }
.side-link.active {
    background: var(--soft-surface); color: var(--soft-ink); font-weight: 700;
    box-shadow: var(--soft-shadow);
}
.side-link.active .side-icon {
    background: var(--soft-grad-indigo); color: #fff;
    box-shadow: 0 6px 14px rgba(121, 40, 202, 0.25);
}
.nav-badge {
    margin-left: auto; min-width: 22px; padding: 2px 7px; border-radius: 8px;
    background: #E0F2FE; color: #0369A1; font-size: 10px; font-weight: 700; text-align: center;
    font-variant-numeric: tabular-nums;
}
.nav-badge-amber { background: #FEF3C7; color: #92400E; }
.side-foot {
    margin-top: auto; padding: 14px 6px 2px; border-top: 1px solid rgba(210, 214, 218, 0.55);
    color: var(--soft-muted); font-size: 12px;
}
.side-foot-card {
    background: var(--soft-surface); border-radius: 12px; padding: 10px 12px;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04); display: flex; align-items: center; gap: 10px;
}

/* Main Content & Frosted Topbar */
.main { margin-left: 256px; min-height: 100vh; padding-top: 12px; }
.topbar {
    position: sticky; top: 12px; z-index: 900; height: 66px;
    margin: 0 clamp(16px, 2.5vw, 32px); padding: 0 20px;
    background: rgba(255, 255, 255, 0.82); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.65); border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
}
.topbar-left, .topbar-actions, .header-actions, .breadcrumb { display: flex; align-items: center; }
.topbar-left { gap: 14px; min-width: 0; }
.breadcrumb { margin: 0; gap: 8px; color: var(--soft-muted); font-size: 12.5px; font-weight: 500; white-space: nowrap; }
.breadcrumb .bi-chevron-right { font-size: 10px; color: #A0AEC0; }
.breadcrumb strong { color: var(--soft-ink); font-weight: 700; overflow: hidden; text-overflow: ellipsis; max-width: 260px; }
.topbar-actions { justify-content: flex-end; gap: 12px; flex: 1; }
.global-search {
    display: flex; align-items: center; gap: 8px; width: min(34vw, 340px); height: 40px;
    padding: 0 12px 0 14px; border: 1px solid var(--soft-border); border-radius: 999px;
    background: #FFFFFF; transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.global-search:focus-within { border-color: #7928CA; box-shadow: 0 0 0 3px rgba(121, 40, 202, 0.12); }
.global-search .search-icon { color: var(--soft-muted); font-size: 13px; }
.global-search input { width: 100%; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--soft-ink); font: inherit; font-size: 13px; }
.global-search kbd {
    padding: 2px 6px; border: 1px solid var(--soft-line); border-radius: 6px;
    background: var(--soft-canvas); color: var(--soft-muted); font-family: inherit; font-size: 10px; font-weight: 600;
}
.header-actions { gap: 8px; }
.icon-button {
    position: relative; display: grid; width: 38px; height: 38px; place-items: center;
    border: 0; border-radius: 10px; background: var(--soft-canvas); color: var(--soft-ink);
    font-size: 16px; text-decoration: none; transition: all 0.15s ease;
}
.icon-button:hover { background: #E9ECEF; color: var(--soft-ink); }
.notification-dot {
    position: absolute; top: -4px; right: -4px; min-width: 18px; height: 18px; padding: 0 5px;
    border: 2px solid #fff; border-radius: 99px; background: #EA0606; color: #fff;
    font-size: 9px; font-weight: 800; line-height: 14px; text-align: center;
}
.profile-pill {
    display: flex; align-items: center; gap: 9px; padding: 4px 12px 4px 5px;
    border: 1px solid var(--soft-line); border-radius: 999px; background: #fff; color: var(--soft-ink);
}
.profile-avatar {
    display: grid; width: 30px; height: 30px; place-items: center; border-radius: 50%;
    background: var(--soft-grad-info); color: #fff; font-size: 12px; font-weight: 800;
}
.profile-copy { display: grid; line-height: 1.2; text-align: left; }
.profile-copy strong { max-width: 135px; overflow: hidden; font-size: 12px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.profile-copy small { color: var(--soft-muted); font-size: 10px; font-weight: 600; }
.profile-menu { min-width: 210px; border: 0; border-radius: 14px; box-shadow: var(--soft-shadow); padding: 8px 0; }
.content { padding: 24px clamp(16px, 2.5vw, 32px) 52px; max-width: 1580px; margin: 0 auto; }

/* Page Headings & Buttons */
.heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
.heading h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.025em; color: var(--soft-ink); margin: 0 0 3px; }
.heading p { color: var(--soft-muted); font-size: 13.5px; margin: 0; }
.quick { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.heading .quick .status { min-height: 40px; padding: 0 14px; border-radius: 10px; font-size: 11.5px; }
.heading .quick .btn { white-space: nowrap; padding: 9px 16px; }

.btn {
    border-radius: 10px; font-size: 13px; font-weight: 700; padding: 9px 18px;
    min-height: 40px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    transition: transform 0.14s ease, box-shadow 0.18s ease, background-color 0.15s ease;
}
.btn-sm { min-height: 32px; padding: 5px 12px; font-size: 12px; border-radius: 8px; }
.btn:active { transform: scale(0.98); }
.btn-primary {
    background: var(--soft-grad-indigo); border: 0; color: #fff;
    box-shadow: 0 4px 12px rgba(121, 40, 202, 0.24);
}
.btn-primary:hover, .btn-primary:focus {
    background: linear-gradient(135deg, #6820B3 0%, #E00070 100%); color: #fff;
    box-shadow: 0 6px 16px rgba(121, 40, 202, 0.32);
}
.btn-success {
    background: var(--soft-grad-emerald); border: 0; color: #fff;
    box-shadow: 0 4px 12px rgba(23, 173, 55, 0.24);
}
.btn-danger {
    background: linear-gradient(135deg, #EA0606 0%, #FF667C 100%); border: 0; color: #fff;
    box-shadow: 0 4px 12px rgba(234, 6, 6, 0.22);
}
.btn-outline-primary {
    border: 1px solid #7928CA; color: #7928CA; background: transparent;
}
.btn-outline-primary:hover { background: rgba(121, 40, 202, 0.08); border-color: #7928CA; color: #6820B3; }
.btn-outline-secondary {
    border: 1px solid var(--soft-border); color: var(--soft-ink); background: #fff;
}
.btn-outline-secondary:hover { background: var(--soft-canvas); border-color: #B8C0CC; color: var(--soft-ink); }
.btn-light { background: #F1F3F5; border: 0; color: var(--soft-ink); }
.btn-light:hover { background: #E9ECEF; color: var(--soft-ink); }

/* Floating Cards (Zero harsh gray borders) */
.card, .panel-card {
    background: var(--soft-surface); border: 0 !important; border-radius: var(--soft-radius-xl);
    box-shadow: var(--soft-shadow); overflow: hidden;
}
.card-head, .panel-heading {
    padding: 20px 24px 14px; display: flex; justify-content: space-between; align-items: center; gap: 12px;
}
.card-body { padding: 0 24px 22px; }
.section-title, .panel-heading h3 { font-size: 16px; font-weight: 700; color: var(--soft-ink); margin: 0; letter-spacing: -0.01em; }
.section-sub, .panel-heading p { font-size: 12.5px; color: var(--soft-muted); margin: 2px 0 0; }

/* Soft UI Compact Horizontal KPI Cards */
.soft-grad-emerald { background: var(--soft-grad-emerald); }
.soft-grad-indigo { background: var(--soft-grad-indigo); }
.soft-grad-info { background: var(--soft-grad-info); }
.soft-grad-amber { background: var(--soft-grad-amber); }
.soft-grad-dark { background: var(--soft-grad-dark); }

.soft-kpi {
    padding: 20px 22px; height: 100%; transition: transform 0.16s ease, box-shadow 0.16s ease;
    color: inherit;
}
a.soft-kpi:hover { transform: translateY(-2px); box-shadow: 0 24px 32px 0 rgba(0, 0, 0, 0.08); color: inherit; }
.soft-kpi-body { display: flex; align-items: center; justify-content: space-between; gap: 16px; height: 100%; }
.soft-kpi-copy { min-width: 0; flex: 1; }
.soft-kpi-label {
    display: block; font-size: 12px; font-weight: 700; color: var(--soft-muted);
    text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 4px;
}
.soft-kpi-value {
    font-size: 22px; font-weight: 800; color: var(--soft-ink); letter-spacing: -0.02em;
    line-height: 1.2; overflow-wrap: anywhere;
}
.soft-kpi-note { font-size: 11.5px; color: var(--soft-muted); margin-top: 4px; font-weight: 500; }
.soft-kpi-icon {
    width: 48px; height: 48px; flex: 0 0 48px; border-radius: 12px;
    display: grid; place-items: center; color: #fff; font-size: 20px;
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.12);
}

/* Legacy .metric class fallback (for any direct .metric usage) */
.card.metric { padding: 20px 22px; height: 100%; min-height: 0; }
.metric-top { display: flex; justify-content: space-between; align-items: center; color: var(--soft-muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; gap: 10px; }
.metric-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; color: #fff; box-shadow: 0 6px 14px rgba(0,0,0,0.1); }
.metric-value { font-size: 22px; font-weight: 800; color: var(--soft-ink); letter-spacing: -0.02em; margin-top: 6px; line-height: 1.2; }
.metric-note { font-size: 11.5px; color: var(--soft-muted); margin-top: 4px; }
.tint-blue { background: var(--soft-grad-info); color: #fff; }
.tint-teal, .tint-green { background: var(--soft-grad-emerald); color: #fff; }
.tint-amber { background: var(--soft-grad-amber); color: #fff; }
.tint-purple { background: var(--soft-grad-indigo); color: #fff; }

/* Tables */
.table-wrap { overflow-x: auto; }
.table { margin: 0; vertical-align: middle; width: 100%; }
.table thead th {
    background: transparent; color: var(--soft-muted); text-transform: uppercase;
    letter-spacing: 0.06em; font-size: 11px; font-weight: 700;
    padding: 12px 18px; border-bottom: 1px solid var(--soft-line); white-space: nowrap;
}
.table tbody td {
    padding: 14px 18px; font-size: 13.5px; color: var(--soft-ink);
    border-bottom: 1px solid #F1F3F5; font-variant-numeric: tabular-nums;
}
.table tbody tr:last-child td { border-bottom: 0; }
.table tbody tr:hover { background: #FAFBFC; }
.table a, .party-link { color: #5E2CED; text-decoration: none; font-weight: 700; }
.table a:hover, .party-link:hover { text-decoration: underline; }
.balance { font-weight: 700; color: var(--soft-ink); }

/* Soft UI Pastel Status Badges (No dot pseudo-element) */
.status {
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 8px; padding: 5px 10px; font-size: 11px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.05em; white-space: nowrap;
    background: #F1F3F5; color: var(--soft-muted);
}
.status:before { display: none !important; content: none !important; }
.status.Delivered, .status.Paid, .status.Present, .status.Active { background: #DCFCE7; color: #166534; }
.status.Pending, .status.Partially, .status.Unpaid { background: #FEF3C7; color: #92400E; }
.status.In-Production, .status.Ready-for-Delivery, .status.Checked-In { background: #E0F2FE; color: #075985; }
.status.Cancelled, .status.Absent, .status.Inactive { background: #FEE2E2; color: #991B1B; }

.pill {
    display: inline-block; background: #F1F3F5; color: var(--soft-ink);
    border-radius: 8px; padding: 4px 9px; font-size: 11.5px; font-weight: 700;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

/* Form Controls & Filters */
.filters { padding: 18px 22px; border-bottom: 1px solid #F1F3F5; gap: 12px; }
.form-label { font-size: 12px; font-weight: 700; color: var(--soft-ink); margin-bottom: 6px; }
.form-control, .form-select {
    min-height: 42px; border: 1px solid var(--soft-border); border-radius: 12px;
    padding: 9px 14px; font-size: 13.5px; color: var(--soft-ink); background-color: #FFFFFF;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.form-control-sm, .form-select-sm { min-height: 36px; border-radius: 10px; padding: 6px 12px; font-size: 13px; }
.form-control:focus, .form-select:focus {
    border-color: #7928CA; box-shadow: 0 0 0 3px rgba(121, 40, 202, 0.14);
}
.input-group-text { border-color: var(--soft-border); border-radius: 12px; background: #FFFFFF; color: var(--soft-muted); }
.detail-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--soft-muted); display: block; }
.detail-value { font-size: 14.5px; font-weight: 700; color: var(--soft-ink); margin-top: 3px; }
.notice {
    font-size: 12.5px; color: #92400E; background: #FEF3C7; border: 0;
    border-radius: 12px; padding: 12px 16px; font-weight: 500;
}
.alert { border: 0; border-radius: 14px; padding: 14px 18px; font-size: 13.5px; font-weight: 600; box-shadow: 0 8px 20px rgba(0,0,0,0.04); }
.alert-success { background: #DCFCE7; color: #166534; }
.alert-danger { background: #FEE2E2; color: #991B1B; }
.app-toast-container { z-index: 3000; width: min(460px, calc(100vw - 1.5rem)); display: flex; flex-direction: column; gap: 14px; }
.app-toast { width: 100%; max-width: none; border: 0; border-radius: 4px; color: #fff; box-shadow: 0 8px 22px rgba(15, 23, 42, 0.22); }
.app-toast .toast-body { display: flex; align-items: center; gap: 14px; padding: 18px 20px; font-size: 14px; font-weight: 600; line-height: 1.45; }
.app-toast-icon { flex: 0 0 auto; font-size: 23px; line-height: 1; }
.app-toast .btn-close { flex: 0 0 auto; margin: 0 16px 0 0; filter: invert(1) grayscale(100%) brightness(200%); opacity: .85; }
.app-toast-info { background: #A800B7; }
.app-toast-success { background: #4CAF50; }
.app-toast-warning { background: #FF9800; }
.app-toast-error { background: #E51C23; }
.modal,
.modal-dialog,
.modal-content,
.modal-content * {
    pointer-events: auto;
}
.modal {
    z-index: 1055;
}
.modal-dialog {
    z-index: 1056;
}
.modal-content { border: 0; border-radius: 18px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.2); }
.modal-header, .modal-footer { border-color: #F1F3F5; padding: 18px 24px; }
.modal-backdrop { z-index: 1040; }
.page-link { font-size: 12.5px; font-weight: 600; color: var(--soft-ink); border-radius: 8px !important; margin: 0 2px; border: 1px solid #E9ECEF; }
.page-item.active .page-link { background: var(--soft-grad-indigo); border-color: transparent; color: #fff; }

/* Soft Empty State */
.soft-empty, .empty { padding: 40px 20px; text-align: center; color: var(--soft-muted); }
.soft-empty-icon, .empty > i {
    width: 52px; height: 52px; margin: 0 auto 12px; border-radius: 14px;
    background: #F1F3F5; color: var(--soft-muted); display: grid; place-items: center; font-size: 22px;
}
.soft-empty-title { font-size: 15px; font-weight: 700; color: var(--soft-ink); margin: 0 0 4px; }
.soft-empty-text, .empty p { font-size: 13px; color: var(--soft-muted); margin: 0; }

/* Dashboard Specific Panels */
.hero-banner {
    display: flex; align-items: center; justify-content: space-between; gap: 24px;
    margin-bottom: 24px; padding: 26px 30px; border-radius: 16px;
    background: var(--soft-grad-dark); color: #fff;
    box-shadow: 0 20px 27px 0 rgba(20, 23, 39, 0.14);
}
.hero-date { margin-bottom: 6px; color: rgba(255,255,255,0.75); font-size: 12px; font-weight: 600; }
.hero-banner h1 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
.hero-banner p { margin: 0; color: rgba(255,255,255,0.82); font-size: 13.5px; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; }
.hero-primary { background: var(--soft-grad-indigo); border: 0; color: #fff; box-shadow: 0 6px 18px rgba(255,0,128,0.28); }
.hero-primary:hover { color: #fff; opacity: 0.95; }
.hero-secondary { background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.25); color: #fff; }
.hero-secondary:hover { background: rgba(255,255,255,0.22); color: #fff; }

.section-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin: 22px 0 14px; }
.section-heading h2 { margin: 2px 0 0; font-size: 17px; font-weight: 800; color: var(--soft-ink); letter-spacing: -0.015em; }
.eyebrow { color: #7928CA; font-size: 10.5px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; }
.live-indicator { display: flex; align-items: center; gap: 6px; color: var(--soft-muted); font-size: 11.5px; font-weight: 600; }
.live-indicator i, .dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #17AD37; }
.dot-green { background: #17AD37; }
.dot-amber { background: #F59E0B; }
.dot-red { background: #EA0606; }

.dashboard-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.dashboard-kpi {
    display: flex; min-width: 0; flex-direction: column; justify-content: space-between;
    padding: 18px 20px 14px; border: 0; border-radius: 16px;
    background: var(--soft-surface); color: inherit; text-decoration: none;
    box-shadow: var(--soft-shadow); transition: transform 0.16s ease, box-shadow 0.16s ease;
}
.dashboard-kpi:hover { transform: translateY(-2px); box-shadow: 0 24px 34px 0 rgba(0,0,0,0.08); color: inherit; }
.kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.kpi-icon {
    width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center;
    font-size: 18px; color: #fff; box-shadow: 0 6px 14px rgba(0,0,0,0.12);
}
.kpi-tag { padding: 4px 8px; border-radius: 8px; background: #DCFCE7; color: #166534; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.tag-today { background: #E0F2FE; color: #075985; }
.tag-warning { background: #FEF3C7; color: #92400E; }
.tag-live { background: #DCFCE7; color: #166534; }
.kpi-label { margin-top: 12px; color: var(--soft-muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }
.kpi-value { margin-top: 2px; color: var(--soft-ink); font-size: 22px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.2; }
.kpi-note { margin-top: 3px; color: var(--soft-muted); font-size: 11.5px; }
.kpi-breakdown {
    display: flex; justify-content: space-between; gap: 8px; margin-top: 12px;
    padding-top: 10px; border-top: 1px solid #F1F3F5; color: var(--soft-muted); font-size: 11px; font-weight: 600;
}
.kpi-breakdown span { display: flex; align-items: center; gap: 5px; min-width: 0; }
.kpi-breakdown .dot { flex: 0 0 6px; width: 6px; height: 6px; }

.queue-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.95fr); gap: 18px; }
.analytics-grid { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr); gap: 18px; }
.panel-icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; background: var(--soft-grad-info); color: #fff; font-size: 16px; flex: 0 0 38px; }
.panel-icon-danger { background: var(--soft-grad-amber); }
.invoice-list, .alert-list { padding: 0 18px 16px; }
.invoice-row { display: flex; align-items: center; gap: 12px; padding: 12px 10px; border-top: 1px solid #F1F3F5; border-radius: 10px; color: inherit; text-decoration: none; }
.invoice-row:hover { background: #F8F9FA; color: inherit; }
.queue-avatar { display: grid; flex: 0 0 36px; width: 36px; height: 36px; place-items: center; border-radius: 10px; background: #E0F2FE; color: #075985; font-size: 11px; font-weight: 800; }
.avatar-amber { background: #FEF3C7; color: #92400E; }
.invoice-info { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 2px; }
.invoice-info strong, .alert-copy strong { overflow: hidden; color: var(--soft-ink); font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
.invoice-info small, .alert-copy small { color: var(--soft-muted); font-size: 11.5px; }
.invoice-paid { display: flex; align-items: center; gap: 6px; color: var(--soft-muted); font-size: 11px; font-variant-numeric: tabular-nums; }
.invoice-total { display: flex; align-items: flex-end; flex-direction: column; gap: 4px; white-space: nowrap; font-variant-numeric: tabular-nums; }
.invoice-total strong { font-size: 13px; color: var(--soft-ink); }
.shipment-alert { display: flex; align-items: center; gap: 12px; margin: 0 0 10px; padding: 12px 14px; border-radius: 12px; background: #FFF5F5; }
.alert-icon { display: grid; flex: 0 0 36px; width: 36px; height: 36px; place-items: center; border-radius: 10px; background: #FEE2E2; color: #991B1B; }
.alert-copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.alert-tag { align-self: flex-start; padding: 3px 8px; border-radius: 6px; background: #FEE2E2; color: #991B1B; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.btn-resolve { min-height: 32px; padding: 5px 12px; border: 1px solid #FCA5A5; background: #fff; color: #991B1B; font-size: 11.5px; border-radius: 8px; }
.btn-resolve:hover { background: #FEE2E2; color: #7F1D1D; }
.queue-empty { display: flex; min-height: 96px; align-items: center; justify-content: center; gap: 8px; color: var(--soft-muted); font-size: 13px; }
.queue-empty i { color: #17AD37; font-size: 18px; }
.text-link { color: #7928CA; font-size: 12.5px; font-weight: 700; text-decoration: none; }
.text-link:hover { color: #5E2CED; }
.period-switch { display: flex; gap: 3px; padding: 4px; border-radius: 10px; background: var(--soft-canvas); }
.period-toggle { padding: 5px 10px; border-radius: 8px; color: var(--soft-muted); font-size: 11.5px; font-weight: 700; text-decoration: none; }
.period-toggle.active { background: #fff; color: var(--soft-ink); box-shadow: 0 2px 6px rgba(0,0,0,0.06); }
.bar-chart { display: flex; height: 155px; align-items: flex-end; justify-content: space-around; gap: 12px; padding: 10px 24px 0; }
.bar-column { display: flex; height: 100%; min-width: 24px; flex: 1; align-items: center; flex-direction: column; justify-content: flex-end; gap: 8px; }
.bar-track { display: flex; width: min(36px, 100%); height: 100%; align-items: flex-end; justify-content: center; border-radius: 10px; background: #F1F3F5; }
.bar-fill { width: 100%; min-height: 6px; border-radius: 10px; background: var(--soft-grad-info); }
.bar-label { color: var(--soft-muted); font-size: 11px; font-weight: 600; }
.chart-footnote { display: flex; justify-content: space-between; gap: 8px; margin: 14px 24px 16px; padding-top: 12px; border-top: 1px solid #F1F3F5; color: var(--soft-muted); font-size: 11.5px; font-weight: 600; }
.chart-footnote a { color: #2152FF; font-weight: 700; text-decoration: none; }
.status-chart-wrap { display: flex; align-items: center; justify-content: center; gap: 28px; min-height: 195px; padding: 10px 22px 20px; }
.status-donut { display: grid; width: 136px; height: 136px; flex: 0 0 136px; place-items: center; border-radius: 50%; }
.status-donut > div { display: flex; width: 92px; height: 92px; align-items: center; justify-content: center; flex-direction: column; border-radius: 50%; background: var(--soft-surface); }
.status-donut strong { font-size: 22px; font-weight: 800; color: var(--soft-ink); line-height: 1.1; font-variant-numeric: tabular-nums; }
.status-donut span { color: var(--soft-muted); font-size: 11px; }
.status-legend { display: grid; min-width: 155px; gap: 9px; }
.status-legend > div { display: grid; grid-template-columns: 9px 1fr auto; align-items: center; gap: 8px; font-size: 12px; }
.status-legend i { width: 8px; height: 8px; border-radius: 50%; }
.status-legend span { color: var(--soft-muted); font-weight: 600; }
.status-legend strong { font-size: 12px; color: var(--soft-ink); font-variant-numeric: tabular-nums; }
.recent-orders-panel { margin-top: 18px; }
.quick-customer { border: 1px solid var(--soft-line); border-radius: 12px; padding: 12px 14px; background: var(--soft-canvas); }
.quick-customer summary { cursor: pointer; font-weight: 700; color: #7928CA; font-size: 13px; }
.quick-customer[open] summary { margin-bottom: 10px; }
.employee-card:hover { transform: translateY(-2px); box-shadow: 0 24px 34px 0 rgba(0,0,0,0.08) !important; }
.soft-dropzone {
    border: 2px dashed #D2D6DA; border-radius: 16px; background: #F8F9FA;
    padding: 22px 18px; text-align: center; cursor: pointer;
    transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
}
.soft-dropzone:hover, .soft-dropzone.is-dragover {
    border-color: #7928CA; background: rgba(121, 40, 202, 0.04);
    box-shadow: 0 0 0 3px rgba(121, 40, 202, 0.08);
}
.soft-dropzone.is-invalid { border-color: #DC2626; background: #FEF2F2; }
.soft-dropzone-icon {
    width: 48px; height: 48px; border-radius: 14px; margin: 0 auto 10px;
    background: var(--soft-grad-indigo); color: #fff; font-size: 20px;
    display: inline-flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 14px rgba(121, 40, 202, 0.22);
}
.soft-dropzone-preview {
    border: 1px solid var(--soft-border); border-radius: 16px; background: #F8F9FA;
    padding: 14px; display: flex; align-items: center; gap: 14px; text-align: left;
}
.soft-dropzone-thumb {
    width: 68px; height: 68px; border-radius: 12px; object-fit: cover; flex-shrink: 0;
    background: #FFFFFF; box-shadow: 0 4px 10px rgba(0,0,0,0.06);
}
.mobile-toggle { display: none; }

/* Dark Mode Override */
body.dark-mode {
    --soft-canvas: #111827;
    --soft-surface: #1E293B;
    --soft-ink: #F1F5F9;
    --soft-muted: #94A3B8;
    --soft-border: #334155;
    --soft-line: #334155;
    color-scheme: dark;
}
body.dark-mode .topbar { background: rgba(30, 41, 59, 0.85); border-color: rgba(51, 65, 85, 0.8); }
body.dark-mode .global-search, body.dark-mode .form-control, body.dark-mode .form-select, body.dark-mode .input-group-text, body.dark-mode .profile-pill, body.dark-mode .btn-outline-secondary, body.dark-mode .soft-dropzone, body.dark-mode .soft-dropzone-preview {
    background-color: #0F172A; color: var(--soft-ink); border-color: #334155;
}
body.dark-mode .icon-button, body.dark-mode .btn-light, body.dark-mode .period-switch, body.dark-mode .bar-track, body.dark-mode .soft-empty-icon, body.dark-mode .pill {
    background: #0F172A; color: var(--soft-ink);
}
body.dark-mode .table tbody tr:hover, body.dark-mode .invoice-row:hover { background: rgba(255,255,255,0.03); }
body.dark-mode .table tbody td, body.dark-mode .table thead th, body.dark-mode .filters { border-color: #334155; }
body.dark-mode .side-link .side-icon { background: #1E293B; color: #E2E8F0; }
body.dark-mode .side-link:hover { background: rgba(30, 41, 59, 0.65); }
body.dark-mode .modal-content { background: #1E293B; color: var(--soft-ink); }
body.dark-mode .bg-light { background-color: #0F172A !important; color: var(--soft-ink) !important; }
body.dark-mode .text-dark { color: #F1F5F9 !important; }

/* Responsive */
@media (max-width: 1200px) {
    .dashboard-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .queue-grid, .analytics-grid { grid-template-columns: 1fr; }
}
@media (max-width: 991px) {
    .sidebar { width: 272px; transform: translateX(-105%); box-shadow: 12px 0 30px rgba(0,0,0,0.16); transition: transform 0.2s ease; }
    .sidebar.show { transform: translateX(0); }
    .main { margin-left: 0; padding-top: 10px; }
    .mobile-toggle { display: inline-flex; width: 38px; height: 38px; padding: 0; }
    .topbar { margin: 0 14px; padding: 0 14px; }
    .content { padding: 20px 14px 40px; }
    .global-search { width: min(44vw, 280px); }
    body:has(.sidebar.show)::after { content: ""; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1000; }
}
@media (max-width: 575px) {
    .topbar { height: auto; min-height: 60px; padding: 8px 12px; gap: 8px; }
    .breadcrumb span:first-of-type, .breadcrumb .bi-chevron-right:first-of-type, .profile-copy { display: none; }
    .global-search { width: 100%; max-width: none; height: 36px; }
    .global-search kbd { display: none; }
    .dashboard-grid { grid-template-columns: 1fr; }
    .hero-banner { flex-direction: column; align-items: flex-start; padding: 20px; }
    .heading { flex-direction: column; align-items: stretch; }
    .heading .quick .btn { width: 100%; }
}
@media print {
    .sidebar, .topbar, .hero-actions, .period-switch { display: none !important; }
    .main { margin: 0; padding: 0; }
    .content { max-width: none; padding: 0; }
    .card, .panel-card, .dashboard-kpi { box-shadow: none !important; border: 1px solid #E5E7EB !important; }
}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('themeToggle');
    const icon = toggle?.querySelector('i');
    const applyTheme = theme => {
        document.body.classList.toggle('dark-mode', theme === 'dark');
        if (icon) icon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        if (toggle) toggle.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    };
    const storedTheme = localStorage.getItem('factory-theme');
    applyTheme(storedTheme === 'dark' ? 'dark' : 'light');
    toggle?.addEventListener('click', () => {
        const theme = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
        localStorage.setItem('factory-theme', theme);
        applyTheme(theme);
    });
});
</script>
