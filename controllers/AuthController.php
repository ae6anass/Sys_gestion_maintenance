<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController
{
    public static function getLogin(): void
    {
        $user = AuthMiddleware::currentUser();
        if ($user) {
            redirect(AuthMiddleware::getDefaultDashboardForRole($user['role']));
        }
        render('auth/login', ['error' => null, 'email' => '']);
    }

    public static function postLogin(): void
    {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $user = User::findByEmail($email);
        if (!$user || !User::verifyPassword($password, $user['mot_de_passe'])) {
            render('auth/login', [
                'error' => 'Email ou mot de passe incorrect.',
                'email' => $email,
            ], 401);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        setFlash('success', "Bienvenue {$user['prenom']} {$user['nom']} !");
        redirect(AuthMiddleware::getDefaultDashboardForRole($user['role']));
    }

    public static function getRegister(): void
    {
        $user = AuthMiddleware::currentUser();
        if ($user) {
            redirect(AuthMiddleware::getDefaultDashboardForRole($user['role']));
        }
        render('auth/register', ['error' => null, 'form' => []]);
    }

    public static function postRegister(): void
    {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $prenom = trim((string)($_POST['prenom'] ?? ''));
        $telephone = trim((string)($_POST['telephone'] ?? ''));
        $service = trim((string)($_POST['service'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || $password === '') {
            render('auth/register', [
                'error' => 'Veuillez remplir tous les champs obligatoires.',
                'form'  => $_POST,
            ], 400);
            return;
        }

        try {
            $user = User::create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'telephone' => $telephone,
                'service'   => $service,
                'email'     => $email,
                'password'  => $password,
                'role'      => 'employe',
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            setFlash('success', 'Compte créé avec succès !');
            redirect(AuthMiddleware::getDefaultDashboardForRole($user['role']));
        } catch (DomainExceptionCode $e) {
            $message = $e->errorCode === 'DUPLICATE_EMAIL'
                ? 'Cet email possède déjà un compte.'
                : 'Erreur lors de la création du compte.';
            render('auth/register', [
                'error' => $message,
                'form'  => $_POST,
            ], 400);
        }
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        setFlash('info', 'Vous avez été déconnecté.');
        redirect('/login');
    }

    public static function getProfile(): void
    {
        $user = AuthMiddleware::requireAuth();
        render('profile/edit', ['user' => $user, 'error' => null]);
    }

    public static function postProfile(): void
    {
        $user = AuthMiddleware::requireAuth();

        try {
            User::updateProfile((int)$user['id'], $_POST);
            setFlash('success', 'Profil mis à jour avec succès.');
            redirect('/profile');
        } catch (DomainExceptionCode $e) {
            $message = $e->errorCode === 'DUPLICATE_EMAIL'
                ? 'Cet email est déjà utilisé par un autre compte.'
                : 'Erreur lors de la mise à jour du profil.';
            render('profile/edit', [
                'user'  => array_merge($user, $_POST),
                'error' => $message,
            ], 400);
        }
    }

    public static function switchDemoRole(): void
    {
        $role = (string)($_POST['role'] ?? '');
        $demoMap = [
            'admin'      => 2,
            'technicien' => 1,
            'employe'    => 3,
        ];

        $user = null;
        if (isset($demoMap[$role])) {
            $user = User::findById($demoMap[$role]);
        }
        if (!$user && in_array($role, ['admin', 'technicien', 'employe'], true)) {
            $byRole = User::findByRole($role);
            $user = $byRole[0] ?? null;
        }

        if (!$user) {
            redirect('/login');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        setFlash('info', "Vue basculée sur {$user['prenom']} {$user['nom']} ({$user['role']}).");
        redirect(AuthMiddleware::getDefaultDashboardForRole($user['role']));
    }
}
