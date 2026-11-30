-- Choco database schema (PostgreSQL). Running it again wipes and recreates everything.

DROP TABLE IF EXISTS coupon_codes, order_items, orders, cart_items, favorites, reviews, messages, deals, merchants, districts, categories, users CASCADE;

CREATE TABLE users (
    id            serial PRIMARY KEY,
    first_name    varchar(50)  NOT NULL,
    last_name     varchar(50)  NOT NULL,
    email         varchar(120) NOT NULL UNIQUE,
    password_hash varchar(255) NOT NULL,
    role          varchar(10)  NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    phone         varchar(20)  NOT NULL DEFAULT '',
    dob           date,
    created_at    timestamp    NOT NULL DEFAULT now()
);

CREATE TABLE categories (
    id         varchar(20) PRIMARY KEY,
    name       varchar(50) NOT NULL,
    icon       varchar(10) NOT NULL,
    sort_order smallint    NOT NULL
);

CREATE TABLE districts (
    id   serial PRIMARY KEY,
    name varchar(50) NOT NULL UNIQUE
);

CREATE TABLE merchants (
    id      serial PRIMARY KEY,
    name    varchar(100) NOT NULL UNIQUE,
    address varchar(200) NOT NULL DEFAULT '',
    phone   varchar(20)  NOT NULL DEFAULT ''
);

CREATE TABLE deals (
    id          serial PRIMARY KEY,
    merchant_id int         NOT NULL REFERENCES merchants (id) ON DELETE RESTRICT,
    category_id varchar(20) NOT NULL REFERENCES categories (id),
    district_id int         NOT NULL REFERENCES districts (id),
    title       varchar(150) NOT NULL,
    description text        NOT NULL,
    features    text        NOT NULL DEFAULT '',   -- one feature per line
    conditions  text        NOT NULL DEFAULT '',
    old_price   int         NOT NULL CHECK (old_price > 0),
    price       int         NOT NULL CHECK (price > 0),
    image       varchar(100) NOT NULL,
    valid_until date        NOT NULL,
    created_at  timestamp   NOT NULL DEFAULT now(),
    CHECK (price < old_price)
);
CREATE INDEX deals_category_idx ON deals (category_id);

CREATE TABLE reviews (
    id         serial PRIMARY KEY,
    deal_id    int      NOT NULL REFERENCES deals (id) ON DELETE CASCADE,
    user_id    int      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    rating     smallint NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment    text     NOT NULL,
    created_at timestamp NOT NULL DEFAULT now(),
    UNIQUE (deal_id, user_id)                      -- one review per user per deal
);

CREATE TABLE favorites (
    user_id    int NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    deal_id    int NOT NULL REFERENCES deals (id) ON DELETE CASCADE,
    created_at timestamp NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, deal_id)
);

CREATE TABLE cart_items (
    user_id int      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    deal_id int      NOT NULL REFERENCES deals (id) ON DELETE CASCADE,
    qty     smallint NOT NULL CHECK (qty BETWEEN 1 AND 10),
    PRIMARY KEY (user_id, deal_id)
);

CREATE TABLE orders (
    id         serial PRIMARY KEY,
    user_id    int         NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    status     varchar(12) NOT NULL DEFAULT 'Pending' CHECK (status IN ('Pending', 'Confirmed', 'Completed', 'Cancelled')),
    usage_date date        NOT NULL,
    usage_time time        NOT NULL,
    people     smallint    NOT NULL CHECK (people BETWEEN 1 AND 10),
    phone      varchar(20) NOT NULL,
    comment    varchar(300) NOT NULL DEFAULT '',
    payment    varchar(20) NOT NULL,
    total      int         NOT NULL CHECK (total >= 0),
    created_at timestamp   NOT NULL DEFAULT now()
);
CREATE INDEX orders_user_idx ON orders (user_id);

-- title and price are copied at purchase time, so an old booking keeps its price if the deal is edited or deleted
CREATE TABLE order_items (
    id       serial PRIMARY KEY,
    order_id int          NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    deal_id  int          REFERENCES deals (id) ON DELETE SET NULL,
    title    varchar(150) NOT NULL,
    price    int          NOT NULL,
    qty      smallint     NOT NULL CHECK (qty BETWEEN 1 AND 10)
);

-- one coupon code per bought unit
CREATE TABLE coupon_codes (
    id            serial PRIMARY KEY,
    order_item_id int         NOT NULL REFERENCES order_items (id) ON DELETE CASCADE,
    code          varchar(20) NOT NULL UNIQUE,
    redeemed      boolean     NOT NULL DEFAULT false
);

CREATE TABLE messages (
    id         serial PRIMARY KEY,
    user_id    int REFERENCES users (id) ON DELETE SET NULL,
    name       varchar(80)  NOT NULL,
    email      varchar(120) NOT NULL,
    subject    varchar(120) NOT NULL,
    message    text         NOT NULL,
    created_at timestamp    NOT NULL DEFAULT now()
);
