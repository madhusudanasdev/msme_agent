# MSME Financial Advisory

The cash-flow calculator accepts five monthly figures in INR and shows net cash flow, estimated closing cash, outstanding customer invoices, and outstanding supplier bills. Register or sign in to maintain a business profile and save monthly entries.

## Local setup

Use PHP 8.3 or later with PDO MySQL, Composer, and a local MySQL server. For a fresh checkout, run:

```sh
composer install
cp .env.example .env
php artisan key:generate
```

For an existing Chunk 1 installation, keep the current `.env` and application key. Add the MySQL settings from `.env.example` and point them at your local development database. Create the database if needed and grant your development MySQL user access.

```sh
php artisan config:clear
php artisan migrate
php artisan serve
```

Open the address printed by Artisan and register or sign in. Use **Dashboard** to set up a business profile, save or review monthly cash flow, and open the government scheme finder. Follow the [Chunk 5 demo](CHUNK-5.md#run-the-demo-locally) for a walkthrough with two sample months. No frontend build is required.

Set `GEMINI_API_KEY` and `GEMINI_MODEL` in `.env` to enable Gemini. The example uses `gemini-3.8-flash`. A saved month shows cash-flow findings in priority order. Clicking **Analyze with Gemini** sends the five saved amounts, two calculated totals, and findings to Gemini for a working capital action plan. A failed request leaves the saved summary and findings available.

The [government subsidy finder](CHUNK-4.md) uses Groq web search only when the owner clicks **Search government subsidies**. Set `GROQ_API_KEY` in the server environment. The optional `GROQ_SUBSIDY_MODEL` setting defaults to `openai/gpt-oss-20b`.

## Verification

Create a separate MySQL test database and grant your test MySQL user access. The feature tests run changes inside transactions. Set the connection settings for that test database if they differ from your development settings.

```sh
DB_CONNECTION=mysql DB_DATABASE=msme_financial_advisory_test php artisan migrate
DB_CONNECTION=mysql DB_DATABASE=msme_financial_advisory_test php artisan test
```

The suite uses fake Gemini HTTP responses. To verify live Gemini, configure the key and model, save the sample as a monthly entry, and click **Analyze with Gemini**.

## Chunk summaries

After completing each chunk, add a `CHUNK-N.md` file at the project root. Record what was developed, what was verified, and any remaining checks or deferred work.

- [Chunk 1 — Monthly cash-flow analysis](CHUNK-1.md)
- [Chunk 2 — Accounts, business profiles, and monthly history](CHUNK-2.md)
- [Chunk 3 — Working capital findings and action plan](CHUNK-3.md)
- [Chunk 4 — Live government subsidy search](CHUNK-4.md)
- [Chunk 5 — Dashboard and local demo](CHUNK-5.md)
