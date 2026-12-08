# Unique feature B – Map view (Charles)

**Page:** `foodspot/map.php` – Leaflet 1.9.4 + OpenStreetMap tiles, one marker per active spot using
`food_spots.latitude` / `longitude`. Leaflet is bundled in `assets/vendor/leaflet/` (PR #13); only the map **tiles** need internet.
Filters (URL): `?cuisine=` exact, `?halal=1` = halal-certified / Muslim-friendly, `?price=` = **up to** that price (`price_range <= ?`).

> **Page status:** `foodspot/map.php` = PR #13, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| MAP-01 | Map | Map loads | Log in as Jasper, open `foodspot/map.php` | – | OpenStreetMap tiles shown, centred around Segamat (~2.51 N, 102.82 E), attribution "© OpenStreetMap contributors" visible | | Pending implementation |
| MAP-02 | Map | One marker per active spot | Count markers (zoom out) or compare with `SELECT COUNT(*) FROM food_spots WHERE is_active` | – | Marker count = number of active spots (40 seed + active test spots) | | Pending implementation |
| MAP-03 | Map | Marker popup | Tap the marker for spot 14 | – | Popup: *Restoran Nasi Kandar Bistari*, cuisine, `price_label()`, halal badge, rating ★4.3, link *View* → `foodspot/view.php?id=14` | | Pending implementation |
| MAP-04 | Map | Marker position correct | Add `TEST-FSP Map Pin` with lat `2.505000`, lng `102.825000` | – | Marker appears at that point (check with the coordinates shown on OpenStreetMap) | | Pending implementation |
| MAP-05 | Map | Edited coordinates move the marker | Admin edits the test spot to lat `2.520000` | – | Marker moves after refresh | | Pending implementation |
| MAP-06 | Map | Inactive / deleted spot hidden | Deactivate / delete the test spot | – | No marker | | Pending implementation |
| MAP-07 | Map | Filters on the map | a) Cuisine *Chinese*.<br>b) Cuisine *Chinese* + *Halal only*.<br>c) Max price `1` + cuisine *Chinese* | `?cuisine=2`, `&halal=1`, `&price=1` | a) 8 markers: 15, 16, 21, 28, 29, 31, 34, 35.<br>b) No markers: every seed Chinese spot is `non_halal` → *"No food spots match these filters. Try clearing them."*<br>c) Up to price 1: 15, 16, 21, 28, 35 (29, 31 are price 2; 34 is price 3) | | Pending implementation |
| MAP-08 | Map | Names escaped in popups | Test spot named `TEST-<img src=x onerror=alert(1)>` | – | Popup shows the text literally, no alert | | Pending implementation |
| MAP-09 | Map | Login required | Log out, open `foodspot/map.php` | – | Redirect to `auth/login.php` | | Pending implementation |
| MAP-10 | Map | Works on phone | Open on a phone over the hotspot | – | Map fills the screen width, pinch-zoom and drag work, bottom nav still usable | | Pending implementation |
| MAP-07b | Map | Bad filter value | Open `foodspot/map.php?price=9`, then `?cuisine=999` | – | Error message under the field (*"Price must be a whole number from 1 to 3."* / *"Please choose a valid cuisine."*); that filter is ignored, all other markers still shown | | Pending implementation |
| MAP-11 | Map | My location (if built) | Tap *Show my location*, allow location | – | Blue dot at the phone's position. Note: browsers only allow location on `https` or `localhost` – over `http://<laptop-IP>` it may be blocked (expected; record it) | | Pending implementation |
| MAP-12 | Map | No internet for tiles | Turn off mobile data on the hotspot phone, reload (the laptop then also loses the Supabase DB) | – | No PHP warning; if the page loads, Leaflet still starts from the local copy and only the tiles are grey; a DB error page is expected while offline | | Pending implementation |
| MAP-I01 | Map → B1 | List and map agree | Compare `foodspot/index.php` and the map | – | Same set of spots | | Pending implementation |
| MAP-I02 | Map → C1 | Matched spot on map (if built) | On `session/match.php?id=…` press *Show on map* | – | Map centred on the matched spot with its popup open | | Pending implementation |

**Clean-up:** delete the `TEST-FSP Map Pin` spot.
