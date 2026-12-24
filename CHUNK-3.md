# Chunk 3 — Working capital findings and action plan

## What we developed

- The saved-month page shows Laravel findings before Gemini is called. The checks run in priority order for an estimated closing cash shortfall, negative net cash flow, outstanding customer invoices, and outstanding supplier bills.
- If both cash deficits apply, the page shows the shortfall and the amount by which payments exceeded receipts. Invoice and bill checks are separate and say that due dates are unknown. When all four checks pass without findings, the page says so.
- **Analyze with Gemini** uses the existing owner-protected route and sends one request with the five saved cash amounts, two calculated totals, and ordered findings. The prompt asks for a short explanation and up to three actions with reasons, or a routine follow-up when there are no findings. It asks Gemini to combine overlapping actions and avoid inventing dates, payment promises, or forecasts.
- The plan is shown as escaped text. A failed request leaves the summary and findings visible. Warnings retain the existing failure category and HTTP status when available. There are no schema changes.

## Verification

- Fifteen feature tests passed with 176 assertions on the isolated MySQL 8.0 database, including the Chunk 1 and Chunk 2 flows.
- Tests covered negative net cash flow with positive closing cash, negative closing cash with both deficits and separate outstanding balances, and a month with no findings.
- Simulated Gemini calls verified the selected month's saved figures, ordered findings, exclusion of business details, escaped output, and visible summary and findings after failure. A second user's analysis request returned 404 and made no Gemini call.
- One live request using the built-in sample returned category `http_response`, HTTP 503, and no usable text. Successful live output and browser interaction remain unverified.

## Deferred to Chunk 4

Government scheme matching.
