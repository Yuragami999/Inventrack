// ============================================
// InvenTrack - Main JavaScript
// ============================================

// ---- Dark Mode ----
function toggleDarkMode() {
    const html = document.documentElement;
    const isDark = html.getAttribute('data-theme') === 'dark';
    html.setAttribute('data-theme', isDark ? 'light' : 'dark');
    localStorage.setItem('theme', isDark ? 'light' : 'dark');
    updateDarkModeIcon();
}

function updateDarkModeIcon() {
    const icon = document.getElementById('darkModeIcon');
    if (!icon) return;
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    icon.className = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-fill';
}

// Load saved theme on page load
(function() {
    const saved = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);
    // Icon update happens after DOM ready
})();

document.addEventListener('DOMContentLoaded', function() {
    updateDarkModeIcon();
});

// ---- Sidebar Toggle ----
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('open');
    }
}

// ---- Toast Notifications ----
/**
 * Show a toast notification
 * @param {string} message - The message to display
 * @param {string} type - 'success' | 'danger' | 'warning' | 'info'
 */
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = {
        success: 'bi-check-circle-fill text-success',
        danger: 'bi-x-circle-fill text-danger',
        warning: 'bi-exclamation-triangle-fill text-warning',
        info: 'bi-info-circle-fill text-info'
    };

    const id = 'toast-' + Date.now();
    const html = `
        <div id="${id}" class="toast align-items-center" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex align-items-center p-3 gap-2">
                <i class="bi ${icons[type] || icons.info}"></i>
                <div class="me-auto">${message}</div>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>`;

    container.insertAdjacentHTML('beforeend', html);
    const toastEl = document.getElementById(id);
    const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
    toast.show();

    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

// ---- Show toast from session/URL messages ----
document.addEventListener('DOMContentLoaded', function() {
    // Check URL params for messages
    const params = new URLSearchParams(window.location.search);
    if (params.get('success')) showToast(decodeURIComponent(params.get('success')), 'success');
    if (params.get('error')) showToast(decodeURIComponent(params.get('error')), 'danger');

    // Clean URL after reading
    if (params.get('success') || params.get('error')) {
        const clean = window.location.pathname + (params.size > 2 ? '?' : '');
        history.replaceState({}, '', clean);
    }
});

// ---- Table Sort ----
function initTableSort() {
    const headers = document.querySelectorAll('th[data-sort]');
    headers.forEach(th => {
        th.addEventListener('click', function() {
            const table = this.closest('table');
            const tbody = table.querySelector('tbody');
            const col = Array.from(this.parentElement.children).indexOf(this);
            const dir = this.dataset.dir === 'asc' ? 'desc' : 'asc';

            // Reset all
            headers.forEach(h => {
                delete h.dataset.dir;
                h.querySelector('.sort-icon')?.remove();
            });

            this.dataset.dir = dir;
            const icon = document.createElement('i');
            icon.className = `bi bi-caret-${dir === 'asc' ? 'up' : 'down'}-fill ms-1 sort-icon`;
            this.appendChild(icon);

            const rows = Array.from(tbody.querySelectorAll('tr'));
            rows.sort((a, b) => {
                const aVal = a.cells[col]?.textContent.trim() || '';
                const bVal = b.cells[col]?.textContent.trim() || '';
                const aNum = parseFloat(aVal.replace(/[^0-9.-]/g, ''));
                const bNum = parseFloat(bVal.replace(/[^0-9.-]/g, ''));
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    return dir === 'asc' ? aNum - bNum : bNum - aNum;
                }
                return dir === 'asc' ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
            });

            rows.forEach(r => tbody.appendChild(r));
        });
    });
}

// ---- Client-side Table Search ----
function initTableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;

    input.addEventListener('input', function() {
        const val = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        let count = 0;
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const match = text.includes(val);
            row.style.display = match ? '' : 'none';
            if (match) count++;
        });
        const noResults = document.getElementById('noResults');
        if (noResults) noResults.style.display = count === 0 ? '' : 'none';
    });
}

// ---- Form Validation ----
function validateProductForm() {
    const name = document.getElementById('product_name')?.value.trim();
    const qty = document.getElementById('quantity')?.value;
    const price = document.getElementById('price')?.value;

    if (!name) { showToast('Product name is required.', 'warning'); return false; }
    if (name.length < 2) { showToast('Product name must be at least 2 characters.', 'warning'); return false; }
    if (!qty || qty < 0) { showToast('Quantity must be 0 or greater.', 'warning'); return false; }
    if (!price || price < 0) { showToast('Price must be 0 or greater.', 'warning'); return false; }
    return true;
}

function validateCategoryForm() {
    const name = document.getElementById('category_name')?.value.trim();
    if (!name) { showToast('Category name is required.', 'warning'); return false; }
    if (name.length < 2) { showToast('Name must be at least 2 characters.', 'warning'); return false; }
    return true;
}

// ---- Confirm Delete via Modal ----
let deleteCallback = null;

function confirmDelete(message, callback) {
    const modal = document.getElementById('deleteModal');
    if (!modal) { if (confirm(message)) callback(); return; }
    document.getElementById('deleteMessage').textContent = message;
    deleteCallback = callback;
    new bootstrap.Modal(modal).show();
}

document.addEventListener('DOMContentLoaded', function() {
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteModal'));
            if (modal) modal.hide();
            if (deleteCallback) deleteCallback();
        });
    }

    // Initialize sorting
    initTableSort();
});

// ---- AJAX Delete Product ----
function deleteProduct(id, name) {
    confirmDelete(`Delete "${name}"? This action cannot be undone.`, function() {
        fetch(`../ajax/delete_product.php?id=${id}`, { method: 'DELETE' })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById(`row-${id}`)?.remove();
                    showToast(`"${name}" deleted successfully.`, 'success');
                    updateStatsBadge();
                } else {
                    showToast(data.message || 'Delete failed.', 'danger');
                }
            })
            .catch(() => showToast('Network error. Please try again.', 'danger'));
    });
}

// ---- AJAX Delete Category ----
function deleteCategory(id, name) {
    confirmDelete(`Delete category "${name}"? Products in this category may be affected.`, function() {
        fetch(`../ajax/delete_category.php?id=${id}`, { method: 'DELETE' })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById(`cat-row-${id}`)?.remove();
                    showToast(`Category "${name}" deleted.`, 'success');
                } else {
                    showToast(data.message || 'Delete failed.', 'danger');
                }
            })
            .catch(() => showToast('Network error.', 'danger'));
    });
}

// ---- Update stats badge in sidebar ----
function updateStatsBadge() {
    fetch('../ajax/get_stats.php')
        .then(r => r.json())
        .then(data => {
            const badge = document.querySelector('.sidebar .nav-link-item[href*="products"] .badge');
            if (data.low_stock > 0) {
                if (badge) badge.textContent = data.low_stock;
            } else {
                badge?.remove();
            }
        }).catch(() => {});
}

// ---- Quantity color highlight ----
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.qty-cell').forEach(el => {
        const qty = parseInt(el.textContent);
        if (qty <= 0) el.classList.add('text-danger', 'fw-bold');
        else if (qty < 10) el.classList.add('text-warning', 'fw-bold');
    });
});
