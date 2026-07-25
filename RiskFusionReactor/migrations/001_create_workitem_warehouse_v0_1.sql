-- Risk Fusion Reactor warehouse schema v0.1
-- Canonical work item model for ADO, Jira, and similar DevOps platforms.

begin;

create schema if not exists rfr_raw;
create schema if not exists rfr_map;
create schema if not exists rfr_core;
create schema if not exists rfr_mart;

create table if not exists rfr_core.dim_source_system (
    source_system_key bigserial primary key,
    source_system_code text not null unique,
    source_system_name text not null,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint ck_dim_source_system_code_not_blank
        check (btrim(source_system_code) <> '')
);

create table if not exists rfr_core.dim_source_instance (
    source_instance_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_code text not null,
    source_instance_name text not null,
    source_base_url text,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_source_instance unique (source_system_key, source_instance_code),
    constraint ck_dim_source_instance_code_not_blank
        check (btrim(source_instance_code) <> '')
);

create table if not exists rfr_core.dim_canonical_field (
    canonical_field_key bigserial primary key,
    canonical_entity text not null,
    canonical_field_name text not null,
    canonical_field_code text not null,
    canonical_value_type text not null,
    is_core_field boolean not null default false,
    is_historized boolean not null default true,
    is_snapshot_field boolean not null default false,
    description text,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_canonical_field unique (canonical_entity, canonical_field_code),
    constraint ck_dim_canonical_field_value_type
        check (canonical_value_type in (
            'text',
            'number',
            'datetime',
            'boolean',
            'json',
            'user',
            'state',
            'project',
            'team',
            'iteration',
            'area',
            'work_item_type'
        ))
);

create table if not exists rfr_core.dim_project (
    project_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    source_project_id text,
    project_code text not null,
    project_name text not null,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_project unique (source_instance_key, project_code)
);

create table if not exists rfr_core.dim_team (
    team_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    source_team_id text,
    team_code text not null,
    team_name text not null,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_team unique (source_instance_key, team_code)
);

create table if not exists rfr_core.dim_user (
    user_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    source_user_id text not null,
    display_name text,
    unique_name text,
    email text,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_user unique (source_instance_key, source_user_id)
);

create table if not exists rfr_core.dim_work_item_type (
    work_item_type_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    source_work_item_type_id text,
    work_item_type_code text not null,
    work_item_type_name text not null,
    canonical_work_item_type text,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_work_item_type unique (source_instance_key, project_key, work_item_type_code)
);

create table if not exists rfr_core.dim_state (
    state_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    work_item_type_key bigint references rfr_core.dim_work_item_type(work_item_type_key),
    source_state_id text,
    state_code text not null,
    state_name text not null,
    state_category text,
    state_order integer,
    is_terminal boolean not null default false,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_state unique (source_instance_key, project_key, work_item_type_key, state_code)
);

create table if not exists rfr_core.dim_iteration (
    iteration_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    source_iteration_id text,
    iteration_path text not null,
    iteration_name text not null,
    start_date date,
    end_date date,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_iteration unique (source_instance_key, project_key, iteration_path)
);

create table if not exists rfr_core.dim_area (
    area_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint not null references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    source_area_id text,
    area_path text not null,
    area_name text not null,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_area unique (source_instance_key, project_key, area_path)
);

create table if not exists rfr_core.dim_date (
    date_key integer primary key,
    calendar_date date not null unique,
    calendar_year integer not null,
    calendar_quarter integer not null,
    calendar_month integer not null,
    calendar_month_name text not null,
    day_of_month integer not null,
    day_of_week integer not null,
    day_name text not null,
    week_of_year integer not null,
    is_weekend boolean not null
);

create table if not exists rfr_raw.ingest_run (
    ingest_run_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    run_status text not null default 'started',
    started_at_utc timestamptz not null default now(),
    completed_at_utc timestamptz,
    requested_by text,
    notes text,
    constraint ck_ingest_run_status
        check (run_status in ('started', 'succeeded', 'failed', 'partial', 'cancelled'))
);

create table if not exists rfr_raw.source_payload (
    raw_payload_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    ingest_run_key bigint references rfr_raw.ingest_run(ingest_run_key),
    source_object_type text not null,
    source_object_id text not null,
    source_revision_id text,
    source_updated_at_utc timestamptz,
    source_url text,
    payload_json jsonb not null,
    payload_hash text not null,
    ingested_at_utc timestamptz not null default now(),
    constraint uq_source_payload unique (
        source_system_key,
        source_instance_key,
        source_object_type,
        source_object_id,
        source_revision_id,
        payload_hash
    ),
    constraint ck_source_payload_object_type_not_blank
        check (btrim(source_object_type) <> ''),
    constraint ck_source_payload_object_id_not_blank
        check (btrim(source_object_id) <> '')
);

create table if not exists rfr_raw.source_work_item_field_value (
    source_work_item_field_value_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    raw_payload_key bigint references rfr_raw.source_payload(raw_payload_key),
    ingest_run_key bigint references rfr_raw.ingest_run(ingest_run_key),
    source_object_type text not null,
    source_work_item_id text not null,
    source_revision_id text,
    source_change_id text,
    source_field_path text not null,
    source_field_name text,
    source_field_type text,
    value_text text,
    value_number numeric,
    value_datetime timestamptz,
    value_boolean boolean,
    value_json jsonb,
    changed_at_utc timestamptz,
    changed_by_source_user_id text,
    ingested_at_utc timestamptz not null default now(),
    constraint uq_source_work_item_field_value unique (
        source_system_key,
        source_instance_key,
        source_object_type,
        source_work_item_id,
        source_revision_id,
        source_change_id,
        source_field_path
    ),
    constraint ck_source_work_item_field_path_not_blank
        check (btrim(source_field_path) <> ''),
    constraint ck_source_work_item_id_not_blank
        check (btrim(source_work_item_id) <> '')
);

create table if not exists rfr_map.source_field_mapping (
    source_field_mapping_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    source_object_type text not null,
    source_field_path text not null,
    source_field_name text,
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    transform_rule_code text,
    is_required boolean not null default false,
    is_active boolean not null default true,
    effective_from_utc timestamptz not null default '-infinity',
    effective_to_utc timestamptz not null default 'infinity',
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint ck_source_field_mapping_effective_window
        check (effective_from_utc < effective_to_utc),
    constraint ck_source_field_mapping_field_path_not_blank
        check (btrim(source_field_path) <> '')
);

create unique index if not exists uq_source_field_mapping_global
    on rfr_map.source_field_mapping (
        source_system_key,
        source_object_type,
        source_field_path,
        canonical_field_key,
        effective_from_utc
    )
    where source_instance_key is null;

create unique index if not exists uq_source_field_mapping_instance
    on rfr_map.source_field_mapping (
        source_system_key,
        source_instance_key,
        source_object_type,
        source_field_path,
        canonical_field_key,
        effective_from_utc
    )
    where source_instance_key is not null;

create table if not exists rfr_map.canonical_field_target (
    canonical_field_target_key bigserial primary key,
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    target_role text not null,
    target_schema_name text not null,
    target_table_name text not null,
    target_column_name text not null,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_canonical_field_target unique (
        canonical_field_key,
        target_role,
        target_schema_name,
        target_table_name,
        target_column_name
    ),
    constraint ck_canonical_field_target_role
        check (target_role in ('current', 'history', 'field_history', 'daily_snapshot'))
);

create table if not exists rfr_core.fact_work_item_current (
    work_item_key bigserial primary key,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    source_work_item_id text not null,
    source_work_item_key text,
    source_revision_id text,
    project_key bigint references rfr_core.dim_project(project_key),
    team_key bigint references rfr_core.dim_team(team_key),
    work_item_type_key bigint references rfr_core.dim_work_item_type(work_item_type_key),
    state_key bigint references rfr_core.dim_state(state_key),
    assigned_to_user_key bigint references rfr_core.dim_user(user_key),
    created_by_user_key bigint references rfr_core.dim_user(user_key),
    changed_by_user_key bigint references rfr_core.dim_user(user_key),
    iteration_key bigint references rfr_core.dim_iteration(iteration_key),
    area_key bigint references rfr_core.dim_area(area_key),
    title text,
    description text,
    priority numeric,
    story_points numeric,
    original_estimate_hours numeric,
    remaining_work_hours numeric,
    completed_work_hours numeric,
    created_at_utc timestamptz,
    changed_at_utc timestamptz,
    closed_at_utc timestamptz,
    source_url text,
    is_deleted boolean not null default false,
    last_ingested_at_utc timestamptz not null default now(),
    row_hash text,
    constraint uq_fact_work_item_current unique (
        source_system_key,
        source_instance_key,
        source_work_item_id
    ),
    constraint ck_fact_work_item_current_source_id_not_blank
        check (btrim(source_work_item_id) <> '')
);

create table if not exists rfr_core.fact_work_item_history (
    work_item_history_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    source_work_item_id text not null,
    source_revision_id text not null,
    source_change_id text,
    valid_from_utc timestamptz not null,
    valid_to_utc timestamptz,
    is_current_version boolean not null default false,
    project_key bigint references rfr_core.dim_project(project_key),
    team_key bigint references rfr_core.dim_team(team_key),
    work_item_type_key bigint references rfr_core.dim_work_item_type(work_item_type_key),
    state_key bigint references rfr_core.dim_state(state_key),
    assigned_to_user_key bigint references rfr_core.dim_user(user_key),
    changed_by_user_key bigint references rfr_core.dim_user(user_key),
    iteration_key bigint references rfr_core.dim_iteration(iteration_key),
    area_key bigint references rfr_core.dim_area(area_key),
    title text,
    priority numeric,
    story_points numeric,
    original_estimate_hours numeric,
    remaining_work_hours numeric,
    completed_work_hours numeric,
    changed_at_utc timestamptz,
    ingested_at_utc timestamptz not null default now(),
    row_hash text,
    constraint uq_fact_work_item_history unique (work_item_key, source_revision_id),
    constraint ck_fact_work_item_history_valid_window
        check (valid_to_utc is null or valid_from_utc < valid_to_utc)
);

create unique index if not exists uq_fact_work_item_history_current
    on rfr_core.fact_work_item_history(work_item_key)
    where is_current_version;

create table if not exists rfr_core.fact_work_item_field_history (
    work_item_field_history_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    source_work_item_id text not null,
    source_revision_id text,
    source_change_id text,
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    source_field_mapping_key bigint references rfr_map.source_field_mapping(source_field_mapping_key),
    valid_from_utc timestamptz not null,
    valid_to_utc timestamptz,
    is_current_value boolean not null default false,
    value_text text,
    value_number numeric,
    value_datetime timestamptz,
    value_boolean boolean,
    value_json jsonb,
    value_user_key bigint references rfr_core.dim_user(user_key),
    value_state_key bigint references rfr_core.dim_state(state_key),
    value_project_key bigint references rfr_core.dim_project(project_key),
    value_team_key bigint references rfr_core.dim_team(team_key),
    value_iteration_key bigint references rfr_core.dim_iteration(iteration_key),
    value_area_key bigint references rfr_core.dim_area(area_key),
    value_work_item_type_key bigint references rfr_core.dim_work_item_type(work_item_type_key),
    changed_at_utc timestamptz,
    changed_by_user_key bigint references rfr_core.dim_user(user_key),
    ingested_at_utc timestamptz not null default now(),
    row_hash text,
    constraint uq_fact_work_item_field_history unique (
        work_item_key,
        canonical_field_key,
        valid_from_utc,
        source_revision_id
    ),
    constraint ck_fact_work_item_field_history_valid_window
        check (valid_to_utc is null or valid_from_utc < valid_to_utc)
);

create unique index if not exists uq_fact_work_item_field_history_current
    on rfr_core.fact_work_item_field_history(work_item_key, canonical_field_key)
    where is_current_value;

create table if not exists rfr_mart.fact_work_item_daily_snapshot (
    work_item_daily_snapshot_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    snapshot_date_key integer not null references rfr_core.dim_date(date_key),
    snapshot_date date not null,
    source_system_key bigint not null references rfr_core.dim_source_system(source_system_key),
    source_instance_key bigint references rfr_core.dim_source_instance(source_instance_key),
    project_key bigint references rfr_core.dim_project(project_key),
    team_key bigint references rfr_core.dim_team(team_key),
    work_item_type_key bigint references rfr_core.dim_work_item_type(work_item_type_key),
    state_key bigint references rfr_core.dim_state(state_key),
    assigned_to_user_key bigint references rfr_core.dim_user(user_key),
    iteration_key bigint references rfr_core.dim_iteration(iteration_key),
    area_key bigint references rfr_core.dim_area(area_key),
    priority numeric,
    story_points numeric,
    original_estimate_hours numeric,
    remaining_work_hours numeric,
    completed_work_hours numeric,
    age_days integer,
    days_in_state integer,
    is_open boolean,
    is_closed boolean,
    generated_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_daily_snapshot unique (work_item_key, snapshot_date_key)
);

create index if not exists ix_source_payload_lookup
    on rfr_raw.source_payload(source_system_key, source_instance_key, source_object_type, source_object_id);

create index if not exists ix_source_payload_json_gin
    on rfr_raw.source_payload using gin (payload_json);

create index if not exists ix_source_work_item_field_lookup
    on rfr_raw.source_work_item_field_value(
        source_system_key,
        source_instance_key,
        source_work_item_id,
        source_revision_id
    );

create index if not exists ix_source_work_item_field_path
    on rfr_raw.source_work_item_field_value(source_field_path);

create index if not exists ix_source_field_mapping_lookup
    on rfr_map.source_field_mapping(
        source_system_key,
        source_instance_key,
        source_object_type,
        source_field_path
    )
    where is_active;

create index if not exists ix_fact_work_item_current_state
    on rfr_core.fact_work_item_current(project_key, state_key, assigned_to_user_key);

create index if not exists ix_fact_work_item_history_window
    on rfr_core.fact_work_item_history(work_item_key, valid_from_utc, valid_to_utc);

create index if not exists ix_fact_work_item_history_state
    on rfr_core.fact_work_item_history(state_key, valid_from_utc, valid_to_utc);

create index if not exists ix_fact_work_item_field_history_window
    on rfr_core.fact_work_item_field_history(
        work_item_key,
        canonical_field_key,
        valid_from_utc,
        valid_to_utc
    );

create index if not exists ix_fact_work_item_daily_snapshot_date
    on rfr_mart.fact_work_item_daily_snapshot(snapshot_date_key, project_key, state_key);

insert into rfr_core.dim_source_system (source_system_code, source_system_name)
values
    ('ado', 'Azure DevOps'),
    ('jira', 'Jira')
on conflict (source_system_code) do update
set
    source_system_name = excluded.source_system_name,
    updated_at_utc = now();

insert into rfr_core.dim_canonical_field (
    canonical_entity,
    canonical_field_name,
    canonical_field_code,
    canonical_value_type,
    is_core_field,
    is_historized,
    is_snapshot_field,
    description
)
values
    ('WorkItem', 'Source Work Item Id', 'source_work_item_id', 'text', true, false, false, 'Stable identifier assigned by the source system.'),
    ('WorkItem', 'Source Revision Id', 'source_revision_id', 'text', true, true, false, 'Revision or change identifier assigned by the source system.'),
    ('WorkItem', 'Title', 'title', 'text', true, true, false, 'Work item title or summary.'),
    ('WorkItem', 'Description', 'description', 'text', true, true, false, 'Work item description or body.'),
    ('WorkItem', 'Work Item Type', 'work_item_type', 'work_item_type', true, true, true, 'Canonical work item type.'),
    ('WorkItem', 'State', 'state', 'state', true, true, true, 'Workflow state or status.'),
    ('WorkItem', 'Assigned To User', 'assigned_to_user', 'user', true, true, true, 'User currently assigned to the work item.'),
    ('WorkItem', 'Created By User', 'created_by_user', 'user', true, true, false, 'User who created the work item.'),
    ('WorkItem', 'Changed By User', 'changed_by_user', 'user', true, true, false, 'User who made the most recent source change.'),
    ('WorkItem', 'Project', 'project', 'project', true, true, true, 'Project that owns the work item.'),
    ('WorkItem', 'Team', 'team', 'team', true, true, true, 'Team associated with the work item.'),
    ('WorkItem', 'Iteration', 'iteration', 'iteration', true, true, true, 'Iteration, sprint, or fix version associated with the work item.'),
    ('WorkItem', 'Area', 'area', 'area', true, true, true, 'Area, component, or functional grouping associated with the work item.'),
    ('WorkItem', 'Priority', 'priority', 'number', true, true, true, 'Priority value after source-specific normalization.'),
    ('WorkItem', 'Story Points', 'story_points', 'number', true, true, true, 'Relative size estimate such as story points.'),
    ('WorkItem', 'Original Estimate Hours', 'original_estimate_hours', 'number', true, true, true, 'Original estimate normalized to hours.'),
    ('WorkItem', 'Remaining Work Hours', 'remaining_work_hours', 'number', true, true, true, 'Remaining work normalized to hours.'),
    ('WorkItem', 'Completed Work Hours', 'completed_work_hours', 'number', true, true, true, 'Completed work normalized to hours.'),
    ('WorkItem', 'Created At', 'created_at_utc', 'datetime', true, true, false, 'Source creation timestamp in UTC.'),
    ('WorkItem', 'Changed At', 'changed_at_utc', 'datetime', true, true, false, 'Source changed timestamp in UTC.'),
    ('WorkItem', 'Closed At', 'closed_at_utc', 'datetime', true, true, true, 'Source closed/resolved timestamp in UTC.'),
    ('WorkItem', 'Tags', 'tags', 'json', true, true, false, 'Source tags, labels, or keywords.')
on conflict (canonical_entity, canonical_field_code) do update
set
    canonical_field_name = excluded.canonical_field_name,
    canonical_value_type = excluded.canonical_value_type,
    is_core_field = excluded.is_core_field,
    is_historized = excluded.is_historized,
    is_snapshot_field = excluded.is_snapshot_field,
    description = excluded.description,
    updated_at_utc = now();

insert into rfr_map.canonical_field_target (
    canonical_field_key,
    target_role,
    target_schema_name,
    target_table_name,
    target_column_name
)
select cf.canonical_field_key, v.target_role, v.target_schema_name, v.target_table_name, v.target_column_name
from (
    values
        ('source_work_item_id', 'current', 'rfr_core', 'fact_work_item_current', 'source_work_item_id'),
        ('source_work_item_id', 'history', 'rfr_core', 'fact_work_item_history', 'source_work_item_id'),
        ('source_revision_id', 'current', 'rfr_core', 'fact_work_item_current', 'source_revision_id'),
        ('source_revision_id', 'history', 'rfr_core', 'fact_work_item_history', 'source_revision_id'),
        ('title', 'current', 'rfr_core', 'fact_work_item_current', 'title'),
        ('title', 'history', 'rfr_core', 'fact_work_item_history', 'title'),
        ('description', 'current', 'rfr_core', 'fact_work_item_current', 'description'),
        ('work_item_type', 'current', 'rfr_core', 'fact_work_item_current', 'work_item_type_key'),
        ('work_item_type', 'history', 'rfr_core', 'fact_work_item_history', 'work_item_type_key'),
        ('work_item_type', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'work_item_type_key'),
        ('state', 'current', 'rfr_core', 'fact_work_item_current', 'state_key'),
        ('state', 'history', 'rfr_core', 'fact_work_item_history', 'state_key'),
        ('state', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'state_key'),
        ('assigned_to_user', 'current', 'rfr_core', 'fact_work_item_current', 'assigned_to_user_key'),
        ('assigned_to_user', 'history', 'rfr_core', 'fact_work_item_history', 'assigned_to_user_key'),
        ('assigned_to_user', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'assigned_to_user_key'),
        ('created_by_user', 'current', 'rfr_core', 'fact_work_item_current', 'created_by_user_key'),
        ('changed_by_user', 'current', 'rfr_core', 'fact_work_item_current', 'changed_by_user_key'),
        ('changed_by_user', 'history', 'rfr_core', 'fact_work_item_history', 'changed_by_user_key'),
        ('project', 'current', 'rfr_core', 'fact_work_item_current', 'project_key'),
        ('project', 'history', 'rfr_core', 'fact_work_item_history', 'project_key'),
        ('project', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'project_key'),
        ('team', 'current', 'rfr_core', 'fact_work_item_current', 'team_key'),
        ('team', 'history', 'rfr_core', 'fact_work_item_history', 'team_key'),
        ('team', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'team_key'),
        ('iteration', 'current', 'rfr_core', 'fact_work_item_current', 'iteration_key'),
        ('iteration', 'history', 'rfr_core', 'fact_work_item_history', 'iteration_key'),
        ('iteration', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'iteration_key'),
        ('area', 'current', 'rfr_core', 'fact_work_item_current', 'area_key'),
        ('area', 'history', 'rfr_core', 'fact_work_item_history', 'area_key'),
        ('area', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'area_key'),
        ('priority', 'current', 'rfr_core', 'fact_work_item_current', 'priority'),
        ('priority', 'history', 'rfr_core', 'fact_work_item_history', 'priority'),
        ('priority', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'priority'),
        ('story_points', 'current', 'rfr_core', 'fact_work_item_current', 'story_points'),
        ('story_points', 'history', 'rfr_core', 'fact_work_item_history', 'story_points'),
        ('story_points', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'story_points'),
        ('original_estimate_hours', 'current', 'rfr_core', 'fact_work_item_current', 'original_estimate_hours'),
        ('original_estimate_hours', 'history', 'rfr_core', 'fact_work_item_history', 'original_estimate_hours'),
        ('original_estimate_hours', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'original_estimate_hours'),
        ('remaining_work_hours', 'current', 'rfr_core', 'fact_work_item_current', 'remaining_work_hours'),
        ('remaining_work_hours', 'history', 'rfr_core', 'fact_work_item_history', 'remaining_work_hours'),
        ('remaining_work_hours', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'remaining_work_hours'),
        ('completed_work_hours', 'current', 'rfr_core', 'fact_work_item_current', 'completed_work_hours'),
        ('completed_work_hours', 'history', 'rfr_core', 'fact_work_item_history', 'completed_work_hours'),
        ('completed_work_hours', 'daily_snapshot', 'rfr_mart', 'fact_work_item_daily_snapshot', 'completed_work_hours'),
        ('created_at_utc', 'current', 'rfr_core', 'fact_work_item_current', 'created_at_utc'),
        ('changed_at_utc', 'current', 'rfr_core', 'fact_work_item_current', 'changed_at_utc'),
        ('changed_at_utc', 'history', 'rfr_core', 'fact_work_item_history', 'changed_at_utc'),
        ('closed_at_utc', 'current', 'rfr_core', 'fact_work_item_current', 'closed_at_utc'),
        ('tags', 'field_history', 'rfr_core', 'fact_work_item_field_history', 'value_json')
) as v(canonical_field_code, target_role, target_schema_name, target_table_name, target_column_name)
join rfr_core.dim_canonical_field cf
    on cf.canonical_entity = 'WorkItem'
   and cf.canonical_field_code = v.canonical_field_code
on conflict (
    canonical_field_key,
    target_role,
    target_schema_name,
    target_table_name,
    target_column_name
) do update
set
    is_active = true,
    updated_at_utc = now();

insert into rfr_map.source_field_mapping (
    source_system_key,
    source_object_type,
    source_field_path,
    source_field_name,
    canonical_field_key,
    transform_rule_code,
    is_required
)
select ss.source_system_key, v.source_object_type, v.source_field_path, v.source_field_name,
       cf.canonical_field_key, v.transform_rule_code, v.is_required
from (
    values
        ('ado', 'WorkItemRevision', 'id', 'System.Id', 'source_work_item_id', 'cast_text', true),
        ('ado', 'WorkItemRevision', 'rev', 'System.Rev', 'source_revision_id', 'cast_text', true),
        ('ado', 'WorkItemRevision', 'fields.System.Title', 'System.Title', 'title', 'cast_text', false),
        ('ado', 'WorkItemRevision', 'fields.System.Description', 'System.Description', 'description', 'cast_text', false),
        ('ado', 'WorkItemRevision', 'fields.System.WorkItemType', 'System.WorkItemType', 'work_item_type', 'resolve_work_item_type', false),
        ('ado', 'WorkItemRevision', 'fields.System.State', 'System.State', 'state', 'resolve_state', false),
        ('ado', 'WorkItemRevision', 'fields.System.AssignedTo', 'System.AssignedTo', 'assigned_to_user', 'resolve_user', false),
        ('ado', 'WorkItemRevision', 'fields.System.CreatedBy', 'System.CreatedBy', 'created_by_user', 'resolve_user', false),
        ('ado', 'WorkItemRevision', 'fields.System.ChangedBy', 'System.ChangedBy', 'changed_by_user', 'resolve_user', false),
        ('ado', 'WorkItemRevision', 'fields.System.TeamProject', 'System.TeamProject', 'project', 'resolve_project', false),
        ('ado', 'WorkItemRevision', 'fields.System.IterationPath', 'System.IterationPath', 'iteration', 'resolve_iteration', false),
        ('ado', 'WorkItemRevision', 'fields.System.AreaPath', 'System.AreaPath', 'area', 'resolve_area', false),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Common.Priority', 'Microsoft.VSTS.Common.Priority', 'priority', 'cast_number', false),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Scheduling.StoryPoints', 'Microsoft.VSTS.Scheduling.StoryPoints', 'story_points', 'cast_number', false),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Scheduling.OriginalEstimate', 'Microsoft.VSTS.Scheduling.OriginalEstimate', 'original_estimate_hours', 'cast_number', false),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Scheduling.RemainingWork', 'Microsoft.VSTS.Scheduling.RemainingWork', 'remaining_work_hours', 'cast_number', false),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Scheduling.CompletedWork', 'Microsoft.VSTS.Scheduling.CompletedWork', 'completed_work_hours', 'cast_number', false),
        ('ado', 'WorkItemRevision', 'fields.System.CreatedDate', 'System.CreatedDate', 'created_at_utc', 'cast_datetime', false),
        ('ado', 'WorkItemRevision', 'fields.System.ChangedDate', 'System.ChangedDate', 'changed_at_utc', 'cast_datetime', true),
        ('ado', 'WorkItemRevision', 'fields.Microsoft.VSTS.Common.ClosedDate', 'Microsoft.VSTS.Common.ClosedDate', 'closed_at_utc', 'cast_datetime', false),
        ('ado', 'WorkItemRevision', 'fields.System.Tags', 'System.Tags', 'tags', 'split_tags', false),
        ('jira', 'Issue', 'id', 'id', 'source_work_item_id', 'cast_text', true),
        ('jira', 'Issue', 'key', 'key', 'source_work_item_id', 'cast_text', true),
        ('jira', 'Issue', 'fields.summary', 'summary', 'title', 'cast_text', false),
        ('jira', 'Issue', 'fields.description', 'description', 'description', 'cast_text', false),
        ('jira', 'Issue', 'fields.issuetype.name', 'issuetype', 'work_item_type', 'resolve_work_item_type', false),
        ('jira', 'Issue', 'fields.status.name', 'status', 'state', 'resolve_state', false),
        ('jira', 'Issue', 'fields.assignee.accountId', 'assignee', 'assigned_to_user', 'resolve_user', false),
        ('jira', 'Issue', 'fields.creator.accountId', 'creator', 'created_by_user', 'resolve_user', false),
        ('jira', 'Issue', 'fields.reporter.accountId', 'reporter', 'changed_by_user', 'resolve_user', false),
        ('jira', 'Issue', 'fields.project.key', 'project', 'project', 'resolve_project', false),
        ('jira', 'Issue', 'fields.fixVersions', 'fixVersions', 'iteration', 'resolve_iteration', false),
        ('jira', 'Issue', 'fields.components', 'components', 'area', 'resolve_area', false),
        ('jira', 'Issue', 'fields.priority.name', 'priority', 'priority', 'normalize_priority', false),
        ('jira', 'Issue', 'fields.customfield_10016', 'Story point estimate', 'story_points', 'cast_number', false),
        ('jira', 'Issue', 'fields.created', 'created', 'created_at_utc', 'cast_datetime', false),
        ('jira', 'Issue', 'fields.updated', 'updated', 'changed_at_utc', 'cast_datetime', true),
        ('jira', 'Issue', 'fields.resolutiondate', 'resolutiondate', 'closed_at_utc', 'cast_datetime', false),
        ('jira', 'Issue', 'fields.labels', 'labels', 'tags', 'copy_json', false)
) as v(source_system_code, source_object_type, source_field_path, source_field_name, canonical_field_code, transform_rule_code, is_required)
join rfr_core.dim_source_system ss
    on ss.source_system_code = v.source_system_code
join rfr_core.dim_canonical_field cf
    on cf.canonical_entity = 'WorkItem'
   and cf.canonical_field_code = v.canonical_field_code
where not exists (
    select 1
    from rfr_map.source_field_mapping existing
    where existing.source_system_key = ss.source_system_key
      and existing.source_instance_key is null
      and existing.source_object_type = v.source_object_type
      and existing.source_field_path = v.source_field_path
      and existing.canonical_field_key = cf.canonical_field_key
      and existing.effective_from_utc = '-infinity'::timestamptz
);

insert into rfr_core.dim_date (
    date_key,
    calendar_date,
    calendar_year,
    calendar_quarter,
    calendar_month,
    calendar_month_name,
    day_of_month,
    day_of_week,
    day_name,
    week_of_year,
    is_weekend
)
select
    to_char(d::date, 'YYYYMMDD')::integer as date_key,
    d::date as calendar_date,
    extract(year from d)::integer as calendar_year,
    extract(quarter from d)::integer as calendar_quarter,
    extract(month from d)::integer as calendar_month,
    to_char(d, 'Month') as calendar_month_name,
    extract(day from d)::integer as day_of_month,
    extract(isodow from d)::integer as day_of_week,
    to_char(d, 'Day') as day_name,
    extract(week from d)::integer as week_of_year,
    extract(isodow from d)::integer in (6, 7) as is_weekend
from generate_series(date '2020-01-01', date '2035-12-31', interval '1 day') as d
on conflict (date_key) do nothing;

commit;
