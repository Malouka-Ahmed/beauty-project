"""
Glowora skin analysis (skin type, skin tone, undertone, concerns).

Extracted from the new beauty_tryon.py so the website can use it WITHOUT importing
db.py / beauty.db (beauty_tryon.py opens the database the moment it is imported).
Needs only: opencv-python, numpy, mediapipe (all already used by the project).

Rule-based PLACEHOLDER: lighting affects it a lot. Calibrate the thresholds on real
photos, or replace the classify_* functions with a trained model later. Callers only
depend on the dicts returned by analyze_profile() and analyze_concerns().
"""
import math

import cv2
import mediapipe as mp
import numpy as np

SKIN_TYPES = ["oily", "dry", "combination", "normal"]
SKIN_TONES = ["Fair", "Light", "Medium", "Tan", "Deep"]
UNDERTONES = ["cool", "neutral", "warm"]

# MediaPipe Face Mesh landmark indices
CHEEK_L, CHEEK_R = 205, 425
FACE_L, FACE_R = 234, 454
FOREHEAD_PT, NOSE_PT = 151, 1

_still_mesh = None


def _get_still_mesh():
    global _still_mesh
    if _still_mesh is None:
        _still_mesh = mp.solutions.face_mesh.FaceMesh(
            static_image_mode=True, max_num_faces=1, refine_landmarks=True,
            min_detection_confidence=0.5)
    return _still_mesh


def shrink(img, max_side=1280):
    """Downscale big photos so analysis is fast and thresholds behave consistently."""
    h, w = img.shape[:2]
    if max(h, w) > max_side:
        s = max_side / max(h, w)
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
    """Skin type + tone + undertone. Raises ValueError with a user-friendly message."""
    p = get_skin_patches(img)
    tone, undertone, tone_hex = classify_tone(p["cheeks"])
    return {"skin_type": classify_skin_type(p["forehead"], p["nose"], p["cheeks"]),
            "skin_tone": tone, "undertone": undertone, "tone_hex": tone_hex}


def analyze_concerns(img):
    """Optional step. Acne detection would need a trained model."""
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
