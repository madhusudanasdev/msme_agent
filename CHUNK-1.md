# Chunk 1 — Monthly cash-flow analysis

## What we developed

- A single Laravel 12 page for entering opening cash, cash received, cash paid, outstanding customer invoices, and outstanding supplier bills in INR.
- A **Load sample data** button that fills all five fields, which remain editable before submission.
- A CSRF-protected form with server-side validation that preserves entered values after submission or validation errors.
- A cash-flow summary calculated in integer paise. Net cash flow is receipts minus payments. Estimated closing cash is opening cash plus net cash flow. Outstanding invoices and bills are shown separately.
- A server-side Gemini integration that sends the entered amounts and calculated totals and asks for a plain-English explanation and two working capital suggestions. The prompt instructs Gemini to avoid inventing due dates and payment commitments. The page escapes the response and keeps the summary visible if AI analysis is unavailable.
- Local setup with file-backed sessions. No database or frontend build is required for this chunk.

## Verification

- The sample produced ₹25,000 net cash flow and ₹65,000 estimated closing cash.
- Seven Laravel feature tests passed with 53 assertions. They covered negative cash flow with fractional amounts, invalid inputs, value preservation, CSRF protection, escaped AI output, and fallback for missing credentials, connection failures, HTTP errors, and empty responses.
- A fake HTTP response confirmed that all five edited amounts and both calculated totals were sent to Gemini. A separate JavaScript check confirmed that the sample button fills all five fields.
- A live sample request with a configured Gemini key reached the HTTP client and failed at the connection stage. No HTTP status or usable text was returned. Browser verification is pending because the environment could not bind a local server port.

## Gemini fallback fix

The service now accepts dots in model IDs such as `gemini-3.8-flash`. It records a warning with the failure category and HTTP status when available. The fallback continues to show the cash-flow summary.

## Deferred to later chunks

Login, business profiles, saved monthly history, and government scheme matching.
