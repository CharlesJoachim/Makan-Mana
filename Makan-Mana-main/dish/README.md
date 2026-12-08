# Module B2 – Signature Dish (Charles)

**Table:** `signature_dishes` (belongs to one `food_spots` row)

| CRUD | Page | Who |
|------|------|-----|
| Read | `dish/index.php?spot_id=3` – dishes of one spot + its halal status and dietary tags | everyone (logged in) |
| Read | `dish/index.php` (`?q=nasi`) – all dishes, search by dish or spot name | everyone (logged in) |
| Create | `dish/create.php?spot_id=3` – name, price (RM), description, photo | admin |
| Update | `dish/edit.php?id=7` – same form, replace / remove the photo | admin |
| Delete | `dish/delete.php` – POST `dish_id` + CSRF (buttons on index + edit) | admin |

| File | What it does |
|------|--------------|
| `functions.php` | Shared helpers: find spot / dish, form validation, price + halal labels |
| `_form.php` | The create / edit form (included by both pages) |
| `../assets/css/dish.css` | Extra styles for dish cards, search and the form |

**Validation (server side, `dish_validate_form()`):**
- Dish name required, 2–80 characters; unique per spot (`UNIQUE (spot_id, dish_name)` →
  SQLSTATE `23505` is caught and shown as "This food spot already has a dish with that name").
- Price required, more than 0, at most 2 decimals, max 9999.99 (`NUMERIC(6,2)`).
- Description optional, max 200 characters.
- Photo optional: JPG / PNG / WEBP, max 2 MB, checked by `save_uploaded_image('photo', 'dishes', $errors)`.
  A new upload is deleted again if the save fails; the old file is deleted after a replace / remove / delete.

Normal users never see dishes of hidden spots (`food_spots.is_active = FALSE`); admins do.

**Integration:** Module C shows the top dish(es) on each swipe card and on the "It's a Match!" screen,
e.g. `SELECT dish_name, price, photo_path FROM signature_dishes WHERE spot_id = ? ORDER BY dish_id LIMIT 1` (first dish added).
The schema has no "featured", spicy or per-dish dietary column, so dishes are not tagged individually
(dietary tags are per spot in `food_spot_dietary`).
