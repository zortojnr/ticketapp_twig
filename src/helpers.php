<?php
namespace TicketApp;

class Helpers {
    public static function storagePath(string $file): string {
        $base = __DIR__ . '/../storage';
        if (!is_dir($base)) {
            @mkdir($base, 0777, true);
        }
        return $base . DIRECTORY_SEPARATOR . $file;
    }

    public static function bootstrapStorage(): void {
        // Users
        $usersPath = self::storagePath('users.json');
        if (!file_exists($usersPath)) {
            $default = [
                [
                    'email' => 'test@ticketapp.local',
                    'password' => password_hash('Password123!', PASSWORD_DEFAULT),
                    'created_at' => date('c')
                ]
            ];
            file_put_contents($usersPath, json_encode($default, JSON_PRETTY_PRINT));
        }
        // Tickets
        $ticketsPath = self::storagePath('tickets.json');
        if (!file_exists($ticketsPath)) {
            $seed = [
                [
                    'id' => self::generateId(),
                    'title' => 'Welcome Ticket',
                    'description' => 'This is a sample ticket to get you started.',
                    'status' => 'open',
                    'priority' => 'medium',
                    'created_at' => date('c'),
                    'updated_at' => date('c'),
                ],
                [
                    'id' => self::generateId(),
                    'title' => 'Design polish',
                    'description' => 'Improve card shadows and responsive grid spacing.',
                    'status' => 'in_progress',
                    'priority' => 'low',
                    'created_at' => date('c'),
                    'updated_at' => date('c'),
                ],
                [
                    'id' => self::generateId(),
                    'title' => 'Close demo ticket',
                    'description' => 'Mark the sample ticket as closed when done.',
                    'status' => 'closed',
                    'priority' => 'high',
                    'created_at' => date('c'),
                    'updated_at' => date('c'),
                ],
            ];
            file_put_contents($ticketsPath, json_encode($seed, JSON_PRETTY_PRINT));
        }
        // Flashes container
        if (!isset($_SESSION['flashes'])) {
            $_SESSION['flashes'] = [];
        }
    }

    // Auth helpers
    public static function validateSignup(string $email, string $password, string $confirm): array {
        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors['confirm'] = 'Passwords do not match.';
        }
        return $errors;
    }

    public static function validateLogin(string $email, string $password): array {
        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }
        return $errors;
    }

    public static function loadUsers(): array {
        $path = self::storagePath('users.json');
        $json = @file_get_contents($path) ?: '[]';
        $users = json_decode($json, true);
        return is_array($users) ? $users : [];
    }

    public static function saveUsers(array $users): bool {
        $path = self::storagePath('users.json');
        return (bool)file_put_contents($path, json_encode($users, JSON_PRETTY_PRINT));
    }

    public static function registerUser(string $email, string $password): bool {
        $users = self::loadUsers();
        foreach ($users as $u) {
            if (strcasecmp($u['email'], $email) === 0) {
                return false; // already exists
            }
        }
        $users[] = [
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('c'),
        ];
        return self::saveUsers($users);
    }

    public static function attemptLogin(string $email, string $password): bool {
        $users = self::loadUsers();
        foreach ($users as $u) {
            if (strcasecmp($u['email'], $email) === 0 && password_verify($password, $u['password'])) {
                $_SESSION['ticketapp_session'] = [
                    'email' => $u['email'],
                    'token' => bin2hex(random_bytes(16)),
                    'logged_in_at' => time(),
                ];
                return true;
            }
        }
        return false;
    }

    public static function logout(): void {
        unset($_SESSION['ticketapp_session']);
    }

    public static function isAuthenticated(): bool {
        return isset($_SESSION['ticketapp_session']['token']);
    }

    public static function currentUser(): ?array {
        return $_SESSION['ticketapp_session'] ?? null;
    }

    // Flash messages
    public static function addFlash(string $type, string $message): void {
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }

    public static function consumeFlashes(): array {
        $flashes = $_SESSION['flashes'] ?? [];
        $_SESSION['flashes'] = [];
        return $flashes;
    }

    // Tickets
    public static function loadTickets(): array {
        $path = self::storagePath('tickets.json');
        $json = @file_get_contents($path) ?: '[]';
        $tickets = json_decode($json, true);
        return is_array($tickets) ? $tickets : [];
    }

    public static function saveTickets(array $tickets): bool {
        $path = self::storagePath('tickets.json');
        return (bool)file_put_contents($path, json_encode($tickets, JSON_PRETTY_PRINT));
    }

    public static function stats(array $tickets): array {
        $total = count($tickets);
        $open = 0; $inProgress = 0; $closed = 0;
        foreach ($tickets as $t) {
            if ($t['status'] === 'open') $open++;
            elseif ($t['status'] === 'in_progress') $inProgress++;
            elseif ($t['status'] === 'closed') $closed++;
        }
        return [
            'total' => $total,
            'open' => $open,
            'in_progress' => $inProgress,
            'closed' => $closed,
        ];
    }

    public static function validateTicket(array $p): array {
        $errors = [];
        $statusAllowed = ['open', 'in_progress', 'closed'];
        $priorityAllowed = ['low', 'medium', 'high'];
        if (($p['title'] ?? '') === '') {
            $errors['title'] = 'Title is required.';
        }
        if (!in_array($p['status'] ?? '', $statusAllowed, true)) {
            $errors['status'] = 'Status must be open, in_progress, or closed.';
        }
        $desc = $p['description'] ?? '';
        if ($desc !== '' && strlen($desc) > 500) {
            $errors['description'] = 'Description must be 500 characters or fewer.';
        }
        if (!in_array($p['priority'] ?? 'medium', $priorityAllowed, true)) {
            $errors['priority'] = 'Priority must be low, medium, or high.';
        }
        return $errors;
    }

    public static function createTicket(array $p): bool {
        $tickets = self::loadTickets();
        $t = [
            'id' => self::generateId(),
            'title' => $p['title'],
            'description' => $p['description'] ?? '',
            'status' => $p['status'],
            'priority' => $p['priority'] ?? 'medium',
            'created_at' => date('c'),
            'updated_at' => date('c'),
        ];
        array_unshift($tickets, $t);
        return self::saveTickets($tickets);
    }

    public static function findTicket(string $id): ?array {
        if ($id === '') return null;
        $tickets = self::loadTickets();
        foreach ($tickets as $t) {
            if ((string)$t['id'] === (string)$id) {
                return $t;
            }
        }
        return null;
    }

    public static function updateTicket(string $id, array $p): bool {
        $tickets = self::loadTickets();
        $updated = false;
        foreach ($tickets as &$t) {
            if ((string)$t['id'] === (string)$id) {
                $t['title'] = $p['title'];
                $t['description'] = $p['description'] ?? '';
                $t['status'] = $p['status'];
                $t['priority'] = $p['priority'] ?? 'medium';
                $t['updated_at'] = date('c');
                $updated = true;
                break;
            }
        }
        unset($t);
        return $updated ? self::saveTickets($tickets) : false;
    }

    public static function deleteTicket(string $id): bool {
        $tickets = self::loadTickets();
        $countBefore = count($tickets);
        $tickets = array_values(array_filter($tickets, fn($t) => (string)$t['id'] !== (string)$id));
        $changed = $countBefore !== count($tickets);
        return $changed ? self::saveTickets($tickets) : false;
    }

    public static function generateId(): string {
        return bin2hex(random_bytes(8));
    }
}