<?php
/**
 * Global Helper Functions
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';

/**
 * Sanitize input data to protect against XSS and unwanted whitespace.
 *
 * @param mixed $data
 * @return mixed
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Set a session flash message.
 *
 * @param string $type Bootstrap alert type: 'success', 'danger', 'warning', 'info'
 * @param string $message Flash message text
 */
function set_flash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and clear all flash messages.
 *
 * @return array
 */
function get_flash(): array {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Render flash messages as Bootstrap 5 dismissible alert HTML.
 *
 * @return string
 */
function display_flash(): string {
    $messages = get_flash();
    if (empty($messages)) {
        return '';
    }

    $html = '<div class="flash-messages-container mb-3">';
    foreach ($messages as $item) {
        $type = in_array($item['type'], ['success', 'danger', 'warning', 'info', 'primary', 'secondary']) ? $item['type'] : 'info';
        $icon = match($type) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default   => 'bi-info-circle-fill'
        };
        $msg = htmlspecialchars($item['message'], ENT_QUOTES, 'UTF-8');
        
        $html .= <<<HTML
        <div class="alert alert-{$type} alert-dismissible fade show d-flex align-items-center shadow-sm py-2 px-3" role="alert">
            <i class="bi {$icon} me-2 fs-5 flex-shrink-0"></i>
            <div class="flex-grow-1 small fw-medium">{$msg}</div>
            <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.85rem 0.85rem;"></button>
        </div>
HTML;
    }
    $html .= '</div>';
    return $html;
}

/**
 * Redirect to a given URL or relative path and terminate script.
 *
 * @param string $path
 */
function redirect(string $path): void {
    if (preg_match('#^https?://#i', $path)) {
        $target = $path;
    } else {
        $target = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
    header("Location: " . $target);
    exit();
}

/**
 * Check if a user is currently logged in.
 *
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get the currently authenticated user's session data.
 *
 * @return array|null
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'] ?? null,
        'full_name' => $_SESSION['user_full_name'] ?? 'User',
        'username'  => $_SESSION['user_username'] ?? '',
        'email'     => $_SESSION['user_email'] ?? '',
        'role'      => $_SESSION['user_role'] ?? 'cashier',
        'avatar'    => $_SESSION['user_avatar'] ?? 'default_avatar.svg'
    ];
}

/**
 * Verify if the logged in user has one of the required roles.
 *
 * @param array|string $roles
 * @return bool
 */
function has_role($roles): bool {
    if (!is_logged_in()) {
        return false;
    }
    $currentRole = $_SESSION['user_role'] ?? '';
    if (is_array($roles)) {
        return in_array($currentRole, $roles, true);
    }
    return $currentRole === $roles;
}

/**
 * Get the dashboard URI corresponding to a role.
 *
 * @param string $role
 * @return string
 */
function get_role_dashboard(string $role): string {
    return match ($role) {
        'admin'      => 'admin/dashboard.php',
        'pharmacist' => 'pharmacist/dashboard.php',
        'cashier'    => 'cashier/dashboard.php',
        default      => 'auth/login.php',
    };
}

/**
 * Get human-readable role name with capitalization.
 *
 * @param string $role
 * @return string
 */
function format_role(string $role): string {
    return match ($role) {
        'admin'      => 'Administrator',
        'pharmacist' => 'Pharmacist',
        'cashier'    => 'Cashier',
        default      => ucfirst($role)
    };
}

/**
 * Return avatar URL with fallback to default placeholder.
 *
 * @param string|null $avatarFilename
 * @return string
 */
function get_avatar_url(?string $avatarFilename = null): string {
    $filename = !empty($avatarFilename) ? $avatarFilename : 'default_avatar.svg';
    return rtrim(BASE_URL, '/') . '/assets/images/' . $filename;
}
