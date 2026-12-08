# Supabase Stage 2 — connection helper

The main app now uses the root-level `includes/supabase_client.php` for Auth
and profile synchronization. The Stage 2 helper remains available for a
read-only `public.signs` REST check; it is not used by the main application.

The app still uses MySQL for scans, posts, comments, likes, and reports during
this compatibility phase. Keep the MySQL service and volume. Never use a
Supabase service-role/secret key in the PHP app.
