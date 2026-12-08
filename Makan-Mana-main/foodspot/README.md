# Module B1 – Food Spot (Charles)

**Tables:** `food_spots`, `cuisines`, `food_spot_dietary`, `opening_hours`

| CRUD | Page (suggested) | Who |
|------|------------------|-----|
| Create | `foodspot/create.php` | admin (`require_admin()`) – name, cuisine, price range 1–3, halal status, address, lat/lng, photo, dietary tags, opening hours |
| Read | `foodspot/index.php`, `foodspot/view.php?id=` | everyone – list/filter, details with dishes + average rating |
| Update | `foodspot/edit.php?id=` | admin |
| Delete | `foodspot/delete.php` | admin – either real `DELETE` (cascades dishes/swipes/reviews) or set `is_active = FALSE` |

**Average rating (from Module C):**
```sql
SELECT f.*, c.name AS cuisine, r.avg_rating, r.review_count
FROM food_spots f
JOIN cuisines c ON c.cuisine_id = f.cuisine_id
LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
WHERE f.is_active
```

**Unique features:**
- **Spin the Wheel** – `wheel/index.php?session_id=<id>`: draw active spots (optionally filtered) on a `<canvas>` and spin with JS.
- **Map view** – `foodspot/map.php`: Leaflet + OpenStreetMap tiles, one marker per spot using `latitude`/`longitude`.
  Leaflet CSS/JS from `https://unpkg.com/leaflet@1.9.4/dist/`.

**Halal rule:** members with the Halal need may only see `halal_status IN ('halal_certified','muslim_friendly')`.
`food_spot_dietary` never stores Halal (that would duplicate `halal_status`).

Photos: `save_uploaded_image('photo', 'spots', $errors)` from `includes/upload.php`.
Seed spots marked `-- VERIFY` in `database/seeds/001_demo_data.sql` are real places – check them.
