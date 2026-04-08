<?php
/**
 * incoming_modals.php - COMPLETE WITH COMMENT SYSTEM
 * DB ENUMs:
 *   category_type : Letter, Invitation, Request, Follow-up, Memo, Solicitation, Assistance
 *   source_level  : National, Regional, Provincial, Local, Company, Organization, Individual, LGU/Department
 *   received_via  : Email, Hand Carry
 *   comm_type     : Internal, External
 */
?>

<!-- ═══════════════════════════════════════════════════════════════
     INCOMING — VIEW MODAL
     ═══════════════════════════════════════════════════════════════ -->
<div id="incomingViewOverlay" class="overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title">Incoming Communication Details</div>
      <button type="button" class="modal-close" onclick="IncomingApp.closeView()">×</button>
    </div>
    <div class="modal-body" id="incomingViewBody">
      <div class="loading-box"><div class="spinner"></div> Loading...</div>
    </div>
    <div class="modal-footer">
      <button type="button" id="viewForwardBtn" class="btn btn-accent" style="display:none">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
        Forward
      </button>
      <button type="button" id="viewCompleteBtn" class="btn btn-primary" style="display:none">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        Complete
      </button>
      <button type="button" id="viewReplyBtn" class="btn btn-accent" style="display:none;background:#10b981">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M10 9V5l-7 7 7 7v-4.1c5 0 8.5 1.6 11 5.1-1-5-4-10-11-11z"/></svg>
        Reply
      </button>
      <button type="button" id="viewArchiveBtn" class="btn btn-ghost" style="display:none">Archive</button>
      <button type="button" id="viewDeleteBtn" class="btn btn-danger" style="display:none">Delete</button>
      <button type="button" id="viewAddCommentBtn" class="btn btn-secondary" onclick="IncomingApp.openAddComment()" style="display:none">
        Add Comment
      </button>
      <button type="button" class="btn btn-ghost" onclick="IncomingApp.closeView()">Close</button>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     INCOMING — NEW FORM MODAL
     ═══════════════════════════════════════════════════════════════ -->
<div id="incomingFormOverlay" class="overlay hidden">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title">New Incoming Communication</div>
      <button type="button" class="modal-close" onclick="IncomingApp.closeForm()">×</button>
    </div>
    <div class="modal-body">
      <form id="incomingForm">

        <div class="form-group">
          <label class="form-label">Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" placeholder="Subject / title of communication" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Date Received <span class="req">*</span></label>
            <input type="date" name="date_received" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Received Via <span class="req">*</span></label>
            <select name="received_via" class="form-control" required>
              <option value="">-- Select --</option>
              <option value="Hand Carry">Hand Carry</option>
              <option value="Email">Email</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">From <span class="req">*</span></label>
          <input type="text" name="from_where" class="form-control" placeholder="Sender / origin office or agency" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Category Type <span class="req">*</span></label>
            <select name="category_type" class="form-control" required>
              <option value="">-- Select --</option>
              <option value="Letter">Letter</option>
              <option value="Invitation">Invitation</option>
              <option value="Request">Request</option>
              <option value="Follow-up">Follow-up</option>
              <option value="Memo">Memo</option>
              <option value="Solicitation">Solicitation</option>
              <option value="Assistance">Assistance</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Source Level <span class="req">*</span></label>
            <select name="source_level" class="form-control" required>
              <option value="">-- Select --</option>
              <option value="National">National</option>
              <option value="Regional">Regional</option>
              <option value="Provincial">Provincial</option>
              <option value="Local">Local</option>
              <option value="Company">Company</option>
              <option value="Organization">Organization</option>
              <option value="Individual">Individual</option>
              <option value="LGU/Department">LGU/Department</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Communication Type <span class="req">*</span></label>
          <select name="comm_type" class="form-control" required>
            <option value="">-- Select --</option>
            <option value="Internal">Internal (Within LGU)</option>
            <option value="External">External (Outside LGU)</option>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Contact Details</label>
            <input type="text" name="contact_details" class="form-control" placeholder="Phone / contact number">
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="sender@example.com">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Remarks / Notes</label>
          <textarea name="remarks" class="form-control" rows="3" placeholder="Optional remarks or special instructions..."></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Attach File <span style="font-weight:400;color:var(--gray-400)">(PDF, JPG, PNG — max 10MB)</span></label>
          <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
        </div>

      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="IncomingApp.closeForm()">Cancel</button>
      <button type="button" class="btn btn-primary" onclick="IncomingApp.saveIncoming()">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M17 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7l-4-4zm-5 16a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm3-10H5V5h10v4z"/></svg>
        Save Incoming
      </button>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     INCOMING — FORWARD MODAL
     ═══════════════════════════════════════════════════════════════ -->
<div id="incomingForwardOverlay" class="overlay hidden">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Forward Communication</div>
      <button type="button" class="modal-close" onclick="IncomingApp.closeForward()">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="fwdId" value="">

      <div class="form-group">
        <label class="form-label">Care of <span class="req">*</span></label>
        <select id="fwdUser" class="form-control">
          <option value="">-- Select User --</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Concerned Department</label>
        <select id="fwdDept" class="form-control" onchange="IncomingApp.onDeptChange(this)">
          <option value="">-- Select Concerned Department --</option>
        </select>
        <!-- Inline new department input (shown when "Add New" selected) -->
        <div id="addDeptBox" style="display:none;margin-top:8px;background:#f9fafb;border:1.5px solid #d1d5db;border-radius:6px;padding:12px;">
          <label class="form-label" style="font-size:11px;color:#374151;margin-bottom:6px;display:block">New Department Name</label>
          <div style="display:flex;gap:6px;">
            <input type="text" id="newDeptName" class="form-control"
              placeholder="e.g. MPDO, MTO, MSWDO..."
              onkeydown="if(event.key==='Enter'){event.preventDefault();IncomingApp.saveNewDept();}" />
            <button type="button" onclick="IncomingApp.saveNewDept()"
              style="background:#059669;color:white;border:none;border-radius:5px;padding:0 16px;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;">
              Save
            </button>
            <button type="button" onclick="IncomingApp.cancelAddDept()"
              style="background:white;color:#6b7280;border:1px solid #d1d5db;border-radius:5px;padding:0 12px;font-size:12px;cursor:pointer;">
              Cancel
            </button>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Instructions / Notes</label>
        <textarea id="fwdNotes" class="form-control" rows="3" placeholder="Optional instructions for the recipient..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="IncomingApp.closeForward()">Cancel</button>
      <button type="button" class="btn btn-accent" onclick="IncomingApp.saveForward()">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
        Forward
      </button>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     INCOMING — ADD COMMENT MODAL
     ═══════════════════════════════════════════════════════════════ -->
<div id="incomingAddCommentOverlay" class="overlay hidden">
  <div class="modal" style="max-width:600px">
    <div class="modal-header">
      <h2>Add Comment / Update</h2>
      <button type="button" class="modal-close" onclick="IncomingApp.closeAddComment()">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="commentIncomingId" />
      <div class="form-group">
        <label class="form-label">Comment / Progress Update</label>
        <textarea
          id="commentText"
          class="form-control"
          rows="6"
          placeholder="Enter progress update, notes, or comments here..."
          required
        ></textarea>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">
          Track your progress, add notes, or document actions taken.
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-primary" onclick="IncomingApp.submitComment()">
        Add Comment
      </button>
      <button type="button" class="btn btn-ghost" onclick="IncomingApp.closeAddComment()">Cancel</button>
    </div>
  </div>
</div>