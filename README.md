# homelab-inventory

A private, self-hosted catalog for household collections. Items support images,
descriptions, custom metadata, categories, and tags.

## Features

- Start with Books, Wii Games, PSP Games, and Trading Cards collection views; add
  more categories as needed.
- Open **Items** for the complete catalog, or browse a category collection.
- Add item photos, descriptive details, and custom metadata.
- Filter and search items by collection and tag.
- Expose Prometheus metrics at `/metrics` and emit structured JSON logs.

## Run with Docker Compose

1. Copy `.env.example` to `.env` and replace all three `replace-with-*` values
   with unique secrets.
2. Start the app and PostgreSQL with `docker compose up --build -d`.
3. Open `http://localhost:8081` and create the first account.

Uploads and the database use named volumes. The `/metrics` endpoint is public
for Prometheus scraping; restrict it to your trusted network at the reverse
proxy or firewall.

## Upstream

This application privately imports and adapts [Koillection](https://github.com/benjaminjonard/koillection),
version 1.9 at commit `df05eb6d6705fecba1acb6110461ce45e992d405`.
Koillection is copyright Benjamin Jonard and contributors.
The upstream MIT license is retained in [LICENSE](LICENSE).

## License

MIT. See [LICENSE](LICENSE).
