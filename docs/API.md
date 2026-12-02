# Public app update API

GET /api/v1/app/latest?platform=android_apk&current=1.2.3&channel=stable

This unauthenticated endpoint returns latest_version, update_available, mandatory, changelog, download_url, sha256, and size. A release is mandatory when the installed version is below its configured min_supported_version. Results are cacheable for 60 seconds and rate limited.
