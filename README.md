# ParcelMS - Parcel Delivery Management System

A complete parcel delivery management system built with **native PHP**, **MySQL**,
**vanilla JavaScript**, and **AJAX**. No frontend frameworks, no PHP frameworks,
no Bootstrap - everything is hand-built.

## Features

**Admin**
- Dashboard with live stats (total/online/offline riders, total/delivered/pending parcels)
- Real-time rider location tracking on an interactive map (Leaflet + OpenStreetMap)
- Route history replay per rider/date
- Parcel management: create, edit, delete, assign rider, auto-generated tracking numbers
- Search & filter riders and parcels
- View delivery proof photos and full status history per parcel
- Activity log viewer
- Reports (per-rider delivery performance over a date range)

**Delivery Rider**
- Secure login/logout, session-based auth
- Online/Offline toggle - GPS location is pushed to the server every 15 seconds
  (via `navigator.geolocation.watchPosition` + a send interval) while online
- View assigned parcels, update status (Pending / Out for Delivery / Delivered / Failed)
- Camera capture (or gallery upload) for proof-of-delivery photos, auto-compressed
  server-side with GD before saving
- Delivery remarks
- Delivery history
- Profile management (contact info, vehicle info, avatar, password change)

## Tech Stack

- PHP 8+ (native, PDO + prepared statements, no framework)
- MySQL / MariaDB
- HTML5 / CSS3 (hand-written, responsive, mobile-first)
- Vanilla JavaScript + `fetch()` for AJAX
- Leaflet.js + OpenStreetMap tiles for the map (free, no API key required)

## Folder Structure

```
parcel-system/
├── admin/                  Admin-facing pages
│   ├── includes/           head/sidebar/header/footer partials
│   ├── index.php           Dashboard
│   ├── riders.php
│   ├── parcels.php
│   ├── tracking.php        Live map + route replay
│   ├── reports.php
│   └── activity_logs.php
├── rider/                  Rider-facing pages
│   ├── includes/
│   ├── index.php           Assigned parcels
│   ├── history.php
│   └── profile.php
├── api/                    All AJAX endpoints (JSON in/out)
│   ├── login.php / logout.php
│   ├── update_location.php     GPS ping
│   ├── toggle_status.php       online/offline
│   ├── get_parcels.php / get_parcel_detail.php
│   ├── parcel_create.php / parcel_edit.php / parcel_delete.php
│   ├── assign_parcel.php
│   ├── update_parcel_status.php
│   ├── upload_proof.php        photo upload + compression
│   ├── get_riders.php / get_rider_locations.php
│   ├── dashboard_stats.php / get_reports.php / get_activity_logs.php
│   └── update_profile.php
├── includes/                Shared backend code
│   ├── bootstrap.php        loads config/db/helpers on every page
│   ├── functions.php        helpers (sanitize, tracking no., badges, logging...)
│   ├── auth.php              require_login / require_role guards
│   └── csrf.php              CSRF token helpers
├── config/
│   ├── database.php         PDO connection (singleton)
│   └── config.php           constants, session hardening
├── assets/
│   ├── css/style.css        entire UI styling, no framework
│   ├── js/
│   │   ├── main.js          toast, modal, AJAX wrapper, debounce
│   │   ├── tracking.js      rider GPS watch/send loop
│   │   ├── rider.js         rider dashboard logic
│   │   ├── admin.js         admin dashboard/parcels/riders/logs logic
│   │   └── tracking_map.js  Leaflet live map + route replay
│   └── uploads/proofs/      uploaded delivery photos (writable)
├── database/schema.sql      full schema + seed data
├── index.php                Login page
└── api/logout.php
```

## Database Tables

`users`, `riders`, `parcels`, `parcel_status_history`, `rider_locations`,
`delivery_photos`, `activity_logs` - see `database/schema.sql` for full definitions,
foreign keys and indexes.

## Setup

1. Create the database and import the schema:
   ```
   mysql -u root -p < database/schema.sql
   ```

2. Edit `config/database.php` with your MySQL credentials (host/db/user/pass).

3. Edit `config/config.php` and set `BASE_URL` to match where you deployed the
   project (e.g. `/parcel-system` if serving from a subfolder, or `''` if it's
   the web root).

4. Make sure `assets/uploads/proofs/` is writable by the web server:
   ```
   chmod -R 755 assets/uploads
   ```

5. Point your web server (Apache/Nginx/PHP built-in server) document root at
   this folder. For quick local testing:
   ```
   php -S localhost:8000
   ```

6. Visit `index.php` and log in with a seed account (password for all: `password123`):
   - Admin: `admin@parcelms.com`
   - Rider: `ahmad@parcelms.com` or `siti@parcelms.com`

## Security Notes

- Passwords are hashed with `password_hash()` / verified with `password_verify()`.
- All database queries use PDO prepared statements.
- Every state-changing AJAX request is protected by a per-session CSRF token
  (sent via the `X-CSRF-Token` header or a hidden `csrf_token` field).
- Role-based guards (`require_role`, `require_role_ajax`) gate every admin/rider
  page and endpoint.
- Uploaded images are validated by real MIME type (not just extension) and
  re-encoded through GD, which also strips anything not valid image data.
- Session cookies are `httpOnly` + `SameSite=Lax`; session ID is regenerated on login.

## Notes on GPS Tracking

The rider browser uses `navigator.geolocation.watchPosition()` to keep the most
recent coordinate in memory, and a `setInterval` sends that coordinate to
`api/update_location.php` every `LOCATION_UPDATE_INTERVAL` seconds (default 15,
configurable in `config/config.php`). The admin's live map polls
`api/get_rider_locations.php` every 15 seconds and shows each rider's latest
position. Riders who haven't sent a ping in `RIDER_ONLINE_TIMEOUT` seconds
(default 90) are automatically treated as offline the next time the riders list
is loaded.
# parcel_system
# parcel_system
# parcel_system
