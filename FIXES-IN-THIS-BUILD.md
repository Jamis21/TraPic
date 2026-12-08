# Fixes in this TraPic build

- Reconnected the main login and registration pages to Supabase Auth.
- Added the Supabase profile-to-MySQL user mapping so existing scans, community
  posts, comments, likes, and reports keep using their current MySQL foreign keys.
- Updated logout and session handling.
- Added a restricted Supabase profile update policy for Settings.
- Implemented profile/location updates and password changes in Settings.
- Implemented direct user-to-user messaging and automatic creation of its MySQL
  messages table for both new and existing database volumes.
- Hardened scan uploads, normalized model labels to sign slugs, and improved
  recognition/API error handling.
- Improved camera capture and upload feedback.
- Updated Docker PHP extensions, startup health checks, environment variables,
  and setup documentation.
- Removed the insecure default admin seed from fresh database initialization.

## Validation performed

- PHP syntax check: all PHP files passed.
- JavaScript syntax check: passed.
- Python syntax check: passed.
- Docker Compose YAML parse: passed.
- ZIP archive integrity check: passed.

## Still requires a live environment check

This build was validated statically. A Docker image build, actual MySQL runtime,
Supabase sign-in/profile update, email confirmation redirect, and live YOLO
inference must still be tested on the machine with the real `.env` and Docker
services. The archive intentionally does not include `.env`; copy `.env.example`
to `.env` and add the project's real Supabase publishable key.
