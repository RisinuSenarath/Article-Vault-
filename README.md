<<<<<<< HEAD
# PHP Blog Application (HTML/CSS/JS + PHP + MySQL)

This is a simple blog platform with user authentication and blog CRUD.

## Features
- User registration, login, logout (sessions, password hashing)
- Authorization: users can create, edit, delete only their own posts
- Blog CRUD: create, list, view, update, delete
- Clean responsive UI; Markdown editor with live preview (Marked.js)
- Image uploads: upload images and insert Markdown image links in editor
 - Optional description field for posts (used as list excerpt)

## Project Structure
```
public/              # Frontend pages and assets
  index.html         # Home (list blogs)
  blog.html          # Single blog view
  editor.html        # Create/Update blog
  login.html         # Login
  register.html      # Register
  assets/
    styles.css
    app.js
api/                 # PHP API endpoints
  auth_register.php
  auth_login.php
  auth_logout.php
  me.php
  blog_create.php
  blog_update.php
  blog_delete.php
  blog_list.php
  blog_get.php
config.php           # DB config and helpers
db.sql               # Database schema
```

## Local Setup
1. Create the database and tables:
   - Import `db.sql` in your MySQL (e.g., via phpMyAdmin or MySQL client).
2. Configure database credentials:
   - Edit `config.php` or set environment variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT`.
3. Start the development server:
   
   **Option A: Using the provided script (Windows)**
   - Double-click `start-server.bat` in the project root
   
   **Option B: Manual command (Windows with XAMPP)**
   ```bash
   C:\xampp\php\php.exe -S localhost:8000 -t .
   ```
   
   **Option C: Manual command (if PHP is in PATH)**
   ```bash
   php -S localhost:8000 -t .
   ```
   
   Then visit `http://localhost:8000/public/index.html` in your browser.

Notes:
- Ensure PHP extensions mysqli and openssl are enabled.
- Sessions use secure cookie attributes; on HTTP (not HTTPS), it still works but marks cookies as non-secure.

## API Summary
- POST `/api/auth_register.php` { username, email, password }
- POST `/api/auth_login.php` { email, password }
- POST `/api/auth_logout.php`
- GET  `/api/me.php`
- GET  `/api/blog_list.php`
- GET  `/api/blog_get.php?id=ID`
- POST `/api/blog_create.php` { title, content }
- POST `/api/blog_update.php` { id, title, content }
- POST `/api/blog_delete.php` { id }
 - POST `/api/upload_image.php` (multipart/form-data: image)

### Schema change (once): add excerpt/description column
Run this on your MySQL (only once):
```
ALTER TABLE `blogPost` ADD COLUMN `excerpt` VARCHAR(500) NULL AFTER `content`;
```
The app will use `excerpt` when present, otherwise it falls back to the first 300 chars of content.

## Hosting (Free Hosts like InfinityFree / 000WebHost)
1. Create a new PHP hosting site and a MySQL database in the host dashboard.
2. Upload files via File Manager or FTP into the site root. Make sure `public/` and `api/` directories are preserved.
3. Update `config.php` with host-provided DB credentials (host, db name, username, password, port). Some hosts require `localhost` to be replaced with a given hostname.
4. Import `db.sql` using the host's phpMyAdmin.
5. Set your public URLs:
   - Home: `https://your-domain/public/index.html`
   - Consider creating an `.htaccess` to rewrite `/` to `/public/index.html` (optional, depends on host config).

### Optional: .htaccess to redirect root to public/
Create `.htaccess` in the project root:
```
RewriteEngine On
RewriteRule ^$ public/index.html [L]
```

## Security Notes
- Passwords are hashed with `password_hash` / `password_verify`.
- All modifying endpoints require a session; ownership checks enforce authorization.
- For production, serve over HTTPS.

## Troubleshooting

## Images
### Upload
- In `public/editor.html`, use the Upload Image control to choose an image.
- The file is uploaded to `/public/assets/uploads/` and a Markdown image tag is inserted at the cursor: `![alt](/public/assets/uploads/filename.ext)`.

### Limits & Types
- Max size: 5 MB
- Allowed types: JPEG, PNG, GIF, WebP

### Server Paths
- Files are saved under `public/assets/uploads/`. Ensure the directory is writable by PHP.

- 500 errors: check PHP error logs in your host dashboard.
- Login state not persisting: ensure sessions are enabled and cookies are allowed; verify domain is consistent (`www` vs apex`).
- DB connection failed: verify credentials, remote DB access permissions, and correct host/port.

=======
# Article-Vault-
Blog site using html, css, php, js and mysql
>>>>>>> d8d2b99ff20649a66a74ab6ea7f2d1b146aa7769
