# SmartNotes

SmartNotes is a student website for sharing class notes and previous-year question papers. Students can browse and download approved material. Admins review uploads before they appear in the library.

## What it can do

- Students can register, upload notes, save favorites, and comment or share solutions.
- Notes can be PDF, JPG/JPEG, PNG, GIF, WebP, BMP, DOCX, or CSV files up to 50 MB.
- PDFs and images can be previewed. DOCX and CSV files can be downloaded.
- Previous-year question papers are PDF-only.
- Admins can approve uploads and manage student accounts and study categories.
- Optional AI tools can help explain and summarize study material.

## Run it on Windows

You need XAMPP with MySQL and PHP 8.1 or newer.

1. Start **MySQL** in the XAMPP Control Panel.
2. Make sure the `smartnotes` database is set up. For a new installation, import [`database/smartnotes_db.sql`](./database/smartnotes_db.sql) using phpMyAdmin.
3. Open PowerShell and run:

   ```powershell
   cd C:\Users\HP\Downloads\SmartNotes; & 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t .. dev-router.php
   ```

4. Keep PowerShell open and visit [http://127.0.0.1:8000/SmartNotes/](http://127.0.0.1:8000/SmartNotes/).

If PowerShell says the address is already in use, the server may already be running. Open the link in your browser instead.

The database settings are in `.env`. If you are setting up the project on another computer, copy [`.env.example`](./.env.example) to `.env` and set your MySQL username and password there.

### First admin account

If the database has no admin account, open `http://127.0.0.1:8000/SmartNotes/tools/create_admin.php` and follow the form. After creating the account, delete [`tools/create_admin.php`](./tools/create_admin.php). Then log in at `http://127.0.0.1:8000/SmartNotes/login.php`.

### 50 MB upload limit

The project is configured for uploads up to 50 MB. PHP must allow it too: in `C:\xampp\php\php.ini`, set `upload_max_filesize=50M` and `post_max_size=60M`, then restart the PHP server.

## Where the code lives

- Main pages such as [`upload.php`](./upload.php), [`notes.php`](./notes.php), and [`login.php`](./login.php) handle website screens.
- [`admin/`](./admin/) contains admin pages.
- [`api/`](./api/) handles search and background requests.
- [`config/`](./config/) contains application and database settings.
- [`includes/`](./includes/) contains shared functions, headers, and navigation.
- [`assets/`](./assets/) contains CSS, JavaScript, and images.
- [`database/`](./database/) contains the database setup and update scripts.
- [`uploads/`](./uploads/) stores user files; the files are not meant to be opened directly from this folder.
- [`docs/`](./docs/) contains the project report.
- [`vendor/`](./vendor/) contains the PDF viewing library.

For setup problems, check the XAMPP and PHP settings first. Do not share your `.env` file; it may contain database passwords or API keys.
