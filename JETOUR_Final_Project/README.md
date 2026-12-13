# JETOUR – E-Commerce Platform (Final Project)

**Student:** Ramatou Amidou
**Business partner:** JETOUR showroom, Niamey (Niger)
**Live website:** http://169.239.251.102:442/~ramatou.amidou/e_commerce_class/JETOUR/ 


## About the project
JETOUR is a new car showroom in Niamey that sells Jetour vehicles. Some models are sourced from Benin, and customers could not see vehicles online, reserve them or know when their vehicle would arrive. This website lets customers browse vehicles, reserve and pay online, request models not in the showroom, and track their order from Benin to Niamey.

## Main features
- Vehicle catalogue with search, filters, photos and specifications
- Customer accounts: register, then log in (one login for clients and the admin)
- Reservation with a deposit or full price, payment by card or mobile money (Paystack), receipts
- Special requests and "Recommend me a car" assistant, with quotes from JETOUR
- Order tracking step by step, with an email at each step
- Cancellation request for paid orders, terms and privacy pages, WhatsApp contact
- Admin portal: dashboard, vehicles (add / edit / delete), orders, deliveries, requests, payments, customers, messages, reports, settings, activity log

## Technologies
PHP 8.1 (MVC: classes, controllers, actions, views) · MySQL / MariaDB · HTML, CSS, JavaScript (no framework) · PHPMailer · Paystack API · Apache on the school server

## Database
`database/jetour.sql` – 13 tables, all starting with `jt_`.

## How to install
1. Upload the folder to the server and import `database/jetour.sql` with phpMyAdmin.
2. Fill in `core/db_cred.php` with the database user and password (left empty here on purpose).
3. Create the admin once with `admin_setup.php`

## Security
Prepared statements, password hashing, CSRF tokens, PHP validation on every form, account lockout, owner checks on every order and receipt, no folder listing, Paystack payment verified on the server.
