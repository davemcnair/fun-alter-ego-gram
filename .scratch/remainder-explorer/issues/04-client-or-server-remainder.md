# Is the Remainder subset check only in the page, or does Add word send pins to the server?

Type: grilling
Status: resolved
Map: [Remainder explorer spec](../map.md)

## Question

Is the Remainder subset check only enforced on Target show, or must Add word send the pin set so the server can reject a word that does not fit Remainder?

Pins are a Target-show choice, not Target progress today. Add word currently adds a catalog word and resumes Target search with no notion of a pin set. Decide whether Remainder is UI-only (client gate, API unchanged) or a request the server must honor.

## Answer

Client-only. Add word stays `token_type`, `word`, `list_type` — no pin set, no explorer flag.

- **On:** Target show blocks submit when the typed word’s Signature is not a subset of Remainder (overflow already live-shrinks the bag). **Off:** unrestricted, same request as today.
- The server still writes the Word catalog and resumes Target search. A word that does not fit Remainder can still be a valid catalog word; Remainder explorer just must not submit it.
- A crafted POST can add a non-fitting word while the mode is on. Apply Target progress, keep the existing pins, and **do not** auto-pin that Word Match. [After Add word succeeds in Remainder explorer, what happens to pins and the bag?](03-after-add-word.md) still holds for the honest path, where overflow never leaves the page.
