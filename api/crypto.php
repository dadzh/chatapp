<?php
require_once __DIR__ . '/config.php';

const SECRET_CIPHER = 'aes-256-gcm';

function encryption_key(string $name): string
{
    $key = base64_decode($_ENV[$name] ?? '', true);
    if ($key === false || strlen($key) !== 32) {
        throw new Exception("$name in .env must be 32 random bytes, base64-encoded");
    }
    return $key;
}

function encrypt_value(string $plain, string $keyName, string $context): string
{
    $iv     = random_bytes(12);
    $tag    = '';
    $cipher = openssl_encrypt($plain, SECRET_CIPHER, encryption_key($keyName),
                              OPENSSL_RAW_DATA, $iv, $tag, $context);

    return base64_encode($iv . $tag . $cipher);
}

function decrypt_value(string $stored, string $keyName, string $context): string
{
    $data = base64_decode($stored, true);
    if ($data === false || strlen($data) < 28) {
        throw new Exception('Encrypted value is malformed');
    }

    $iv = substr($data, 0, 12);
    $tag = substr($data, 12, 16);
    $cipher = substr($data, 28);

    $plain = openssl_decrypt($cipher, SECRET_CIPHER, encryption_key($keyName),
                             OPENSSL_RAW_DATA, $iv, $tag, $context);
    if ($plain === false) {
        throw new Exception('Could not decrypt');
    }
    return $plain;
}

function encrypt_secret(string $secret, int $userId): string
{
    return encrypt_value($secret, 'TOTP_KEY', 'user:' . $userId);
}

function decrypt_secret(string $stored, int $userId): string
{
    return decrypt_value($stored, 'TOTP_KEY', 'user:' . $userId);
}

function encrypt_message(string $body, int $conversationId): string
{
    return encrypt_value($body, 'MESSAGE_KEY', 'conversation:' . $conversationId);
}

function decrypt_message(string $stored, int $conversationId): string
{
    try {
        return decrypt_value($stored, 'MESSAGE_KEY', 'conversation:' . $conversationId);
    } catch (Exception $e) {
        error_log('Message decryption failed in conversation ' . $conversationId);
        return '[This message could not be decrypted]';
    }
}