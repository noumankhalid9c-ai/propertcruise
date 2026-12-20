# Property Cruise Dealer Parser — Test Dataset v1.2

## Deliverables
- `Property_Cruise_Dealer_Inventory_Test_v1.2.csv` — 464 inventory rows, exactly 11 agreed columns.
- `Pasted markdown(1).md` — original raw source, 66 dealer messages separated by standalone `\###` lines.
- Laravel 11 parser starter, tests and integration notes.

## Corrections applied
- Filled all 72 previously phase-missing rows using the user's confirmed phase decisions.
- Added listings missed by the previous machine output but already available in reviewed source context: Message 28 (3), Message 49 (14), Message 50 (4), Message 51 (31), Message 53 (4), Message 54 (15), Message 60 (1 additional 9 Town listing), and Message 47 (1 pair listing).
- Applied explicit corrections: X-8 demand = 1225 LAC; Block and Plot Number are separate fields; confirmed pair references and sizes/features are preserved; R-250 is 1 Kanal; message 43 size headings and message 44 road widths are carried into their rows.
- Date set to 20/12/2026 (Asia/Karachi processing date).

## Current dataset checks
- Inventory rows: **464**
- Columns: **11** (exact agreed order)
- Rows with blank Phase: **0**
- Blank values by field: `{"Date": 0, "Phase": 0, "Block": 0, "Plot No.": 2, "Demand": 0, "Size": 371, "Corner/Road": 404, "Name": 40, "Estate Name": 201, "Contact Number": 0, "Remarks": 407}`

## Important testing caveat
This is a human-corrected test fixture, not a production-certified parser output. Blank Name/Estate/Size fields are intentionally left blank where the source does not provide a reliable value or the earlier extraction did not establish it. Some source messages contain multiple phone numbers in a shared/group context; the current PHP starter must not blindly assign every number in such a message to every listing. The developer should compare parser output against this expected CSV and mark uncertain rows `pending_review`, not auto-save them.

## Laravel 11 acceptance tests
1. Split raw messages on standalone `\###`, `###`, or `---` only. Never split on plot hyphens.
2. `D-35` => `Block = D`, `Plot No. = 35`.
3. Preserve combined plot IDs as one row, e.g. `510+511`, `3601/24+3601/25`.
4. Normalize demands to integer LAC (1 Crore = 100 LAC).
5. Keep `9 Prism`, `9 Town`, `8 Ivy Green`, and `8 Broadway` distinct.
6. Keep one property per row and repeat dealer details only when they clearly belong to that dealer message.
7. Export exactly the 11 CSV columns in the agreed order.
8. Do not silently infer missing plot numbers, dealer names, estate names or phases.
