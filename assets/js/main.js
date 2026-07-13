/**
 * main.js - shared helpers used across every page
 */

// ---------- Toast notifications ----------
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => toast.remove(), 3500);
}

// ---------- Small AJAX wrapper (fetch based) ----------
async function apiRequest(url, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const requestOptions = { ...options };

    const defaultHeaders = {};
    if (csrfToken && !(requestOptions.body instanceof FormData)) {
        defaultHeaders['X-CSRF-Token'] = csrfToken;
    }

    // If a FormData body is used, inject the csrf token before sending the request.
    if (csrfToken && requestOptions.body instanceof FormData && !requestOptions.body.has('csrf_token')) {
        requestOptions.body.append('csrf_token', csrfToken);
    }

    const response = await fetch(url, {
        ...requestOptions,
        headers: { ...defaultHeaders, ...(requestOptions.headers || {}) },
    });

    let json;
    try {
        json = await response.json();
    } catch (e) {
        json = { success: false, message: 'Unexpected server response.' };
    }

    if (response.status === 401) {
        // session expired
        window.location.href = 'index.php'.startsWith('/') ? '/index.php' : window.APP_BASE_URL + '/index.php';
    }

    return json;
}

// ---------- Sidebar toggle for mobile ----------
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));

        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
                if (!sidebar.contains(e.target) && e.target !== toggleBtn) {
                    sidebar.classList.remove('open');
                }
            }
        });
    }

    // Generic modal close-on-overlay-click behaviour
    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('active');
        });
    });
});

function openModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// ---------- Debounce helper for search inputs ----------
function debounce(fn, delay = 350) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(null, args), delay);
    };
}
