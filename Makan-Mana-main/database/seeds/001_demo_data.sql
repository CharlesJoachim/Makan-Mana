-- =====================================================================
-- Makan Mana? - DEMO / SEED DATA
-- Run with:  php database/migrate.php --seed
--
-- All demo accounts use the password:  password123
--   admin@makanmana.test   (admin)
--   jasper@makanmana.test, charles@makanmana.test, siaw@makanmana.test,
--   miguel@makanmana.test, aisyah@makanmana.test   (users)
--
-- FOOD SPOTS around TAR UMT Johor Branch, Segamat, Johor.
--   Lines marked  -- VERIFY     = REAL places (chains). Before the demo,
--                                 check the name, branch address, halal
--                                 status, price range and map position.
--   Lines marked  -- fictional  = realistic made-up places for testing.
--   ALL coordinates are approximate (around Segamat town, ~2.51 N 102.82 E).
--   Prices are typical RM prices and should also be checked for real places.
-- =====================================================================


-- ---------------------------------------------------------------------
-- Users (Module A). password_hash = password_hash('password123', PASSWORD_DEFAULT)
-- ---------------------------------------------------------------------
INSERT INTO users (user_id, full_name, email, password_hash, role, bio) VALUES
    (1, 'Admin Makan Mana', 'admin@makanmana.test',   '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'admin', 'Keeps the food spot list up to date.'),
    (2, 'Jasper',           'jasper@makanmana.test',  '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'user',  'Will eat anything with sambal.'),
    (3, 'Charles',          'charles@makanmana.test', '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'user',  'Team spin-the-wheel.'),
    (4, 'Siaw',             'siaw@makanmana.test',    '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'user',  'Swipe right on noodles.'),
    (5, 'Miguel',           'miguel@makanmana.test',  '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'user',  NULL),
    (6, 'Aisyah',           'aisyah@makanmana.test',  '$2y$10$//fh4UnUAXZRmQnFBUyXxeJx16a0L7JiVh0CS7BlSf.4wN.QhugW2', 'user',  'Halal food hunter.');

-- Dietary needs (1 halal, 2 vegetarian, 3 vegan, 4 no beef, 5 no pork, 6 nut allergy, 7 seafood allergy)
INSERT INTO user_dietary (user_id, dietary_id) VALUES
    (5, 4),            -- Miguel: No beef (as in the Figma lobby)
    (6, 1),            -- Aisyah: Halal
    (6, 6);            -- Aisyah: Nut allergy


-- ---------------------------------------------------------------------
-- Friend groups (Module A)
-- ---------------------------------------------------------------------
INSERT INTO friend_groups (group_id, group_name, invite_code, owner_id) VALUES
    (1, 'Weekend Lunch Gang',  'CNM225', 4),   -- the group from the Figma lobby screen
    (2, 'FOCS Study Buddies',  'TAR8JB', 2);

INSERT INTO group_members (group_id, user_id) VALUES
    (1, 4), (1, 2), (1, 3), (1, 5),            -- Siaw (owner), Jasper, Charles, Miguel
    (2, 2), (2, 6), (2, 3);                    -- Jasper (owner), Aisyah, Charles


-- ---------------------------------------------------------------------
-- Food spots (Module B)
-- cuisine ids: 1 Malay, 2 Chinese, 3 Indian/Mamak, 4 Western, 5 Fast Food,
--              6 Japanese, 7 Korean, 8 Thai, 9 Cafe, 10 Dessert & Drinks, 11 Vegetarian
-- price_range: 1 = under RM10, 2 = RM10-25, 3 = above RM25
-- ---------------------------------------------------------------------
INSERT INTO food_spots (spot_id, name, cuisine_id, price_range, halal_status, address, latitude, longitude, description, created_by) VALUES
    -- Real chains (VERIFY each one) ---------------------------------
    (1,  'McDonald''s Segamat',            5, 2, 'halal_certified', 'Jalan Genuang, 85000 Segamat, Johor',                2.507800, 102.823500, 'Burgers and fries, open late with drive-thru.', 1),  -- VERIFY
    (2,  'KFC Segamat',                    5, 2, 'halal_certified', 'Jalan Pemuda, 85000 Segamat, Johor',                 2.514200, 102.816900, 'Fried chicken buckets for the whole gang.', 1),      -- VERIFY
    (3,  'Pizza Hut Segamat',              5, 2, 'halal_certified', 'Jalan Genuang, 85000 Segamat, Johor',                2.509100, 102.821700, 'Pan pizzas, good for sharing.', 1),                  -- VERIFY
    (4,  'Domino''s Pizza Segamat',        5, 2, 'halal_certified', 'Jalan Sultan, 85000 Segamat, Johor',                 2.516300, 102.818400, 'Pizza delivery and takeaway.', 1),                    -- VERIFY
    (5,  'Marrybrown Segamat',             5, 1, 'halal_certified', 'Bandar Putra Segamat, 85000 Segamat, Johor',         2.497400, 102.834200, 'Malaysian fried chicken and nasi lemak burger.', 1), -- VERIFY
    (6,  'Secret Recipe Segamat',          9, 2, 'halal_certified', 'Jalan Genuang, 85000 Segamat, Johor',                2.508400, 102.822800, 'Cakes and fusion meals.', 1),                         -- VERIFY
    (7,  'OLDTOWN White Coffee Segamat',   9, 2, 'halal_certified', 'Jalan Pemuda, 85000 Segamat, Johor',                 2.513600, 102.817400, 'White coffee, kaya toast and local favourites.', 1), -- VERIFY
    (8,  'Tealive Segamat',               10, 1, 'halal_certified', 'Jalan Genuang, 85000 Segamat, Johor',                2.508900, 102.823100, 'Bubble tea, perfect after class.', 1),                -- VERIFY
    (9,  'Mixue Segamat',                 10, 1, 'halal_certified', 'Jalan Sultan, 85000 Segamat, Johor',                 2.515700, 102.817800, 'Cheap ice cream and fruit teas.', 1),                 -- VERIFY
    (10, 'Texas Chicken Segamat',          5, 2, 'halal_certified', 'Bandar Putra Segamat, 85000 Segamat, Johor',         2.498100, 102.833600, 'Fried chicken and honey butter biscuits.', 1),        -- VERIFY
    (11, 'Sushi King Segamat',             6, 2, 'halal_certified', 'Jalan Genuang, 85000 Segamat, Johor',                2.507500, 102.824100, 'Conveyor-belt sushi and bento.', 1),                  -- VERIFY (branch may not exist)
    (12, 'ZUS Coffee Segamat',             9, 2, 'halal_certified', 'Jalan Pemuda, 85000 Segamat, Johor',                 2.513000, 102.818100, 'Coffee and pastries for study sessions.', 1),         -- VERIFY (branch may not exist)

    -- Made-up local places (fictional) -------------------------------
    (13, 'Warung Mak Teh Nasi Lemak',      1, 1, 'muslim_friendly', 'Jalan Segamat-Labis, 85000 Segamat, Johor',          2.491200, 102.846300, 'Classic nasi lemak with sambal sotong, breakfast crowd.', 1), -- fictional
    (14, 'Restoran Nasi Kandar Bistari',   3, 1, 'muslim_friendly', 'Jalan Genuang, 85000 Segamat, Johor',                2.505600, 102.825900, '24-hour mamak, the late-night assignment spot.', 1),         -- fictional
    (15, 'Kedai Kopi Hock Seng',           2, 1, 'non_halal',       'Jalan Abdullah, 85000 Segamat, Johor',               2.517200, 102.815300, 'Old-school kopitiam with many hawker stalls.', 1),          -- fictional
    (16, 'Segamat Hakka Mee House',        2, 1, 'non_halal',       'Jalan Pemuda, 85000 Segamat, Johor',                 2.515000, 102.816000, 'Springy Hakka noodles with minced pork.', 1),               -- fictional
    (17, 'Ayam Penyet Pak Ali',            1, 1, 'muslim_friendly', 'Taman Yayasan, 85000 Segamat, Johor',                2.502300, 102.829700, 'Smashed fried chicken with very spicy sambal.', 1),        -- fictional
    (18, 'Ikan Bakar Tepi Sungai',         1, 2, 'muslim_friendly', 'Jalan Muar, 85000 Segamat, Johor',                   2.520400, 102.811900, 'Grilled fish by the river, best at dinner.', 1),           -- fictional
    (19, 'Tomyam Kampung Corner',          8, 2, 'muslim_friendly', 'Taman Yayasan, 85000 Segamat, Johor',                2.501700, 102.830500, 'Thai-style tomyam and phad kra pao.', 1),                  -- fictional
    (20, 'Roti Canai Sri Genuang',         3, 1, 'muslim_friendly', 'Jalan Genuang, 85000 Segamat, Johor',                2.506200, 102.826800, 'Crispy roti canai and teh tarik.', 1),                     -- fictional
    (21, 'Yong Tau Foo Ah Lan',            2, 1, 'non_halal',       'Jalan Abdullah, 85000 Segamat, Johor',               2.517900, 102.814700, 'Pick your own yong tau foo, many veggie items.', 1),       -- fictional
    (22, 'Lotus Vegetarian Restaurant',   11, 1, 'muslim_friendly', 'Jalan Sultan, 85000 Segamat, Johor',                 2.516800, 102.819200, 'Chinese vegetarian rice and noodles, no meat at all.', 1), -- fictional
    (23, 'Seoul Bowl Korean Kitchen',      7, 2, 'muslim_friendly', 'Bandar Putra Segamat, 85000 Segamat, Johor',         2.496800, 102.835100, 'Bibimbap, tteokbokki and Korean fried chicken.', 1),     -- fictional
    (24, 'Sakura Bento Express',           6, 2, 'muslim_friendly', 'Jalan Genuang, 85000 Segamat, Johor',                2.508000, 102.825300, 'Quick Japanese bento and ramen.', 1),                       -- fictional
    (25, 'Burger Bakar Abang Long',        4, 1, 'muslim_friendly', 'Jalan Segamat-Labis, 85000 Segamat, Johor',          2.489600, 102.848100, 'Night-stall grilled burgers with cheese sauce.', 1),      -- fictional
    (26, 'The Campus Grill',               4, 2, 'muslim_friendly', 'Jalan Segamat-Labis, 85000 Segamat, Johor',          2.487900, 102.849400, 'Chicken chop and pasta near campus.', 1),                  -- fictional
    (27, 'Mee Rebus Tok Wan',              1, 1, 'muslim_friendly', 'Kampung Abdullah, 85000 Segamat, Johor',             2.519300, 102.813600, 'Johor-style mee rebus and laksa Johor.', 1),               -- fictional
    (28, 'Char Kway Teow Lim',             2, 1, 'non_halal',       'Jalan Pemuda, 85000 Segamat, Johor',                 2.514600, 102.815600, 'Wok-hei char kway teow with cockles.', 1),                 -- fictional
    (29, 'Bak Kut Teh Segamat Lama',       2, 2, 'non_halal',       'Jalan Abdullah, 85000 Segamat, Johor',               2.518500, 102.814100, 'Herbal pork rib soup, a weekend favourite.', 1),          -- fictional
    (30, 'Banana Leaf Rani',               3, 1, 'non_halal',       'Jalan Sultan, 85000 Segamat, Johor',                 2.516000, 102.819800, 'South Indian banana leaf rice, no beef served.', 1),      -- fictional
    (31, 'Dim Sum Wong',                   2, 2, 'non_halal',       'Jalan Genuang, 85000 Segamat, Johor',                2.509600, 102.821100, 'Morning dim sum baskets and tea.', 1),                     -- fictional
    (32, 'Ais Kacang Pak Mat',            10, 1, 'muslim_friendly', 'Jalan Muar, 85000 Segamat, Johor',                   2.520900, 102.812600, 'Shaved ice desserts and cendol.', 1),                      -- fictional
    (33, 'Kopi Kampus Cafe',               9, 2, 'muslim_friendly', 'Jalan Segamat-Labis, 85000 Segamat, Johor',          2.488500, 102.848800, 'Student cafe with wifi, waffles and iced latte.', 1),     -- fictional
    (34, 'Hotpot Garden Steamboat',        2, 3, 'non_halal',       'Bandar Putra Segamat, 85000 Segamat, Johor',         2.497900, 102.836000, 'Buffet steamboat, good for celebrations.', 1),            -- fictional
    (35, 'Nasi Ayam Hainan Ah Keong',      2, 1, 'non_halal',       'Jalan Pemuda, 85000 Segamat, Johor',                 2.513900, 102.816500, 'Hainanese chicken rice, no pork no lard.', 1),            -- fictional
    (36, 'Thai Village Restoran',          8, 2, 'muslim_friendly', 'Taman Yayasan, 85000 Segamat, Johor',                2.502900, 102.828900, 'Family Thai restaurant with steamed fish.', 1),           -- fictional
    (37, 'Western Station Segamat',        4, 2, 'muslim_friendly', 'Jalan Genuang, 85000 Segamat, Johor',                2.505000, 102.827400, 'Lamb chop, fish and chips, carbonara.', 1),               -- fictional
    (38, 'Sate Warisan Haji Kamal',        1, 2, 'muslim_friendly', 'Jalan Muar, 85000 Segamat, Johor',                   2.521500, 102.811200, 'Charcoal satay with thick peanut sauce.', 1),            -- fictional
    (39, 'Lemang & Rendang Opah',          1, 2, 'muslim_friendly', 'Kampung Abdullah, 85000 Segamat, Johor',             2.519800, 102.812900, 'Lemang, rendang and kampung lauk.', 1),                   -- fictional
    (40, 'Green Leaf Salad & Smoothie',    9, 2, 'muslim_friendly', 'Bandar Putra Segamat, 85000 Segamat, Johor',         2.496300, 102.834800, 'Vegan bowls, salads and smoothies.', 1);                  -- fictional


-- Dietary tags: what each spot can cater for.
-- (2 vegetarian, 3 vegan, 4 no beef, 5 no pork, 6 nut-allergy safe, 7 seafood-allergy safe)
-- Halal is NOT tagged here - see food_spots.halal_status.
INSERT INTO food_spot_dietary (spot_id, dietary_id) VALUES
    (1, 5), (2, 5), (3, 2), (3, 5), (4, 2), (4, 5), (5, 5), (6, 2), (6, 5),
    (7, 2), (7, 5), (8, 2), (8, 3), (8, 5), (9, 2), (9, 5), (10, 5), (11, 5), (12, 2), (12, 5),
    (13, 5), (14, 2), (14, 5), (15, 2), (17, 5), (17, 7), (18, 5), (19, 5),
    (20, 2), (20, 5), (21, 2), (21, 4), (22, 2), (22, 3), (22, 4), (22, 5), (22, 7),
    (23, 5), (24, 5), (25, 5), (26, 5), (26, 6), (27, 5), (30, 2), (30, 4),
    (31, 4), (32, 2), (32, 5), (33, 2), (33, 5), (35, 4), (35, 5), (36, 5),
    (37, 5), (38, 5), (38, 7), (39, 5), (40, 2), (40, 3), (40, 4), (40, 5), (40, 6), (40, 7);


-- Opening hours: (spot, open, close, day closed or NULL for open daily)
-- Expanded to one row per open day. 0 = Sunday ... 6 = Saturday.
INSERT INTO opening_hours (spot_id, day_of_week, open_time, close_time)
SELECT h.spot_id, d.day, h.open_time::time, h.close_time::time
FROM (VALUES
    (1,  '07:00', '23:59', NULL), (2,  '10:00', '22:00', NULL), (3,  '11:00', '22:00', NULL),
    (4,  '11:00', '23:00', NULL), (5,  '08:00', '22:00', NULL), (6,  '10:00', '22:00', NULL),
    (7,  '08:00', '21:30', NULL), (8,  '10:00', '22:30', NULL), (9,  '10:00', '23:00', NULL),
    (10, '10:00', '22:00', NULL), (11, '11:00', '21:30', NULL), (12, '08:00', '22:00', NULL),
    (13, '06:30', '12:00', 5),    (14, '00:00', '23:59', NULL), (15, '06:00', '14:00', 3),
    (16, '07:00', '15:00', 2),    (17, '11:00', '22:00', 5),    (18, '17:00', '23:00', 1),
    (19, '11:00', '22:00', 3),    (20, '06:30', '23:00', NULL), (21, '07:00', '15:00', 1),
    (22, '07:00', '20:00', NULL), (23, '11:30', '21:30', 1),    (24, '11:00', '21:00', 2),
    (25, '18:00', '01:00', 1),    (26, '11:00', '22:00', 0),    (27, '07:00', '13:00', 5),
    (28, '17:00', '23:00', 4),    (29, '07:00', '14:00', 3),    (30, '07:00', '22:00', NULL),
    (31, '06:30', '13:00', 2),    (32, '12:00', '19:00', 5),    (33, '09:00', '22:00', 0),
    (34, '17:00', '23:00', 2),    (35, '10:00', '20:00', 4),    (36, '11:00', '22:00', 2),
    (37, '12:00', '23:00', 1),    (38, '17:00', '23:30', NULL), (39, '10:00', '20:00', 5),
    (40, '10:00', '20:00', 1)
) AS h(spot_id, open_time, close_time, closed_day)
CROSS JOIN generate_series(0, 6) AS d(day)
WHERE h.closed_day IS NULL OR d.day <> h.closed_day;


-- ---------------------------------------------------------------------
-- Signature dishes (Module B). Prices in RM.
-- ---------------------------------------------------------------------
INSERT INTO signature_dishes (spot_id, dish_name, price, description) VALUES
    (1,  'Big Mac',                        13.95, 'Two beef patties, special sauce.'),            -- VERIFY price
    (1,  'McChicken',                       9.95, 'Crispy chicken burger.'),                      -- VERIFY price
    (2,  'Zinger Burger',                  12.50, 'Spicy fried chicken fillet burger.'),          -- VERIFY price
    (2,  'Snack Plate (2pc)',              14.90, 'Two pieces chicken, coleslaw, mashed potato.'),-- VERIFY price
    (3,  'Super Supreme Pan Pizza (R)',    25.90, 'Beef pepperoni, chicken, veggies.'),           -- VERIFY price
    (4,  'Chicken Pepperoni Pizza (R)',    22.90, 'Classic hand-tossed pepperoni.'),              -- VERIFY price
    (5,  'Nasi Lemak Burger',              11.90, 'Chicken patty with sambal and egg.'),          -- VERIFY price
    (6,  'Chocolate Indulgence Cake',      12.90, 'Rich chocolate cake slice.'),                  -- VERIFY price
    (6,  'Nasi Lemak with Chicken Rendang',19.90, 'Fragrant rice with rendang.'),                 -- VERIFY price
    (7,  'White Coffee (Iced)',             7.90, 'Signature Ipoh-style white coffee.'),          -- VERIFY price
    (7,  'Kaya Butter Toast',               5.50, 'Toast with kaya and butter.'),                 -- VERIFY price
    (8,  'Brown Sugar Boba Milk',           9.90, 'Creamy milk with brown sugar pearls.'),        -- VERIFY price
    (9,  'Ice Cream Cone',                  2.00, 'Soft-serve vanilla cone.'),                    -- VERIFY price
    (9,  'Lemon Tea (L)',                   5.00, 'Fresh lemon black tea.'),                      -- VERIFY price
    (10, '2pc Chicken Combo',              15.90, 'Chicken, biscuit and a drink.'),               -- VERIFY price
    (11, 'Chicken Teriyaki Bento',         19.90, 'Grilled chicken, rice, side dishes.'),         -- VERIFY price
    (12, 'Spanish Latte',                  11.90, 'Sweet milky latte.'),                          -- VERIFY price
    (13, 'Nasi Lemak Sotong',               8.00, 'With sambal sotong and fried egg.'),
    (13, 'Nasi Lemak Ayam Goreng',          7.50, 'With crispy fried chicken.'),
    (14, 'Nasi Kandar Ayam Madu',           9.50, 'Honey chicken with mixed curry.'),
    (14, 'Maggi Goreng Mamak',              6.50, 'Late-night classic.'),
    (15, 'Kopi O Kosong + Roti Bakar',      4.50, 'Black coffee and charcoal toast.'),
    (16, 'Hakka Mee (Big)',                 7.50, 'With minced pork and fishball soup.'),
    (17, 'Ayam Penyet Set',                10.90, 'Chicken, rice, tempe, tofu, sambal.'),
    (18, 'Ikan Siakap Bakar',              28.00, 'Grilled seabass with air asam (shared).'),
    (18, 'Sotong Bakar',                   15.00, 'Grilled squid.'),
    (19, 'Tomyam Campur',                  14.00, 'Seafood and chicken tomyam.'),
    (19, 'Phad Kra Pao Chicken Rice',      10.50, 'Basil chicken with fried egg.'),
    (20, 'Roti Telur Bawang',               3.50, 'Egg and onion roti canai.'),
    (20, 'Teh Tarik',                       2.20, 'Pulled milk tea.'),
    (21, 'Yong Tau Foo (8 pcs)',            9.00, 'With soup or curry.'),
    (22, 'Vegetarian Economy Rice',         7.00, 'Rice with three vegetable dishes.'),
    (22, 'Vegetarian Curry Mee',            8.00, 'Mock-meat curry noodles.'),
    (23, 'Bibimbap',                       16.90, 'Rice bowl with vegetables and egg.'),
    (23, 'Tteokbokki',                     12.90, 'Spicy rice cakes.'),
    (24, 'Chicken Katsu Bento',            15.90, 'Breaded chicken cutlet with rice.'),
    (24, 'Tori Paitan Ramen',              17.90, 'Creamy chicken broth ramen.'),
    (25, 'Burger Bakar Special',            8.50, 'Double chicken patty with cheese.'),
    (26, 'Chicken Chop',                   16.90, 'Grilled chicken chop with black pepper sauce.'),
    (26, 'Aglio Olio',                     13.90, 'Spaghetti with garlic and chilli.'),
    (27, 'Mee Rebus',                       6.50, 'Yellow noodles in thick sweet potato gravy.'),
    (27, 'Laksa Johor',                     8.00, 'Spaghetti in fish gravy, Johor style.'),
    (28, 'Char Kway Teow',                  8.00, 'With cockles and lap cheong.'),
    (29, 'Bak Kut Teh (1 pax)',            18.00, 'Herbal pork rib soup with rice.'),
    (30, 'Banana Leaf Rice Set',            9.50, 'Rice, three vegetables, papadam.'),
    (30, 'Mutton Varuval',                 14.00, 'Dry spiced mutton.'),
    (31, 'Har Gow',                         6.50, 'Prawn dumplings (3 pcs).'),
    (31, 'Siew Mai',                        6.00, 'Pork and prawn dumplings (3 pcs).'),
    (32, 'Ais Kacang Special',              5.50, 'Shaved ice with red beans, corn and syrup.'),
    (32, 'Cendol Pulut',                    5.00, 'Cendol with glutinous rice.'),
    (33, 'Waffle with Ice Cream',          12.00, 'Crispy waffle, vanilla ice cream.'),
    (33, 'Iced Latte',                      9.00, 'Double-shot iced latte.'),
    (34, 'Steamboat Buffet (per pax)',     39.90, 'Unlimited hotpot with two soups.'),
    (35, 'Roasted Chicken Rice',            7.00, 'With chilli and ginger sauce.'),
    (36, 'Steamed Siakap Thai Style',      38.00, 'Lime and chilli steamed fish (shared).'),
    (36, 'Mango Sticky Rice',               9.00, 'Sweet mango with coconut rice.'),
    (37, 'Lamb Chop',                      26.90, 'Grilled lamb with mint sauce.'),
    (37, 'Fish and Chips',                 18.90, 'Battered dory with fries.'),
    (38, 'Sate Ayam (10 sticks)',          12.00, 'Chicken satay with peanut sauce.'),
    (39, 'Lemang + Rendang Daging',        15.00, 'Bamboo glutinous rice with beef rendang.'),
    (40, 'Buddha Bowl',                    16.50, 'Quinoa, tofu, roasted vegetables (vegan).'),
    (40, 'Green Smoothie',                 11.00, 'Spinach, banana and mango.');


-- ---------------------------------------------------------------------
-- Swipe sessions (Module C)
-- ---------------------------------------------------------------------
INSERT INTO swipe_sessions (session_id, group_id, created_by, title, status, filter_max_price, filter_halal_only, matched_spot_id, matched_at) VALUES
    (1, 1, 4, 'Saturday lunch',     'lobby',   2,    FALSE, NULL, NULL),                          -- the Figma lobby: 3 of 4 ready
    (2, 1, 4, 'Friday supper',      'matched', NULL, FALSE, 14,   now() - INTERVAL '7 days'),     -- past match: Nasi Kandar
    (3, 2, 2, 'Lunch after class',  'matched', 2,    TRUE,  33,   now() - INTERVAL '3 days');     -- past match: Kopi Kampus

INSERT INTO session_participants (session_id, user_id, status, ready_at) VALUES
    (1, 4, 'choosing', NULL),             -- Siaw: "Choosing..."
    (1, 2, 'ready', now()),               -- Jasper: Ready
    (1, 3, 'ready', now()),               -- Charles: Ready
    (1, 5, 'ready', now()),               -- Miguel: Ready
    (2, 4, 'done', now() - INTERVAL '7 days'), (2, 2, 'done', now() - INTERVAL '7 days'),
    (2, 3, 'done', now() - INTERVAL '7 days'), (2, 5, 'done', now() - INTERVAL '7 days'),
    (3, 2, 'done', now() - INTERVAL '3 days'), (3, 6, 'done', now() - INTERVAL '3 days'),
    (3, 3, 'done', now() - INTERVAL '3 days');

-- Session 2: everyone swiped right on spot 14 -> match.
INSERT INTO swipes (session_id, user_id, spot_id, direction) VALUES
    (2, 4, 2, 'right'), (2, 2, 2, 'left'),  (2, 3, 2, 'right'), (2, 5, 2, 'right'),
    (2, 4, 16, 'right'),(2, 2, 16, 'right'),(2, 3, 16, 'left'), (2, 5, 16, 'left'),
    (2, 4, 14, 'right'),(2, 2, 14, 'right'),(2, 3, 14, 'right'),(2, 5, 14, 'right'),
-- Session 3: everyone swiped right on spot 33 -> match.
    (3, 2, 26, 'right'),(3, 6, 26, 'left'), (3, 3, 26, 'right'),
    (3, 2, 33, 'right'),(3, 6, 33, 'right'),(3, 3, 33, 'right');


-- ---------------------------------------------------------------------
-- Visit reviews (Module C) -> average rating on food spot cards
-- ---------------------------------------------------------------------
INSERT INTO visit_reviews (user_id, spot_id, session_id, rating, comment, visited_on) VALUES
    (2, 14, 2, 5, 'Ayam madu was legit, and it is open 24 hours.',  CURRENT_DATE - 7),
    (3, 14, 2, 4, 'Good portions, a bit crowded after 11pm.',       CURRENT_DATE - 7),
    (5, 14, 2, 4, 'Asked for no beef curry, no problem.',           CURRENT_DATE - 7),
    (6, 33, 3, 5, 'Great wifi for group work, waffles are nice.',   CURRENT_DATE - 3),
    (2, 33, 3, 4, 'Iced latte is decent for the price.',            CURRENT_DATE - 3),
    (3, 1,  NULL, 3, 'Usual McD, quick when we are rushing.',       CURRENT_DATE - 10);


-- ---------------------------------------------------------------------
-- Move identity counters past the ids used above, so new rows created by
-- the app get id 7, 41, ... instead of clashing with seed ids.
-- ---------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('users',          'user_id'),    (SELECT MAX(user_id)    FROM users));
SELECT setval(pg_get_serial_sequence('friend_groups',  'group_id'),   (SELECT MAX(group_id)   FROM friend_groups));
SELECT setval(pg_get_serial_sequence('food_spots',     'spot_id'),    (SELECT MAX(spot_id)    FROM food_spots));
SELECT setval(pg_get_serial_sequence('swipe_sessions', 'session_id'), (SELECT MAX(session_id) FROM swipe_sessions));
