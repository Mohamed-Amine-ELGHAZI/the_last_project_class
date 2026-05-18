# 🚌 Bus Management API — Laravel 11

A full-featured REST API for a Bus Management Web App built with Laravel 11 + Sanctum.

---

## Tech Stack

- **Laravel 11** — Framework
- **Laravel Sanctum** — Token-based API authentication
- **API Resources** — Consistent JSON responses
- **Database Notifications** — In-app & email alerts
- **Laravel Scheduler** — Automated card expiry notifications
- **Soft Deletes** — Safe record deletion

---

## Installation

```bash
# 1. Install dependencies
composer require laravel/sanctum

# 2. Publish Sanctum config
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# 3. Add HasApiTokens to User model
#    use Laravel\Sanctum\HasApiTokens;

# 4. Run all migrations
php artisan migrate

# 5. Register command in console.php (or it auto-discovers via Commands/)
php artisan cards:notify-expiry   # test manually

# 6. Start the scheduler (add to cron or run locally)
php artisan schedule:work
```

---

## Project Structure

```
app/
├── Console/Commands/
│   └── SendCardExpiryNotifications.php   # Daily cron: notify expiring cards
├── Http/Controllers/Api/
│   ├── AuthController.php                # Register / Login / Logout / Me
│   ├── BusController.php                 # Bus CRUD + location + occupancy + ETA
│   ├── TicketController.php              # Ticket purchase + QR scan + pricing
│   ├── RouteAlertController.php          # Alerts CRUD + passenger notification
│   ├── LostItemController.php            # Lost & Found CRUD + claim
│   ├── PricingRuleController.php         # Dynamic pricing rules + preview
│   ├── DriverRatingController.php        # Rating submit / update / delete
│   └── SubscriptionCardController.php   # Card create / top-up / renew
├── Http/Resources/                       # API Resources (JSON transformers)
├── Models/                               # Eloquent Models
└── Notifications/
    ├── CardExpiryNotification.php        # Mail + DB: card expires in 2 days
    └── RouteChangedNotification.php      # Mail + DB: route change alert

database/migrations/
├── ..._create_buses_table.php
├── ..._create_routes_table.php
├── ..._create_tickets_table.php
├── ..._create_route_alerts_table.php
├── ..._create_lost_items_table.php
├── ..._create_pricing_tables.php
├── ..._create_driver_ratings_table.php
└── ..._create_subscription_cards_table.php
```

---

## API Reference

All protected routes require:
```
Authorization: Bearer {token}
```

### Authentication

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register` | Register a new user |
| POST | `/api/auth/login` | Login and receive token |
| POST | `/api/auth/logout` | Revoke current token |
| GET  | `/api/auth/me` | Get authenticated user |

---

### 1. Bus Tracking & Capacity

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/buses` | List all buses (filter by status, route_id) |
| POST   | `/api/buses` | Create a bus |
| GET    | `/api/buses/{id}` | Get bus details + features + capacity |
| PUT    | `/api/buses/{id}` | Update bus |
| DELETE | `/api/buses/{id}` | Soft-delete bus |
| PATCH  | `/api/buses/{id}/location` | Update real-time GPS coordinates |
| GET    | `/api/buses/{id}/eta?dest_lat=&dest_lng=` | Get ETA to a destination |
| PATCH  | `/api/buses/{id}/occupancy` | Update current passenger count |

**Sample: Update Location**
```json
PATCH /api/buses/1/location
{
  "latitude": 33.9911,
  "longitude": -6.8532
}
```

**Sample: ETA Response**
```json
{
  "success": true,
  "data": {
    "estimated_minutes": 12,
    "estimated_arrival": "2024-06-01T10:12:00+00:00",
    "current_location": { "latitude": 33.99, "longitude": -6.85 }
  }
}
```

---

### 2. Ticketing System

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/tickets` | List user's tickets |
| POST   | `/api/tickets` | Purchase ticket (auto-generates ID + QR token) |
| GET    | `/api/tickets/{id}` | Get ticket details |
| DELETE | `/api/tickets/{id}` | Cancel ticket |
| POST   | `/api/tickets/scan` | Validate QR token (scan at gate) |
| POST   | `/api/tickets/{id}/rate` | Rate the driver after trip |

**Sample: Purchase Ticket**
```json
POST /api/tickets
{
  "bus_id": 1,
  "route_id": 2,
  "origin_stop": "City Centre",
  "destination_stop": "Airport",
  "valid_hours": 4
}
```
Response includes `ticket_id` (e.g. `TKT-2024-XK9MPLRQ`) and `qr_token` for QR generation.

---

### 3. Route Alerts

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/route-alerts` | List active alerts |
| POST   | `/api/route-alerts` | Create alert + notify passengers |
| GET    | `/api/route-alerts/{id}` | Alert details |
| PATCH  | `/api/route-alerts/{id}/resolve` | Mark alert resolved |
| DELETE | `/api/route-alerts/{id}` | Delete alert |

**Alert Types:** `route_change`, `delay`, `cancellation`, `detour`
**Severities:** `info`, `warning`, `critical`

Pass `"change_route": true` to also update the bus's assigned route.

---

### 4. Lost & Found

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/lost-items` | List (filter by status, category, bus_id, search) |
| POST   | `/api/lost-items` | Report a lost item (supports image upload) |
| GET    | `/api/lost-items/{id}` | Item details |
| PUT    | `/api/lost-items/{id}` | Update item |
| DELETE | `/api/lost-items/{id}` | Delete (soft) |
| POST   | `/api/lost-items/{id}/claim` | Claim a found item |

**Categories:** `electronics`, `clothing`, `bag`, `document`, `other`
**Statuses:** `lost` → `found` → `claimed` → `closed`

---

### 5. Dynamic Pricing

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/routes/{id}/pricing-rules` | List rules for a route |
| POST   | `/api/routes/{id}/pricing-rules` | Add a pricing rule |
| PUT    | `/api/pricing-rules/{id}` | Update rule |
| DELETE | `/api/pricing-rules/{id}` | Delete rule |
| GET    | `/api/routes/{id}/pricing-preview` | Preview current price |

**Rule Types:** `peak_hours`, `off_peak`, `weekend`, `holiday`, `surge`

**Sample Rule** (50% surge Mon–Fri 7–9am):
```json
{
  "rule_type": "peak_hours",
  "multiplier": 1.5,
  "fixed_addition": 0,
  "start_time": "07:00",
  "end_time": "09:00",
  "applicable_days": [1, 2, 3, 4, 5],
  "priority": 10
}
```

---

### 6. Driver Ratings

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/drivers/{id}/ratings` | Driver's ratings + stats |
| POST   | `/api/tickets/{id}/rate` | Submit rating for completed trip |
| PUT    | `/api/ratings/{id}` | Update your rating |
| DELETE | `/api/ratings/{id}` | Remove your rating |

**Tags:** `on_time`, `safe_driving`, `friendly`, `clean_bus`, `professional`
**One rating per ticket. Must be a `used` ticket.**

---

### 7. Subscription Cards

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET    | `/api/subscription-cards` | List user's cards |
| POST   | `/api/subscription-cards` | Create card (monthly/quarterly/annual) |
| GET    | `/api/subscription-cards/{id}` | Card details + top-up history |
| DELETE | `/api/subscription-cards/{id}` | Deactivate card |
| POST   | `/api/subscription-cards/{id}/top-up` | Add balance |
| POST   | `/api/subscription-cards/{id}/renew` | Extend expiry |

**Expiry Notification:** Automatically triggered by the daily scheduler
(`php artisan cards:notify-expiry`) for cards expiring in exactly 2 days.
Notification is sent once (tracked by `expiry_notified` flag).

---

## Notification Channels

Both notifications use `mail` and `database` channels.

| Notification | Trigger |
|---|---|
| `CardExpiryNotification` | Scheduler runs daily; fires for cards expiring in 2 days |
| `RouteChangedNotification` | Any time a `RouteAlert` is created |

Read in-app notifications via Laravel's standard notifications endpoint or
query the `notifications` table directly.

---

## Cron Setup

Add to your server crontab:
```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler will run `cards:notify-expiry` every day at **08:00**.
"# the_last_project_class" 
