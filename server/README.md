# BuddyTech quote form backend

The static GitHub Pages quote form POSTs JSON to the dedicated Cloudflare Worker `buddytech-enquiries` at /quote. The Worker checks the site's origin, request shape and Turnstile token (including hostname/action), then sends a text email through the existing Cloudflare Email Service binding. It returns success only after email sending resolves. The frontend also includes a honeypot and loading/error/success states.

Runtime configuration (Cloudflare dashboard):
- Binding: EMAIL (Email Service, free verified-recipient delivery)
- Secret: TURNSTILE_SECRET (server-side verification secret)
- Secret: QUOTE_TO (existing verified inbox backing contact@buddytechapps.com)
- Managed Turnstile widget restricted to buddytechapps.com; public site key is in assets/quote.js. Action: quote.

Never commit real secrets or recipient configuration. Deploy server/quote-worker.js to the existing Worker via its code editor; preserve bindings and secrets. No DNS/routing changes are needed. Test with a labelled non-sensitive synthetic enquiry on the published website and confirm actual inbox receipt.
