/**
 * MediPass Ghana — Global JavaScript
 * Covers: sidebar toggle, flash dismissal, modal helpers,
 *         notification polling, Lucide icons, active nav detection.
 */

'use strict';

// ─── Init ─────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    MediPass.init();
});

const MediPass = {
    init() {
        this.initIcons();
        this.initSidebar();
        this.initAlerts();
        this.initModals();
        this.markActiveNav();
        this.initDropdowns();
        this.initTooltips();
        this.initConfirmActions();
        this.pollNotifications();
    },

    // ─── Lucide Icons ─────────────────────────────────────────────────────────
    initIcons() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    },

    // ─── Sidebar Toggle (mobile) ───────────────────────────────────────────────
    initSidebar() {
        const toggleBtn = document.getElementById('sidebar-toggle');
        const sidebar   = document.getElementById('app-sidebar');
        const overlay   = document.getElementById('sidebar-overlay');

        if (!sidebar) return;

        const open  = () => { sidebar.classList.add('open'); overlay?.classList.add('active'); };
        const close = () => { sidebar.classList.remove('open'); overlay?.classList.remove('active'); };

        toggleBtn?.addEventListener('click', () => {
            sidebar.classList.contains('open') ? close() : open();
        });

        overlay?.addEventListener('click', close);

        // Close on Escape
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') close();
        });
    },

    // ─── Alert Auto-dismiss ────────────────────────────────────────────────────
    initAlerts() {
        document.querySelectorAll('.alert[data-dismiss]').forEach(alert => {
            const delay = parseInt(alert.dataset.dismiss) || 5000;
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => alert.remove(), 300);
            }, delay);
        });
    },

    // ─── Modals ────────────────────────────────────────────────────────────────
    initModals() {
        // Open modal buttons
        document.querySelectorAll('[data-modal-open]').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = document.getElementById(btn.dataset.modalOpen);
                if (modal) this.openModal(modal);
            });
        });

        // Close modal buttons
        document.querySelectorAll('[data-modal-close], .modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                const modal = btn.closest('.modal-overlay');
                if (modal) this.closeModal(modal);
            });
        });

        // Close on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) this.closeModal(overlay);
            });
        });

        // Close on Escape
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(m => this.closeModal(m));
            }
        });
    },

    openModal(modal) {
        modal.classList.add('active');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        modal.querySelector('input, select, textarea')?.focus();
    },

    closeModal(modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    },

    // ─── Active Nav Detection ──────────────────────────────────────────────────
    markActiveNav() {
        const path = window.location.pathname;
        document.querySelectorAll('.nav-item[href]').forEach(link => {
            if (link.getAttribute('href') && path.includes(link.getAttribute('href').split('/').pop().split('?')[0])) {
                link.classList.add('active');
            }
        });
    },

    // ─── Dropdown Menus ────────────────────────────────────────────────────────
    initDropdowns() {
        document.querySelectorAll('[data-dropdown-toggle]').forEach(trigger => {
            trigger.addEventListener('click', e => {
                e.stopPropagation();
                const targetId = trigger.dataset.dropdownToggle;
                const target   = document.getElementById(targetId);
                if (!target) return;

                const isOpen = target.classList.contains('open');
                // Close all
                document.querySelectorAll('.dropdown-menu.open').forEach(d => d.classList.remove('open'));
                if (!isOpen) target.classList.add('open');
            });
        });

        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu.open').forEach(d => d.classList.remove('open'));
        });
    },

    // ─── Tooltips ─────────────────────────────────────────────────────────────
    initTooltips() {
        document.querySelectorAll('[data-tooltip]').forEach(el => {
            el.addEventListener('mouseenter', () => {
                const tip = document.createElement('div');
                tip.className = 'tooltip-popup';
                tip.textContent = el.dataset.tooltip;
                tip.style.cssText = `
                    position:fixed; background:#0F172A; color:#fff; font-size:12px;
                    padding:4px 8px; border-radius:4px; pointer-events:none; z-index:9999;
                    white-space:nowrap; box-shadow:0 2px 8px rgba(0,0,0,0.2);
                `;
                document.body.appendChild(tip);
                const rect  = el.getBoundingClientRect();
                tip.style.left = `${rect.left + rect.width/2 - tip.offsetWidth/2}px`;
                tip.style.top  = `${rect.top - tip.offsetHeight - 6}px`;
                el._tooltip = tip;
            });
            el.addEventListener('mouseleave', () => {
                el._tooltip?.remove();
            });
        });
    },

    // ─── Confirm Delete / Dangerous Actions ────────────────────────────────────
    initConfirmActions() {
        document.querySelectorAll('[data-confirm]').forEach(el => {
            el.addEventListener('click', e => {
                if (!confirm(el.dataset.confirm || 'Are you sure?')) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });
    },

    // ─── Notification Polling ──────────────────────────────────────────────────
    pollNotifications() {
        const badge = document.getElementById('notif-badge');
        if (!badge) return;

        const fetchCount = async () => {
            try {
                const res = await fetch('/medipass/api/notifications-count.php', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    const data = await res.json();
                    const count = data.count ?? 0;
                    badge.textContent = count > 0 ? (count > 99 ? '99+' : count) : '';
                    badge.style.display = count > 0 ? 'block' : 'none';
                }
            } catch (_) { /* silent */ }
        };

        fetchCount();
        setInterval(fetchCount, 60000); // poll every 60 seconds
    },
};

// ─── Utility: Show loading state on a button ────────────────────────────────
function setButtonLoading(btn, loading = true) {
    if (loading) {
        btn.classList.add('loading');
        btn.disabled = true;
        btn._originalText = btn.innerHTML;
        btn.innerHTML = '<span>Please wait...</span>';
    } else {
        btn.classList.remove('loading');
        btn.disabled = false;
        btn.innerHTML = btn._originalText;
    }
}

// ─── Utility: AJAX form submit helper ──────────────────────────────────────
async function submitForm(formEl, options = {}) {
    const submitBtn = formEl.querySelector('[type="submit"]');
    if (submitBtn) setButtonLoading(submitBtn, true);

    try {
        const formData = new FormData(formEl);
        const res = await fetch(formEl.action || window.location.href, {
            method:  formEl.method || 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body:    formData,
        });

        const data = await res.json();
        options.onSuccess?.(data);
        return data;
    } catch (err) {
        options.onError?.(err);
        return null;
    } finally {
        if (submitBtn) setButtonLoading(submitBtn, false);
    }
}

// ─── Utility: Show inline field error ──────────────────────────────────────
function showFieldError(fieldName, message) {
    const input = document.querySelector(`[name="${fieldName}"]`);
    if (!input) return;
    input.classList.add('is-invalid');
    let errEl = input.parentElement.querySelector('.form-error');
    if (!errEl) {
        errEl = document.createElement('p');
        errEl.className = 'form-error';
        input.parentElement.appendChild(errEl);
    }
    errEl.textContent = message;
}

// ─── Utility: Clear all field errors ───────────────────────────────────────
function clearFieldErrors(formEl) {
    formEl.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    formEl.querySelectorAll('.form-error').forEach(el => el.remove());
}

// ─── Utility: Format date string ───────────────────────────────────────────
function formatDate(dateStr, options = {}) {
    if (!dateStr) return 'N/A';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-GB', {
        year: 'numeric', month: 'short', day: 'numeric', ...options
    });
}

// ─── Utility: Debounce ─────────────────────────────────────────────────────
function debounce(fn, delay = 300) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

// ─── Patient Search (shared across doctor, lab, pharmacy) ──────────────────
function initPatientSearch(inputId, resultsId, endpoint) {
    const input   = document.getElementById(inputId);
    const results = document.getElementById(resultsId);
    if (!input || !results) return;

    const search = debounce(async (query) => {
        if (query.length < 2) { results.innerHTML = ''; results.style.display = 'none'; return; }
        try {
            const res  = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data.status === 'success' && data.data.length > 0) {
                results.innerHTML = data.data.map(p => `
                    <div class="search-result-item" data-id="${p.id}" data-name="${p.name}">
                        <div class="search-result-avatar">${p.name.charAt(0)}</div>
                        <div>
                            <strong>${p.name}</strong>
                            <span>${p.medipass_id} &bull; ${p.nhis_number || 'No NHIS'}</span>
                        </div>
                    </div>
                `).join('');
                results.style.display = 'block';
            } else {
                results.innerHTML = '<div class="search-result-empty">No patient found</div>';
                results.style.display = 'block';
            }
        } catch (_) {}
    }, 350);

    input.addEventListener('input', () => search(input.value.trim()));
    document.addEventListener('click', e => {
        if (!input.contains(e.target)) { results.style.display = 'none'; }
    });
}
