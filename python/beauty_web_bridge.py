"""
AI Beauty - WEB BRIDGE for the virtual try-on.

Reuses the teammates' beauty_tryon.py (imported, NOT modified) so the makeup,
barcode decoding and product list are exactly the same. The difference: this
script has no buttons of its own. Instead it talks to the website through files,
the same way face_landmarks.py does:

  OUT  storage/app/tryon_live.json            current state (website reads this)
  OUT  public/uploads/analysis/tryon_frame.jpg latest frame with makeup (website shows this)
  IN   storage/app/tryon_command.json          commands (website writes this)

Command file examples (the website writes ONE of these, overwriting the file):
  {"action": "apply", "code": "0816657022513"}   apply a product by barcode number
  {"action": "scan"}                              start scanning with the camera
  {"action": "stop_scan"}
  {"action": "clear"}                             remove all makeup
  {"action": "intensity", "value": 0.8}           0.1 .. 1.0
  {"action": "quit"}                              stop this script

Usage:
    python beauty_web_bridge.py              (headless, for the website)
    python beauty_web_bridge.py --show       (also opens a preview window, Q quits)
    python beauty_web_bridge.py --camera 1   (use a different camera)
    python beauty_web_bridge.py --tryon-dir "D:\\path\\to\\folder"   (where beauty_tryon.py lives)
"""
import argparse
import json
import os
import sys
import time

import cv2
import mediapipe as mp
import numpy as np

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SKIP_DIRS = {"venv", ".venv", "node_modules", "vendor", ".git", "__pycache__", "storage", "public"}


def log(message):
    try:
        print(message)
        sys.stdout.flush()
    except Exception:
        pass


# ------------------------------------------------------------
# 0. Find and import the teammates' code (without changing it)
# ------------------------------------------------------------
def find_tryon_folder():
    """Look for beauty_tryon.py in this folder, then anywhere in the project (3 levels deep)."""
    if os.path.exists(os.path.join(BASE_DIR, "beauty_tryon.py")):
        return BASE_DIR
    root = os.path.dirname(BASE_DIR)
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = [d for d in dirnames if d not in SKIP_DIRS]
        if "beauty_tryon.py" in filenames:
            return dirpath
        if dirpath[len(root):].count(os.sep) >= 3:
            dirnames[:] = []
    return None


def resolve_output(relative_path):
    """Same rule as face_landmarks.py: project-relative path (root or python/ subfolder)."""
    local = os.path.join(BASE_DIR, relative_path)
    if os.path.isdir(os.path.dirname(local)):
        return local
    return os.path.join(os.path.dirname(BASE_DIR), relative_path)


parser = argparse.ArgumentParser()
# Positional args let Laravel launch it exactly like face_landmarks.py:
#   python beauty_web_bridge.py <result_json_path> <frame_image_path>
parser.add_argument("result_pos", nargs="?", default=None, help=argparse.SUPPRESS)
parser.add_argument("frame_pos", nargs="?", default=None, help=argparse.SUPPRESS)
parser.add_argument("--show", action="store_true", help="also show a preview window")
parser.add_argument("--camera", type=int, default=0)
parser.add_argument("--tryon-dir", default=None,
                    help="folder that contains beauty_tryon.py (if it is not inside this project)")
parser.add_argument("--result", default=resolve_output(os.path.join("storage", "app", "tryon_live.json")))
parser.add_argument("--frame", default=resolve_output(os.path.join("public", "uploads", "analysis", "tryon_frame.jpg")))
parser.add_argument("--command", default=resolve_output(os.path.join("storage", "app", "tryon_command.json")))
args = parser.parse_args()

RESULT_PATH = args.result_pos or args.result
FRAME_PATH = args.frame_pos or args.frame
COMMAND_PATH = args.command

for target in (RESULT_PATH, FRAME_PATH, COMMAND_PATH):
    directory = os.path.dirname(target)
    if directory and not os.path.isdir(directory):
        os.makedirs(directory, exist_ok=True)


def write_result(**fields):
    """Atomically publish the latest state for the web UI."""
    payload = {
        "pid": os.getpid(),
        "running": True,
        "finished": False,
        "error": None,
        "face_detected": False,
        "scanning": False,
        "message": "",
        "last_scanned_code": None,
        "intensity": 0.7,
        "applied": {"lipstick": None, "blush": None},
        "fps": 0.0,
        "frames": 0,
        "frame_id": 0,
        "updated_at": time.time(),
        "frame_file": None,
    }
    payload.update(fields)
    tmp_path = RESULT_PATH + ".tmp"
    try:
        with open(tmp_path, "w", encoding="utf-8") as handle:
            json.dump(payload, handle, indent=2)
        os.replace(tmp_path, RESULT_PATH)
    except Exception as exc:
        log(f"Could not write live result: {exc}")


def publish_frame(frame):
    tmp_path = FRAME_PATH + ".tmp.jpg"
    try:
        cv2.imwrite(tmp_path, frame, [int(cv2.IMWRITE_JPEG_QUALITY), 80])
        os.replace(tmp_path, FRAME_PATH)
        return True
    except Exception as exc:
        log(f"Could not write live frame: {exc}")
        return False


tryon_dir = args.tryon_dir or find_tryon_folder()
if tryon_dir is None or not os.path.exists(os.path.join(tryon_dir, "beauty_tryon.py")):
    log("ERROR: could not find beauty_tryon.py.")
    log('Tell me where it is, e.g.:  python beauty_web_bridge.py --tryon-dir "D:\\path\\to\\their\\folder"')
    write_result(running=False, finished=True, error="beauty_tryon.py was not found.")
    sys.exit(1)

sys.path.insert(0, tryon_dir)
try:
    import beauty_tryon as bt  # safe: its main() only runs when executed directly
except Exception as exc:
    log(f"ERROR: could not import beauty_tryon.py: {exc}")
    write_result(running=False, finished=True, error=f"Import of beauty_tryon failed: {exc}")
    sys.exit(1)

log(f"Using try-on code from: {tryon_dir}")


# ------------------------------------------------------------
# 1. Helpers
# ------------------------------------------------------------
def summarize(prod):
    if prod is None:
        return None
    return {k: prod.get(k) for k in ("brand", "name", "shade", "type", "hex", "finish")}


def render_makeup(frame, pts, face_w, applied, i):
    """Same blending numbers as beauty_tryon.main(), pulled out so we can call it."""
    if applied["blush"]:
        frame = bt.apply_color(frame, bt.blush_mask(pts, face_w, frame.shape),
                               applied["blush"]["hex"], 0.6 * i, lum_weight=0.0)
    if applied["lipstick"]:
        lmask = bt.lips_mask(pts, face_w, frame.shape)
        is_gloss = applied["lipstick"].get("finish") == "gloss"
        if is_gloss:
            strength, lum_weight = min(0.55, 0.2 + 0.35 * i), 0.35
        else:
            strength, lum_weight = min(0.95, 0.4 + 0.55 * i), 0.6
        frame = bt.apply_color(frame, lmask, applied["lipstick"]["hex"], strength, lum_weight=lum_weight)
        if is_gloss:
            frame = bt.add_gloss_highlight(frame, pts, face_w, i, lmask)
    return frame


def use_product(prod, applied, st):
    applied[prod["type"]] = prod
    st["message"] = f"{prod['brand']} {prod['name']} - {prod['shade']}"
    log("Applied: " + st["message"])


def handle_command(cmd, applied, st):
    """Returns True if the script should quit."""
    action = str(cmd.get("action", "")).lower()
    if action == "apply":
        code = str(cmd.get("code", ""))
        prod = bt.lookup_product(code)
        if prod:
            use_product(prod, applied, st)
        else:
            st["message"] = f"Unknown product code: {code}"
    elif action == "scan":
        st["scanning"] = True
        st["message"] = "Scanning - hold the barcode inside the box"
    elif action == "stop_scan":
        st["scanning"] = False
        st["message"] = "Scan stopped"
    elif action == "clear":
        applied["lipstick"] = applied["blush"] = None
        st["message"] = "Cleared"
    elif action == "intensity":
        try:
            st["intensity"] = max(0.1, min(1.0, float(cmd.get("value", 0.7))))
        except (TypeError, ValueError):
            pass
    elif action == "quit":
        return True
    return False


# ------------------------------------------------------------
# 2. Camera + MediaPipe
# ------------------------------------------------------------
try:
    face_mesh = mp.solutions.face_mesh.FaceMesh(
        max_num_faces=1, refine_landmarks=True,
        min_detection_confidence=0.5, min_tracking_confidence=0.5)
except AttributeError:
    msg = ("This mediapipe version has no mp.solutions (the API beauty_tryon.py uses). "
           "Try: pip install mediapipe==0.10.14")
    log("ERROR: " + msg)
    write_result(running=False, finished=True, error=msg)
    sys.exit(1)

cap = cv2.VideoCapture(args.camera)
cap.set(cv2.CAP_PROP_FRAME_WIDTH, 960)
cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 540)
cap.set(cv2.CAP_PROP_FPS, 30)
if not cap.isOpened():
    log("ERROR: Could not open the camera.")
    write_result(running=False, finished=True,
                 error="Could not open the camera. Close other apps using it, or try --camera 1.")
    face_mesh.close()
    sys.exit(1)

log("Camera started. Waiting for commands...")
log(f"Command file: {COMMAND_PATH}")
log(f"State file:   {RESULT_PATH}")
log(f"Frame file:   {FRAME_PATH}")

applied = {"lipstick": None, "blush": None}
st = {"intensity": 0.7, "scanning": False, "message": "Ready", "last_code": None}


def snapshot(**extra):
    return dict(
        running=True,
        face_detected=extra.pop("face_detected", False),
        scanning=st["scanning"],
        message=st["message"],
        last_scanned_code=st["last_code"],
        intensity=round(st["intensity"], 2),
        applied={"lipstick": summarize(applied["lipstick"]), "blush": summarize(applied["blush"])},
        frame_file=FRAME_PATH,
        **extra,
    )


write_result(**snapshot())

# ------------------------------------------------------------
# 3. Main loop
# ------------------------------------------------------------
n = 0
frame_id = 0
fps = 0.0
prev_time = 0.0
last_cmd_mtime = 0.0
face_found = False
error_text = None

try:
    while True:
        ok, raw = cap.read()
        if not ok:
            error_text = "Lost the camera feed."
            break
        n += 1
        state_changed = False

        # --- commands from the website ---
        if n % 5 == 0 and os.path.exists(COMMAND_PATH):
            try:
                mtime = os.path.getmtime(COMMAND_PATH)
                if mtime > last_cmd_mtime:
                    last_cmd_mtime = mtime
                    with open(COMMAND_PATH, "r", encoding="utf-8") as handle:
                        cmd = json.load(handle)
                    state_changed = True
                    if handle_command(cmd, applied, st):
                        break
            except (OSError, ValueError) as exc:
                log(f"Ignoring unreadable command file: {exc}")

        # --- barcode scan (same crop logic as beauty_tryon.py) ---
        if st["scanning"] and n % 3 == 0:
            rh, rw = raw.shape[:2]
            bx1, bx2 = int(rw * .12), int(rw * .88)
            by1, by2 = int(rh * .15), int(rh * .70)
            code = bt.decode_barcode(raw[by1:by2, rw - bx2:rw - bx1])
            if code:
                st["scanning"] = False
                st["last_code"] = code
                state_changed = True
                log("Scanned: " + code)
                prod = bt.lookup_product(code)
                if prod:
                    use_product(prod, applied, st)
                else:
                    st["message"] = f"Not recognized ({code})"

        # --- face + makeup ---
        frame = cv2.flip(raw, 1)
        h, w = frame.shape[:2]
        res = face_mesh.process(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
        face_found = bool(res.multi_face_landmarks)
        if face_found:
            lm = res.multi_face_landmarks[0].landmark
            pts = [(p.x * w, p.y * h) for p in lm]
            face_w = float(np.hypot(pts[bt.FACE_R][0] - pts[bt.FACE_L][0],
                                    pts[bt.FACE_R][1] - pts[bt.FACE_L][1]))
            frame = render_makeup(frame, pts, face_w, applied, st["intensity"])

        if st["scanning"]:
            cv2.rectangle(frame, (int(w * .2), int(h * .25)), (int(w * .8), int(h * .6)), (80, 255, 120), 3)

        # --- fps ---
        now = time.time()
        if prev_time:
            fps = 0.9 * fps + 0.1 * (1.0 / max(now - prev_time, 1e-6))
        prev_time = now

        # --- publish for the website ---
        if n % 3 == 0 and publish_frame(frame):
            frame_id += 1
        if state_changed or n % 5 == 0:
            write_result(**snapshot(face_detected=face_found, fps=round(fps, 1), frames=n, frame_id=frame_id))

        if args.show:
            cv2.imshow("AI Beauty Try-On (bridge)", frame)
            if (cv2.waitKey(1) & 0xFF) == ord("q"):
                break
except KeyboardInterrupt:
    pass
finally:
    cap.release()
    face_mesh.close()
    if args.show:
        cv2.destroyAllWindows()
    final = snapshot(face_detected=False, fps=0.0, frames=n, frame_id=frame_id)
    final.update(running=False, finished=True, error=error_text)
    write_result(**final)
    log("Program ended.")