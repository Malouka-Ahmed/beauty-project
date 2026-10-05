# AI Beauty Application

This repository contains the AI Beauty platform built on Laravel 13, SQLite, and Blade with Tailwind CSS.

## Architecture Guidelines
- Authentication: Simple custom auth controllers or standard Laravel auth routes (`AuthController`: register, login, logout).
- Models:
  - `User`: HasOne `BeautyProfile`, HasMany `Review`, BelongsToMany `Product` (wishlist).
  - `BeautyProfile`: BelongsTo `User`. Attributes: `skin_type`, `skin_tone`, `undertone`, `skin_concerns` (array/json), `budget`, `makeup_preference`.
  - `Product`: HasMany `Review`, BelongsToMany `User` (wishlisted_by). Attributes: `name`, `brand`, `category`, `description`, `price`, `skin_type`, `skin_concerns`, `undertone`, `shade`, `finish`, `ingredients`, `image`.
  - `Review`: BelongsTo `User`, BelongsTo `Product`. Attributes: `rating` (1-5), `review`.
- Routes:
  - Auth: `GET /register`, `POST /register`, `GET /login`, `POST /login`, `POST /logout`.
  - Profile: `GET /profile`, `PUT /profile/beauty-profile`.
  - Products: `GET /products`, `GET /products/{id}`.
  - Reviews: `POST /products/{id}/reviews`.
  - Wishlist: `POST /products/{id}/wishlist`, `DELETE /products/{id}/wishlist`, `GET /wishlist` and in `/profile`.


## Prototype Implementation Status
- **Authentication**: Custom authentication flows (`AuthController`) for register, login, and logout with validation.
- **Models & Relationships**:
  - `User`: HasOne `BeautyProfile`, HasMany `Review`, BelongsToMany `Product` (`wishlist`).
  - `BeautyProfile`: Attributes: `skin_type`, `skin_tone`, `undertone`, `skin_concerns` (json/array), `budget`, `makeup_preference`.
  - `Product`: Attributes: `name`, `brand`, `category`, `description`, `price`, `skin_type`, `skin_concerns`, `undertone`, `shade`, `finish`, `ingredients`, `image`.
  - `Review`: Attributes: `rating` (1-5), `review`, `user_id`, `product_id`.
  - `Wishlist`: Pivot table linking users and products with timestamps.
- **Seeding**: 34 realistic beauty and skincare products across 9 categories (Foundation, Concealer, Blush, Bronzer, Lipstick, Cleanser, Moisturizer, Serum, Sunscreen), 5 seed users (including `demo@example.com` / `password`), 108 verified reviews, and pre-populated wishlists.
- **Views & UI**:
  - Responsive Tailwind CSS with rose/stone styling, Google fonts (`Plus Jakarta Sans` & `Playfair Display`).
  - Home landing page (`/`), product catalog with filters and search (`/products`), product detail with reviews and star ratings (`/products/{id}`), beauty profile dashboard (`/profile`), and wishlist management (`/wishlist`).

- **AI Beauty Bar & Computer Vision Diagnostics**:
  - Realtime mode launches the original `face_landmarks.py` webcam engine (MediaPipe 468/478-point FaceLandmarker + OpenCV) as a detached process; live metrics and the annotated frame are streamed back into the page by polling `GET /beauty-bar/live/status`.
  - Upload mode analyses JPG/PNG/WEBP/HEIC portraits on the server through `analyze_face.py` (PHP GD normalises every upload to JPEG first, so AVIF/HEIC camera files decode reliably).
  - Automatic classification of skin tone (Fair to Deep), undertone (Warm, Cool, Neutral), and face shape geometry from forehead + cheek patch sampling.
  - Instant product shade and skincare formula matching based on analyzed skin undertone.
  - Realtime routes: `POST /beauty-bar/live/start`, `GET /beauty-bar/live/status`, `POST /beauty-bar/live/stop`, `GET /beauty-bar/live/results`.
  - Live session state: `storage/app/face_live.json`, live preview frame: `public/uploads/analysis/live_frame.jpg`, analyzer logs: `storage/logs/live_analyzer.log`.
  - Note: the realtime camera window opens on the machine running the server (correct for local Herd development).


