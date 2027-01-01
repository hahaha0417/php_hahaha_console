<?php
declare(strict_types=1);

// Encrypt an entire authorized input stream; this is not a screen interceptor.
const MAX_INPUT_BYTES = 1048576;

function failClosed(): never
{
    fwrite(STDERR, "Unable to encrypt input; no plaintext was emitted.\n");
    exit(1);
}

if (PHP_SAPI !== 'cli' || !extension_loaded('sodium')) {
    failClosed();
}

$encodedKey = getenv('CODEX_SCREEN_PUBLIC_KEY');
$publicKey = is_string($encodedKey) ? base64_decode($encodedKey, true) : false;
if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
    failClosed();
}

$input = stream_get_contents(STDIN, MAX_INPUT_BYTES + 1);
if ($input === false || strlen($input) > MAX_INPUT_BYTES) {
    failClosed();
}

try {
    $ciphertext = sodium_crypto_box_seal($input, $publicKey);
    sodium_memzero($input);
    fwrite(STDOUT, base64_encode($ciphertext) . PHP_EOL);
} catch (Throwable $exception) {
    failClosed();
}
