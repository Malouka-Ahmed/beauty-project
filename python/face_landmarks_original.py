import cv2
import mediapipe as mp
import os
import time


# ============================================================
# 1. MODEL SETUP
# ============================================================

# Get the folder where this Python file is located
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# Location of the MediaPipe model
MODEL_PATH = os.path.join(
    BASE_DIR,
    "face_landmarker.task"
)

# Check if the model exists
if not os.path.exists(MODEL_PATH):
    print("ERROR: face_landmarker.task was not found!")
    print()
    print("Make sure face_landmarker.task is in the")
    print("same folder as face_landmarks.py")
    exit()


# ============================================================
# 2. MEDIAPIPE FACE LANDMARKER
# ============================================================

from mediapipe.tasks import python
from mediapipe.tasks.python import vision

base_options = python.BaseOptions(
    model_asset_path=MODEL_PATH
)

options = vision.FaceLandmarkerOptions(
    base_options=base_options,
    num_faces=1,
    output_face_blendshapes=False,
    output_facial_transformation_matrixes=False
)

detector = vision.FaceLandmarker.create_from_options(
    options
)

print("MediaPipe Face Landmarker loaded successfully!")


# ============================================================
# 3. OPEN WEBCAM
# ============================================================

cap = cv2.VideoCapture(0)

if not cap.isOpened():

    print("ERROR: Could not open webcam.")
    print()
    print("Try changing:")
    print("cv2.VideoCapture(0)")
    print("to:")
    print("cv2.VideoCapture(1)")

    detector.close()
    exit()


# Set webcam resolution
cap.set(cv2.CAP_PROP_FRAME_WIDTH, 1280)
cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 720)


print("Webcam started successfully!")
print()
print("Controls:")
print("Q = Quit")
print("S = Save screenshot")
print()


# ============================================================
# 4. FPS VARIABLES
# ============================================================

previous_time = 0


# ============================================================
# 5. REAL-TIME LOOP
# ============================================================

while True:

    # Capture webcam frame
    success, frame = cap.read()

    if not success:

        print("Could not read frame from webcam.")
        break


    # Mirror the webcam
    frame = cv2.flip(frame, 1)


    # Convert BGR to RGB
    rgb_frame = cv2.cvtColor(
        frame,
        cv2.COLOR_BGR2RGB
    )


    # Convert to MediaPipe image
    mp_image = mp.Image(
        image_format=mp.ImageFormat.SRGB,
        data=rgb_frame
    )


    # Detect face landmarks
    detection_result = detector.detect(
        mp_image
    )


    # ========================================================
    # 6. DRAW LANDMARKS
    # ========================================================

    if detection_result.face_landmarks:

        # Get the first face
        landmarks = detection_result.face_landmarks[0]

        height, width, _ = frame.shape

        # Draw every landmark
        for landmark in landmarks:

            x = int(
                landmark.x * width
            )

            y = int(
                landmark.y * height
            )

            # Make sure point is inside image
            if (
                0 <= x < width
                and
                0 <= y < height
            ):

                cv2.circle(
                    frame,
                    (x, y),
                    1,
                    (0, 255, 0),
                    -1
                )


        # Display landmark count
        cv2.putText(
            frame,
            f"Landmarks: {len(landmarks)}",
            (20, 40),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )


        # Display face detected
        cv2.putText(
            frame,
            "Face Detected",
            (20, 75),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )

    else:

        cv2.putText(
            frame,
            "No Face Detected",
            (20, 40),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )


    # ========================================================
    # 7. CALCULATE FPS
    # ========================================================

    current_time = time.time()

    if previous_time != 0:

        fps = 1 / (
            current_time - previous_time
        )

        cv2.putText(
            frame,
            f"FPS: {int(fps)}",
            (20, 110),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (255, 255, 255),
            2
        )

    previous_time = current_time


    # ========================================================
    # 8. SHOW WEBCAM
    # ========================================================

    cv2.imshow(
        "Real-Time Face Landmark Detection",
        frame
    )


    # ========================================================
    # 9. KEYBOARD CONTROLS
    # ========================================================

    key = cv2.waitKey(1) & 0xFF


    # Press Q to quit
    if key == ord("q"):

        break


    # Press S to save screenshot
    elif key == ord("s"):

        filename = "face_landmark_screenshot.jpg"

        cv2.imwrite(
            filename,
            frame
        )

        print(
            f"Screenshot saved: {filename}"
        )


# ============================================================
# 10. CLEAN UP
# ============================================================

cap.release()

cv2.destroyAllWindows()

detector.close()

print("Program ended.")
