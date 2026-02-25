<?php
/**
 * Admin Footer - BNB Billing Notify Bima
 * Global JS helpers: openModal, closeModal, confirmDialog, showToast
 */
?>
</div><!-- /.container -->

<!-- ==================== GLOBAL CONFIRM DIALOG ==================== -->
<div id="globalConfirmOverlay" style="
    display:none; position:fixed; inset:0; z-index:9000;
    background:rgba(0,0,0,0.55); backdrop-filter:blur(4px);
    align-items:center; justify-content:center; padding:20px;
">
    <div id="globalConfirmBox" style="
        background:white; border-radius:20px; padding:36px 32px; max-width:420px; width:100%;
        box-shadow:0 25px 60px rgba(0,0,0,0.2);
        transform:scale(0.85) translateY(-20px); opacity:0;
        transition:all 0.25s cubic-bezier(0.34,1.56,0.64,1);
        text-align:center;
    ">
        <div id="confirmIcon" style="font-size:52px; margin-bottom:12px;">❓</div>
        <h3 id="confirmTitle" style="font-size:18px; font-weight:700; color:#1e293b; margin-bottom:8px;"></h3>
        <p id="confirmMessage" style="font-size:14px; color:#64748b; line-height:1.6; margin-bottom:28px;"></p>
        <div style="display:flex; gap:10px; justify-content:center;">
            <button id="confirmCancelBtn" onclick="closeConfirm()" style="
                padding:11px 24px; border:1.5px solid #e2e8f0; border-radius:10px;
                background:white; color:#475569; font-size:14px; font-weight:600;
                cursor:pointer; transition:all 0.15s;
            " onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                Batal
            </button>
            <button id="confirmOkBtn" style="
                padding:11px 28px; border:none; border-radius:10px;
                font-size:14px; font-weight:600; cursor:pointer;
                transition:all 0.15s;
            ">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<!-- ==================== TOAST CONTAINER ==================== -->
<div id="toastContainer" style="position:fixed; top:76px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:8px;"></div>

<style>
@keyframes toastIn  { from { opacity:0; transform:translateX(110%); } to { opacity:1; transform:translateX(0); } }
@keyframes toastOut { from { opacity:1; transform:translateX(0); } to { opacity:0; transform:translateX(110%); } }
@keyframes spin { to { transform: rotate(360deg); } }
</style>

<script>
/* ========== MODAL ========== */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) { el.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) { el.style.display = 'none'; document.body.style.overflow = ''; }
}
// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        closeModal(e.target.id);
    }
});
// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(m => {
            if (m.style.display !== 'none') closeModal(m.id);
        });
        closeConfirm(false);
    }
});

/* ========== CONFIRM DIALOG ========== */
let _confirmCallback = null;

function confirmDialog({ title, message, icon = '❓', type = 'primary', okText = 'Ya, Lanjutkan', cancelText = 'Batal' } = {}, callback) {
    _confirmCallback = callback;

    document.getElementById('confirmIcon').textContent    = icon;
    document.getElementById('confirmTitle').textContent   = title || 'Konfirmasi';
    document.getElementById('confirmMessage').textContent = message || '';
    document.getElementById('confirmCancelBtn').textContent = cancelText;

    const okBtn = document.getElementById('confirmOkBtn');
    okBtn.textContent = okText;

    const colors = {
        primary: '#667eea', success: '#10b981',
        danger:  '#ef4444', warning: '#f59e0b'
    };
    okBtn.style.background = colors[type] || colors.primary;
    okBtn.style.color = 'white';
    okBtn.onclick = () => closeConfirm(true);

    const overlay = document.getElementById('globalConfirmOverlay');
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    // Animate in
    requestAnimationFrame(() => {
        const box = document.getElementById('globalConfirmBox');
        box.style.transform = 'scale(1) translateY(0)';
        box.style.opacity   = '1';
    });
}

function closeConfirm(confirmed = false) {
    const overlay = document.getElementById('globalConfirmOverlay');
    const box     = document.getElementById('globalConfirmBox');

    box.style.transform = 'scale(0.9) translateY(10px)';
    box.style.opacity   = '0';

    setTimeout(() => {
        overlay.style.display = 'none';
        document.body.style.overflow = '';
        box.style.transform = 'scale(0.85) translateY(-20px)';
        if (typeof _confirmCallback === 'function') {
            _confirmCallback(confirmed);
            _confirmCallback = null;
        }
    }, 200);
}

// Click overlay to cancel
document.getElementById('globalConfirmOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm(false);
});

/* ========== TOAST ========== */
function showToast(message, type = 'success', duration = 3500) {
    const colors = {
        success: { bg: '#10b981', icon: '✅' },
        error:   { bg: '#ef4444', icon: '❌' },
        warning: { bg: '#f59e0b', icon: '⚠️' },
        info:    { bg: '#3b82f6', icon: 'ℹ️'  },
    };
    const c = colors[type] || colors.success;

    const toast = document.createElement('div');
    toast.style.cssText = `
        background:${c.bg}; color:white; padding:13px 18px;
        border-radius:12px; font-size:13.5px; font-weight:500;
        box-shadow:0 4px 20px rgba(0,0,0,0.15); max-width:320px;
        display:flex; align-items:flex-start; gap:8px;
        animation:toastIn 0.35s cubic-bezier(0.34,1.56,0.64,1) forwards;
        cursor:pointer;
    `;
    toast.innerHTML = `<span style="flex-shrink:0;">${c.icon}</span><span>${message}</span>`;
    toast.onclick = () => removeToast(toast);

    document.getElementById('toastContainer').appendChild(toast);

    setTimeout(() => removeToast(toast), duration);
}

function removeToast(el) {
    el.style.animation = 'toastOut 0.3s ease forwards';
    setTimeout(() => el.remove(), 300);
}
</script>
</body>
</html>
