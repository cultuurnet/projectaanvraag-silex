`documents.json` holds the WidgetPage documents and `search.json` the answer of the fake search API
(based on a fixture of cultuurnet/search-v3, with calendar summaries and facets added).
`silex_responses.json` holds what the Silex app answered for each URL, and the API requests it made.
It was created with the real Silex WebApplication (RabbitMQ publishing switched off) and the same
fake APIs and settings as `services_test.yaml`.

`silex_live_responses.json` holds what the real Silex `WidgetController` answered for the public render
routes (published widget, tips embed, search results with facets, detail page), with the search API
requests and the article link messages it published to RabbitMQ.
