-- JETOUR database
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS jt_messages, jt_receipts, jt_payments, jt_order_events, jt_orders, jt_vehicle_requests, jt_vehicle_photos, jt_vehicles,
                     jt_settings, jt_password_resets, jt_login_attempts, jt_admin_logs, jt_users;

SET FOREIGN_KEY_CHECKS = 1;

-- Users
CREATE TABLE jt_users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL,
    phone          VARCHAR(20)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('client','admin') NOT NULL DEFAULT 'client',
    city           VARCHAR(80)  NULL,
    address        VARCHAR(255) NULL,
    status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
    failed_logins  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until   DATETIME NULL,
    last_login_at  DATETIME NULL,
    last_login_ip  VARCHAR(45) NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- one admin only
    admin_lock     TINYINT AS (IF(role = 'admin', 1, NULL)) STORED,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_one_admin (admin_lock),
    CONSTRAINT jt_chk_users_email CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicles
CREATE TABLE jt_vehicles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80)  NOT NULL,
    slug            VARCHAR(80)  NOT NULL,
    tagline_fr      VARCHAR(120) NOT NULL,
    tagline_en      VARCHAR(120) NOT NULL,
    description_fr  TEXT NOT NULL,
    description_en  TEXT NOT NULL,
    price           INT UNSIGNED NOT NULL,
    cost_price      INT UNSIGNED NULL,
    seats           TINYINT UNSIGNED NOT NULL,
    drive           ENUM('2wd','4wd','awd') NOT NULL DEFAULT '2wd',
    fuel            ENUM('petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'petrol',
    transmission    ENUM('automatic','manual') NOT NULL DEFAULT 'automatic',
    engine          VARCHAR(60)  NOT NULL,
    power           VARCHAR(40)  NOT NULL,
    features_fr     TEXT NULL,
    features_en     TEXT NULL,
    colours         VARCHAR(255) NULL,
    stock           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    lead_days       SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    is_featured     TINYINT(1) NOT NULL DEFAULT 1,
    view_count      INT UNSIGNED NOT NULL DEFAULT 0,
    status          ENUM('online','hidden') NOT NULL DEFAULT 'online',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vehicles_slug (slug),
    CONSTRAINT jt_chk_vehicles_price CHECK (price > 0),
    CONSTRAINT jt_chk_vehicles_seats CHECK (seats BETWEEN 2 AND 9)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicle photos
CREATE TABLE jt_vehicle_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id  INT UNSIGNED NOT NULL,
    file_name   VARCHAR(80)  NOT NULL,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT jt_fk_photos_vehicle FOREIGN KEY (vehicle_id) REFERENCES jt_vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Client requests
CREATE TABLE jt_vehicle_requests (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_ref     VARCHAR(20)  NULL,
    user_id         INT UNSIGNED NOT NULL,
    kind            ENUM('model','advice') NOT NULL,
    vehicle_id      INT UNSIGNED NULL,
    model_text      VARCHAR(120) NULL,
    budget          INT UNSIGNED NULL,
    seats_needed    TINYINT UNSIGNED NULL,
    usage_type      ENUM('city','family','offroad','long_trips','business') NULL,
    fuel_pref       ENUM('any','petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'any',
    origin_pref     ENUM('any','benin','china') NOT NULL DEFAULT 'any',
    colour          VARCHAR(60)  NULL,
    details         TEXT NULL,
    phone           VARCHAR(20)  NOT NULL,
    status          ENUM('new','quoted','accepted','declined','closed') NOT NULL DEFAULT 'new',
    quote_model     VARCHAR(120) NULL,
    quote_origin    ENUM('benin','china') NULL,
    quote_price     INT UNSIGNED NULL,
    quote_fee       INT UNSIGNED NULL,
    quote_days      SMALLINT UNSIGNED NULL,
    quote_note      VARCHAR(500) NULL,
    quoted_at       DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_requests_ref (request_ref),
    CONSTRAINT jt_fk_requests_user FOREIGN KEY (user_id) REFERENCES jt_users(id) ON DELETE CASCADE,
    CONSTRAINT jt_fk_requests_vehicle FOREIGN KEY (vehicle_id) REFERENCES jt_vehicles(id) ON DELETE SET NULL,
    CONSTRAINT jt_chk_requests_quote CHECK (status NOT IN ('quoted','accepted') OR (quote_model IS NOT NULL AND quote_price IS NOT NULL AND quote_fee IS NOT NULL)),
    CONSTRAINT jt_chk_requests_what CHECK ((kind = 'model' AND model_text IS NOT NULL) OR (kind = 'advice' AND budget IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders
CREATE TABLE jt_orders (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_ref        VARCHAR(20)  NULL,
    user_id          INT UNSIGNED NOT NULL,
    vehicle_id       INT UNSIGNED NULL,
    request_id       INT UNSIGNED NULL,
    vehicle_name     VARCHAR(120) NOT NULL,
    origin           ENUM('benin','china') NOT NULL DEFAULT 'benin',
    colour           VARCHAR(60)  NULL,
    unit_price       INT UNSIGNED NOT NULL,
    cost_price       INT UNSIGNED NULL,
    import_fee       INT UNSIGNED NOT NULL DEFAULT 0,
    delivery_method  ENUM('collect','deliver') NOT NULL DEFAULT 'collect',
    delivery_fee     INT UNSIGNED NOT NULL DEFAULT 0,
    delivery_address VARCHAR(255) NULL,
    paperwork        TINYINT(1)   NOT NULL DEFAULT 0,
    paperwork_fee    INT UNSIGNED NOT NULL DEFAULT 0,
    total            INT UNSIGNED NOT NULL,
    pay_plan         ENUM('deposit','full') NOT NULL,
    deposit_amount   INT UNSIGNED NOT NULL,
    amount_paid      INT UNSIGNED NOT NULL DEFAULT 0,
    payment_status   ENUM('unpaid','deposit','paid','refund_due','refunded') NOT NULL DEFAULT 'unpaid',
    status           ENUM('pending_payment','placed','confirmed','shipping','transit','arrived','ready','completed','cancelled') NOT NULL DEFAULT 'pending_payment',
    stock_taken      TINYINT(1)   NOT NULL DEFAULT 0,
    phone            VARCHAR(20)  NOT NULL,
    note             VARCHAR(500) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_ref (order_ref),
    KEY idx_orders_status (status),
    CONSTRAINT jt_fk_orders_user FOREIGN KEY (user_id) REFERENCES jt_users(id),
    CONSTRAINT jt_fk_orders_vehicle FOREIGN KEY (vehicle_id) REFERENCES jt_vehicles(id) ON DELETE SET NULL,
    CONSTRAINT jt_fk_orders_request FOREIGN KEY (request_id) REFERENCES jt_vehicle_requests(id) ON DELETE SET NULL,
    CONSTRAINT jt_chk_orders_total CHECK (total = unit_price + import_fee + delivery_fee + paperwork_fee),
    CONSTRAINT jt_chk_orders_paid CHECK (amount_paid <= total),
    CONSTRAINT jt_chk_orders_deposit CHECK (deposit_amount > 0 AND deposit_amount <= total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order steps
CREATE TABLE jt_order_events (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED NOT NULL,
    status      VARCHAR(20)  NOT NULL,
    note        VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_events_order (order_id),
    CONSTRAINT jt_fk_events_order FOREIGN KEY (order_id) REFERENCES jt_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments
CREATE TABLE jt_payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    order_id        INT UNSIGNED NOT NULL,
    kind            ENUM('deposit','full','balance') NOT NULL,
    amount          INT UNSIGNED NOT NULL,
    reference       VARCHAR(60)  NOT NULL,
    provider        ENUM('simulation','paystack','in_person') NOT NULL,
    channel         VARCHAR(30)  NULL,
    status          ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'pending',
    failure_reason  VARCHAR(255) NULL,
    raw_response    TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at         DATETIME NULL,
    UNIQUE KEY uq_payments_ref (reference),
    KEY idx_payments_order (order_id),
    CONSTRAINT jt_fk_payments_user FOREIGN KEY (user_id) REFERENCES jt_users(id),
    CONSTRAINT jt_fk_payments_order FOREIGN KEY (order_id) REFERENCES jt_orders(id),
    CONSTRAINT jt_chk_payments_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jt_receipts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_no   VARCHAR(30)  NOT NULL,
    payment_id   INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NOT NULL,
    email_status ENUM('sent','saved','failed') NOT NULL DEFAULT 'saved',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_receipts_no (receipt_no),
    UNIQUE KEY uq_receipts_payment (payment_id),
    CONSTRAINT jt_fk_receipts_payment FOREIGN KEY (payment_id) REFERENCES jt_payments(id),
    CONSTRAINT jt_fk_receipts_user FOREIGN KEY (user_id) REFERENCES jt_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact messages
CREATE TABLE jt_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(20)  NULL,
    body        TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    ip_address  VARCHAR(45) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_ip (ip_address, created_at),
    CONSTRAINT jt_fk_messages_user FOREIGN KEY (user_id) REFERENCES jt_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings
CREATE TABLE jt_settings (
    skey    VARCHAR(40) PRIMARY KEY,
    svalue  TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Security
CREATE TABLE jt_login_attempts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(190) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    success       TINYINT(1)   NOT NULL,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_ip (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jt_password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_resets_token (token_hash),
    CONSTRAINT jt_fk_resets_user FOREIGN KEY (user_id) REFERENCES jt_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jt_admin_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT UNSIGNED NOT NULL,
    action       VARCHAR(60)  NOT NULL,
    target_type  VARCHAR(30)  NULL,
    target_id    INT UNSIGNED NULL,
    details      VARCHAR(500) NULL,
    ip_address   VARCHAR(45)  NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT jt_fk_logs_admin FOREIGN KEY (admin_id) REFERENCES jt_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default settings
INSERT INTO jt_settings (skey, svalue) VALUES
('business_name', 'JETOUR'), ('tagline_fr', 'Véhicules Jetour à Niamey'), ('tagline_en', 'Jetour vehicles in Niamey'),
('phone', ''), ('whatsapp', ''), ('email', ''), ('address', 'Niamey, Niger'),
('deposit_percent', '10'), ('delivery_fee', '0'), ('import_fee', '0'), ('paperwork_fee', '0'),
('hero_image', ''), ('hero_video', ''), ('facebook', ''), ('instagram', ''), ('tiktok', ''),
('note_fr', 'Prix indicatifs : le prix final est confirmé avec nos conseillers.'),
('note_en', 'Indicative prices: the final price is confirmed with our advisers.');

-- Admin: use admin_setup.php
