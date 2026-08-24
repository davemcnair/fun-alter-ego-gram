# Do Remainder explorer toggle and pins survive reload?

Type: grilling
Status: resolved
Map: [Remainder explorer spec](../map.md)

## Question

Do the Remainder explorer toggle and the current pin set persist across a reload of Target show, and if so for which Target?

Target show already persists some filter checkboxes in `localStorage`. Decide what, if anything, survives reload: the toggle, the pins, both, or neither — and whether that state is per Target or global.

## Answer

Neither survives reload. Nothing is stored for Remainder explorer.

- Reload finds the mode **off** (today’s filter-by-word). Word Match clicks mean filter or pin depending on the toggle; coming back already in pin-mode is a trap.
- Reload is a **first enter**: empty pins. In-session parking from [When Remainder explorer toggles, what happens to word-filters and pins?](01-mode-toggle-state.md) still applies between toggles in the same page life; a reload drops that parked set, same as `selectedWords`.
- Per-Target vs global does not arise, because nothing is persisted. Existing `wordFilters` localStorage is unchanged and unrelated.
