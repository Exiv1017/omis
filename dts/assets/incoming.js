// incoming.js - COMPLETE WITH COMMENT SYSTEM

const IncomingApp = {
    data: [],
    searchTerm: '',
    sortBy: 'date',
    sortOrder: 'desc',
    currentTab: 'all',
    currentViewId: null,

    async init() {
        await this.loadData();
        this.attachEventListeners();
        this.createTabs();
        this.render();
    },

    attachEventListeners() {
        const rebind = (id, eventType, handler) => {
            const el = document.getElementById(id);
            if (!el) return;
            const clone = el.cloneNode(true);
            el.parentNode.replaceChild(clone, el);
            clone.addEventListener(eventType, handler);
            return clone;
        };
        rebind('incomingSearch',    'input',  (e) => { this.searchTerm = e.target.value.toLowerCase(); this.render(); });
        rebind('incomingSort',      'change', (e) => {
            const [field, order] = e.target.value.split('-');
            this.sortBy = field; this.sortOrder = order; this.render();
        });
        rebind('filterSourceLevel', 'change', () => this.render());
        rebind('filterCareOf',      'change', () => this.render());
    },

    createTabs() {
        const oldTabs = document.getElementById('incomingTabNav');
        if (oldTabs) oldTabs.remove();

        const tabNav = document.createElement('div');
        tabNav.id = 'incomingTabNav';
        tabNav.style.cssText = 'display:flex;gap:0;margin-bottom:0;border-bottom:2px solid #e5e7eb;';

        const tabs = [
            { id: 'all',       label: 'All',                        color: '#6b7280' },
            { id: 'active',    label: 'Active (Pending/Processing)', color: '#059669' },
            { id: 'completed', label: 'Completed',                   color: '#0ea5e9' },
            { id: 'archived',  label: 'Archived',                    color: '#94a3b8' }
        ];

        tabs.forEach(tab => {
            const btn = document.createElement('button');
            btn.textContent   = tab.label;
            btn.style.cssText = 'padding:10px 20px;border:none;background:transparent;cursor:pointer;font-weight:600;border-bottom:3px solid transparent;margin-bottom:-2px;transition:all 0.2s;font-size:13px;';
            btn.onclick       = () => this.switchTab(tab.id);
            btn.dataset.tab   = tab.id;
            btn.dataset.color = tab.color;
            tabNav.appendChild(btn);
        });

        const tableWrap = document.getElementById('incomingTableWrap');
        if (tableWrap) tableWrap.parentNode.insertBefore(tabNav, tableWrap);
        this.updateTabStyles();
    },

    switchTab(tabId) {
        this.currentTab = tabId;
        this.updateTabStyles();
        this.render();
    },

    updateTabStyles() {
        document.querySelectorAll('#incomingTabNav button').forEach(btn => {
            const isActive = btn.dataset.tab === this.currentTab;
            btn.style.color             = isActive ? btn.dataset.color : '#6b7280';
            btn.style.borderBottomColor = isActive ? btn.dataset.color : 'transparent';
            btn.style.fontWeight        = isActive ? '700' : '600';
        });
    },

    async loadData() {
        try {
            const res  = await fetch('api/incoming_api.php?action=list');
            const data = await res.json();
            if (data.success) {
                this.data = data.data || [];
                this.updateStats();
            } else {
                toast.error(data.message || 'Failed to load data');
            }
        } catch (e) {
            toast.error('Failed to load data: ' + e.message);
        }
    },

    updateStats() {
        const s = {
            total:      this.data.filter(d => d.status !== 'Archived').length,
            pending:    this.data.filter(d => d.status === 'Pending').length,
            processing: this.data.filter(d => d.status === 'Processing').length,
            forwarded:  this.data.filter(d => d.status === 'Forwarded').length,
            completed:  this.data.filter(d => d.status === 'Completed').length,
        };
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        set('statInTotal',      s.total);
        set('statInPending',    s.pending);
        set('statInProcessing', s.processing);
        set('statInForwarded',  s.forwarded);
        set('statInCompleted',  s.completed);
    },

    filterData() {
        let filtered = [...this.data];
        if (this.currentTab === 'all')            filtered = filtered.filter(d => d.status !== 'Archived');
        else if (this.currentTab === 'active')    filtered = filtered.filter(d => d.status === 'Pending' || d.status === 'Processing' || d.status === 'Forwarded');
        else if (this.currentTab === 'completed') filtered = filtered.filter(d => d.status === 'Completed');
        else if (this.currentTab === 'archived')  filtered = filtered.filter(d => d.status === 'Archived');

        if (this.searchTerm) {
            filtered = filtered.filter(d =>
                (d.code||'').toLowerCase().includes(this.searchTerm) ||
                (d.title||'').toLowerCase().includes(this.searchTerm) ||
                (d.from_where||'').toLowerCase().includes(this.searchTerm) ||
                (d.category_type||'').toLowerCase().includes(this.searchTerm) ||
                (d.care_of_name||'').toLowerCase().includes(this.searchTerm)
            );
        }

        const sourceFilter = document.getElementById('filterSourceLevel');
        if (sourceFilter && sourceFilter.value) filtered = filtered.filter(d => d.source_level === sourceFilter.value);

        const careFilter = document.getElementById('filterCareOf');
        if (careFilter && careFilter.value) {
            const val  = careFilter.value;
            const myId = String(window.CURRENT_USER?.id || '');
            if (val === 'me')              filtered = filtered.filter(d => String(d.care_of) === myId);
            else if (val === 'unassigned') filtered = filtered.filter(d => !d.care_of && !d.care_of_name);
        }

        filtered.sort((a, b) => {
            let valA, valB;
            switch (this.sortBy) {
                case 'category': valA=(a.category_type||'').toLowerCase(); valB=(b.category_type||'').toLowerCase(); break;
                case 'source':   valA=(a.source_level||'').toLowerCase();  valB=(b.source_level||'').toLowerCase();  break;
                case 'status':   valA=(a.status||'').toLowerCase();        valB=(b.status||'').toLowerCase();        break;
                case 'assigned': valA=(a.care_of_name||'zzz').toLowerCase(); valB=(b.care_of_name||'zzz').toLowerCase(); break;
                default:         valA=new Date(a.date_received||0); valB=new Date(b.date_received||0); break;
            }
            if (valA < valB) return this.sortOrder === 'asc' ? -1 : 1;
            if (valA > valB) return this.sortOrder === 'asc' ?  1 : -1;
            return 0;
        });

        return filtered;
    },

    render() { this.renderTable(this.filterData()); },

    renderTable(data) {
        const wrap = document.getElementById('incomingTableWrap');
        if (!wrap) return;
        
        if (!data.length) {
            wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">—</div><div class="empty-text">No records found.</div></div>';
            return;
        }

        const statusColors = {
            'Pending':    'badge-pending',
            'Processing': 'badge-processing',
            'Forwarded':  'badge-forwarded',
            'Completed':  'badge-approved',
            'Archived':   'badge-archived'
        };
        
        const userLevel = Number(window.CURRENT_USER?.level ?? 99);
        const canForwardReply = userLevel === 1 || userLevel === 2;

        let html = `
        <table style="width:100%;min-width:900px;border-collapse:collapse;">
        <colgroup>
        <col style="width:130px">
        <col style="width:110px">
        <col style="width:100px">
        <col>
        <col style="width:150px">
        <col style="width:130px">
        <col style="width:110px">
        <col style="width:auto">
        </colgroup>
<thead>
<tr>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">CODE</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">CATEGORY</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">SOURCE</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;background:#f9fafb;">TITLE</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">CARE OF</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">DATE RECEIVED</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">STATUS</th>
  <th style="padding:12px;text-align:left;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;border-bottom:2px solid #e5e7eb;white-space:nowrap;background:#f9fafb;">ACTIONS</th>
</tr>
</thead>
<tbody>`;

        data.forEach(d => {
            const isUnread    = !d.is_viewed_by_current_user;
            const statusClass = statusColors[d.status] || '';
            const isActive    = d.status === 'Pending' || d.status === 'Processing' || d.status === 'Forwarded';
            const hasOutgoing = !!parseInt(d.has_outgoing);

            // ── Days elapsed ──────────────────────────────────────
            const baseMs   = d.last_updated_at
                ? new Date(d.last_updated_at).getTime()
                : new Date(String(d.date_received).slice(0,10) + 'T00:00:00').getTime();
            const daysGone = Math.floor((Date.now() - baseMs) / 86400000);
            let daysHtml   = '';
            if (d.status !== 'Completed' && d.status !== 'Archived') {
                if (daysGone >= 15) {
                    const dc = daysGone >= 30 ? '#dc2626' : '#d97706';
                    daysHtml = `<div style="font-size:10px;color:${dc};font-weight:600;margin-top:3px">${daysGone} day${daysGone!==1?'s':''} elapsed</div>`;
                } else if (daysGone > 0) {
                    daysHtml = `<div style="font-size:10px;color:#9ca3af;margin-top:3px">${daysGone} day${daysGone!==1?'s':''} elapsed</div>`;
                }
            }

            const categoryDisplay = d.category_type 
                ? this._esc(d.category_type) 
                : '<span style="color:#d1d5db;font-size:11px">—</span>';
            
            const sourceDisplay = d.source_level 
                ? this._esc(d.source_level) 
                : '<span style="color:#d1d5db;font-size:11px">—</span>';
            
            const careOfDisplay = d.care_of_name
                ? `<span style="font-size:13px;font-weight:600;color:#059669;">${this._esc(d.care_of_name)}</span>`
                : `<span style="color:#9ca3af;font-size:12px;">— Unassigned —</span>`;

            // ── Status badge with custom color for Forwarded ──────
            const statusBadge = d.status === 'Forwarded'
                ? `<span style="display:inline-block;background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap">Forwarded</span>`
                : `<span class="badge ${statusClass}" style="white-space:nowrap;font-size:11px;">${this._esc(d.status)}</span>`;

            let actions = '';

            if (canForwardReply && isActive) {
                if (hasOutgoing) {
                    actions += `<button class="btn btn-sm" disabled title="Outgoing reply already created — forwarding locked"
                        style="background:#e5e7eb;color:#9ca3af;cursor:not-allowed;border:1px solid #d1d5db;white-space:nowrap;font-size:11px;padding:5px 11px;">
                        Forwarded
                    </button>`;
                } else {
                    actions += `<button class="btn btn-sm btn-accent" onclick="IncomingApp.openForward(${d.id})" 
                        style="background:#f59e0b;color:white;white-space:nowrap;font-size:11px;padding:5px 11px;border:none;border-radius:6px;cursor:pointer;">Forward</button>`;
                }
            }

            if (isActive) {
                actions += `<button class="btn btn-sm btn-primary" onclick="IncomingApp.markComplete(${d.id})" 
                    style="white-space:nowrap;font-size:11px;padding:5px 11px;">Complete</button>`;
            }

            if (d.status === 'Completed') {
                actions += `<button class="btn btn-sm btn-ghost" onclick="IncomingApp.archive(${d.id})" 
                    style="white-space:nowrap;font-size:11px;padding:5px 11px;">Archive</button>`;
            }

            if (d.status === 'Archived') {
                actions += `<button class="btn btn-sm" onclick="IncomingApp.revert(${d.id})" 
                    style="background:#6366f1;color:white;white-space:nowrap;font-size:11px;padding:5px 11px;border:none;border-radius:6px;cursor:pointer;">Revert</button>`;
            }

            actions += `<button class="btn btn-sm btn-danger" onclick="IncomingApp.confirmDelete(${d.id})" 
                style="white-space:nowrap;font-size:11px;padding:5px 11px;">Delete</button>`;

            html += `<tr style="border-bottom:1px solid #f3f4f6;transition:background 0.15s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='white'">
  <td style="padding:12px;vertical-align:middle;font-size:13px;color:#374151;">
    <span class="code-badge" style="display:inline-block;background:#166534;color:white;font-size:11px;font-weight:700;padding:4px 8px;border-radius:4px;font-family:monospace;word-break:break-all;">${this._esc(d.code)}</span>
  </td>
  <td style="padding:12px;vertical-align:middle;font-size:12px;color:#374151;">${categoryDisplay}</td>
  <td style="padding:12px;vertical-align:middle;font-size:12px;color:#374151;">${sourceDisplay}</td>
  <td style="padding:12px;vertical-align:middle;">
    <a href="javascript:void(0)" onclick="IncomingApp.viewDetails(${d.id})"
       style="color:#059669;font-weight:${isUnread?'700':'500'};text-decoration:none;cursor:pointer;line-height:1.5;display:block;word-break:break-word;font-size:13px;">
      ${this._esc(d.title)}
    </a>
    ${isUnread ? '<span style="display:inline-block;background:#dc2626;color:white;font-size:10px;padding:1px 7px;border-radius:10px;margin-top:3px;font-weight:600;">New</span>' : ''}
  </td>
  <td style="padding:12px;vertical-align:middle;font-size:12px;">${careOfDisplay}</td>
  <td style="padding:12px;vertical-align:top;color:#374151;font-size:12px;">
    <div style="white-space:nowrap">${this._formatDate(d.date_received)}</div>${daysHtml}
  </td>
  <td style="padding:12px;vertical-align:middle;">${statusBadge}</td>
  <td style="padding:12px;vertical-align:middle;">
    <div style="display:flex;flex-wrap:nowrap;gap:4px;align-items:center;white-space:nowrap;">${actions}</div>
  </td>
</tr>`;
        });

        html += '</tbody></table>';
        wrap.innerHTML = html;
    },

    // ── VIEW DETAILS with COMMENTS ────────────────────────────────
    async viewDetails(id) {
        this.currentViewId = id;
        const record = this.data.find(r => r.id === id);
        if (record) { record.is_viewed_by_current_user = 1; this.render(); }

        const viewModal = document.getElementById('incomingViewOverlay');
        if (!viewModal) return;
        viewModal.classList.remove('hidden');
        viewModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        const bodyEl = document.getElementById('incomingViewBody');
        if (bodyEl) bodyEl.innerHTML = '<div class="loading-box"><div class="spinner"></div></div>';

        try {
            const res  = await fetch(`api/incoming_api.php?action=view&id=${id}`);
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            const d = data.data;

            const hasOutgoing = !!parseInt(d.has_outgoing);

            let html = '';

            // ── FILES ────────────────────────────────────────────
            if (d.files && d.files.length) {
                html += '<div style="border:2px solid #059669;background:#f0fdf4;padding:12px 16px;border-radius:8px;margin-bottom:16px;text-align:center">';
                html += '<div style="font-size:11px;font-weight:700;color:#059669;letter-spacing:.05em;margin-bottom:10px">FILES</div>';
                html += '<div style="display:flex;flex-wrap:wrap;justify-content:center;gap:8px;">';
                d.files.forEach(f => {
                    let fileUrl = f.filepath;
                    if (!fileUrl.startsWith('http') && !fileUrl.startsWith('/')) {
                        const base = window.location.pathname.split('/').slice(0,-1).join('/');
                        fileUrl = base + '/' + fileUrl;
                    }
                    html += `<a href="${fileUrl}" target="_blank" style="padding:6px 12px;background:white;border:1px solid #d1fae5;border-radius:6px;color:#059669;text-decoration:none;font-weight:500;font-size:12px;">${this._esc(f.filename)}</a>`;
                });
                html += '</div></div>';
            }

            // ── CODE + STATUS top row ────────────────────────────
            html += `<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;padding-bottom:10px;border-bottom:2px solid #f3f4f6;"><span class="code-badge">${this._esc(d.code)}</span><span class="badge badge-${(d.status||'').toLowerCase()}">${this._esc(d.status)}</span></div>`;

            const row = (label, val) => `<div style="display:flex;align-items:baseline;padding:6px 0;border-bottom:1px solid #f3f4f6;">
                <span style="font-size:11px;font-weight:700;color:#9ca3af;letter-spacing:.04em;width:120px;min-width:120px;flex-shrink:0">${label}</span>
                <span style="font-size:13px;color:#1f2937;word-break:break-word;white-space:normal;overflow-wrap:anywhere;flex:1;">${val}</span>
            </div>`;

            html += row('TITLE',        `<strong style="color:#111827">${this._esc(d.title)}</strong>`);
            html += row('RECEIVED BY',  `<span style="color:#047857;font-weight:600">${this._esc(d.received_by_name||d.focal_person||'System')}</span>`);
            if (d.care_of_name)
                html += row('CARE OF',  `<span style="color:#92400e;font-weight:600">${this._esc(d.care_of_name)}</span>`);
            if (d.remarks)
                html += row('REMARKS',  `<span style="color:#78350f">${this._esc(d.remarks)}</span>`);
            html += row('DATE RECEIVED', this._formatDate(d.date_received));
            html += row('RECEIVED VIA',  this._esc(d.received_via));
            html += row('FROM',          this._esc(d.from_where));
            html += row('CATEGORY',      d.category_type ? this._esc(d.category_type) : '<span style="color:#d1d5db">—</span>');
            html += row('SOURCE LEVEL',  d.source_level  ? this._esc(d.source_level)  : '<span style="color:#d1d5db">—</span>');
            html += row('TYPE',          this._esc(d.comm_type));

            // ── Concerned Department — from latest forward ────────
            const latestFwd = d.forwards && d.forwards.length ? d.forwards[d.forwards.length - 1] : null;
            const deptName  = latestFwd?.forwarded_to_dept_name || null;
            if (deptName) {
                html += row('CONCERNED DEPT', `<span style="display:inline-block;background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;font-weight:700;padding:2px 10px;border-radius:12px;font-size:12px;">${this._esc(deptName)}</span>`);
            }

            // ── Forward history ────────────
            if (d.forwards && d.forwards.length) {
                html += '<div style="margin-top:16px;padding-top:12px;border-top:2px solid #f3f4f6;">';
                html += '<div style="font-size:11px;font-weight:700;color:#9ca3af;letter-spacing:.04em;margin-bottom:10px;">HISTORY / NOTES / INSTRUCTIONS</div>';

                d.forwards.forEach(f => {
                    html += `<div style="background:#fffbeb;border:1.5px solid #fcd34d;border-radius:8px;overflow:hidden;margin-bottom:8px;">
                        <div style="background:#fef3c7;border-bottom:1.5px solid #fcd34d;padding:7px 14px;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                            <span style="font-size:10px;font-weight:800;color:#92400e;letter-spacing:.08em;text-transform:uppercase;">ATTENTION:</span>
                            <span style="font-size:14px;font-weight:800;color:#78350f;letter-spacing:.01em;">${this._esc(f.forwarded_to_user_name||'Unknown')}</span>
                        </div>
                        <div style="padding:8px 14px;display:flex;flex-wrap:wrap;align-items:center;gap:6px;${f.notes ? 'margin-bottom:8px;' : ''}">
                            <span style="font-size:11px;color:#6b7280;">by <strong>${this._esc(f.forwarded_by_name)}</strong></span>
                            <span style="color:#d1d5db;">&middot;</span>
                            <span style="font-size:11px;color:#9ca3af;">${this._formatDateTime(f.forwarded_at)}</span>
                        </div>
                        ${f.notes ? `<div style="margin:0 14px 10px;background:white;border-left:3px solid #f59e0b;padding:7px 10px;border-radius:4px;font-size:12px;color:#92400e;word-break:break-word;white-space:normal;overflow-wrap:anywhere;line-height:1.6;"><strong>Instructions:</strong> ${this._esc(f.notes)}</div>` : ''}
                    </div>`;
                });

                html += '</div>';
            }

            // ── Archived by ─────────────────────────────
            if (d.status === 'Archived' && d.archived_by_name) {
                html += `<div style="margin-top:12px;padding:7px 0;border-top:1px solid #f3f4f6;display:flex;align-items:baseline;"><span style="font-size:11px;font-weight:700;color:#9ca3af;letter-spacing:.04em;width:120px;flex-shrink:0">ARCHIVED BY</span><span style="font-size:13px;color:#64748b;font-weight:600">${this._esc(d.archived_by_name)}</span>${d.archived_at ? `<span style="font-size:11px;color:#9ca3af;margin-left:8px">${this._formatDateTime(d.archived_at)}</span>` : ''}</div>`;
            }

            // ── LOAD COMMENTS ────────────────────────────
            let commentsHtml = '';
            try {
                const commRes = await fetch(`api/incoming_api.php?action=get_comments&incoming_id=${id}`);
                const commData = await commRes.json();
                if (commData.success && commData.data && commData.data.length > 0) {
                    commentsHtml = this.displayCommentsInView(commData.data, id);
                }
            } catch (e) {
                console.error('Failed to load comments:', e);
            }
            
            if (bodyEl) bodyEl.innerHTML = html + commentsHtml;

            const rec       = this.data.find(r => r.id === id);
            const userLevel = Number(window.CURRENT_USER?.level ?? 99);
            const canFwd    = userLevel === 1 || userLevel === 2;
            const isActive  = rec && (rec.status === 'Pending' || rec.status === 'Processing' || rec.status === 'Forwarded');

            const show = (btnId, visible, handler) => {
                const b = document.getElementById(btnId);
                if (!b) return;
                const clone = b.cloneNode(true);
                b.parentNode.replaceChild(clone, b);
                clone.style.display = visible ? 'inline-flex' : 'none';
                if (visible && handler) clone.addEventListener('click', handler);
            };

            show('viewForwardBtn',  canFwd && !!isActive && !hasOutgoing, () => { this.closeView(); this.openForward(id); });
            show('viewCompleteBtn', !!isActive,                           async () => { await this.markComplete(id); this.closeView(); });
            show('viewReplyBtn',    false, null);
            show('viewArchiveBtn',  rec && rec.status === 'Completed',    async () => { await this.archive(id); this.closeView(); });
            show('viewDeleteBtn',   true,                                 async () => { await this.confirmDelete(id); this.closeView(); });
            
            const showCommentBtn = rec && rec.status !== 'Completed' && rec.status !== 'Archived';
            show('viewAddCommentBtn', showCommentBtn, null);

        } catch (e) {
            if (bodyEl) bodyEl.innerHTML = `<div style="color:red;padding:20px">Error: ${e.message}</div>`;
        }
    },

    // ── COMMENT FUNCTIONS ─────────────────────────────────────────
    displayCommentsInView(comments, incomingId) {
        if (!comments || comments.length === 0) return '';
        const ORD = ['1st','2nd','3rd','4th','5th','6th','7th','8th','9th','10th'];
        let html = '<div style="margin-top:16px;padding-top:12px;border-top:2px solid #f3f4f6;">';
        html += '<div style="font-size:11px;font-weight:700;color:#9ca3af;letter-spacing:.04em;margin-bottom:10px;">COMMENTS / UPDATES</div>';
        html += '<div class="trail-timeline">';
        comments.forEach((c, i) => {
            html += `<div class="trail-item">
                <div class="trail-item-header" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <div style="width:26px;height:26px;border-radius:50%;background:${c.user_color || '#6b7280'};color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:10px;flex-shrink:0;">
                        ${this._esc(c.user_initials || 'U')}
                    </div>
                    <span class="trail-item-seq">${ORD[i] || `${i+1}th`} Comment</span>
                    <span class="trail-item-date">${this._formatDateTime(c.created_at)}</span>
                    <span class="trail-item-user">by ${this._esc(c.user_name)}</span>
                </div>
                <div class="trail-item-note" style="white-space:pre-wrap;">${this._esc(c.comment)}</div>
            </div>`;
        });
        html += '</div></div>';
        return html;
    },

    openAddComment() {
        if (!this.currentViewId) { toast.error('No communication selected'); return; }
        const modal = document.getElementById('incomingAddCommentOverlay');
        if (!modal) { console.error('Comment modal not found'); return; }
        document.getElementById('commentIncomingId').value = this.currentViewId;
        document.getElementById('commentText').value = '';
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        setTimeout(() => { const t = document.getElementById('commentText'); if (t) t.focus(); }, 100);
    },

    closeAddComment() {
        const modal = document.getElementById('incomingAddCommentOverlay');
        if (modal) { modal.classList.add('hidden'); modal.style.display = 'none'; document.body.style.overflow = ''; }
        document.getElementById('commentText').value = '';
    },

    async submitComment() {
        const incomingId = parseInt(document.getElementById('commentIncomingId').value);
        const comment    = document.getElementById('commentText').value.trim();
        if (!comment)    { toast.error('Please enter a comment'); document.getElementById('commentText').focus(); return; }
        if (!incomingId) { toast.error('Invalid communication ID'); return; }
        const rec = this.data.find(r => r.id === incomingId);
        if (rec && (rec.status === 'Completed' || rec.status === 'Archived')) {
            toast.error('Cannot add comments to completed/archived communications'); return;
        }
        const btn = document.querySelector('#incomingAddCommentOverlay .btn-primary');
        if (!btn) return;
        const originalHTML = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span style="opacity:.7">Adding...</span>';
        try {
            const res  = await fetch('api/incoming_api.php?action=add_comment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ incoming_id: incomingId, comment })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Comment added successfully');
            this.closeAddComment();
            await this.viewDetails(incomingId);
        } catch (e) { toast.error(e.message); }
        finally { btn.disabled = false; btn.innerHTML = originalHTML; }
    },

    // ── SAVE NEW ──────────────────────────────────────────────────
    async saveIncoming() {
        const btn = document.querySelector('#incomingFormOverlay .modal-footer .btn-primary');
        if (!btn || btn.disabled) return;
        const form     = document.getElementById('incomingForm');
        const required = ['title','date_received','received_via','from_where','category_type','source_level','comm_type'];
        for (const name of required) {
            const el = form.elements[name];
            if (!el || !el.value.trim()) { toast.error(`Please fill in: ${name.replace(/_/g,' ')}`); el && el.focus(); return; }
        }
        const originalHTML = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span style="opacity:.7">Saving…</span>';
        try {
            const res  = await fetch('api/incoming_api.php?action=create', {
                method: 'POST', headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN }, body: new FormData(form)
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Created! Code: ' + data.data.code);
            this.closeForm(); form.reset();
            await this.loadData(); this.render();
        } catch (e) { toast.error(e.message); }
        finally { btn.disabled = false; btn.innerHTML = originalHTML; }
    },

    // ── FORWARD ───────────────────────────────────────────────────
    async openForward(id) {
        const rec = this.data.find(r => r.id === id);
        if (rec && parseInt(rec.has_outgoing)) {
            toast.error('Forwarding is locked — an outgoing reply already exists for this record.');
            return;
        }
        const modal = document.getElementById('incomingForwardOverlay');
        if (!modal) return;
        document.getElementById('fwdId').value = id;
        const userSelect = document.getElementById('fwdUser');
        userSelect.innerHTML = '<option value="">-- Select User --</option>';
        (window.USERS_LIST || []).forEach(u => {
            const lvlLabel = u.level == 2 ? ' ⭐' : '';
            userSelect.innerHTML += `<option value="${u.id}">${this._esc(u.full_name)} (${this._esc(u.position||'N/A')})${lvlLabel}</option>`;
        });
        const deptSelect = document.getElementById('fwdDept');
        deptSelect.innerHTML = '<option value="">-- Select Department --</option>';
        (window.DEPTS_LIST || []).forEach(d => {
            deptSelect.innerHTML += `<option value="${d.id}">${this._esc(d.name)}</option>`;
        });
        deptSelect.innerHTML += '<option value="__new__" style="color:#059669;font-style:italic">+ Add New Department</option>';
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    },

    async saveForward() {
        const id     = parseInt(document.getElementById('fwdId').value);
        const toUser = document.getElementById('fwdUser').value;
        const toDept = document.getElementById('fwdDept').value;
        const notes  = document.getElementById('fwdNotes').value.trim();
        if (!toUser) { toast.error('Please select a user.'); return; }
        try {
            const res  = await fetch('api/incoming_api.php?action=forward', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ id, to_user: parseInt(toUser), to_dept: parseInt(toDept) || 0, notes })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.closeForward();
            await this.loadData(); this.render();
            if (data.auto_created) {
                toast.success(`Forwarded to ${data.target_user_name} — outgoing reply auto-created!`);
                setTimeout(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', 'outgoing');
                    window.location.href = url.toString();
                }, 1500);
            } else {
                toast.success(`Forwarded to ${data.target_user_name} successfully!`);
            }
        } catch (e) { toast.error(e.message); }
    },

    // ── STATUS ACTIONS ────────────────────────────────────────────
    async markComplete(id) {
        if (!confirm('Mark as completed?')) return;
        try {
            const res  = await fetch('api/incoming_api.php?action=complete', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Marked as completed!');
            await this.loadData(); this.render();
        } catch (e) { toast.error(e.message); }
    },

    async archive(id) {
        if (!confirm('Archive this record?')) return;
        try {
            const res  = await fetch('api/incoming_api.php?action=archive', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Archived!');
            await this.loadData(); this.render();
        } catch (e) { toast.error(e.message); }
    },

    async revert(id) {
        if (!confirm('Revert to Completed?')) return;
        try {
            const res  = await fetch('api/incoming_api.php?action=revert', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Reverted to Completed!');
            this.switchTab('all');
            await this.loadData(); this.render();
        } catch (e) { toast.error(e.message); }
    },

    async confirmDelete(id) {
        if (!confirm('Delete this record? This cannot be undone.')) return;
        try {
            const res  = await fetch('api/incoming_api.php?action=delete', {
                method: 'DELETE', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            toast.success('Deleted!');
            await this.loadData(); this.render();
        } catch (e) { toast.error(e.message); }
    },

    // ── MODAL OPEN / CLOSE ────────────────────────────────────────
    openForm() {
        const modal = document.getElementById('incomingFormOverlay');
        if (!modal) return;
        modal.classList.remove('hidden'); modal.style.display = 'flex'; document.body.style.overflow = 'hidden';
    },
    closeForm() {
        const modal = document.getElementById('incomingFormOverlay');
        if (modal) { modal.classList.add('hidden'); modal.style.display = 'none'; document.body.style.overflow = ''; }
    },
    closeView() {
        const modal = document.getElementById('incomingViewOverlay');
        if (modal) { modal.classList.add('hidden'); modal.style.display = 'none'; document.body.style.overflow = ''; }
        this.currentViewId = null;
    },

    // ── INLINE ADD DEPARTMENT (dropdown-triggered) ────────────────
    onDeptChange(sel) {
        const box = document.getElementById('addDeptBox');
        const inp = document.getElementById('newDeptName');
        if (sel.value === '__new__') {
            if (box) { box.style.display = 'block'; }
            if (inp) { inp.value = ''; setTimeout(() => inp.focus(), 50); }
        } else {
            if (box) box.style.display = 'none';
        }
    },

    cancelAddDept() {
        const box = document.getElementById('addDeptBox');
        const inp = document.getElementById('newDeptName');
        const sel = document.getElementById('fwdDept');
        if (box) box.style.display = 'none';
        if (inp) inp.value = '';
        if (sel) sel.value = '';  // reset to blank
    },

    async saveNewDept() {
        const inp  = document.getElementById('newDeptName');
        const name = inp ? inp.value.trim() : '';
        if (!name) { toast.error('Please enter a department name.'); inp && inp.focus(); return; }

        const saveBtn = document.querySelector('#addDeptBox button');
        const orig    = saveBtn ? saveBtn.textContent : '';
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Saving...'; }

        try {
            const res  = await fetch('api/incoming_api.php?action=add_department', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ name })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);

            const newDept = { id: data.data.id, name: data.data.name };
            if (window.DEPTS_LIST) window.DEPTS_LIST.push(newDept);

            // Insert new option before "__new__" sentinel and select it
            const sel = document.getElementById('fwdDept');
            if (sel) {
                const newOpt   = document.createElement('option');
                newOpt.value   = newDept.id;
                newOpt.textContent = newDept.name;
                const sentinel = sel.querySelector('option[value="__new__"]');
                if (sentinel) sel.insertBefore(newOpt, sentinel);
                else sel.appendChild(newOpt);
                sel.value = newDept.id;
            }

            // Hide the input box
            const box = document.getElementById('addDeptBox');
            if (box) box.style.display = 'none';
            if (inp) inp.value = '';

            toast.success(`Department "${name}" saved.`);
        } catch (e) {
            toast.error(e.message || 'Failed to save department.');
        } finally {
            if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = orig; }
        }
    },

    closeForward() {
        const modal = document.getElementById('incomingForwardOverlay');
        if (modal) { modal.classList.add('hidden'); modal.style.display = 'none'; document.body.style.overflow = ''; }
        const n = document.getElementById('fwdNotes'); if (n) n.value = '';
        // Reset add-dept box
        const box = document.getElementById('addDeptBox');
        const inp = document.getElementById('newDeptName');
        if (box) box.style.display = 'none';
        if (inp) inp.value = '';
    },

    _esc(str) {
        if (!str) return '';
        const d = document.createElement('div'); d.textContent = str; return d.innerHTML;
    },
    _formatDate(dateStr) {
        if (!dateStr) return 'N/A';
        return new Date(String(dateStr).slice(0,10) + 'T00:00:00')
            .toLocaleDateString('en-PH', { year:'numeric', month:'short', day:'numeric' });
    },
    _formatDateTime(dateStr) {
        if (!dateStr) return 'N/A';
        return new Date(dateStr)
            .toLocaleString('en-PH', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => IncomingApp.init());
} else {
    IncomingApp.init();
}