# SmartNotes – AI-Powered Online Notes Sharing Platform
Core PHP + MySQL + Bootstrap 5. Runs locally on XAMPP. **PHP 8.1 or newer required.**

## Setup (Windows + XAMPP)
1. Install XAMPP (https://www.apachefriends.org). Open the Control Panel and **Start Apache** and **MySQL**.
2. Copy this `SmartNotes` folder to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/smartnotes_db.sql` → **Go**. The script creates and initializes the `smartnotes` database.
   (For test data, simply register a few student accounts on the site; `database/sample_data.sql` is only a placeholder note.)
4. Check `.env` in the project folder (defaults fit a fresh XAMPP: user `root`, empty password, `APP_BASE_URL=/SmartNotes`).
5. Create the admin: open http://localhost/SmartNotes/tools/create_admin.php, fill the form, then **delete that file**.
6. Open http://localhost/SmartNotes/ – register a student, or log in as admin.
7. If `uploads/` is not writable (rare on Windows): right-click folder → Properties → Security → allow your user to modify.

## Optional AI (free tiers)
Edit `.env`:
- Gemini: `AI_PROVIDER=gemini`, `GEMINI_API_KEY=...` (get a free key at Google AI Studio). Model name is `GEMINI_MODEL` (default `gemini-2.5-flash`).
- OpenRouter: `AI_PROVIDER=openrouter`, `OPENROUTER_API_KEY=...`, and set `OPENROUTER_MODEL` to a model whose id ends in `:free`.
Free tiers have rate and daily limits and model names change over time; if you get an error, check the provider's current model list. Without a key everything else still works. Enable/disable AI in Admin → AI Settings. `.env` is blocked from the web by `.htaccess`.
Needs PHP cURL: in XAMPP it is on by default (`extension=curl` in php.ini).

## If you imported an earlier version
Run `database/update_part4.sql` once in phpMyAdmin (adds the `settings` table), then `database/update_part5.sql` (moderated note discussions) and `database/update_part6.sql` (optional subject code, scheme and admission-batch metadata).

## Feature test checklist
**Student:** register → login → select a course subject from the department/semester dropdown (or enter another exact title), add optional confirmed course metadata, and upload a PDF, JPG/PNG/GIF/WebP/BMP image, DOCX, or CSV note (max 50 MB) → see "Pending" → (admin approves) → notification + 10 points → preview supported files/download → comment or share a solution (admin approves before it appears) → favorite → history → upload a PDF question paper → profile → AI Assistant.
**Admin:** login → dashboard → approve/reject notes, papers, comments, and solutions → manage students (deactivate, reset password) → subjects/semesters/departments/categories → reports → send announcement → analytics → AI settings.
**Security:** student opening /admin/dashboard.php gets 403; /uploads/notes/ is blocked; logged-out download redirects to login; unsupported or mismatched file types and duplicate files are rejected; question papers remain PDF-only; view-source shows no API key.

## Troubleshooting
- **Apache won't start:** port 80 busy (Skype/IIS). Stop that program or change the port in httpd.conf.
- **MySQL won't start:** port 3306 busy or leftover mysqld process; stop it in Task Manager.
- **"Database connection failed":** MySQL stopped, SQL not imported, or wrong `.env` values.
- **Unstyled pages / no PDF preview:** CDNs need internet; confirm `APP_BASE_URL` matches the folder name.
- **Upload fails:** PHP limits – in `php.ini` set `upload_max_filesize=50M` and `post_max_size=60M`, then restart Apache or the PHP development server.
- **Blank page:** open `C:\xampp\apache\logs\error.log` for the PHP error.

## Known limitations
- Password reset by email is not included (needs SMTP); admins can reset a student's password.
- Bookmark collections are not implemented (single favorites list).
- Scanned (image-only) PDFs cannot be read by the AI tools.
- No antivirus scan on uploads. Rate limiting covers login and AI endpoints only.
- Free-service limits (Gemini/OpenRouter quotas, CDNs) can change; check the providers.

## Folder map
`admin/` admin pages · `api/` JSON endpoints (+ `api/ai/`) · `assets/` css/js · `config/` settings, auth, AI · `includes/` layout and helpers · `uploads/` private study files · `database/` SQL · `docs/Project_Report.md` · `tools/create_admin.php`
