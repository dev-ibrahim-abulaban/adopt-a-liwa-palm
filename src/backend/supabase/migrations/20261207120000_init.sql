-- Adopt a Liwa Palm: first database schema.
-- Run it once in the Supabase SQL editor, or with `supabase db push`.
--
-- Visitors don't sign in. They can read the farm, its palms, plans and
-- updates, and they can send an adoption request or a July harvest sign-up.
-- Only the family, the palm keeper and our team (team_members) can see who
-- adopted, confirm payments and post updates.

-- Who may manage the farm. Turn off public sign-ups in Supabase Auth, create
-- each account by hand, then add its user id here.
create table public.team_members (
  user_id uuid primary key references auth.users (id) on delete cascade,
  role text not null default 'team' check (role in ('team', 'family', 'keeper')),
  created_at timestamptz not null default now()
);

create function public.is_team_member()
returns boolean
language sql
stable
security definer
set search_path = ''
as $$
  select exists (
    select 1 from public.team_members where user_id = (select auth.uid())
  );
$$;

create table public.farms (
  id uuid primary key default gen_random_uuid(),
  slug text not null unique,
  name_en text not null,
  name_ar text not null,
  story_en text,
  story_ar text,
  location text,
  -- The family's own payment link. We never handle the money.
  payment_link text,
  created_at timestamptz not null default now()
);

create table public.palms (
  id uuid primary key default gen_random_uuid(),
  farm_id uuid not null references public.farms (id) on delete cascade,
  slug text not null unique,
  number integer not null check (number > 0),
  variety_en text not null,
  variety_ar text not null,
  story_en text,
  story_ar text,
  age_years integer check (age_years >= 0),
  photo_path text,
  keeper_name text,
  status text not null default 'available'
    check (status in ('available', 'reserved', 'adopted')),
  created_at timestamptz not null default now(),
  unique (farm_id, number)
);

create table public.plans (
  id uuid primary key default gen_random_uuid(),
  farm_id uuid not null references public.farms (id) on delete cascade,
  name_en text not null,
  name_ar text not null,
  description_en text,
  description_ar text,
  price_aed numeric not null check (price_aed > 0),
  dates_kg numeric check (dates_kg > 0),
  active boolean not null default true,
  created_at timestamptz not null default now()
);

create table public.adoptions (
  id uuid primary key default gen_random_uuid(),
  palm_id uuid not null references public.palms (id) on delete restrict,
  plan_id uuid not null references public.plans (id) on delete restrict,
  visitor_name text not null check (length(visitor_name) between 1 and 120),
  visitor_email text check (length(visitor_email) <= 200),
  visitor_phone text check (length(visitor_phone) <= 40),
  gift_for text check (length(gift_for) <= 120),
  payment_method text not null check (payment_method in ('link', 'cash')),
  payment_status text not null default 'pending'
    check (payment_status in ('pending', 'confirmed', 'cancelled')),
  amount_aed numeric check (amount_aed > 0),
  created_at timestamptz not null default now(),
  confirmed_at timestamptz,
  check (visitor_email is not null or visitor_phone is not null)
);

create table public.updates (
  id uuid primary key default gen_random_uuid(),
  farm_id uuid not null references public.farms (id) on delete cascade,
  palm_id uuid references public.palms (id) on delete cascade,
  text_en text,
  text_ar text,
  photo_path text,
  created_at timestamptz not null default now(),
  check (text_en is not null or text_ar is not null or photo_path is not null)
);

create table public.harvest_signups (
  id uuid primary key default gen_random_uuid(),
  adoption_id uuid references public.adoptions (id) on delete set null,
  name text not null check (length(name) between 1 and 120),
  email text check (length(email) <= 200),
  phone text check (length(phone) <= 40),
  created_at timestamptz not null default now(),
  check (email is not null or phone is not null)
);

create index on public.palms (farm_id);
create index on public.plans (farm_id);
create index on public.adoptions (palm_id);
create index on public.updates (palm_id, created_at desc);

-- Row Level Security
alter table public.team_members enable row level security;
alter table public.farms enable row level security;
alter table public.palms enable row level security;
alter table public.plans enable row level security;
alter table public.adoptions enable row level security;
alter table public.updates enable row level security;
alter table public.harvest_signups enable row level security;

create policy "Members can see the team" on public.team_members
  for select to authenticated using ((select public.is_team_member()));

-- Public catalogue: anyone can read; only the team can change it.
create policy "Anyone can read farms" on public.farms
  for select to anon, authenticated using (true);
create policy "Team can manage farms" on public.farms
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

create policy "Anyone can read palms" on public.palms
  for select to anon, authenticated using (true);
create policy "Team can manage palms" on public.palms
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

create policy "Anyone can read active plans" on public.plans
  for select to anon, authenticated using (active);
create policy "Team can manage plans" on public.plans
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

create policy "Anyone can read updates" on public.updates
  for select to anon, authenticated using (true);
create policy "Team can manage updates" on public.updates
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

-- Visitors can only send a pending request. They can't read anyone's
-- adoption, and only the team can confirm payment.
create policy "Anyone can request an adoption" on public.adoptions
  for insert to anon, authenticated
  with check (payment_status = 'pending' and confirmed_at is null);
create policy "Team can manage adoptions" on public.adoptions
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

create policy "Anyone can sign up for the harvest" on public.harvest_signups
  for insert to anon, authenticated with check (true);
create policy "Team can manage harvest sign-ups" on public.harvest_signups
  for all to authenticated
  using ((select public.is_team_member()))
  with check ((select public.is_team_member()));

revoke execute on function public.is_team_member() from public, anon;
grant execute on function public.is_team_member() to authenticated;
