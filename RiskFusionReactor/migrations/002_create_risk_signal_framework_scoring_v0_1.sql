-- Risk Fusion Reactor risk scoring schema v0.1
-- Postgres-native DDL that extends the dimensional work item warehouse.

begin;

create schema if not exists rfr_score;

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
    ('WorkItem', 'Blocked Reason', 'blocked_reason', 'text', false, true, false, 'Textual reason a work item is blocked.'),
    ('WorkItem', 'Severity', 'severity', 'text', false, true, true, 'Bug or defect severity label.'),
    ('WorkItem', 'Dependency Status', 'dependency_status', 'text', false, true, true, 'Textual dependency state used by risk scoring.'),
    ('WorkItem', 'Target Date', 'target_date', 'datetime', false, true, true, 'Target, due, or expected completion date.'),
    ('WorkItem', 'Parent Work Item Id', 'parent_work_item_id', 'text', false, true, false, 'Source identifier of the parent epic, feature, or work item.')
on conflict (canonical_entity, canonical_field_code) do update
set
    canonical_field_name = excluded.canonical_field_name,
    canonical_value_type = excluded.canonical_value_type,
    is_core_field = excluded.is_core_field,
    is_historized = excluded.is_historized,
    is_snapshot_field = excluded.is_snapshot_field,
    description = excluded.description,
    updated_at_utc = now();

create table if not exists rfr_score.dim_risk_framework (
    risk_framework_key bigserial primary key,
    risk_framework_code text not null unique,
    risk_framework_name text not null,
    description text,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint ck_dim_risk_framework_code_not_blank
        check (btrim(risk_framework_code) <> '')
);

create table if not exists rfr_score.dim_risk_model_version (
    risk_model_version_key bigserial primary key,
    risk_framework_key bigint not null references rfr_score.dim_risk_framework(risk_framework_key),
    model_version_code text not null,
    model_version_name text not null,
    score_min numeric(18,4) not null default 0,
    score_max numeric(18,4) not null default 100,
    aggregation_method text not null default 'weighted_sum',
    is_active boolean not null default true,
    effective_from_utc timestamptz not null default now(),
    effective_to_utc timestamptz,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_dim_risk_model_version unique (risk_framework_key, model_version_code),
    constraint ck_dim_risk_model_version_window
        check (effective_to_utc is null or effective_from_utc < effective_to_utc),
    constraint ck_dim_risk_model_version_aggregation
        check (aggregation_method in ('weighted_sum', 'weighted_average', 'max', 'custom'))
);

create table if not exists rfr_score.risk_attribute_config (
    risk_attribute_config_key bigserial primary key,
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    applies_to_canonical_work_item_type text,
    weight numeric(18,8) not null default 1,
    scoring_strategy text not null,
    default_score numeric(18,4),
    missing_value_score numeric(18,4),
    invert_score boolean not null default false,
    is_active boolean not null default true,
    config_json jsonb,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint uq_risk_attribute_config unique (
        risk_model_version_key,
        canonical_field_key,
        applies_to_canonical_work_item_type
    ),
    constraint ck_risk_attribute_config_strategy
        check (scoring_strategy in (
            'numeric_range',
            'text_mapping',
            'text_pattern',
            'boolean_mapping',
            'date_age',
            'date_proximity',
            'json_rule',
            'custom'
        )),
    constraint ck_risk_attribute_config_weight_non_negative
        check (weight >= 0)
);

create table if not exists rfr_score.risk_numeric_value_rule (
    risk_numeric_value_rule_key bigserial primary key,
    risk_attribute_config_key bigint not null references rfr_score.risk_attribute_config(risk_attribute_config_key),
    rule_name text not null,
    min_value numeric,
    max_value numeric,
    min_inclusive boolean not null default true,
    max_inclusive boolean not null default false,
    risk_value numeric(18,4) not null,
    rule_priority integer not null default 100,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint ck_risk_numeric_value_rule_window
        check (min_value is null or max_value is null or min_value < max_value)
);

create table if not exists rfr_score.risk_text_value_rule (
    risk_text_value_rule_key bigserial primary key,
    risk_attribute_config_key bigint not null references rfr_score.risk_attribute_config(risk_attribute_config_key),
    rule_name text not null,
    match_type text not null,
    match_value text not null,
    normalized_match_value text,
    is_case_sensitive boolean not null default false,
    risk_value numeric(18,4) not null,
    rule_priority integer not null default 100,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now(),
    constraint ck_risk_text_value_rule_match_type
        check (match_type in ('exact', 'contains', 'starts_with', 'ends_with', 'regex', 'in_list')),
    constraint ck_risk_text_value_rule_match_value_not_blank
        check (btrim(match_value) <> '')
);

create table if not exists rfr_score.risk_boolean_value_rule (
    risk_boolean_value_rule_key bigserial primary key,
    risk_attribute_config_key bigint not null references rfr_score.risk_attribute_config(risk_attribute_config_key),
    rule_name text not null,
    match_value boolean not null,
    risk_value numeric(18,4) not null,
    rule_priority integer not null default 100,
    is_active boolean not null default true,
    created_at_utc timestamptz not null default now(),
    updated_at_utc timestamptz not null default now()
);

create table if not exists rfr_score.risk_score_run (
    risk_score_run_key bigserial primary key,
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    run_status text not null default 'started',
    scored_from_utc timestamptz,
    scored_to_utc timestamptz,
    started_at_utc timestamptz not null default now(),
    completed_at_utc timestamptz,
    triggered_by text,
    notes text,
    constraint ck_risk_score_run_status
        check (run_status in ('started', 'succeeded', 'failed', 'partial', 'cancelled'))
);

create table if not exists rfr_score.fact_work_item_attribute_risk_current (
    work_item_attribute_risk_current_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    risk_attribute_config_key bigint not null references rfr_score.risk_attribute_config(risk_attribute_config_key),
    work_item_field_history_key bigint references rfr_core.fact_work_item_field_history(work_item_field_history_key),
    risk_score_run_key bigint references rfr_score.risk_score_run(risk_score_run_key),
    attribute_value_hash text,
    raw_risk_value numeric(18,4) not null,
    weight numeric(18,8) not null,
    weighted_risk_score numeric(18,4) not null,
    risk_reason text,
    matched_rule_type text,
    matched_rule_key bigint,
    scored_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_attribute_risk_current unique (
        work_item_key,
        canonical_field_key,
        risk_model_version_key
    )
);

create table if not exists rfr_score.fact_work_item_attribute_risk_history (
    work_item_attribute_risk_history_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    canonical_field_key bigint not null references rfr_core.dim_canonical_field(canonical_field_key),
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    risk_attribute_config_key bigint not null references rfr_score.risk_attribute_config(risk_attribute_config_key),
    work_item_field_history_key bigint references rfr_core.fact_work_item_field_history(work_item_field_history_key),
    risk_score_run_key bigint references rfr_score.risk_score_run(risk_score_run_key),
    source_revision_id text,
    valid_from_utc timestamptz not null,
    valid_to_utc timestamptz,
    is_current_score boolean not null default false,
    attribute_value_hash text,
    raw_risk_value numeric(18,4) not null,
    weight numeric(18,8) not null,
    weighted_risk_score numeric(18,4) not null,
    risk_reason text,
    matched_rule_type text,
    matched_rule_key bigint,
    scored_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_attribute_risk_history unique (
        work_item_key,
        canonical_field_key,
        risk_model_version_key,
        valid_from_utc,
        source_revision_id
    ),
    constraint ck_fact_work_item_attribute_risk_history_window
        check (valid_to_utc is null or valid_from_utc < valid_to_utc)
);

create unique index if not exists uq_fact_work_item_attribute_risk_history_current
    on rfr_score.fact_work_item_attribute_risk_history(
        work_item_key,
        canonical_field_key,
        risk_model_version_key
    )
    where is_current_score;

create table if not exists rfr_score.fact_work_item_risk_current (
    work_item_risk_current_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    risk_score_run_key bigint references rfr_score.risk_score_run(risk_score_run_key),
    total_raw_risk_value numeric(18,4),
    total_weight numeric(18,8),
    total_weighted_risk_score numeric(18,4) not null,
    normalized_risk_score numeric(18,4),
    risk_band text,
    scored_attribute_count integer not null default 0,
    scoring_details_json jsonb,
    scored_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_risk_current unique (work_item_key, risk_model_version_key)
);

create table if not exists rfr_score.fact_work_item_risk_history (
    work_item_risk_history_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
    risk_score_run_key bigint references rfr_score.risk_score_run(risk_score_run_key),
    source_revision_id text,
    valid_from_utc timestamptz not null,
    valid_to_utc timestamptz,
    is_current_score boolean not null default false,
    total_raw_risk_value numeric(18,4),
    total_weight numeric(18,8),
    total_weighted_risk_score numeric(18,4) not null,
    normalized_risk_score numeric(18,4),
    risk_band text,
    scored_attribute_count integer not null default 0,
    scoring_details_json jsonb,
    scored_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_risk_history unique (
        work_item_key,
        risk_model_version_key,
        valid_from_utc,
        source_revision_id
    ),
    constraint ck_fact_work_item_risk_history_window
        check (valid_to_utc is null or valid_from_utc < valid_to_utc)
);

create unique index if not exists uq_fact_work_item_risk_history_current
    on rfr_score.fact_work_item_risk_history(work_item_key, risk_model_version_key)
    where is_current_score;

create table if not exists rfr_mart.fact_work_item_risk_daily_snapshot (
    work_item_risk_daily_snapshot_key bigserial primary key,
    work_item_key bigint not null references rfr_core.fact_work_item_current(work_item_key),
    risk_model_version_key bigint not null references rfr_score.dim_risk_model_version(risk_model_version_key),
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
    age_days integer,
    days_in_state integer,
    is_open boolean,
    is_closed boolean,
    total_weighted_risk_score numeric(18,4),
    normalized_risk_score numeric(18,4),
    risk_band text,
    generated_at_utc timestamptz not null default now(),
    constraint uq_fact_work_item_risk_daily_snapshot unique (
        work_item_key,
        risk_model_version_key,
        snapshot_date_key
    )
);

create index if not exists ix_risk_attribute_config_lookup
    on rfr_score.risk_attribute_config(
        risk_model_version_key,
        canonical_field_key,
        applies_to_canonical_work_item_type
    )
    where is_active;

create index if not exists ix_risk_numeric_value_rule_lookup
    on rfr_score.risk_numeric_value_rule(
        risk_attribute_config_key,
        rule_priority,
        min_value,
        max_value
    )
    where is_active;

create index if not exists ix_risk_text_value_rule_lookup
    on rfr_score.risk_text_value_rule(
        risk_attribute_config_key,
        match_type,
        normalized_match_value,
        rule_priority
    )
    where is_active;

create index if not exists ix_fact_work_item_attribute_risk_current_model
    on rfr_score.fact_work_item_attribute_risk_current(
        risk_model_version_key,
        canonical_field_key,
        weighted_risk_score
    );

create index if not exists ix_fact_work_item_attribute_risk_history_window
    on rfr_score.fact_work_item_attribute_risk_history(
        work_item_key,
        canonical_field_key,
        risk_model_version_key,
        valid_from_utc,
        valid_to_utc
    );

create index if not exists ix_fact_work_item_risk_current_model
    on rfr_score.fact_work_item_risk_current(
        risk_model_version_key,
        normalized_risk_score,
        risk_band
    );

create index if not exists ix_fact_work_item_risk_history_window
    on rfr_score.fact_work_item_risk_history(
        work_item_key,
        risk_model_version_key,
        valid_from_utc,
        valid_to_utc
    );

create index if not exists ix_fact_work_item_risk_daily_snapshot_date
    on rfr_mart.fact_work_item_risk_daily_snapshot(
        snapshot_date_key,
        risk_model_version_key,
        project_key,
        risk_band
    );

insert into rfr_score.dim_risk_framework (
    risk_framework_code,
    risk_framework_name,
    description
)
values (
    'default_rsf',
    'Default Risk Signal Framework',
    'Baseline framework for scoring agile work item risk from canonical attributes.'
)
on conflict (risk_framework_code) do update
set
    risk_framework_name = excluded.risk_framework_name,
    description = excluded.description,
    is_active = true,
    updated_at_utc = now();

insert into rfr_score.dim_risk_model_version (
    risk_framework_key,
    model_version_code,
    model_version_name,
    score_min,
    score_max,
    aggregation_method
)
select
    risk_framework_key,
    'v0.1',
    'Initial configurable weighted risk model',
    0,
    100,
    'weighted_sum'
from rfr_score.dim_risk_framework
where risk_framework_code = 'default_rsf'
on conflict (risk_framework_key, model_version_code) do update
set
    model_version_name = excluded.model_version_name,
    score_min = excluded.score_min,
    score_max = excluded.score_max,
    aggregation_method = excluded.aggregation_method,
    is_active = true,
    updated_at_utc = now();

commit;
