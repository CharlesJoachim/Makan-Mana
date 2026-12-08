-- =====================================================================
-- Migration 002: reference (lookup) data the app always needs.
-- Demo data (users, food spots, groups) is in database/seeds/.
-- =====================================================================

-- Dietary needs shown as chips in the group lobby (same order as the Figma design).
INSERT INTO dietary_options (dietary_id, code, label, sort_order) VALUES
    (1, 'halal',           'Halal',           1),
    (2, 'vegetarian',      'Vegetarian',      2),
    (3, 'vegan',           'Vegan',           3),
    (4, 'no_beef',         'No beef',         4),
    (5, 'no_pork',         'No pork',         5),
    (6, 'nut_allergy',     'Nut allergy',     6),
    (7, 'seafood_allergy', 'Seafood allergy', 7);

-- Cuisine types for food spots and session filters.
INSERT INTO cuisines (cuisine_id, name) VALUES
    (1,  'Malay'),
    (2,  'Chinese'),
    (3,  'Indian / Mamak'),
    (4,  'Western'),
    (5,  'Fast Food'),
    (6,  'Japanese'),
    (7,  'Korean'),
    (8,  'Thai'),
    (9,  'Cafe'),
    (10, 'Dessert & Drinks'),
    (11, 'Vegetarian');

-- Identity columns: continue numbering after the ids inserted above.
SELECT setval(pg_get_serial_sequence('cuisines', 'cuisine_id'), (SELECT MAX(cuisine_id) FROM cuisines));
