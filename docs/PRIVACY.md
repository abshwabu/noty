# Sync server privacy

Noty’s sync server is a temporary relay, not a permanent note archive. It stores the minimum information needed to authenticate devices, reconcile changes, and relay file ciphertext between a user’s devices.

## Stored permanently

- User account and authentication records, including email and password hash.
- Device identity, device name/platform, revocation state, and last-seen time.
- Vault ownership, vault name, E2EE setting, and the passphrase verification value when configured.
- File metadata: vault association, opaque path ID, ciphertext hash, size, version, deletion state, and the device that last changed it.
- Change-log entries and sync cursors needed for incremental synchronization.
- Sync session history, including timestamps, status, counts, conflict counts, and transferred byte totals.

With E2EE enabled, path IDs are opaque and the server does not learn filenames. The server never receives the E2EE passphrase or the client’s encryption key.

## Stored temporarily

Encrypted file contents are stored as temporary blobs. A blob is deleted from disk and marked purged after every currently active device for the vault has acknowledged the referencing change, or when the configured blob TTL expires. Inactive devices do not keep a blob alive. Incomplete upload chunks are also removed by scheduled maintenance.

If a device asks for a purged blob, the server records a temporary blob request so another device can re-upload it. The request is fulfilled and cleared when the blob is uploaded again.

## Not stored by the relay

In the default E2EE mode, the relay cannot read note text, attachments, filenames, folder names, or vault encryption keys. It also does not receive client telemetry from an offline-only app. The client contacts the server only after the user configures sync or enables an optional remote-change check/automatic sync.

Operational web/server logs may contain request timestamps, status codes, route names, and network information according to the host’s logging configuration. Logs must not include authorization headers, request bodies, note content, filenames, or passphrases.

## Operator responsibilities

The server operator controls the database, temporary blob directory, backups, and logs. Protect them with filesystem permissions, HTTPS, OS/container access controls, encrypted off-host backups, and a documented retention policy. Backups can retain metadata and any blobs present when the backup was made, so backup retention is part of the privacy policy.

For deployment hardening, see [DEPLOY-SHARED.md](DEPLOY-SHARED.md) and [DEPLOY-VPS.md](DEPLOY-VPS.md).
