<?php /* DPWH Analytics Panel — analytics_panel.php */ ?>
<style>
/* ── DPWH ANALYTICS PANEL ── */
.dp { font-family:'Inter',sans-serif; margin-bottom:16px; }

/* HEADER */
.dp-hd {
    display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;
    background:linear-gradient(135deg,#071A33 0%,#0A2342 55%,#13427C 100%);
    border-radius:14px 14px 0 0; padding:14px 20px; position:relative; overflow:hidden;
}
.dp-hd::after {
    content:''; position:absolute; top:-50px; right:-50px;
    width:160px; height:160px; border-radius:50%;
    background:radial-gradient(circle,rgba(245,166,35,.15) 0%,transparent 70%); pointer-events:none;
}
.dp-hd-l { display:flex; align-items:center; gap:12px; }
.dp-hd-ico {
    width:40px; height:40px; border-radius:11px; flex-shrink:0;
    background:linear-gradient(135deg,#F5A623,#E8920E);
    display:flex; align-items:center; justify-content:center; font-size:17px; color:#fff;
    box-shadow:0 6px 16px -4px rgba(245,166,35,.5);
}
.dp-hd-t { font-family:'Plus Jakarta Sans',sans-serif; font-size:15px; font-weight:800; color:#fff; line-height:1.2; }
.dp-hd-s { font-size:10.5px; color:rgba(255,255,255,.45); margin-top:2px; }
.dp-hd-r { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.dp-live { display:flex; align-items:center; gap:5px; background:rgba(22,163,74,.2); border:1px solid rgba(22,163,74,.3); border-radius:20px; padding:4px 10px; font-size:9.5px; font-weight:800; color:#4ade80; letter-spacing:.8px; text-transform:uppercase; }
.dp-live-dot { width:6px; height:6px; background:#4ade80; border-radius:50%; animation:dpPulse 1.6s infinite; }
@keyframes dpPulse { 0%,100%{box-shadow:0 0 0 0 rgba(74,222,128,.5)} 50%{box-shadow:0 0 0 5px rgba(74,222,128,0)} }
.dp-tabs { display:flex; gap:2px; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); border-radius:9px; padding:2px; }
.dp-tab { padding:5px 11px; background:transparent; border:none; border-radius:7px; color:rgba(255,255,255,.5); font-family:'Inter',sans-serif; font-size:11.5px; font-weight:600; cursor:pointer; transition:all .15s ease; }
.dp-tab:hover { color:#fff; background:rgba(255,255,255,.1); }
.dp-tab.on { background:linear-gradient(135deg,#F5A623,#E8920E); color:#fff; box-shadow:0 3px 10px -3px rgba(245,166,35,.5); }
.dp-refresh { display:flex; align-items:center; gap:5px; padding:6px 12px; background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.14); border-radius:8px; color:rgba(255,255,255,.8); font-family:'Inter',sans-serif; font-size:11.5px; font-weight:600; cursor:pointer; transition:all .15s ease; }
.dp-refresh:hover { background:rgba(255,255,255,.18); color:#fff; }
.dp-refresh.spin i { animation:dpSpin .7s linear infinite; }
@keyframes dpSpin { to{transform:rotate(360deg)} }

/* KPI STRIP */
.dp-kpis {
    display:grid; grid-template-columns:repeat(6,1fr); gap:0;
    background:#fff; border:1px solid var(--gray-200); border-top:none;
}
@media(max-width:1200px){.dp-kpis{grid-template-columns:repeat(3,1fr)}}
@media(max-width:700px){.dp-kpis{grid-template-columns:repeat(2,1fr)}}
.dp-kpi {
    padding:13px 16px; border-right:1px solid var(--gray-200); border-bottom:1px solid var(--gray-200);
    position:relative; overflow:hidden; transition:background .15s; cursor:default;
}
.dp-kpi:last-child { border-right:none; }
.dp-kpi:hover { background:var(--gray-100); }
.dp-kpi::after { content:''; position:absolute; bottom:0; left:0; right:0; height:2px; opacity:0; transition:opacity .15s; }
.dp-kpi:hover::after { opacity:1; }
.dp-k-bl::after{background:#1C5AA6} .dp-k-nv::after{background:#071A33} .dp-k-gr::after{background:#16A34A}
.dp-k-am::after{background:#D97706} .dp-k-rd::after{background:#DC2626} .dp-k-tl::after{background:#0891B2}
.dp-kpi-lbl { font-size:9.5px; font-weight:700; text-transform:uppercase; letter-spacing:.7px; color:var(--gray-400); margin-bottom:4px; }
.dp-kpi-num { font-family:'Plus Jakarta Sans',sans-serif; font-size:24px; font-weight:800; line-height:1; animation:dpUp .4s ease both; }
.dp-k-bl .dp-kpi-num{color:#1C5AA6} .dp-k-gr .dp-kpi-num{color:#16A34A} .dp-k-am .dp-kpi-num{color:#D97706}
.dp-k-rd .dp-kpi-num{color:#DC2626} .dp-k-tl .dp-kpi-num{color:#0891B2} .dp-k-nv .dp-kpi-num{color:#071A33}
.dp-kpi-sub { font-size:10px; color:var(--gray-400); margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.dp-kpi-ico { position:absolute; right:12px; top:10px; font-size:18px; opacity:.08; }
.dp-k-bl .dp-kpi-ico{color:#1C5AA6} .dp-k-gr .dp-kpi-ico{color:#16A34A} .dp-k-am .dp-kpi-ico{color:#D97706}
.dp-k-rd .dp-kpi-ico{color:#DC2626} .dp-k-tl .dp-kpi-ico{color:#0891B2} .dp-k-nv .dp-kpi-ico{color:#071A33}
@keyframes dpUp { from{opacity:0;transform:translateY(4px)} to{opacity:1;transform:translateY(0)} }

/* CHARTS BODY */
.dp-body {
    background:#fff; border:1px solid var(--gray-200); border-top:none;
    padding:14px; display:flex; flex-direction:column; gap:12px;
}

/* MAIN TREND CHART */
.dp-trend-wrap {
    background:var(--gray-100); border:1px solid var(--gray-200); border-radius:12px; padding:14px; position:relative;
}
.dp-chart-hd { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
.dp-chart-title { font-family:'Plus Jakarta Sans',sans-serif; font-size:13px; font-weight:800; color:var(--navy-mid); display:flex; align-items:center; gap:7px; }
.dp-chart-sub { font-size:10.5px; color:var(--gray-400); margin-top:2px; }
.dp-legend { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
.dp-leg { display:flex; align-items:center; gap:5px; font-size:10.5px; font-weight:600; color:var(--gray-600); }
.dp-leg-line { width:16px; height:3px; border-radius:2px; flex-shrink:0; }
/* FIXED HEIGHT container — eliminates empty space */
.dp-canvas-box { position:relative; width:100%; height:200px; }
.dp-canvas-box canvas { position:absolute; inset:0; width:100%!important; height:100%!important; }
.dp-loading {
    position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
    background:rgba(244,247,251,.9); font-size:12.5px; color:var(--gray-400); gap:7px;
    border-radius:10px; z-index:2; transition:opacity .25s ease;
}
.dp-loading.gone { opacity:0; pointer-events:none; }

/* SUB-CHARTS ROW */
.dp-sub { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
@media(max-width:900px){.dp-sub{grid-template-columns:1fr}}
.dp-sub-card { background:var(--gray-100); border:1px solid var(--gray-200); border-radius:12px; padding:14px; }
/* Donut: fixed compact layout */
.dp-donut-wrap { display:flex; align-items:center; gap:16px; }
.dp-donut-canvas { position:relative; width:130px; height:130px; flex-shrink:0; }
.dp-donut-canvas canvas { position:absolute; inset:0; width:100%!important; height:100%!important; }
.dp-donut-center { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; pointer-events:none; }
.dp-donut-total { font-family:'Plus Jakarta Sans',sans-serif; font-size:20px; font-weight:800; color:var(--navy-mid); line-height:1; }
.dp-donut-lbl { font-size:9px; color:var(--gray-400); font-weight:700; margin-top:2px; }
.dp-donut-legend { flex:1; display:flex; flex-direction:column; gap:8px; min-width:0; }
.dp-donut-row { display:flex; flex-direction:column; gap:3px; }
.dp-donut-row-top { display:flex; align-items:center; gap:7px; }
.dp-donut-dot { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
.dp-donut-name { font-size:11.5px; font-weight:600; color:var(--gray-600); flex:1; }
.dp-donut-val { font-size:11.5px; font-weight:800; color:var(--navy-mid); }
.dp-donut-bar-track { background:var(--gray-200); border-radius:3px; height:4px; overflow:hidden; }
.dp-donut-bar-fill { height:100%; border-radius:3px; transition:width .9s ease; }
/* Category bar: dynamic height set by JS, default for 5 cats */
.dp-catbar-box { position:relative; width:100%; height:250px; }
.dp-catbar-box canvas { position:absolute; inset:0; width:100%!important; height:100%!important; }

/* INSIGHTS SECTION */
.dp-insights {
    background:#fff; border:1px solid var(--gray-200); border-top:none;
    border-radius:0 0 14px 14px; overflow:hidden;
}
.dp-ins-hd {
    display:flex; align-items:center; justify-content:space-between;
    padding:12px 18px; border-bottom:1px solid var(--gray-200);
    background:linear-gradient(90deg,rgba(7,26,51,.03) 0%,transparent 100%);
}
.dp-ins-title { font-family:'Plus Jakarta Sans',sans-serif; font-size:13px; font-weight:800; color:var(--navy-mid); display:flex; align-items:center; gap:8px; }
.dp-ins-title i { color:var(--orange); }
.dp-ins-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:0; }
.dp-ins-card {
    padding:14px 16px; border-right:1px solid var(--gray-200); border-bottom:1px solid var(--gray-200);
    transition:background .15s; overflow:hidden;
}
.dp-ins-card:hover { background:var(--gray-100); }
.dp-ins-card:last-child { border-right:none; }
.dp-ins-card-hd { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.dp-ins-ico { width:32px; height:32px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
.dp-ins-badge { font-size:8.5px; font-weight:800; letter-spacing:.8px; text-transform:uppercase; padding:2px 8px; border-radius:20px; }
.dp-ins-val { font-family:'Plus Jakarta Sans',sans-serif; font-size:14px; font-weight:800; color:var(--navy-mid); line-height:1.3; margin-bottom:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.dp-ins-lbl { font-size:9.5px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; color:var(--gray-400); margin-bottom:8px; }
.dp-ins-sub { font-size:10.5px; color:var(--gray-400); margin-bottom:8px; }
.dp-rank-bar { height:3px; background:var(--gray-200); border-radius:2px; margin-top:8px; overflow:hidden; }
.dp-rank-fill { height:100%; border-radius:2px; transition:width 1s cubic-bezier(.16,.84,.44,1); }
.dp-list { list-style:none; padding:0; margin:0; }
.dp-list li { display:flex; align-items:center; justify-content:space-between; padding:4px 0; border-bottom:1px solid var(--gray-200); font-size:11.5px; color:var(--gray-600); }
.dp-list li:last-child { border-bottom:none; }
.dp-list li span { font-weight:700; color:var(--navy-mid); flex-shrink:0; margin-left:6px; font-family:'JetBrains Mono',monospace; }
.dp-sec-bar { display:flex; align-items:center; gap:8px; padding:4px 0; border-bottom:1px solid var(--gray-200); font-size:11px; }
.dp-sec-bar:last-child { border-bottom:none; }
.dp-sec-name { width:110px; flex-shrink:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--gray-800); font-weight:600; font-size:11px; }
.dp-sec-track { flex:1; height:6px; background:var(--gray-200); border-radius:3px; overflow:hidden; }
.dp-sec-fill { height:100%; border-radius:3px; background:linear-gradient(90deg,#1C5AA6,#5B8BC9); transition:width 1s ease; }
.dp-sec-cnt { font-weight:700; color:var(--navy-mid); font-family:'JetBrains Mono',monospace; font-size:10.5px; flex-shrink:0; }
.dp-skel { background:linear-gradient(90deg,var(--gray-200) 25%,var(--gray-100) 50%,var(--gray-200) 75%); background-size:200% 100%; animation:dpSkel 1.3s infinite; border-radius:5px; height:12px; width:75%; }
@keyframes dpSkel { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
</style>

<div id="analytics-panel" class="dp">

    <!-- HEADER -->
    <div class="dp-hd">
        <div class="dp-hd-l">
            <div class="dp-hd-ico"><i class="fas fa-chart-line"></i></div>
            <div>
                <div class="dp-hd-t"><i class="fas fa-shield-halved" style="font-size:11px;opacity:.7;margin-right:3px"></i>DPWH Inventory Trend Analytics</div>
                <div class="dp-hd-s">Republic of the Philippines · Department of Public Works and Highways · Supply Management</div>
            </div>
        </div>
        <div class="dp-hd-r">
            <div class="dp-live"><span class="dp-live-dot"></span>LIVE DATABASE</div>
            <div class="dp-tabs">
                <button class="dp-tab on"  data-p="daily"   onclick="dpTab('daily',this)">Daily</button>
                <button class="dp-tab"     data-p="weekly"  onclick="dpTab('weekly',this)">Weekly</button>
                <button class="dp-tab"     data-p="monthly" onclick="dpTab('monthly',this)">Monthly</button>
                <button class="dp-tab"     data-p="yearly"  onclick="dpTab('yearly',this)">Yearly</button>
            </div>
            <button class="dp-refresh" id="dp-refresh-btn" onclick="dpRefresh()">
                <i class="fas fa-rotate-right"></i> Refresh
            </button>
        </div>
    </div>

    <!-- KPI STRIP -->
    <div class="dp-kpis">
        <div class="dp-kpi dp-k-bl">
            <div class="dp-kpi-lbl">Total Inventory Items</div>
            <div class="dp-kpi-num" id="dp-kpi-total">—</div>
            <div class="dp-kpi-sub" id="dp-kpi-total-sub">—</div>
            <i class="fas fa-boxes-stacked dp-kpi-ico"></i>
        </div>
        <div class="dp-kpi dp-k-nv">
            <div class="dp-kpi-lbl">Total Categories</div>
            <div class="dp-kpi-num" id="dp-kpi-cats">—</div>
            <div class="dp-kpi-sub">Active classifications</div>
            <i class="fas fa-layer-group dp-kpi-ico"></i>
        </div>
        <div class="dp-kpi dp-k-gr">
            <div class="dp-kpi-lbl">Available Stocks</div>
            <div class="dp-kpi-num" id="dp-kpi-avail">—</div>
            <div class="dp-kpi-sub">Above reorder level</div>
            <i class="fas fa-circle-check dp-kpi-ico"></i>
        </div>
        <div class="dp-kpi dp-k-am">
            <div class="dp-kpi-lbl">Low Stock Alerts</div>
            <div class="dp-kpi-num" id="dp-kpi-low">—</div>
            <div class="dp-kpi-sub">At or below reorder point</div>
            <i class="fas fa-triangle-exclamation dp-kpi-ico"></i>
        </div>
        <div class="dp-kpi dp-k-rd">
            <div class="dp-kpi-lbl">Out of Stock</div>
            <div class="dp-kpi-num" id="dp-kpi-out">—</div>
            <div class="dp-kpi-sub">Zero quantity items</div>
            <i class="fas fa-circle-xmark dp-kpi-ico"></i>
        </div>
        <div class="dp-kpi dp-k-tl">
            <div class="dp-kpi-lbl">Total Requests</div>
            <div class="dp-kpi-num" id="dp-kpi-reqs">—</div>
            <div class="dp-kpi-sub" id="dp-kpi-reqs-sub">—</div>
            <i class="fas fa-clipboard-list dp-kpi-ico"></i>
        </div>
    </div>

    <!-- CHARTS BODY -->
    <div class="dp-body">

        <!-- Main Trend Chart -->
        <div class="dp-trend-wrap">
            <div class="dp-chart-hd">
                <div>
                    <div class="dp-chart-title"><i class="fas fa-chart-area" style="color:var(--navy-500)"></i>Inventory Movement Trend</div>
                    <div class="dp-chart-sub" id="dp-trend-sub">Monthly — January to December</div>
                </div>
                <div class="dp-legend">
                    <div class="dp-leg"><span class="dp-leg-line" style="background:#1C5AA6"></span>Available</div>
                    <div class="dp-leg"><span class="dp-leg-line" style="background:#F5A623"></span>Requested</div>
                    <div class="dp-leg"><span class="dp-leg-line" style="background:#DC2626"></span>Low Stock</div>
                    <div class="dp-leg"><span class="dp-leg-line" style="background:#16A34A"></span>Released</div>
                    <div class="dp-leg"><span class="dp-leg-line" style="background:#8B5CF6"></span>Added</div>
                </div>
            </div>
            <div class="dp-canvas-box">
                <canvas id="dpTrendChart"></canvas>
                <div class="dp-loading" id="dpTrendLoad"><i class="fas fa-spinner fa-spin"></i> Building trend…</div>
            </div>
        </div>

        <!-- Sub-charts: Donut + Category Bar -->
        <div class="dp-sub">

            <!-- Stock Health Donut -->
            <div class="dp-sub-card">
                <div class="dp-chart-hd" style="margin-bottom:10px">
                    <div>
                        <div class="dp-chart-title" style="font-size:12.5px"><i class="fas fa-chart-pie" style="color:var(--orange)"></i>Stock Health Distribution</div>
                        <div class="dp-chart-sub">Current inventory status breakdown</div>
                    </div>
                </div>
                <div class="dp-donut-wrap">
                    <div class="dp-donut-canvas">
                        <canvas id="dpDonutChart"></canvas>
                        <div class="dp-donut-center">
                            <div class="dp-donut-total" id="dp-donut-total">—</div>
                            <div class="dp-donut-lbl">TOTAL</div>
                        </div>
                    </div>
                    <div class="dp-donut-legend" id="dp-donut-legend">
                        <div style="color:var(--gray-400);font-size:11px"><i class="fas fa-spinner fa-spin"></i> Loading…</div>
                    </div>
                </div>
            </div>

            <!-- Category Breakdown Bar -->
            <div class="dp-sub-card">
                <div class="dp-chart-hd" style="margin-bottom:10px">
                    <div>
                        <div class="dp-chart-title" style="font-size:12.5px"><i class="fas fa-chart-bar" style="color:var(--navy-500)"></i>Stock Status by Category</div>
                        <div class="dp-chart-sub">In-stock vs low vs out-of-stock per category</div>
                    </div>
                </div>
                <div class="dp-catbar-box">
                    <canvas id="dpCatBar"></canvas>
                    <div class="dp-loading" id="dpCatLoad"><i class="fas fa-spinner fa-spin"></i> Loading…</div>
                </div>
            </div>

        </div>
    </div>

    <!-- INSIGHTS -->
    <div class="dp-insights">
        <div class="dp-ins-hd">
            <div class="dp-ins-title"><i class="fas fa-lightbulb"></i>Inventory Performance Insights</div>
            <span style="font-size:10px;color:var(--gray-400);font-weight:600">Derived from live request &amp; inventory records</span>
        </div>
        <div class="dp-ins-grid">

            <!-- Most Requested -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(249,115,22,.1);color:var(--orange)"><i class="fas fa-fire"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(249,115,22,.12);color:var(--orange)">HOT ITEM</span>
                </div>
                <div class="dp-ins-val" id="dp-ins-top">—</div>
                <div class="dp-ins-lbl">Most Requested Item</div>
                <div class="dp-ins-sub" id="dp-ins-top-qty">Total quantity requested: —</div>
                <div class="dp-rank-bar"><div class="dp-rank-fill" id="dp-ins-top-bar" style="width:0%;background:linear-gradient(90deg,#F97316,#FBBF24)"></div></div>
            </div>

            <!-- Fast Moving -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(22,163,74,.1);color:var(--success)"><i class="fas fa-bolt"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(22,163,74,.12);color:var(--success)">FAST MOVING</span>
                </div>
                <div class="dp-ins-lbl" style="margin-bottom:6px">Fast Moving Items (30d)</div>
                <ul class="dp-list" id="dp-ins-fast"><li><span class="dp-skel"></span></li></ul>
            </div>

            <!-- Slow Moving -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(139,92,246,.1);color:#8B5CF6"><i class="fas fa-hourglass-half"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(139,92,246,.12);color:#8B5CF6">SLOW MOVING</span>
                </div>
                <div class="dp-ins-lbl" style="margin-bottom:6px">Slow Moving (60d no request)</div>
                <ul class="dp-list" id="dp-ins-slow"><li><span class="dp-skel"></span></li></ul>
            </div>

            <!-- Most Active Office -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(28,90,166,.1);color:var(--navy-500)"><i class="fas fa-building"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(28,90,166,.12);color:var(--navy-500)">MOST ACTIVE</span>
                </div>
                <div class="dp-ins-val" id="dp-ins-office">—</div>
                <div class="dp-ins-lbl">Most Active Office / Unit</div>
                <div class="dp-ins-sub" id="dp-ins-office-cnt">Loading…</div>
                <div id="dp-sec-bars"><div style="color:var(--gray-400);font-size:11px"><i class="fas fa-spinner fa-spin"></i></div></div>
            </div>

            <!-- Top Demand Category -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(8,145,178,.1);color:#0891B2"><i class="fas fa-tags"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(8,145,178,.12);color:#0891B2">TOP DEMAND</span>
                </div>
                <div class="dp-ins-val" id="dp-ins-cat">—</div>
                <div class="dp-ins-lbl">Highest Demand Category</div>
                <div class="dp-ins-sub" id="dp-ins-cat-qty">Loading…</div>
                <ul class="dp-list" id="dp-ins-cat-list"><li><span class="dp-skel"></span></li></ul>
            </div>

            <!-- Top 5 Items -->
            <div class="dp-ins-card">
                <div class="dp-ins-card-hd">
                    <div class="dp-ins-ico" style="background:rgba(245,166,35,.1);color:#F5A623"><i class="fas fa-ranking-star"></i></div>
                    <span class="dp-ins-badge" style="background:rgba(245,166,35,.12);color:#D97706">TOP 5</span>
                </div>
                <div class="dp-ins-lbl" style="margin-bottom:6px">Top 5 Requested Items (All-time)</div>
                <ul class="dp-list" id="dp-ins-top5">
                    <li><span class="dp-skel"></span></li>
                    <li><span class="dp-skel" style="width:60%"></span></li>
                    <li><span class="dp-skel" style="width:70%"></span></li>
                </ul>
            </div>

        </div>
    </div>

</div><!-- /analytics-panel -->

<script>
(function(){
'use strict';

/* ── State ── */
let _period = 'daily';
let _cTrend = null, _cDonut = null, _cCat = null;

/* ── Helpers ── */
const $ = id => document.getElementById(id);
const set = (id,v) => { const e=$(id); if(e) e.textContent=v; };
const fmt = n => (typeof n==='number') ? n.toLocaleString() : (n||'—');
const killChart = c => { try{ if(c) c.destroy(); }catch(e){} return null; };

function animNum(id, target, dur=600) {
    const el=$(id); if(!el) return;
    const start = parseInt(el.textContent.replace(/,/g,''))||0;
    const t0 = performance.now();
    const tick = now => {
        const p = Math.min((now-t0)/dur,1);
        const e = p<.5 ? 2*p*p : -1+(4-2*p)*p;
        el.textContent = Math.round(start+(target-start)*e).toLocaleString();
        if(p<1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

/* ── Period switch ── */
window.dpTab = function(period, btn) {
    _period = period;
    document.querySelectorAll('.dp-tab').forEach(b => b.classList.remove('on'));
    if(btn) btn.classList.add('on');
    const labels = {
        daily:'Daily movement — last 14 days',
        weekly:'Weekly movement — last 12 weeks',
        monthly:`Monthly movement — ${new Date().getFullYear()}`,
        yearly:'Yearly movement — last 5 years'
    };
    set('dp-trend-sub', labels[period]||'');
    dpLoadTrend();
};

/* ── Refresh ── */
window.dpRefresh = function() {
    const btn=$('dp-refresh-btn');
    if(btn) btn.classList.add('spin');
    Promise.all([dpLoadOverview(),dpLoadTrend(),dpLoadDonut(),dpLoadCat(),dpLoadInsights()])
        .finally(()=>{ if(btn) btn.classList.remove('spin'); });
};

/* Override the parent loadDashboardAnalytics hook */
window.dpwhRefreshAll = window.dpRefresh;
window.loadDashboardAnalytics = function() {
    if(typeof loadDashboard==='function') loadDashboard();
    window.dpRefresh();
};

/* ── 1. Overview KPIs ── */
async function dpLoadOverview() {
    try {
        const r = await fetch('api/analytics_api.php?action=overview');
        const d = await r.json();
        if(!d.success) return;
        animNum('dp-kpi-total', d.total_items);
        animNum('dp-kpi-cats',  d.total_cats);
        animNum('dp-kpi-avail', d.avail_stock);
        animNum('dp-kpi-low',   d.low_stock);
        animNum('dp-kpi-out',   d.out_of_stock);
        animNum('dp-kpi-reqs',  d.total_reqs);
        set('dp-kpi-total-sub', `${fmt(d.total_qty)} total units on hand`);
        set('dp-kpi-reqs-sub',  `${fmt(d.pending_reqs)} pending · ${fmt(d.received_reqs)} received`);
        // Sync legacy stat cards
        set('stat-items',    d.total_items);
        set('stat-pending',  d.pending_reqs);
        set('inv-sum-total', d.total_items);
        set('inv-sum-instock',d.avail_stock);
        set('inv-sum-low',   d.low_stock);
        set('inv-sum-out',   d.out_of_stock);
        set('inv-sum-cats',  d.total_cats);
    } catch(e){ console.warn('dp overview',e); }
}

/* ── 2. Trend Chart ── */
async function dpLoadTrend() {
    const ld=$('dpTrendLoad');
    if(ld) ld.classList.remove('gone');
    try {
        const r = await fetch(`api/analytics_api.php?action=trend&period=${_period}`);
        const d = await r.json();
        if(!d.success) return;

        _cTrend = killChart(_cTrend);
        const ctx=$('dpTrendChart'); if(!ctx) return;

        _cTrend = new Chart(ctx, {
            type:'line',
            data:{
                labels: d.labels,
                datasets:[
                    { label:'Available Stocks', data:d.available,  borderColor:'#1C5AA6', backgroundColor:'rgba(28,90,166,.08)',  borderWidth:2.5, fill:true,  tension:.38, pointRadius:3, pointHoverRadius:5, pointBackgroundColor:'#1C5AA6' },
                    { label:'Requested',         data:d.requested,  borderColor:'#F5A623', backgroundColor:'rgba(245,166,35,.06)',  borderWidth:2.5, fill:false, tension:.38, pointRadius:3, pointHoverRadius:5, pointBackgroundColor:'#F5A623' },
                    { label:'Low Stock',         data:d.low_stock,  borderColor:'#DC2626', backgroundColor:'rgba(220,38,38,.05)',   borderWidth:2,   fill:false, tension:.38, borderDash:[5,4], pointRadius:3, pointHoverRadius:5, pointBackgroundColor:'#DC2626' },
                    { label:'Released',          data:d.released,   borderColor:'#16A34A', backgroundColor:'rgba(22,163,74,.06)',  borderWidth:2.5, fill:false, tension:.38, pointRadius:3, pointHoverRadius:5, pointBackgroundColor:'#16A34A' },
                    { label:'Items Added',       data:d.added,      borderColor:'#8B5CF6', backgroundColor:'rgba(139,92,246,.05)', borderWidth:2,   fill:false, tension:.38, pointRadius:3, pointHoverRadius:5, pointBackgroundColor:'#8B5CF6' },
                ]
            },
            options:{
                responsive:true, maintainAspectRatio:false,
                interaction:{ mode:'index', intersect:false },
                plugins:{
                    legend:{ display:false },
                    tooltip:{
                        backgroundColor:'#071A33', padding:11,
                        titleFont:{family:"'Plus Jakarta Sans',sans-serif",size:11,weight:'bold'},
                        bodyFont:{family:"'Inter',sans-serif",size:11},
                        callbacks:{ label: ctx=>`  ${ctx.dataset.label}: ${ctx.parsed.y.toLocaleString()}` }
                    }
                },
                scales:{
                    x:{ grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{size:10}, color:'#8593AB', maxRotation:0} },
                    y:{ beginAtZero:true, grid:{color:'rgba(0,0,0,.05)'}, ticks:{font:{size:10}, color:'#8593AB', callback:v=>v>=1000?(v/1000).toFixed(1)+'k':v} }
                },
                animation:{ duration:800, easing:'easeInOutQuart' }
            }
        });
    } catch(e){ console.warn('dp trend',e); }
    finally { if(ld) ld.classList.add('gone'); }
}

/* ── 3. Donut ── */
async function dpLoadDonut() {
    try {
        const r = await fetch('api/analytics_api.php?action=stock_distribution');
        const d = await r.json();
        if(!d.success) return;

        _cDonut = killChart(_cDonut);
        const ctx=$('dpDonutChart'); if(!ctx) return;

        set('dp-donut-total', fmt(d.total));

        _cDonut = new Chart(ctx, {
            type:'doughnut',
            data:{
                labels:['In Stock','Low Stock','Out of Stock'],
                datasets:[{ data:[d.in_stock,d.low,d.out], backgroundColor:['#16A34A','#D97706','#DC2626'], borderWidth:3, borderColor:'#f4f7fb', hoverOffset:5 }]
            },
            options:{
                cutout:'68%', responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{display:false}, tooltip:{backgroundColor:'#071A33',padding:9,callbacks:{label:ctx=>{ const pct=d.total>0?Math.round(ctx.parsed/d.total*100):0; return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`; }}} },
                animation:{ animateRotate:true, duration:800 }
            }
        });

        const leg=$('dp-donut-legend');
        if(leg) {
            leg.innerHTML = [
                {label:'In Stock',     val:d.in_stock, color:'#16A34A'},
                {label:'Low Stock',    val:d.low,      color:'#D97706'},
                {label:'Out of Stock', val:d.out,      color:'#DC2626'},
            ].map(row=>{
                const pct=d.total>0?Math.round(row.val/d.total*100):0;
                return `<div class="dp-donut-row">
                    <div class="dp-donut-row-top">
                        <span class="dp-donut-dot" style="background:${row.color}"></span>
                        <span class="dp-donut-name">${row.label}</span>
                        <span class="dp-donut-val">${fmt(row.val)}</span>
                    </div>
                    <div class="dp-donut-bar-track"><div class="dp-donut-bar-fill" style="width:0%;background:${row.color}" data-w="${pct}"></div></div>
                </div>`;
            }).join('');
            setTimeout(()=>{ leg.querySelectorAll('.dp-donut-bar-fill').forEach(el=>{ el.style.width=(el.dataset.w||0)+'%'; }); },100);
        }
    } catch(e){ console.warn('dp donut',e); }
}

/* ── 4. Category Bar (Horizontal) ── */
async function dpLoadCat() {
    const ld=$('dpCatLoad');
    if(ld) ld.classList.remove('gone');
    try {
        const r = await fetch('api/analytics_api.php?action=category_breakdown');
        const d = await r.json();
        if(!d.success) return;

        // If truly no data at all, show empty state
        if(!d.labels || !d.labels.length) {
            const box=document.querySelector('.dp-catbar-box');
            if(box) box.innerHTML='<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--gray-400);font-size:12px;gap:6px"><i class="fas fa-chart-bar" style="font-size:22px;opacity:.4"></i>No category data yet</div>';
            return;
        }

        _cCat = killChart(_cCat);
        const ctx=$('dpCatBar'); if(!ctx) return;

        // Shorten labels
        const shortLabels = d.labels.map(l=>l.length>16?l.slice(0,14)+'…':l);

        // Color each category bar uniquely
        const catColors = {
            'Office Supplies':'rgba(28,90,166,.75)',
            'IT Equipment':'rgba(8,145,178,.75)',
            'Janitorial Supplies':'rgba(22,163,74,.75)',
            'Safety Equipment':'rgba(217,119,6,.75)',
            'Construction Materials':'rgba(249,115,22,.75)',
        };
        const defaultColors = ['rgba(91,139,201,.75)','rgba(124,58,237,.75)','rgba(13,148,136,.75)','rgba(234,179,8,.75)','rgba(239,68,68,.75)'];

        _cCat = new Chart(ctx, {
            type:'bar',
            data:{
                labels: shortLabels,
                datasets:[
                    {
                        label:'In Stock',
                        data: d.in_stock,
                        backgroundColor: d.labels.map(l=>catColors[l]||'rgba(22,163,74,.72)'),
                        borderRadius:{topRight:4,bottomRight:4},
                        borderSkipped:'left',
                    },
                    {
                        label:'Low Stock',
                        data: d.low,
                        backgroundColor:'rgba(217,119,6,.72)',
                        borderRadius:{topRight:4,bottomRight:4},
                        borderSkipped:'left',
                    },
                    {
                        label:'Out of Stock',
                        data: d.out,
                        backgroundColor:'rgba(220,38,38,.72)',
                        borderRadius:{topRight:4,bottomRight:4},
                        borderSkipped:'left',
                    },
                ]
            },
            options:{
                indexAxis:'y',
                responsive:true, maintainAspectRatio:false,
                interaction:{ mode:'index', intersect:false },
                plugins:{
                    legend:{
                        position:'bottom',
                        labels:{ font:{size:10}, padding:10, boxWidth:9, boxHeight:9 }
                    },
                    tooltip:{
                        backgroundColor:'#071A33', padding:10,
                        callbacks:{
                            title: items => items[0].label,
                            label: ctx=>`  ${ctx.dataset.label}: ${ctx.parsed.x}`
                        }
                    }
                },
                scales:{
                    x:{
                        stacked:false, beginAtZero:true,
                        grid:{color:'rgba(0,0,0,.04)'},
                        ticks:{font:{size:9.5},color:'#8593AB',precision:0}
                    },
                    y:{
                        stacked:false,
                        grid:{display:false},
                        ticks:{font:{size:9.5},color:'#5A6A85',mirror:false}
                    }
                },
                animation:{ duration:700, easing:'easeOutQuart' }
            }
        });

        // Resize canvas container height based on number of categories
        const box=document.querySelector('.dp-catbar-box');
        if(box) {
            const h = Math.max(160, d.labels.length * 42 + 40);
            box.style.height = h + 'px';
        }
    } catch(e){ console.warn('dp cat',e); }
    finally { if(ld) ld.classList.add('gone'); }
}

/* ── 5. Insights ── */
async function dpLoadInsights() {
    try {
        const r = await fetch('api/analytics_api.php?action=insights');
        const d = await r.json();
        if(!d.success) return;

        // Top item
        set('dp-ins-top',     d.most_requested||'—');
        set('dp-ins-top-qty', `Total quantity requested: ${fmt(d.most_req_qty)}`);
        const maxQty = d.top_items&&d.top_items.length ? d.top_items[0].qty : 1;
        const bar=$('dp-ins-top-bar');
        if(bar) setTimeout(()=>{ bar.style.width=Math.min(100,Math.round(d.most_req_qty/Math.max(1,maxQty)*100))+'%'; },150);

        // Fast moving
        const fastEl=$('dp-ins-fast');
        if(fastEl) {
            const ent=Object.entries(d.fast_moving||{});
            fastEl.innerHTML = !ent.length
                ? '<li style="color:var(--gray-400);border:none;font-size:11px">No data in last 30 days</li>'
                : ent.map(([n,q])=>`<li><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px;font-weight:600;color:var(--navy-mid)">${n}</span><span style="color:var(--success)">${fmt(q)}</span></li>`).join('');
        }

        // Slow moving
        const slowEl=$('dp-ins-slow');
        if(slowEl) {
            const ent=Object.entries(d.slow_moving||{});
            slowEl.innerHTML = !ent.length
                ? '<li style="color:var(--gray-400);border:none;font-size:11px">All items requested recently</li>'
                : ent.map(([n,q])=>`<li><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px;font-weight:600;color:var(--navy-mid)">${n}</span><span style="color:#8B5CF6">${fmt(q)}</span></li>`).join('');
        }

        // Most active office
        set('dp-ins-office',     d.most_active_section||'—');
        set('dp-ins-office-cnt', `${fmt(d.most_active_cnt)} total requests`);
        const secEl=$('dp-sec-bars');
        if(secEl && d.section_counts && d.section_counts.length) {
            const maxC=parseInt(d.section_counts[0].cnt)||1;
            secEl.innerHTML=d.section_counts.map(s=>{
                const pct=Math.min(100,Math.round(parseInt(s.cnt)/maxC*100));
                return `<div class="dp-sec-bar"><div class="dp-sec-name" title="${s.section}">${s.section}</div><div class="dp-sec-track"><div class="dp-sec-fill" style="width:0%" data-t="${pct}"></div></div><div class="dp-sec-cnt">${fmt(parseInt(s.cnt))}</div></div>`;
            }).join('');
            setTimeout(()=>{ secEl.querySelectorAll('.dp-sec-fill').forEach(el=>{ el.style.width=(el.dataset.t||0)+'%'; }); },100);
        } else if(secEl) secEl.innerHTML='<div style="color:var(--gray-400);font-size:11px">No data</div>';

        // Top category
        set('dp-ins-cat',     d.top_category||'—');
        set('dp-ins-cat-qty', `Total units requested: ${fmt(d.top_cat_qty)}`);
        const catListEl=$('dp-ins-cat-list');
        if(catListEl) {
            const ent=Object.entries(d.cat_demand||{});
            catListEl.innerHTML = !ent.length
                ? '<li style="color:var(--gray-400);border:none;font-size:11px">No data</li>'
                : ent.map(([c,q])=>`<li><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px;font-weight:600;color:var(--navy-mid)">${c}</span><span style="color:#0891B2">${fmt(q)}</span></li>`).join('');
        }

        // Top 5
        const top5El=$('dp-ins-top5');
        if(top5El) {
            top5El.innerHTML = d.top_items&&d.top_items.length
                ? d.top_items.map((it,i)=>`<li><span style="display:flex;align-items:center;gap:5px;overflow:hidden"><span style="font-size:9.5px;font-weight:800;width:14px;flex-shrink:0;color:${i===0?'#F5A623':'var(--gray-400)'}">#${i+1}</span><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600;color:var(--navy-mid)">${it.name}</span></span><span style="color:var(--navy-500)">${fmt(it.qty)}</span></li>`).join('')
                : '<li style="color:var(--gray-400);border:none;font-size:11px">No data</li>';
        }

    } catch(e){ console.warn('dp insights',e); }
}

/* ── Boot ── */
function dpInit(){
    dpLoadOverview();
    dpLoadTrend();
    dpLoadDonut();
    dpLoadCat();
    dpLoadInsights();
}

// Auto-refresh every 5 min
setInterval(dpInit, 5*60*1000);

if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',dpInit);
else dpInit();

})();
</script>