# TraPic

TraPic is a PHP + MySQL application with a Python/YOLO traffic-sign recognizer and Supabase Authentication.

## Services and local URLs

- TraPic: http://localhost:8082
- phpMyAdmin: http://localhost:8083
- MySQL: internal Docker service (`db`)
- Python recognition API: internal Docker service (`python:5000`)

## First-time setup

1. Copy `.env.example` to `.env`.
2. Open `.env` and replace `sb_publishable_REPLACE_WITH_YOUR_KEY` with the project's **publishable** key. Keep the project URL as shown. Do not use a `service_role` or secret key.
3. From this folder, run `docker compose up -d --build`.
4. Wait for the `db` service health check to pass, then open http://localhost:8082.
5. In Supabase → Authentication → URL Configuration, add `http://localhost:8082/**` to the Redirect URLs list. Set the Site URL to `http://localhost:8082` for local development.
6. Confirm that the `public.profiles` table and the signup/profile trigger are installed. Review and run (or re-run) `supabase-migration/sql/01_profile_creation_trigger.sql` in the Supabase SQL Editor. It creates the signup trigger and the restricted profile update policy used by Settings.

If testing from another device on the same Wi-Fi, `localhost` will refer to that device, not the computer running Docker. Set `APP_URL` in `.env` to the computer's LAN address (for example `http://192.168.x.x:8082`), add that exact URL pattern to Supabase Redirect URLs, and restart the web service.

## Authentication and data storage

- Supabase Auth handles registration, password storage, email confirmation, and login.
- `public.profiles` supplies the user's TraPic name, email, role, and location.
- To keep the existing project features and MySQL data intact during this migration, the app creates/updates a local MySQL `users` row for each authenticated Supabase account. The integer MySQL ID is used by existing scans, posts, comments, likes, and reports tables.
- The existing MySQL database remains required. Do not remove the `db` service or its `dbdata` volume.
- Public registration always creates a `user` role. To promote a trusted account to admin, first register and confirm it, then run this in Supabase SQL Editor with that exact email:
  `update public.profiles set role = 'admin' where email = 'admin@example.com';`
  Never add a public role selector to registration.

## Recognition

The PHP app sends uploaded JPG, PNG, or WEBP images (maximum 5 MB) to the internal Python service. The service loads `model/best.pt` and returns the recognized class. Model class names should match `signs.slug` in `schema.sql`. The Python service has a `/health` endpoint on the internal Docker network.

## Useful commands

```bash
docker compose up -d --build
docker compose ps
docker compose logs --tail=100 web
docker compose logs --tail=100 python
docker compose logs --tail=100 db
```

To stop the containers without deleting database data:

```bash
docker compose down
```

Do **not** run `docker compose down -v` unless you intentionally want to delete the MySQL database volume.

## Notes

- The `.env` file is intentionally excluded from version control. Never share it if it contains a real key.
- `SUPABASE_PUBLISHABLE_KEY` is safe for this server-side client when paired with proper user authentication and RLS. A Supabase secret/service-role key must never be used here.
- The existing community and scan data are still stored in MySQL. This is a compatibility-stage integration, not yet a complete migration of all application tables to Supabase.
- Direct messages and account settings are stored/managed through the local MySQL app data and Supabase Auth/profile APIs respectively.
