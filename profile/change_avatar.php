<?php
/**
 * Change Account Avatar (Shared Across All Roles)
 * Pharmacy Management System - Phase 6
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'Change Avatar';
$current_page = 'change_avatar';

$userId = (int)$_SESSION['user_id'];

// Fetch current user avatar
try {
    $stmt = $pdo->prepare("SELECT id, full_name, username, avatar FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        set_flash('danger', 'User record not found.');
        redirect('auth/login.php');
    }
} catch (PDOException $e) {
    error_log("Change Avatar Fetch Error: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving user details.');
    redirect('profile/profile.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
        set_flash('danger', 'Please select an image file to upload as your avatar.');
    } else {
        $file = $_FILES['avatar'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            set_flash('danger', 'An error occurred while uploading the file.');
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            set_flash('danger', 'Avatar image size exceeds the maximum limit of 2MB.');
        } else {
            // Verify MIME Type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedMimes[$mime])) {
                set_flash('danger', 'Invalid file format. Only JPG, PNG, and WEBP image files are supported.');
            } else {
                $ext = $allowedMimes[$mime];
                $newFilename = 'avatars/avatar_' . $userId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetDir = __DIR__ . '/../assets/images/avatars/';

                if (!is_dir($targetDir)) {
                    @mkdir($targetDir, 0755, true);
                }

                $destination = __DIR__ . '/../assets/images/' . $newFilename;
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    try {
                        $updateStmt = $pdo->prepare("UPDATE users SET avatar = :av WHERE id = :id");
                        $updateStmt->execute([':av' => $newFilename, ':id' => $userId]);

                        // Immediately update session so topbar reflects the new avatar
                        $_SESSION['user_avatar'] = $newFilename;
                        $_SESSION['avatar']      = $newFilename;

                        set_flash('success', 'Your avatar profile picture has been updated.');
                        redirect('profile/profile.php');

                    } catch (PDOException $e) {
                        error_log("Avatar DB Update Error: " . $e->getMessage());
                        set_flash('danger', 'Database error updating avatar record.');
                    }
                } else {
                    set_flash('danger', 'Failed to save avatar image to server storage.');
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-camera fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Profile Picture / Avatar</h4>
                    <p class="text-muted small mb-0">Upload a custom profile photo for your system identity</p>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>profile/profile.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Profile
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card card-saas p-4 p-md-5">
                <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="text-center mb-4 pb-3 border-bottom">
                        <div class="d-inline-block position-relative mb-3">
                            <img 
                                src="<?= get_avatar_url($user['avatar']) ?>" 
                                alt="<?= htmlspecialchars($user['full_name']) ?>" 
                                class="rounded-circle border shadow-sm"
                                id="avatarPreview"
                                style="width: 110px; height: 110px; object-fit: cover;"
                            >
                        </div>
                        <div class="fw-bold text-navy"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="text-muted small">@<?= htmlspecialchars($user['username']) ?></div>
                    </div>

                    <div class="mb-4">
                        <label for="avatar" class="form-label small fw-semibold text-secondary">Select New Profile Picture <span class="text-danger">*</span></label>
                        <input 
                            type="file" 
                            class="form-control" 
                            id="avatar" 
                            name="avatar" 
                            accept="image/png, image/jpeg, image/webp" 
                            required
                            onchange="previewSelectedImage(this)"
                        >
                        <div class="text-muted smaller mt-1">
                            Accepted file types: JPG, PNG, WEBP. Maximum file size: 2MB. Square dimensions recommended.
                        </div>
                        <div class="invalid-feedback">Please choose an image file.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>profile/profile.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-upload me-1"></i> Upload & Save Avatar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewSelectedImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatarPreview');
            if (preview) {
                preview.src = e.target.result;
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
