# stockflow_count

A new Flutter project.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Lab: Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Cookbook: Useful Flutter samples](https://docs.flutter.dev/cookbook)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.

## Backend login

The API connection lives in `lib/services/api_service.dart`. Its development URL
is `http://192.168.0.157:8000/api`. To use another server:

```bash
flutter run --dart-define=API_BASE_URL=https://your-server.example/api
```

For the local backend, run Laravel with `php artisan serve --host=0.0.0.0
--port=8000` from `webapplication_laravel` (on one line), and connect the phone and
computer to the same network. Android debug builds allow HTTP for local testing;
use an HTTPS URL for release builds.

Sign in with the email and password of an active user who also has an active
StockFlowKP Team membership. New team accounts start with password `12345678`. Members can reset it through the
Super Admin team's **Send password link** action, using the configured mailer.
The app uses `/stock-count/login`, `/stock-count/me`, and `/stock-count/logout`.
Tokens are saved in secure storage and checked with the backend on startup.
The dashboard loads assigned projects and the member's counting role. Supervisors
and admins can use **+ → Create project**, select a client/branch, and then
**Assign** active team members with a project role and create/edit/count
permissions. Open an existing project to update assignments. These operations
require a backend connection; offline project creation is not supported.


## Products and counting

Open an assigned project to use Overview, Team and Products. Supervisors with the
project's create-products permission can use **Add product**, enter a name, unit,
barcode/SKU and optional brand/category/prices. Barcode scanning needs camera
permission; manual entry is available. Products are staging records and never
change official stock.

Use **Start Counting** to scan or search registered temporary products, enter a
quantity and optional project zone, then **Save Count**. Search is sent to the
backend; product browsing shows up to 30 results instead of downloading the full
catalog. Duplicate barcodes require choosing the intended product.

Project Summary shows actual registered/counted products, quantity and member
contribution. Progress describes products known to this project, not the client's
entire catalog. Supervisors can explicitly complete the project, which closes
staging writes without posting inventory. CSV summary is copied to the clipboard.

These screens currently require connectivity. Failed saves preserve the exact
UUID/payload for retry while the form remains open; they are not a persistent
SQLite offline outbox. Native camera behavior still needs testing on the device.
