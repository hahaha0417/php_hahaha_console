---
name: screen-sensitive-data
description: Prevent credentials and personal data from appearing in Codex-controlled outputs and screen captures during project work.
---

# Protect sensitive data on screen

Apply this skill for every task in this project, together with `protect-sensitive-data`. These are behavioral instructions, not a screen filter or an encryption system.

- Treat passwords, tokens, connection strings, secret keys and identifiable personal data as sensitive, including test credentials unless clearly synthetic. Do not display their values in messages, tool arguments, commands, outputs, screenshots, recordings, generated files, or URLs. Do not request that the user paste credentials into chat.
- Before using a tool, consider whether its arguments, output, UI state, screenshot or recording could expose sensitive data. Prefer synthetic data, metadata, aggregates and allowlisted non-sensitive fields; suppress output at its source. Avoid raw environment dumps, logs, database rows and credential-bearing screens. Do not rely on pattern matching as a complete filter.
- Where authorized sensitive data must be processed, perform minimal local processing without displaying raw values; emit only necessary, safely redacted results. Use fixed placeholders such as `[REDACTED]` rather than partial passwords or reversible encodings. Redaction is not encryption. Do not create sensitive temporary files solely for filtering.
- If a tool or UI would expose raw sensitive data and safe suppression cannot be established before the call, stop that operation. Ask the user to conceal the data or use a safe alternative. Do not take a screenshot or read a UI state when it is expected to reveal credentials or personal data. For sign-in, use a supported secure user takeover or secret input without inspecting the entered value.
- If sensitive data appears unexpectedly, stop further exposure, do not repeat or reproduce it, and notify the user of the affected channel and appropriate next steps. Do not claim prior output, screenshots, logs or copies have been erased; do not delete existing files or rotate credentials without authorization.
- Encryption is appropriate for authorized storage or transfer only when a suitable approved mechanism and key management exist. Encrypting data does not hide a value that was already displayed. Never invent encryption or claim guaranteed protection.
- Scope: this skill cannot intercept other apps, the operating system, browser content, logs, platform storage, or material already shown, and it cannot guarantee that every tool obeys it. When protection cannot be verified, say so and avoid the risky action.

## PHP encryption for explicitly authorized data

When encryption is actually needed for authorized input, `scripts/encrypt-stdin.php` encrypts the entire input stream with PHP Sodium sealed boxes and emits only base64 ciphertext. It requires PHP CLI with Sodium and `CODEX_SCREEN_PUBLIC_KEY` containing the recipient's base64-encoded Sodium box public key; the corresponding private key must be securely provisioned and retained by the recipient outside this workflow. Verify the public key's provenance before use. The script rejects inputs over 1 MiB and fails without emitting plaintext if its prerequisites fail. Ciphertext is not a redaction of the source: do not read an unsafe screen or expose the input to tool output, arguments, terminal echo, or logs in order to feed it. Do not send ciphertext to an external service without authorization. There is no automatic interception, decryption, key generation, or key recovery. Use the script only when the authorized input can be piped privately and an encrypted output is actually needed; otherwise suppress the data at its source.
