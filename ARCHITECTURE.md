# Architecture Notes

## Request flow

```text
WhatsApp private link
        |
        v
/p/{public_token}
        |
        +--> Laravel loads Client + Product + Presentation + enabled Sections
        |
        +--> One-page Blade presentation
                 |
                 +--> section views / active time
                 +--> buttons / credentials / video / URL events
                 +--> 20-second live heartbeat
                          |
                          v
                 POST /p/{token}/track
                          |
                          +--> presentation_sessions
                          +--> presentation_events
                          +--> engagement score
```

## MVC and reusable code

Controllers are split by module. Models are split by business domain. Views are split by module. Shared behavior is kept in services/components rather than copied into controllers.

- `AccessService` — salesperson ownership enforcement
- Roles: `roles` table (name, slug, `menus`, status); `users.role` holds the slug. `App\Support\AdminMenu` is the single list of menus and their route names, read by the sidebar, the role form and the `menu` middleware (`EnsureMenuAccess`). A new admin route must be added there, otherwise only admins can open it. `admin` always has every menu and cannot be changed; the Roles page is admin only. Menus decide which pages open; which records a non-admin sees is still ownership (`AccessService`, policies), also on Smart Links Overview
- `RoleAssignmentService` — which users a person may manage and which roles they may give; a non-admin never reaches an admin or menus they do not have
- `UploadService` — sanitized `public/upload` storage
- Smart Page design: one template, `designs/proposal.blade.php` (assets in `public/smart-templates/proposal`). Dynamic: business, company, contact name, date, reference, website demo, the four answers, the opportunity text (`opportunity`), two prices, footer menu. The rest is static text. Section links scroll without changing the URL. Header and footer show `logo.webp`
- `SmartPagePreviewService` — HTML page (private storage, served sandboxed at `/{link}/{business-name}/website-demo`; the older `/{link}/html/view` redirects) or link shown in the website demo; one is required and the HTML page wins. `LinkEmbedChecker` decides if a link can show inside the page
- `WhyChooseUs` — "Why Choose Us" footer link: opens the page written in Settings (`/why-choose-us`, setting `why_choose_us_page`), else setting `why_choose_us_url`; both empty hides it. The Settings page for it is switched off for now (commented in `AdminMenu` and `routes/web.php`)
- `ClientReview` — client review written in Settings (setting `client_review`), shown in the "Client perspective" block of the client page; empty hides the block
- `BookingSlots` — meeting days, hours, slot length, break and closed dates from Settings > Booking Slots (setting `booking_slots`; nothing saved means Monday to Friday, 11 AM to 6 PM, 30 minutes). Used by the admin form, the booking popup and `BookingRequest`. A booked slot, or one that has passed today, is hidden from all clients: the popup asks `/{link}/book/taken` (times only) when it opens and when a date is picked
- Bookings: `BookMeeting` locks the `booking_slots` row so one slot gets one booking, saves to `smart_bookings` (Client Meetings), then `BookingNotifier` sends WhatsApp messages to the client and to setting `booking_alert_whatsapp` (our numbers, separated by commas; also in Company Settings)
- `BookingMessages` — the two message texts (settings `booking_message_client`, `booking_message_alert`), edited in Settings > WhatsApp Scan QR; defaults live in the class and are used while nothing is saved. Words replaced: `{name}`, `{business}`, `{whatsapp}`, `{date_time}`, `{link}` (the client's smart link); the form refuses any other `{word}`
- `WhatsAppService` — client for the separate WhatsApp scan service on the VPS (`WHATSAPP_SCAN_BASE_URL`, `WHATSAPP_SCAN_API_KEY`); its QR code shows in Settings > WhatsApp Scan QR, with Refresh (check again), Restart (reconnect, keeps the login) and Logout (removes the login, new QR code). One service holds one number
- Browser notifications (standard Web Push, no Firebase): the page's tracking events call `ProposalViewNotifier`, which sends after the response to the prospect's salesperson and all admins (`PushRecipientRepository`, checked at send time). `ClientVisitWindow` decides a new visit: a page opened after 30 minutes without any client activity (`smart_links.client_active_at`). Devices are in `push_subscriptions`, tied to the session by `PushDevice` so logout removes them. Keys: `php artisan push:keys`, `VAPID_*` in `.env`; empty keys switch it all off. Browser side: `push-notifications.js`, `sw.js`, `manifest.json` (needed for iPhone)
- `SmartLinkRepository` — query for All Smart Links (`/admin/smart-links`), the only place with Edit Details, Edit Page Content and Delete. My Prospects is for activity and intent score
- Client address: `Prospect::ADDRESS_FIELDS` (address, area, city, landmark, district, state, pincode), which replaced `location`
- `prospects.offer` has no form input any more; saved values still show on All Smart Links and the prospect page
- Website and Instagram audits were removed from the prospect page; their saved rows stay in the database. The Instagram Session page is switched off for now (commented in `AdminMenu` and `routes/web.php`)
- Private API for our own apps (`/api/v1`, `routes/api.php`, [docs/private-api.md](docs/private-api.md)): `PublishProposal` creates or updates a proposal by `prospects.external_id`, `ApiProposalRepository` and `EventFeedRepository` read engagement. They only reach prospects with an `external_id`; the first active admin owns those
- `CsvService` — reusable streaming import/export
- `AnalyticsService` — event/session tracking + scoring
- `PresentationBuilderService` — public token/reference + default sections
- Blade components — data tools/status badges

## Shared-hosting design decisions

- `SESSION_DRIVER=file`
- `CACHE_STORE=file`
- `QUEUE_CONNECTION=sync`
- AJAX polling for live visitors
- no daemon process
- no WebSocket server
- no Redis dependency
- no cron dependency for core functions
- static CSS/JS from `/public`

This makes the first version deployable on common cPanel hosting while preserving a clean path to Redis/queues/WebSockets later if traffic grows.
