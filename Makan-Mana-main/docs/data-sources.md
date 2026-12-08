# Food spot data sources (Segamat district)

Seed file: `database/seeds/002_segamat_spots.sql`. Collected 28 Nov 2026.

## How the data was collected

1. **OpenStreetMap** (© OpenStreetMap contributors, [ODbL](https://www.openstreetmap.org/copyright)): Overpass API query for
   `amenity=restaurant|cafe|fast_food|food_court|ice_cream`, kept only named places whose point lies inside the
   Segamat district boundary ([relation 12306079](https://www.openstreetmap.org/relation/12306079)). 53 named places matched;
   2 with generic or unclear names ("Coffeeshop" in Jementah, "McDota"), 1 duplicate (FELDA Chemplak) and 3 with no public cuisine information
   (Man Restaurant, Yuna Restaurant, River Station) were left out.
2. **Addresses**: OSM `addr:*` tags, otherwise [Nominatim](https://nominatim.openstreetmap.org/) reverse geocoding (street + neighbourhood).
3. **Halal**: the [JAKIM directory](https://www.halal.gov.my/) (category *Premis Makanan*) lists certified **operators** by head-office
   address, not by branch; all six chain operators are certified. No independent Segamat restaurant was found in the directory.
   Otherwise a status is only set when a source clearly says so. Everything else is stored as `unknown` (migration 003) and shown
   as a grey **"Halal: unverified"** badge. Halal-only filters and the Halal / No pork needs exclude it until someone checks the spot.
4. **Price** is an estimate from the type of place (hawker / kopitiam = $, restaurant = $$). No menu prices were found, so **every price is VERIFY**.
5. **Opening hours** are only included where published (OSM `opening_hours`). Spots without hours never show as "Open now".
6. **Signature dishes**: none were added for the new spots because `signature_dishes.price` is required and no published price was found.
   The dish a place is known for is in its description instead.
7. **Photos**: Wikimedia Commons only; see [photo-credits.md](photo-credits.md).

Campus reference point: TAR UMT Johor Branch, 2.4631, 102.9006. "km" = straight-line distance from it.

## Verification status legend

- **OSM only**: exists in OpenStreetMap; existence, name and opening status still need a human check (e.g. a quick look on Google Maps; do not copy anything from it).
- **OSM + source**: a second public source agrees.
- **JAKIM operator**: chain operator is JAKIM certified; check that the branch shows the certificate.

## Spots

| # | Name | Area | Lat, Lng | km | Cuisine | Halal (source) | Price (est.) | Photo | Source | Status / to VERIFY |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | Kopitiam (Jalan Kejuruteraan 4) | Bukit Siput (near campus) | 2.49168, 102.86331 | 5.2 | Cafe | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM node/6344395064](https://www.openstreetmap.org/node/6344395064) | OSM only; price; halal; OSM name is just "Kopitiam" - confirm the shop signboard name. |
| 2 | Juara TomYam | Bandar IOI Segamat, Bukit Siput (near campus) | 2.49511, 102.86402 | 5.4 | Thai | Halal: unverified - VERIFY (stored as unknown) | $$ | `tom-yam.jpg` (generic, CC0) | [OSM node/489344922](https://www.openstreetmap.org/node/489344922) | OSM only; price; halal |
| 3 | Kantin Tenang Station | Tenang Stesen (near campus) | 2.46538, 102.95705 | 6.3 | Indian / Mamak | Halal: unverified - VERIFY (stored as unknown) | $ | `banana-leaf-rice.jpg` (generic, CC BY-SA 4.0) | [OSM way/368231760](https://www.openstreetmap.org/way/368231760) | OSM only; price; halal |
| 4 | Medan Selera Tenang Stesen | Tenang Stesen (near campus) | 2.46470, 102.95892 | 6.5 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM way/368233686](https://www.openstreetmap.org/way/368233686) | OSM only; price; halal |
| 5 | Kompleks Gerai Tama Tenang | Taman Tenang (near campus) | 2.45724, 102.97665 | 8.5 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM way/368421994](https://www.openstreetmap.org/way/368421994) | OSM only; price; halal |
| 6 | Medan Selera Kenawar | Segamat - Taman Pelangi | 2.49786, 102.83105 | 8.6 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `kenawar-food-court.jpg` (real place, CC BY-SA 4.0) | [OSM way/584337050](https://www.openstreetmap.org/way/584337050) | OSM only; price; halal |
| 7 | Restoran Hassan | Segamat - Taman Pelangi | 2.49831, 102.82991 | 8.8 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-campur.jpg` (generic, CC0) | [OSM node/274840515](https://www.openstreetmap.org/node/274840515) | OSM only; price; halal |
| 8 | Satay Madura | Segamat - Taman Pelangi | 2.49826, 102.83002 | 8.8 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `satay.jpg` (generic, CC BY 2.0) | [OSM node/344491541](https://www.openstreetmap.org/node/344491541) | OSM only; price; halal |
| 9 | Ho Chak Food Court | Segamat - Taman Pelangi | 2.50159, 102.82717 | 9.2 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM way/585782106](https://www.openstreetmap.org/way/585782106) | OSM only; price; halal |
| 10 | Greenland Tea House | Segamat - Taman Pelangi | 2.50106, 102.82694 | 9.2 | Cafe | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM way/585782107](https://www.openstreetmap.org/way/585782107) | OSM only; price; halal |
| 11 | Mom Kitchen | Segamat - Taman Pelangi | 2.49901, 102.82537 | 9.3 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-campur.jpg` (generic, CC0) | [OSM node/4240811092](https://www.openstreetmap.org/node/4240811092) | OSM only; price; halal |
| 12 | Siang Hai Restaurant | Segamat - Taman Pelangi | 2.50147, 102.82581 | 9.3 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM way/585782120](https://www.openstreetmap.org/way/585782120) | OSM only; price; halal |
| 13 | Restoran Koko Tree | Segamat - Taman Pelangi | 2.50255, 102.82663 | 9.3 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM way/585782122](https://www.openstreetmap.org/way/585782122) | OSM only; price; halal |
| 14 | Long Fong Restaurant | Segamat - Taman Segar | 2.50415, 102.82623 | 9.4 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM way/585782135](https://www.openstreetmap.org/way/585782135) | OSM only; price; halal |
| 15 | Kampung Cafe | Segamat - Taman Mida | 2.50139, 102.82457 | 9.5 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM way/1044377723](https://www.openstreetmap.org/way/1044377723) | OSM only; price; halal |
| 16 | Restoran Liong Hong | Segamat - Taman Mida | 2.50216, 102.82467 | 9.5 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM node/7265671932](https://www.openstreetmap.org/node/7265671932) | OSM only; price; halal; Cuisine guessed from the Chinese (Hokkien) name - confirm. |
| 17 | Restoran Tong Fook | Segamat - Kampung Paya Pulai | 2.49974, 102.82360 | 9.5 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM way/581021863](https://www.openstreetmap.org/way/581021863); [2nd source](https://au.trip.com/restaurant/malaysia/pogoh/detail/Restoran%20Tong%20Fook%20%E5%90%8C%E7%A6%8F%E5%AE%B4%E5%AE%BE%E6%A5%BC-148948087) | OSM + source; price; halal |
| 18 | Asam Laksa Utara Segamat | Segamat - Taman Utama | 2.50425, 102.82445 | 9.6 | Malay | Muslim-friendly - OSM tag diet:halal=yes (not in JAKIM directory) | $ | `asam-laksa.jpg` (generic, CC BY 2.0) | [OSM node/8380069668](https://www.openstreetmap.org/node/8380069668); [2nd source](https://www.facebook.com/rssweetfamily) | OSM + source; price |
| 19 | Marrybrown Segamat | Segamat - Taman Utama | 2.50462, 102.82335 | 9.7 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: MARRYBROWN SDN BHD) | $ | - (existing row) | [OSM node/185637485](https://www.openstreetmap.org/node/185637485) | JAKIM operator; price; updates existing row id 5 (position only) |
| 20 | Kek Emas | Segamat - Taman Mida | 2.50263, 102.82160 | 9.8 | Dessert & Drinks | Halal: unverified - VERIFY (stored as unknown) | $ | `chocolate-cake.jpg` (generic, CC BY 2.0) | [OSM node/274840498](https://www.openstreetmap.org/node/274840498) | OSM only; price; halal |
| 21 | Bonda Seafood & Steamboat | Segamat - Taman Utama | 2.50685, 102.82420 | 9.8 | Malay | Halal: unverified - VERIFY (stored as unknown) | $$ | - | [OSM way/585802718](https://www.openstreetmap.org/way/585802718) | OSM only; price; halal |
| 22 | McDonald's Segamat | Segamat - Taman Mida | 2.50340, 102.82174 | 9.8 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: GERBANG ALAF RESTAURANTS SDN BHD) | $$ | - (existing row) | [OSM node/256121672](https://www.openstreetmap.org/node/256121672) | JAKIM operator; price; updates existing row id 1 (position only) |
| 23 | KFC Segamat | Segamat - Taman Mida | 2.50401, 102.82277 | 9.8 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: QSR STORES SDN BHD) | $$ | - (existing row) | [OSM node/185637621](https://www.openstreetmap.org/node/185637621) | JAKIM operator; price; updates existing row id 2 (position only) |
| 24 | Pizza Hut Segamat | Segamat - Taman Mida | 2.50314, 102.82107 | 9.9 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: PIZZA HUT RESTAURANTS SDN BHD) | $$ | - (existing row) | [OSM node/304665417](https://www.openstreetmap.org/node/304665417) | JAKIM operator; price; updates existing row id 3 (position only) |
| 25 | Break Station Cafe | Segamat - Taman Utama | 2.51034, 102.82261 | 10.1 | Cafe | Halal: unverified - VERIFY (stored as unknown) | $$ | `iced-latte.jpg` (generic, CC0) | [OSM node/3890408895](https://www.openstreetmap.org/node/3890408895) | OSM only; price; halal |
| 26 | Segamat Bak Kut Teh | Segamat - Taman Utama | 2.51056, 102.82277 | 10.1 | Chinese | Non-halal - Clearly non-halal: bak kut teh is a pork dish (shop name) | $$ | `bak-kut-teh.jpg` (generic, CC BY 4.0) | [OSM node/3890425898](https://www.openstreetmap.org/node/3890425898) | OSM only; price |
| 27 | Shi Wei Fu | Segamat - Taman Utama | 2.51088, 102.82344 | 10.1 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM way/581194447](https://www.openstreetmap.org/way/581194447) | OSM only; price; halal; Cuisine guessed from the Chinese (pinyin) name - confirm. |
| 28 | Medan Selera FELDA Chemplak | FELDA Chemplak | 2.38368, 102.94528 | 10.1 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM node/4877774793](https://www.openstreetmap.org/node/4877774793); [2nd source](https://www.openstreetmap.org/way/977937994) | OSM + source; price; halal |
| 29 | Segamat Bakery | Segamat - Taman Utama | 2.50819, 102.82106 | 10.2 | Dessert & Drinks | Halal: unverified - VERIFY (stored as unknown) | $ | `chocolate-cake.jpg` (generic, CC BY 2.0) | [OSM node/304665277](https://www.openstreetmap.org/node/304665277) | OSM only; price; halal |
| 30 | Restoran Lembah Beringin | Segamat - Taman Utama | 2.50874, 102.82139 | 10.2 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-campur.jpg` (generic, CC0) | [OSM node/304665288](https://www.openstreetmap.org/node/304665288) | OSM only; price; halal |
| 31 | Domino's Pizza Segamat | Segamat - Taman Utama | 2.50852, 102.82033 | 10.3 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: DOMMAL FOOD SERVICES SDN BHD) | $$ | - (existing row) | [OSM node/1679371734](https://www.openstreetmap.org/node/1679371734) | JAKIM operator; price; updates existing row id 4 (position only) |
| 32 | Secret Recipe Segamat | Segamat - Taman Utama | 2.50876, 102.81982 | 10.3 | Cafe | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: SECRET RECIPE CAKES & CAFE SDN BHD) | $$ | - (existing row) | [OSM node/1679371737](https://www.openstreetmap.org/node/1679371737) | JAKIM operator; price; updates existing row id 6 (position only) |
| 33 | Mala Corner | FELDA Chemplak | 2.38072, 102.94440 | 10.3 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `mala-xiang-guo.jpg` (generic, CC BY-SA 4.0) | [OSM node/12506886029](https://www.openstreetmap.org/node/12506886029) | OSM only; price; halal; Cuisine inferred from the name "Mala" - confirm. |
| 34 | Medan Selera Jalan Muar | Segamat - Kampung Lubok Batu | 2.50464, 102.81542 | 10.5 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM node/390359419](https://www.openstreetmap.org/node/390359419) | OSM only; price; halal |
| 35 | Kedai Kopi Sin Thong Ah | Segamat - Jalan Awang | 2.50846, 102.81528 | 10.7 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM node/6099310885](https://www.openstreetmap.org/node/6099310885) | OSM only; price; halal |
| 36 | Restoran Zubaida | Segamat - Jalan Awang | 2.50963, 102.81576 | 10.8 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-campur.jpg` (generic, CC0) | [OSM node/286944828](https://www.openstreetmap.org/node/286944828) | OSM only; price; halal |
| 37 | KFC Labis | Labis | 2.39780, 103.01884 | 15.0 | Fast Food | Halal (JAKIM) - https://www.halal.gov.my/ (Premis Makanan directory, operator: QSR STORES SDN BHD) | $$ | - | [OSM node/457007270](https://www.openstreetmap.org/node/457007270); [2nd source](https://kfc.com.my/) | JAKIM operator; price |
| 38 | Medan Selera Labis | Labis | 2.39587, 103.01867 | 15.1 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM node/605390377](https://www.openstreetmap.org/node/605390377) | OSM only; price; halal; OSM name is just "Medan Selera" - confirm the signboard name. |
| 39 | Labis Roti Kaya | Labis | 2.38429, 103.02085 | 16.0 | Cafe | Halal: unverified - VERIFY (stored as unknown) | $ | `kaya-toast.jpg` (generic, CC BY 2.0) | [OSM node/4329093592](https://www.openstreetmap.org/node/4329093592) | OSM only; price; halal |
| 40 | Medan Selera Batu Anam | Batu Anam | 2.56968, 102.71052 | 24.2 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM way/796338265](https://www.openstreetmap.org/way/796338265) | OSM only; price; halal |
| 41 | Kampung Paya Lang Rojak | Batu Anam | 2.58472, 102.71328 | 24.8 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `rojak.jpg` (generic, CC0) | [OSM node/615112629](https://www.openstreetmap.org/node/615112629) | OSM only; price; halal |
| 42 | Medan Selera Chaah | Chaah | 2.24985, 103.04050 | 28.3 | Malay | Halal: unverified - VERIFY (stored as unknown) | $ | `nasi-lemak.jpg` (generic, CC BY-SA 4.0) | [OSM way/1150427125](https://www.openstreetmap.org/way/1150427125) | OSM only; price; halal; OSM name is just "Medan Selera" - confirm the signboard name. |
| 43 | Schuan Long | Chaah | 2.24879, 103.04142 | 28.4 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM node/5084096218](https://www.openstreetmap.org/node/5084096218) | OSM only; price; halal |
| 44 | Lao You Wanton Mee (老友云吞面) | Bekok | 2.29913, 103.12938 | 31.3 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `wantan-mee.jpg` (generic, CC BY-SA 4.0) | [OSM node/6501875586](https://www.openstreetmap.org/node/6501875586) | OSM only; price; halal; English name is a transliteration of the Chinese OSM name. |
| 45 | Famous Wanton Noodle Bekok | Bekok | 2.29665, 103.13122 | 31.6 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $ | `wantan-mee.jpg` (generic, CC BY-SA 4.0) | [OSM node/6501875587](https://www.openstreetmap.org/node/6501875587) | OSM only; price; halal |
| 46 | Restoran Sri Maruthi | Gemas Baharu | 2.58729, 102.63759 | 32.3 | Indian / Mamak | Halal: unverified - VERIFY (stored as unknown) | $ | `banana-leaf-rice.jpg` (generic, CC BY-SA 4.0) | [OSM node/7425418260](https://www.openstreetmap.org/node/7425418260) | OSM only; price; halal |
| 47 | My Eight One Eight Restaurant | Gemas Baharu | 2.58700, 102.63730 | 32.4 | Chinese | Halal: unverified - VERIFY (stored as unknown) | $$ | `char-kway-teow.jpg` (generic, CC BY-SA 4.0) | [OSM node/7425418258](https://www.openstreetmap.org/node/7425418258) | OSM only; price; halal |

## Existing seed rows

- **Ids 1-6** (McDonald's, KFC, Pizza Hut, Domino's, Marrybrown, Secret Recipe Segamat): found in OSM, so the address and map position are updated to the real ones. Name, description, hours and dishes are unchanged.
- **Ids 7-12** (OLDTOWN White Coffee, Tealive, Mixue, Texas Chicken, Sushi King, ZUS Coffee): **not in OSM**. Left unchanged and still active. VERIFY that these branches exist in Segamat; their coordinates are still approximate.
- **Ids 13-40**: marked `-- fictional` in seed 001, so they are set to `is_active = FALSE` (hidden from the deck, map and wheel). They are not deleted, because demo sessions, swipes and reviews point at them.

## Coverage gaps

- No OSM food spots with usable names in **Buloh Kasap** or **Jementah**, and none with Western food.
- Halal status of most independent spots is unknown; a quick check (signboard, JAKIM logo, or asking the owner) would make the Halal filter much more useful.

## Seed 004: mamak spots (added 9 Dec 2026)

These four are **not on OpenStreetMap**, so seed 002 could not find them. Names, streets and food come from public
listings; the **map pin is the street's OSM position, not the shop door** ("approximate pin"). Halal stored as `unknown`
(none is on the JAKIM list). Price is an estimate. **VERIFY all four on site and move each pin in Admin > Food spots.**

| Name | Street | Pin (street, OSM via Nominatim) | Hours | Source |
|---|---|---|---|---|
| Nasi Kandar Al Firdaus Segamat | 5 & 7 Jalan Kekwa, Kampung Abdullah | 2.50368, 102.82714 (Kampung Abdullah; Jalan Kekwa is not on OSM) | 24 h ("Always open") | [Facebook page](https://www.facebook.com/people/Nasi-Kandar-Al-Firdaus-Segamat/100093505728787/) |
| Rohaya 24 Jam | Jalan Aji, Kampung Gubah | 2.50115, 102.82958 ([way/613165015](https://www.openstreetmap.org/way/613165015)) | 06:00-23:30 (VERIFY days) | [Burpple](https://www.burpple.com/rohaya-24jam) |
| Restoran Haliza | Jalan Aji | 2.50115, 102.82958 ([way/613165015](https://www.openstreetmap.org/way/613165015)) | not published | [Wikivoyage: Segamat](https://en.wikivoyage.org/wiki/Segamat) |
| Malabar Cafe | Jalan Tan Siong Lian, Taman Segar | 2.50506, 102.82560 ([way/346413183](https://www.openstreetmap.org/way/346413183)) | not published | Foursquare "Segamat" list (stewarttan) |
