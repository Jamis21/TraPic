-- TraPic: create a public.profiles row whenever a Supabase Auth user signs up.
-- Review this SQL before running it in Supabase SQL Editor.
-- It does not create an admin. Every public signup receives role = 'user'.

create or replace function public.handle_new_trapic_user()
returns trigger
language plpgsql
security definer
set search_path = ''
as $$
begin
  insert into public.profiles (id, name, email, role, location)
  values (
    new.id,
    coalesce(nullif(new.raw_user_meta_data ->> 'name', ''), split_part(new.email, '@', 1)),
    lower(new.email),
    'user',
    'Cebu City'
  )
  on conflict (id) do update
    set name = excluded.name,
        email = excluded.email;
  return new;
end;
$$;

drop trigger if exists on_auth_user_created_trapic on auth.users;
create trigger on_auth_user_created_trapic
after insert on auth.users
for each row execute function public.handle_new_trapic_user();

-- Prevent ordinary users from promoting themselves by updating profiles.role.
-- Admin role changes should be performed by a trusted administrator through
-- the Supabase Dashboard/SQL Editor, not by a public profile-edit form.
create or replace function public.prevent_trapic_self_role_change()
returns trigger
language plpgsql
security definer
set search_path = ''
as $$
begin
  if new.role is distinct from old.role
     and auth.uid() is not null
     and auth.uid() = old.id then
    raise exception 'You are not allowed to change your own role';
  end if;
  return new;
end;
$$;

drop trigger if exists prevent_trapic_self_role_change on public.profiles;
create trigger prevent_trapic_self_role_change
before update on public.profiles
for each row execute function public.prevent_trapic_self_role_change();


-- Allow a signed-in user to update their own editable profile fields.
-- The trigger above still blocks a user from changing their own role.
alter table public.profiles enable row level security;

do $$
begin
  if not exists (
    select 1 from pg_policies
    where schemaname = 'public'
      and tablename = 'profiles'
      and policyname = 'profiles_update_own'
  ) then
    create policy profiles_update_own
      on public.profiles
      for update
      to authenticated
      using ((select auth.uid()) = id)
      with check ((select auth.uid()) = id);
  end if;
end
$$;

-- Limit self-service profile edits to the fields exposed by Settings.
revoke update on public.profiles from anon, authenticated;
grant update (name, location) on public.profiles to authenticated;
