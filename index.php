<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/TechnicienController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/NotificationController.php';

$requestUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Serve static assets cleanly when running with PHP's built-in server (php -S)
if (PHP_SAPI === 'cli-server') {
    $assetCandidate = __DIR__ . '/public' . $requestUriPath;
    if ($requestUriPath !== '/' && is_file($assetCandidate)) {
        $ext = strtolower(pathinfo($assetCandidate, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'svg'  => 'image/svg+xml',
            'ico'  => 'image/x-icon',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        readfile($assetCandidate);
        return true;
    }
}

// Strip subdirectory prefix (e.g. /Sys_gestion_maintenance) when hosted under XAMPP htdocs
$base = baseUrl();
$path = $requestUriPath;
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');
if ($path === '//') {
    $path = '/';
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'HEAD') {
    $method = 'GET';
}

try {
    $currentUser = AuthMiddleware::attachContext($path);

    // Home redirect
    if ($method === 'GET' && $path === '/') {
        if (!$currentUser) {
            redirect('/login');
        }
        redirect(AuthMiddleware::getDefaultDashboardForRole($currentUser['role']));
    }

    // Auth & profile routes
    if ($method === 'GET' && $path === '/login') {
        AuthController::getLogin();
    } elseif ($method === 'POST' && $path === '/login') {
        AuthController::postLogin();
    } elseif ($method === 'GET' && $path === '/register') {
        AuthController::getRegister();
    } elseif ($method === 'POST' && $path === '/register') {
        AuthController::postRegister();
    } elseif (($method === 'GET' || $method === 'POST') && $path === '/logout') {
        AuthController::logout();
    } elseif ($method === 'GET' && $path === '/profile') {
        AuthController::getProfile();
    } elseif ($method === 'POST' && $path === '/profile') {
        AuthController::postProfile();
    } elseif ($method === 'POST' && $path === '/demo/switch-role') {
        AuthController::switchDemoRole();
    }

    // Notification routes
    elseif ($method === 'GET' && $path === '/notifications') {
        NotificationController::getNotifications();
    } elseif ($method === 'POST' && $path === '/notifications/read-all') {
        NotificationController::markAllAsRead();
    } elseif ($method === 'POST' && preg_match('#^/notifications/(\d+)/read$#', $path, $m)) {
        NotificationController::markAsRead((int)$m[1]);
    }

    // User (Employé) routes
    elseif ($method === 'GET' && $path === '/users/dashboard') {
        UserController::getDashboard();
    } elseif ($method === 'GET' && $path === '/users/pannes/new') {
        UserController::getReportForm();
    } elseif ($method === 'POST' && $path === '/users/pannes') {
        UserController::createPanne();
    } elseif ($method === 'GET' && $path === '/users/pannes') {
        UserController::getPannesList();
    } elseif ($method === 'GET' && preg_match('#^/users/pannes/(\d+)$#', $path, $m)) {
        UserController::getPanneDetail((int)$m[1]);
    } elseif ($method === 'GET' && $path === '/users/historique') {
        UserController::getHistorique();
    }

    // Technician routes
    elseif ($method === 'GET' && $path === '/technicians/dashboard') {
        TechnicienController::getDashboard();
    } elseif ($method === 'GET' && $path === '/technicians/pannes') {
        TechnicienController::getPannesList();
    } elseif ($method === 'POST' && preg_match('#^/technicians/pannes/(\d+)/accept$#', $path, $m)) {
        TechnicienController::acceptPanne((int)$m[1]);
    } elseif ($method === 'GET' && preg_match('#^/technicians/interventions/(\d+)$#', $path, $m)) {
        TechnicienController::getInterventionForm((int)$m[1]);
    } elseif ($method === 'POST' && preg_match('#^/technicians/interventions/(\d+)$#', $path, $m)) {
        TechnicienController::updateIntervention((int)$m[1]);
    } elseif ($method === 'GET' && preg_match('#^/technicians/equipements/(\d+)/historique$#', $path, $m)) {
        TechnicienController::getEquipmentHistory((int)$m[1]);
    }

    // Admin routes
    elseif ($method === 'GET' && $path === '/admin/dashboard') {
        AdminController::getDashboard();
    } elseif ($method === 'GET' && $path === '/admin/equipements') {
        AdminController::getEquipements();
    } elseif ($method === 'POST' && $path === '/admin/equipements') {
        AdminController::createEquipement();
    } elseif ($method === 'POST' && preg_match('#^/admin/equipements/(\d+)$#', $path, $m)) {
        AdminController::updateEquipement((int)$m[1]);
    } elseif ($method === 'POST' && preg_match('#^/admin/equipements/(\d+)/delete$#', $path, $m)) {
        AdminController::deleteEquipement((int)$m[1]);
    } elseif ($method === 'GET' && $path === '/admin/users') {
        AdminController::getUsers();
    } elseif ($method === 'POST' && preg_match('#^/admin/users/(\d+)/role$#', $path, $m)) {
        AdminController::updateUserRole((int)$m[1]);
    } elseif ($method === 'POST' && preg_match('#^/admin/users/(\d+)/delete$#', $path, $m)) {
        AdminController::deleteUser((int)$m[1]);
    } elseif ($method === 'GET' && $path === '/admin/pannes') {
        AdminController::getPannes();
    } elseif ($method === 'POST' && preg_match('#^/admin/pannes/(\d+)/assign$#', $path, $m)) {
        AdminController::assignTechnicien((int)$m[1]);
    } elseif ($method === 'GET' && $path === '/admin/historique') {
        AdminController::getHistorique();
    } elseif ($method === 'GET' && $path === '/admin/historique/export') {
        AdminController::exportHistoriqueCsv();
    }

    // 404 fallback
    else {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>404 — Page introuvable</title>'
           . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
           . '<body class="bg-light d-flex align-items-center justify-content-center vh-100">'
           . '<div class="text-center"><h1 class="display-5 fw-bold">404</h1>'
           . '<p class="text-muted">La page demandée est introuvable.</p>'
           . '<a href="' . e(url('/')) . '" class="btn btn-primary">Retour à l’accueil</a></div></body></html>';
    }
} catch (PDOException $e) {
    http_response_code(500);
    $cfg = require __DIR__ . '/config/config.php';
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Erreur MySQL — MaintenanceApp</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">'
       . '<div class="card shadow-sm border-0" style="max-width:560px"><div class="card-body p-4">'
       . '<h1 class="h4 text-danger fw-bold mb-3">Connexion MySQL impossible</h1>'
       . '<p class="mb-2">Vérifiez que le service <strong>MySQL</strong> est démarré (ex. dans le panneau de contrôle XAMPP) et que les paramètres de <code>config/config.php</code> sont corrects.</p>'
       . '<ul class="small text-muted mb-3">'
       . '<li>Hôte : <code>' . e($cfg['db']['host']) . ':' . e($cfg['db']['port']) . '</code></li>'
       . '<li>Base : <code>' . e($cfg['db']['name']) . '</code></li>'
       . '<li>Utilisateur : <code>' . e($cfg['db']['user']) . '</code></li>'
       . '</ul>'
       . '<div class="alert alert-secondary small mb-0"><code>' . e($e->getMessage()) . '</code></div>'
       . '</div></div></body></html>';
}
