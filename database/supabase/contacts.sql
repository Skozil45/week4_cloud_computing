-- Kirimin: kontak penerima kartu. Jalankan sekali di Supabase Dashboard → SQL Editor.

create table if not exists public.contacts (
    id bigint generated always as identity primary key,
    user_id uuid not null default auth.uid() references auth.users (id) on delete cascade,
    name text not null check (char_length(name) between 1 and 80),
    email text not null check (char_length(email) <= 254),
    note text check (char_length(note) <= 255),
    created_at timestamptz not null default now()
);

create index if not exists contacts_user_id_idx on public.contacts (user_id);

-- Setiap pengguna hanya bisa melihat dan mengubah kontaknya sendiri.
alter table public.contacts enable row level security;

drop policy if exists "contacts_select_own" on public.contacts;
drop policy if exists "contacts_insert_own" on public.contacts;
drop policy if exists "contacts_update_own" on public.contacts;
drop policy if exists "contacts_delete_own" on public.contacts;

create policy "contacts_select_own" on public.contacts for select to authenticated using (user_id = auth.uid());
create policy "contacts_insert_own" on public.contacts for insert to authenticated with check (user_id = auth.uid());
create policy "contacts_update_own" on public.contacts for update to authenticated using (user_id = auth.uid()) with check (user_id = auth.uid());
create policy "contacts_delete_own" on public.contacts for delete to authenticated using (user_id = auth.uid());

-- Kirim perubahan ke halaman kontak secara langsung (Realtime).
do $$
begin
    alter publication supabase_realtime add table public.contacts;
exception when duplicate_object then null;
end $$;
