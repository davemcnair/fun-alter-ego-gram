# Remainder explorer spec

Label: wayfinder:map

## Destination

A handoff spec for Remainder explorer on Target show: a toggleable scratchpad that pins visible Word Matches against the Target Signature, shows Remainder as a letter bag, live-shrinks that bag while inventing a fun/ok catalog word, and lets Add word accept any word whose Signature fits Remainder. AlterEgos still come from Target search.

## Notes

Domain: Fun Alter-Ego-Gram. Consult `GLOSSARY.md` every session. Skills: `/grilling`, `/domain-modeling`. Inventor desk is on Target show; remaining fog is post-ship polish.

Working name: **Remainder explorer**. Standing preferences locked while charting:

- Scratchpad into the Word catalog, not a hand-built AlterEgo editor.
- Distinct toggle on Target show. Off = today’s filter-by-word. On = pin words against the Target Signature; words that no longer fit dim.
- Add word while on: new word must be a subset of Remainder, not necessarily the whole bag. Off: Add word stays unrestricted.
- Invented words are ordinary fun/ok catalog words. No new list type.
- Letter-only: do not infer remaining Pattern slots.
- Remainder shows as a letter bag of leftover letters (repeats carry the counts). Tiles drag to reorder; newly freed letters append on the right.
- Any Word Match currently visible can be pinned if its Signature still fits Remainder. Existing used/deferred filters still hide rows.
- Add word input starts empty. Typed letters that fit leave the bag live; overflow blocks submit.

## Decisions so far

<!-- the index — one line per closed ticket: enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [When Remainder explorer toggles, what happens to word-filters and pins?](issues/01-mode-toggle-state.md) — On/off park independent sets: word-filter hides while exploring, pins hide while filtering; toggle restores each. Clear Filters while on only clears used/deferred.
- [Do Remainder explorer toggle and pins survive reload?](issues/02-persist-toggle-and-pins.md) — Neither: reload finds the mode off and pins empty. In-session parking still holds until reload.
- [After Add word succeeds in Remainder explorer, what happens to pins and the bag?](issues/03-after-add-word.md) — Keep pins, auto-pin the new word, clear Word, leave Token type and List; bag is Remainder of that set so a second invention uses what's left.
- [Is the Remainder subset check only in the page, or does Add word send pins to the server?](issues/04-client-or-server-remainder.md) — Client-only: same Add word request; Target show blocks overflow submit. A bypassed non-fitting add is catalog-only — do not auto-pin it.
- [What does Target show do when Remainder is empty?](issues/05-empty-remainder.md) — Quiet empty bag in place (no letters, no extra copy). Add word stays visible; Word and submit disable until a pin comes off.
- [Where do the Remainder explorer toggle and letter bag sit on Target show?](issues/06-toggle-and-bag-layout.md) — Inventor desk: explorer is Add word; Word Matches is the picker (`Token · list · n` + dense Sample); Alter Egos is the narrow column. Bag tiles drag to reorder.

## Not yet specified

- Whether the Target display name should mark letters already spent by pins.
- Whether a dimmed word should explain why it no longer fits.
- Whether Add word should guess Token type from leftover length.
- Mode copy and toggle labels beyond a simple on/off.

## Out of scope

- Nearly as a bent-spelling flag (`is_nearly`).
- Hand-assembled AlterEgo as this mode’s output.
- Pattern-aware remaining-slot inference.
- Replacing filter-by-word clicks with Remainder pinning.
- Requiring the invented word to consume the entire Remainder.
- Changing Target search / DFS.
- `remainder.txt` leftover word-list files during catalog build.
