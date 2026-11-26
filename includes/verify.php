<?php
// Two-step verification at sign-in: a 6-digit code sent to the person's email or phone.

function mask_email(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return '***';
    }
    return substr($parts[0], 0, 1) . '***@' . $parts[1];
}

function mask_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) < 4) {
        return '***';
    }
    return '***' . substr($digits, -4);
}

// Creates a code, stores only its hash, and delivers it.
// In demo mode the plain code is returned so the page can show it. Otherwise null is returned.
function send_login_code(string $role, int $accountId, string $channel, string $destination): ?string
{
    $code = (string) random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', time() + OTP_TTL_SECONDS);

    // an older unused code stops working as soon as a new one is requested
    db()->prepare('UPDATE login_verifications SET used = 1 WHERE account_role = ? AND account_id = ? AND used = 0')
        ->execute([$role, $accountId]);
    db()->prepare(
        'INSERT INTO login_verifications (account_role, account_id, channel, destination, code_hash, expires_at)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$role, $accountId, $channel, $destination, password_hash($code, PASSWORD_DEFAULT), $expires]);

    if (OTP_DELIVERY === 'demo') {
        return $code;
    }
    // Real delivery goes here: send $code to $destination by email (SMTP) or by SMS (a gateway).
    throw new RuntimeException('Real email/SMS delivery is not configured.');
}

// Returns 'ok', 'wrong', 'expired', 'locked' or 'none'.
function check_login_code(string $role, int $accountId, string $code): string
{
    $stmt = db()->prepare(
        'SELECT * FROM login_verifications
         WHERE account_role = ? AND account_id = ? AND used = 0
         ORDER BY verification_id DESC LIMIT 1');
    $stmt->execute([$role, $accountId]);
    $row = $stmt->fetch();

    if (!$row) {
        return 'none';
    }
    if (strtotime($row['expires_at']) < time()) {
        return 'expired';
    }
    if ((int) $row['attempts'] >= OTP_MAX_ATTEMPTS) {
        return 'locked';
    }
    if (password_verify($code, $row['code_hash'])) {
        db()->prepare('UPDATE login_verifications SET used = 1 WHERE verification_id = ?')
            ->execute([$row['verification_id']]);
        return 'ok';
    }
    db()->prepare('UPDATE login_verifications SET attempts = attempts + 1 WHERE verification_id = ?')
        ->execute([$row['verification_id']]);
    return 'wrong';
}
