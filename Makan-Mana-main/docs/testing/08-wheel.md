# Unique feature B – Spin the Wheel (Charles)

**Page:** `wheel/index.php?session_id=` (URL contract; built in PR #12). Files: `wheel/index.php`,
`assets/js/wheel.js` (`<canvas>` + animation), `assets/css/wheel.css`.

**How it picks the slices (from the PR #12 code):**
1. **Candidates:** the **top 8** spots with the most right swipes in this session (`ORDER BY votes DESC, spot_id`, active spots only).
2. **Fallback**, when nobody has swiped right yet: **8 random** active spots that pass the session filters.
   `filter_max_price` is an **upper bound** (`price_range <= ?`), `filter_cuisine_id` exact, `filter_halal_only` → halal-certified / Muslim-friendly, `filter_open_now`.
   **The fallback does not apply members' dietary needs (`user_dietary`)**. See WHL-07.
3. **Access:** logged in **and** a member of the session's group (`group_members`), otherwise HTTP 403 *"Sorry, only members of this group can spin the wheel."*
4. **Save:** *Let's go here!* (POST + CSRF) sets `matched_spot_id`, `matched_at`, `status = 'matched'`, only while the session has no result and its status is `lobby`, `swiping` or `no_match`.

> **Page status:** `wheel/index.php` = PR #12, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| WHL-01 | Wheel | Fallback wheel follows the session filters | New `TEST-WHL` session with **3** participants without dietary needs (Jasper, Charles, Siaw), **nobody swiped right yet**; open `wheel/index.php?session_id=<id>` | Max price `1`, cuisine *Malay* | Text *"Nobody swiped right yet, so here are 3 spots that fit your filters."*; slices = spots 13, 17, 27 (the only Malay spots with price ≤ 1) | | Pending implementation |
| WHL-02 | Wheel | Candidates come from right swipes | In the WHL-01 session (all 3 pressed ready, status `swiping`): Jasper swipes right on 13 and 17, Charles right on 17, Siaw **left** on 13 and 17; reopen the wheel | – | No match yet (17 has 2 of 3 right swipes, 13 has 1), session still `swiping`. Text *"The 2 spots your group swiped right on the most."*; slices = 17 (2 votes) and 13 (1 vote) only. (With only 2 participants, Charles's right swipe on 17 would be a real match, see MTC-01) | | Pending implementation |
| WHL-03 | Wheel | Spin | Press **Spin** | – | Wheel animates, slows down and stops; the slice under the pointer = the result card (name, cuisine, price label, halal label, link to `foodspot/view.php?id=…`) | | Pending implementation |
| WHL-04 | Wheel | Result is random | Spin 10 times, write down results | – | Not always the same spot; every slice can come up | | Pending implementation |
| WHL-05 | Wheel | Spin button locked while spinning | Tap **Spin** many times quickly | – | Only one spin runs at a time | | Pending implementation |
| WHL-06 | Wheel | No session id | Open `wheel/index.php`, `?session_id=abc`, `?session_id=0` | – | Redirect to `session/index.php` with flash *"Please choose a swipe session first."* | | Pending implementation |
| WHL-07 | Wheel | Dietary needs in the fallback (**known gap**) | `TEST-WHL` session in a group with Aisyah (*Halal*, *Nut allergy*), no filters, nobody swiped right; open the wheel several times | – | **Requirement:** only spots Aisyah can eat (not `non_halal` and tagged *Nut allergy*, i.e. 26, 40). **PR #12 code:** the fallback ignores `user_dietary`, so random spots such as 15 or 34 can appear. Mark Fail until the owner adds the dietary rule (or decides it is not needed and records why) | | Pending implementation |
| WHL-08 | Wheel | Inactive spot excluded | Hide a `TEST-FSP` spot that fits the filters (`is_active = FALSE`), reopen | – | Not on the wheel (both candidate lists use `f.is_active`) | | Pending implementation |
| WHL-09 | Wheel | No spots | Session with filters that match nothing, nobody swiped right | Cuisine *Korean* (only spot 23, price 2) + max price `1` | Friendly "no spots" message; Spin disabled; no JS error in the console | | Pending implementation |
| WHL-10 | Wheel | One spot only | Session with filters that match exactly one spot, nobody swiped right | Cuisine *Korean*, no other filter → only spot 23 *Seoul Bowl Korean Kitchen* | Wheel with one slice (or the result straight away); no drawing / division error | | Pending implementation |
| WHL-11 | Wheel | Never more than 8 slices | Session with no filters, nobody swiped right (40 active spots fit) | – | Exactly **8** slices (`WHEEL_MAX_SPOTS`); reloading shows a different random 8; labels readable on a phone | | Pending implementation |
| WHL-12 | Wheel | Non-member blocked | Aisyah opens `wheel/index.php?session_id=1` (group 1) | – | HTTP 403 *"Sorry, only members of this group can spin the wheel."* | | Pending implementation |
| WHL-13 | Wheel | Unknown session | `?session_id=999999` | – | Redirect to `session/index.php`, flash *"That swipe session does not exist."* | | Pending implementation |
| WHL-14 | Wheel | Names escaped | `TEST-FSP` spot named `TEST-<b>x</b>` on the wheel | – | Canvas label and result card show the text literally | | Pending implementation |
| WHL-15 | Wheel | Works on a phone | Open on a phone, tap Spin | – | Canvas fits the screen width, is sharp, and touch works | | Pending implementation |
| WHL-16 | Wheel | Save the result | In the undecided WHL-02 session (status `swiping`, no match), spin, then press **Let's go here!** | – | `swipe_sessions.status = 'matched'`, `matched_spot_id` = result, `matched_at` set; page shows the decided spot with *Write a review* | | Pending implementation |
| WHL-17 | Wheel | Already-matched session = "just for fun" | Charles opens `wheel/index.php?session_id=2` (seed, matched on spot 14) and spins | – | Text *"This session is already decided – spinning is just for fun."*; spinning works, but no *Let's go here!* button; `matched_spot_id` stays 14 (seed unchanged) | | Pending implementation |
| WHL-18 | Wheel | Forged spot in save POST | DevTools: change the hidden spot id to one that is not a candidate (e.g. a non-halal spot in a halal-only session) | – | Refused; nothing saved | | Pending implementation |
| WHL-19 | Wheel | Save is POST + CSRF | GEN-01 on *Let's go here!* | – | 419; nothing saved | | Pending implementation |
| WHL-I01 | Wheel → C1 | Wheel after no match | Use the MTC-14 sessions (`no_match`); press *Spin the Wheel* | – | a) Everyone swiped left → no right swipes → the random fallback (filter-matching spots, here 19 and 36). b) Jasper right 19, Charles right 36 → slices 19 and 36, 1 vote each. Saving is allowed (status `no_match`) | | Pending implementation |
| WHL-I02 | Wheel → B1 | Result links to the spot | Press the result's link | – | `foodspot/view.php?id=<spot>` with dishes and rating | | Pending implementation |
| WHL-I03 | Wheel → C2 | Review the wheel result | After WHL-16 press *Write a review* | – | Opens `review/create.php?spot_id=<result>&session_id=<id>`; the review saves (composite FK satisfied, because the result is stored in `matched_spot_id`) | | Pending implementation |
| WHL-I04 | Wheel ↔ match engine | Wheel result vs a real match | Phone A saves a wheel result at the same time phone B makes the final right swipe | – | Only one result is stored (`UPDATE … WHERE matched_spot_id IS NULL`); both phones show the same spot | | Pending implementation |
**Clean-up:** delete the `TEST-WHL` sessions / groups and `TEST-FSP` spots. Never press *Let's go here!* on seed session 1.
