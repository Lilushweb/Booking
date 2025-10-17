<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Booking app (Laravel + Vue Inertia)

### DB schema
- services: `id`, `name`, timestamps
- service_variants: `id`, `service_id` (FK), `name`, `duration_minutes`, timestamps
- service_schedules: `id`, `service_variant_id` (FK), `weekday` (1=Mon..6=Sat), `start_time`, `end_time`, timestamps
- bookings: `id`, `service_variant_id` (FK), `customer_name`, `customer_phone`, `date`, `start_time`, `end_time`, timestamps

Relations:
- `Service hasMany ServiceVariant`
- `ServiceVariant belongsTo Service, hasMany ServiceSchedule, hasMany Booking`
- `ServiceSchedule belongsTo ServiceVariant`
- `Booking belongsTo ServiceVariant`

### Availability rules
- Working window per variant: Mon–Sat 10:00–20:00 (Europe/Moscow). Sunday disabled.
- Slot length: `duration_minutes` of variant + 30 minutes.
- Slot is available if it fits into working window and does not overlap any existing booking for the same variant/date.

### Race condition handling
Bookings are created inside a DB transaction with row-level locks:
1. Begin transaction.
2. Load existing bookings for the variant and date with `lockForUpdate()`.
3. Check overlap with requested interval.
4. If no overlap, insert the booking and commit; otherwise return 409.

### Seeded data
- Services: «Поездка на квадроцикле» (variants 30, 60), «Тур на эндуро» (variants 60, 120)
- Pre-occupied slots per spec for October 16–17 of current year (Moscow time)

### Endpoints
- `GET /` Inertia page to choose service/variant, pick a day in current week, and see slots.
- `GET /api/week?date=YYYY-MM-DD` returns current week days (Mon..Sun); Sunday marked disabled.
- `GET /api/variants/{variant}/slots?date=YYYY-MM-DD` returns available times for given day.
- `POST /api/variants/{variant}/book` with JSON `{date,time,customer_name,customer_phone}` creates booking if available.

### Local run
1. `cp .env.example .env` and set `APP_TIMEZONE=Europe/Moscow` if missing.
2. `php artisan key:generate`
3. `php artisan migrate --seed`
4. `npm install --legacy-peer-deps && npm run dev` (or `npm run build`)
5. Open app at `/`.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
