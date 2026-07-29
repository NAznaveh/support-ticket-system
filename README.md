# Support Ticket System (WordPress)

A lightweight, zero-cost WordPress support ticketing plugin built for [MDN Academy](https://mdn.academy), an online language-learning platform. Built as a self-hosted alternative to paid SaaS chat widgets (Tidio, Crisp, etc.) after discovering that most hosted chat services are unreliable when accessed from restricted networks.

## The problem

The site needed a support widget where:
- A keyword-matching bot answers common questions instantly (license activation, course access, refunds, etc.)
- If the bot can't help, the conversation escalates to a human agent — asynchronously, not real-time (the support team isn't always online)
- Zero recurring cost — no third-party API fees, no hosted SaaS subscription
- Works reliably on a shared host in a region where foreign SaaS chat widgets are sometimes unreachable

## How it works

```
User sends a message
   ↓
Keyword matcher scores it against admin-defined FAQ entries
   ↓
   Match found?
   ├─ Yes → Bot answers instantly, user can mark "resolved" or "still need help"
   └─ No  → Ticket queued for a human agent (no polling, no WebSocket — checked on next page load)
```

- **Persistence across sessions** — if a user leaves and comes back, their open ticket (or a closed one from the last 72 hours) reloads automatically instead of starting a new conversation.
- **Floating chat launcher** — a draggable, Intercom-style widget injected site-wide via `wp_footer`, not a full-page redirect.
- **Admin panel** — ticket inbox with reply form, plus a simple FAQ manager (keyword list → answer) editable without touching code.
- **No AI/API dependency** — pure keyword scoring, so it has zero marginal cost per conversation. (Architected so a smarter matching backend, e.g. an LLM API, could be swapped in later without changing the surrounding structure.)

## Stack

Plain PHP (OOP, no framework), `$wpdb` for storage (3 custom tables: tickets, messages, FAQs), vanilla jQuery + `admin-ajax.php` for the frontend — deliberately dependency-light to run on modest shared hosting.

## Structure

```
support-ticket-system/
├── support-ticket-system.php     # Plugin bootstrap, hooks, shortcode
├── includes/
│   ├── class-db-setup.php        # Table creation on activation
│   ├── class-faq-matcher.php     # Keyword scoring logic
│   ├── class-ticket-handler.php  # AJAX endpoints (send, resolve, escalate, active-ticket lookup)
│   └── class-admin-panel.php     # Ticket inbox + FAQ management UI
├── templates/
│   ├── chat-widget.php           # Core chat markup
│   └── float-widget.php          # Floating launcher + draggable panel
└── assets/
    ├── chat-widget.js / .css
    └── float-widget.js / .css
```

## Not included

Melipayamak/SMS integration lives in a separate plugin ([otp-login](../otp-login)) — this repo is purely the ticketing system.

## License

MIT
