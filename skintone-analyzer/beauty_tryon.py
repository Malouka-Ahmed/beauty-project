"""
AI Beauty Try-On demo (Python / OpenCV / MediaPipe)

Webcam -> scan a product barcode -> if it's a known product, its name is shown
and its shade is applied to your face live. No questions are ever asked --
an unrecognized barcode just says so and does nothing.

Mouse: click a shade button, SCAN or CLEAR at the bottom of the window.
Keys:  1-3 lipsticks   4-6 blushes   s scan   + / - intensity   c clear   q quit
"""
import cv2
import mediapipe as mp
import numpy as np

import db as database

# Products now come from the SQLite database (beauty.db) instead of products.py.
# Run `python create_db.py` once to create it.
conn = database.connect()
_all = database.get_all_products(conn)
DB = {p["barcode"]: p for p in _all}               # used for the on-screen shade buttons
DEMO_CODES = [p["barcode"] for p in _all[:6]]      # first 6 products = the 6 menu buttons

WIN = "AI Beauty Try-On"

# ---------------- Face landmark indices (MediaPipe Face Mesh) ----------------
LIPS_OUTER = [61, 146, 91, 181, 84, 17, 314, 405, 321, 375, 291, 409, 270, 269, 267, 0, 37, 39, 40, 185]
LIPS_INNER = [78, 95, 88, 178, 87, 14, 317, 402, 318, 324, 308, 415, 310, 311, 312, 13, 82, 81, 80, 191]
FACE_OVAL = [10, 338, 297, 332, 284, 251, 389, 356, 454, 323, 361, 288, 397, 365, 379, 378, 400, 377, 152,
             148, 176, 149, 150, 136, 172, 58, 132, 93, 234, 127, 162, 21, 54, 103, 67, 109]
CHEEK_L, CHEEK_R = 205, 425
FACE_L, FACE_R = 234, 454
LOWER_LIP_CENTER, UPPER_LIP_CENTER = 17, 0

LIPS_LANDMARKS = LIPS_OUTER + LIPS_INNER
CHEEK_LANDMARKS = [CHEEK_L, CHEEK_R, FACE_L, FACE_R]


# ---------------- Barcode decoding ----------------
try:
    import zxingcpp
    HAVE_ZXING = True
except Exception:
    HAVE_ZXING = False
try:
    from pyzbar import pyzbar
    HAVE_PYZBAR = True
except Exception:
    HAVE_PYZBAR = False
_cv_detector = None


def decode_barcode(img):
    """Return the first barcode string found, or None."""
    global _cv_detector
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

    if HAVE_ZXING:
        results = zxingcpp.read_barcodes(gray)
        if results:
            return results[0].text

    if HAVE_PYZBAR:
        found = pyzbar.decode(gray)
        return found[0].data.decode() if found else None

    try:
        if _cv_detector is None:
            _cv_detector = cv2.barcode.BarcodeDetector()
        try:
            ok, info, _, _ = _cv_detector.detectAndDecodeWithType(gray)
            infos = info if isinstance(info, (list, tuple)) else [info]
            for i in infos:
                if ok and i:
                    return i
        except Exception:
            res = _cv_detector.detectAndDecode(gray)
            if isinstance(res[0], str) and res[0]:
                return res[0]
            if len(res) > 1 and isinstance(res[1], (list, tuple)):
                for i in res[1]:
                    if i:
                        return i
    except Exception:
        pass
    return None


# ---------------- Colour helpers ----------------
def hex_to_bgr(h):
    h = h.lstrip("#")
    return (int(h[4:6], 16), int(h[2:4], 16), int(h[0:2], 16))


def bgr_to_lab(bgr):
    return cv2.cvtColor(np.uint8([[list(bgr)]]), cv2.COLOR_BGR2LAB)[0, 0].astype(np.float32)


def text_color_for(hex_color):
    b, g, r = hex_to_bgr(hex_color)
    return (0, 0, 0) if (0.299 * r + 0.587 * g + 0.114 * b) > 150 else (255, 255, 255)


def odd(n):
    n = int(max(3, n))
    return n if n % 2 == 1 else n + 1


def lookup_product(code):
    """Look up a scanned barcode in the database (handles UPC-A <-> EAN-13 variants)."""
    prod = database.get_product_by_barcode(conn, code)
    if prod:
        return DB.get(prod["barcode"], prod)   # reuse the menu's dict so the button highlights
    return None


def apply_color(frame, mask, hex_color, strength, lum_weight=0.0):
    """
    Blend a shade into the masked area in LAB colour space.
    - a/b (colour) channels move to the shade's colour.
    - lightness (L): lum_weight=0 keeps the real skin shading (used for blush).
      lum_weight>0 pulls lightness toward the shade but KEEPS the lip texture
      (used for lipstick, so light lips can become dark red naturally).
    mask: float32 0..1, HxW.
    """
    tL, tA, tB = bgr_to_lab(hex_to_bgr(hex_color))
    lab = cv2.cvtColor(frame, cv2.COLOR_BGR2LAB).astype(np.float32)
    L = lab[..., 0]
    new = lab.copy()
    if lum_weight > 0:
        region = mask > 0.5
        mean_L = float(L[region].mean()) if region.any() else tL
        target_L = tL + (L - mean_L) * 0.9          # target lightness + original texture
        new[..., 0] = L * (1 - lum_weight) + target_L * lum_weight
    new[..., 1] = tA
    new[..., 2] = tB
    alpha = (np.clip(mask * strength, 0, 1))[..., None]
    out = lab * (1 - alpha) + new * alpha
    return cv2.cvtColor(np.clip(out, 0, 255).astype(np.uint8), cv2.COLOR_LAB2BGR)


def add_gloss_highlight(frame, pts, face_w, intensity, lips_mask_f):
    """
    Wet-look shine for 'gloss' finish shades: a soft broad sheen across
    the lower lip plus a small, sharp, bright specular dot -- that
    contrast between soft and sharp light is what actually reads as
    'wet'/glossy rather than a plain highlight blob.
    """
    h, w = frame.shape[:2]
    cx = int(pts[LOWER_LIP_CENTER][0])
    cy = int(pts[LOWER_LIP_CENTER][1] * 0.5 + pts[UPPER_LIP_CENTER][1] * 0.5)

    # broad soft sheen, clipped to the lip shape so it can't spill onto skin
    sheen = np.zeros((h, w), np.uint8)
    cv2.ellipse(sheen, (cx, cy), (int(face_w * 0.075), int(face_w * 0.032)), 0, 0, 360, 255, -1)
    sheen = cv2.GaussianBlur(sheen, (odd(face_w * 0.035), odd(face_w * 0.035)), 0).astype(np.float32) / 255.0
    sheen *= lips_mask_f

    # small, crisp specular highlight -- the actual "shine"
    spec = np.zeros((h, w), np.uint8)
    cv2.circle(spec, (cx - int(face_w * 0.01), cy - int(face_w * 0.006)), max(2, int(face_w * 0.012)), 255, -1)
    spec = cv2.GaussianBlur(spec, (odd(face_w * 0.01), odd(face_w * 0.01)), 0).astype(np.float32) / 255.0
    spec *= lips_mask_f

    out = frame.astype(np.float32)
    out += (sheen * (60 + 50 * intensity))[..., None]
    out += (spec * (140 + 60 * intensity))[..., None]
    return np.clip(out, 0, 255).astype(np.uint8)


def feather_mask(mask255, feather_px):
    """
    Crisp inside the shape, soft only right at the edge -- unlike a plain
    Gaussian blur, which softens (and shrinks the coverage of) the whole
    shape and reads as smudged rather than like real applied colour.
    """
    dist = cv2.distanceTransform(mask255, cv2.DIST_L2, 5)
    alpha = np.clip(dist / max(feather_px, 1.0), 0, 1)
    return alpha.astype(np.float32)


# ---------------- Masks ----------------
def lips_mask(pts, face_w, shape):
    h, w = shape[:2]
    mask = np.zeros((h, w), np.uint8)
    cv2.fillPoly(mask, [np.array([pts[i] for i in LIPS_OUTER], np.int32)], 255)
    cv2.fillPoly(mask, [np.array([pts[i] for i in LIPS_INNER], np.int32)], 0)
    mask = cv2.erode(mask, np.ones((3, 3), np.uint8))          # keep colour off the skin
    feather_px = max(1.5, face_w * 0.006)                       # thin, crisp edge like real lipstick
    return feather_mask(mask, feather_px)


def face_oval_mask(pts, face_w, shape):
    h, w = shape[:2]
    m = np.zeros((h, w), np.uint8)
    cv2.fillPoly(m, [np.array([pts[i] for i in FACE_OVAL], np.int32)], 255)
    k = odd(face_w * 0.03)
    return cv2.GaussianBlur(m, (k, k), 0).astype(np.float32) / 255.0


def blush_mask(pts, face_w, shape):
    h, w = shape[:2]
    mask = np.zeros((h, w), np.uint8)
    r = int(face_w * 0.16)
    for cheek, edge in ((CHEEK_L, FACE_L), (CHEEK_R, FACE_R)):
        cx = int(pts[cheek][0] * 0.78 + pts[edge][0] * 0.22)
        cy = int(pts[cheek][1] * 0.78 + pts[edge][1] * 0.22 - r * 0.12)
        cv2.ellipse(mask, (cx, cy), (r, int(r * 0.75)), 0, 0, 360, 255, -1)
    k = odd(r * 2.2)                                             # big blur = soft powder look
    mask = cv2.GaussianBlur(mask, (k, k), 0).astype(np.float32)
    mask /= max(float(mask.max()), 1e-6)
    return mask * face_oval_mask(pts, face_w, shape)             # never spill onto hair/background


# ---------------- On-screen bottom shade menu ----------------
def draw_menu(frame, applied, scanning):
    """Draw the bottom shade menu. Returns list of (x1, y1, x2, y2, action)."""
    h, w = frame.shape[:2]
    panel_h = int(h * 0.27)
    top = h - panel_h
    pad = 8
    fs = max(0.45, h / 720 * 0.62)
    th = 2 if h >= 600 else 1

    overlay = frame.copy()
    cv2.rectangle(overlay, (0, top), (w, h), (15, 10, 20), -1)
    cv2.addWeighted(overlay, 0.72, frame, 0.28, 0, frame)

    buttons = []
    row_h = (panel_h - 3 * pad) // 2
    lw = int(w * 0.09)
    cols_right = int(w * 0.80)
    cw = (cols_right - lw - 4 * pad) // 3

    rows = [("LIPS", DEMO_CODES[:3], 0), ("BLUSH", DEMO_CODES[3:], 1)]
    for label, codes, r in rows:
        y1 = top + pad + r * (row_h + pad)
        y2 = y1 + row_h
        cv2.putText(frame, label, (pad, (y1 + y2) // 2 + 6), cv2.FONT_HERSHEY_SIMPLEX, fs * 0.9, (200, 190, 215), th, cv2.LINE_AA)
        for c, code in enumerate(codes):
            p = DB[code]
            x1 = lw + pad + c * (cw + pad)
            x2 = x1 + cw
            cv2.rectangle(frame, (x1, y1), (x2, y2), hex_to_bgr(p["hex"]), -1)
            selected = applied[p["type"]] is p
            cv2.rectangle(frame, (x1, y1), (x2, y2), (255, 255, 255) if selected else (90, 80, 100), 4 if selected else 1)
            idx = DEMO_CODES.index(code) + 1
            cv2.putText(frame, f"{idx}  {p['shade']}", (x1 + 10, (y1 + y2) // 2 + 6),
                        cv2.FONT_HERSHEY_SIMPLEX, fs, text_color_for(p["hex"]), th, cv2.LINE_AA)
            buttons.append((x1, y1, x2, y2, ("prod", code)))

    bx1, bx2 = int(w * 0.82), w - pad
    for r, (label, action, color) in enumerate([
            ("STOP" if scanning else "SCAN BARCODE", ("scan",), (60, 160, 60) if scanning else (170, 60, 130)),
            ("CLEAR", ("clear",), (90, 80, 100))]):
        y1 = top + pad + r * (row_h + pad)
        y2 = y1 + row_h
        cv2.rectangle(frame, (bx1, y1), (bx2, y2), color, -1)
        (tw, _), _ = cv2.getTextSize(label, cv2.FONT_HERSHEY_SIMPLEX, fs, th)
        cv2.putText(frame, label, (bx1 + (bx2 - bx1 - tw) // 2, (y1 + y2) // 2 + 6),
                    cv2.FONT_HERSHEY_SIMPLEX, fs, (255, 255, 255), th, cv2.LINE_AA)
        buttons.append((bx1, y1, bx2, y2, action))
    return buttons


# ---------------- Main ----------------
def main():
    cap = cv2.VideoCapture(0)
    cap.set(cv2.CAP_PROP_FRAME_WIDTH, 960)     # smaller frame = much less CPU work per frame
    cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 540)
    cap.set(cv2.CAP_PROP_FPS, 30)
    if not cap.isOpened():
        raise SystemExit("Cannot open the camera. macOS: System Settings > Privacy & Security > Camera > allow Terminal.")

    face_mesh = mp.solutions.face_mesh.FaceMesh(
        max_num_faces=1, refine_landmarks=True,    # gives a much more precise lip contour -- worth the extra CPU
        min_detection_confidence=0.5, min_tracking_confidence=0.5)

    applied = {"lipstick": None, "blush": None}
    state = {"intensity": 0.7, "scanning": False,
             "msg": "Click a shade below, or SCAN a barcode", "msg_big": False}
    clicks = []
    buttons = []

    cv2.namedWindow(WIN)
    cv2.setMouseCallback(WIN, lambda ev, x, y, fl, pr: clicks.append((x, y)) if ev == cv2.EVENT_LBUTTONDOWN else None)

    user_id = database.get_or_create_user(conn, "demo")
    session_id = database.start_session(conn, user_id)

    def use_product(prod, method="menu"):
        applied[prod["type"]] = prod
        group = "lips" if prod["type"] == "lipstick" else "cheeks"
        ids = LIPS_LANDMARKS if group == "lips" else CHEEK_LANDMARKS
        database.log_application(conn, session_id, prod["id"], group,
                                 prod["hex"], state["intensity"], method,
                                 landmark_ids=ids)
        state["msg"] = f"{prod['brand']} {prod['name']} - {prod['shade']}"
        state["msg_big"] = True
        print("Applied:", state["msg"])

    def do_action(action):
        if action[0] == "prod":
            use_product(DB[action[1]])
        elif action[0] == "scan":
            state["scanning"] = not state["scanning"]
        elif action[0] == "clear":
            applied["lipstick"] = applied["blush"] = None
            state["msg"] = "Cleared"
            state["msg_big"] = False

    n = 0
    while True:
        ok, raw = cap.read()
        if not ok:
            break
        n += 1

        if state["scanning"] and n % 3 == 0:
            # decode inside the guide box, with extra margin so the barcode's
            # required blank "quiet zone" isn't cut off (mirrored coords -> flip
            # x back to match `raw`)
            rh, rw = raw.shape[:2]
            bx1, bx2 = int(rw * .12), int(rw * .88)
            by1, by2 = int(rh * .15), int(rh * .70)
            crop = raw[by1:by2, rw - bx2:rw - bx1]
            code = decode_barcode(crop)
            if code:
                state["scanning"] = False
                print("Scanned:", code)
                prod = lookup_product(code)
                if prod:
                    use_product(prod, "scan")
                else:
                    state["msg"] = f"Not recognized ({code}) - try a demo barcode"
                    state["msg_big"] = False

        frame = cv2.flip(raw, 1)
        h, w = frame.shape[:2]

        res = face_mesh.process(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
        face_found = bool(res.multi_face_landmarks)
        if face_found:
            lm = res.multi_face_landmarks[0].landmark
            pts = [(p.x * w, p.y * h) for p in lm]
            face_w = float(np.hypot(pts[FACE_R][0] - pts[FACE_L][0], pts[FACE_R][1] - pts[FACE_L][1]))
            i = state["intensity"]
            if applied["blush"]:
                frame = apply_color(frame, blush_mask(pts, face_w, frame.shape),
                                    applied["blush"]["hex"], 0.6 * i, lum_weight=0.0)
            if applied["lipstick"]:
                lmask = lips_mask(pts, face_w, frame.shape)
                is_gloss = applied["lipstick"].get("finish") == "gloss"
                if is_gloss:
                    # sheer: keep more of the real lip showing through, unlike opaque matte
                    strength, lum_weight = min(0.55, 0.2 + 0.35 * i), 0.35
                else:
                    strength, lum_weight = min(0.95, 0.4 + 0.55 * i), 0.6
                frame = apply_color(frame, lmask, applied["lipstick"]["hex"], strength, lum_weight=lum_weight)
                if is_gloss:
                    frame = add_gloss_highlight(frame, pts, face_w, i, lmask)

        if state["scanning"]:                          # scan guide box
            cv2.rectangle(frame, (int(w * .2), int(h * .25)), (int(w * .8), int(h * .6)), (80, 255, 120), 3)
            cv2.putText(frame, "Hold the barcode inside the box, flat and steady", (int(w * .2), int(h * .25) - 12),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.7, (80, 255, 120), 2, cv2.LINE_AA)

        buttons = draw_menu(frame, applied, state["scanning"])

        # top status bar -- bigger, clearer product-name banner when something was just applied
        bar_h = 66 if state["msg_big"] else 58
        cv2.rectangle(frame, (0, 0), (w, bar_h), (0, 0, 0), -1)
        status = "SCANNING" if state["scanning"] else ("Face tracked" if face_found else "No face found")
        cv2.putText(frame, f"{status} | intensity {int(state['intensity'] * 100)}% (+/-)", (10, 22),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.6, (255, 255, 255), 1, cv2.LINE_AA)
        if state["msg_big"]:
            cv2.putText(frame, state["msg"][:70], (10, 50), cv2.FONT_HERSHEY_SIMPLEX, 0.72, (255, 220, 240), 2, cv2.LINE_AA)
        else:
            cv2.putText(frame, state["msg"][:90], (10, 46), cv2.FONT_HERSHEY_SIMPLEX, 0.55, (180, 220, 255), 1, cv2.LINE_AA)

        cv2.imshow(WIN, frame)

        while clicks:
            cx_click, cy_click = clicks.pop(0)
            for x1, y1, x2, y2, action in buttons:
                if x1 <= cx_click <= x2 and y1 <= cy_click <= y2:
                    do_action(action)
                    break

        key = cv2.waitKey(1) & 0xFF
        if key == ord("q"):
            break
        elif key == ord("s"):
            do_action(("scan",))
        elif key == ord("c"):
            do_action(("clear",))
        elif key in (ord("+"), ord("=")):
            state["intensity"] = min(1.0, state["intensity"] + 0.1)
        elif key == ord("-"):
            state["intensity"] = max(0.1, state["intensity"] - 0.1)
        elif ord("1") <= key <= ord("6"):
            do_action(("prod", DEMO_CODES[key - ord("1")]))

    database.end_session(conn, session_id)
    cap.release()
    cv2.destroyAllWindows()


# ==================== GLOWORA: SKIN ANALYSIS ====================
#
# Rule-based PLACEHOLDER: lighting affects it a lot. Calibrate the thresholds on real
# photos, or replace the classify_* functions with a trained model. The API only depends
# on the dicts returned by analyze_profile() and analyze_concerns().
import base64
import math

SKIN_TYPES = ["oily", "dry", "combination", "normal"]
SKIN_TONES = ["Fair", "Light", "Medium", "Tan", "Deep"]
UNDERTONES = ["cool", "neutral", "warm"]

FOREHEAD_PT, NOSE_PT = 151, 1          # CHEEK_L/CHEEK_R/FACE_L/FACE_R already exist above
_still_mesh = None


def _get_still_mesh():
    global _still_mesh
    if _still_mesh is None:
        _still_mesh = mp.solutions.face_mesh.FaceMesh(
            static_image_mode=True, max_num_faces=1, refine_landmarks=True,
            min_detection_confidence=0.5)
    return _still_mesh


def decode_image(b64):
    """Base64 (optionally a data URL) -> BGR image."""
    if "," in b64[:60]:
        b64 = b64.split(",", 1)[1]
    img = cv2.imdecode(np.frombuffer(base64.b64decode(b64), np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        raise ValueError("Could not read the image.")
    h, w = img.shape[:2]
    if max(h, w) > 1280:
        s = 1280 / max(h, w)
        img = cv2.resize(img, (int(w * s), int(h * s)))
    return img


def _patch(img, pt, r):
    x, y = int(pt[0]), int(pt[1])
    p = img[max(0, y - r):y + r, max(0, x - r):x + r]
    if p.size == 0:
        raise ValueError("Face is too close to the edge of the photo.")
    return p


def get_skin_patches(img):
    res = _get_still_mesh().process(cv2.cvtColor(img, cv2.COLOR_BGR2RGB))
    if not res.multi_face_landmarks:
        raise ValueError("No face found. Face the camera in good light.")
    h, w = img.shape[:2]
    pts = [(p.x * w, p.y * h) for p in res.multi_face_landmarks[0].landmark]
    face_w = math.hypot(pts[FACE_R][0] - pts[FACE_L][0], pts[FACE_R][1] - pts[FACE_L][1])
    if face_w < 120:
        raise ValueError("Face is too small. Move closer to the camera.")
    r = max(6, int(face_w * 0.05))
    return {"forehead": _patch(img, pts[FOREHEAD_PT], r),
            "nose": _patch(img, pts[NOSE_PT], r),
            "cheeks": [_patch(img, pts[CHEEK_L], r), _patch(img, pts[CHEEK_R], r)]}


def _lab_median(patch):
    lab = cv2.cvtColor(patch, cv2.COLOR_BGR2LAB).reshape(-1, 3).astype(np.float32)
    m = np.median(lab, axis=0)
    return m[0] * 100 / 255, m[1] - 128, m[2] - 128


def _shine(patch):
    hsv = cv2.cvtColor(patch, cv2.COLOR_BGR2HSV)
    return float(((hsv[..., 2] > 225) & (hsv[..., 1] < 70)).mean())


def _texture(patch):
    return float(cv2.Laplacian(cv2.cvtColor(patch, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var())


def classify_tone(cheeks):
    labs = [_lab_median(c) for c in cheeks]
    L = sum(l[0] for l in labs) / len(labs)
    a = sum(l[1] for l in labs) / len(labs)
    b = sum(l[2] for l in labs) / len(labs)
    if L < 20 or L > 92:
        raise ValueError("Lighting is too dark or too bright. Try soft, even light.")
    tone = "Fair" if L >= 72 else "Light" if L >= 62 else "Medium" if L >= 52 else "Tan" if L >= 40 else "Deep"
    hue = math.degrees(math.atan2(b, a))                 # skin is roughly 45-65 degrees
    undertone = "cool" if hue < 50 else "warm" if hue > 62 else "neutral"
    bgr = np.median(np.concatenate([c.reshape(-1, 3) for c in cheeks]), axis=0).astype(int)
    return tone, undertone, "#%02X%02X%02X" % (bgr[2], bgr[1], bgr[0])


def classify_skin_type(forehead, nose, cheeks):
    tz = (_shine(forehead) + _shine(nose)) / 2
    ck = sum(_shine(c) for c in cheeks) / len(cheeks)
    tex = sum(_texture(c) for c in cheeks) / len(cheeks)
    if tz > 0.06 and ck > 0.05:
        return "oily"
    if tz > 0.05 and ck <= 0.03:
        return "combination"
    if tz < 0.02 and ck < 0.02 and tex > 60:
        return "dry"
    return "normal"


def analyze_profile(img):
    """Journey step 2: skin type + tone."""
    p = get_skin_patches(img)
    tone, undertone, tone_hex = classify_tone(p["cheeks"])
    return {"skin_type": classify_skin_type(p["forehead"], p["nose"], p["cheeks"]),
            "skin_tone": tone, "undertone": undertone, "tone_hex": tone_hex}


def analyze_concerns(img):
    """Journey step 5 (optional). Acne detection would need a trained model."""
    p = get_skin_patches(img)
    found = []
    a = sum(_lab_median(c)[1] for c in p["cheeks"]) / 2
    if a > 19:
        found.append("Redness")
    spots = 0.0
    for patch in p["cheeks"] + [p["forehead"]]:
        L = cv2.cvtColor(patch, cv2.COLOR_BGR2LAB)[..., 0].astype(np.float32)
        spots = max(spots, float((cv2.GaussianBlur(L, (0, 0), 6) - L > 12).mean()))
    if spots > 0.03:
        found.append("Dark spots")
    if sum(_texture(c) for c in p["cheeks"]) / 2 > 80:
        found.append("Dryness")
    if (_shine(p["forehead"]) + _shine(p["nose"])) / 2 > 0.10:
        found.append("Excess oil")
    return found


if __name__ == "__main__":
    main()