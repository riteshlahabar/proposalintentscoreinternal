# Private API

For our own apps. JSON, `Authorization: Bearer <token>`, 120 requests a minute.
It reaches only proposals created through it.

## POST /api/v1/proposals
```json
{"external_id": "lead-123", "business_name": "Bark & Bath",
 "essentials_price": 15500, "plus_price": 125000, "html_page": "<!DOCTYPE html>..."}
```
- Those five are required. `external_id`: letters, numbers, `. _ -`, max 100.
- **Prices: whole rupees**, not paise (15500 = ₹15,500).
- `html_page`: text, max 5 MB.
- Optional: contact_name, website, email, phone, industry, address, area, city, landmark, district, state, pincode, opportunity, personalized_message, answers {offer, serve, value, goal}.

201 new, 200 already there:
```json
{"data": {"id": 37, "external_id": "lead-123", "reference": "TK-0035", "url": "https://.../35/bark-bath"}}
```
Same data again changes nothing. Changed data replaces all fields: one left out is emptied. A new business name changes the end of `url`; the old link still opens.

## GET /api/v1/proposals/{external_id}
The above plus status (published, draft, inactive, deleted), intent_score, intent_level, visits, repeat_visits, active_seconds, section_seconds {pricing: 16}, cta_clicks, bookings [{name, whatsapp, starts_at}], last_activity_at.

## GET /api/v1/events?after=
```json
{"data": [{"id": "event-9", "external_id": "lead-123", "type": "cta_clicked", "section": null,
  "label": "Book a meeting", "duration_ms": null, "booking": null, "occurred_at": "2026-12-23T09:01:00+05:30"}],
 "next_after": "9-0", "has_more": false}
```
Start without `after`, then send `next_after` back unchanged. Bookings have type `meeting_booked`. New events appear after 5 seconds.

## Errors
401 token, 404 unknown id, 409 deleted in the portal, 422 `errors` per field, 429 too many.

## Token
`php -r '$t=bin2hex(random_bytes(32)); echo "Token: $t\nPRIVATE_API_TOKEN_HASH=".hash("sha256",$t)."\n";'`

Token goes to the calling app, the hash line to this app's `.env`. Empty hash = API closed.

## Deploy
`git pull && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache`

PHP `post_max_size` must be 8M or more.
