-- =====================================================================
-- Makan Mana? - Seed 002: REAL food spots in Segamat district, Johor
-- Run with:  php database/migrate.php --seed   (runs once per database)
--
-- Sources (see docs/data-sources.md for one row per spot):
--   * Names + coordinates: OpenStreetMap contributors (ODbL), via the
--     Overpass API, filtered to the Segamat district boundary
--     (OSM relation 12306079). Addresses: OSM tags / Nominatim.
--   * Halal: JAKIM directory (halal.gov.my) for chain operators; otherwise
--     only where a public source clearly says so.
--   * Photos: openly licensed Wikimedia Commons images in uploads/seed/
--     (credits: docs/photo-credits.md). Most are GENERIC dish photos.
--
-- Rules followed:
--   * Unknown halal status is stored as 'unknown' (allowed by migration
--     003, shown as "Halal: unverified"). Halal-only filters and the Halal /
--     No pork needs exclude it, so it is never treated as halal.
--   * No invented prices or hours: price_range is an estimate (VERIFY),
--     opening hours only where published, and no signature dishes were
--     added because no published dish prices were found.
--
-- Idempotent: spots are matched by name (case-insensitive), so running
-- this file again updates the same rows instead of adding duplicates.
-- Existing rows are never deleted (sessions, swipes and reviews use them).
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. New spots (staging table, then update-or-insert by name)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS seed_segamat_spots;
CREATE TEMP TABLE seed_segamat_spots (
    name          VARCHAR(100) NOT NULL,
    cuisine_id    SMALLINT     NOT NULL,
    price_range   SMALLINT     NOT NULL,
    halal_status  VARCHAR(20)  NOT NULL,
    address       VARCHAR(200) NOT NULL,
    latitude      NUMERIC(9,6) NOT NULL,
    longitude     NUMERIC(9,6) NOT NULL,
    photo_path    VARCHAR(255),
    description   VARCHAR(300)
);

-- cuisine ids: 1 Malay, 2 Chinese, 3 Indian/Mamak, 5 Fast Food, 8 Thai, 9 Cafe, 10 Dessert & Drinks
-- price_range (ESTIMATE, VERIFY): 1 = under RM10, 2 = RM10-25, 3 = above RM25
INSERT INTO seed_segamat_spots (name, cuisine_id, price_range, halal_status, address, latitude, longitude, photo_path, description) VALUES
    -- Bukit Siput (near campus)
    ('Kopitiam (Jalan Kejuruteraan 4)', 9, 1, 'unknown', 'Jalan Kejuruteraan 4, Bukit Siput, 85020 Segamat, Johor', 2.491681, 102.863312, 'uploads/seed/kaya-toast.jpg', 'Kopitiam-style coffee shop at Jalan Kejuruteraan 4, Bukit Siput - one of the closest food spots to campus.'),  -- node/6344395064
    -- Bandar IOI Segamat, Bukit Siput (near campus)
    ('Juara TomYam', 8, 2, 'unknown', 'Jalan Putra, Bandar IOI Segamat, 85020 Segamat, Johor', 2.495105, 102.864017, 'uploads/seed/tom-yam.jpg', 'Tom yam restaurant on Jalan Putra, Bandar IOI Segamat.'),  -- node/489344922
    -- Tenang Stesen (near campus)
    ('Kantin Tenang Station', 3, 1, 'unknown', 'Jalan Susur Utama, Kampung Sawah Padi, 85000 Segamat, Johor', 2.465385, 102.957051, 'uploads/seed/banana-leaf-rice.jpg', 'Indian canteen beside the Tenang Station area (OSM cuisine: indian).'),  -- way/368231760
    ('Medan Selera Tenang Stesen', 1, 1, 'unknown', 'Jalan Susur Utama, Kampung Sawah Padi, 85000 Segamat, Johor', 2.464703, 102.958923, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court (medan selera) at Tenang Stesen, off Jalan Susur Utama.'),  -- way/368233686
    -- Taman Tenang (near campus)
    ('Kompleks Gerai Tama Tenang', 1, 1, 'unknown', 'Jalan Mutiara 1, Taman Tenang, 85000 Segamat, Johor', 2.457240, 102.976650, 'uploads/seed/nasi-lemak.jpg', 'Hawker stall complex on Jalan Mutiara 1, Taman Tenang.'),  -- way/368421994
    -- Segamat
    ('Medan Selera Kenawar', 1, 1, 'unknown', 'Jalan Genuang, Taman Pelangi, 85000 Segamat, Johor', 2.497861, 102.831053, 'uploads/seed/kenawar-food-court.jpg', 'Kenawar hawker food court on Jalan Genuang - many local stalls under one roof.'),  -- way/584337050
    ('Restoran Hassan', 1, 1, 'unknown', 'Jalan Genuang, Taman Pelangi, 85000 Segamat, Johor', 2.498309, 102.829911, 'uploads/seed/nasi-campur.jpg', 'Malaysian restaurant on Jalan Genuang (OSM cuisine: malaysian).'),  -- node/274840515
    ('Satay Madura', 1, 1, 'unknown', 'Jalan Genuang, Taman Pelangi, 85000 Segamat, Johor', 2.498261, 102.830015, 'uploads/seed/satay.jpg', 'Satay spot on Jalan Genuang (OSM cuisine: satay).'),  -- node/344491541
    ('Ho Chak Food Court', 2, 1, 'unknown', 'Jalan Dato Haji Mohd Noah, Taman Pelangi, 85000 Segamat, Johor', 2.501591, 102.827168, 'uploads/seed/char-kway-teow.jpg', 'Food court on Jalan Dato Haji Mohd Noah with several hawker stalls.'),  -- way/585782106
    ('Greenland Tea House', 9, 1, 'unknown', 'Jalan Dato Haji Mohd Noah, Taman Pelangi, 85000 Segamat, Johor', 2.501058, 102.826938, 'uploads/seed/kaya-toast.jpg', 'Tea house / coffee shop on Jalan Dato Haji Mohd Noah.'),  -- way/585782107
    ('Mom Kitchen', 1, 1, 'unknown', 'Jalan Pogoh, Taman Pelangi, 85000 Segamat, Johor', 2.499014, 102.825369, 'uploads/seed/nasi-campur.jpg', 'Malaysian home-style kitchen on Jalan Pogoh (OSM cuisine: malaysian).'),  -- node/4240811092
    ('Siang Hai Restaurant', 2, 2, 'unknown', 'Jalan Dato Haji Mohd Noah, Taman Pelangi, 85000 Segamat, Johor', 2.501471, 102.825812, 'uploads/seed/char-kway-teow.jpg', 'Chinese restaurant (祥海吉) on Jalan Dato Haji Mohd Noah.'),  -- way/585782120
    ('Restoran Koko Tree', 2, 2, 'unknown', 'Jalan Abdul Rahman Musa, Taman Pelangi, 85000 Segamat, Johor', 2.502547, 102.826635, 'uploads/seed/char-kway-teow.jpg', 'Chinese restaurant (可可树饭店) on Jalan Abdul Rahman Musa.'),  -- way/585782122
    ('Long Fong Restaurant', 2, 1, 'unknown', 'Jalan Dato'' Syed Abd. Kadir, Taman Segar, 85000 Segamat, Johor', 2.504147, 102.826234, 'uploads/seed/kaya-toast.jpg', 'Chinese tea room / coffee shop (龙凤茶餐室) on Jalan Dato'' Syed Abd. Kadir.'),  -- way/585782135
    ('Kampung Cafe', 2, 1, 'unknown', 'Jalan Dato'' Syed Abd. Kadir, Taman Mida, 85000 Segamat, Johor', 2.501394, 102.824574, 'uploads/seed/kaya-toast.jpg', 'Chinese coffee shop (新村咖啡馆) on Jalan Dato'' Syed Abd. Kadir.'),  -- way/1044377723
    ('Restoran Liong Hong', 2, 1, 'unknown', 'Jalan Dato'' Syed Abd. Kadir, Taman Mida, 85000 Segamat, Johor', 2.502164, 102.824674, 'uploads/seed/char-kway-teow.jpg', 'Restaurant on Jalan Dato'' Syed Abd. Kadir.'),  -- node/7265671932
    ('Restoran Tong Fook', 2, 2, 'unknown', '1183C Jalan Chabong, Kampung Paya Pulai, Taman Mida, 85000 Segamat, Johor', 2.499743, 102.823598, 'uploads/seed/char-kway-teow.jpg', 'Chinese banquet restaurant (同福宴宾楼) at 1183C Jalan Chabong, Kampung Paya Pulai.'),  -- way/581021863
    ('Asam Laksa Utara Segamat', 1, 1, 'muslim_friendly', '293E Jalan Salem, Taman Utama, 85000 Segamat, Johor', 2.504246, 102.824449, 'uploads/seed/asam-laksa.jpg', 'Northern-style asam laksa at 293E Jalan Salem. Tagged halal on OpenStreetMap (not JAKIM certified).'),  -- node/8380069668
    ('Kek Emas', 10, 1, 'unknown', 'Jalan Genuang, Taman Mida, 85000 Segamat, Johor', 2.502633, 102.821601, 'uploads/seed/chocolate-cake.jpg', 'Bakery and cake shop on Jalan Genuang (OSM cuisine: bakery).'),  -- node/274840498
    ('Bonda Seafood & Steamboat', 1, 2, 'unknown', 'Jalan Laksamana, Taman Utama, 85000 Segamat, Johor', 2.506850, 102.824201, NULL, 'Seafood and steamboat restaurant on Jalan Laksamana.'),  -- way/585802718
    ('Segamat Bakery', 10, 1, 'unknown', 'Jalan Susur Utama 2/1, Taman Utama, 85000 Segamat, Johor', 2.508188, 102.821061, 'uploads/seed/chocolate-cake.jpg', 'Bakery and cakes on Jalan Susur Utama 2/1 (OSM cuisine: cake).'),  -- node/304665277
    ('Restoran Lembah Beringin', 1, 1, 'unknown', 'Jalan Utama 2/3, Taman Utama, 85000 Segamat, Johor', 2.508739, 102.821391, 'uploads/seed/nasi-campur.jpg', 'Malaysian restaurant on Jalan Utama 2/3 (OSM cuisine: malaysian).'),  -- node/304665288
    ('Break Station Cafe', 9, 2, 'unknown', 'Jalan Utama 2/4, Taman Utama, 85000 Segamat, Johor', 2.510337, 102.822612, 'uploads/seed/iced-latte.jpg', 'Cafe on Jalan Utama 2/4, Taman Utama.'),  -- node/3890408895
    ('Segamat Bak Kut Teh', 2, 2, 'non_halal', 'Jalan Utama 2/4, Taman Utama, 85000 Segamat, Johor', 2.510561, 102.822770, 'uploads/seed/bak-kut-teh.jpg', 'Bak kut teh (herbal pork rib soup) shop on Jalan Utama 2/4.'),  -- node/3890425898
    ('Shi Wei Fu', 2, 2, 'unknown', 'Jalan Utama 2/4, Taman Utama, 85000 Segamat, Johor', 2.510881, 102.823444, 'uploads/seed/char-kway-teow.jpg', 'Restaurant on Jalan Utama 2/4, Taman Utama.'),  -- way/581194447
    ('Medan Selera Jalan Muar', 1, 1, 'unknown', 'Jalan Muar-Segamat, Kampung Lubok Batu, 85000 Segamat, Johor', 2.504642, 102.815423, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court on Jalan Muar-Segamat (OSM cuisine: malaysian).'),  -- node/390359419
    ('Restoran Zubaida', 1, 1, 'unknown', 'Jalan Awang, Kampung Kuari, 85000 Segamat, Johor', 2.509631, 102.815757, 'uploads/seed/nasi-campur.jpg', 'Malaysian restaurant on Jalan Awang (OSM cuisine: malaysian).'),  -- node/286944828
    ('Kedai Kopi Sin Thong Ah', 2, 1, 'unknown', 'Jalan Awang, 85000 Segamat, Johor', 2.508462, 102.815276, 'uploads/seed/kaya-toast.jpg', 'Traditional Chinese coffee shop (kedai kopi) on Jalan Awang.'),  -- node/6099310885
    -- FELDA Chemplak
    ('Medan Selera FELDA Chemplak', 1, 1, 'unknown', 'Jalan Bukit Kepong-Labis, 85300 FELDA Chemplak, Johor', 2.383682, 102.945284, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court in FELDA Chemplak on Jalan Bukit Kepong-Labis, with outdoor seating.'),  -- node/4877774793
    ('Mala Corner', 2, 2, 'unknown', 'Jalan Ubi, 85300 FELDA Chemplak, Johor', 2.380721, 102.944397, 'uploads/seed/mala-xiang-guo.jpg', 'Mala (Sichuan spicy) spot on Jalan Ubi, FELDA Chemplak.'),  -- node/12506886029
    -- Labis
    ('KFC Labis', 5, 2, 'halal_certified', 'Jalan Segamat, 85300 Labis, Johor', 2.397804, 103.018843, NULL, 'KFC fried chicken outlet on Jalan Segamat, Labis.'),  -- node/457007270
    ('Medan Selera Labis', 1, 1, 'unknown', 'Jalan Bayan Labis, 85300 Labis, Johor', 2.395865, 103.018669, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court on Jalan Bayan, Labis (OSM cuisine: malaysian).'),  -- node/605390377
    ('Labis Roti Kaya', 9, 1, 'unknown', '2 Jalan Ibrahim, 85300 Labis, Johor', 2.384289, 103.020853, 'uploads/seed/kaya-toast.jpg', 'Roti kaya (kaya bread) shop at No. 2 Jalan Ibrahim, Labis.'),  -- node/4329093592
    -- Batu Anam
    ('Medan Selera Batu Anam', 1, 1, 'unknown', 'Jalan Bypass, 85100 Batu Anam, Johor', 2.569677, 102.710515, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court on Jalan Bypass, Batu Anam.'),  -- way/796338265
    ('Kampung Paya Lang Rojak', 1, 1, 'unknown', 'Jalan Buluh Kasap, 85100 Batu Anam, Johor', 2.584717, 102.713283, 'uploads/seed/rojak.jpg', 'Rojak stall on Jalan Buloh Kasap near Kampung Paya Lang. OSM note: opens around 2-3 pm until evening.'),  -- node/615112629
    -- Chaah
    ('Medan Selera Chaah', 1, 1, 'unknown', 'Jalan Dato Onn, 85400 Chaah, Johor', 2.249848, 103.040504, 'uploads/seed/nasi-lemak.jpg', 'Hawker food court on Jalan Dato Onn, Chaah.'),  -- way/1150427125
    ('Schuan Long', 2, 2, 'unknown', 'Jalan Sultan, 85400 Chaah, Johor', 2.248787, 103.041415, 'uploads/seed/char-kway-teow.jpg', 'Chinese restaurant on Jalan Sultan, Chaah (OSM cuisine: chinese).'),  -- node/5084096218
    -- Bekok
    ('Lao You Wanton Mee (老友云吞面)', 2, 1, 'unknown', 'Jalan Lian Pang, 86500 Bekok, Johor', 2.299126, 103.129380, 'uploads/seed/wantan-mee.jpg', 'Wanton noodle shop (老友云吞面) on Jalan Lian Pang, Bekok.'),  -- node/6501875586
    ('Famous Wanton Noodle Bekok', 2, 1, 'unknown', 'Jalan Station, 86500 Bekok, Johor', 2.296654, 103.131217, 'uploads/seed/wantan-mee.jpg', 'Wanton noodle shop on Jalan Station, Bekok.'),  -- node/6501875587
    -- Gemas Baharu
    ('My Eight One Eight Restaurant', 2, 2, 'unknown', 'Jalan Zurah 1, Taman Gemas Baharu, 85100 Gemas Baharu, Johor', 2.587005, 102.637302, 'uploads/seed/char-kway-teow.jpg', 'Chinese restaurant on Jalan Zurah 1, Taman Gemas Baharu (OSM cuisine: chinese).'),  -- node/7425418258
    ('Restoran Sri Maruthi', 3, 1, 'unknown', 'Jalan Zurah 4, Taman Gemas Baharu, 85100 Gemas Baharu, Johor', 2.587294, 102.637591, 'uploads/seed/banana-leaf-rice.jpg', 'Indian restaurant on Jalan Zurah 4, Taman Gemas Baharu (OSM cuisine: indian).');  -- node/7425418260

-- Update spots that already exist (same name) ...
UPDATE food_spots f
SET    cuisine_id   = s.cuisine_id,
       price_range  = s.price_range,
       halal_status = s.halal_status,
       address      = s.address,
       latitude     = s.latitude,
       longitude    = s.longitude,
       photo_path   = COALESCE(f.photo_path, s.photo_path),   -- keep a photo an admin uploaded
       description  = s.description
FROM   seed_segamat_spots s
WHERE  LOWER(f.name) = LOWER(s.name);

-- ... and add the ones that are not there yet.
INSERT INTO food_spots (name, cuisine_id, price_range, halal_status, address, latitude, longitude, photo_path, description, created_by)
SELECT s.name, s.cuisine_id, s.price_range, s.halal_status, s.address, s.latitude, s.longitude, s.photo_path, s.description,
       (SELECT user_id FROM users WHERE role = 'admin' ORDER BY user_id LIMIT 1)
FROM   seed_segamat_spots s
WHERE  NOT EXISTS (SELECT 1 FROM food_spots f WHERE LOWER(f.name) = LOWER(s.name));

DROP TABLE seed_segamat_spots;


-- ---------------------------------------------------------------------
-- 2. Existing chain rows from seed 001 (ids 1-6): real position + address
--    from OpenStreetMap. Name, description, hours and dishes are kept.
--    Matched by id AND name, so an admin-renamed row is left alone.
-- ---------------------------------------------------------------------
UPDATE food_spots SET address = 'Jalan Sia Her Yam, Taman Mida, 85000 Segamat, Johor', latitude = 2.503400, longitude = 102.821737
WHERE spot_id = 1 AND name = 'McDonald''s Segamat';  -- node/256121672
UPDATE food_spots SET address = 'Jalan Yusuf Abdullah, Taman Mida, 85000 Segamat, Johor', latitude = 2.504008, longitude = 102.822770
WHERE spot_id = 2 AND name = 'KFC Segamat';  -- node/185637621
UPDATE food_spots SET address = 'Jalan Genuang, Taman Mida, 85000 Segamat, Johor', latitude = 2.503141, longitude = 102.821074
WHERE spot_id = 3 AND name = 'Pizza Hut Segamat';  -- node/304665417
UPDATE food_spots SET address = 'Jalan Susur Utama 2/1, Taman Utama, 85000 Segamat, Johor', latitude = 2.508517, longitude = 102.820328
WHERE spot_id = 4 AND name = 'Domino''s Pizza Segamat';  -- node/1679371734
UPDATE food_spots SET address = 'Jalan Salem, Taman Utama, 85000 Segamat, Johor', latitude = 2.504617, longitude = 102.823346
WHERE spot_id = 5 AND name = 'Marrybrown Segamat';  -- node/185637485
UPDATE food_spots SET address = 'Jalan Susur Utama 2/1, Taman Utama, 85000 Segamat, Johor', latitude = 2.508765, longitude = 102.819815
WHERE spot_id = 6 AND name = 'Secret Recipe Segamat';  -- node/1679371737


-- ---------------------------------------------------------------------
-- 3. Dietary tags (only where clearly known). 5 = No pork.
-- ---------------------------------------------------------------------
INSERT INTO food_spot_dietary (spot_id, dietary_id)
SELECT f.spot_id, t.dietary_id
FROM   (VALUES
    ('Asam Laksa Utara Segamat', 5),
    ('KFC Labis', 5)
       ) AS t(name, dietary_id)
JOIN   food_spots f ON LOWER(f.name) = LOWER(t.name)
ON CONFLICT (spot_id, dietary_id) DO NOTHING;


-- ---------------------------------------------------------------------
-- 4. Opening hours - ONLY where published (0 = Sunday ... 6 = Saturday).
-- ---------------------------------------------------------------------
INSERT INTO opening_hours (spot_id, day_of_week, open_time, close_time)
SELECT f.spot_id, d.day, h.open_time::time, h.close_time::time
FROM   (VALUES
    ('Asam Laksa Utara Segamat', 1, 6, '08:00', '18:00')  -- OSM opening_hours
       ) AS h(name, first_day, last_day, open_time, close_time)
JOIN   food_spots f ON LOWER(f.name) = LOWER(h.name)
CROSS JOIN generate_series(0, 6) AS d(day)
WHERE  d.day BETWEEN h.first_day AND h.last_day
ON CONFLICT (spot_id, day_of_week) DO UPDATE
SET    open_time = EXCLUDED.open_time, close_time = EXCLUDED.close_time;


-- ---------------------------------------------------------------------
-- 5. Hide the made-up demo spots from seed 001 (ids 13-40 were marked
--    "-- fictional"). Soft delete only: is_active = FALSE keeps every
--    session, swipe and review that points at them.
-- ---------------------------------------------------------------------
UPDATE food_spots SET is_active = FALSE
WHERE  is_active
AND    (spot_id, name) IN (VALUES
    (13, 'Warung Mak Teh Nasi Lemak'),
    (14, 'Restoran Nasi Kandar Bistari'),
    (15, 'Kedai Kopi Hock Seng'),
    (16, 'Segamat Hakka Mee House'),
    (17, 'Ayam Penyet Pak Ali'),
    (18, 'Ikan Bakar Tepi Sungai'),
    (19, 'Tomyam Kampung Corner'),
    (20, 'Roti Canai Sri Genuang'),
    (21, 'Yong Tau Foo Ah Lan'),
    (22, 'Lotus Vegetarian Restaurant'),
    (23, 'Seoul Bowl Korean Kitchen'),
    (24, 'Sakura Bento Express'),
    (25, 'Burger Bakar Abang Long'),
    (26, 'The Campus Grill'),
    (27, 'Mee Rebus Tok Wan'),
    (28, 'Char Kway Teow Lim'),
    (29, 'Bak Kut Teh Segamat Lama'),
    (30, 'Banana Leaf Rani'),
    (31, 'Dim Sum Wong'),
    (32, 'Ais Kacang Pak Mat'),
    (33, 'Kopi Kampus Cafe'),
    (34, 'Hotpot Garden Steamboat'),
    (35, 'Nasi Ayam Hainan Ah Keong'),
    (36, 'Thai Village Restoran'),
    (37, 'Western Station Segamat'),
    (38, 'Sate Warisan Haji Kamal'),
    (39, 'Lemang & Rendang Opah'),
    (40, 'Green Leaf Salad & Smoothie'));

-- Keep the identity counter past every id in use.
SELECT setval(pg_get_serial_sequence('food_spots', 'spot_id'), (SELECT MAX(spot_id) FROM food_spots));
