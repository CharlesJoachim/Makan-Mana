-- =====================================================================
-- Migration 003: allow halal_status = 'unknown' ("Halal: unverified").
--
-- Real food spots imported from public data often have no reliable halal
-- information yet. Storing them as 'non_halal' would show a wrong
-- "Non-halal" badge, so they get 'unknown' until someone checks them.
-- 'unknown' spots are NEVER treated as halal: Halal-only filters and the
-- Halal / No pork dietary needs only accept halal_certified and
-- muslim_friendly.
--
-- Idempotent: drops whatever CHECK constraint on halal_status exists and
-- adds the new one, so running it twice is safe.
-- =====================================================================

DO $$
DECLARE
    c record;
BEGIN
    FOR c IN
        SELECT con.conname
        FROM   pg_constraint con
        WHERE  con.conrelid = 'food_spots'::regclass
        AND    con.contype = 'c'
        AND    pg_get_constraintdef(con.oid) LIKE '%halal_status%'
    LOOP
        EXECUTE format('ALTER TABLE food_spots DROP CONSTRAINT %I', c.conname);
    END LOOP;
END $$;

ALTER TABLE food_spots
    ADD CONSTRAINT food_spots_halal_status_check
    CHECK (halal_status IN ('halal_certified', 'muslim_friendly', 'non_halal', 'unknown'));

COMMENT ON COLUMN food_spots.halal_status IS 'halal_certified (JAKIM), muslim_friendly (no pork/lard, not certified), non_halal, or unknown (not verified yet, shown as "Halal: unverified"). A member with the Halal need only sees halal_certified / muslim_friendly spots.';
