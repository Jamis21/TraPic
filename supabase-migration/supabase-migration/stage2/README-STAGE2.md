# TraPic Supabase migration — Stage 2: connection smoke test

This stage verifies that the PHP runtime can reach the existing Supabase Data API and read the 14 public traffic-sign records. It is intentionally non-destructive: it does not modify tables, policies, users, or existing uploads.

## What is included

- `includes/supabase_client.php`: server-side PHP cURL helper using the publishable key.
- `tests/supabase_connection.php`: temporary page that reads `public.signs` and displays the returned records.
- `.env.example`: environment-variable template using the project URL confirmed in the dashboard.
- `Dockerfile.php-supabase-test`: PHP image with cURL enabled. `pdo_mysql` remains installed during the transition because the legacy pages have not yet been migrated.

## Setup

1. Keep the original TraPic project unchanged and make a working copy/branch.
2. Ensure PHP cURL is enabled. For Docker, build using `Dockerfile.php-supabase-test` or merge its extension-install commands into the project's Dockerfile.
3. Set `SUPABASE_URL` to `https://rfvmqxyshgetgahpgupg.supabase.co`.
4. Set `SUPABASE_PUBLISHABLE_KEY` to the `sb_publishable_...` key from Supabase Settings → API Keys. Do not use a secret key or service-role key.
5. Place this `supabase-migration/stage2` folder inside the project, then visit `/supabase-migration/stage2/tests/supabase_connection.php` in the local development environment.
6. Expected result: “Connected successfully” and 14 sign records.
7. Delete `tests/supabase_connection.php` after testing. Do not leave diagnostic pages publicly accessible.

## Important status

This is only a connectivity test, not the full migration. The main TraPic pages still use MySQL `$pdo` queries and the old MySQL `users` authentication. Do not remove the MySQL service or switch the live app to Supabase yet. The next migration work is to move page-by-page to Supabase Auth/PostgREST, convert integer user IDs to UUIDs, migrate scan/community operations, and then move uploaded images to Storage.

All REST requests in this helper use the publishable key. For authenticated operations, pass the user's Supabase Auth access token to `trapic_sb_request()` so PostgreSQL RLS can evaluate `auth.uid()`. Never use a service-role key as a shortcut around RLS.
