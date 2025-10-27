# TicketApp Twig

A robust Ticket Management Web Application using Twig templates (standalone PHP app). It demonstrates templating structure, data flow, authentication, CRUD, consistent design, responsive layout, accessibility, and clear error handling.

## Tech Stack
- PHP (Standalone)
- Twig (Templating)
- Composer (Dependency manager)

## Setup (Windows)
1. Install PHP: https://windows.php.net/download/
2. Install Composer: https://getcomposer.org/
3. In this project folder, run:
   ```sh
   composer install
   php -S localhost:8000 -t public
   ```
4. Open `http://localhost:8000/` in your browser.

If `composer install` fails, you can run `composer require twig/twig` to fetch Twig.

## Project Structure
```
public/           # Front controller and assets
  index.php       # Router + controllers
  assets/
    css/styles.css
    js/app.js
src/
  helpers.php     # Auth, validation, JSON persistence, flash utilities
storage/          # JSON data files (initialized automatically)
templates/        # Twig templates
  layouts/base.html.twig
  landing.html.twig
  auth/login.html.twig
  auth/signup.html.twig
  dashboard.html.twig
  tickets/index.html.twig
  tickets/create.html.twig
  tickets/edit.html.twig
composer.json     # Twig dependency and autoload
README.md
```

## Routing & Protected Pages
- `/` Landing (Public)
- `/auth/login` Login
- `/auth/signup` Signup
- `/dashboard` Dashboard (Protected)
- `/tickets` Ticket list (Protected)
- `/tickets/create` Create (Protected)
- `/tickets/edit?id=...` Edit (Protected)
- `/tickets/delete` Delete (Protected, POST with `confirm=1`)
- `/logout` Logout (POST)

Users without a valid session are redirected to `/auth/login`.

## Authentication
- Simulated via PHP session `ticketapp_session`.
- Signup stores users in `storage/users.json` (password hashed).
- Login validates against stored users.
- Logout clears session and returns to the landing page.

### Test Credentials
- Email: `test@ticketapp.local`
- Password: `Password123!`

These are pre-seeded and can also be replaced by signing up your own account.

## Tickets (CRUD)
- Persistence backed by `storage/tickets.json`.
- Fields:
  - `title` (required)
  - `status` (required: `open`, `in_progress`, or `closed`)
  - `description` (optional, max 500 chars)
  - `priority` (optional: `low`, `medium`, `high`)
- Create/Edit validate fields server-side and provide inline errors and toast notifications.
- Delete requires confirmation (`confirm=1`), also guarded by a JS `confirm()` dialog.

## Validation & Error Handling
- Real-time client-side validation (HTML5 + `app.js` hints).
- Server-side validation returns friendly inline error messages.
- Toast/snackbar notifications display success and error feedback.
- Common messages:
  - Unauthorized: “Unauthorized. Please log in.”
  - Loading errors: “Failed to load tickets. Please retry.” (Generic guidance)
  - Session expiry: “Your session has expired — please log in again.”

## Design Consistency & Accessibility
- Max-width: `1440px`, centered layout.
- Hero section with wave SVG and overlapping decorative circles.
- Card-like boxes across pages.
- Responsive grids:
  - Mobile: stacked
  - Tablet/Desktop: multi-column
- Status colors:
  - `open` → Green
  - `in_progress` → Amber
  - `closed` → Gray
- Accessibility:
  - Semantic HTML headings and regions
  - Alt text/labels on images/SVGs
  - Visible focus states and sufficient contrast

## Known Issues
- Running the app requires PHP and Composer installed locally. If not available, the landing page will display guidance rather than full functionality.
- No CSRF protection is implemented as this is a simple standalone demo; avoid deploying as-is to production.

## Development Notes
- Autoload is configured for `TicketApp\\` namespace.
- Twig rendering is centralized in `public/index.php`.
- JSON storage is bootstrapped automatically with sample tickets and test user.