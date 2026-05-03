# ISA 1 — Cryptography Presentation & Demo Script

**Project:** Dulag Community Complaint System (CCS)  
**Course:** Information Security and Assurance 1  
**Topic chosen:** Hash functions — **SHA-256** (implemented as **PBKDF2-HMAC-SHA256** for passwords)

Use this file as your slide outline (copy sections into PowerPoint/Google Slides) and as your spoken script during the demo.

---

## Part A — Slide outline (presentation content)

### Slide 1 — Title

- **Title:** Design and implementation of cryptography in the Dulag Community Complaint System  
- **Subtitle:** Modern hashing (SHA-256 family) to protect stored passwords  
- **Names / section / date**

---

### Slide 2 — Project requirement (from instructions)

- Build a simple online system with **UI + backend + database**.  
- Integrate **one** cryptographic approach to secure **data in the database**.  
- Our choice: **Topic 3 — Hash functions (SHA-256)** applied to **user passwords**.  
- Rule from instructions: **do not store plaintext sensitive data** (e.g. passwords).

---

### Slide 3 — What system we implemented

- **Web application:** Community complaint submission + admin dashboard.  
- **Users:** Admins/officers log in; admins manage users and complaints.  
- **Stack:** PHP (backend), MySQL (database), HTML/CSS/JS (browser).  
- Cryptography applies to the **authentication layer** (who can access the system).

---

### Slide 4 — Hashing vs encryption (instructions ask you to distinguish)

| | **Hashing (what we use for passwords)** | **Encryption** |
|--|----------------------------------------|----------------|
| **Goal** | One-way fingerprint; verify without storing the secret | Hide data; must decrypt to read |
| **Reversible?** | No (in practice you don’t “decode” a password hash) | Yes, with the correct key |
| **Our use** | Password column in `users` | Not used for passwords in this project |

---

### Slide 5 — How SHA-256 appears in our solution

- Assignment topic: **SHA-256**.  
- **Implementation:** **PBKDF2-HMAC-SHA256** — still **SHA-256–based**, but with:  
  - a **random salt** per user (same password → different stored value),  
  - **many iterations** (slows brute-force and rainbow tables).  
- Stored string shape (example):  
  `pbkdf2-sha256$100000$<salt_base64>$<64-char hex>`  
- **Why not only `hash('sha256', password)`?** Too fast and weak for passwords; PBKDF2 is the standard way to use SHA-256 safely here.

---

### Slide 6 — Cryptographic module (code location)

- **File:** `includes/crypto_password.php`  
- **`ccs_password_hash($plaintext)`** — creates salt, runs PBKDF2-HMAC-SHA256, returns encoded string for the DB.  
- **`ccs_password_verify($plaintext, $stored)`** — recomputes digest and compares with **`hash_equals`** (timing-safe).  
- **Legacy support:** old **bcrypt** hashes (`$2y$...`) still verify until the user logs in once; then we **upgrade** to the new format.

---

### Slide 7 — Where it is applied in the app (mapping to “backend + DB”)

| Action | File | What happens |
|--------|------|----------------|
| Login | `login.php` | Verify password; optionally upgrade hash |
| Fresh install admin | `install.php` | Store hashed password |
| Create admin (utility) | `create_admin_user.php` | Store hashed password |
| Admin adds user | `admin/users.php` | Hash before `INSERT` |
| Change password | `admin/settings.php` | Verify old hash; store new hash |
| Helpers loaded everywhere `functions.php` is used | `includes/functions.php` | `require_once` → `crypto_password.php` |

**Database:** MySQL table **`users`**, column **`password`** — stores **only** the encoded digest, never plaintext.

---

### Slide 8 — Checklist vs official instructions

- **System design:** Login / user management fits “simple online system.”  
- **Cryptographic integration (SHA-256 topic):**  
  - Hash before storage  
  - Login by **comparison** after recomputing the same derivation  
- **Components:** Web UI, PHP backend, MySQL, dedicated crypto module.  
- **Demo:** Show functionality + show DB contents (hashed form) + explain algorithm role.

---

### Slide 9 — Summary

- **One topic:** SHA-256 family via PBKDF2-HMAC-SHA256 for passwords.  
- **Secure by design:** No plaintext passwords in the database; salted, iterated hashing; safe compare on login.  
- **Demo:** Browser login + phpMyAdmin view of `users.password`.

---

## Part B — Demo script (what to say and do)

**Total time:** about 5–8 minutes (adjust with your professor).

### 1. Opening (30–45 seconds)

**Say:**  
“We implemented the ISA 1 cryptography requirement on our Dulag Community Complaint System. We chose **hash functions — SHA-256**, specifically **PBKDF2-HMAC-SHA256**, to protect **admin and officer passwords** in MySQL. The assignment asked us not to store plaintext sensitive data; our password column stores only one-way derived values.”

**Do:** Show Slide 2–3 or the title slide.

---

### 2. Concept (45–60 seconds)

**Say:**  
“We clearly separate **hashing** from **encryption**. Passwords are **hashed**: we cannot recover the original password from the database. Login works by taking what the user types, running the **same** derivation with the **stored salt and iteration count**, and comparing the result using a **timing-safe** comparison. We are **not** encrypting passwords with a key for later decryption—that would be the wrong tool.”

**Do:** Show Slide 4–5.

---

### 3. Live system (1–2 minutes)

**Do:**

1. Start **XAMPP** → **Apache** + **MySQL**.  
2. Browser: `http://localhost/CCS/login.php` (adjust path if your folder name differs).  
3. Log in with a valid account.

**Say:**  
“This is the real login flow. The password travels over HTTPS in production; on localhost it’s HTTP for development only. On the server we never persist the raw password—we only verify it against the stored PBKDF2-HMAC-SHA256 record.”

Optional: open **`includes/crypto_password.php`** in the editor for 10 seconds and point to `ccs_password_hash` / `ccs_password_verify`.

---

### 4. Database proof (2–3 minutes) — *most important for “show secured data”*

**Do:**

1. Open **phpMyAdmin** → select your CCS database.  
2. Open table **`users`**.  
3. Point to the **`password`** column.

**Say:**  
“This satisfies the requirement to **show how data is secured before/at storage**. Each value starts with **`pbkdf2-sha256$`** followed by iterations, salt, and digest. You cannot read the user’s password from this column. If I create a new user in **Admin → User Management**, a new row appears with a **different** salt and digest even if someone reused the same password.”

Optional: add a throwaway user, refresh phpMyAdmin, show the new hash.

---

### 5. Map back to instructions (30–45 seconds)

**Say:**  
“We have **UI, backend, database, and a cryptographic module**. Our algorithm choice matches **Topic 3: SHA-256**, implemented securely via PBKDF2-HMAC-SHA256, which is what security guidelines recommend instead of a single fast SHA-256 of the password.”

**Do:** Show Slide 8–9.

---

### 6. Q&A preparation (short answers)

- **“Why PBKDF2 and not just SHA-256?”**  
  Single SHA-256(password) is too fast to guess; PBKDF2 adds salt and iterations so offline attacks are harder.

- **“Where is the salt?”**  
  Embedded in the stored string (middle segment, base64).

- **“Can you decrypt the password column?”**  
  No—that’s hashing, not encryption.

- **“What about complaint text in the database?”**  
  That’s separate; this project scope for cryptography is **password hashing** per our chosen topic. Encryption (e.g. AES) would be a different assigned topic.

---

## Part C — How this maps to each instruction bullet

| Instruction | How we satisfied it |
|-------------|---------------------|
| Simple online system | CCS: complaints + admin dashboard + login |
| **One** cryptographic approach | Hashing / SHA-256 family only for passwords (no mixing as “main” second topic) |
| SHA-256: hash before storage | `ccs_password_hash()` before INSERT/UPDATE on `users.password` |
| SHA-256: login via hash comparison | `ccs_password_verify()` on login and when checking current password |
| UI + backend + DB | Browser + PHP + MySQL |
| Cryptographic module | `includes/crypto_password.php` |
| Do not store plaintext passwords | Only PBKDF2 strings (or legacy bcrypt until upgraded) |
| Distinguish encryption vs hashing | Passwords = hashing; slides + verbal explanation |
| Demo: functionality | Live login |
| Demo: secured storage | phpMyAdmin → `users.password` |
| Demo: explain algorithm | PBKDF2-HMAC-SHA256 + salt + iterations + `hash_equals` |

---

*End of document — copy Part A into slides; use Part B as your spoken script; use Part C if your professor asks for a requirement traceability matrix.*
