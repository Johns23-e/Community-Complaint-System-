# ISA 1 — Final presentation (`ppt.md`)

**Course:** Information Security and Assurance 1  
**Topic:** Secure online system using **modern cryptography** (hash functions — **SHA-256 family**)  
**System:** Dulag **Community Complaint System (CCS)** — PHP, MySQL, web UI  

Copy each **Slide** block into PowerPoint/Google Slides.  

- Short hints stay under each slide as *Speaker notes*.  
- A **full read-aloud script** is in [Presentation script (read aloud)](#presentation-script-read-aloud) below — practice with your group and trim to fit your time slot.

---

## Slide 1 — Title

**Title:** Design and Implementation of a Secure Online System Using Modern Cryptography  

**Subtitle:** Dulag Community Complaint System — password protection with PBKDF2-HMAC-SHA256  

**Your name(s) · Section · Date**

*Speaker notes:* State that you chose **one** assigned topic (**Hash Functions — SHA-256**) and built it into a real municipal-style web app.

---

## Slide 2 — Introduction: Why we follow the instructions & how CCS stands out

**Why our system is *correct* relative to the syllabus**

- **One cryptographic focus:** We use **only** the **SHA-256 family** for passwords (**PBKDF2-HMAC-SHA256**) — we do not claim AES/RSA/DH for the same requirement.
- **Every major requirement is traceable:** **Login + registration**; **hash before INSERT**; **verify on login** with a **dedicated module** (`includes/crypto_password.php`); **UI + PHP backend + MySQL** — all demonstrable live.
- **Instructor guidelines:** **No plaintext passwords** in the DB; we can **explain hashing vs encryption** without contradicting the code; design stays **logically consistent** (staff vs admin, same crypto on every password path).

**Compared with many typical student projects**

| Common approach | What we did differently |
|-----------------|-------------------------|
| “Security” = one static login page + screenshot | **End-to-end app:** complaints, announcements, **officer dashboard**, **chat**, admin tools — crypto still **one topic** |
| Weak or unclear hashing (e.g. single fast hash, no salt) | **Salted, iterated** PBKDF2-HMAC-SHA256 + **`hash_equals`** for comparison |
| Crypto only described in slides, not in running code | **Single source of truth:** `ccs_password_hash` / `ccs_password_verify` used from **install, login, register, user management, settings** |

**What makes our project *distinctive* (still honest for grading)**

- **Realistic domain:** Municipal **community complaint system** (Dulag CCS), not a generic “users table only” toy.
- **Staff lifecycle:** **Self-service registration** → session → **My Dashboard** — shows security **and** usability together.
- **Evidence-friendly:** Anyone can open **phpMyAdmin** and see **`pbkdf2-sha256$…`** — direct proof for **Demonstration (20%)**.

*Speaker notes:* Say **“unique”** as **traceable + integrated + professionally hashed** — not “we are the only group that used SHA-256.”

---

## Slide 3 — Project overview (instructions)

**What the course asked for**

- A **simple online system** that uses **cryptography** to protect **database** data.
- Bridge **theory → practice** with a **modern algorithm**.
- Focus on **ONE** cryptographic approach.

**Our answer**

- **Web application:** complaints from citizens + **staff/admin** dashboards.
- **Security focus:** **User passwords** are never stored in plaintext.

*Speaker notes:* Emphasize you are demonstrating **protection of sensitive stored data**, not only “having a login page.”

---

## Slide 4 — Topic choice (assigned topics)

| # | Topic | We used |
|---|--------|--------|
| 1 | AES | — |
| 2 | RSA | — |
| **3** | **Hash / SHA-256** | **Yes — our project** |
| 4 | Diffie-Hellman | — |

**Selection:** **Hash Functions — SHA-256**  

**Important distinction:** Passwords use **hashing** (one-way), **not encryption** (reversible).

*Speaker notes:* Say clearly: **“We did not encrypt passwords with AES or RSA — we hashed them.”**

---

## Slide 5 — System / application design (requirement 1)

**Chosen design areas from the syllabus**

| Syllabus option | How CCS implements it |
|-----------------|-------------------------|
| **Login system** | `login.php` — staff/admin authentication |
| **Registration** | `register.php` — self-service **officer** accounts (hashed passwords, auto-session to **My Dashboard**) |

**Additional context (still one crypto topic)**

- Complaint filing, announcements, officer **My Dashboard**, **Chat**, admin analytics — show **overall system maturity** (supports **Innovation/Creativity**).

*Speaker notes:* Primary fit for requirement 1 is **login + registration**; briefly mention complaints/chat as realistic context.

---

## Slide 6 — Cryptographic integration (requirement 2 — SHA-256)

**Requirements for SHA-256 topic**

| Requirement | Implementation |
|-------------|----------------|
| Hash before storage | `ccs_password_hash()` in **`includes/crypto_password.php`** |
| Login via comparison | `ccs_password_verify()` — recompute derivation, **`hash_equals()`** |

**Algorithm in practice**

- **PBKDF2-HMAC-SHA256** — SHA-256 under the hood, **salt** + **iterations** (not a single naive `SHA256(password)`).

**Stored record shape (demo proof)**

```
pbkdf2-sha256$100000$<salt_base64>$<64-char hex digest>
```

*Speaker notes:* Justify PBKDF2 briefly: satisfies “SHA-256” academically while staying **sound for passwords**.

---

## Slide 7 — Cryptographic module (code map)

**File:** `includes/crypto_password.php`  

| Function | Role |
|---------|------|
| `ccs_password_hash($password)` | Create salt → PBKDF2-HMAC-SHA256 → formatted string |
| `ccs_password_verify($password, $stored)` | Parse → recompute → constant-time compare |
| Legacy | Old **bcrypt** (`$2y$...`) still verifies; upgraded on login |

**Loaded app-wide via** `includes/functions.php`.

**Integrated in**

- `login.php`, `register.php`, `install.php`, `admin/settings.php`, `admin/users.php`, helpers/scripts as needed.

*Speaker notes:* Point to **one** slide with file names — prof often asks “where is the crypto?”

---

## Slide 8 — System components (requirement 3)

| Component | Our stack |
|-----------|-----------|
| **User interface** | Browser HTML/CSS/JS — public site + **`admin/`** area (admin + officer UIs; officer **`officer_dashboard.php`** + **`officer-dashboard.css`**) |
| **Backend** | PHP session handling, complaint/chat logic |
| **Database** | **MySQL** — e.g. `users.password`, complaints, announcements |
| **Cryptographic module** | **`crypto_password.php`** |

*Speaker notes:* Explicitly tick all four bullets from the syllabus on this slide.

---

## Slide 9 — Registration & staff flow (supports functionality + UX)

**Flow**

1. User submits **`register.php`** → password **hashed** → row in **`users`**.
2. Session created → redirect to **`admin/officer_dashboard.php`** (**My Dashboard**).
3. Officer sees **assigned complaints**, chat, profile — admin sees broader tools.

**Security**

- Register path uses the **same** hash/verify stack as login.

*Speaker notes:* Keeps rubric **System Functionality (30%)** strong — you show a **live path**, not screenshots only.

---

## Slide 10 — Demonstration plan (requirement 4)

**Live (or recorded) demo checklist**

| Step | What to show |
|------|----------------|
| 1 | Browser: **`register`** or **`login`** — successful access to correct dashboard (**admin vs officer**). |
| 2 | **phpMyAdmin** → `users` table → **`password` column**: **no plaintext** — show `pbkdf2-sha256$...`. |
| 3 | Optionally add a user in **Admin → Users**; refresh DB — **new hash** appears. |
| 4 | **Explain orally:** hashing vs encryption; salt & iterations in one sentence. |

*Speaker notes:* Requirement 4 explicitly wants **database view** — plan **≥30 seconds** on phpMyAdmin.

---

## Slide 11 — Evaluation criteria mapping

| Criterion | % | How we address it |
|-----------|---|-------------------|
| **System functionality** | 30% | CCS: complaints, registration, dual dashboards, chat, announcements |
| **Correct cryptography** | 40% | PBKDF2-HMAC-SHA256 + salt + iterations + `hash_equals`; no plaintext passwords |
| **Presentation & demo** | 20% | This deck + phpMyAdmin + live login |
| **Innovation/creativity** | 10% | Officer onboarding UX, bcrypt→PBKDF2 upgrade path, scoped officer vs admin RBAC |

*Speaker notes:* End with **“we optimized for Correct Use (40%).”**

---

## Slide 12 — Guidelines compliance

**Do NOT store plaintext passwords** — enforced in code paths above.  

**Encryption vs hashing** — passwords = **hashing**; syllabus encryption topics (AES/RSA) explicitly **not** applied to passwords (correct separation).  

**Libraries** — PHP built-ins `hash_pbkdf2`, `random_bytes`, `hash_equals`; **explain** PBKDF2 + HMAC-SHA256 in Q&A.

**Consistency** — one primary algorithm family (**SHA-256-based hashing**) throughout password lifecycle.

---

## Slide 13 — Submission checklist

- [ ] **Source code** (ZIP/Git or folder) — include `includes/crypto_password.php`  
- [ ] **Presentation slides** — export PDF from this outline if needed  
- [ ] **Recorded demo** — screen capture: login/register + phpMyAdmin `users.password` + 1 minute algorithm explanation  

---

## Slide 14 — Closing

**Takeaway**

- Modern cryptography in CCS = **protecting identities** starting at the **database** (**hashed passwords**).  
- **SHA-256** appears through **PBKDF2-HMAC-SHA256** — correct, defendable student implementation.

**Questions?**

---

## Presentation script (read aloud)

**Suggested total time:** about **12–16 minutes** with the introduction slide (trim if your slot is shorter).  

**Tips:** Pause on **Slide 10** for the **live demo** (or embedded video). One person speaks; another can drive the laptop.

---

### Opening (optional, before Slide 1)

Good morning / afternoon. We are presenting our final project for Information Security and Assurance 1 — a secure online system that applies modern cryptography to protect data stored in MySQL.

---

### Slide 1 — Title

Our project title follows the syllabus: **Design and Implementation of a Secure Online System Using Modern Cryptography**. We implemented the **Dulag Community Complaint System**, a PHP and MySQL web application for municipal complaints. Cryptographically, we focused on **hash functions related to SHA-256** — specifically **PBKDF2 with HMAC-SHA256** for password protection.

---

### Slide 2 — Introduction

Before we walk through details, we want to state clearly why our work **matches the instructor’s instructions** and how it **compares fairly** to other projects. We stayed on **one** assigned topic — hash functions in the **SHA-256** family — implemented as **PBKDF2-HMAC-SHA256**, not as a mix of AES, RSA, and Diffie-Hellman for the same requirement. Every syllabus bullet we claim is **traceable**: login and registration, hash before storage, verification on login, a **dedicated crypto module**, plus UI, backend, and MySQL. Compared with many demos that stop at a single login form, CCS is a **full workflow** — complaints, staff onboarding, role-based dashboards, and chat — while still using **one** cryptographic approach for passwords. We also avoid weak student shortcuts: we use **salt and iterations**, not a single fast hash, and the same functions run from **install, login, register, admin user creation, and password change**. What is **distinctive** is the combination of **realistic local-government context**, **evidence you can see in phpMyAdmin** (`pbkdf2-sha256$…`), and **clean separation of hashing versus encryption** when we explain the design. We are not claiming we are the only group to use SHA-256 — we are claiming **strong alignment, integration, and professional password practice**.

---

### Slide 3 — Project overview

The instructions asked us to build a simple system that integrates cryptography so that **database** data is protected, and to link theory to practice using **one modern approach**. Our system handles community complaints online, while our security emphasis is clear: **we never store plaintext passwords** — only cryptographic digests suited for verification.

---

### Slide 4 — Topic choice

From the four assigned topics, we selected **number three — hash functions using SHA-256**. We deliberately **exclude** symmetric encryption AES, asymmetric RSA, and Diffie-Hellman for our **password** layer, because we need **one-way hashing**, not reversible encryption.

What we use is therefore **password hashing**, not AES-style encryption.

---

### Slide 5 — System design

For Requirement 1, the syllabus suggests examples like login, registration, or messaging. Our main match is **login plus staff registration**: officers register, then reach **My Dashboard**; admins use a separate dashboard. Complaints, announcements, and chat give the application **real-world context** without changing our single crypto topic.

---

### Slide 6 — Cryptographic integration

Requirement 2 for SHA-256 asks us to **hash before storage** and to **verify login by comparison**. We implement both in **`includes/crypto_password.php`**.

On signup or password change we call **`ccs_password_hash`**; on login we call **`ccs_password_verify`**, which derives the same way and compares securely.

In the database you will see strings starting with **`pbkdf2-sha256$`** — iterations, encoded salt, and a fixed-length hexadecimal digest.

We use **PBKDF2-HMAC-SHA256** so the **SHA-256** family appears in HMAC-based iterations and salting — considerably safer than hashing the password once with SHA-256.

---

### Slide 7 — Module and code paths

Our cryptographic module is **`crypto_password.php`**. It exposes **`ccs_password_hash`** and **`ccs_password_verify`**. We also retain compatibility with legacy **bcrypt** hashes until a user logs in successfully, after which we can upgrade stored values.

The module is wired into installation, login, registration, admin-created users, and settings password changes.

---

### Slide 8 — System components

Requirement 3 lists four pieces: interface, backend, database, crypto module.

We have a **web UI** — public pages and an **admin/officer area** — including our refined **Officer Dashboard**.

The **backend** is **PHP**. The **database** is **MySQL** — **`users`** stores hashed passwords.

The **cryptographic module** is the dedicated **`crypto_password.php`** file.

---

### Slide 9 — Registration flow

When someone registers as staff, the password passes through **`ccs_password_hash`** before **`INSERT`**. We then establish a PHP session so they reach **My Dashboard** immediately, without retyping credentials for the demo.

Functionally we show login and registration paths; securely we show that **plaintext never hits the DB**.

---

### Slide 10 — Demo instructions (say this **before** you switch screens)

Part of our grade rubric requires **demonstrating functionality**, **showing** how secrets are represented in the DB, **showing hashed content**, and **explaining how the algorithm is used**.

Watch the browser first: register or login, then dashboard.

Then we open **phpMyAdmin**, table **`users`**, column **`password`**: you will see hashed records, not readable passwords.

Lastly we recap: hashing is **one-way** verification; salts separate users; iterations slow brute force. *(Then perform the clicks.)*

**While demoing browser (say briefly):**

Here is the complaint system or registration — we authenticate, then PHP compares the typed password against the stored PBKDF2 record.

**While demoing phpMyAdmin (say briefly):**

This row proves **Requirement 4**: passwords exist only as **encoded derived values** consistent with hashing.

---

### Slide 11 — Rubric alignment

Our implementation maps to the syllabus weights: functionality across CCS features; **heavy emphasis on correct cryptography**, which was the largest criterion; demonstration through this slide deck plus live phpMyAdmin evidence; creativity in staff onboarding dashboard and gradual migration from bcrypt.

---

### Slide 12 — Guidelines

We satisfy *do not store plaintext passwords*, distinguish **encryption from hashing**, use standard PHP cryptography primitives responsibly, and keep the threat model logically consistent.

---

### Slide 13 — Submission

Deliverables mirror the syllabus: source code package, slides, recorded demo — ours includes registration, login role behavior, dashboard, database evidence, and a short narration of PBKDF2-HMAC-SHA256.

---

### Slide 14 — Closing

In summary: CCS illustrates how **modern, SHA-256-based password derivation** safeguards accounts at rest in MySQL. Thank you — we welcome questions.

---

### If the professor interrupts with quick questions

- **Why PBKDF2?**  
  It applies SHA-256 many times per password with salt, aligning with coursework while resisting rapid guessing compared to single SHA-256.

- **Show encryption.**  
  We deliberately did **not** encrypt passwords — **hashing only**. AES would be reversible with a key; passwords should not be decrypted.

- **Can you decrypt the password column?**  
  No — verifying login reproduces the digest and compares.

---

### Appendix — Optional backup slides

**Q: Why not AES on passwords?**  
AES needs key management and decryption; passwords should be verified with **hashing**.

**Q: Where is ciphertext?**  
Not for passwords — only digests appear in **`users.password`**.

**Appendix screenshot ideas**

- VS Code snippet: `ccs_password_hash` / `ccs_password_verify`.  
- phpMyAdmin: one row blurred email, **password** column visible.

---

*End of `ppt.md` — slide content + spoken script above; export to slides for recording.*
