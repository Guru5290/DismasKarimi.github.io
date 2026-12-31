# Truehost PHP backend

## Requirements
- PHP 8.1+ with PDO MySQL, Fileinfo and Mbstring
- MySQL/MariaDB, HTTPS/AutoSSL and Composer 2 on the GitHub runner

## First-time hosting setup
1. Create a MySQL database and dedicated database user in cPanel. Grant only the privileges required by this application.
2. Copy backend/config.example.php to /home/CPANEL_USER/config.php and fill in database credentials, a unique random HMAC key, canonical domain and Cal.com URL.
3. Keep the live config outside public_html.
4. Execute database/schema.sql in phpMyAdmin.
5. Add GitHub secrets OPENAITRUEHOSTAPITOKEN (cPanel UAPI token) and CPANEL_USERNAME.
6. Add GitHub variables CPANEL_HOST (hostname without protocol or port) and CPANEL_HOME (actual home directory, e.g. /home/CPANEL_USER).
7. Merge this branch into main to run the deployment workflow.
8. Run php /home/CPANEL_USER/private/bin/create-admin.php through cPanel Terminal/SSH. Choose a unique password of at least 14 characters.
9. Execute database/seed.sql in phpMyAdmin after the admin account exists.
10. Remove the administrator-creation script after successful setup.

## API routes
GET /api/auth/csrf; POST /api/auth/login; GET /api/auth/me; POST /api/auth/logout
GET /api/projects; GET /api/projects/{slug}
GET /api/posts; GET /api/posts/{slug}
GET|POST /api/posts/{slug}/likes
GET|POST /api/posts/{slug}/comments
GET /api/admin/projects; POST /api/admin/projects; GET|PUT|DELETE /api/admin/projects/{id}
GET /api/admin/posts; POST /api/admin/posts; GET|PUT|DELETE /api/admin/posts/{id}
GET /api/admin/comments?status=pending|approved|rejected|all
PATCH /api/admin/comments/{id}; DELETE /api/admin/comments/{id}
POST /api/admin/uploads

## Security and operations
- Admin writes require authenticated PHP sessions, same-origin validation and CSRF tokens.
- All comments default to pending; only approved comments are public, and counts are hidden until at least two are approved.
- Likes are anonymous per-browser-cookie and do not prove unique humans.
- Comment rate limiting uses an HMAC hash of the remote IP.
- Uploads use random filenames, size/type checks and protected upload directories.
- Deployments overwrite application files but do not delete existing project uploads.
- Astro admin UI and public page integration are the next frontend milestone.
