# What does Target show do when Remainder is empty?

Type: grilling
Status: resolved
Map: [Remainder explorer spec](../map.md)

## Question

When Remainder is empty (pins consume the whole Target Signature), what does Target show show, and is Add word allowed?

Empty Remainder means there are no leftover letters to invent from. Decide the bag’s empty state, whether Add word is disabled, and whether that state is success (“all letters spoken for”) or a prompt to unpin.

## Answer

Quiet instrument reading: the bag is at zero leftover letters. Same state whether the last pin came from a Word Match or from auto-pin after Add word. Not a success beat (this is not an AlterEgo) and not a prompt to unpin.

- The labeled bag stays in place with no letters in it. No dash, no extra sentence. [Where do the Remainder explorer toggle and letter bag sit on Target show?](06-toggle-and-bag-layout.md) still owns how that empty bag is sketched.
- Remainder explorer stays on. Pins stay until the user unpins. Word Matches that no longer fit stay dim (with an empty bag, that is every unpinned row still shown).
- Add word stays visible. **Word** and **Add word** disable. **Token type** and **List** stay as they are. Emptiness does not clear **Word** — only a successful Add word does ([After Add word succeeds in Remainder explorer, what happens to pins and the bag?](03-after-add-word.md)).
- Unpinning restores those letters to the bag and re-enables **Word** and **Add word**. Overflow and live-shrink apply again to whatever is in **Word**.
