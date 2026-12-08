-- =====================================================================
-- Makan Mana? - Seed 003: photos for spots that had none
-- Run with:  php database/migrate.php --seed
--   (or paste into Supabase -> SQL Editor -> Run)
--
-- Re-uses the openly licensed Wikimedia Commons photos already in
-- uploads/seed/ (credits: docs/photo-credits.md). They are GENERIC photos
-- of a typical item, not of the actual shop:
--   OLDTOWN White Coffee -> kaya toast with coffee
--   ZUS Coffee           -> iced latte
--   Secret Recipe        -> slice of chocolate cake
-- Spots still without a photo show a food emoji (spot_emoji() in
-- includes/helpers.php) instead of a plain letter.
-- Only fills EMPTY photos, so a photo an admin uploaded is never replaced.
-- =====================================================================

UPDATE food_spots SET photo_path = 'uploads/seed/kaya-toast.jpg'
WHERE name = 'OLDTOWN White Coffee Segamat' AND photo_path IS NULL;

UPDATE food_spots SET photo_path = 'uploads/seed/iced-latte.jpg'
WHERE name = 'ZUS Coffee Segamat' AND photo_path IS NULL;

UPDATE food_spots SET photo_path = 'uploads/seed/chocolate-cake.jpg'
WHERE name = 'Secret Recipe Segamat' AND photo_path IS NULL;
