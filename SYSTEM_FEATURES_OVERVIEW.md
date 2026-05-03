# Dulag CCS – System Features Overview

This document summarizes the features of the Dulag Community Complaint System (CCS) from end to end: user flows, admin flows, real‑time chat, data model, key files, and how everything connects.

## 1) User-Facing Features

- Complaint submission (`complaint_form.php`)
  - Quick templates (Waste, Road, Water, Safety, Noise, Custom) prefill category/subject and show helpful placeholders.
  - Required fields validation; detailed description with placeholder guidance (no boilerplate text saved).
  - Location helper: pick from barangays, use current geolocation, or choose on map (Leaflet + OpenStreetMap).
  - Priority selection (Low/Medium/High/Urgent).
  - Attach evidence (images/docs), drag-and-drop preview, size/type validation.

- Submission handling (`submit_complaint.php`)
  - Generates unique complaint number (e.g., `CCSYYYYMM####`).
  - Persists complaint, attachments, and logs initial status (`pending`).
  - Sends the user to success page with the complaint number (and optional notification email).

- Review and progress updates (`review.php`)
  - Users can look up their complaint by complaint number.
  - Shows admin status history, notes, and proof images (with modal viewing and download links).
  - Allows rating and feedback submission (with anonymous option) after resolution.
  - Quick Chat widget: enter complaint number to load the conversation and chat with admin without loading full details.
    - Messenger-style chat bubbles with sender (User/Admin) + timestamps.
    - Messages persist in DB and reload on refresh.
    - Enter to send; Shift+Enter for newline; input auto-clear; no page reload.
    - Polling (~3s) + new message indicator; responsive on mobile/desktop.

## 2) Admin-Facing Features

- Admin authentication and layout (`admin/*`)
  - Protected routes; role awareness (admin/officer).
  - Sidebar navigation to Dashboard, Complaints, Users, Announcements, Reports, Settings, and Chat Box.

- Complaints management (`admin/complaints.php`)
  - Filters (status/category/search), sorting by submission time.
  - Bulk actions (assign officer, update status, delete/soft-delete) with notes and optional proof uploads.
  - Quick links to view complaint details.

- Complaint details (`admin/complaint_details.php`)
  - Full complainant info and complaint content.
  - Timeline of status changes, admin notes, and proof attachments (image/video/doc previews where applicable).
  - Per-complaint chat embedded on the page: same Messenger-style UI used by the user, with polling and optimistic sends.

- Chat Box (messenger-like) (`admin/chat.php`)
  - Left sidebar: conversation threads grouped by complaint number showing last message snippet, sender, and time.
  - Search by complaint number; auto-refresh list every 15s.
  - Right panel: live conversation with that complaint number (polls every ~3s); enter to send; timestamps and sender labels.

## 3) Real-Time Chat (User ↔ Admin)

- Data persistence
  - Table: `complaint_messages` (auto-created if missing) stores `complaint_id`, `sender_type` (user/admin), `sender_id`, `message`, `created_at`.

- API endpoints
  - `chat_api.php?action=list&complaint=CCS...&since_id=N`
    - Returns chronological messages for a complaint, optionally only those after `since_id` for efficient polling.
  - `chat_api.php?action=send` (POST JSON)
    - Body: `{ complaint: 'CCS...', message: '...', from_public?: true }`.
    - Public/user chat passes `from_public: true` so messages are always marked as sender_type=user even if an admin session is present.

- Clients
  - User side: `review.php` Quick Chat reads/sends via `chat_api.php` (relative path), polls every ~3s, auto-loads history on valid complaint number.
  - Admin side: `admin/chat.php` and `admin/complaint_details.php` use `../chat_api.php` to avoid path issues; same UI/UX.

- UX details
  - Bubbles with sender labels and timestamps; linkified URLs; content sanitized.
  - Enter to send; Shift+Enter newline; input auto-resize and immediate clear on send.
  - Smart autoscroll (only if near the bottom); new message indicator and optional sound.
  - Fully responsive styles for mobile and desktop.

## 4) Status Updates and Evidence

- Status history (`complaint_status_history`)
  - Tracks `old_status`, `new_status`, `changed_by`, `notes`, and `changed_at`.
  - Displayed in timelines for users and admins with clear badges and timestamps.

- Proof attachments (`proof_attachments`)
  - Linked to status history; supports images, videos, and documents; preview where possible.
  - Download links and modal viewer for images.

## 5) Ratings and Reviews

- Users can submit a rating (1–5) and optional feedback after resolution (`review.php`).
- Stored in `reviews` table with timestamps and anonymous option.

## 6) PWA and Frontend Enhancements

- Progressive Web App basics
  - `manifest.json`, service worker `sw.js`, and PWA meta in `includes/header.php`.
  - Mobile-friendly icons and assets in `assets/images/pwa/` and `assets/images/logos/`.

- UI/UX
  - Consistent design tokens (colors, badges, buttons) across user and admin.
  - Responsive layout; accessible focus states; modal image viewer for proofs.

## 7) Database Model (Core Tables)

- `users(id, username, email, password, full_name, role, is_active, ...)`
- `complaints(id, complaint_number UNIQUE, complainant_name, subject, description, category, priority, status, location, assigned_officer_id, ...)`
- `complaint_attachments(id, complaint_id, file_name, file_path, file_type, file_size, ...)`
- `complaint_status_history(id, complaint_id, old_status, new_status, changed_by, notes, changed_at)`
- `proof_attachments(id, complaint_id, status_history_id, file_name, file_path, file_type, file_size, description, uploaded_by, uploaded_at)`
- `reviews(id, complaint_id, rating, feedback, is_anonymous, submitted_at)`
- `complaint_messages(id, complaint_id, sender_type, sender_id, message, created_at)`

Seed/init: `database/community_db.sql` (creates core tables and inserts default admin).

## 8) Key Files Map

- Entry points
  - `index.php` (public entry), `login.php`, `install.php`, `setup_database.php`
  - `includes/` shared headers, footers, config, DB (`includes/db_connect.php`), and helpers (`includes/functions.php`)

- User pages
  - `complaint_form.php`, `submit_complaint.php`, `complaint_success.php`, `review.php`

- Admin pages
  - `admin/header.php`, `admin/dashboard.php`, `admin/complaints.php`, `admin/complaint_details.php`, `admin/chat.php`

- Chat APIs
  - `chat_api.php` (send/list messages)
  - `chat_admin_api.php` (admin conversation list with last message)

- Media/view helpers
  - `view_proof.php`, `admin/view_image.php`

## 9) How to Test End-to-End

1. Submit a complaint via `complaint_form.php`; capture the complaint number shown on success.
2. As user, open `review.php`, enter complaint number:
   - See status history and proofs (as available).
   - Use Quick Chat to send messages; refresh to confirm persistence.
3. As admin, go to `admin/chat.php`:
   - Select the same complaint number and reply.
   - Verify both sides receive messages within ~3 seconds.
4. Update complaint status in `admin/complaint_details.php`, optionally attach proof; verify timeline appears to the user in `review.php`.
5. After resolution, submit a rating and feedback in `review.php`.

## 10) Troubleshooting

- Messages not saving from user side
  - Ensure `chat_api.php` is reachable and `complaint_messages` exists (the API auto-creates it if missing).
  - Use exact complaint number (case-sensitive) like `CCS2025101234`.

- Admin “Message not sent”
  - Confirm the admin client calls `../chat_api.php` (fixed in code).
  - The UI shows the server error reason if send fails (e.g., “Complaint not found”).

- Proof images not previewing
  - Check file type/size, and that `assets/uploads/*` paths are accessible.

- PWA not installing
  - Verify `manifest.json` and `sw.js` serve with correct MIME types and no console errors.

## 11) Future Enhancements (Optional)

- Replace polling with Server‑Sent Events or WebSockets for true real-time push.
- Unread counts and read receipts for chats.
- Email/SMS verification of complaint numbers for chat access.
- Typing indicators, media attachments in chat, and richer notifications.

---
This overview should help you understand the full feature set and where to look in the codebase for each capability.


