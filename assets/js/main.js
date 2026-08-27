/**
 * Main Application JavaScript
 * Student Placement Portal
 */

document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------------------------------------
    // Mobile Sidebar Toggle
    // ------------------------------------------------------------------------
    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardSidebar = document.querySelector('.dashboard-sidebar');
    let backdrop = document.querySelector('.sidebar-backdrop');

    if (sidebarToggle && dashboardSidebar) {
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'sidebar-backdrop';
            document.body.appendChild(backdrop);
        }

        sidebarToggle.addEventListener('click', () => {
            dashboardSidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });

        backdrop.addEventListener('click', () => {
            dashboardSidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // ------------------------------------------------------------------------
    // Auto-dismiss Alerts after 5 seconds
    // ------------------------------------------------------------------------
    const alerts = document.querySelectorAll('.flash-messages-container .alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 6000);
    });

    // ------------------------------------------------------------------------
    // Tooltips Initialization
    // ------------------------------------------------------------------------
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

    // ------------------------------------------------------------------------
    // Client-side Table Filter / Search
    // ------------------------------------------------------------------------
    const tableSearchInputs = document.querySelectorAll('[data-table-search]');
    tableSearchInputs.forEach(input => {
        const targetTableId = input.getAttribute('data-table-search');
        const targetTable = document.getElementById(targetTableId);
        if (!targetTable) return;

        input.addEventListener('keyup', () => {
            const query = input.value.toLowerCase().trim();
            const rows = targetTable.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    });

    // ------------------------------------------------------------------------
    // Confirmation Dialogs for destructive actions
    // ------------------------------------------------------------------------
    const confirmActions = document.querySelectorAll('[data-confirm]');
    confirmActions.forEach(element => {
        element.addEventListener('click', (e) => {
            const msg = element.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});

/**
 * 1-Click Demo Login Account Filler
 */
function fillDemo(role) {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    if (!emailInput || !passwordInput) return;

    switch (role) {
        case 'admin':
            emailInput.value = 'admin@example.com';
            passwordInput.value = 'Password@123';
            break;
        case 'recruiter':
            emailInput.value = 'recruiter@example.com';
            passwordInput.value = 'Password@123';
            break;
        case 'student':
            emailInput.value = 'student@example.com';
            passwordInput.value = 'Password@123';
            break;
    }

    // Highlight inputs visually
    emailInput.classList.add('is-valid');
    passwordInput.classList.add('is-valid');
    setTimeout(() => {
        emailInput.classList.remove('is-valid');
        passwordInput.classList.remove('is-valid');
    }, 1500);
}

/**
 * Toggle Password Input Visibility
 */
function togglePasswordVisibility(inputId, buttonEl) {
    const input = document.getElementById(inputId);
    if (!input) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';

    const icon = buttonEl.querySelector('i');
    if (icon) {
        icon.className = isPassword ? 'fa-solid fa-eye-slash text-muted' : 'fa-solid fa-eye text-muted';
    }
}

/**
 * Mark notification as read via AJAX
 */
function markNotificationRead(notifId, element) {
    fetch(`${window.PORTAL_BASE_URL || ''}/api/notifications.php?action=mark_read&id=${notifId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && element) {
                element.classList.remove('bg-light');
                element.classList.add('opacity-75');
                const dot = element.querySelector('.unread-indicator');
                if (dot) dot.remove();
            }
        })
        .catch(err => console.error('Error marking notification read:', err));
}
