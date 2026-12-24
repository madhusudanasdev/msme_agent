# Chunk 2 — Accounts, business profiles, and monthly history

## What we developed

- Laravel session-based registration, sign-in, and sign-out.
- One editable business profile per user. The profile captures business name, Indian state or union territory, sector, and Udyam registration status. The state and territory options follow the [National Portal of India](https://www.india.gov.in/directory/contact-directory/state-uts).
- A monthly history ordered newest first. The signed-in owner can create, open, and edit entries after saving a profile. The five INR amounts are stored as integer paise and the totals are recalculated from the saved figures.
- MySQL constraints enforce one profile per user and one entry per business per month. Duplicate months direct the owner to the existing entry's edit page.
- On-demand Gemini analysis for a saved month. The page explains that the five saved amounts and two calculated totals are sent to Gemini. The explanation is escaped and displayed for that response. A Gemini failure leaves the entry and summary available.
- The Chunk 1 calculator and saved history share the amount validation, arithmetic, formatting, and form fields.

## Verification

- All three migrations ran against an isolated MySQL 8.0 test database. All 12 feature tests passed with 155 assertions, including the seven existing Chunk 1 tests.
- Tests verified registration, login, logout, profile creation and editing, monthly entry creation and editing, newest-first ordering, input validation, duplicate-month handling, and cross-account access protection.
- Saving the Chunk 1 sample produced ₹25,000 net cash flow and ₹65,000 estimated closing cash.
- Fake HTTP responses verified that Gemini received only the selected month's saved figures and calculated totals, and that the summary and entry survived an HTTP failure.
- One live sample request through the Gemini service returned category `http_response`, HTTP 503, and no usable text. The feature tests exercised the rendered Blade responses. Browser interaction and successful live Gemini output remain unverified.

## Setup

Configure a local MySQL database in `.env`, clear the configuration cache, and run `php artisan migrate`. See the [README](README.md) for setup and isolated test database commands.

## Deferred to later chunks

Prioritized working capital action plan and government scheme finder.
