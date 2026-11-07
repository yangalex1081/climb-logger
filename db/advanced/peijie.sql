-- Owner: Peijie Ma (pm3688)
-- Run after the schema and seed files.
-- CHECK is one advanced command type. The team also needs a different type,
-- such as the ATTEMPT location trigger assigned in the project plan.

-- 1. A location is a gym or an outdoor crag.
ALTER TABLE LOCATION
ADD CONSTRAINT chk_location_type
CHECK (LocationType IN ('gym', 'outdoor crag'));

-- 2. A problem uses one of the three climbing styles.
ALTER TABLE PROBLEM
ADD CONSTRAINT chk_problem_style
CHECK (Style IN ('boulder', 'sport', 'trad'));

-- 3. A removed date cannot be earlier than a set date.
-- Outdoor problems may have no dates.
ALTER TABLE PROBLEM
ADD CONSTRAINT chk_problem_dates
CHECK (RemovedDate IS NULL OR SetDate IS NULL OR RemovedDate >= SetDate);
