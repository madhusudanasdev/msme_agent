# Chunk 5 — Dashboard and local demo

The signed-in dashboard shows the business profile, saved-month summary, working capital findings, and a link to the live subsidy search. It opens the latest saved month by calendar date. The month selector and analysis action use the signed-in owner's saved data. The action plan opens on the selected month's detail page, which links back to that month on the dashboard.

## Run the demo locally

1. Use PHP 8.3 or later with PDO MySQL, Composer, and a local MySQL server. Follow the [README local setup](README.md#local-setup) for the application key and database. Use a local development database for the demo.
2. From the project root, run:

   ```sh
   php artisan config:clear
   php artisan migrate
   php artisan serve --host=127.0.0.1 --port=8000
   ```

3. Open `http://127.0.0.1:8000/register`. Register as **Demo Owner** with a fresh synthetic address such as `msme-demo@example.test` and choose a local password. Use a fresh address on repeat runs or sign in and edit the two existing months.
4. After registration, open **Dashboard** in the navigation. Click **Set up business profile**. Enter **Demo Textiles**, **Maharashtra**, **Manufacturing**, and **Registered** for Udyam status. Save the profile and return to **Dashboard**.
5. Click **Add monthly cash flow** and save September. Return to **Dashboard**, add October, then return again. Enter the amounts without commas. **Load sample data** fills the September amounts, which you can edit for October.

| Field | September 2026 (A) | October 2026 (B) |
| --- | ---: | ---: |
| Opening cash | 40000 | 10000 |
| Cash received | 200000 | 200000 |
| Cash paid | 175000 | 220000 |
| Outstanding customer invoices | 90000 | 90000 |
| Outstanding supplier bills | 60000 | 60000 |
| Expected net cash flow | ₹25,000 | −₹20,000 |
| Expected estimated closing cash | ₹65,000 | −₹10,000 |

6. The dashboard opens October by default. Check the shortfall and negative cash-flow findings. Select September under **Saved month** and click **View month**. Check both expected totals and the outstanding balances of ₹90,000 and ₹60,000.
7. Click **Analyze with Gemini** while September is selected. The working capital action plan appears under the September heading on the saved-month page. **View this month on the dashboard** restores September. If Gemini is unavailable, the page shows the same saved summary and Laravel findings.
8. From the dashboard, click **Open scheme finder**, then **Search government subsidies**. Open a result’s official source link and review the outstanding requirements shown in the finder. Results depend on current official sources and the project’s Groq web search access. See the [live finder setup and verification](CHUNK-4.md).

For live cash-flow analysis, configure `GEMINI_API_KEY` and `GEMINI_MODEL` locally. For the subsidy finder, configure `GROQ_API_KEY` and optionally `GROQ_SUBSIDY_MODEL`. The dashboard, month selector, and record saving work without a Gemini key. Use the synthetic profile and figures above for live requests.

## Verification at the end of Chunk 5

See [Chunk 4](CHUNK-4.md#verification) for checks on the subsequent live finder update.

- **Laravel and MySQL.** The complete suite passed with 25 tests and 286 assertions. Dashboard coverage includes authentication, both empty states, default selection by calendar date, both example totals, month switching, and cross-owner isolation.
- **Simulated API.** Loading the dashboard, switching months, and saving both examples sent zero Gemini requests. The working capital POST sent the selected month's figures and preserved its summary and findings after a simulated HTTP 503. The scheme finder tests verified the limited payload and preserved the results and official link after a failure.
- **Browser.** Headless Chrome completed registration and profile setup, saved both months, switched from October to September, checked the selected month on the plan page, and opened the scheme finder with the ZED link and outstanding checks.
- **Live API.** The scheme explanation returned text through the finder. The working capital action first returned HTTP 503 and displayed its fallback. A second explicit click through the demo returned a plan for September.
