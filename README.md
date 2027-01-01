# Dismas Karimi — Engineering Portfolio

Astro + Tailwind CSS frontend with a PHP 8 / MySQL backend for dynamic project case studies, technical articles, reader interactions and private content administration.

## Application structure
- src/ — Astro pages, shared components, portfolio copy and styling.
- backend/api/ — PHP REST API and server-rendered project/article detail pages.
- backend/config.example.php — template for private server configuration; never store the live configuration in Git.
- database/schema.sql — MySQL/MariaDB schema.
- database/seed.sql — two initial case studies and two starter technical articles.
- deploy/public_html/ — Apache routing and upload-directory protection.
- .github/workflows/deploy.yml — Node/Astro build and cPanel deployment.
- .github/workflows/validate-migration.yml — build and PHP syntax validation on the migration branch.

## Local frontend development
Use Node.js 24:
    npm ci
    npm run dev
    npm run build
    npm run preview

The static frontend can be previewed locally. PHP-backed content pages and admin features require PHP 8.1+, MySQL/MariaDB, Composer dependencies and the private config.php file.

## Truehost first-time setup
1. Create the MySQL database and a dedicated database user in cPanel.
2. Copy backend/config.example.php to /home/CPANEL_USER/config.php. Fill in database connection details, a unique random HMAC key, the domain, public email and random HMAC key.
3. Keep config.php one directory above public_html.
4. Run database/schema.sql in phpMyAdmin.
5. Configure the GitHub Actions secrets and variables described in backend/README.md.
6. Review and merge truehost-migration into main to enable automated deployment.
7. Manually upload backend/bin/create-admin.php with cPanel File Manager into a private folder outside public_html, then run it from cPanel Terminal/SSH. Run database/seed.sql in phpMyAdmin after the admin exists.
8. Delete the uploaded administrator setup script. The automated workflow does not deploy this one-time script.

## GitHub Actions deployment settings
Secrets:
- OPENAITRUEHOSTAPITOKEN — must be a cPanel UAPI API token, not a Truehost Client Area Bearer API key.
- CPANEL_USERNAME — cPanel account username.

Repository variables:
- CPANEL_HOST — cPanel hostname, without https:// or port.
- CPANEL_HOME — actual account home directory, for example /home/CPANEL_USER.

The deploy workflow builds Astro, installs PHP production dependencies and uploads the static site and PHP backend using cPanel UAPI. It preserves existing /uploads/ files.

## Public routes
- / — portfolio homepage, led by completed project case studies.
- /projects/ — read-only project listing.
- /projects/{slug}/ — database-backed project case study.
- /blog/ — engineering article listing.
- /blog/{slug}/ — article with blog-only reader interactions.
- /consultations/ — Cal.com booking embed.
- /admin/ — private dashboard login and content management.

## Contact
info@dismaskarimi.com

See backend/README.md for API routes, setup commands and security behaviour.
