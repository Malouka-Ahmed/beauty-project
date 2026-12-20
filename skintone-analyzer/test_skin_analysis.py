import cv2
from beauty_tryon import analyze_profile, analyze_concerns

# Open webcam
cap = cv2.VideoCapture(0)

if not cap.isOpened():
    print("ERROR: Could not open camera.")
    exit()

print("Camera opened successfully!")
print("Look at the camera and press SPACE to capture.")
print("Press Q to quit.")

while True:
    ret, frame = cap.read()

    if not ret:
        print("Could not read camera frame.")
        break

    cv2.imshow("Glowora - Skin Analysis Test", frame)

    key = cv2.waitKey(1) & 0xFF

    if key == ord(" "):
        print("\nAnalyzing your skin...")

        try:
            profile = analyze_profile(frame)
            concerns = analyze_concerns(frame)

            print("\n===== GLOWORA SKIN ANALYSIS =====")
            print("Skin type:", profile["skin_type"])
            print("Skin tone:", profile["skin_tone"])
            print("Undertone:", profile["undertone"])
            print("Tone color:", profile["tone_hex"])
            print("Possible concerns:", concerns if concerns else "None detected")
            print("================================")

        except ValueError as e:
            print("\nAnalysis failed:", e)

        except Exception as e:
            print("\nUnexpected error:", e)

    elif key == ord("q"):
        break

cap.release()
cv2.destroyAllWindows()