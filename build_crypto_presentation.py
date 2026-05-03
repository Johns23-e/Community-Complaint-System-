"""One-off script to generate the course cryptography presentation (.pptx)."""
from pathlib import Path

from pptx import Presentation
from pptx.util import Inches, Pt


def add_title_slide(prs, title, subtitle):
    slide = prs.slides.add_slide(prs.slide_layouts[0])
    slide.shapes.title.text = title
    slide.placeholders[1].text = subtitle


def add_bullet_slide(prs, title, bullets, footer=None):
    slide = prs.slides.add_slide(prs.slide_layouts[1])
    slide.shapes.title.text = title
    tf = slide.placeholders[1].text_frame
    tf.clear()
    for i, line in enumerate(bullets):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.text = line
        p.level = 0
        p.font.size = Pt(20)
    if footer:
        p = tf.add_paragraph()
        p.text = footer
        p.level = 0
        p.font.size = Pt(14)
        p.font.italic = True


def add_two_column_demo_slide(prs):
    slide = prs.slides.add_slide(prs.slide_layouts[5])  # Blank
    title = slide.shapes.add_textbox(Inches(0.5), Inches(0.3), Inches(9), Inches(0.8))
    title.text_frame.text = "Live demo checklist (for your professor)"
    title.text_frame.paragraphs[0].font.size = Pt(32)
    title.text_frame.paragraphs[0].font.bold = True

    body = slide.shapes.add_textbox(Inches(0.6), Inches(1.2), Inches(9), Inches(5.5))
    tf = body.text_frame
    tf.word_wrap = True
    steps = [
        "1. Start XAMPP (Apache + MySQL) and open the site (e.g. http://localhost/CCS/login.php).",
        "2. Log in with a valid admin/officer account.",
        "3. Open phpMyAdmin → database → users table → show password column (hashed only).",
        "4. Optional: Add a user in Admin → User Management; show new row has pbkdf2-sha256$…",
        "5. Explain: login types password → server runs PBKDF2-HMAC-SHA256 → compares to stored value.",
        "6. Contrast: complaint text in DB is normal text (not part of this topic); passwords are hashed.",
    ]
    for i, s in enumerate(steps):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.text = s
        p.font.size = Pt(18)
        p.space_after = Pt(10)


def main():
    prs = Presentation()
    prs.slide_width = Inches(10)
    prs.slide_height = Inches(7.5)

    add_title_slide(
        prs,
        "Secure Dulag CCS — Cryptography Integration",
        "Information Security & Assurance 1\nHash functions (SHA-256 family) for password protection\nCommunity Complaint System (PHP + MySQL)",
    )

    add_bullet_slide(
        prs,
        "Project objective (from instructions)",
        [
            "Design a simple online system that uses modern cryptography to protect data in the database.",
            "Our focus: ONE topic — Hash functions (SHA-256).",
            "Practical rule: never store plaintext passwords; verify login using secure comparison.",
        ],
    )

    add_bullet_slide(
        prs,
        "Our system (what you built)",
        [
            "Web app: Dulag Community Complaint System.",
            "Parts: public complaint flow + admin dashboard (login, users, complaints, announcements).",
            "Stack: PHP backend, MySQL database, browser UI.",
        ],
    )

    add_bullet_slide(
        prs,
        "What we applied — hashing vs encryption",
        [
            "Encryption: reversible (needs a key); used when data must be read back as plaintext.",
            "Hashing (passwords): one-way digest; we store only the digest, not the password.",
            "Login: user enters password → server recomputes digest → compares to database value.",
        ],
    )

    add_bullet_slide(
        prs,
        "SHA-256 in our implementation",
        [
            "Algorithm family: SHA-256 via PBKDF2-HMAC-SHA256 (password-based key derivation).",
            "Why not a single SHA256(password)? Too fast / easy to brute-force; no built-in salt handling.",
            "Our module adds: random salt per user + many iterations (slows guessing attacks).",
            "Stored format (example shape): pbkdf2-sha256$iterations$salt$derived_hex",
        ],
        footer="File in project: includes/crypto_password.php — functions ccs_password_hash() and ccs_password_verify()",
    )

    add_bullet_slide(
        prs,
        "Where it runs in the application",
        [
            "Login: login.php — verify password; upgrade old bcrypt hashes on successful login.",
            "New admin (install): install.php — first admin password stored hashed.",
            "Admin adds user: admin/users.php — hash before INSERT.",
            "Change password: admin/settings.php — verify old hash, store new hash.",
            "Helpers loaded from includes/functions.php → includes/crypto_password.php",
        ],
    )

    add_bullet_slide(
        prs,
        "Alignment with rubric / instructions",
        [
            "System functionality (30%): existing CCS features + secure admin login.",
            "Correct use of cryptography (40%): salted, iterated SHA-256-based hashing; timing-safe compare.",
            "Demo (20%): show DB column + walk through login flow orally.",
            "Creativity (10%): smooth upgrade path from legacy bcrypt to new format.",
        ],
    )

    add_two_column_demo_slide(prs)

    add_bullet_slide(
        prs,
        "Talking points for the professor",
        [
            "\"We do not store plaintext passwords — only derived secrets.\"",
            "\"SHA-256 appears inside HMAC/PBKDF2; that satisfies the SHA-256 topic securely.\"",
            "\"hash_equals avoids timing leaks when comparing digests.\"",
            "If asked “show the hash”: open MySQL users.password after login or after adding a user.",
        ],
    )

    add_bullet_slide(
        prs,
        "Summary",
        [
            "Topic: Hash functions — SHA-256 family applied to password storage.",
            "Module: crypto_password.php; integrated into login and user password lifecycle.",
            "Demo: browser login + phpMyAdmin screenshot or live table view.",
            "Optional slide backup: screenshot of users table password column (redact other columns if needed).",
        ],
    )

    out = Path(__file__).resolve().parent / "ISA1_CCS_Cryptography_Presentation.pptx"
    prs.save(out)
    print(f"Saved: {out}")


if __name__ == "__main__":
    main()
