`silex_steps.json` records a widget builder session run by the real Silex command handlers
(Doctrine ODM 1.1) against MongoDB: the request of every step, the response and all stored
WidgetPage documents afterwards. Integers are plain numbers and BSON timestamps are
`{"$timestamp": {"t": seconds, "i": increment}}`. The generated ids are replaced by `PAGE_ID`
and `INTERNAL_ID_n` (in order of appearance).
