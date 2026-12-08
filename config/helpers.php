<?php
declare(strict_types=1);

/**
 * Escapes text safely for HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Detects the application's base URL prefix (supports root and XAMPP subdirectories).
 */
function baseUrl(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    // PHP's built-in server routes all requests from the project root and sets SCRIPT_NAME to the request path
    if (PHP_SAPI === 'cli-server') {
        $base = '';
        return $base;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/');
    $base = ($dir === '' || $dir === '.') ? '' : $dir;
    return $base;
}

/**
 * Builds an application URL preserving any subdirectory base path.
 */
function url(string $path = '/'): string
{
    $normalized = '/' . ltrim($path, '/');
    $base = baseUrl();
    if ($normalized === '/' && $base !== '') {
        return $base . '/';
    }
    return $base . $normalized;
}

/**
 * Redirects to an application route and halts execution.
 */
function redirect(string $path, int $statusCode = 302): never
{
    header('Location: ' . url($path), true, $statusCode);
    exit;
}

/**
 * Stores a one-time flash alert in the PHP session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Reads and removes the current flash alert from the session.
 */
function readAndClearFlash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Formats a database datetime/date string for French display.
 */
function formatDate(?string $value, bool $withTime = false): string
{
    if (!$value) {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($value);
        return $dt->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Throwable) {
        return '—';
    }
}

/**
 * Formats a database datetime for HTML5 datetime-local input values.
 */
function formatDatetimeLocal(?string $value): string
{
    if (!$value) {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\TH:i');
    } catch (Throwable) {
        return '';
    }
}

function priorityBadgeClass(string $priority): string
{
    return match ($priority) {
        'urgente' => 'bg-danger',
        'moyenne' => 'bg-warning text-dark',
        default   => 'bg-secondary',
    };
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'réparée'       => 'bg-success',
        'non réparable' => 'bg-dark',
        'signalée'      => 'bg-secondary',
        default         => 'bg-info text-dark',
    };
}

function etatBadgeClass(string $etat): string
{
    return match ($etat) {
        'fonctionnel'  => 'bg-success',
        'hors service' => 'bg-danger',
        default        => 'bg-warning text-dark',
    };
}

function roleBadgeClass(string $role): string
{
    return match ($role) {
        'admin'      => 'bg-danger',
        'technicien' => 'bg-primary',
        default      => 'bg-success',
    };
}

function roleDisplayLabel(string $role): string
{
    return match ($role) {
        'admin'      => 'Administrateur',
        'technicien' => 'Technicien',
        default      => 'Employé',
    };
}

/**
 * Renders a PHP view file with shared layout context variables.
 */
function render(string $view, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);

    $viewFile = __DIR__ . '/../views/' . ltrim($view, '/') . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        echo 'Vue introuvable : ' . e($view);
        return;
    }

    $shared = $GLOBALS['__view_context'] ?? [];
    extract($shared, EXTR_SKIP);
    extract($data, EXTR_OVERWRITE);

    require $viewFile;
}
