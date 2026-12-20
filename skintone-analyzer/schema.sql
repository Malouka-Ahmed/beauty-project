-- AI Beauty database schema (SQLite)
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    user_id       INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    email         TEXT    UNIQUE,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    password_hash TEXT,                       -- Glowora login
    display_name  TEXT                        -- Glowora first name
);

CREATE TABLE IF NOT EXISTS products (
    product_id  INTEGER PRIMARY KEY AUTOINCREMENT,
    barcode     TEXT    NOT NULL UNIQUE,      -- EAN-13 / UPC-A as scanned
    brand       TEXT    NOT NULL,
    name        TEXT    NOT NULL,
    shade       TEXT    NOT NULL,
    type        TEXT    NOT NULL CHECK (type IN ('lipstick','blush')),
    hex_color   TEXT    NOT NULL,             -- e.g. #C21E33
    finish      TEXT    NOT NULL CHECK (finish IN ('matte','gloss'))
);

CREATE TABLE IF NOT EXISTS sessions (
    session_id  INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL,
    started_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    ended_at    TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE IF NOT EXISTS session_details (
    detail_id       INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id      INTEGER NOT NULL,
    product_id      INTEGER NOT NULL,
    landmark_group  TEXT    NOT NULL CHECK (landmark_group IN ('lips','cheeks')),
    landmark_ids    TEXT,                     -- e.g. "61,146,91,..." (optional)
    color_hex       TEXT    NOT NULL,         -- color actually applied
    applied_at      TEXT    NOT NULL DEFAULT (datetime('now')),
    intensity       REAL,                     -- 0.0 - 1.0
    method          TEXT    CHECK (method IN ('scan','menu')),
    FOREIGN KEY (session_id) REFERENCES sessions(session_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

CREATE INDEX IF NOT EXISTS idx_products_barcode ON products(barcode);

-- Glowora journey ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_tokens (
    token       TEXT PRIMARY KEY,
    user_id     INTEGER NOT NULL,
    expires_at  TEXT    NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE IF NOT EXISTS skin_profiles (
    user_id         INTEGER PRIMARY KEY,
    skin_type       TEXT NOT NULL,
    skin_tone       TEXT NOT NULL,
    undertone       TEXT NOT NULL,
    tone_hex        TEXT,
    concerns_json   TEXT NOT NULL DEFAULT '[]',
    concerns_status TEXT NOT NULL DEFAULT 'pending'
                    CHECK (concerns_status IN ('pending','done','skipped')),
    updated_at      TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
