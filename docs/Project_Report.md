# SmartNotes – AI-Powered Online Notes Sharing Platform
**Project Report (Information and Web Technology)**

| | |
|---|---|
| Student name / enrollment | ________________ |
| Course / Semester | ________________ |
| Guide | ________________ |
| Institute / Year | ________________ |

## Certificate
This is to certify that the project "SmartNotes" was carried out by the student named above under my guidance as part of the IWT curriculum.  Guide signature: __________  Date: ______

## Acknowledgement
I thank my guide, faculty and classmates for their support and feedback during this project.

## 1. Abstract
SmartNotes is a web platform where students upload, discover, preview and download academic notes and previous-year papers. Admins review uploads and student comments or solutions before publication. Students earn contribution points and badges, and can use optional AI tools (summaries, MCQs, explanations, revision questions and a chatbot). It is built with PHP, MySQL, Bootstrap and runs locally on XAMPP.

## 2. Introduction
Study material is scattered across chat groups and drives, hard to search and often unverified. SmartNotes gathers it in one organized, moderated library.

## 3. Problem Statement
Students lack a single, trustworthy, searchable place for notes and past papers, and there is no incentive to share quality material.

## 4. Objectives
- Provide moderated upload, search, preview and download of PDFs and common study files (images, DOCX and CSV).
- Organize resources by subject, semester and department.
- Reward contributors with points, badges and a leaderboard.
- Offer optional AI-assisted learning without making the system depend on AI.
- Keep the system secure (hashed passwords, CSRF protection, validated uploads).

## 5. Existing System
WhatsApp/Telegram groups, shared drives and paper photocopies: no search, no moderation, duplicates, broken links, no tracking.

## 6. Proposed System
A role-based web application (Student, Admin) with moderated publishing, smart search, secure file delivery, gamification and optional AI features.

## 7. Hardware Requirements
Dual-core CPU, 4 GB RAM (8 GB recommended), 2 GB free disk, internet connection (for CDN libraries and AI).

## 8. Software Requirements
Windows 10/11, XAMPP (Apache, MySQL/MariaDB, PHP 8.1+), a modern browser, VS Code (optional).

## 9. Technology Used
HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons, PHP (PDO, sessions, cURL), MySQL, PDF.js, Chart.js, QRCode.js, Web Speech API, Gemini API / OpenRouter (optional).

## 10. System Architecture
```mermaid
flowchart LR
  B[Browser: HTML/CSS/JS, PDF.js, Chart.js] -->|HTTP| A[Apache + PHP]
  A -->|PDO| D[(MySQL smartnotes)]
  A -->|PHP file delivery| F[(uploads/ outside direct access)]
  A -->|cURL, optional| AI[Gemini / OpenRouter]
```
Pattern: page controllers (PHP) + shared helpers (`includes/`, `config/`) + JSON endpoints (`api/`).

## 11. ER Diagram
```mermaid
erDiagram
  USERS ||--o{ NOTES : uploads
  USERS ||--o{ PREVIOUS_YEAR_PAPERS : uploads
  USERS ||--o{ DOWNLOADS : makes
  USERS ||--o{ FAVORITES : saves
  USERS ||--o{ RECENTLY_VIEWED : views
  USERS ||--o{ CONTRIBUTION_POINTS : earns
  USERS ||--o{ NOTIFICATIONS : receives
  USERS ||--o{ REPORTS : files
  USERS ||--o{ AI_HISTORY : generates
  SUBJECTS ||--o{ NOTES : classifies
  SEMESTERS ||--o{ NOTES : groups
  DEPARTMENTS ||--o{ NOTES : groups
  DEPARTMENTS ||--o{ USERS : belongs
  NOTES ||--o{ NOTE_TAGS : has
  TAGS ||--o{ NOTE_TAGS : labels
  NOTES ||--o{ DOWNLOADS : counted
  NOTES ||--o{ REPORTS : reported
```

## 12. Data Flow Diagram
**Level 0:** Student and Admin interact with the SmartNotes system; the system reads/writes the database and file store, and optionally calls the AI provider.
```mermaid
flowchart TD
  S[Student] -->|register, login, upload, search, download| P((SmartNotes))
  AD[Admin] -->|approve, manage, announce| P
  P <--> DB[(Database)]
  P <--> FS[(Private study-file storage)]
  P -.optional.-> AI[AI provider]
```
**Level 1 (upload and approval):** Student uploads a PDF, supported raster image, DOCX or CSV note (question papers remain PDF-only) → validation (extension, detected MIME/content, size) → SHA-256 duplicate check → store file with a random name → insert "pending" record → Admin reviews → approve (publish, +points, notify) or reject (reason, notify). Student comments and solutions on approved notes also enter a pending review queue before becoming public.

## 13. Database Design
Main tables: users, departments, semesters, subjects, categories, notes (including optional subject code, scheme and admission-batch fields), note_comments, previous_year_papers, downloads, favorites, recently_viewed, contribution_points, notifications, reports, ai_history, activity_logs, tags, note_tags, login_attempts, settings. Keys, unique constraints (e.g. one favorite per student per note, one point award per item, unique file hash) and indexes are in `database/smartnotes_db.sql`.

## 14. Module Description
- **Authentication:** register, login, logout, profile, password change, login lockout, roles.
- **Notes:** upload with a department/semester-filtered course-subject dropdown, optional course-code/scheme/batch details, edit metadata, delete pending/rejected, status tracking.
- **Papers:** upload, filters (subject, semester, year, type), approval.
- **Search:** keyword, filters, sorting, pagination, suggestions, voice search.
- **Files:** PDF.js preview for PDFs, inline preview for raster images, secure download for all supported note formats. DOCX and CSV are download-only.
- **Engagement:** moderated comments and solutions, favorites, history, points, badges, leaderboard, notifications, QR sharing.
- **Admin:** students, notes, approvals, papers, subjects/semesters/departments/categories, reports, announcements, analytics, AI settings, activity log.
- **AI (optional):** summarizer, MCQ generator, explainer, revision questions, chatbot.

## 15. Screenshots
Insert screenshots after running the project: landing page, register/login, student dashboard, upload form, PDF preview, admin approvals, analytics, AI assistant.

## 16. Testing
| # | Test | Expected | Result |
|---|---|---|---|
| 1 | Register with valid data | Account created | |
| 2 | Register with duplicate email | Rejected with message | |
| 3 | 5 wrong passwords | Locked for 15 min | |
| 4 | Upload unsupported type or non-PDF renamed .pdf | Rejected | |
| 5 | Upload supported image, DOCX, or CSV note | Saved with original extension and downloadable after approval | |
| 6 | Upload same file twice | Duplicate message | |
| 7 | Student opens /admin/dashboard.php | 403 | |
| 8 | Open /uploads/notes/x.pdf directly | 403 | |
| 9 | Download while logged out | Redirect to login | |
| 10 | Approve note | Points +10 once, notification | |
| 11 | Search with `' OR 1=1 --` | Treated as plain text, no error | |
| 12 | AI without API key | Friendly "unavailable" message | |
| 13 | View page source | No API key visible | |
(Fill the Result column during your demo.)

## 17. Advantages
Free, moderated, searchable, secure file delivery, motivates contributors, works without AI.

## 18. Limitations
No email-based password reset (needs SMTP); AI limited by free-tier quotas and cannot read scanned PDFs; PDF.js/Bootstrap load from CDNs (internet needed); no virus scanning of uploads; bookmark collections not implemented.

## 19. Future Scope
Email verification and reset, OCR for scanned notes, mobile app, ratings, bookmark collections, institution-wide single sign-on.

## 20. Conclusion
SmartNotes delivers a complete, secure, moderated notes-sharing system using only free tools, with optional AI that enhances learning without becoming a dependency.

## 21. References
PHP Manual (php.net); MySQL Reference Manual; Bootstrap 5 docs; PDF.js (mozilla.github.io/pdf.js); Chart.js docs; QRCode.js; MDN Web Speech API; OWASP Cheat Sheet Series; Google AI for Developers (Gemini API); OpenRouter docs.
