"""
Database helper layer for the Beauty Application.

SQLite:
    - Users
    - Sessions
    - Application history
    - Original product database
    - Glowora accounts, login tokens and beauty profiles

Neo4j:
    - Beauty products
    - Brands
    - Shades
    - Finishes
    - Product types
    - Product relationships
"""

import hashlib
import hmac
import json
import os
import secrets
import sqlite3

from neo4j import GraphDatabase


# ==================================================
# 1. SQLITE DATABASE CONFIGURATION
# ==================================================

DB_PATH = os.path.join(
    os.path.dirname(os.path.abspath(__file__)),
    "beauty.db"
)


def connect():
    """Connect to the existing SQLite database."""

    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA foreign_keys = ON")

    return conn


# ==================================================
# 2. NEO4J DATABASE CONFIGURATION
# ==================================================

NEO4J_URI = "bolt://127.0.0.1:7687"

NEO4J_USERNAME = "neo4j"

NEO4J_PASSWORD = "jomana55"

NEO4J_DATABASE = "beauty"


def connect_neo4j():
    """Connect to Neo4j."""

    driver = GraphDatabase.driver(
        NEO4J_URI,
        auth=(NEO4J_USERNAME, NEO4J_PASSWORD)
    )

    try:
        driver.verify_connectivity()
        return driver

    except Exception:
        driver.close()
        raise


# ==================================================
# 3. SQLITE PRODUCT FUNCTIONS
# ==================================================

def _row_to_product(r):
    """Convert SQLite product row into a dictionary."""

    return {
        "id": r["product_id"],
        "barcode": r["barcode"],
        "brand": r["brand"],
        "name": r["name"],
        "shade": r["shade"],
        "type": r["type"],
        "hex": r["hex_color"],
        "finish": r["finish"]
    }


def get_product_by_barcode(conn, code):
    """
    Look up a scanned barcode in SQLite.
    Supports UPC-A and EAN-13 variants.
    """

    code = str(code).strip()

    candidates = [code]

    if len(code) == 13 and code.startswith("0"):
        candidates.append(code[1:])

    if len(code) == 12:
        candidates.append("0" + code)

    for c in candidates:

        r = conn.execute(
            "SELECT * FROM products WHERE barcode = ?",
            (c,)
        ).fetchone()

        if r:
            return _row_to_product(r)

    return None


def get_all_products(conn):
    """Retrieve all products from SQLite."""

    return [
        _row_to_product(r)
        for r in conn.execute(
            "SELECT * FROM products ORDER BY product_id"
        )
    ]


# ==================================================
# 4. INITIALIZE NEO4J
# ==================================================

def initialize_neo4j(driver):
    """Create a unique constraint for product barcodes."""

    query = """
    CREATE CONSTRAINT product_barcode_unique IF NOT EXISTS
    FOR (p:Product)
    REQUIRE p.barcode IS UNIQUE
    """

    with driver.session(database=NEO4J_DATABASE) as session:
        session.run(query).consume()


# ==================================================
# 5. TRANSFER SQLITE PRODUCTS TO NEO4J
# ==================================================

def sync_products_to_neo4j(sqlite_conn, driver):
    """
    Transfer products from SQLite to Neo4j.

    Products are identified by barcode.
    Existing product information and relationships
    are updated during synchronization.
    """

    products = get_all_products(sqlite_conn)

    if not products:
        print("No products found in SQLite.")
        return 0

    # Skip products without barcodes because Neo4j
    # cannot MERGE a node using a null barcode.

    valid_products = []

    for product in products:

        barcode = product.get("barcode")

        if barcode is None or not str(barcode).strip():
            continue

        product["barcode"] = str(barcode).strip()

        valid_products.append(product)

    if not valid_products:
        print("No products with valid barcodes were found.")
        return 0

    query = """
    UNWIND $products AS item

    MERGE (p:Product {barcode: item.barcode})

    SET p.product_id = item.id,
        p.brand = item.brand,
        p.name = item.name,
        p.shade = item.shade,
        p.type = item.type,
        p.hex = item.hex,
        p.finish = item.finish

    WITH p, item

    OPTIONAL MATCH (p)-[old]->()

    WHERE type(old) IN [
        'BELONGS_TO',
        'HAS_SHADE',
        'HAS_FINISH',
        'HAS_TYPE'
    ]

    DELETE old

    WITH p, item

    FOREACH (_ IN CASE
        WHEN item.brand IS NOT NULL
             AND trim(item.brand) <> ''
        THEN [1] ELSE [] END |

        MERGE (b:Brand {name: item.brand})
        MERGE (p)-[:BELONGS_TO]->(b)
    )

    FOREACH (_ IN CASE
        WHEN item.shade IS NOT NULL
             AND trim(item.shade) <> ''
        THEN [1] ELSE [] END |

        MERGE (s:Shade {name: item.shade})
        MERGE (p)-[:HAS_SHADE]->(s)
    )

    FOREACH (_ IN CASE
        WHEN item.finish IS NOT NULL
             AND trim(item.finish) <> ''
        THEN [1] ELSE [] END |

        MERGE (f:Finish {name: item.finish})
        MERGE (p)-[:HAS_FINISH]->(f)
    )

    FOREACH (_ IN CASE
        WHEN item.type IS NOT NULL
             AND trim(item.type) <> ''
        THEN [1] ELSE [] END |

        MERGE (t:ProductType {name: item.type})
        MERGE (p)-[:HAS_TYPE]->(t)
    )

    RETURN count(p) AS synced
    """

    with driver.session(database=NEO4J_DATABASE) as session:

        result = session.run(
            query,
            products=valid_products
        )

        record = result.single()

        synced_count = record["synced"] if record else 0

    print(
        f"Successfully synchronized {synced_count} products to Neo4j."
    )

    return synced_count


# ==================================================
# 6. CONVERT NEO4J PRODUCT TO PYTHON DICTIONARY
# ==================================================

def _neo4j_row_to_product(record):
    """Convert Neo4j product node into a dictionary."""

    product = dict(record["p"])

    return {
        "id": product.get("product_id"),
        "barcode": product.get("barcode"),
        "brand": product.get("brand"),
        "name": product.get("name"),
        "shade": product.get("shade"),
        "type": product.get("type"),
        "hex": product.get("hex"),
        "finish": product.get("finish")
    }


# ==================================================
# 7. GET PRODUCT BY BARCODE FROM NEO4J
# ==================================================

def get_product_by_barcode_neo4j(driver, code):
    """
    Retrieve a product from Neo4j using its barcode.
    Supports UPC-A and EAN-13 variants.
    """

    code = str(code).strip()

    candidates = [code]

    if len(code) == 13 and code.startswith("0"):
        candidates.append(code[1:])

    if len(code) == 12:
        candidates.append("0" + code)

    query = """
    MATCH (p:Product)
    WHERE p.barcode IN $candidates
    RETURN p
    LIMIT 1
    """

    with driver.session(database=NEO4J_DATABASE) as session:

        record = session.run(
            query,
            candidates=candidates
        ).single()

        if record is None:
            return None

        return _neo4j_row_to_product(record)


# ==================================================
# 8. GET ALL PRODUCTS FROM NEO4J
# ==================================================

def get_all_products_neo4j(driver):
    """Retrieve all products from Neo4j."""

    query = """
    MATCH (p:Product)
    RETURN p
    ORDER BY p.product_id
    """

    with driver.session(database=NEO4J_DATABASE) as session:

        result = session.run(query)

        return [
            _neo4j_row_to_product(record)
            for record in result
        ]


# ==================================================
# 9. GET PRODUCTS BY TYPE FROM NEO4J
# ==================================================

def get_products_by_type_neo4j(driver, product_type):
    """
    Retrieve products having the same makeup type.
    Filtering is performed inside Neo4j.
    """

    query = """
    MATCH (p:Product)

    WHERE toLower(trim(coalesce(p.type, ''))) =
          toLower(trim($product_type))

    RETURN p
    ORDER BY p.product_id
    """

    with driver.session(database=NEO4J_DATABASE) as session:

        result = session.run(
            query,
            product_type=str(product_type or "")
        )

        return [
            _neo4j_row_to_product(record)
            for record in result
        ]


# ==================================================
# 10. SQLITE USER FUNCTIONS
# ==================================================

def get_or_create_user(conn, username):
    """Find an existing user or create a new one."""

    r = conn.execute(
        "SELECT user_id FROM users WHERE username = ?",
        (username,)
    ).fetchone()

    if r:
        return r["user_id"]

    cur = conn.execute(
        "INSERT INTO users (username) VALUES (?)",
        (username,)
    )

    conn.commit()

    return cur.lastrowid


# ==================================================
# 11. SQLITE SESSION FUNCTIONS
# ==================================================

def start_session(conn, user_id):
    """Start a new user session."""

    cur = conn.execute(
        "INSERT INTO sessions (user_id) VALUES (?)",
        (user_id,)
    )

    conn.commit()

    return cur.lastrowid


def end_session(conn, session_id):
    """End an existing user session."""

    conn.execute(
        """
        UPDATE sessions
        SET ended_at = datetime('now')
        WHERE session_id = ?
        """,
        (session_id,)
    )

    conn.commit()


# ==================================================
# 12. SQLITE APPLICATION HISTORY
# ==================================================

def log_application(
    conn,
    session_id,
    product_id,
    *args,
    landmark_ids=None
):
    """
    Record a product application. Two call styles are supported:

        log_application(conn, session_id, product_id, group, hex_color,
                        intensity, method, landmark_ids=[...])      # beauty_tryon.py

        log_application(conn, session_id, product_id, intensity, method)
            -> group and colour are taken from the product itself
    """

    if len(args) == 4:
        group, hex_color, intensity, method = args

    elif len(args) == 2:
        intensity, method = args

        r = conn.execute(
            "SELECT type, hex_color FROM products WHERE product_id = ?",
            (product_id,)
        ).fetchone()

        if r is None:
            raise ValueError(f"Unknown product_id {product_id}")

        group = "lips" if r["type"] == "lipstick" else "cheeks"
        hex_color = r["hex_color"]

    else:
        raise TypeError(
            "log_application expects (group, hex_color, intensity, method) "
            "or (intensity, method)"
        )

    ids_text = (
        ",".join(str(i) for i in landmark_ids)
        if landmark_ids is not None else None
    )

    conn.execute(
        """
        INSERT INTO session_details
        (session_id, product_id, landmark_group, landmark_ids,
         color_hex, intensity, method)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        """,
        (
            session_id,
            product_id,
            group,
            ids_text,
            hex_color,
            intensity,
            method
        )
    )

    conn.commit()


# ==================================================
# 13. GLOWORA: SCHEMA UPGRADE
# ==================================================

def ensure_schema(conn):
    """
    Create the Glowora tables and upgrade an older users table.
    Safe to run on every start: existing data is never touched.
    """

    schema_path = os.path.join(
        os.path.dirname(os.path.abspath(__file__)),
        "schema.sql"
    )

    with open(schema_path, encoding="utf-8") as f:
        conn.executescript(f.read())

    cols = {
        r["name"]
        for r in conn.execute("PRAGMA table_info(users)")
    }

    for col in ("password_hash", "display_name"):
        if col not in cols:
            conn.execute(f"ALTER TABLE users ADD COLUMN {col} TEXT")

    detail_cols = {
        r["name"]
        for r in conn.execute("PRAGMA table_info(session_details)")
    }

    # Only matters for a very old database created before these columns existed.
    for col in ("landmark_group", "landmark_ids", "color_hex"):
        if col not in detail_cols:
            conn.execute(f"ALTER TABLE session_details ADD COLUMN {col} TEXT")

    conn.commit()


# ==================================================
# 14. GLOWORA: ACCOUNTS AND LOGIN
# ==================================================

def hash_password(password, salt=None):
    """Salted PBKDF2 hash, returned as 'salt$hash'."""

    salt = salt or os.urandom(16)

    digest = hashlib.pbkdf2_hmac(
        "sha256",
        password.encode(),
        salt,
        200_000
    )

    return salt.hex() + "$" + digest.hex()


def check_password(password, stored):
    """Check a password against a stored 'salt$hash'."""

    try:
        salt_hex, _ = stored.split("$")

        return hmac.compare_digest(
            hash_password(password, bytes.fromhex(salt_hex)),
            stored
        )

    except Exception:
        return False


def create_account(conn, name, email, password):
    """
    Create an account and return its user_id.
    Raises sqlite3.IntegrityError if the email already exists.
    """

    cur = conn.execute(
        """
        INSERT INTO users (username, email, display_name, password_hash)
        VALUES (?, ?, ?, ?)
        """,
        (email, email, name, hash_password(password))
    )

    conn.commit()

    return cur.lastrowid


def verify_login(conn, email, password):
    """Return the user_id if the email and password are right, otherwise None."""

    r = conn.execute(
        "SELECT user_id, password_hash FROM users WHERE email = ?",
        (email,)
    ).fetchone()

    if r and r["password_hash"] and check_password(password, r["password_hash"]):
        return r["user_id"]

    return None


def create_token(conn, user_id):
    """Create a login token that is valid for 30 days."""

    token = secrets.token_urlsafe(32)

    conn.execute(
        "INSERT INTO auth_tokens VALUES (?, ?, datetime('now', '+30 days'))",
        (token, user_id)
    )

    conn.commit()

    return token


def get_user_by_token(conn, token):
    """Return the user for a valid, unexpired token, otherwise None."""

    r = conn.execute(
        """
        SELECT u.user_id, u.display_name, u.email
        FROM auth_tokens t
        JOIN users u USING (user_id)
        WHERE t.token = ?
          AND t.expires_at > datetime('now')
        """,
        (token,)
    ).fetchone()

    return dict(r) if r else None


# ==================================================
# 15. GLOWORA: BEAUTY PROFILE
# ==================================================

def get_skin_profile(conn, user_id):
    """Return the saved beauty profile, or None if analysis was not done yet."""

    r = conn.execute(
        "SELECT * FROM skin_profiles WHERE user_id = ?",
        (user_id,)
    ).fetchone()

    if not r:
        return None

    profile = dict(r)
    profile["concerns"] = json.loads(profile.pop("concerns_json"))

    return profile


def save_skin_profile(
    conn,
    user_id,
    skin_type,
    skin_tone,
    undertone,
    tone_hex=None
):
    """Save (or update) the skin type and tone predicted by the analysis."""

    conn.execute(
        """
        INSERT INTO skin_profiles
        (user_id, skin_type, skin_tone, undertone, tone_hex)
        VALUES (?, ?, ?, ?, ?)
        ON CONFLICT(user_id) DO UPDATE SET
            skin_type  = excluded.skin_type,
            skin_tone  = excluded.skin_tone,
            undertone  = excluded.undertone,
            tone_hex   = excluded.tone_hex,
            updated_at = datetime('now')
        """,
        (user_id, skin_type, skin_tone, undertone, tone_hex)
    )

    conn.commit()


def save_concerns(conn, user_id, concerns):
    """Save the result of the optional skin concerns analysis."""

    conn.execute(
        """
        UPDATE skin_profiles
        SET concerns_json = ?,
            concerns_status = 'done',
            updated_at = datetime('now')
        WHERE user_id = ?
        """,
        (json.dumps(concerns), user_id)
    )

    conn.commit()


def skip_concerns(conn, user_id):
    """Remember that the user chose to skip the concerns analysis for now."""

    conn.execute(
        """
        UPDATE skin_profiles
        SET concerns_status = 'skipped'
        WHERE user_id = ?
          AND concerns_status = 'pending'
        """,
        (user_id,)
    )

    conn.commit()
