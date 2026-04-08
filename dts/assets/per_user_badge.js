/**
 * ═══════════════════════════════════════════════════════════════
 * PER-USER BADGE NOTIFICATION SYSTEM
 * File: dts/assets/per_user_badge.js
 * ═══════════════════════════════════════════════════════════════
 */

const PerUserBadge = {
    myCount: 0,
    userId: null,
    updateInterval: null,
    
    init() {
        this.userId = window.CURRENT_USER?.id || null;
        if (!this.userId) return;
        this.updateMyBadge();
        this.startAutoRefresh();
        this.trackMyViews();
    },
    
    async updateMyBadge() {
        try {
            const res = await fetch('api/per_user_badge_api.php?action=my_unread_count');
            const data = await res.json();
            if (data.success) {
                this.myCount = data.data.count || 0;
                this.displayBadge();
            }
        } catch (e) {}
    },
    
    displayBadge() {
        const commBtn = document.querySelector(
            '.sidebar-btn[data-page="communications"], ' +
            'a.sidebar-btn[href*="communications"], ' +
            'button.sidebar-btn[onclick*="communications"]'
        );
        
        if (!commBtn) return;
        
        if (this.myCount > 0) {
            commBtn.setAttribute('data-badge', this.myCount > 99 ? '99+' : this.myCount.toString());
        } else {
            commBtn.removeAttribute('data-badge');
        }

        // Hide floating widget if it exists
        const widget = document.getElementById('floatingNotif');
        if (widget) widget.style.display = 'none';

        this.updateDashboardCard();
    },
    
    updateDashboardCard() {
        const isDashboard = window.location.href.includes('dashboard') || 
                          document.querySelector('.main[data-page="dashboard"]');
        if (!isDashboard) return;
        
        const dashboard = document.querySelector('.main');
        if (!dashboard) return;
        
        let card = document.getElementById('perUserNotifCard');
        
        if (this.myCount > 0) {
            if (!card) {
                card = document.createElement('div');
                card.id = 'perUserNotifCard';
                card.className = 'per-user-notification-card';
                const firstElement = dashboard.querySelector('.stat-grid, .page-header, h1');
                if (firstElement && firstElement.nextSibling) {
                    firstElement.parentNode.insertBefore(card, firstElement.nextSibling);
                } else {
                    dashboard.insertBefore(card, dashboard.firstChild);
                }
            }
            
            const plural = this.myCount === 1 ? '' : 's';
            card.innerHTML = `
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                    <div style="width:36px;height:36px;background:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 2px 8px rgba(245,158,11,0.2);">
                        🔔
                    </div>
                    <div style="font-size:16px;font-weight:700;color:#78350f;">
                        You have new communication${plural}
                    </div>
                    <div style="font-size:28px;font-weight:800;color:#92400e;margin-left:auto;">
                        ${this.myCount}
                    </div>
                </div>
                <div style="font-size:14px;color:#92400e;line-height:1.6;margin-bottom:16px;">
                    <strong>${this.myCount} unread communication${plural}</strong> waiting for your attention.
                </div>
            `;
            card.style.cssText = `
                background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
                border: 2px solid #f59e0b;
                border-left: 6px solid #f59e0b;
                border-radius: 12px;
                padding: 20px 24px;
                margin-bottom: 24px;
                box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);
                animation: slideIn 0.3s ease;
            `;
        } else if (card) {
            card.remove();
        }
    },
    
    trackMyViews() {
        if (typeof IncomingApp !== 'undefined' && IncomingApp.viewDetails) {
            const originalView = IncomingApp.viewDetails;
            IncomingApp.viewDetails = async function(id) {
                await originalView.call(this, id);
                await PerUserBadge.markAsViewed(id);
                setTimeout(() => PerUserBadge.updateMyBadge(), 500);
            };
        }
    },
    
    async markAsViewed(commId) {
        try {
            const formData = new URLSearchParams();
            formData.append('id', commId);
            await fetch('api/per_user_badge_api.php?action=mark_viewed', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            });
        } catch (e) {}
    },
    
    startAutoRefresh() {
        if (this.updateInterval) clearInterval(this.updateInterval);
        this.updateInterval = setInterval(() => this.updateMyBadge(), 30000);
    },
    
    stopAutoRefresh() {
        if (this.updateInterval) { clearInterval(this.updateInterval); this.updateInterval = null; }
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => PerUserBadge.init());
} else {
    PerUserBadge.init();
}

if (!document.getElementById('perUserBadgeStyles')) {
    const style = document.createElement('style');
    style.id = 'perUserBadgeStyles';
    style.textContent = `@keyframes slideIn { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }`;
    document.head.appendChild(style);
}