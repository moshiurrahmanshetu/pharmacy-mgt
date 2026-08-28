/**
 * PharmaCare RMS - Client-Side JavaScript
 * Pharmacy Management System - Phase 1
 */

document.addEventListener('DOMContentLoaded', () => {
    // -------------------------------------------------------------------------
    // 1. Sidebar Toggle Behavior (Desktop + Mobile)
    // -------------------------------------------------------------------------
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const sidebarBackdrop  = document.getElementById('sidebarBackdrop');
    const body             = document.body;

    // Restore desktop collapsed preference from localStorage
    if (window.innerWidth >= 992) {
        const isCollapsed = localStorage.getItem('pharmacare_sidebar_collapsed') === 'true';
        if (isCollapsed) {
            body.classList.add('sidebar-collapsed');
        }
    }

    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth >= 992) {
                // Desktop toggle
                body.classList.toggle('sidebar-collapsed');
                const isCollapsed = body.classList.contains('sidebar-collapsed');
                localStorage.setItem('pharmacare_sidebar_collapsed', isCollapsed ? 'true' : 'false');
            } else {
                // Mobile toggle
                body.classList.toggle('sidebar-mobile-open');
            }
        });
    }

    // Close mobile sidebar when clicking backdrop
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            body.classList.remove('sidebar-mobile-open');
        });
    }

    // Close mobile sidebar when window is resized to desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            body.classList.remove('sidebar-mobile-open');
        }
    });

    // -------------------------------------------------------------------------
    // 2. Password Visibility Toggle
    // -------------------------------------------------------------------------
    const passwordToggleButtons = document.querySelectorAll('.toggle-password-btn');
    passwordToggleButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const targetInputId = btn.getAttribute('data-target');
            const targetInput = document.getElementById(targetInputId);
            const icon = btn.querySelector('i');
            
            if (targetInput) {
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    if (icon) {
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    }
                } else {
                    targetInput.type = 'password';
                    if (icon) {
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye-slug', 'bi-eye');
                    }
                }
            }
        });
    });

    // -------------------------------------------------------------------------
    // 3. Form Validation Helper
    // -------------------------------------------------------------------------
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});
