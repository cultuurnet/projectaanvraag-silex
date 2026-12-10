`documents.json` holds WidgetPage documents as `MongoWidgetPageRepository` returns them (timestamps in seconds).
`silex_responses.json` holds the response bodies the Silex app gave for them, created with the Silex
`WidgetPageEntity`, the `page_rows` ODM type and `WidgetApiController::getWidgetTypes()` for `http://localhost`.
