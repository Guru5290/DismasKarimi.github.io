# Truehost PHP backend

The backend provides a PHP 8 REST API and server-rendered detail pages for the Astro portfolio.

## Requirements
- PHP 8.1+ with PDO MySQL, Fileinfo and Mbstring
- MySQL/MariaDB
- HTTPS/AutoSSL
- Composer 2 on the GitHub Actions runner

## One-time Truehost setup
1. Create a MySQL database and dedicated database user in cPanel. Grant only the privileges required by this application.
2. Copy backend/config.example.php to /home/CPANEL_USER/config.php and fill in database credentials, a unique random HMAC key, canonical domain, public email and a random HMAC key.
3. Keep the live config outside public_html and ensure the PHP account can read it.
4. Execute database/schema.sql in phpMyAdmin.
5. Add GitHub secrets OPENAITRUEHOSTAPITOKEN (a cPanel UAPI token) and CPANEL_USERNAME.
6. Add GitHub variables CPANEL_HOST (hostname without scheme or port) and CPANEL_HOME (actual account home, such as /home/CPANEL_USER).
7. Verify the token type and GitHub settings, then merge truehost-migration into main. A push to main runs the deployment workflow.
8. Create /home/CPANEL_USER/private/setup using cPanel File Manager, then upload backend/bin/create-admin.php to that private folder. Do not put it under public_html.
9. Run php /home/CPANEL_USER/private/setup/create-admin.php through cPanel Terminal/SSH. Choose a unique password of at least 14 characters.
10. Execute database/seed.sql in phpMyAdmin after the admin account exists.
11. Delete the uploaded setup script and remove the now-empty private/setup folder. The deploy workflow does not deploy this one-time script.

## Admin dashboard
Visit /admin/. The dashboard supports project and blog CRUD, Markdown editing, cover uploads, draft/publish controls and comment moderation. The server-side API always checks the administrator session and CSRF token; hiding the page in a browser is not the security boundary.

## Public pages
- /projects/ — completed engineering case studies; project detail pages have no public interactions.
- /blog/ — technical articles and posts. Blog detail pages alone expose likes, approved comments and share links.
- /consultations/ — Cal.com iframe. Change the single Cal.com URL in src/lib/site.ts when the handle is confirmed. Blog article CTAs link to the consultations page.

## API routes
- GET /api/auth/csrf
- POST /api/auth/login
- GET /api/auth/me
- POST /api/auth/logout
- GET /api/projects
- GET /api/projects/{slug}
- GET /api/posts
- GET /api/posts/{slug}
- GET|POST /api/posts/{slug}/likes
- GET|POST /api/posts/{slug}/comments
- GET /api/admin/projects
- POST /api/admin/projects
- GET|PUT|DELETE /api/admin/projects/{id}
- GET /api/admin/posts
- POST /api/admin/posts
- GET|PUT|DELETE /api/admin/posts/{id}
- GET /api/admin/comments?status=pending|approved|rejected|all
- PATCH /api/admin/comments/{id}
- DELETE /api/admin/comments/{id}
- POST /api/admin/uploads

## Security and operations
- Admins use PHP sessions with Secure/HttpOnly/SameSite=Lax cookies, CSRF checks, same-origin validation, an idle timeout and an absolute expiry.
- Every submitted comment begins as pending. Only approved comments are public; the discussion heading/count is suppressed until at least two comments are approved.
- Likes are per-browser cookie, not identity verification or a guarantee of one human per like.
- Comment rate limiting stores an HMAC hash of the remote IP, not the raw address.
- Uploads use random names, MIME validation and a size limit. PHP execution is denied in the uploads directory.
- Deployments overwrite application files but do not delete existing upload media. The one-time administrator setup script is not deployed automatically.
- config.php, database passwords, HMAC secrets and API credentials are excluded from Git and never uploaded by the workflow.
