# Changelog

## v0.0.4

- `TextractStrategy`: `$key` and `$secret` are now optional (`?string = null`). Static credentials are only passed to the Textract and S3 clients when both are non-empty; otherwise the AWS SDK default credential provider chain is used (environment, shared credentials file, ECS/EC2 instance roles).
- Service provider passes `null` instead of `''` for a missing key or secret.
- Added `TextractStrategy::buildClientConfig()`.

## v0.0.3

- Laravel 13 support and CI workflow.
