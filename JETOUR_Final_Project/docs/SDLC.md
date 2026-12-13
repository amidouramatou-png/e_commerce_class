# JETOUR Niamey: Systems Development Life Cycle

Five steps (Laudon & Traver, ch. 4): systems analysis / planning, systems design, building the system, testing, implementation.

## 1. Systems analysis: business objectives, system functionality, information requirements

| Business objective | System functionality | Information requirements |
|---|---|---|
| Display the vehicles | Digital catalog (`all_vehicles.php`, `single_vehicle.php`): search, filters (seats, drive, fuel, max price), sort, photo gallery, tabs | Name, short line and description FR/EN, price, photos, seats, drive, fuel, gearbox, engine, power, features, colours |
| Provide product information | Vehicle database (`vehicles`, `vehicle_photos`) | Stock in Niamey, delay in days, status online / hidden |
| Personalise the offer | Guided chat assistant (`assistant.php`) and "Recommend me a car" request and precise-model request (`vehicle_requests`) | Budget, seats needed, main use, fuel, origin (Benin / China), colour, details; the admin's recommended model, price, import fee, delay, note |
| Execute a transaction | Reservation and payment system (`checkout.php`, Paystack, `payments`, `receipts`) | Deposit % or full price, delivery or collection, paperwork help, totals; card or mobile money; Paystack reference, verified amount and currency, receipt |
| Accumulate customer information | Customer database (`users`) with registration and login | Name, email, phone, city, address, password hash, status, last login and IP |
| Provide after-sale customer support | Order tracking (`track_order.php`, `order_events`), my orders, my requests, contact form (`messages`) | Order reference, each step with its date and note, payments made, balance left |
| Coordinate the journey (supplier links) | Deliveries board and order steps for the admin | Origin, current step (confirmed, at sea to Cotonou, on the road, arrived, ready, handed over) |
| Understand the business | Dashboard and reports (`admin_dashboard.php`, `admin_reports.php`) | Money received, balances to collect, 4 revenue streams, orders per month, best sellers, most viewed, what clients ask for |
| Keep the site secure | Roles, CSRF, lockout, logs (`login_attempts`, `admin_logs`) | Login attempts with IP, admin actions with IP |

## 2. Systems design: architecture and layers

```
Browser (HTML, CSS, JS validation)
   │  GET pages / POST forms (+ CSRF token)
   ▼
views/      Presentation: public pages, views/account (client), views/admin (admin portal), views/layout
actions/    Form handlers: check role, POST and CSRF, then call a controller
controllers/ Business rules: validation, prices and deposit, journey steps, quotes, payment flow
classes/    Data access: prepared SQL statements (mysqli), transactions and row locks
   ▼
MySQL / MariaDB database (13 tables, all named jt_…, so it can share one database with another project)

External services: Paystack API (initialize, verify, webhook) · Gmail SMTP with PHPMailer (emails)
```

## 3. Modules

| Module | Main files |
|---|---|
| Accounts and security | UserController, UserClass, SecurityClass, PasswordReset*, login / register / forgot / reset, admin_setup.php |
| Vehicle catalog | VehicleController, VehicleClass, PhotoHelper, all_vehicles, single_vehicle, admin_vehicles, admin_vehicle_form |
| Requests and quotes | RequestController, RequestClass, request_vehicle, assistant (guided chat, js/assistant.js), my_requests, admin_requests, admin_request |
| Reservation and orders | OrderController, OrderClass, checkout, my_orders, order_detail, admin_orders, admin_order |
| Tracking and deliveries | order_events, timeline, track_order, admin_deliveries |
| Payments and receipts | PaymentController, PaymentClass, PaystackGateway, SimulatedGateway, ReceiptController, payment, payment_status, receipt, admin_payments |
| Admin analytics | AdminController, AdminClass, admin_dashboard, admin_reports, admin_logs |
| Content and contact | SettingsController, MessageController, about, contact, admin_settings, admin_messages |

## 4. Testing

- Automated web tests (curl): catalog, checkout validation, deposit / full payment, stock, receipts, tracking, journey Benin and China, quotes, cancel and refund, payments in cedis by card or Mobile Money, roles, CSRF, settings, vehicle CRUD and photos, suspension (102 checks)
- Paystack tests against a mock Paystack server: redirect, amount ×100, verify, failed, wrong amount, webhook signature, counted once, balance (11 checks)
- Browser test of the assistant: visitor answers, logs in, comes back to the results, sends the request (checked in the database)
- PHPUnit `tests/LoginSpeedTest.php`: login speed and login security

## 5. Implementation

Local XAMPP, then the live server: import `database/jetour.sql`, set `BASE_URL`, `APP_DEBUG` false, create the admin, add the Paystack keys, add the webhook URL (HTTPS).
