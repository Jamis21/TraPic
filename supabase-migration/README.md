# Supabase Auth integration

The main TraPic `login.php` and `register.php` now use the server-side client in
`/includes/supabase_client.php`. The pages under `auth/` are compatibility
redirects to the main authentication screens.

## Required Supabase setup

- Set `SUPABASE_URL` and `SUPABASE_PUBLISHABLE_KEY` in the project-root `.env`.
- Add the application's `APP_URL` callback pattern to Supabase Auth → URL
  Configuration → Redirect URLs.
- Ensure `public.profiles` has `id`, `name`, `email`, `role`, `location`, and
  `created_at` columns, with a row-level security policy allowing each signed-in
  user to select their own row.
- Review and apply `sql/01_profile_creation_trigger.sql` if the signup trigger
  has not already been installed.

## Storage model during this migration

Supabase Auth is the identity provider. Existing application records
(scans/posts/comments/likes/reports) remain in MySQL. After a successful
Supabase login, the app synchronizes the user's profile into a local MySQL
`users` row and uses that integer ID for the existing foreign keys.

Do not remove MySQL or its Docker volume. Do not use a Supabase secret or
service-role key in this application. Public signup always assigns `user`;
trusted admin promotion is done only through Supabase SQL Editor.
