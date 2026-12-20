import os
import sqlite3

from fastapi import Depends, FastAPI, Header, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

import db as database
from recommendations import get_recommendations, skincare_routine, makeup_picks
from beauty_tryon import (analyze_profile, analyze_concerns, decode_image,
                          SKIN_TYPES, SKIN_TONES, UNDERTONES)

app = FastAPI(title="Glowora API")

# Allow your web/mobile front end to call the API. Tighten allow_origins before going live.
app.add_middleware(CORSMiddleware, allow_origins=os.environ.get("CORS_ORIGINS", "*").split(","),
                   allow_methods=["*"], allow_headers=["*"])

_c = database.connect()
database.ensure_schema(_c)          # creates the Glowora tables / upgrades users, once at startup
_c.close()


def get_db_connection():
    return database.connect()       # absolute path to beauty.db, works from any folder


# ---------------- request bodies ----------------
class RecommendationRequest(BaseModel):
    barcode: str


class NewProduct(BaseModel):
    barcode: str
    brand: str
    name: str
    shade: str
    type: str
    hex_color: str
    finish: str


class Register(BaseModel):
    name: str
    email: str
    password: str


class Login(BaseModel):
    email: str
    password: str


class ImageIn(BaseModel):
    image: str                      # base64 or data URL


class ProfileIn(BaseModel):
    skin_type: str
    skin_tone: str
    undertone: str
    tone_hex: str | None = None


# ---------------- auth helpers ----------------
def current_user(authorization: str = Header(default="")):
    conn = get_db_connection()
    try:
        user = database.get_user_by_token(conn, authorization.removeprefix("Bearer ").strip())
    finally:
        conn.close()
    if not user:
        raise HTTPException(401, "Please log in.")
    return user


def need_profile(user=Depends(current_user)):
    """Mandatory analysis: personalized endpoints need a saved skin profile."""
    conn = get_db_connection()
    try:
        profile = database.get_skin_profile(conn, user["user_id"])
    finally:
        conn.close()
    if not profile:
        raise HTTPException(409, "Skin analysis required before continuing.")
    return user, profile


def build_recs(conn, profile):
    return {"skincare": skincare_routine(profile["skin_type"], profile["concerns"]),
            "makeup": makeup_picks(conn, profile)}


# ==================================================
# GLOWORA JOURNEY
# ==================================================
@app.post("/auth/register")                                   # step 1
def register(body: Register):
    email = body.email.strip().lower()
    if "@" not in email or "." not in email.split("@")[-1]:
        raise HTTPException(422, "Enter a valid email.")
    if len(body.password) < 8:
        raise HTTPException(422, "Password must be at least 8 characters.")
    conn = get_db_connection()
    try:
        try:
            uid = database.create_account(conn, body.name.strip(), email, body.password)
        except sqlite3.IntegrityError:
            raise HTTPException(409, "An account with this email already exists.")
        return {"token": database.create_token(conn, uid), "next_step": "analysis"}
    finally:
        conn.close()


@app.post("/auth/login")                                      # step 1
def login(body: Login):
    conn = get_db_connection()
    try:
        uid = database.verify_login(conn, body.email.strip().lower(), body.password)
        if uid is None:
            raise HTTPException(401, "Wrong email or password.")
        has_profile = database.get_skin_profile(conn, uid) is not None
        return {"token": database.create_token(conn, uid),
                "next_step": "dashboard" if has_profile else "analysis"}
    finally:
        conn.close()


@app.post("/profile/analyze")                                 # step 2
def analyze(body: ImageIn, user=Depends(current_user)):
    try:
        return analyze_profile(decode_image(body.image))
    except ValueError as e:
        raise HTTPException(422, str(e))


@app.put("/profile")                                          # step 3
def save_profile(body: ProfileIn, user=Depends(current_user)):
    if body.skin_type not in SKIN_TYPES or body.skin_tone not in SKIN_TONES \
            or body.undertone not in UNDERTONES:
        raise HTTPException(422, "Invalid skin type, tone or undertone.")
    conn = get_db_connection()
    try:
        database.save_skin_profile(conn, user["user_id"], body.skin_type,
                                   body.skin_tone, body.undertone, body.tone_hex)
        return {"saved": True, "next_step": "recommendations"}
    finally:
        conn.close()


@app.get("/profile")
def read_profile(ctx=Depends(need_profile)):
    return ctx[1]


@app.get("/recommendations/me")                               # step 4
def my_recommendations(ctx=Depends(need_profile)):
    conn = get_db_connection()
    try:
        return build_recs(conn, ctx[1])
    finally:
        conn.close()


@app.post("/profile/concerns/analyze")                        # step 5: analyze now
def concerns_analyze(body: ImageIn, ctx=Depends(need_profile)):
    try:
        found = analyze_concerns(decode_image(body.image))
    except ValueError as e:
        raise HTTPException(422, str(e))
    conn = get_db_connection()
    try:
        database.save_concerns(conn, ctx[0]["user_id"], found)
        return {"concerns": found, "next_step": "dashboard"}
    finally:
        conn.close()


@app.post("/profile/concerns/skip")                           # step 5: skip for now
def concerns_skip(ctx=Depends(need_profile)):
    conn = get_db_connection()
    try:
        database.skip_concerns(conn, ctx[0]["user_id"])
        return {"next_step": "dashboard"}
    finally:
        conn.close()


@app.get("/journey")                                          # which screen to show next
def journey(user=Depends(current_user)):
    conn = get_db_connection()
    try:
        p = database.get_skin_profile(conn, user["user_id"])
    finally:
        conn.close()
    step = "analysis" if not p else "concerns_choice" if p["concerns_status"] == "pending" else "dashboard"
    return {"next_step": step}


@app.get("/dashboard")                                        # step 6
def dashboard(ctx=Depends(need_profile)):
    user, p = ctx
    conn = get_db_connection()
    try:
        return {"name": user["display_name"], "profile": p, "recommendations": build_recs(conn, p),
                "concerns_analyzed": p["concerns_status"] == "done"}
    finally:
        conn.close()


# ==================================================
# YOUR ORIGINAL PRODUCT ENDPOINTS (unchanged behaviour)
# ==================================================
@app.get("/products")
def get_products():
    conn = get_db_connection()
    try:
        return [dict(p) for p in conn.execute("SELECT * FROM products").fetchall()]
    finally:
        conn.close()


@app.post("/products")
def add_product(p: NewProduct):                               # now a JSON body, not query params
    conn = get_db_connection()
    try:
        conn.execute("""INSERT INTO products (barcode, brand, name, shade, type, hex_color, finish)
                        VALUES (?, ?, ?, ?, ?, ?, ?)""",
                     (p.barcode, p.brand, p.name, p.shade, p.type, p.hex_color, p.finish))
        conn.commit()
        return {"message": "Product added successfully!", "name": p.name}
    except sqlite3.Error as e:
        raise HTTPException(status_code=400, detail=str(e))
    finally:
        conn.close()


@app.delete("/products/{product_id}")
def delete_product(product_id: int):
    conn = get_db_connection()
    try:
        cur = conn.execute("DELETE FROM products WHERE product_id = ?", (product_id,))
        conn.commit()
        if cur.rowcount == 0:
            raise HTTPException(status_code=404, detail="Product not found")
        return {"message": f"Product ID {product_id} deleted successfully"}
    finally:
        conn.close()


@app.post("/recommendations")
def recommend_products(request: RecommendationRequest):
    barcode = request.barcode.strip()
    if not barcode:
        raise HTTPException(status_code=400, detail="Barcode is required")
    try:
        recs = get_recommendations(barcode)
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Could not generate recommendations: {e}")
    if recs == []:
        raise HTTPException(status_code=404, detail="Product not found or no similar products available")
    return {"scanned_barcode": barcode, "recommendations": recs}
