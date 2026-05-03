<?php
/**
 * Password cryptography module — SHA-256 via PBKDF2-HMAC-SHA256 (course topic: hash functions).
 *
 * Passwords are never stored in plaintext. Each record uses a unique random salt and many
 * iterations so offline guessing is expensive. Login compares the candidate password by
 * recomputing the same derivation and using a timing-safe equality check.
 *
 * Stored format: pbkdf2-sha256$<iterations>$<salt_base64>$<derived_key_hex>
 * Legacy bcrypt hashes (PHP password_hash) are still accepted until upgraded on login.
 */

defined('CCS_PBKDF2_ITERATIONS') || define('CCS_PBKDF2_ITERATIONS', 100000);
defined('CCS_PBKDF2_DERIVED_BYTES') || define('CCS_PBKDF2_DERIVED_BYTES', 32);

function ccs_password_hash(string $plaintext): string
{
    $salt = random_bytes(16);
    $iterations = (int) CCS_PBKDF2_ITERATIONS;
    $derived = hash_pbkdf2('sha256', $plaintext, $salt, $iterations, CCS_PBKDF2_DERIVED_BYTES, false);

    return 'pbkdf2-sha256$' . $iterations . '$' . base64_encode($salt) . '$' . $derived;
}

function ccs_password_verify(string $plaintext, string $stored): bool
{
    $stored = trim($stored);
    if ($stored === '') {
        return false;
    }

    if (strpos($stored, 'pbkdf2-sha256$') === 0) {
        $parts = explode('$', $stored);
        if (count($parts) !== 4 || $parts[0] !== 'pbkdf2-sha256') {
            return false;
        }

        $iterations = (int) $parts[1];
        if ($iterations < 10000) {
            return false;
        }

        $salt = base64_decode($parts[2], true);
        if ($salt === false || $salt === '') {
            return false;
        }

        $expectedHex = $parts[3];
        if (!preg_match('/^[a-f0-9]{64}$/', $expectedHex)) {
            return false;
        }

        $calc = hash_pbkdf2('sha256', $plaintext, $salt, $iterations, CCS_PBKDF2_DERIVED_BYTES, false);

        return hash_equals($expectedHex, $calc);
    }

    return password_verify($plaintext, $stored);
}

function ccs_password_is_legacy_bcrypt(string $stored): bool
{
    return strpos(trim($stored), 'pbkdf2-sha256$') !== 0;
}
