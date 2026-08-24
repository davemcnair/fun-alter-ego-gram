# After Add word succeeds in Remainder explorer, what happens to pins and the bag?

Type: grilling
Status: resolved
Map: [Remainder explorer spec](../map.md)

## Question

After Add word succeeds while Remainder explorer is on, what happens to the pin set and the Remainder bag?

Add word already returns a fresh Target progress payload (catalog word added, Target search resumed). Decide whether existing pins are kept, whether the new word is auto-pinned, whether the Add word input clears, and how the bag should look so a second invented word is still possible.

## Answer

Success commits the live-shrink: existing pins stay, the new Word Match is auto-pinned, and Remainder is that updated pin set. Same as pinning from the list.

- Apply Target progress **in this page life**. A reload would wipe pins ([Do Remainder explorer toggle and pins survive reload?](02-persist-toggle-and-pins.md)).
- Keep the previous pins. Auto-pin the added word (by its Word Match id; idempotent Add word still pins that one row, never a duplicate).
- **Word** clears. **Token type** and **List** stay. Remainder explorer stays on.
- Bag is Target Signature minus every pin, including the new word. No typed preview (input is empty). Word Matches that no longer fit dim immediately.
- If leftover letters remain, Add word is still allowed against that smaller Remainder — a second invented word is the same flow again.
- If auto-pin empties Remainder, [What does Target show do when Remainder is empty?](05-empty-remainder.md) owns the empty bag and whether Add word stays enabled.

Pins come off by unpinning. Used/deferred filters may hide the new row; the pin still consumes Remainder.
