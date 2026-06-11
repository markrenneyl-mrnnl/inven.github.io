<?php /* archive_panel.php — Request Archives sidebar panel */ ?>
<style>
/* ═══════════════════════════════════════════════════════════════
   REQUEST ARCHIVES PANEL  —  matches DPWH navy/orange theme
   ═══════════════════════════════════════════════════════════════ */

/* ── Toolbar ── */
.arc-toolbar {
    display:flex; align-items:center; gap:10px; flex-wrap:wrap;
    padding:14px 18px 10px;
    background:linear-gradient(135deg,#071A33 0%,#0A2342 55%,#13427C 100%);
    border-radius:14px 14px 0 0;
}
.arc-toolbar-title {
    font-family:'Plus Jakarta Sans',sans-serif; font-size:15px; font-weight:800;
    color:#fff; display:flex; align-items:center; gap:9px; flex:1;
}
.arc-toolbar-ico {
    width:38px; height:38px; border-radius:10px; flex-shrink:0;
    background:linear-gradient(135deg,#F5A623,#E8920E);
    display:flex; align-items:center; justify-content:center; font-size:16px; color:#fff;
    box-shadow:0 6px 16px -4px rgba(245,166,35,.5);
}

/* ── Search/Filter Bar ── */
.arc-filters {
    display:flex; gap:8px; flex-wrap:wrap; align-items:center;
    padding:10px 16px; background:#fff;
    border:1px solid var(--gray-200); border-top:none;
}
.arc-search-wrap {
    position:relative; flex:1; min-width:180px;
}
.arc-search-wrap i {
    position:absolute; left:10px; top:50%; transform:translateY(-50%);
    color:var(--gray-400); font-size:12px; pointer-events:none;
}
.arc-search {
    width:100%; padding:7px 10px 7px 30px; border:1px solid var(--gray-200);
    border-radius:8px; font-size:12px; color:var(--gray-800);
    background:var(--gray-100); outline:none; font-family:'Inter',sans-serif;
}
.arc-search:focus { border-color:var(--navy-500); background:#fff; }
.arc-filter-sel {
    padding:7px 10px; border:1px solid var(--gray-200); border-radius:8px;
    font-size:12px; color:var(--gray-800); background:var(--gray-100);
    font-family:'Inter',sans-serif; outline:none; cursor:pointer; min-width:110px;
}
.arc-filter-sel:focus { border-color:var(--navy-500); background:#fff; }
.arc-btn {
    display:inline-flex; align-items:center; gap:6px;
    padding:7px 13px; border-radius:8px; font-size:12px; font-weight:600;
    cursor:pointer; border:none; font-family:'Inter',sans-serif; transition:all .15s;
}
.arc-btn-navy  { background:var(--navy); color:#fff; }
.arc-btn-navy:hover  { background:var(--navy-light); }
.arc-btn-ghost { background:var(--gray-100); color:var(--gray-600); border:1px solid var(--gray-200); }
.arc-btn-ghost:hover { background:var(--gray-200); }
.arc-btn-orange { background:linear-gradient(135deg,#F5A623,#E8920E); color:#fff; box-shadow:0 4px 12px -4px rgba(245,166,35,.5); }
.arc-btn-orange:hover { filter:brightness(1.06); }
.arc-btn-orange { background:linear-gradient(135deg,#F5A623,#E8920E); color:#fff; box-shadow:0 4px 10px -4px rgba(245,166,35,.5); }
.arc-btn-orange:hover { filter:brightness(1.06); }
.arc-btn-danger { background:#DC2626; color:#fff; }
.arc-btn-danger:hover { background:#B91C1C; }
.arc-btn-sm { padding:5px 10px; font-size:11px; }

/* ── Stats strip ── */
.arc-stats {
    display:flex; gap:0;
    border:1px solid var(--gray-200); border-top:none;
    background:#fff; overflow:hidden;
}
.arc-stat {
    flex:1; padding:10px 14px; border-right:1px solid var(--gray-200);
    text-align:center;
}
.arc-stat:last-child { border-right:none; }
.arc-stat-num {
    font-family:'Plus Jakarta Sans',sans-serif; font-size:22px; font-weight:800;
    color:var(--navy); line-height:1;
}
.arc-stat-lbl {
    font-size:9.5px; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--gray-400); margin-top:3px;
}

/* ── Table ── */
.arc-table-wrap {
    border:1px solid var(--gray-200); border-top:none;
    background:#fff; overflow-x:auto; min-height:200px;
    border-radius:0 0 14px 14px;
}
.arc-table {
    width:100%; border-collapse:collapse; font-size:12px; font-family:'Inter',sans-serif;
}
.arc-table thead tr {
    background:var(--gray-100); border-bottom:2px solid var(--gray-200);
}
.arc-table th {
    padding:9px 12px; text-align:left; font-weight:700; font-size:10.5px;
    text-transform:uppercase; letter-spacing:.5px; color:var(--gray-400);
    white-space:nowrap;
}
.arc-table tbody tr {
    border-bottom:1px solid var(--gray-200); transition:background .1s;
}
.arc-table tbody tr:last-child { border-bottom:none; }
.arc-table tbody tr:hover { background:var(--gray-100); }
.arc-table td { padding:9px 12px; color:var(--gray-800); vertical-align:middle; }
.arc-td-req  { font-weight:700; color:var(--navy); font-family:'JetBrains Mono',monospace; font-size:11px; }
.arc-td-sec  { font-weight:600; color:var(--navy-mid); }
.arc-td-user { color:var(--gray-600); }
.arc-td-date { color:var(--gray-400); font-size:11px; white-space:nowrap; }
.arc-badge {
    display:inline-flex; align-items:center; gap:4px;
    padding:3px 9px; border-radius:20px; font-size:10px; font-weight:700;
    text-transform:uppercase; letter-spacing:.4px; white-space:nowrap;
}
.arc-badge-sub      { background:rgba(28,90,166,.12); color:#1C5AA6; }
.arc-badge-approved { background:rgba(22,163,74,.12);  color:#16A34A; }
.arc-badge-received { background:rgba(8,145,178,.12);  color:#0891B2; }
.arc-badge-manual   { background:rgba(107,114,128,.12);color:#6B7280; }
.arc-td-actions { white-space:nowrap; display:flex; gap:5px; }

/* ── Empty/Loading ── */
.arc-empty {
    text-align:center; padding:40px 20px;
    color:var(--gray-400); font-size:13px;
    display:flex; flex-direction:column; align-items:center; gap:10px;
}
.arc-empty i { font-size:30px; opacity:.3; }
.arc-loading {
    text-align:center; padding:30px;
    color:var(--gray-400); font-size:12px;
    display:flex; align-items:center; justify-content:center; gap:8px;
}
.arc-spin { animation:arcSpin .7s linear infinite; }
@keyframes arcSpin { to{transform:rotate(360deg)} }

/* ── Date filters row ── */
.arc-date-row {
    display:flex; gap:8px; align-items:center; flex-wrap:wrap;
    padding:8px 16px; background:var(--gray-100);
    border:1px solid var(--gray-200); border-top:none;
}
.arc-date-row label { font-size:11px; font-weight:600; color:var(--gray-600); }
.arc-date-input {
    padding:5px 9px; border:1px solid var(--gray-200); border-radius:7px;
    font-size:11.5px; color:var(--gray-800); background:#fff;
    font-family:'Inter',sans-serif; outline:none;
}
.arc-date-input:focus { border-color:var(--navy-500); }

/* ── Pagination ── */
.arc-pager {
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:8px;
    padding:8px 14px; background:#fff;
    border:1px solid var(--gray-200); border-top:none; border-radius:0 0 14px 14px;
}
.arc-pager-info { font-size:11.5px; color:var(--gray-400); }
.arc-pager-btns { display:flex; gap:4px; }
.arc-pg {
    width:28px; height:28px; border-radius:6px; display:flex; align-items:center; justify-content:center;
    font-size:11px; font-weight:600; cursor:pointer; border:1px solid var(--gray-200);
    background:#fff; color:var(--gray-600); transition:all .12s;
}
.arc-pg:hover { background:var(--navy); color:#fff; border-color:var(--navy); }
.arc-pg.active { background:var(--navy); color:#fff; border-color:var(--navy); }
.arc-pg:disabled { opacity:.35; cursor:not-allowed; }
</style>

<!-- ═══════════════ REQUEST ARCHIVES PANEL HTML ═══════════════ -->
<div class="arc-panel">

    <!-- Toolbar -->
    <div class="arc-toolbar">
        <div class="arc-toolbar-ico"><i class="fas fa-archive"></i></div>
        <div class="arc-toolbar-title">
            Request Archives
            <span style="font-size:10px;font-weight:600;color:rgba(255,255,255,.4);font-family:'Inter',sans-serif;">
                Long-term PDF Storage
            </span>
        </div>
        <button class="arc-btn arc-btn-orange" onclick="arcLoad()">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
    </div>

    <!-- Search / Filters -->
    <div class="arc-filters">
        <div class="arc-search-wrap">
            <i class="fas fa-search"></i>
            <input class="arc-search" id="arcQ" type="text"
                   placeholder="Search request no., section, user…"
                   oninput="arcLoad()">
        </div>
        <select class="arc-filter-sel" id="arcSection" onchange="arcLoad()">
            <option value="">All Sections</option>
        </select>
        <select class="arc-filter-sel" id="arcUser" onchange="arcLoad()">
            <option value="">All Users</option>
        </select>
        <select class="arc-filter-sel" id="arcTrigger" onchange="arcLoad()">
            <option value="">All Events</option>
            <option value="submitted">Submitted</option>
            <option value="approved">Approved</option>
            <option value="received">Received</option>
            <option value="manual">Manual</option>
        </select>
    </div>

    <!-- Date range -->
    <div class="arc-date-row">
        <label>From:</label>
        <input type="date" class="arc-date-input" id="arcDateFrom" onchange="arcLoad()">
        <label>To:</label>
        <input type="date" class="arc-date-input" id="arcDateTo" onchange="arcLoad()">
        <button class="arc-btn arc-btn-ghost arc-btn-sm" onclick="arcClearDates()">
            <i class="fas fa-times"></i> Clear
        </button>
        <span style="flex:1"></span>
        <span id="arcResultCount" style="font-size:11px;color:var(--gray-400)"></span>
    </div>

    <!-- Stats -->
    <div class="arc-stats">
        <div class="arc-stat">
            <div class="arc-stat-num" id="arcStatTotal">—</div>
            <div class="arc-stat-lbl">Total Archives</div>
        </div>
        <div class="arc-stat">
            <div class="arc-stat-num" id="arcStatSub" style="color:#1C5AA6">—</div>
            <div class="arc-stat-lbl">Submitted</div>
        </div>
        <div class="arc-stat">
            <div class="arc-stat-num" id="arcStatAppr" style="color:#16A34A">—</div>
            <div class="arc-stat-lbl">Approved</div>
        </div>
        <div class="arc-stat">
            <div class="arc-stat-num" id="arcStatRec" style="color:#0891B2">—</div>
            <div class="arc-stat-lbl">Received</div>
        </div>
    </div>

    <!-- Table -->
    <div class="arc-table-wrap">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Request No.</th>
                    <th>Section / Office</th>
                    <th>Requested By</th>
                    <th>Event</th>
                    <th>Generated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="arcTbody">
                <tr><td colspan="7">
                    <div class="arc-loading">
                        <i class="fas fa-circle-notch arc-spin"></i> Loading archives…
                    </div>
                </td></tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="arc-pager">
        <span class="arc-pager-info" id="arcPagerInfo"></span>
        <div class="arc-pager-btns" id="arcPagerBtns"></div>
    </div>

</div>

<script>
(function(){
    const PER_PAGE = 20;
    let _all  = [];
    let _page = 1;

    // ── Load filter options ──────────────────────────────────────────────────
    async function arcLoadFilters() {
        try {
            const r = await fetch('api/archive_api.php?action=filter_options');
            const d = await r.json();
            if (!d.success) return;
            const secSel  = document.getElementById('arcSection');
            const userSel = document.getElementById('arcUser');
            const curSec  = secSel.value;
            const curUser = userSel.value;
            // sections
            while (secSel.options.length > 1) secSel.remove(1);
            (d.sections || []).forEach(s => {
                const o = new Option(s, s); if (s === curSec) o.selected = true;
                secSel.add(o);
            });
            // users
            while (userSel.options.length > 1) userSel.remove(1);
            (d.users || []).forEach(u => {
                const o = new Option(u, u); if (u === curUser) o.selected = true;
                userSel.add(o);
            });
        } catch(e) { console.warn('arcLoadFilters', e); }
    }

    // ── Main load ────────────────────────────────────────────────────────────
    async function arcLoad() {
        const tbody = document.getElementById('arcTbody');
        tbody.innerHTML = '<tr><td colspan="7"><div class="arc-loading"><i class="fas fa-circle-notch arc-spin"></i> Loading…</div></td></tr>';

        const q       = document.getElementById('arcQ').value;
        const section = document.getElementById('arcSection').value;
        const user    = document.getElementById('arcUser').value;
        const trigger = document.getElementById('arcTrigger').value;
        const dfrom   = document.getElementById('arcDateFrom').value;
        const dto     = document.getElementById('arcDateTo').value;

        const params = new URLSearchParams({ action: 'list' });
        if (q)       params.set('q', q);
        if (section) params.set('section', section);
        if (user)    params.set('requested_by', user);
        if (trigger) params.set('trigger_event', trigger);
        if (dfrom)   params.set('date_from', dfrom);
        if (dto)     params.set('date_to', dto);

        try {
            const r = await fetch('api/archive_api.php?' + params.toString());
            const d = await r.json();
            if (!d.success) {
                tbody.innerHTML = `<tr><td colspan="7"><div class="arc-empty"><i class="fas fa-exclamation-circle"></i>${d.message}</div></td></tr>`;
                return;
            }
            _all  = d.data || [];
            _page = 1;
            arcRender();
            arcUpdateStats();
        } catch(e) {
            tbody.innerHTML = `<tr><td colspan="7"><div class="arc-empty"><i class="fas fa-wifi"></i>Network error</div></td></tr>`;
        }
    }

    // ── Render table ─────────────────────────────────────────────────────────
    function arcRender() {
        const tbody = document.getElementById('arcTbody');
        if (!_all.length) {
            tbody.innerHTML = '<tr><td colspan="7"><div class="arc-empty"><i class="fas fa-folder-open"></i>No archived files found.</div></td></tr>';
            arcPaginate(0);
            document.getElementById('arcResultCount').textContent = '0 results';
            return;
        }

        const total   = _all.length;
        const pages   = Math.ceil(total / PER_PAGE);
        _page         = Math.min(_page, pages);
        const start   = (_page - 1) * PER_PAGE;
        const slice   = _all.slice(start, start + PER_PAGE);

        document.getElementById('arcResultCount').textContent = `${total} result${total !== 1 ? 's' : ''}`;

        const badgeMap = {
            submitted: ['arc-badge-sub',      'Submitted'],
            approved:  ['arc-badge-approved', 'Approved'],
            received:  ['arc-badge-received', 'Received'],
            manual:    ['arc-badge-manual',   'Manual'],
        };

        tbody.innerHTML = slice.map((row, i) => {
            const [bc, bl] = badgeMap[row.trigger_event] || ['arc-badge-manual', row.trigger_event];
            const dt = row.generated_at ? new Date(row.generated_at).toLocaleString('en-PH', {
                month:'short', day:'numeric', year:'numeric',
                hour:'numeric', minute:'2-digit', hour12:true
            }) : '—';
            return `<tr>
                <td class="arc-td-date">${start + i + 1}</td>
                <td class="arc-td-req">${escHtml(row.req_number)}</td>
                <td class="arc-td-sec">${escHtml(row.section)}</td>
                <td class="arc-td-user">${escHtml(row.requested_by)}</td>
                <td><span class="arc-badge ${bc}">${bl}</span></td>
                <td class="arc-td-date">${dt}</td>
                <td>
                    <div class="arc-td-actions">
                        <button class="arc-btn arc-btn-orange arc-btn-sm"
                            title="Open in new tab and print"
                            onclick="arcOpenPrint(${row.id})">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <button class="arc-btn arc-btn-navy arc-btn-sm"
                            title="Download file"
                            onclick="arcDownload(${row.id},'${escHtml(row.req_number)}')">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="arc-btn arc-btn-ghost arc-btn-sm"
                            title="Re-generate archive"
                            onclick="arcRegenerate(${row.request_id}, ${row.id})">
                            <i class="fas fa-rotate-right"></i>
                        </button>
                        <button class="arc-btn arc-btn-danger arc-btn-sm"
                            title="Delete archive"
                            onclick="arcDelete(${row.id},'${escHtml(row.req_number)}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
        }).join('');

        arcPaginate(total);
    }

    // ── Stats ─────────────────────────────────────────────────────────────────
    function arcUpdateStats() {
        const set = (id, v) => { const el = document.getElementById(id); if(el) el.textContent = v; };
        const count = t => _all.filter(r => r.trigger_event === t).length;
        set('arcStatTotal', _all.length);
        set('arcStatSub',   count('submitted'));
        set('arcStatAppr',  count('approved'));
        set('arcStatRec',   count('received'));
    }

    // ── Pagination ────────────────────────────────────────────────────────────
    function arcPaginate(total) {
        const pages   = Math.ceil(total / PER_PAGE);
        const infoEl  = document.getElementById('arcPagerInfo');
        const btnsEl  = document.getElementById('arcPagerBtns');
        const start   = (_page - 1) * PER_PAGE + 1;
        const end     = Math.min(_page * PER_PAGE, total);
        infoEl.textContent = total ? `${start}–${end} of ${total}` : '';

        let html = '';
        html += `<button class="arc-pg" ${_page<=1?'disabled':''} onclick="arcGoPage(${_page-1})"><i class="fas fa-chevron-left"></i></button>`;
        for (let p = Math.max(1, _page-2); p <= Math.min(pages, _page+2); p++) {
            html += `<button class="arc-pg ${p===_page?'active':''}" onclick="arcGoPage(${p})">${p}</button>`;
        }
        html += `<button class="arc-pg" ${_page>=pages?'disabled':''} onclick="arcGoPage(${_page+1})"><i class="fas fa-chevron-right"></i></button>`;
        btnsEl.innerHTML = html;
    }

    window.arcGoPage = function(p) { _page = p; arcRender(); };

    // ── Download ──────────────────────────────────────────────────────────────
    window.arcDownload = function(id, reqNo) {
        const link = document.createElement('a');
        link.href     = `api/archive_api.php?action=download&id=${id}`;
        link.download = reqNo + '.html';
        link.click();
    };

    // ── Open in new tab and trigger print dialog ─────────────────────────────
    window.arcOpenPrint = function(archiveId) {
        // Find the file_path for this archive id from loaded data
        const row = _all.find(r => r.id == archiveId);
        if (!row) { showToast('Archive not found.', 'error'); return; }
        // Open the download URL in a new tab — browser opens the HTML, user presses Ctrl+P
        const url = `api/archive_api.php?action=open&id=${archiveId}`;
        const win = window.open(url, '_blank');
        if (!win) {
            showToast('Popup blocked. Please allow popups for this site.', 'error');
            return;
        }
        // Auto-trigger print after page loads
        win.onload = () => {
            setTimeout(() => { win.print(); }, 400);
        };
    };

    // ── Re-generate archive file (refresh the stored copy) ────────────────────
    window.arcRegenerate = async function(requestId, archiveId) {
        // requestId = section_requests.id, archiveId = request_archives.id
        const useId = (requestId && requestId > 0) ? requestId : null;
        if (!useId) {
            showToast('Cannot regenerate — request ID missing.', 'error');
            return;
        }
        showToast('Regenerating…', 'success');
        try {
            const r = await fetch(
                `api/archive_api.php?action=generate_pdf&id=${useId}&trigger=manual`,
                { credentials: 'same-origin' }
            );
            // Check HTTP status first
            if (!r.ok) {
                showToast('Server error ' + r.status + '. Are you still logged in?', 'error');
                return;
            }
            const text = await r.text();
            let d;
            try { d = JSON.parse(text); }
            catch(e) {
                showToast('Unexpected server response. Check console.', 'error');
                console.error('arcRegenerate response:', text);
                return;
            }
            if (d.success) {
                showToast('✓ Archive regenerated: ' + d.file, 'success');
                arcLoad();
            } else {
                showToast('Error: ' + (d.message || 'Unknown error'), 'error');
            }
        } catch(e) {
            showToast('Network error: ' + e.message, 'error');
            console.error('arcRegenerate fetch error:', e);
        }
    };

    // ── Delete ────────────────────────────────────────────────────────────────
    window.arcDelete = async function(id, reqNo) {
        if (!confirm(`Delete archive "${reqNo}"?\nThis removes the PDF file and database record.`)) return;
        try {
            const r = await fetch('api/archive_api.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const d = await r.json();
            if (d.success) { showToast('Archive deleted.', 'success'); arcLoad(); }
            else showToast('Delete failed: ' + d.message, 'danger');
        } catch(e) { showToast('Network error', 'danger'); }
    };

    // ── Clear dates ────────────────────────────────────────────────────────────
    window.arcClearDates = function() {
        document.getElementById('arcDateFrom').value = '';
        document.getElementById('arcDateTo').value   = '';
        arcLoad();
    };

    // ── Utility ───────────────────────────────────────────────────────────────
    function escHtml(str) {
        return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function showToast(msg, type) {
        // Re-uses existing toast if available, else console
        if (typeof window.showNotification === 'function') {
            window.showNotification(msg, type);
        } else if (typeof window.toast === 'function') {
            window.toast(msg, type);
        } else {
            alert(msg);
        }
    }

    // ── Boot ──────────────────────────────────────────────────────────────────
    arcLoadFilters();
    arcLoad();

    // Export for use from other panels
    window.arcLoad = arcLoad;

})();
</script>