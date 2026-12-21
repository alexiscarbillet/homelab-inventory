# homelab-inventory

A private, self-hosted catalog for everything owned, physical or virtual: household
goods, games, books and ebooks, digital purchases. Items support images,
descriptions, custom metadata, categories, tags, and purchase receipts. It took in
the former library app (homelab-library), so the games and ebooks live here too.

## Features

- Start with physical goods collections (Clothing, Electronics, Furniture,
  Household Goods, Other Goods, Trading Cards), game collections (DS, GBA,
  GameCube, Nintendo Switch, PSP, Wii) and Ebooks; add more categories as needed,
  or nest them (Koillection collections can hold sub-collections).
- Open **Items** for the complete catalog, or browse a category collection.
- Add item photos, descriptive details, custom metadata, and a private receipt
  attachment (PDF, JPEG, PNG, or WebP, up to 10 MB).
- Filter and search items by collection and tag.
- Expose Prometheus metrics at `/metrics` and emit structured JSON logs.

## Run with Docker Compose

1. Copy `.env.example` to `.env` and replace all three `replace-with-*` values
   with unique secrets.
2. Start the app and PostgreSQL with `docker compose up --build -d`.
3. Open `http://localhost:8081` and create the first account.

Uploads, private receipts, and the database use named volumes. Receipt
downloads are owner-only. The `/metrics` endpoint is public for Prometheus
scraping; restrict it to your trusted network at the reverse proxy or firewall.

## Lab certificate sign-in

With `IDENTITY_REQUIRED=true` (the homelab deployment) people sign in with their client
certificate, forwarded by Traefik; there are no passwords. An `admin` certificate has its own
account and edits the catalog; a `member` certificate reads the catalog of `INVENTORY_OWNER`.
Members never see receipts. `DEV_IDENTITY=admin:alice` stands in for the certificate in local
runs. `/healthz` answers without anyone signed in, and metrics are served on `METRICS_PORT` only.

`homelab-publish` pushes `ghcr.io/<owner>/homelab-inventory:sha-<commit>` after CI passes on main.

## Upstream

This application privately imports and adapts [Koillection](https://github.com/benjaminjonard/koillection),
version 1.9 at commit `df05eb6d6705fecba1acb6110461ce45e992d405`.
Koillection is copyright Benjamin Jonard and contributors.
The upstream MIT license is retained in [LICENSE](LICENSE).

## License

MIT. See [LICENSE](LICENSE).
