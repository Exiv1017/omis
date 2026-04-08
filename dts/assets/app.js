/**
 * OM TRAIL SYSTEM — OUTGOING COMMUNICATIONS
 */
"use strict";

class ApiService {
    async request(url, method = 'GET', body = null) {
        const opts = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '',
            },
        };
        if (body) opts.body = JSON.stringify(body);
        const res  = await fetch(url, opts);
        if (res.status === 401) { window.location.href = 'login.php?reason=auth'; throw new Error('Session expired.'); }
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch (e) { console.error('Non-JSON:', text); throw new Error('Server error. Check PHP logs.'); }
        if (!data.success) throw new Error(data.message || 'Request failed');
        return data;
    }

    async uploadFile(commId, file, isSignature = 0) {
        const formData = new FormData();
        formData.append('comm_id', commId);
        formData.append('file', file);
        formData.append('is_signature', isSignature);

        const res = await fetch('api/file_upload_api.php', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '',
            },
            body: formData
        });

        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch (e) { console.error('Non-JSON:', text); throw new Error('Upload failed'); }
        if (!data.success) throw new Error(data.message || 'Upload failed');
        return data;
    }

    listComms(p = {})  { return this.request(`api/comm_api.php?action=list&${new URLSearchParams(p)}`); }
    createComm(b)      { return this.request('api/comm_api.php?action=create',  'POST',   b); }
    deleteComm(id)     { return this.request('api/comm_api.php?action=delete',  'DELETE', { id }); }
    getTrail(id)       { return this.request(`api/response_api.php?action=trail&id=${id}`); }
    addResponse(b)     { return this.request('api/response_api.php?action=add', 'POST',   b); }
    getLogs()          { return this.request('api/log_api.php'); }
}

class ToastManager {
    constructor(id) { this.el = document.getElementById(id); }
    show(msg, type = 'success') {
        if (!this.el) return;
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        t.innerHTML = `<span>${msg}</span>`;
        this.el.appendChild(t);
        setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 350); }, 3500);
    }
    success(m) { this.show(m, 'success'); }
    error(m)   { this.show(m, 'danger');  }
    info(m)    { this.show(m, 'info');    }
    warn(m)    { this.show(m, 'warn');    }
}

class ModalManager {
    constructor() {
        this._all = [
            'commFormOverlay','trailOverlay','responseOverlay',
            'deliveryOverlay','receivedOverlay','confirmOverlay','logsOverlay',
        ];
        const bind = () => this._all.forEach(id => {
            const el = document.getElementById(id);
            if (el && !el._mm) {
                el.addEventListener('click', e => { if (e.target === el) this.close(id); });
                el._mm = true;
            }
        });
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', bind) : bind();
        document.addEventListener('keydown', e => { if (e.key === 'Escape') this.closeTop(); });
    }
    open(id) {
        const el = document.getElementById(id);
        if (!el) { console.warn('Modal not found:', id); return; }
        el.style.display = 'flex'; el.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        if (!el._mm) {
            el.addEventListener('click', e => { if (e.target === el) this.close(id); });
            el._mm = true;
        }
    }
    close(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.style.display = 'none'; el.classList.add('hidden');
        if (!this._all.some(i => { const m = document.getElementById(i); return m?.style.display === 'flex'; }))
            document.body.style.overflow = '';
    }
    closeTop() {
        for (let i = this._all.length - 1; i >= 0; i--) {
            const el = document.getElementById(this._all[i]);
            if (el?.style.display === 'flex') { this.close(this._all[i]); return; }
        }
    }
}

class TableRenderer {
    renderAll(grouped, total, page = 1) {
        if (!grouped || !Object.keys(grouped).length)
            return `<div class="empty-state"><div class="empty-icon">—</div><div class="empty-text">No communications found.</div></div>`;

        const allRows = [];
        for (const [month, rows] of Object.entries(grouped)) rows.forEach(r => allRows.push({...r, _month: month}));

        const perPage = 10, totalR = allRows.length, pages = Math.ceil(totalR / perPage);
        const safePage = Math.min(Math.max(parseInt(page) || 1, 1), pages || 1);
        const start = (safePage - 1) * perPage, slice = allRows.slice(start, start + perPage);

        const sg = {};
        slice.forEach(r => { (sg[r._month] = sg[r._month] || []).push(r); });

        let html = '';
        for (const [month, rows] of Object.entries(sg)) {
            html += `<div class="month-header">
              <span class="month-title">${this._e(month)}</span>
              <span class="month-count">${rows.length} record${rows.length !== 1 ? 's' : ''}</span>
            </div>
            <div class="table-wrap" style="overflow-x:auto">
              <table style="width:100%;min-width:900px;border-collapse:collapse;table-layout:fixed;">
                <thead><tr>
                  <th style="width:150px;padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;white-space:nowrap;">Date Received</th>
                  <th style="padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;">Communication Title</th>
                  <th style="width:180px;padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;">Target Address</th>
                  <th style="width:120px;padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;">Status</th>
                  <th style="width:95px;padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;text-align:center;">Responses</th>
                  <th style="width:200px;padding:10px 12px;font-size:11px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #e5e7eb;background:#f9fafb;white-space:nowrap;">Actions</th>
                </tr></thead>
                <tbody>${rows.map(r => this._row(r)).join('')}</tbody>
              </table>
            </div>`;
        }

        if (pages > 1) {
            const from = start + 1, to = Math.min(start + perPage, totalR);
            let p = `<div class="pagination"><span class="page-info">Showing ${from}&ndash;${to} of ${totalR}</span><div class="page-btns">`;
            p += `<button class="page-btn${safePage === 1 ? ' disabled' : ''}" onclick="OutgoingApp.goToPage(${safePage - 1})" ${safePage === 1 ? 'disabled' : ''}>&larr; Prev</button>`;
            for (let i = 1; i <= pages; i++) {
                if (i === 1 || i === pages || (i >= safePage - 2 && i <= safePage + 2))
                    p += `<button class="page-btn${i === safePage ? ' active' : ''}" onclick="OutgoingApp.goToPage(${i})">${i}</button>`;
                else if (i === safePage - 3 || i === safePage + 3) p += `<span class="page-ellipsis">&hellip;</span>`;
            }
            p += `<button class="page-btn${safePage === pages ? ' disabled' : ''}" onclick="OutgoingApp.goToPage(${safePage + 1})" ${safePage === pages ? 'disabled' : ''}>Next &rarr;</button></div></div>`;
            html += p;
        }
        return html;
    }

    // Count working days Mon–Fri only from startStr up to (not including) today
    _workingDays(startStr) {
        const start = new Date(String(startStr).slice(0, 10) + 'T00:00:00');
        const today = new Date(); today.setHours(0, 0, 0, 0);
        if (start >= today) return 0;
        let count = 0, cur = new Date(start);
        while (cur < today) {
            cur.setDate(cur.getDate() + 1);
            const dow = cur.getDay();
            if (dow !== 0 && dow !== 6) count++;
        }
        return count;
    }

    _row(c) {
        const BADGE = {
            null:            'background:#e5e7eb;color:#4b5563;border:1px solid #d1d5db',
            'Drafted':       'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
            'For Signature': 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
            'Signed':        'background:#d1fae5;color:#065f46;border:1px solid #6ee7b7',
            'Forwarded':     'background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe',
            'Received':      'background:#d1fae5;color:#065f46;border:1px solid #6ee7b7',
            'On-going':      'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
            'Pending':       'background:#ede9fe;color:#5b21b6;border:1px solid #c4b5fd',
            'Success':       'background:#dcfce7;color:#14532d;border:1px solid #86efac',
        };

        const status      = c.status || null;
        const statusLabel = status === null ? 'No Status' : status;
        const bStyle      = BADGE[status] || BADGE['Drafted'];
        const respCount   = parseInt(c.response_count) || 0;

        // ── Date helpers ─────────────────────────────────────────
        const _fds = v => v ? new Date(String(v).slice(0, 10) + 'T00:00:00')
            .toLocaleDateString('en-PH', {month:'short', day:'numeric', year:'numeric'}) : '';
        const _lra = c.last_response_at
            ? new Date(c.last_response_at).toLocaleDateString('en-PH', {month:'short', day:'numeric', year:'numeric'})
            : '';

        // ── Status-based date label shown under date_received ────
        // For Signature / On-going / Pending / No Status = nothing shown
        const statusDateMap = {
            'Drafted':   _lra        ? `Date drafted: ${_lra}`            : '',
            'Signed':    _lra        ? `Date signed: ${_lra}`             : '',
            'Forwarded': c.date_sent ? `Fwd date: ${_fds(c.date_sent)}`   : '',
            'Received':  _lra        ? `Date received: ${_lra}`           : '',
            'Success':   _lra        ? `Date completed: ${_lra}`          : '',
        };
        const statusDateTxt = statusDateMap[status] || '';

        // ── Working days — only counted from date_sent (fwd date) ─
        let daysHtml = '';
        if (c.date_sent && status !== 'Success') {
            const wd    = this._workingDays(c.date_sent);
            const label = wd === 0 ? 'Forwarded today'
                : `${wd} working day${wd !== 1 ? 's' : ''} since forwarded`;
            if (wd >= 30)      daysHtml = `<div style="font-size:10px;color:#dc2626;font-weight:600;margin-top:2px;">${label}</div>`;
            else if (wd >= 15) daysHtml = `<div style="font-size:10px;color:#d97706;font-weight:500;margin-top:2px;">${label}</div>`;
            else               daysHtml = `<div style="font-size:10px;color:#9ca3af;margin-top:2px;">${label}</div>`;
        }

        // ── Follow-up badge for On-going ─────────────────────────
        let followUp = '';
        if (status === 'On-going') {
            const last = c.last_response_at ? new Date(c.last_response_at) : new Date(c.date_received);
            const d    = Math.floor((Date.now() - last.getTime()) / 86400000);
            if      (d >= 45) followUp = `<div class="followup-badge overdue">${d}d — OVERDUE</div>`;
            else if (d >= 30) followUp = `<div class="followup-badge urgent">${d}d — Urgent</div>`;
            else if (d >= 15) followUp = `<div class="followup-badge warn">${d}d — Follow-up needed</div>`;
        }

        const refHtml = c.incoming_ref_code
            ? `<div style="font-size:10px;color:#9ca3af;margin-top:1px">Re: <strong style="color:#059669">${this._e(c.incoming_ref_code)}</strong></div>`
            : '';

        const commCodeHtml = c.comm_code
            ? `<div style="font-size:10px;color:#6b7280;margin-top:2px;font-family:monospace;letter-spacing:.3px">${this._e(c.comm_code)}</div>`
            : '';

        const sid = parseInt(c.id);
        const sDs = this._e(c.date_sent     ? c.date_sent.slice(0, 10)     : '');
        const sDr = this._e(c.date_received ? c.date_received.slice(0, 10) : '');
        const sTi = this._e(c.title);
        const sAd = this._e(c.target_address);
        const sSt = this._e(statusLabel);

        const updateBtn = `<button class="btn btn-accent btn-sm"
            data-id="${sid}" data-daterecv="${sDr}" data-datesent="${sDs}"
            data-title="${sTi}" data-addr="${sAd}" data-status="${sSt}" data-count="${respCount}"
            onclick="event.stopPropagation();OutgoingApp._updateFromBtn(this)">Update</button>`;

        return `<tr style="border-bottom:1px solid #f3f4f6;">
          <td style="padding:10px 12px;vertical-align:top;">
            <div style="font-size:13px;font-weight:500;">${this._d(c.date_received)}</div>
            ${statusDateTxt ? `<div style="font-size:10px;color:#6b7280;margin-top:3px;">${statusDateTxt}</div>` : ''}
            ${daysHtml}
          </td>
          <td style="padding:10px 12px;vertical-align:top;cursor:pointer;" data-id="${sid}" onclick="OutgoingApp.openTrail(this.dataset.id)" title="Click to view trail">
            <div style="font-size:13px;color:#111827;font-weight:500;">${this._e(c.title)}</div>
            ${commCodeHtml}${refHtml}${followUp}
          </td>
          <td style="padding:10px 12px;vertical-align:top;font-size:12px;color:#6b7280;">${this._e(c.target_address)}</td>
          <td style="padding:10px 12px;vertical-align:middle;">
            <span style="${bStyle};display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap">${statusLabel}</span>
          </td>
          <td style="padding:10px 12px;vertical-align:middle;text-align:center;font-size:13px;${respCount > 0 ? 'font-weight:600;color:var(--green)' : 'color:#9ca3af'}">
            ${respCount}<br><span style="font-size:10px;font-weight:400;">response${respCount !== 1 ? 's' : ''}</span>
          </td>
          <td style="padding:10px 12px;vertical-align:middle;white-space:nowrap;width:200px;overflow:visible;">
            <div style="display:flex;gap:4px;align-items:center;">
              <button class="btn btn-ghost btn-sm" data-id="${sid}"
                onclick="event.stopPropagation();OutgoingApp.openTrail(this.dataset.id)">View</button>
              ${updateBtn}
              <button class="btn btn-danger btn-sm" data-id="${sid}"
                onclick="event.stopPropagation();OutgoingApp.confirmDelete(this.dataset.id)">Delete</button>
            </div>
          </td>
        </tr>`;
    }

    _d(v) {
        if (!v) return '—';
        return new Date(String(v).slice(0, 10) + 'T00:00:00').toLocaleDateString('en-PH', {year:'numeric', month:'long', day:'numeric'});
    }
    _e(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
}

class OmTrailApp {
    constructor() {
        this.api      = new ApiService();
        this.toast    = new ToastManager('toastContainer');
        this.modal    = new ModalManager();
        this.renderer = new TableRenderer();
        this._page    = 1;
        this._grouped = {};
        this._total   = 0;
        this._delId   = null;
        this._commId  = null;
        this._staged  = null;
    }

    init() { this.applyFilters(); }

    applyFilters() {
        this._page = 1;
        const wrap = document.getElementById('outgoingTableWrap');
        const p = {
            search: document.getElementById('outgoingSearch')?.value?.trim() || '',
            month:  document.getElementById('outgoingMonth')?.value || '',
            year:   document.getElementById('outgoingYear')?.value || '',
            status: document.getElementById('outgoingStatus')?.value || '',
        };
        if (wrap) wrap.innerHTML = `<div class="loading-box"><div class="spinner"></div></div>`;
        this.api.listComms(p).then(res => {
            const d = res.data ?? res;
            this._grouped = d.grouped || {}; this._total = d.total_filtered ?? 0;
            if (wrap) wrap.innerHTML = this.renderer.renderAll(this._grouped, this._total, this._page);
            if (d.stats) this._stats(d.stats);
        }).catch(err => {
            if (wrap) wrap.innerHTML = `<div class="empty-state"><div class="empty-text">${err.message}</div></div>`;
            this.toast.error(err.message);
        });
    }

    clearFilters() {
        ['outgoingSearch','outgoingMonth','outgoingYear','outgoingStatus'].forEach(id => {
            const el = document.getElementById(id); if (el) el.value = '';
        });
        this.applyFilters();
    }

    goToPage(p) {
        this._page = parseInt(p) || 1;
        const wrap = document.getElementById('outgoingTableWrap');
        if (wrap) { wrap.innerHTML = this.renderer.renderAll(this._grouped, this._total, this._page); wrap.scrollIntoView({behavior:'smooth', block:'start'}); }
    }

    _stats(s) {
        const m = {
            statTotal:s.total??0,
            statNoStatus:s.no_status??0,
            statDrafted:s.drafted??0,
            statForSignature:s.for_signature??0,
            statSigned:s.signed??0,
            statForwarded:s.forwarded??0,
            statReceived:s.received??0,
            statOngoing:s.ongoing??0,
            statPending:s.pending??0,
            statSuccess:s.success??0
        };
        for (const [id, v] of Object.entries(m)) { const el = document.getElementById(id); if (el) el.textContent = v; }
    }

    openAddForm() {
        const g = id => document.getElementById(id);
        g('commFormTitle').textContent = 'New Communication';
        g('fId').value = '';
        g('fDateReceived').value = new Date().toISOString().slice(0, 10);
        g('fDateReceived').readOnly = false;
        g('fDateReceivedLockNote')?.classList.add('hidden');
        g('fDateSent').value = ''; g('fTitle').value = ''; g('fAddress').value = '';
        const fs = g('fStatus'); if (fs) fs.value = 'No Status';
        const fileInput = g('fFiles');
        if (fileInput) {
            fileInput.value = '';
            fileInput.addEventListener('change', () => this._previewFiles());
        }
        const preview = g('filePreview'); if (preview) preview.innerHTML = '';
        updateCharCount();
        this.modal.open('commFormOverlay');
    }

    _previewFiles() {
        const fileInput = document.getElementById('fFiles');
        const preview   = document.getElementById('filePreview');
        if (!fileInput || !preview) return;
        preview.innerHTML = '';
        for (let file of fileInput.files) {
            const sizeKB = (file.size / 1024).toFixed(1);
            const badge  = document.createElement('div');
            badge.style.cssText = 'display:flex;align-items:center;gap:6px;padding:8px 12px;background:#f0fdf4;border:1px solid #d1fae5;border-radius:6px;font-size:12px;color:#059669;font-weight:500';
            badge.innerHTML = `<span>${this._esc(file.name)} (${sizeKB}KB)</span><button type="button" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:16px;line-height:1" onclick="event.preventDefault();this.parentElement.remove()">&times;</button>`;
            preview.appendChild(badge);
        }
    }

    async saveComm() {
        const t = document.getElementById('fTitle'), a = document.getElementById('fAddress');
        if (!t?.value.trim()) { this.toast.error('Title is required.'); t?.focus(); return; }
        if (!a?.value.trim()) { this.toast.error('Target Address is required.'); a?.focus(); return; }
        const dateRecv = document.getElementById('fDateReceived')?.value.trim();
        if (!dateRecv) { this.toast.error('Date Received is required.'); return; }

        const btn = document.getElementById('commSaveBtn');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

        try {
            const commData = {
                title: t.value.trim(),
                target_address: a.value.trim(),
                date_sent: document.getElementById('fDateSent')?.value || null,
                status: document.getElementById('fStatus')?.value === 'No Status' ? null : (document.getElementById('fStatus')?.value || null),
                date_received: dateRecv
            };

            const res = await this.api.createComm(commData);
            const commId = res.data.id;

            const fileInput = document.getElementById('fFiles');
            if (fileInput?.files?.length > 0) {
                for (let file of fileInput.files) {
                    try {
                        await this.api.uploadFile(commId, file, 0);
                    } catch (e) {
                        this.toast.warn(`File ${file.name}: ${e.message}`);
                    }
                }
            }

            this.toast.success('Communication saved.');
            this.closeCommForm();
            this.applyFilters();
        } catch (e) {
            this.toast.error(e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Save'; }
        }
    }

    closeCommForm() { this.modal.close('commFormOverlay'); }

    _updateFromBtn(btn) {
        const d = btn.dataset;
        this.openUpdate(d.id, d.daterecv, d.datesent, d.title, d.addr, d.status, parseInt(d.count) || 0);
    }
    _trailUpdateFromBtn(btn) {
        const d = btn.dataset;
        this.modal.close('trailOverlay');
        this.openUpdate(d.id, d.daterecv, d.datesent, d.title, d.addr, d.status, parseInt(d.count) || 0);
    }

    openUpdate(commId, dateRecv, dateSent, title, address, status, count) {
        this._commId = commId;
        const dec = s => { const t = document.createElement('textarea'); t.innerHTML = s; return t.value; };
        const esc = s => String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        const pTitle = dec(String(title||'')), pAddr = dec(String(address||'')), pStatus = String(status||'No Status');
        const g = id => document.getElementById(id);
        if (g('rInfoTitle'))   g('rInfoTitle').textContent = pTitle;
        if (g('rInfoAddress')) g('rInfoAddress').textContent = pAddr;
        if (g('rInfoMeta'))    g('rInfoMeta').innerHTML = `Update #${(parseInt(count)||0)+1} &nbsp;&middot;&nbsp; Current status: <strong>${esc(pStatus)}</strong>`;
        if (g('rNote'))   g('rNote').value   = '';
        if (g('rStatus')) g('rStatus').value = pStatus;

        const sigFile = g('rSignatureFile');
        if (sigFile) sigFile.value = '';
        const signedFiles = g('rSignedFiles');
        if (signedFiles) { signedFiles.value = ''; }
        const signedPreview = g('rSignedFilesPreview');
        if (signedPreview) signedPreview.innerHTML = '';
        const attachFiles = g('rAttachFiles');
        if (attachFiles) { attachFiles.value = ''; }
        const attachPreview = g('rAttachFilesPreview');
        if (attachPreview) attachPreview.innerHTML = '';

        this._updateNoteUI(pStatus);
        this._onResponseStatusChange(g('rStatus'));
        this.modal.open('responseOverlay');
    }

    _updateNoteUI(status) {
        const noteEl = document.getElementById('rNote'), labelEl = document.getElementById('rNoteLabel');
        if (!noteEl) return;
        const AUTO = {
            'No Status':     'Optional — will log "Status initialized." if blank.',
            'Drafted':       'Optional — will log "Communication drafted and logged." if blank.',
            'For Signature': 'Optional — will log "Document ready for signature." if blank.',
            'Signed':        'Optional — will log "Document signed and filed." if blank.',
            'Forwarded':     'Optional — will auto-generate status message if blank.',
            'Received':      'Optional — will auto-generate status message if blank.',
            'On-going':      'Optional — will auto-generate status message if blank.',
            'Pending':       'Optional — will log "Status set to Pending." if blank.',
            'Success':       'Optional — will log "Communication completed successfully." if blank.',
        };
        noteEl.placeholder = AUTO[status] || 'Optional.';
        if (labelEl) labelEl.innerHTML = `Trail Notes <span style="color:#9ca3af;font-weight:400;font-size:11px">(optional)</span>`;
    }

    _onResponseStatusChange(sel) {
        if (!sel) return;
        const HINTS = {
            'No Status':     'Notes optional — auto-logged if blank.',
            'Drafted':       'Notes optional — auto-logged if blank.',
            'For Signature': 'Document forwarded for signature. Attached files carry over automatically.',
            'Signed':        'Upload the signed copy/copies below.',
            'Forwarded':     'After saving, enter delivery details.',
            'Received':      'After saving, enter receipt details. Date/time logged automatically.',
            'On-going':      'Follow-up reminders every 15 days (max 45 days).',
            'Pending':       'Notes optional — auto-logged if blank.',
            'Success':       'Notes optional. Linked incoming will be auto-marked Completed.',
        };
        const hint = document.getElementById('rStatusHint');
        if (hint) hint.textContent = HINTS[sel.value] || '';
        this._updateNoteUI(sel.value);

        const dsg = document.getElementById('rDateForwardedGroup');
        if (dsg) dsg.style.display = sel.value === 'Forwarded' ? 'block' : 'none';

        const sigGroup = document.getElementById('rSignatureFileGroup');
        if (sigGroup) sigGroup.style.display = 'none';

        const attachGroup = document.getElementById('rAttachFilesGroup');
        if (attachGroup) attachGroup.style.display = sel.value === 'Drafted' ? 'block' : 'none';

        const signedGroup = document.getElementById('rSignedFilesGroup');
        if (signedGroup) signedGroup.style.display = sel.value === 'Signed' ? 'block' : 'none';
    }

    async saveResponse() {
        const note      = document.getElementById('rNote')?.value.trim() || '';
        const statusVal = document.getElementById('rStatus')?.value || 'No Status';
        const status    = statusVal === 'No Status' ? null : statusVal;
        const dateSent  = document.getElementById('rEditDateSent')?.value || null;

        this._staged = {
            communication_id: this._commId, note, status,
            date_sent: status === 'Forwarded' ? dateSent : null,
            delivery_method:null, delivery_by:null, messenger_name:null,
            received_office:null, received_name:null, received_contact:null, received_email:null,
        };

        if (status === 'Signed') {
            const signedInput = document.getElementById('rSignedFiles');
            if (signedInput?.files?.length > 0) {
                try {
                    this.toast.info('Uploading signed file(s)...');
                    for (let file of signedInput.files) {
                        await this.api.uploadFile(this._commId, file, 1);
                    }
                    this.toast.success('Signed file(s) uploaded.');
                } catch (e) {
                    this.toast.error('Upload failed: ' + e.message);
                    return;
                }
            }
        } else {
            const attachInput = document.getElementById('rAttachFiles');
            if (attachInput?.files?.length > 0) {
                try {
                    this.toast.info('Uploading file(s)...');
                    for (let file of attachInput.files) {
                        await this.api.uploadFile(this._commId, file, 0);
                    }
                    this.toast.success('File(s) uploaded.');
                } catch (e) {
                    this.toast.warn('File upload issue: ' + e.message);
                }
            }
        }

        if (status === 'Forwarded') { this._resetDelivery(); this.modal.close('responseOverlay'); this.modal.open('deliveryOverlay'); return; }
        if (status === 'Received')  { this._resetReceived(); this.modal.close('responseOverlay'); this.modal.open('receivedOverlay'); return; }
        await this._submit();
    }

    _resetDelivery() {
        const g = id => document.getElementById(id);
        if (g('dDeliveryMethod')) g('dDeliveryMethod').value = '';
        if (g('dMessengerName'))  g('dMessengerName').value  = '';
        if (g('dMessengerOther')) { g('dMessengerOther').value = ''; g('dMessengerOther').style.display = 'none'; }
        const ms = g('messengerSection'); if (ms) ms.style.display = 'none';
    }
    _onDeliveryMethodChange(sel) {
        const ms = document.getElementById('messengerSection');
        if (ms) ms.style.display = sel.value === 'Messenger - OM' ? 'block' : 'none';
    }
    _toggleOtherMessenger(sel) {
        const el = document.getElementById('dMessengerOther');
        if (el) el.style.display = sel.value === 'Others' ? 'block' : 'none';
    }
    async confirmDelivery() {
        if (!this._staged) return;
        const method = document.getElementById('dDeliveryMethod')?.value || null;
        const mEl = document.getElementById('dMessengerName'), mOther = document.getElementById('dMessengerOther');
        let messenger = null;
        if (method === 'Messenger - OM' && mEl)
            messenger = mEl.value === 'Others' ? (mOther?.value.trim()||null) : (mEl.value||null);
        this._staged.delivery_method = method;
        this._staged.delivery_by     = null;
        this._staged.messenger_name  = messenger;
        this.modal.close('deliveryOverlay');
        await this._submit();
    }
    cancelDelivery() { this._staged = null; this.modal.close('deliveryOverlay'); this.modal.open('responseOverlay'); }

    _resetReceived() {
        ['recOffice','recName','recContact','recEmail'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    }
    async confirmReceived() {
        if (!this._staged) return;
        this._staged.received_office  = document.getElementById('recOffice')?.value.trim()  || null;
        this._staged.received_name    = document.getElementById('recName')?.value.trim()    || null;
        this._staged.received_contact = document.getElementById('recContact')?.value.trim() || null;
        this._staged.received_email   = document.getElementById('recEmail')?.value.trim()   || null;
        const parts = [this._staged.received_office, this._staged.received_name, this._staged.received_contact, this._staged.received_email].filter(Boolean);
        this._staged.received_by = parts.join(' | ') || null;
        this.modal.close('receivedOverlay');
        await this._submit();
    }
    cancelReceived() { this._staged = null; this.modal.close('receivedOverlay'); this.modal.open('responseOverlay'); }

    async _submit() {
        if (!this._staged) return;
        const btn = document.getElementById('responseSaveBtn');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
        try {
            const res = await this.api.addResponse(this._staged);
            const d   = res.data || {};
            if      (d.incoming_auto_completed) this.toast.success('Saved. Linked incoming record auto-marked Completed.');
            else if (d.incoming_auto_reverted)  this.toast.warn('Saved. Linked incoming record reverted to Pending.');
            else                                this.toast.success('Trail update saved.');
            this.closeResponse(); this.applyFilters();
        } catch (e) { this.toast.error(e.message); }
        finally { this._staged = null; if (btn) { btn.disabled = false; btn.textContent = 'Save Update'; } }
    }

    closeResponse() { this.modal.close('responseOverlay'); this._commId = null; this._staged = null; }

    async openTrail(id) {
        this._trailId = id;
        const body = document.getElementById('trailBody'), foot = document.getElementById('trailFooter');
        if (body) body.innerHTML = `<div class="loading-box"><div class="spinner"></div></div>`;
        if (foot) foot.innerHTML = '';
        this.modal.open('trailOverlay');
        try {
            const res = await this.api.getTrail(id);
            this._buildTrail(res.data.comm, res.data.responses, res.data.files || []);
        } catch (e) {
            if (body) body.innerHTML = `<div class="empty-state"><div class="empty-text">${e.message}</div></div>`;
        }
    }

    _buildTrail(comm, responses, files = []) {
        const e   = s => String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        const fd  = v => v ? new Date(String(v).slice(0,10)+'T00:00:00').toLocaleDateString('en-PH',{month:'long',day:'numeric',year:'numeric'}) : '—';
        const fdt = v => v ? new Date(v).toLocaleString('en-PH',{month:'long',day:'numeric',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';

        const BADGE = {
            null:            'background:#e5e7eb;color:#4b5563;border:1px solid #d1d5db',
            'Drafted':       'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
            'For Signature': 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
            'Signed':        'background:#d1fae5;color:#065f46;border:1px solid #6ee7b7',
            'Forwarded':     'background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe',
            'Received':      'background:#d1fae5;color:#065f46;border:1px solid #6ee7b7',
            'On-going':      'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
            'Pending':       'background:#ede9fe;color:#5b21b6;border:1px solid #c4b5fd',
            'Success':       'background:#dcfce7;color:#14532d;border:1px solid #86efac',
        };
        const badge = s => { const key=(s===null||s==='')?null:s; return `<span style="${BADGE[key]||BADGE.Drafted};display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:500">${e(key===null?'No Status':key)}</span>`; };

        const safeR = Array.isArray(responses) ? responses : [];
        const isSuccess = comm.status === 'Success';
        const ORD = ['1st','2nd','3rd','4th','5th','6th','7th','8th','9th','10th'];

        let fwWarn = '';
        if (comm.status === 'On-going') {
            const last = safeR.length ? new Date(safeR[safeR.length-1].responded_at) : new Date(comm.date_received);
            const d    = Math.floor((Date.now()-last.getTime())/86400000);
            if (d >= 15) {
                const ug = d>=45?'overdue':d>=30?'urgent':'warn';
                const lb = d>=45?'OVERDUE':d>=30?'Urgent':'Follow-up needed';
                fwWarn = `<div class="followup-alert followup-${ug}" style="margin-bottom:14px"><strong>${lb}</strong> — ${d} days since last update. ${d>=45?' Max 45-day period reached.':`${45-d} days remaining.`}</div>`;
            }
        }

        let filesHtml = '';
        if (Array.isArray(files) && files.length > 0) {
            const originalFiles = files.filter(f => !f.is_signature);
            const signedFiles   = files.filter(f => f.is_signature);

            filesHtml = `<div style="background:#f9fafb;border:1.5px solid #d1d5db;border-radius:8px;padding:16px;margin-bottom:20px">
              <div style="font-weight:700;color:#374151;margin-bottom:12px;font-size:13px;text-transform:uppercase;letter-spacing:.4px">Attached Files (${files.length})</div>`;

            if (originalFiles.length > 0) {
                filesHtml += `<div style="margin-bottom:14px">
                  <div style="font-weight:600;color:#059669;font-size:12px;text-transform:uppercase;letter-spacing:.4px;margin-bottom:8px">Original Document${originalFiles.length > 1 ? 's' : ''}</div>
                  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px">`;
                originalFiles.forEach(file => {
                    const fileExt = (file.filename.split('.').pop()||'file').toUpperCase();
                    const uploadedDate = file.uploaded_at ? fdt(file.uploaded_at) : null;
                    filesHtml += `
                      <div style="background:white;border:1.5px solid #d1fae5;border-radius:6px;padding:10px">
                        <div style="font-size:10px;font-weight:700;color:#6b7280;margin-bottom:3px">${fileExt}</div>
                        <div style="font-size:12px;font-weight:600;color:#059669;margin-bottom:6px;word-break:break-word">${e(file.filename)}</div>
                        ${file.file_size ? `<div style="font-size:10px;color:#9ca3af;margin-bottom:2px">${(file.file_size/1024).toFixed(1)} KB</div>` : ''}
                        ${uploadedDate ? `<div style="font-size:10px;color:#059669;margin-bottom:2px;font-weight:500">Drafted: ${uploadedDate}</div>` : ''}
                        <div style="font-size:10px;color:#6b7280;margin-bottom:8px">by ${e(file.uploaded_by_name||'Unknown')}</div>
                        <div style="display:flex;gap:5px">
                          <button onclick="OutgoingApp.viewFile(${file.id}, '${e(file.filename)}')"
                            style="flex:1;background:#3b82f6;color:white;border:none;padding:5px 6px;border-radius:4px;font-size:11px;cursor:pointer;font-weight:500"
                            onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">View</button>
                          <button onclick="OutgoingApp.downloadFile(${file.id}, '${e(file.filename)}')"
                            style="flex:1;background:#059669;color:white;border:none;padding:5px 6px;border-radius:4px;font-size:11px;cursor:pointer;font-weight:500"
                            onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">Download</button>
                        </div>
                      </div>`;
                });
                filesHtml += `</div></div>`;
            }

            if (signedFiles.length > 0) {
                filesHtml += `<div>
                  <div style="font-weight:600;color:#92400e;font-size:12px;text-transform:uppercase;letter-spacing:.4px;margin-bottom:8px">Signed Document${signedFiles.length > 1 ? 's' : ''}</div>
                  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px">`;
                signedFiles.forEach(file => {
                    const fileExt = (file.filename.split('.').pop()||'file').toUpperCase();
                    const signedDate = file.uploaded_at ? fdt(file.uploaded_at) : null;
                    filesHtml += `
                      <div style="background:#fef3c7;border:1.5px solid #fcd34d;border-radius:6px;padding:10px">
                        <div style="font-size:10px;font-weight:700;color:#92400e;margin-bottom:3px">${fileExt} &middot; SIGNED</div>
                        <div style="font-size:12px;font-weight:600;color:#92400e;margin-bottom:6px;word-break:break-word">${e(file.filename)}</div>
                        ${file.file_size ? `<div style="font-size:10px;color:#92400e;margin-bottom:2px">${(file.file_size/1024).toFixed(1)} KB</div>` : ''}
                        ${signedDate ? `<div style="font-size:10px;color:#92400e;margin-bottom:2px;font-weight:500">Signed: ${signedDate}</div>` : ''}
                        <div style="font-size:10px;color:#92400e;margin-bottom:8px">by ${e(file.uploaded_by_name||'Unknown')}</div>
                        <div style="display:flex;gap:5px">
                          <button onclick="OutgoingApp.viewFile(${file.id}, '${e(file.filename)}')"
                            style="flex:1;background:#3b82f6;color:white;border:none;padding:5px 6px;border-radius:4px;font-size:11px;cursor:pointer;font-weight:500"
                            onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">View</button>
                          <button onclick="OutgoingApp.downloadFile(${file.id}, '${e(file.filename)}')"
                            style="flex:1;background:#92400e;color:white;border:none;padding:5px 6px;border-radius:4px;font-size:11px;cursor:pointer;font-weight:500"
                            onmouseover="this.style.background='#78350f'" onmouseout="this.style.background='#92400e'">Download</button>
                        </div>
                      </div>`;
                });
                filesHtml += `</div></div>`;
            }
            filesHtml += `</div>`;
        }

        const timeline = safeR.length
            ? `<div class="trail-timeline">${safeR.map((r,i) => {
                let extra = '';
                if (r.delivery_method) { const ms=r.messenger_name?` (${e(r.messenger_name)})`:''; extra+=`<div class="trail-delivery-info"><strong>Delivery:</strong> ${e(r.delivery_method)}${ms}</div>`; }
                if (r.received_by||r.received_date) {
                    const parts=(r.received_by||'').split(' | ').filter(Boolean);
                    const labels=['Office/Dept','Name','Contact','Email'];
                    let rHtml=parts.map((p,idx)=>`<span><strong>${labels[idx]||''}:</strong> ${e(p)}</span>`).join(' &nbsp;&middot;&nbsp; ');
                    if (r.received_date) rHtml+=` &nbsp;&middot;&nbsp; <span>${fd(r.received_date)}</span>`;
                    extra+=`<div class="trail-delivery-info"><strong>Receipt:</strong> ${rHtml}</div>`;
                }
                const itemStatus = (r.status_after !== null && r.status_after !== undefined) ? r.status_after : null;
                const resolvedStatus = itemStatus !== null ? itemStatus
                    : r.delivery_method ? 'Forwarded'
                    : (r.received_by || r.received_date) ? 'Received'
                    : null;
                return `<div class="trail-item" style="background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:8px;overflow:hidden;margin-bottom:8px;">
            <div class="trail-item-header" style="background:#f3f4f6;border-bottom:1.5px solid #e5e7eb;padding:7px 14px;">
                <span class="trail-item-seq">${ORD[i]||`${i+1}th`} Update</span>
                <span class="trail-item-date">${fdt(r.responded_at)}</span>
                <span class="trail-item-user">by ${e(r.responded_by_name)}</span>
                ${badge(resolvedStatus)}
            </div>${extra}
            <div class="trail-item-note" style="padding:10px 14px;">${e(r.note)}</div>
            </div>`;
            }).join('')}</div>`
            : `<div class="empty-state"><div class="empty-text">No updates yet.</div></div>`;

        const cid=parseInt(comm.id);
        const sDr=e(comm.date_received?comm.date_received.slice(0,10):'');
        const sDs=e(comm.date_sent?comm.date_sent.slice(0,10):'');
        const sTi=e(comm.title||''), sAd=e(comm.target_address||'');
        const sSt=comm.status===null||comm.status===''?'No Status':e(comm.status||'');

        document.getElementById('trailBody').innerHTML = `
          <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px 14px;margin-bottom:14px;position:relative;">
            <div style="font-size:14px;font-weight:700;color:#111827;margin-bottom:8px;padding-right:80px;">${e(comm.title)}</div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:4px 0;font-size:12px;color:#374151;">
              <span style="color:#6b7280;">Received:</span>&nbsp;<strong style="color:#059669;">${fd(comm.date_received)}</strong>
              <span style="color:#d1d5db;margin:0 8px;">·</span>
              <span style="color:#6b7280;">Forwarded:</span>&nbsp;<strong style="color:${comm.date_sent?'#059669':'#9ca3af'}">${comm.date_sent?fd(comm.date_sent):'—'}</strong>
              <span style="color:#d1d5db;margin:0 8px;">·</span>
              <span style="color:#6b7280;">To:</span>&nbsp;<strong>${e(comm.target_address)}</strong>
            </div>
            ${comm.concerned_dept_name?`<div style="margin-top:7px;display:flex;align-items:center;gap:6px;"><span style="font-size:11px;color:#6b7280;">Concerned Dept:</span><span style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;font-weight:600;padding:1px 9px;border-radius:10px;font-size:11px;">${e(comm.concerned_dept_name)}</span></div>`:''}
            ${comm.comm_code?`<div style="margin-top:6px;font-family:monospace;font-size:10px;color:#9ca3af;letter-spacing:.3px;">${e(comm.comm_code)}</div>`:''}
            <div style="position:absolute;bottom:12px;right:14px;">${badge(comm.status)}</div>
          </div>
          ${filesHtml}${fwWarn}
          <div class="trail-section-bar">
            <span class="trail-section-label">Update Trail</span>
            ${isSuccess
                ?`<span style="font-size:12px;color:#16a34a">Completed</span>`
                :`<button class="btn btn-accent btn-sm"
                    data-id="${cid}" data-daterecv="${sDr}" data-datesent="${sDs}"
                    data-title="${sTi}" data-addr="${sAd}" data-status="${sSt}" data-count="${safeR.length}"
                    onclick="OutgoingApp._trailUpdateFromBtn(this)">Update</button>`}
          </div>${timeline}`;

        document.getElementById('trailFooter').innerHTML = `<button class="btn btn-primary" onclick="OutgoingApp.closeTrail()">Close</button>`;
    }

    viewFile(fileId, filename) {
        window.open(`api/file_download_api.php?id=${fileId}&action=view`, '_blank');
        this.toast.info(`Opening: ${filename}`);
    }

    downloadFile(fileId, filename) {
        window.location.href = `api/file_download_api.php?id=${fileId}&action=download`;
        this.toast.success(`Downloading: ${filename}`);
    }

    closeTrail() { this.modal.close('trailOverlay'); }

    confirmDelete(id) { this._delId = id; this.modal.open('confirmOverlay'); }
    async confirmDeleteExec() {
        if (!this._delId) return;
        const btn = document.getElementById('confirmDeleteBtn');
        if (btn) { btn.disabled = true; btn.textContent = 'Deleting…'; }
        try {
            await this.api.deleteComm(this._delId);
            this.toast.success('Deleted successfully.');
            this.closeConfirm(); this.applyFilters();
        } catch (e) { this.toast.error(e.message); this.closeConfirm(); }
        finally { if (btn) { btn.disabled = false; btn.textContent = 'Delete'; } }
    }
    closeConfirm() { this.modal.close('confirmOverlay'); this._delId = null; }

    async showLogs() {
        const body = document.getElementById('logsBody');
        if (body) body.innerHTML = `<div class="loading-box"><div class="spinner"></div></div>`;
        this.modal.open('logsOverlay');
        try {
            const res  = await this.api.getLogs();
            const logs = res.data || [];
            const e    = s => String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            const fdt  = v => v ? new Date(v).toLocaleString('en-PH',{month:'long',day:'numeric',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';
            if (body) body.innerHTML = logs.length
                ? logs.map(l=>`<div class="log-item">
                    <div class="log-time">${fdt(l.performed_at)}</div>
                    <div class="log-action">${e(l.action)}</div>
                    <div class="log-desc">${e(l.description)} <span class="log-by">— ${e(l.performed_by_name)}</span></div>
                  </div>`).join('')
                : `<div class="empty-state"><div class="empty-text">No logs yet.</div></div>`;
        } catch (e) {
            const b = document.getElementById('logsBody');
            if (b) b.innerHTML = `<div class="empty-state"><div class="empty-text">${e.message}</div></div>`;
        }
    }
    closeLogs() { this.modal.close('logsOverlay'); }

    _previewAttachFiles() {
        const input   = document.getElementById('rAttachFiles');
        const preview = document.getElementById('rAttachFilesPreview');
        if (!input || !preview) return;
        preview.innerHTML = '';
        for (let file of input.files) {
            const sizeKB = (file.size / 1024).toFixed(1);
            const row    = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;gap:6px;padding:7px 10px;background:#f0fdf4;border:1px solid #d1fae5;border-radius:5px;font-size:12px;color:#059669;font-weight:500';
            row.innerHTML = `<span>${this._esc(file.name)} (${sizeKB} KB)</span>`;
            preview.appendChild(row);
        }
    }

    _previewSignedFiles() {
        const input   = document.getElementById('rSignedFiles');
        const preview = document.getElementById('rSignedFilesPreview');
        if (!input || !preview) return;
        preview.innerHTML = '';
        for (let file of input.files) {
            const sizeKB = (file.size / 1024).toFixed(1);
            const row    = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;gap:6px;padding:7px 10px;background:#fef3c7;border:1px solid #fcd34d;border-radius:5px;font-size:12px;color:#92400e;font-weight:500';
            row.innerHTML = `<span>${this._esc(file.name)} (${sizeKB} KB)</span>`;
            preview.appendChild(row);
        }
    }

    _esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
}

let OutgoingApp;
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', _boot) : _boot();

function _boot() {
    OutgoingApp = new OmTrailApp();
    const dm = document.getElementById('dDeliveryMethod');
    if (dm) dm.addEventListener('change', () => OutgoingApp._onDeliveryMethodChange(dm));
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab === 'outgoing') {
        OutgoingApp.init();
        setTimeout(() => {
            const btn = document.querySelector('[data-switchtab="outgoing"], #tabOutgoing, [onclick*="outgoing"]');
            if (btn) btn.click();
        }, 50);
    } else if (urlTab === 'incoming') {
        setTimeout(() => {
            const btn = document.querySelector('[data-switchtab="incoming"], #tabIncoming, [onclick*="incoming"]');
            if (btn) btn.click();
        }, 50);
    }

    const clockEl = document.getElementById('dashboardClock');
    const dateEl  = document.getElementById('dashboardDate');
    if (clockEl || dateEl) {
        const updateClock = () => {
            const now = new Date();
            if (clockEl) clockEl.textContent = now.toLocaleTimeString('en-PH', {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
            });
            if (dateEl) dateEl.textContent = now.toLocaleDateString('en-PH', {
                weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
            });
        };
        updateClock();
        setInterval(updateClock, 1000);
    }
}

setInterval(() => {
    fetch('api/comm_api.php?action=ping', {method:'GET', headers:{'X-CSRF-TOKEN': typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''}}).catch(() => {});
}, 300000);

function updateCharCount() {
    const t = document.getElementById('fTitle'), c = document.getElementById('titleCounter');
    if (t && c) c.textContent = `${t.value.length}/255`;
}