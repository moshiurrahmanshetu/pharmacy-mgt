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
    if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
        return $filename;
    }
    return rtrim(BASE_URL, '/') . '/assets/images/' . ltrim($filename, '/');
}

/**
 * =============================================================================
 * Phase 2 Helper Functions: Medicine & Inventory Management
 * =============================================================================
 */

/**
 * Dynamically calculate total stock for a medicine from its active batches.
 *
 * @param int $medicineId
 * @return int
 */
function getMedicineStock(int $medicineId): int {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_stock FROM medicine_batches WHERE medicine_id = :mid");
        $stmt->execute([':mid' => $medicineId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error in getMedicineStock: " . $e->getMessage());
        return 0;
    }
}

/**
 * Calculate batch expiry status relative to current date.
 * - Expired: expiry_date < today (Gray / Secondary badge)
 * - Near Expiry: expiry_date <= today + 90 days (Amber / Warning badge)
 * - Valid: expiry_date > today + 90 days (Green / Success badge)
 *
 * @param string $expiryDate YYYY-MM-DD
 * @return array
 */
function getBatchExpiryStatus(string $expiryDate): array {
    $today = new DateTime('today');
    $exp = new DateTime($expiryDate);
    
    $diffDays = (int)$today->diff($exp)->format('%r%a');
    
    if ($diffDays < 0) {
        return [
            'status'     => 'expired',
            'label'      => 'Expired',
            'badge'      => 'secondary',
            'class'      => 'text-secondary',
            'days_left'  => $diffDays,
            'alert_text' => 'Expired ' . abs($diffDays) . ' day(s) ago'
        ];
    } elseif ($diffDays <= 90) {
        return [
            'status'     => 'near_expiry',
            'label'      => 'Near Expiry',
            'badge'      => 'warning',
            'class'      => 'text-warning-emphasis',
            'days_left'  => $diffDays,
            'alert_text' => $diffDays === 0 ? 'Expires today' : 'Expires in ' . $diffDays . ' day(s)'
        ];
    } else {
        return [
            'status'     => 'valid',
            'label'      => 'Valid',
            'badge'      => 'success',
            'class'      => 'text-success',
            'days_left'  => $diffDays,
            'alert_text' => 'Valid (' . $diffDays . ' days left)'
        ];
    }
}

/**
 * Format monetary amount with currency symbol.
 *
 * @param float|int|string $amount
 * @param string|null $currency
 * @return string
 */
function format_currency(float|int|string $amount, ?string $currency = null): string {
    if ($currency === null) {
        $currency = getSetting('currency_symbol', '৳');
    }
    return $currency . number_format((float)$amount, 2);
}

/**
 * =============================================================================
 * Phase 6 Helper Functions: System Settings & Configurations
 * =============================================================================
 */

/**
 * Retrieve a system setting by key from the database (id=1) with in-memory memoization.
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSetting(string $key, mixed $default = null): mixed {
    static $settingsCache = null;

    if ($settingsCache === null) {
        global $pdo;
        if (!$pdo) {
            require_once __DIR__ . '/../config/db.php';
        }
        try {
            $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $settingsCache = $row ?: [];
        } catch (Throwable $e) {
            error_log("Error retrieving system settings: " . $e->getMessage());
            $settingsCache = [];
        }
    }

    if (isset($settingsCache[$key]) && $settingsCache[$key] !== null && $settingsCache[$key] !== '') {
        return $settingsCache[$key];
    }

    // Sensible fallback defaults if not present
    $fallbackDefaults = [
        'pharmacy_name'           => 'MediCare Pharmacy',
        'address'                 => '742 Evergreen Medical Plaza, Dhaka',
        'phone'                   => '+880 1711-000000',
        'logo'                    => 'logo.svg',
        'invoice_prefix'          => 'INV-',
        'purchase_invoice_prefix' => 'PUR-',
        'currency_symbol'         => '৳',
        'tax_percent'             => 0.00,
        'invoice_footer'          => 'Thank you for your purchase!'
    ];

    return $default ?? ($fallbackDefaults[$key] ?? null);
}

/**
 * Retrieve all settings as an associative array.
 *
 * @return array
 */
function getAllSettings(): array {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    try {
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: [];
    } catch (Throwable $e) {
        error_log("Error retrieving all settings: " . $e->getMessage());
        return [];
    }
}

/**
 * Retrieve list of categories for forms and filters.
 *
 * @param bool $activeOnly
 * @return array
 */
function getAllCategories(bool $activeOnly = true): array {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    
    try {
        $sql = "SELECT id, name, status FROM categories";
        if ($activeOnly) {
            $sql .= " WHERE status = 'active'";
        }
        $sql .= " ORDER BY name ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error in getAllCategories: " . $e->getMessage());
        return [];
    }
}

/**
 * =============================================================================
 * Phase 3 Helper Functions: Supplier & Purchase Management
 * =============================================================================
 */

/**
 * Generate next formatted purchase invoice number (e.g. PUR-00001).
 *
 * @return string
 */
function generate_next_purchase_invoice(): string {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    
    $prefix = getSetting('purchase_invoice_prefix', 'PUR-');
    try {
        $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM purchases");
        $maxId = (int)$stmt->fetchColumn();
        $nextId = $maxId + 1;
        return sprintf("%s%05d", $prefix, $nextId);
    } catch (PDOException $e) {
        error_log("Error generating purchase invoice number: " . $e->getMessage());
        return $prefix . str_pad((string)time(), 5, '0', STR_PAD_LEFT);
    }
}

/**
 * Retrieve list of suppliers for dropdown selection.
 *
 * @param bool $activeOnly
 * @return array
 */
function getSupplierList(bool $activeOnly = true): array {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    
    try {
        $sql = "SELECT id, supplier_name, company_name, phone, email, status FROM suppliers";
        if ($activeOnly) {
            $sql .= " WHERE status = 'active'";
        }
        $sql .= " ORDER BY supplier_name ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error in getSupplierList: " . $e->getMessage());
        return [];
    }
}

/**
 * =============================================================================
 * Phase 4 Helper Functions: Sales & POS (Point of Sale)
 * =============================================================================
 */

/**
 * Generate next formatted sales invoice number (e.g. INV-00001).
 *
 * @return string
 */
function generate_next_sales_invoice(): string {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }
    
    $prefix = getSetting('invoice_prefix', 'INV-');
    try {
        $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM sales");
        $maxId = (int)$stmt->fetchColumn();
        $nextId = $maxId + 1;
        return sprintf("%s%05d", $prefix, $nextId);
    } catch (PDOException $e) {
        error_log("Error generating sales invoice number: " . $e->getMessage());
        return $prefix . str_pad((string)time(), 5, '0', STR_PAD_LEFT);
    }
}
/**
 * =============================================================================
 * Phase 5 Helper Functions: Customer & Prescription Management
 * =============================================================================
 */

/**
 * Search customers by name or phone for live autocomplete / selectors.
 *
 * @param string $query
 * @param int $limit
 * @return array
 */
function searchCustomers(string $query = '', int $limit = 20): array {
    global $pdo;
    if (!$pdo) {
        require_once __DIR__ . '/../config/db.php';
    }

    try {
        if (empty($query)) {
            $stmt = $pdo->prepare("
                SELECT id, full_name, phone, email, address 
                FROM customers 
                ORDER BY full_name ASC 
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                SELECT id, full_name, phone, email, address 
                FROM customers 
                WHERE full_name LIKE :q1 OR phone LIKE :q2 OR email LIKE :q3 
                ORDER BY full_name ASC 
                LIMIT :lim
            ");
            $searchWild = '%' . $query . '%';
            $stmt->bindValue(':q1', $searchWild, PDO::PARAM_STR);
            $stmt->bindValue(':q2', $searchWild, PDO::PARAM_STR);
            $stmt->bindValue(':q3', $searchWild, PDO::PARAM_STR);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error searching customers: " . $e->getMessage());
        return [];
    }
}

/**
 * Validate and securely upload a prescription file (image/PDF).
 *
 * @param array $file $_FILES array element
 * @return array ['success' => bool, 'file_path' => string|null, 'error' => string|null]
 */
function uploadPrescriptionFile(array $file): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameter.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => ['success' => false, 'error' => 'Exceeded file size limit (Max 5MB).'],
            UPLOAD_ERR_NO_FILE => ['success' => false, 'error' => 'No file was uploaded.'],
            default => ['success' => false, 'error' => 'An error occurred during file upload.']
        };
    }

    // Max 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File size exceeds maximum limit of 5MB.'];
    }

    if (!file_exists($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Uploaded temporary file not found.'];
    }

    // Verify MIME Type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedMimes = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf'
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, WEBP, and PDF documents are permitted.'];
    }

    $extension = $allowedMimes[$mime];
    $filename = 'rx_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $uploadDir = __DIR__ . '/../assets/uploads/prescriptions/';

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $destination = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file to storage.'];
    }

    return [
        'success'   => true,
        'file_path' => 'assets/uploads/prescriptions/' . $filename,
        'filename'  => $filename
    ];
}




