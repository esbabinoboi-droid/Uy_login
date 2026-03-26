
async function apiCall(url, data = {}, method = 'POST') {
    const formData = new FormData();
    for (const key in data) {
        formData.append(key, data[key]);
    }

    const response = await fetch(url, {
        method: method === 'POST' ? 'POST' : 'GET',
        body: method === 'POST' ? formData : undefined,
    });

    if (!response.ok) {
        throw new Error('Network response was not ok: ' + response.status);
    }

    return await response.json();
}

function showAlert(message, type = 'danger', container = '#alertBox') {
    const icons = {
        success: '✅',
        danger: '❌',
        warning: '⚠️',
        info: 'ℹ️',
    };

    const box = document.querySelector(container);
    if (!box) return;

    box.innerHTML = `
        <div class="alert alert-${type}">
            <span>${icons[type] || 'ℹ️'}</span>
            <span>${escapeHtml(message)}</span>
        </div>
    `;
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    // Auto-clear success messages after 4 seconds
    if (type === 'success') {
        setTimeout(() => { box.innerHTML = ''; }, 4000);
    }
}

function clearAlert(container = '#alertBox') {
    const box = document.querySelector(container);
    if (box) box.innerHTML = '';
}

// ============================================
// ESCAPE HTML — prevents XSS in JavaScript
// Always use this before inserting user data into HTML
// ============================================
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// ============================================
// MODAL HELPERS
// ============================================
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

// Close modal when clicking the dark overlay
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.add('hidden');
        document.body.style.overflow = '';
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(m => {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        });
    }
});

// ============================================
// BUTTON LOADING STATE
// ============================================
function setButtonLoading(btn, isLoading, originalText) {
    if (isLoading) {
        btn.disabled = true;
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = `<span class="spinner"></span> Loading...`;
    } else {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.originalText || originalText || 'Submit';
    }
}

// ============================================
// FORMAT CURRENCY
// ============================================
function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// ============================================
// FORMAT DATE
// ============================================
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

// ============================================
// CONFIRM DIALOG
// ============================================
function confirmAction(message, onConfirm) {
    if (window.confirm(message)) {
        onConfirm();
    }
}

// ============================================
// PASSWORD STRENGTH CHECKER
// ============================================
function checkPasswordStrength(password) {
    if (password.length < 8) return { level: 0, text: 'Too short', color: '#ef4444' };
    if (!/[A-Za-z]/.test(password)) return { level: 1, text: 'Needs letters', color: '#ef4444' };
    if (!/[0-9]/.test(password)) return { level: 1, text: 'Needs numbers', color: '#f59e0b' };
    if (password.length >= 8 && password.length < 12) return { level: 2, text: 'Acceptable', color: '#f59e0b' };
    if (/[^A-Za-z0-9]/.test(password)) return { level: 4, text: 'Very Strong', color: '#10b981' };
    return { level: 3, text: 'Strong', color: '#10b981' };
}

function updatePasswordStrengthBar(inputId, barId) {
    const input = document.getElementById(inputId);
    const bar = document.getElementById(barId);
    if (!input || !bar) return;

    input.addEventListener('input', () => {
        const result = checkPasswordStrength(input.value);
        const pct = (result.level / 4) * 100;
        bar.style.width = pct + '%';
        bar.style.background = result.color;
        const label = bar.nextElementSibling;
        if (label) { label.textContent = result.text; label.style.color = result.color; }
    });
}

// ============================================
// MOBILE SIDEBAR TOGGLE
// ============================================
function initSidebarToggle() {
    const btn = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    if (btn && sidebar) {
        btn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }
}

document.addEventListener('DOMContentLoaded', initSidebarToggle);
