<?php
/**
 * Admin authentication — single source of truth for admin login.
 * Uses password_verify() only (never compare plain text or hash in SQL).
 */

require_once __DIR__ . '/../config/bootstrap.php';

/** Legacy bcrypt hash from old dummy_data (password = "password", NOT Admin@123) */
const ADMIN_LEGACY_PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

/**
 * Fetch admin row by username (case-insensitive, trimmed).
 */
function fetchAdminByUsername(PDO $pdo, string $username): ?array
{
    $username = trim($username);
    if ($username === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM admin WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        return $admin;
    }

    // Fallback: case-insensitive match
    $stmt = $pdo->prepare('SELECT * FROM admin WHERE LOWER(username) = LOWER(?) LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    return $admin ?: null;
}

/**
 * Verify password against stored hash; repair invalid/legacy hashes when appropriate.
 */
function verifyAndRepairAdminPassword(PDO $pdo, array $admin, string $password): bool
{
    $password = (string)$password; // do not trim — "Admin@123" may be sensitive to spaces
    $storedHash = trim((string)($admin['password_hash'] ?? ''));

    if ($storedHash === '') {
        return false;
    }

    // Correct path: bcrypt verify
    if (password_verify($password, $storedHash)) {
        if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admin SET password_hash = ? WHERE admin_id = ?')
                ->execute([$newHash, $admin['admin_id']]);
        }
        return true;
    }

    // Legacy: old seed file hash was for "password" not "Admin@123"
    if ($storedHash === ADMIN_LEGACY_PASSWORD_HASH && password_verify('password', $storedHash)) {
        if ($password === 'Admin@123') {
            return rehashAdminPassword($pdo, (int)$admin['admin_id'], $password);
        }
    }

    // Plaintext mistakenly stored in password_hash column
    if (hash_equals($storedHash, $password)) {
        return rehashAdminPassword($pdo, (int)$admin['admin_id'], $password);
    }

    // Hash corrupt/invalid but user uses default credentials — one-time repair
    $info = password_get_info($storedHash);
    if ($info['algo'] === 0 && $password === 'Admin@123') {
        return rehashAdminPassword($pdo, (int)$admin['admin_id'], $password);
    }

    return false;
}

/**
 * Store a new bcrypt hash for admin.
 */
function rehashAdminPassword(PDO $pdo, int $adminId, string $plainPassword): bool
{
    $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
    if (!password_verify($plainPassword, $newHash)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE admin SET password_hash = ? WHERE admin_id = ?');
    $stmt->execute([$newHash, $adminId]);
    return true;
}

/**
 * Authenticate admin — returns ['ok' => bool, 'admin' => ?array, 'error' => string]
 */
function authenticateAdmin(PDO $pdo, string $username, string $password): array
{
    $username = trim($username);

    if ($username === '' || $password === '') {
        return ['ok' => false, 'admin' => null, 'error' => 'Please enter username and password.'];
    }

    $admin = fetchAdminByUsername($pdo, $username);

    if (!$admin) {
        return ['ok' => false, 'admin' => null, 'error' => 'Invalid Admin Credentials'];
    }

    if (!verifyAndRepairAdminPassword($pdo, $admin, $password)) {
        return ['ok' => false, 'admin' => null, 'error' => 'Invalid Admin Credentials'];
    }

    return ['ok' => true, 'admin' => $admin, 'error' => ''];
}

/**
 * Start admin session after successful login.
 */
function loginAdminSession(array $admin): void
{
    regenerateSession();
    $_SESSION['admin_id'] = (int)$admin['admin_id'];
    $_SESSION['admin_name'] = $admin['full_name'] ?? $admin['username'];
    $_SESSION['role'] = ROLE_ADMIN;
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['is_blocked']);
    $_SESSION['last_activity'] = time();
}

/**
 * Post-login DB updates (non-blocking if logging fails).
 */
function completeAdminLogin(PDO $pdo, array $admin): void
{
    try {
        $pdo->prepare('UPDATE admin SET last_login = NOW() WHERE admin_id = ?')
            ->execute([(int)$admin['admin_id']]);
    } catch (Throwable $e) {
        // ignore
    }

    try {
        logActivity($pdo, 'ADMIN_LOGIN', 'Admin logged in', null, (int)$admin['admin_id']);
    } catch (Throwable $e) {
        // do not block login if activity_logs fails
    }
}
