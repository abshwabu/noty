# Noty sync E2EE

The sync server is a temporary relay. With E2EE enabled (the default), `path_id` is an opaque encrypted path and blob bytes are ciphertext. The server never receives filenames, plaintext, or a passphrase.

Clients derive a 32-byte vault key from the passphrase with Argon2id and encrypt each payload with XChaCha20-Poly1305 using a fresh 24-byte nonce. The stored envelope is `nonce || ciphertext || 16-byte authentication tag`; its SHA-256 is the content hash. `key_check` is an opaque client-generated check value used to verify a passphrase locally. Key derivation, encryption, decryption, and path protection happen only on clients.
