# Where do the Remainder explorer toggle and letter bag sit on Target show?

Type: prototype
Status: resolved
Map: [Remainder explorer spec](../map.md)
Blocked by: 01, 02, 03, 04, 05

## Question

Where do the Remainder explorer toggle and the alphabetical Remainder bag sit on Target show, and how should pinned, dimmed, and live-bag states read as a cheap sketch to react to?

Behavior locked by the blocking tickets should be assumed. This ticket raises fidelity of placement and visual states (toggle, bag, pin vs filter clicks, dimmed Word Matches, overflow while typing) — not a production implementation.

## Comments

Prototype is up for reaction (throwaway, not production). Flip with the yellow bar or ← →.

- Open: http://127.0.0.1:8766/prototype.html?variant=A
- Or on this app: `/targets/prototype-remainder-explorer?variant=A` after `php artisan serve`

Variants:

- **A — Table strip** — toggle + bag live in Word Matches
- **B — Name dock** — dark instrument under the Target name
- **C — Inventor desk** — bag sits in the Add word workspace; Word Matches become the picker

Checked: pin night, live-shrink ice, overflow icez, dim chief/the, state survives variant flips.

C is the working sketch. Bag letters drag to reorder. Sample column is unclipped so long match lists wrap in place. Demo catalog is ~120 Word Matches.

Open: http://127.0.0.1:8766/prototype.html?variant=C

## Answer

Inventor desk (variant C). Remainder explorer is the Add word workspace, not a Word Matches mode and not a dock under the Target name.

- **On:** Add word becomes the inventor desk (toggle, drag-reorderable Remainder bag, pin pills). Word Matches is the picker on the wide column; Alter Egos is the narrow column.
- **Off:** toggle sits in the Word Matches header; Add word is the ordinary form in the matches column; Alter Egos stays the narrow column on the left.
- Word Matches is a two-column table (`Token · list · n` + dense Sample). Pins highlight; words that no longer fit Remainder dim; overflow reddens Word and blocks submit. Empty Remainder keeps the labeled bag in place with no tiles.
- Bag tiles drag to reorder. Newly freed letters append on the right. This overrides the map’s earlier “stable alphabetical bag” preference.
