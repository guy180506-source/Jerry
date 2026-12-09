create table if not exists public.jerry_site_state (
  id text primary key check (id = 'main'),
  payload jsonb not null,
  updated_at timestamptz not null default now()
);

create table if not exists public.subscribers (
  id uuid primary key default gen_random_uuid(),
  email text not null,
  status text not null default 'active' check (status in ('active', 'unsubscribed')),
  created_at timestamptz not null default now()
);

create unique index if not exists subscribers_email_lower_unique
  on public.subscribers (lower(email));

create table if not exists public.contact_messages (
  id uuid primary key default gen_random_uuid(),
  name text not null,
  email text not null,
  message text not null,
  is_read boolean not null default false,
  created_at timestamptz not null default now()
);

alter table public.jerry_site_state enable row level security;
alter table public.subscribers enable row level security;
alter table public.contact_messages enable row level security;

revoke all on public.jerry_site_state from anon, authenticated;
revoke all on public.subscribers from anon, authenticated;
revoke all on public.contact_messages from anon, authenticated;

grant all on public.jerry_site_state to service_role;
grant all on public.subscribers to service_role;
grant all on public.contact_messages to service_role;

insert into storage.buckets (id, name, public)
values ('portfolio', 'portfolio', true)
on conflict (id) do update set public = true;
