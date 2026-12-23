<?php
declare(strict_types=1);

function nfc_register(string $name, string $email, string $password, string $confirmation): void
{
    $name = trim($name);
    $email = strtolower(trim($email));
    if ($name === '' || mb_strlen($name) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
        throw new InvalidArgumentException('Enter a valid full name and email address.');
    }
    if (strlen($password) < 12 || strlen($password) > 200 || $password !== $confirmation) {
        throw new InvalidArgumentException('Use a password of at least 12 characters and make both password entries match.');
    }

    $pdo = nfc_db();
    $check = $pdo->prepare('SELECT id, email_verified FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        throw new RuntimeException('An account already exists for this email. Sign in or request a new verification code.');
    }

    $id = nfc_uuid();
    $stmt = $pdo->prepare("INSERT INTO users (id, name, email, password_hash, account_type, role, email_verified, is_active) VALUES (?, ?, ?, ?, 'personal', 'customer', 0, 1)");
    $stmt->execute([$id, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    $_SESSION['pending_verification_email'] = $email;
    nfc_issue_verification_code($id, $email);
}

function nfc_issue_verification_code(string $userId, string $email): void
{
    $pdo = nfc_db();
    $pdo->prepare("UPDATE otp_codes SET used = 1 WHERE user_id = ? AND type = 'email_verification' AND used = 0")->execute([$userId]);

    $code = (string) random_int(100000, 999999);
    $stmt = $pdo->prepare("INSERT INTO otp_codes (id, user_id, code, type, expires_at, used) VALUES (?, ?, ?, 'email_verification', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE), 0)");
    $stmt->execute([nfc_uuid(), $userId, password_hash($code, PASSWORD_DEFAULT)]);

    $sent = nfc_send_email(
        $email,
        'Verify your Northcrest application email',
        "Your Northcrest verification code is: {$code}\n\nThis code expires in 10 minutes. If you did not request this, you can ignore this email."
    );
    if (!$sent) {
        throw new RuntimeException('Your account was created, but the verification email could not be sent. Email delivery must be configured before onboarding can continue.');
    }
}

function nfc_verify_email(string $email, string $code): void
{
    $email = strtolower(trim($email));
    $code = trim($code);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $code)) {
        throw new InvalidArgumentException('Enter the email address and six-digit verification code.');
    }

    $pdo = nfc_db();
    $stmt = $pdo->prepare("SELECT u.id, o.id AS otp_id, o.code FROM users u JOIN otp_codes o ON o.user_id = u.id WHERE u.email = ? AND o.type = 'email_verification' AND o.used = 0 AND o.expires_at >= UTC_TIMESTAMP() ORDER BY o.created_at DESC LIMIT 1");
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($code, $row['code'])) {
        throw new RuntimeException('The verification code is invalid or expired.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['otp_id']]);
        $pdo->prepare('UPDATE users SET email_verified = 1 WHERE id = ?')->execute([$row['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    unset($_SESSION['pending_verification_email']);
}

function nfc_login(string $email, string $password): void
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        throw new InvalidArgumentException('Enter your email address and password.');
    }

    $stmt = nfc_db()->prepare('SELECT id, password_hash, email_verified, is_active, archived_at FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new RuntimeException('The email or password is incorrect.');
    }
    if (!(int) $user['email_verified']) {
        $_SESSION['pending_verification_email'] = $email;
        throw new RuntimeException('Verify your email address before signing in.');
    }
    if (!(int) $user['is_active'] || $user['archived_at'] !== null) {
        throw new RuntimeException('This account is not currently active. Contact Northcrest support.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
}

function nfc_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}
