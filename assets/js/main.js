/**
 * MealLink Core UI Interactions
 * Handles sidebar navigation drawer, flash alerts, confirmation prompts,
 * login demo fill buttons, registration role fields, and table filtering.
 */

document.addEventListener('DOMContentLoaded', () => {
    initFlashAlerts();
    initSidebarDrawer();
    initConfirmActions();
    initDemoLoginButtons();
    initRegistrationRoleToggle();
    initTableFilters();
});

function initFlashAlerts() {
    const closeButtons = document.querySelectorAll('[data-dismiss="alert"]');
    closeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    const flashContainer = document.getElementById('flashContainer');
    if (flashContainer) {
        window.setTimeout(() => {
            flashContainer.querySelectorAll('.alert').forEach((el) => {
                el.classList.add('hidden');
            });
        }, 5500);
    }
}

function initSidebarDrawer() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!toggleBtn || !sidebar || !backdrop) {
        return;
    }

    const closeDrawer = () => {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
    };

    toggleBtn.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');
        backdrop.classList.toggle('is-open', isOpen);
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    backdrop.addEventListener('click', closeDrawer);
}

function initConfirmActions() {
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

function initDemoLoginButtons() {
    const demoButtons = document.querySelectorAll('[data-demo-email]');
    const emailInput = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');

    if (!demoButtons.length || !emailInput || !passwordInput) {
        return;
    }

    demoButtons.forEach((button) => {
        button.addEventListener('click', () => {
            emailInput.value = button.getAttribute('data-demo-email') || '';
            passwordInput.value = button.getAttribute('data-demo-password') || '';
            emailInput.focus();
        });
    });
}

function initRegistrationRoleToggle() {
    const roleSelect = document.getElementById('registerRole');
    const restaurantGroup = document.getElementById('restaurantFields');
    const staffGroup = document.getElementById('staffFields');
    const restaurantNameInput = document.getElementById('restaurantName');

    if (!roleSelect) {
        return;
    }

    const syncVisibility = () => {
        const isRestaurant = roleSelect.value === 'restaurant';
        const isStaff = roleSelect.value === 'staff';
        if (restaurantGroup) {
            restaurantGroup.classList.toggle('hidden', !isRestaurant);
        }
        if (staffGroup) {
            staffGroup.classList.toggle('hidden', !isStaff);
        }
        if (restaurantNameInput) {
            restaurantNameInput.required = isRestaurant;
        }
    };

    roleSelect.addEventListener('change', syncVisibility);
    syncVisibility();
}

function initTableFilters() {
    const filterInputs = document.querySelectorAll('[data-table-filter]');
    filterInputs.forEach((input) => {
        const targetId = input.getAttribute('data-table-filter');
        const table = targetId ? document.getElementById(targetId) : null;
        if (!table) {
            return;
        }

        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach((row) => {
                const text = row.textContent.toLowerCase();
                row.classList.toggle('hidden', query !== '' && !text.includes(query));
            });
        });
    });
}
