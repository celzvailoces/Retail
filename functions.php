<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// =============================================
// CURRENT LOGGED-IN USER
// =============================================

if (!function_exists('current_user')) {
    function current_user($conn = null) {

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        if (!$conn instanceof mysqli) {
            return null;
        }

        $user_id = (int) $_SESSION['user_id'];

        $stmt = $conn->prepare(
            "SELECT * FROM users WHERE user_id = ? LIMIT 1"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user ?: null;
    }
}

// =============================================
// GET USER BY ID
// =============================================

if (!function_exists('getUserById')) {
    function getUserById($conn, $user_id) {

        $stmt = $conn->prepare(
            "SELECT * FROM users WHERE user_id = ? LIMIT 1"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user;
    }
}

// =============================================
// CHECK USER ROLE
// =============================================

if (!function_exists('hasRole')) {
    function hasRole($role) {
        return isset($_SESSION['user_type']) &&
               $_SESSION['user_type'] === $role;
    }
}

// =============================================
// CHECK LOGIN
// =============================================

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

// =============================================
// SET FLASH MESSAGE
// =============================================

if (!function_exists('setFlashMessage')) {
    function setFlashMessage($message, $type = 'info') {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
}

// =============================================
// DISPLAY FLASH MESSAGE
// =============================================

if (!function_exists('displayFlashMessage')) {
    function displayFlashMessage() {

        if (!isset($_SESSION['flash_message'])) {
            return '';
        }

        $message = htmlspecialchars(
            (string) $_SESSION['flash_message'],
            ENT_QUOTES,
            'UTF-8'
        );

        $type = $_SESSION['flash_type'] ?? 'info';

        $allowed_types = [
            'success',
            'danger',
            'warning',
            'info'
        ];

        if (!in_array($type, $allowed_types, true)) {
            $type = 'info';
        }

        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);

        $icons = [
            'success' => 'fa-check-circle',
            'danger' => 'fa-exclamation-circle',
            'warning' => 'fa-exclamation-triangle',
            'info' => 'fa-info-circle'
        ];

        $icon = $icons[$type];

        return "
        <div class='alert alert-{$type} alert-dismissible fade show animate__animated animate__fadeIn'
             role='alert'>
            <i class='fas {$icon} me-2'></i>
            {$message}
            <button type='button'
                    class='btn-close'
                    data-bs-dismiss='alert'></button>
        </div>";
    }
}

// =============================================
// REDIRECT
// =============================================

if (!function_exists('redirect')) {
    function redirect($url) {

        if (defined('BASE_URL')) {
            header("Location: " . BASE_URL . ltrim($url, '/'));
        } else {
            header("Location: " . $url);
        }

        exit();
    }
}

// =============================================
// SANITIZE INPUT
// =============================================

if (!function_exists('sanitize')) {
    function sanitize($input) {

        if ($input === null) {
            return '';
        }

        if (is_array($input)) {
            return array_map('sanitize', $input);
        }

        return htmlspecialchars(
            strip_tags(trim((string) $input)),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// =============================================
// TIME AGO
// =============================================

if (!function_exists('timeAgo')) {
    function timeAgo($timestamp) {

        if (empty($timestamp)) {
            return 'N/A';
        }

        $time = strtotime($timestamp);

        if ($time === false) {
            return 'N/A';
        }

        $seconds = time() - $time;

        if ($seconds <= 10) {
            return 'Just Now';
        }

        if ($seconds < 60) {
            return $seconds . ' seconds ago';
        }

        $minutes = floor($seconds / 60);

        if ($minutes <= 60) {
            return $minutes == 1
                ? '1 minute ago'
                : $minutes . ' minutes ago';
        }

        $hours = floor($seconds / 3600);

        if ($hours <= 24) {
            return $hours == 1
                ? '1 hour ago'
                : $hours . ' hours ago';
        }

        $days = floor($seconds / 86400);

        if ($days <= 7) {
            return $days == 1
                ? 'Yesterday'
                : $days . ' days ago';
        }

        $weeks = floor($days / 7);

        if ($weeks <= 4.3) {
            return $weeks == 1
                ? '1 week ago'
                : $weeks . ' weeks ago';
        }

        $months = floor($days / 30);

        if ($months <= 12) {
            return $months == 1
                ? '1 month ago'
                : $months . ' months ago';
        }

        $years = floor($days / 365);

        return $years == 1
            ? '1 year ago'
            : $years . ' years ago';
    }
}

// =============================================
// LOG ACTIVITY
// =============================================

if (!function_exists('logActivity')) {
    function logActivity($conn, $user_id, $action, $description) {

        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $stmt = $conn->prepare(
            "INSERT INTO activity_logs
            (user_id, activity_type, description, ip_address, created_at)
            VALUES (?, ?, ?, ?, NOW())"
        );

        $stmt->bind_param(
            "isss",
            $user_id,
            $action,
            $description,
            $ip_address
        );

        $result = $stmt->execute();

        $stmt->close();

        return $result;
    }
}

// =============================================
// CREATE NOTIFICATION
// =============================================

if (!function_exists('createNotification')) {
    function createNotification($conn, $user_id, $type, $message, $link = null) {

        $stmt = $conn->prepare(
            "INSERT INTO notifications
            (user_id, type, message, link, created_at)
            VALUES (?, ?, ?, ?, NOW())"
        );

        $stmt->bind_param(
            "isss",
            $user_id,
            $type,
            $message,
            $link
        );

        $result = $stmt->execute();

        $stmt->close();

        return $result;
    }
}

// =============================================
// UPLOAD FILE
// =============================================

if (!function_exists('uploadFile')) {
    function uploadFile(
        $file,
        $target_dir,
        $allowed_types = [
            'jpg',
            'jpeg',
            'png',
            'gif',
            'pdf',
            'doc',
            'docx'
        ]
    ) {

        if (
            !isset($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            return [
                'success' => false,
                'error' => 'File upload failed.'
            ];
        }

        if (
            !isset($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            return [
                'success' => false,
                'error' => 'Invalid uploaded file.'
            ];
        }

        if ($file['size'] > 5000000) {
            return [
                'success' => false,
                'error' => 'Maximum file size is 5MB.'
            ];
        }

        $extension = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        $allowed_types = array_map(
            'strtolower',
            $allowed_types
        );

        if (!in_array($extension, $allowed_types, true)) {
            return [
                'success' => false,
                'error' => 'File type not allowed.'
            ];
        }

        // Get allowed upload directory
        $base_dir = realpath(UPLOAD_PATH);

        if ($base_dir === false) {
            return [
                'success' => false,
                'error' => 'Upload directory not found.'
            ];
        }

        $target_dir = rtrim($target_dir, '/\\');

        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0755, true)) {
                return [
                    'success' => false,
                    'error' => 'Cannot create upload directory.'
                ];
            }
        }

        $resolved_dir = realpath($target_dir);

        // Prevent uploads outside uploads directory
        if (
            $resolved_dir === false ||
            (
                $resolved_dir !== $base_dir &&
                strpos(
                    $resolved_dir,
                    $base_dir . DIRECTORY_SEPARATOR
                ) !== 0
            )
        ) {
            return [
                'success' => false,
                'error' => 'Invalid upload directory.'
            ];
        }

        $file_name = bin2hex(random_bytes(16)) . '.' . $extension;

        $target_file = $resolved_dir .
                       DIRECTORY_SEPARATOR .
                       $file_name;

        if (move_uploaded_file(
            $file['tmp_name'],
            $target_file
        )) {
            return [
                'success' => true,
                'file_name' => $file_name
            ];
        }

        return [
            'success' => false,
            'error' => 'Error uploading file.'
        ];
    }
}

// =============================================
// GENERATE RANDOM PASSWORD
// =============================================

if (!function_exists('generateRandomPassword')) {
    function generateRandomPassword($length = 8) {

        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';

        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[
                random_int(0, strlen($chars) - 1)
            ];
        }

        return $password;
    }
}

// =============================================
// SEND EMAIL
// =============================================

if (!function_exists('sendEmail')) {
    function sendEmail($to, $subject, $message) {

        $headers = "MIME-Version: 1.0\r\n";

        $headers .= "Content-type: text/html; charset=UTF-8\r\n";

        $headers .= 'From: ' . SITE_NAME .
                    " <noreply@barangayconnect.com>\r\n";

        return mail($to, $subject, $message, $headers);
    }
}

// =============================================
// GET SUGGESTION BY ID
// =============================================

if (!function_exists('getSuggestionById')) {
    function getSuggestionById($conn, $suggestion_id) {

        $stmt = $conn->prepare(
            "SELECT * FROM suggestions WHERE suggestion_id = ?"
        );

        $stmt->bind_param("i", $suggestion_id);
        $stmt->execute();

        $result = $stmt->get_result();

        $suggestion = $result->fetch_assoc();

        $stmt->close();

        return $suggestion;
    }
}

// =============================================
// GET UNREAD NOTIFICATIONS COUNT
// =============================================

if (!function_exists('getUnreadNotificationsCount')) {
    function getUnreadNotificationsCount($conn, $user_id) {

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS count
            FROM notifications
            WHERE user_id = ? AND is_read = 0"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $result = $stmt->get_result();

        $count = $result->fetch_assoc()['count'];

        $stmt->close();

        return $count;
    }
}

// =============================================
// GET USER ROLE
// =============================================

if (!function_exists('getUserRole')) {
    function getUserRole() {
        return $_SESSION['user_type'] ?? 'guest';
    }
}

// =============================================
// ROLE CHECKS
// =============================================

if (!function_exists('isAdmin')) {
    function isAdmin() {
        return isset($_SESSION['user_type']) &&
               $_SESSION['user_type'] === 'admin';
    }
}

if (!function_exists('isOfficial')) {
    function isOfficial() {
        return isset($_SESSION['user_type']) &&
               $_SESSION['user_type'] === 'official';
    }
}

if (!function_exists('isStaff')) {
    function isStaff() {
        return isset($_SESSION['user_type']) &&
               $_SESSION['user_type'] === 'staff';
    }
}

if (!function_exists('isResident')) {
    function isResident() {
        return isset($_SESSION['user_type']) &&
               $_SESSION['user_type'] === 'resident';
    }
}
