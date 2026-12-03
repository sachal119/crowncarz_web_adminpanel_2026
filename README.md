<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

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

## Firebase bandwidth changes (December 2026)

The admin panel and admin API now query open booking status ranges for dispatch,
retaining overdue/custom-status jobs without downloading completed history. Live
search shares the open-job result for five seconds; service booking writes invalidate
that search cache. Individual booking, payment and location reads remain uncached.

Create/edit booking reference lists, surcharge/parking lookups, driver/vehicle/account
lists and the address-search key use a 60-second server cache across the applications.
The booking form receives its location lists with the HTML instead of downloading them
again from Firebase in the browser. Writes through FirebaseService invalidate reference
caches; direct SDK writes or writes from another application can take up to 60 seconds
to appear in these reference lists. Dispatch still verifies the driver/booking leaf.

The web panel's exact phone/email history lookup and legacy booking ID/reference
fallback use indexed queries. Chat starts with 100 messages, provides a Load older
messages button, and detaches the previous chat listener when switching drivers.
Dashboard driver subscriptions pause in hidden tabs. Moving GPS updates enforce a
five-second minimum even when displacement exceeds 25 metres.

### Deployment order

1. Merge the following indexes into the **currently deployed** RTDB rules, preserving
   existing permissions and other indexes: `bookings/status`, `bookings/phone_no`,
   `bookings/email`, `bookings/id`, `bookings/ref_no`, and `payments/booking_id`.
   Use `.indexOn` at the corresponding collection. The three local rules files have
   different permission policies: do not overwrite production rules with one of them
   solely to install indexes. Index-only edits are included in the local rules files.
2. Deploy changed source files, including the new `FirebaseReadOptimization` trait,
   to each corresponding application. Use a persistent Laravel cache store (file,
   database or Redis), not `array`/`null`; multiple application servers should share
   the cache where possible. Clear compiled views using `php artisan view:clear`.
3. Check create/edit booking, fare and parking fees, previous-booking lookup, dispatch,
   live search, payment callbacks, chat switching/older messages and tab hide/restore.
   Do not use live paid bookings or messages for automated checks.
4. Compare seven comparable days of RTDB downloads against the pre-deployment baseline,
   alongside bookings, active drivers and staff tab-hours. Capture a representative
   profile with `firebase database:profile --project crown-carz --duration 300`.
   The profiler attributes operations/payloads; it does not measure all billed overhead.
   Use the billing/download dashboards for actual savings.

These changes do not migrate or delete data. Historical reports, the admin API's legacy
fuzzy phone lookup and some full driver-profile subscriptions remain. Removing those
requires normalized lookup indexes or a compact driver-summary model, and verifying
MySQL history completeness before switching historical reads. No percentage saving is
claimed until production measurements are available.

### Focused validation

Run the new `FirebaseReadOptimizationTest` in each application. The admin panel also
has `BookingBandwidthTest` and `node --test tests/js/chat-bandwidth.test.cjs` for booking
form rendering, exact lookup, chat listener cleanup and dashboard listener lifecycle.
The website needs its own Composer dependencies installed before its PHPUnit test can
run. Existing PHP 8.5 dependency deprecations are separate from these changes.
