<!-- modals/outgoing_modals.php -->

<!-- ══════════════════════════════════════════════════════════
     MODAL 1: Add Communication Form
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="commFormOverlay">
  <div class="modal" style="max-width:560px;width:100%">
    <div class="modal-header">
      <div class="modal-title" id="commFormTitle">New Communication</div>
      <button class="modal-close" onclick="OutgoingApp.closeCommForm()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="commForm" enctype="multipart/form-data">
        <input type="hidden" id="fId" />
        <div class="form-group">
          <label class="form-label">Date Received <span style="color:var(--danger)">*</span></label>
          <input type="date" id="fDateReceived" class="form-control" required />
          <div id="fDateReceivedLockNote" class="hidden" style="margin-top:4px;font-size:12px;color:#92400e;background:#fef3c7;padding:6px 10px;border-radius:4px">
            Date Received is locked after creation.
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Date Forwarded</label>
          <input type="date" id="fDateSent" class="form-control" />
          <div style="font-size:11px;color:#6b7280;margin-top:3px">Leave blank if not yet forwarded.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Communication Title <span style="color:var(--danger)">*</span></label>
          <input type="text" id="fTitle" class="form-control" maxlength="255"
                 placeholder="e.g. Letter Re: Budget Proposal..." oninput="updateCharCount()" />
          <div style="font-size:11px;color:#6b7280;margin-top:3px;text-align:right"><span id="titleCounter">0/255</span></div>
        </div>
        <div class="form-group">
          <label class="form-label">Target Address / Office <span style="color:var(--danger)">*</span></label>
          <input type="text" id="fAddress" class="form-control" maxlength="255" placeholder="e.g. DILG Regional Office IV-A" />
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select id="fStatus" class="form-control">
            <option value="No Status">— No Status —</option>
            <option value="Drafted">Drafted</option>
            <option value="For Signature">For Signature</option>
            <option value="Signed">Signed</option>
            <option value="Forwarded">Forwarded</option>
            <option value="Received">Received</option>
            <option value="On-going">On-going</option>
            <option value="Pending">Pending</option>
            <option value="Success">Success</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">
            Attach Files
            <span style="font-weight:400;color:#9ca3af;font-size:11px">(PDF, JPG, PNG, DOC, DOCX &mdash; max 30 MB each, multiple allowed)</span>
          </label>
          <input type="file" id="fFiles" class="form-control" multiple
                 accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                 onchange="OutgoingApp._previewFiles()" />
          <div id="filePreview" style="margin-top:12px;display:flex;flex-direction:column;gap:6px"></div>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="OutgoingApp.closeCommForm()">Cancel</button>
      <button class="btn btn-primary" id="commSaveBtn" onclick="OutgoingApp.saveComm()">Save</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 2: View Trail
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="trailOverlay">
  <div class="modal" style="max-width:720px;width:100%">
    <div class="modal-header">
      <div class="modal-title">Communication Trail</div>
      <button class="modal-close" onclick="OutgoingApp.closeTrail()">&times;</button>
    </div>
    <div class="modal-body" id="trailBody" style="max-height:65vh;overflow-y:auto">
      <div class="loading-box"><div class="spinner"></div></div>
    </div>
    <div class="modal-footer" id="trailFooter"></div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 3: Update / Response Modal
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="responseOverlay">
  <div class="modal" style="max-width:500px;width:100%">
    <div class="modal-header">
      <div class="modal-title">Update Communication</div>
      <button class="modal-close" onclick="OutgoingApp.closeResponse()">&times;</button>
    </div>
    <div class="modal-body">

      <!-- Communication info banner -->
      <div style="background:#f0fdf4;border:1px solid #d1fae5;border-radius:8px;padding:14px;margin-bottom:20px">
        <div id="rInfoTitle"   style="font-size:14px;font-weight:600;color:#065f46;margin-bottom:2px"></div>
        <div id="rInfoAddress" style="font-size:12px;color:#047857;margin-bottom:6px"></div>
        <div id="rInfoMeta"    style="font-size:12px;color:#6b7280"></div>
      </div>

      <!-- Status selector -->
      <div class="form-group">
        <label class="form-label">Update Status To</label>
        <select id="rStatus" class="form-control" onchange="OutgoingApp._onResponseStatusChange(this)">
          <option value="No Status">— No Status —</option>
          <option value="Drafted">Drafted</option>
          <option value="For Signature">For Signature</option>
          <option value="Signed">Signed</option>
          <option value="Forwarded">Forwarded</option>
          <option value="Received">Received</option>
          <option value="On-going">On-going</option>
          <option value="Pending">Pending</option>
          <option value="Success">Success</option>
        </select>
        <div id="rStatusHint" style="font-size:11px;color:#6b7280;margin-top:5px;min-height:16px"></div>
      </div>

      <!-- Date Sent (shown only for Sent status) -->
      <div class="form-group" id="rDateForwardedGroup" style="display:none">
        <label class="form-label">Date Forwarded</label>
        <input type="date" id="rEditDateSent" class="form-control" />
        <div style="font-size:11px;color:#6b7280;margin-top:3px">Leave blank if not yet forwarded.</div>
      </div>

      <!-- General attach files (shown for No Status and Drafted only) -->
      <div class="form-group" id="rAttachFilesGroup" style="display:none">
        <label class="form-label">
          Attach Files
          <span style="font-weight:400;color:#9ca3af;font-size:11px">(optional &mdash; multiple allowed, max 30 MB each)</span>
        </label>
        <input type="file" id="rAttachFiles" class="form-control" multiple
               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
               onchange="OutgoingApp._previewAttachFiles()" />
        <div id="rAttachFilesPreview" style="margin-top:8px;display:flex;flex-direction:column;gap:5px"></div>
        <div style="font-size:11px;color:#6b7280;margin-top:4px">
          PDF, JPG, PNG, DOC, DOCX
        </div>
      </div>

      <!-- Signed: upload signed copy/copies (shown only for Signed status) -->
      <div class="form-group" id="rSignedFilesGroup" style="display:none">
        <label class="form-label">
          Upload Signed Copy/Copies
          <span style="font-weight:400;color:#9ca3af;font-size:11px">(optional &mdash; multiple allowed)</span>
        </label>
        <input type="file" id="rSignedFiles" class="form-control" multiple
               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
               onchange="OutgoingApp._previewSignedFiles()" />
        <div id="rSignedFilesPreview" style="margin-top:8px;display:flex;flex-direction:column;gap:5px"></div>
        <div style="font-size:11px;color:#6b7280;margin-top:4px;background:#fef9c3;padding:6px 10px;border-radius:4px;border:1px solid #fde047">
          Attach the signed document (scanned copy or signed PDF). Max 30 MB per file.
        </div>
      </div>

      <!-- Trail notes -->
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label" id="rNoteLabel">
          Trail Notes
          <span style="color:#9ca3af;font-weight:400;font-size:11px">(optional)</span>
        </label>
        <textarea id="rNote" class="form-control" rows="4"
                  placeholder="Optional — will be auto-generated if left blank."
                  style="resize:vertical"></textarea>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="OutgoingApp.closeResponse()">Cancel</button>
      <button class="btn btn-primary" id="responseSaveBtn" onclick="OutgoingApp.saveResponse()">Save Update</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 3b: Delivery Details Sub-Modal
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="deliveryOverlay">
  <div class="modal" style="max-width:460px;width:100%">
    <div class="modal-header">
      <div class="modal-title">Delivery Details</div>
    </div>
    <div class="modal-body">
      <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;padding:12px;margin-bottom:18px;font-size:13px;color:#1e40af">
        Status set to <strong>Forwarded</strong> &mdash; how was this communication dispatched?
        <div style="margin-top:3px;font-size:11px;color:#3b82f6">All fields optional. Click "Confirm &amp; Save" to proceed without delivery info.</div>
      </div>

      <div class="form-group">
        <label class="form-label">Delivery Method</label>
        <select id="dDeliveryMethod" class="form-control" onchange="OutgoingApp._onDeliveryMethodChange(this)">
          <option value="">— Not applicable —</option>
          <option value="Email">Email</option>
          <option value="Courier">Courier</option>
          <option value="Messenger - OM">Messenger (OM)</option>
          <option value="Hand-carried">Hand-carried</option>
          <option value="Fax">Fax</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div id="messengerSection" class="form-group" style="display:none;margin-bottom:0">
        <label class="form-label">OM Messenger</label>
        <select id="dMessengerName" class="form-control" onchange="OutgoingApp._toggleOtherMessenger(this)">
          <option value="">— Select messenger —</option>
          <option value="Pekjong">Kuya Pekjong</option>
          <option value="Monching">Kuya Monching</option>
          <option value="Others">Others...</option>
        </select>
        <input type="text" id="dMessengerOther" class="form-control" placeholder="Enter messenger name"
               style="margin-top:8px;display:none" maxlength="100" />
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="OutgoingApp.cancelDelivery()">Cancel</button>
      <button class="btn btn-primary" onclick="OutgoingApp.confirmDelivery()">Confirm &amp; Save</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 3c: Received By Sub-Modal
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="receivedOverlay">
  <div class="modal" style="max-width:460px;width:100%">
    <div class="modal-header">
      <div class="modal-title">Receipt Confirmation</div>
    </div>
    <div class="modal-body">
      <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:12px;margin-bottom:18px;font-size:13px;color:#166534">
        Status set to <strong>Received</strong> &mdash; receipt time logged automatically.
        <div style="margin-top:3px;font-size:11px;color:#16a34a">All fields optional. Click "Confirm &amp; Save" to proceed without receipt details.</div>
      </div>

      <div class="form-group">
        <label class="form-label">Office / Department</label>
        <input type="text" id="recOffice" class="form-control" maxlength="150"
               placeholder="e.g. Records Section, Office of the Mayor..." />
      </div>
      <div class="form-group">
        <label class="form-label">Received By (Name)</label>
        <input type="text" id="recName" class="form-control" maxlength="150"
               placeholder="e.g. Juan dela Cruz" />
      </div>
      <div class="form-group">
        <label class="form-label">Contact Number</label>
        <input type="text" id="recContact" class="form-control" maxlength="50"
               placeholder="e.g. 09XX-XXX-XXXX" />
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">
          Email
          <span style="color:#9ca3af;font-weight:400;font-size:11px">(optional)</span>
        </label>
        <input type="email" id="recEmail" class="form-control" maxlength="150"
               placeholder="e.g. juan@example.gov.ph" />
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="OutgoingApp.cancelReceived()">Cancel</button>
      <button class="btn btn-primary" onclick="OutgoingApp.confirmReceived()">Confirm &amp; Save</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 4: Confirm Delete
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="confirmOverlay">
  <div class="modal" style="max-width:400px;width:100%">
    <div class="modal-header">
      <div class="modal-title" style="color:var(--danger)">Confirm Delete</div>
      <button class="modal-close" onclick="OutgoingApp.closeConfirm()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="color:#374151;line-height:1.6">
        Are you sure you want to delete this communication?<br>
        <strong style="color:var(--danger)">This action cannot be undone.</strong>
      </p>
      <p style="font-size:12px;color:#6b7280;margin-top:8px">
        Records with status <em>For Signature, Signed, Forwarded, Received, On-going, Pending,</em> or <em>Success</em> can only be deleted by an Admin Officer.
      </p>
      <p style="font-size:12px;color:#6b7280;margin-top:4px">
        Deleting this outgoing record will also delete the linked incoming record if one exists.
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="OutgoingApp.closeConfirm()">Cancel</button>
      <button class="btn btn-danger" id="confirmDeleteBtn" onclick="OutgoingApp.confirmDeleteExec()">Delete</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL 5: Audit Logs
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay hidden" id="logsOverlay">
  <div class="modal" style="max-width:640px;width:100%">
    <div class="modal-header">
      <div class="modal-title">Audit Logs</div>
      <button class="modal-close" onclick="OutgoingApp.closeLogs()">&times;</button>
    </div>
    <div class="modal-body" id="logsBody" style="max-height:60vh;overflow-y:auto">
      <div class="loading-box"><div class="spinner"></div></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-primary" onclick="OutgoingApp.closeLogs()">Close</button>
    </div>
  </div>
</div>