# Chunk 4 — Live government subsidy search

Sign in, save a business profile, and open **Find Government Schemes**. Click **Search government subsidies** to start a live search. Groq receives the saved state or union territory, sector, and Udyam registration status. Missing values are sent as `Unknown`. Opening the finder or dashboard sends zero AI requests.

Set `GROQ_API_KEY` in the server environment. The finder calls Groq's Chat Completions API with the required `browser_search` tool and reads the plain-text response. `GROQ_SUBSIDY_MODEL` defaults to `openai/gpt-oss-20b`. Cash-flow analysis uses the existing Gemini configuration. [Groq Browser Search documentation](https://console.groq.com/docs/tool-use/built-in-tools/browser-search)

The finder displays up to three potential matches. It requires a direct HTTPS link to a government HTML page on a `gov.in` or `nic.in` host. It checks that the supplied benefit text appears on that page before showing the match. The link appears alongside the benefit, and each result includes outstanding eligibility checks. Confirm the current application window with the scheme administrator.

## Verification

- **Simulated API.** The full Laravel suite passed with 27 tests and 288 assertions. Coverage includes the Groq request and disclosed fields, owner isolation, no requests on page load, verified and unsupported source text, empty responses, API failures, and rate limits.
- **Live API.** One search for a synthetic registered manufacturer in Maharashtra returned HTTP 200. Two linked government pages each returned HTTP 200 and contained the displayed benefit text. This verified the benefit descriptions. Current application windows were not verified. [Package Scheme of Incentives 2019](https://msme.maharashtra.gov.in/scheme/package-scheme-of-incentives-psi-2019/) · [Credit Linked Capital Subsidy Scheme](https://msme.maharashtra.gov.in/scheme/credit-linked-capital-subsidy-scheme-for-technology-upgradation-clcss-clcss-tus/)
