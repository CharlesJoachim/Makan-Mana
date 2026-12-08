-- =====================================================================
-- Makan Mana? - Seed 004: mamak spots in Segamat town
-- Run with:  php database/migrate.php --seed   (runs once per database)
--
-- None of these restaurants is mapped on OpenStreetMap yet, so they were
-- not in seed 002. Sources (collected 9 Dec 2026, one per spot below):
--   * Names, streets, food: public listings (Wikivoyage Segamat, Facebook
--     page, Burpple, Foursquare). See docs/data-sources.md.
--   * Map pins: the street's position from OpenStreetMap / Nominatim, NOT
--     the shop's exact door. Each description says "approximate pin".
--     VERIFY on site and fix the pin in Admin > Food spots.
--   * Halal: none is on the JAKIM list, so stored as 'unknown' like every
--     other spot without a source (VERIFY: mamak restaurants are usually
--     Muslim-run; an admin can set 'muslim_friendly' after checking).
--   * Price: estimate ($ = under RM10), VERIFY. No dish prices published,
--     so no signature dishes; the known dishes are in the description.
--   * Photos: none (no freely licensed photo of these shops). The app
--     shows a roti emoji instead; nasi kandar uses the generic nasi campur photo.
--
-- Idempotent: matched by name (case-insensitive), never deletes rows.
-- =====================================================================

-- cuisine 3 = Indian / Mamak
INSERT INTO food_spots (name, cuisine_id, price_range, halal_status, address, latitude, longitude, photo_path, description, created_by)
SELECT s.name, 3, 1, 'unknown', s.address, s.latitude, s.longitude, s.photo_path, s.description,
       (SELECT user_id FROM users WHERE role = 'admin' ORDER BY user_id LIMIT 1)
FROM (VALUES
    ('Nasi Kandar Al Firdaus Segamat',
     '5 & 7, Jalan Kekwa, Kampung Abdullah, 85000 Segamat, Johor',
     2.503675, 102.827137, 'uploads/seed/nasi-campur.jpg',
     'Mamak open 24 hours: nasi kandar, roti canai, thosai, naan & tandoori, murtabak, mee goreng mamak, biryani. Approximate pin (Kampung Abdullah).'),
    ('Rohaya 24 Jam',
     'Jalan Aji, Kampung Gubah, 85000 Segamat, Johor',
     2.501150, 102.829581, NULL,
     'Mamak breakfast favourite on Jalan Aji: flaky roti canai, roti telur and teh tarik from early morning. Approximate pin (Jalan Aji).'),
    ('Restoran Haliza',
     'Jalan Aji, 85000 Segamat, Johor',
     2.501150, 102.829581, NULL,
     'Mamak restaurant on Jalan Aji: thosai, capati, murtabak and nasi briyani (mutton, chicken, beef). Approximate pin (Jalan Aji).'),
    ('Malabar Cafe',
     'Jalan Tan Siong Lian, Taman Segar, Kampung Abdullah, 85000 Segamat, Johor',
     2.505057, 102.825605, NULL,
     'Mamak cafe on Jalan Tan Siong Lian, known for roti canai and mee goreng mamak. Approximate pin (Jalan Tan Siong Lian).')
) AS s(name, address, latitude, longitude, photo_path, description)
WHERE NOT EXISTS (SELECT 1 FROM food_spots f WHERE LOWER(f.name) = LOWER(s.name));

-- Opening hours, only where a source publishes them (0 = Sunday ... 6 = Saturday).
--   Al Firdaus: "Always open" on its Facebook page -> 00:00-23:59 every day.
--   Rohaya 24 Jam: 06:00-23:30 on Burpple (VERIFY which days).
INSERT INTO opening_hours (spot_id, day_of_week, open_time, close_time)
SELECT f.spot_id, d.day, h.open_time::time, h.close_time::time
FROM (VALUES
    ('Nasi Kandar Al Firdaus Segamat', '00:00', '23:59'),
    ('Rohaya 24 Jam',                  '06:00', '23:30')
) AS h(name, open_time, close_time)
JOIN food_spots f ON LOWER(f.name) = LOWER(h.name)
CROSS JOIN generate_series(0, 6) AS d(day)
ON CONFLICT (spot_id, day_of_week) DO NOTHING;
