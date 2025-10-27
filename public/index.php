<?php
// Front controller for TicketApp Twig

declare(strict_types=1);

session_start();

// Autoload (requires Composer). If unavailable, app shows setup guidance.
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

require_once __DIR__ . '/../src/helpers.php';

use TicketApp\Helpers as H;

// Configure Twig if available
$twig = null;
if (class_exists('Twig\\Environment')) {
    $loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
    $twig = new \Twig\Environment($loader, [
        'cache' => false,
    ]);
}

// Convenience render function
function render($template, $data = []) {
    global $twig;
    if ($twig) {
        // Attach global flashes and auth state
        $data['flash'] = TicketApp\Helpers::consumeFlashes();
        $data['isAuthenticated'] = TicketApp\Helpers::isAuthenticated();
        $data['currentUser'] = TicketApp\Helpers::currentUser();
        echo $twig->render($template, $data);
    } else {
        // Fallback guidance when Twig/Composer not installed
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8" />'
           . '<meta name="viewport" content="width=device-width,initial-scale=1" />'
           . '<title>TicketApp Setup</title>'
           . '<style>body{font-family:system-ui,Segoe UI,Arial;padding:2rem;background:#f7fafc;color:#1a202c} .card{max-width:720px;margin:2rem auto;background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.08);padding:2rem} .btn{display:inline-block;padding:.7rem 1rem;border-radius:8px;background:#2b6cb0;color:#fff;text-decoration:none} code{background:#edf2f7;padding:.2rem .4rem;border-radius:6px} pre{background:#edf2f7;padding:1rem;border-radius:8px;overflow:auto}</style>'
           . '</head><body><div class="card">'
           . '<h1>TicketApp Twig</h1>'
           . '<p>Composer/Twig not detected. To run the app, install <strong>PHP</strong> and <strong>Composer</strong>, then run:</p>'
           . '<pre>composer install\nphp -S localhost:8000 -t public</pre>'
           . '<p>After setup, revisit <code>http://localhost:8000/</code>.</p>'
           . '<a class="btn" href="https://getcomposer.org/" target="_blank" rel="noopener">Install Composer</a>'
           . '</div></body></html>';
    }
}

// Simple router
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Ensure storage files exist
H::bootstrapStorage();

// Route guards
function requireAuthOrRedirect() {
    if (!TicketApp\Helpers::isAuthenticated()) {
        TicketApp\Helpers::addFlash('error', 'Unauthorized. Please log in.');
        header('Location: /auth/login');
        exit;
    }
}

switch (true) {
    // Landing
    case $path === '/':
        render('landing.html.twig', [
            'title' => 'TicketApp',
            'description' => 'Manage tickets with a clean, responsive UI powered by Twig.'
        ]);
        break;

    // Auth: Login
    case $path === '/auth/login' && $method === 'GET':
        render('auth/login.html.twig');
        break;
    case $path === '/auth/login' && $method === 'POST':
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $errors = H::validateLogin($email, $password);
        if ($errors) {
            H::addFlash('error', 'Invalid credentials or input.');
            render('auth/login.html.twig', ['errors' => $errors, 'old' => ['email' => $email]]);
            break;
        }
        $ok = H::attemptLogin($email, $password);
        if ($ok) {
            H::addFlash('success', 'Welcome back!');
            header('Location: /dashboard');
            exit;
        }
        H::addFlash('error', 'Login failed. Check your email and password.');
        render('auth/login.html.twig', ['old' => ['email' => $email]]);
        break;

    // Auth: Signup
    case $path === '/auth/signup' && $method === 'GET':
        render('auth/signup.html.twig');
        break;
    case $path === '/auth/signup' && $method === 'POST':
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $errors = H::validateSignup($email, $password, $confirm);
        if ($errors) {
            H::addFlash('error', 'Please fix the errors and try again.');
            render('auth/signup.html.twig', ['errors' => $errors, 'old' => ['email' => $email]]);
            break;
        }
        $ok = H::registerUser($email, $password);
        if ($ok) {
            H::addFlash('success', 'Account created. You can now log in.');
            header('Location: /auth/login');
            exit;
        }
        H::addFlash('error', 'Signup failed. Try a different email.');
        render('auth/signup.html.twig', ['old' => ['email' => $email]]);
        break;

    // Logout
    case $path === '/logout':
        H::logout();
        H::addFlash('success', 'You have been logged out.');
        header('Location: /');
        exit;

    // Dashboard
    case $path === '/dashboard':
        requireAuthOrRedirect();
        $tickets = H::loadTickets();
        $stats = H::stats($tickets);
        render('dashboard.html.twig', ['stats' => $stats]);
        break;

    // Tickets index
    case $path === '/tickets' && $method === 'GET':
        requireAuthOrRedirect();
        $tickets = H::loadTickets();
        render('tickets/index.html.twig', ['tickets' => $tickets]);
        break;

    // Create ticket
    case $path === '/tickets/create' && $method === 'GET':
        requireAuthOrRedirect();
        render('tickets/create.html.twig');
        break;
    case $path === '/tickets/create' && $method === 'POST':
        requireAuthOrRedirect();
        $payload = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'status' => trim($_POST['status'] ?? ''),
            'priority' => trim($_POST['priority'] ?? 'medium'),
        ];
        $errors = H::validateTicket($payload);
        if ($errors) {
            H::addFlash('error', 'Please correct the form errors.');
            render('tickets/create.html.twig', ['errors' => $errors, 'old' => $payload]);
            break;
        }
        H::createTicket($payload);
        H::addFlash('success', 'Ticket created successfully.');
        header('Location: /tickets');
        exit;

    // Edit ticket
    case $path === '/tickets/edit' && $method === 'GET':
        requireAuthOrRedirect();
        $id = $_GET['id'] ?? '';
        $ticket = H::findTicket($id);
        if (!$ticket) {
            H::addFlash('error', 'Ticket not found.');
            header('Location: /tickets');
            exit;
        }
        render('tickets/edit.html.twig', ['ticket' => $ticket]);
        break;
    case $path === '/tickets/edit' && $method === 'POST':
        requireAuthOrRedirect();
        $id = $_POST['id'] ?? '';
        $payload = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'status' => trim($_POST['status'] ?? ''),
            'priority' => trim($_POST['priority'] ?? 'medium'),
        ];
        $errors = H::validateTicket($payload);
        if ($errors) {
            H::addFlash('error', 'Please correct the form errors.');
            $ticket = array_merge(['id' => $id], $payload);
            render('tickets/edit.html.twig', ['errors' => $errors, 'ticket' => $ticket]);
            break;
        }
        $ok = H::updateTicket($id, $payload);
        if ($ok) {
            H::addFlash('success', 'Ticket updated successfully.');
        } else {
            H::addFlash('error', 'Update failed.');
        }
        header('Location: /tickets');
        exit;

    // Delete ticket
    case $path === '/tickets/delete' && $method === 'POST':
        requireAuthOrRedirect();
        $id = $_POST['id'] ?? '';
        $confirm = $_POST['confirm'] ?? '0';
        if ($confirm !== '1') {
            H::addFlash('error', 'Please confirm deletion.');
            header('Location: /tickets');
            exit;
        }
        $ok = H::deleteTicket($id);
        if ($ok) {
            H::addFlash('success', 'Ticket deleted.');
        } else {
            H::addFlash('error', 'Delete failed or ticket not found.');
        }
        header('Location: /tickets');
        exit;

    default:
        http_response_code(404);
        render('404.html.twig', ['path' => $path]);
}