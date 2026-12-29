<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/totp.php';
require_once __DIR__ . '/crypto.php';

const TOTP_MAX_ATTEMPTS = 5;  
const TOTP_LOCK_MINUTES = 15;

function check_totp_code(int $userId, string $code): string
{
    $user = DB::queryExecuter(
        'SELECT totp_secret, totp_attempts, totp_locked_until, totp_last_step
         FROM users WHERE id = ?',
        [$userId],
        'fetch'
    );

    if ($user['totp_locked_until'] !== null && strtotime($user['totp_locked_until']) > time()) {
        return 'locked';
    }

    $secret = decrypt_secret($user['totp_secret'], $userId);
    $step   = totp_find_step($secret, $code);

    $alreadyUsed = $step !== null
                && $user['totp_last_step'] !== null
                && $step <= (int) $user['totp_last_step'];

    if ($step === null || $alreadyUsed) {
        $attempts    = (int) $user['totp_attempts'] + 1;
        $lockedUntil = null;

        if ($attempts >= TOTP_MAX_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + TOTP_LOCK_MINUTES * 60);
            $attempts    = 0;
        }

        DB::queryExecuter(
            'UPDATE users SET totp_attempts = ?, totp_locked_until = ? WHERE id = ?',
            [$attempts, $lockedUntil, $userId],
            'check'
        );

        if ($lockedUntil !== null) {
            return 'locked';
        }
        return 'wrong';
    }

    DB::queryExecuter(
        'UPDATE users SET totp_attempts = 0, totp_locked_until = NULL, totp_last_step = ?
         WHERE id = ?',
        [$step, $userId],
        'check'
    );
    return 'ok';
}