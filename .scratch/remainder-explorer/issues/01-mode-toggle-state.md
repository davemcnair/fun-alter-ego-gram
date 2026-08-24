# When Remainder explorer toggles, what happens to word-filters and pins?

Type: grilling
Status: resolved
Map: [Remainder explorer spec](../map.md)

## Question

When Remainder explorer is turned on or off on Target show, what happens to the current AlterEgo word-filter selection (`selectedWords`) and to Remainder pins?

On and off cannot honestly share the same click meaning (filter vs letter-consumption). Decide whether entering the mode clears filter pills, whether leaving clears pins, and whether either set is restored if the user toggles back.

## Answer

Word-filter pills and Remainder pins are independent parked sets. Toggle never converts one into the other.

- **On:** hide the word-filter pills, stop filtering AlterEgos by word, leave `selectedWords` in memory. Restore any parked pin set (empty the first time).
- **Off:** hide the bag and pins, leave the pin set in memory, restore the word-filter pills and AlterEgo filtering.
- First enter in a session has no parked pins, so the pin set starts empty.

While Remainder explorer is on, **Clear Filters** still clears the used/deferred checkboxes (those still hide rows). It must not touch the parked word-filter or the pin set. Pins come off by unpinning, not via that button.

This is in-session toggle only. Whether those parked sets survive reload is a separate ticket.
