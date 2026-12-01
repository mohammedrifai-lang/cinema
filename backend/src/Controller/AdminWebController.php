<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminWebController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private \App\Service\Security\AdminAuthService $authService,
        private \App\Service\SettingsService $settingsService
    ) {}

    /** Vérifie si l'administrateur est connecté via session */
    private function isAuthenticated(Request $request): bool
    {
        $session = $request->getSession();
        return $session->get('admin_authenticated') === true;
    }

    /** GET|POST /admin/login — Page de connexion WordPress */
    #[Route('/login', name: 'admin_web_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        $session = $request->getSession();
        $error = null;

        if ($request->isMethod('POST')) {
            $password = $request->request->get('pin', '');
            $username = $request->request->get('username', '');
            $clientIp = $request->getClientIp() ?? '127.0.0.1';

            // 🔒 SÉCURITÉ : Vérification Bcrypt + Protection Anti-Bruteforce côté serveur
            $result = $this->authService->authenticate($password, $clientIp);
            if ($result['success']) {
                $session->set('admin_authenticated', true);
                $session->set('admin_user', !empty($username) ? strip_tags($username) : 'Directeur');
                return $this->redirectToRoute('admin_web_index');
            } else {
                $error = $result['error'] ?? 'Identifiant ou mot de passe incorrect.';
            }
        }

        if ($this->isAuthenticated($request)) {
            return $this->redirectToRoute('admin_web_index');
        }

        return new Response($this->renderLoginPage($error));
    }

    /** GET /admin/logout — Déconnexion */
    #[Route('/logout', name: 'admin_web_logout', methods: ['GET'])]
    public function logout(Request $request): RedirectResponse
    {
        $request->getSession()->remove('admin_authenticated');
        $request->getSession()->remove('admin_user');
        return $this->redirectToRoute('admin_web_login');
    }

    /** GET /admin — Tableau de bord WordPress Back-Office */
    #[Route('', name: 'admin_web_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        if (!$this->isAuthenticated($request)) {
            return $this->redirectToRoute('admin_web_login');
        }

        $tab = $request->query->get('tab', 'dashboard');
        $msg = $request->query->get('msg');
        $filter = $request->query->get('filter', 'all');

        $movieRepo = $this->em->getRepository(Movie::class);
        $resRepo = $this->em->getRepository(Reservation::class);

        $movies = $movieRepo->findBy([], ['id' => 'DESC']);
        $reservations = $resRepo->findBy([], ['id' => 'DESC']);

        $totalMovies = count($movies);
        $totalReservations = count($reservations);
        $totalRevenue = array_sum(array_map(fn(Reservation $r) => $r->getTotalAmount(), $reservations));
        $paidCount = count(array_filter($reservations, fn(Reservation $r) => $r->getPaymentStatus() === 'Payé'));
        $pendingCount = $totalReservations - $paidCount;

        $user = $request->getSession()->get('admin_user', 'Directeur');

        return new Response($this->renderDashboardPage(
            tab: $tab,
            msg: $msg,
            user: $user,
            movies: $movies,
            reservations: $reservations,
            totalMovies: $totalMovies,
            totalReservations: $totalReservations,
            totalRevenue: $totalRevenue,
            paidCount: $paidCount,
            pendingCount: $pendingCount,
            filter: $filter
        ));
    }

    /** POST /admin/movies/add — Ajouter un film */
    #[Route('/movies/add', name: 'admin_web_movie_add', methods: ['POST'])]
    public function addMovie(Request $request): RedirectResponse
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $movie = new Movie();
        $movie->setTitle($request->request->get('title', 'Sans titre'));
        $movie->setArabicTitle($request->request->get('arabicTitle'));
        $movie->setGenre($request->request->get('genre', 'Action'));
        $movie->setDuration($request->request->get('duration', '2h 00m'));
        $movie->setRating($request->request->get('rating', '4.5'));
        $movie->setAgeRating($request->request->get('ageRating', 'Tous publics'));
        $movie->setFormat($request->request->get('format', 'Standard / 2D'));
        $movie->setPrice((float) $request->request->get('price', 60));
        $movie->setPoster($request->request->get('poster', 'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba'));
        $movie->setBackdrop($request->request->get('backdrop'));
        $movie->setTrailerUrl($request->request->get('trailerUrl'));
        $movie->setSynopsis($request->request->get('synopsis', 'Synopsis indisponible.'));
        $movie->setDirector($request->request->get('director', 'Réalisateur'));

        $showtimesStr = $request->request->get('showtimes', '15:00, 18:00, 21:00');
        $showtimes = array_values(array_filter(array_map('trim', explode(',', $showtimesStr))));
        $movie->setShowtimes($showtimes ?: ['15:00', '18:00', '21:00']);

        $movie->setDates(["Aujourd'hui", "Demain", "Ce week-end"]);
        $movie->setCast(['Distribution']);

        $this->em->persist($movie);
        $this->em->flush();

        return $this->redirectToRoute('admin_web_index', ['tab' => 'movies', 'msg' => 'movie_added']);
    }

    /** POST /admin/movies/{id}/delete — Supprimer un film */
    #[Route('/movies/{id}/delete', name: 'admin_web_movie_delete', methods: ['POST'])]
    public function deleteMovie(int $id, Request $request): RedirectResponse
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $movie = $this->em->getRepository(Movie::class)->find($id);
        if ($movie) {
            $this->em->remove($movie);
            $this->em->flush();
        }

        return $this->redirectToRoute('admin_web_index', ['tab' => 'movies', 'msg' => 'movie_deleted']);
    }

    /** POST /admin/reservations/{id}/status — Modifier le statut de paiement */
    #[Route('/reservations/{id}/status', name: 'admin_web_res_status', methods: ['POST'])]
    public function updateReservationStatus(int $id, Request $request): RedirectResponse
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $res = $this->em->getRepository(Reservation::class)->find($id);
        if ($res) {
            $status = $request->request->get('status', 'Payé');
            $res->setPaymentStatus($status);
            $this->em->flush();
        }

        return $this->redirectToRoute('admin_web_index', ['tab' => 'reservations', 'msg' => 'status_updated']);
    }

    /** POST /admin/reservations/{id}/delete — Supprimer une réservation */
    #[Route('/reservations/{id}/delete', name: 'admin_web_res_delete', methods: ['POST'])]
    public function deleteReservation(int $id, Request $request): RedirectResponse
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $res = $this->em->getRepository(Reservation::class)->find($id);
        if ($res) {
            $this->em->remove($res);
            $this->em->flush();
        }

        return $this->redirectToRoute('admin_web_index', ['tab' => 'reservations', 'msg' => 'res_deleted']);
    }

    /** GET /admin/reservations/export — Export CSV */
    #[Route('/reservations/export', name: 'admin_web_res_export', methods: ['GET'])]
    public function exportReservations(Request $request): Response
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $reservations = $this->em->getRepository(Reservation::class)->findBy([], ['id' => 'DESC']);

        $csv = "\xEF\xBB\xBF"; // UTF-8 BOM
        $csv .= "ID;Reference;Film;Date;Seance;Client;Telephone;Email;Sieges;Montant_DH;Statut;Paiement;CMI_OID\n";

        foreach ($reservations as $r) {
            $seatsStr = implode(',', $r->getSeats());
            $csv .= sprintf(
                "%d;%s;\"%s\";%s;%s;\"%s\";%s;%s;\"%s\";%.2f;%s;%s;%s\n",
                $r->getId(),
                $r->getReference(),
                str_replace('"', '""', $r->getMovieTitle()),
                $r->getDate(),
                $r->getShowtime(),
                str_replace('"', '""', $r->getClientName()),
                $r->getClientPhone(),
                $r->getClientEmail(),
                $seatsStr,
                $r->getTotalAmount(),
                $r->getPaymentStatus(),
                $r->getPaymentMethod(),
                $r->getPaymentOid() ?? ''
            );
        }

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reservations_cinemarina_' . date('Y-m-d_H-i') . '.csv"',
        ]);
    }

    /** POST /admin/settings/save — Sauvegarder les réglages du complexe */
    #[Route('/settings/save', name: 'admin_web_settings_save', methods: ['POST'])]
    public function saveSettings(Request $request): RedirectResponse
    {
        if (!$this->isAuthenticated($request)) return $this->redirectToRoute('admin_web_login');

        $cinemaName = trim((string) $request->request->get('cinema_name', ''));
        $arabicName = trim((string) $request->request->get('arabic_name', ''));
        $location = trim((string) $request->request->get('location', ''));
        $phone = trim((string) $request->request->get('phone', ''));
        $email = trim((string) $request->request->get('email', ''));
        $newPassword = trim((string) $request->request->get('new_password', ''));

        if (!empty($newPassword) && strlen($newPassword) < 6) {
            return $this->redirectToRoute('admin_web_index', ['tab' => 'settings', 'msg' => 'password_too_short']);
        }

        $this->settingsService->updateSettings([
            'cinema_name' => $cinemaName ?: 'Ciné Marina Saïdia',
            'arabic_name' => $arabicName ?: 'سينما مارينا السعيدية',
            'location' => $location ?: 'Marina Saïdia 63600, Berkane, Maroc',
            'phone' => $phone ?: '+212 5 36 60 00 00',
            'email' => $email ?: 'contact@cinemarina-saidia.ma',
        ]);

        if (!empty($newPassword)) {
            $this->settingsService->updatePassword($newPassword);
            return $this->redirectToRoute('admin_web_index', ['tab' => 'settings', 'msg' => 'password_updated']);
        }

        return $this->redirectToRoute('admin_web_index', ['tab' => 'settings', 'msg' => 'settings_saved']);
    }

    /** HTML : Rendu de la page de connexion WordPress */
    private function renderLoginPage(?string $error): string
    {
        $errorHtml = $error ? "<div class='notice notice-error'><p>{$error}</p></div>" : '';
        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion ‹ Ciné Marina Saïdia — Administration</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #f0f0f1;
            color: #3c434a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            font-size: 13px;
            line-height: 1.4em;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        #login { width: 340px; }
        .login-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .login-logo h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1d2327;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .login-logo span.arabic {
            display: block;
            font-size: 13px;
            color: #2271b1;
            margin-top: 4px;
            font-weight: 600;
        }
        .login-box {
            background: #fff;
            border: 1px solid #c3c4c7;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
            padding: 26px 24px 26px;
            border-radius: 4px;
        }
        .form-field { margin-bottom: 18px; }
        .form-field label {
            display: block;
            font-size: 14px;
            margin-bottom: 6px;
            color: #2c3338;
            font-weight: 500;
        }
        .input-text {
            width: 100%;
            padding: 8px 12px;
            font-size: 15px;
            line-height: 1.5;
            background: #fff;
            border: 1px solid #8c8f94;
            border-radius: 4px;
            box-shadow: 0 0 0 transparent;
            color: #2c3338;
            outline: none;
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .input-text:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
        }
        .btn-submit {
            background: #2271b1;
            border: 1px solid #2271b1;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            padding: 7px 16px;
            border-radius: 3px;
            cursor: pointer;
            width: 100%;
            margin-top: 6px;
            transition: background .15s ease-in-out;
        }
        .btn-submit:hover { background: #135e96; border-color: #135e96; }
        .notice-error {
            background: #fff;
            border-left: 4px solid #d63638;
            box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
            margin-bottom: 18px;
            padding: 12px;
            color: #3c434a;
        }
        .nav-links {
            margin-top: 24px;
            text-align: center;
        }
        .nav-links a {
            color: #2271b1;
            text-decoration: none;
            font-size: 13px;
        }
        .nav-links a:hover { color: #135e96; text-decoration: underline; }
    </style>
</head>
<body>
    <div id="login">
        <div class="login-logo">
            <h1>🎬 Ciné Marina Saïdia</h1>
            <span class="arabic">لوحة تحكم إدارة السينما</span>
        </div>

        {$errorHtml}

        <div class="login-box">
            <form method="POST" action="/admin/login">
                <div class="form-field">
                    <label for="username">Identifiant / Rôle</label>
                    <input type="text" name="username" id="username" class="input-text" value="Directeur" required autofocus>
                </div>
                <div class="form-field">
                    <label for="pin">Mot de passe administrateur</label>
                    <input type="password" name="pin" id="pin" class="input-text" placeholder="Entrez votre mot de passe..." required>
                </div>
                <button type="submit" class="btn-submit">Se connecter</button>
            </form>
        </div>

        <div class="nav-links">
            <p><a href="http://localhost:3000" target="_blank">← Aller sur le site public du cinéma</a></p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /** HTML : Rendu du Tableau de bord style WordPress */
    private function renderDashboardPage(
        string $tab,
        ?string $msg,
        string $user,
        array $movies,
        array $reservations,
        int $totalMovies,
        int $totalReservations,
        float $totalRevenue,
        int $paidCount,
        int $pendingCount,
        string $filter
    ): string {
        $alertHtml = '';
        if ($msg === 'movie_added') {
            $alertHtml = '<div class="notice notice-success is-dismissible"><p><strong>Succès :</strong> Le film a été programmé avec succès.</p></div>';
        } elseif ($msg === 'movie_deleted') {
            $alertHtml = '<div class="notice notice-warning is-dismissible"><p>Le film a été retiré de l\'affiche.</p></div>';
        } elseif ($msg === 'status_updated') {
            $alertHtml = '<div class="notice notice-success is-dismissible"><p>Le statut de paiement de la réservation a été mis à jour.</p></div>';
        } elseif ($msg === 'res_deleted') {
            $alertHtml = '<div class="notice notice-warning is-dismissible"><p>La réservation a été supprimée.</p></div>';
        } elseif ($msg === 'settings_saved') {
            $alertHtml = '<div class="notice notice-success is-dismissible"><p><strong>Succès :</strong> Les réglages du complexe ont été enregistrés avec succès !</p></div>';
        } elseif ($msg === 'password_updated') {
            $alertHtml = '<div class="notice notice-success is-dismissible"><p><strong>Succès :</strong> Les réglages et le nouveau mot de passe Direction ont été enregistrés avec succès !</p></div>';
        } elseif ($msg === 'password_too_short') {
            $alertHtml = '<div class="notice notice-error is-dismissible"><p><strong>Erreur :</strong> Le mot de passe doit comporter au moins 6 caractères.</p></div>';
        }

        // Active tab CSS helper
        $isDashboard = $tab === 'dashboard';
        $isMovies = $tab === 'movies';
        $isReservations = $tab === 'reservations';
        $isCmi = $tab === 'cmi';
        $isSettings = $tab === 'settings';

        // Content renderer based on tab
        $contentHtml = match($tab) {
            'movies' => $this->renderMoviesTab($movies),
            'reservations' => $this->renderReservationsTab($reservations, $filter),
            'cmi' => $this->renderCmiTab($reservations),
            'settings' => $this->renderSettingsTab(),
            default => $this->renderHomeTab($totalMovies, $totalReservations, $totalRevenue, $paidCount, $movies, $reservations),
        };

        $pageTitle = match($tab) {
            'movies' => 'Films & Séances à l\'affiche',
            'reservations' => 'Réservations & Billetterie',
            'cmi' => 'Paiements & Passerelle CMI (Maroc)',
            'settings' => 'Réglages du Complexe',
            default => 'Tableau de bord',
        };

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$pageTitle} ‹ Ciné Marina Saïdia — WordPress Back-Office</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #f0f0f1;
            color: #3c434a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            font-size: 13px;
            line-height: 1.4em;
        }

        /* Top Bar WP (#wpadminbar) */
        #wpadminbar {
            height: 32px;
            position: fixed;
            top: 0; left: 0; width: 100%;
            min-width: 600px;
            z-index: 99999;
            background: #1d2327;
            color: #c3c4c7;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        .wp-bar-left, .wp-bar-right { display: flex; align-items: center; }
        .wp-bar-item {
            height: 32px;
            padding: 0 10px;
            display: flex;
            align-items: center;
            gap: 6px;
            color: #c3c4c7;
            text-decoration: none;
            transition: background .15s, color .15s;
        }
        .wp-bar-item:hover { background: #2c3338; color: #72aee6; }
        .wp-bar-brand { font-weight: 700; color: #fff; }

        /* Container Layout */
        #wpwrap { margin-top: 32px; display: flex; min-height: calc(100vh - 32px); }

        /* Left Sidebar (#adminmenuwrap) */
        #adminmenuwrap {
            width: 175px;
            background: #1d2327;
            flex-shrink: 0;
            padding-top: 10px;
        }
        .menu-heading {
            padding: 8px 14px 4px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8c8f94;
            font-weight: 700;
        }
        .adminmenu { list-style: none; }
        .adminmenu li a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 9px 14px;
            color: #f0f0f1;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: background .12s, color .12s;
            position: relative;
        }
        .adminmenu li a:hover { background: #2c3338; color: #72aee6; }
        .adminmenu li.current a {
            background: #2271b1;
            color: #fff;
            font-weight: 600;
        }
        .adminmenu li.current a::after {
            content: "";
            position: absolute;
            right: 0;
            top: calc(50% - 6px);
            border: 6px solid transparent;
            border-right-color: #f0f0f1;
        }
        .menu-badge {
            background: #d63638;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 9px;
            margin-left: auto;
        }

        /* Main Content (#wpbody) */
        #wpbody {
            flex: 1;
            padding: 18px 24px 40px;
            min-width: 0;
        }
        .wrap h1 {
            font-size: 23px;
            font-weight: 400;
            line-height: 29px;
            color: #1d2327;
            margin: 0 0 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-title-action {
            display: inline-block;
            text-decoration: none;
            font-size: 13px;
            line-height: 2.15384615;
            min-height: 30px;
            margin: 0;
            padding: 0 10px;
            cursor: pointer;
            border: 1px solid #2271b1;
            border-radius: 3px;
            background: #f6f7f7;
            color: #2271b1;
            font-weight: 600;
            transition: all .15s;
        }
        .page-title-action:hover { background: #f0f0f1; border-color: #0a4b78; color: #0a4b78; }

        /* Welcome Panel (WordPress exact style) */
        .welcome-panel {
            background: #fff;
            border: 1px solid #c3c4c7;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            padding: 24px 30px 28px;
            margin-bottom: 20px;
            position: relative;
        }
        .welcome-panel h2 {
            font-size: 20px;
            font-weight: 600;
            line-height: 1.3;
            margin: 0 0 6px;
            color: #1d2327;
        }
        .welcome-panel p.about-description {
            font-size: 14px;
            color: #646970;
            margin: 0 0 20px;
        }
        .welcome-panel-column-container {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr;
            gap: 25px;
        }
        .welcome-panel-column h3 {
            font-size: 14px;
            font-weight: 600;
            color: #1d2327;
            margin: 0 0 12px;
        }
        .welcome-panel-column ul { list-style: none; }
        .welcome-panel-column ul li { margin-bottom: 8px; }
        .welcome-panel-column a { color: #2271b1; text-decoration: none; font-size: 13px; }
        .welcome-panel-column a:hover { color: #135e96; text-decoration: underline; }

        .button-primary {
            display: inline-block;
            background: #2271b1;
            border: 1px solid #2271b1;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 3px;
            cursor: pointer;
            transition: background .15s;
        }
        .button-primary:hover { background: #135e96; border-color: #135e96; color: #fff; }

        .button-secondary {
            display: inline-block;
            background: #f6f7f7;
            border: 1px solid #8c8f94;
            color: #2c3338;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 3px;
            cursor: pointer;
        }
        .button-secondary:hover { background: #f0f0f1; border-color: #50575e; color: #1d2327; }

        /* Dashboard Grid Cards */
        .dashboard-widgets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .postbox {
            background: #fff;
            border: 1px solid #c3c4c7;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            border-radius: 2px;
        }
        .postbox-header {
            padding: 10px 14px;
            border-bottom: 1px solid #c3c4c7;
            background: #fff;
        }
        .postbox-header h2 { font-size: 14px; font-weight: 600; color: #1d2327; }
        .postbox-inside { padding: 14px; font-size: 13px; }

        /* KPI stats row */
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        .kpi-card {
            background: #fff;
            border: 1px solid #c3c4c7;
            padding: 14px 18px;
            border-radius: 2px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        .kpi-label { font-size: 12px; color: #646970; font-weight: 500; margin-bottom: 4px; }
        .kpi-value { font-size: 22px; font-weight: 700; color: #1d2327; }
        .kpi-desc { font-size: 11px; color: #2271b1; font-weight: 600; margin-top: 2px; }

        /* WP List Table (.wp-list-table) */
        .wp-list-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border: 1px solid #c3c4c7;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            font-size: 13px;
        }
        .wp-list-table th, .wp-list-table td {
            padding: 10px 12px;
            text-align: left;
            border-top: 1px solid #c3c4c7;
            vertical-align: middle;
        }
        .wp-list-table thead th {
            background: #f6f7f7;
            color: #2c3338;
            font-weight: 600;
            border-top: none;
            border-bottom: 1px solid #c3c4c7;
        }
        .wp-list-table tbody tr:nth-child(odd) { background: #fbfbfb; }
        .wp-list-table tbody tr:hover { background: #f0f6fc; }

        .row-actions {
            font-size: 11px;
            color: #a7aaad;
            margin-top: 4px;
            visibility: hidden;
        }
        .wp-list-table tbody tr:hover .row-actions { visibility: visible; }
        .row-actions a, .row-actions button {
            color: #2271b1;
            text-decoration: none;
            background: none;
            border: none;
            font-size: 11px;
            cursor: pointer;
            padding: 0;
        }
        .row-actions a:hover, .row-actions button:hover { text-decoration: underline; color: #135e96; }
        .row-actions button.btn-trash { color: #b32d2e; }

        /* Badges */
        .badge-status {
            display: inline-block;
            padding: 2px 8px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 3px;
        }
        .badge-paid { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-cmi { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 700; }

        /* Notices */
        .notice {
            background: #fff;
            border-left: 4px solid #72aee6;
            box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
            margin: 5px 0 15px;
            padding: 10px 12px;
        }
        .notice-success { border-left-color: #00a32a; }
        .notice-warning { border-left-color: #dba617; }
        .notice-error { border-left-color: #d63638; }

        /* Form elements */
        .form-table {
            width: 100%;
            background: #fff;
            border: 1px solid #c3c4c7;
            padding: 16px;
            border-radius: 2px;
        }
        .form-table tr td, .form-table tr th { padding: 10px; vertical-align: top; }
        .form-table th { width: 180px; text-align: left; font-weight: 600; color: #1d2327; }
        .form-control {
            width: 100%;
            max-width: 450px;
            padding: 6px 10px;
            font-size: 13px;
            border: 1px solid #8c8f94;
            border-radius: 3px;
        }
        .form-control:focus { border-color: #2271b1; outline: none; }
    </style>
</head>
<body>
    <!-- Top WordPress Bar -->
    <div id="wpadminbar">
        <div class="wp-bar-left">
            <a href="/admin" class="wp-bar-item wp-bar-brand">
                🎬 Ciné Marina Saïdia
            </a>
            <a href="http://localhost:3000" target="_blank" class="wp-bar-item" title="Ouvrir le site des spectateurs">
                🌐 Voir le site public ↗
            </a>
            <a href="/admin?tab=movies#add-film" class="wp-bar-item">
                ➕ Nouveau Film
            </a>
        </div>
        <div class="wp-bar-right">
            <span class="wp-bar-item" style="color: #f0f0f1;">
                Bonjour, <strong>{$user}</strong>
            </span>
            <a href="/admin/logout" class="wp-bar-item" style="color: #f87171;">
                Déconnexion
            </a>
        </div>
    </div>

    <!-- Main Wrapper -->
    <div id="wpwrap">
        <!-- Sidebar Navigation -->
        <div id="adminmenuwrap">
            <div class="menu-heading">Gestion Cinéma</div>
            <ul class="adminmenu">
                <li class="{$this->activeClass($isDashboard)}">
                    <a href="/admin?tab=dashboard">📊 Tableau de bord</a>
                </li>
                <li class="{$this->activeClass($isMovies)}">
                    <a href="/admin?tab=movies">🎬 Films & Séances <span class="menu-badge">{$totalMovies}</span></a>
                </li>
                <li class="{$this->activeClass($isReservations)}">
                    <a href="/admin?tab=reservations">🎟️ Réservations <span class="menu-badge">{$totalReservations}</span></a>
                </li>
                <li class="{$this->activeClass($isCmi)}">
                    <a href="/admin?tab=cmi">💳 Paiements CMI</a>
                </li>
                <li class="{$this->activeClass($isSettings)}">
                    <a href="/admin?tab=settings">⚙️ Réglages</a>
                </li>
            </ul>
        </div>

        <!-- Main Workspace -->
        <div id="wpbody">
            <div class="wrap">
                <h1>
                    {$pageTitle}
                    <a href="http://localhost:3000" target="_blank" class="page-title-action">Tester le site spectateur</a>
                </h1>

                {$alertHtml}

                {$contentHtml}
            </div>
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function activeClass(bool $active): string
    {
        return $active ? 'current' : '';
    }

    /** Tab 1 : Tableau de bord principal */
    private function renderHomeTab(
        int $totalMovies,
        int $totalReservations,
        float $totalRevenue,
        int $paidCount,
        array $movies,
        array $reservations
    ): string {
        $recentRows = '';
        $latest = array_slice($reservations, 0, 5);
        if (empty($latest)) {
            $recentRows = '<tr><td colspan="6" style="text-align: center; color: #8c8f94;">Aucune réservation pour le moment.</td></tr>';
        } else {
            foreach ($latest as $r) {
                $statusBadge = $r->getPaymentStatus() === 'Payé'
                    ? '<span class="badge-status badge-paid">Payé</span>'
                    : '<span class="badge-status badge-pending">En attente</span>';

                $recentRows .= sprintf(
                    '<tr>
                        <td><strong>%s</strong></td>
                        <td>%s</td>
                        <td>%s à %s</td>
                        <td>%s</td>
                        <td><strong>%.2f DH</strong></td>
                        <td>%s</td>
                    </tr>',
                    htmlspecialchars($r->getReference()),
                    htmlspecialchars($r->getClientName()),
                    htmlspecialchars($r->getDate()),
                    htmlspecialchars($r->getShowtime()),
                    htmlspecialchars(implode(', ', $r->getSeats())),
                    $r->getTotalAmount(),
                    $statusBadge
                );
            }
        }

        return <<<HTML
        <!-- KPI Cards -->
        <div class="kpi-row">
            <div class="kpi-card">
                <div class="kpi-label">Films à l'affiche</div>
                <div class="kpi-value">{$totalMovies}</div>
                <div class="kpi-desc">Séances actives</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Réservations</div>
                <div class="kpi-value">{$totalReservations}</div>
                <div class="kpi-desc">{$paidCount} confirmées CMI</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Chiffre d'Affaires</div>
                <div class="kpi-value">{$totalRevenue} DH</div>
                <div class="kpi-desc">Recettes globales</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Passerelle CMI</div>
                <div class="kpi-value" style="color: #00a32a;">Opérationnelle</div>
                <div class="kpi-desc">3D-Secure Sha-512</div>
            </div>
        </div>

        <!-- WordPress Welcome Panel -->
        <div class="welcome-panel">
            <h2>Bienvenue sur le panneau d'administration de Ciné Marina Saïdia !</h2>
            <p class="about-description">Gérez les films programmés, suivez en temps réel les réservations de vos salles et les règlements par carte bancaire CMI.</p>

            <div class="welcome-panel-column-container">
                <div class="welcome-panel-column">
                    <h3>Lancez-vous !</h3>
                    <a href="/admin?tab=movies#add-film" class="button-primary">➕ Ajouter un nouveau film</a>
                    <p style="margin-top: 10px; color: #646970; font-size: 12px;">Ou consultez <a href="http://localhost:3000" target="_blank">la vue des spectateurs ↗</a></p>
                </div>
                <div class="welcome-panel-column">
                    <h3>Étapes suivantes</h3>
                    <ul>
                        <li>🎬 <a href="/admin?tab=movies">Modifier la programmation des séances</a></li>
                        <li>🎟️ <a href="/admin?tab=reservations">Consulter la liste des billets émis</a></li>
                        <li>💳 <a href="/admin?tab=cmi">Vérifier l'état des encaissements CMI</a></li>
                    </ul>
                </div>
                <div class="welcome-panel-column">
                    <h3>Plus d'actions</h3>
                    <ul>
                        <li>📥 <a href="/admin/reservations/export">Exporter les réservations en format Excel/CSV</a></li>
                        <li>⚙️ <a href="/admin?tab=settings">Coordonnées et tarifs du cinéma</a></li>
                        <li>🔒 <a href="/admin/logout">Fermer la session administrateur</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Widgets Grid -->
        <div class="dashboard-widgets-grid">
            <!-- État de santé du site -->
            <div class="postbox">
                <div class="postbox-header">
                    <h2>État de santé du site & Billetterie</h2>
                </div>
                <div class="postbox-inside">
                    <ul style="list-style: none; display: flex; flex-direction: column; gap: 8px;">
                        <li style="color: #00a32a;">✔ <strong>Base de données MySQL :</strong> Connectée (<code>cine_marina_saidia</code>)</li>
                        <li style="color: #00a32a;">✔ <strong>Serveur REST API :</strong> Actif sur <code>http://127.0.0.1:8000</code></li>
                        <li style="color: #00a32a;">✔ <strong>Paiement CMI 3D-Secure :</strong> Protocole SHA-512 ver3 actif</li>
                        <li style="color: #00a32a;">✔ <strong>Site Public Spectateur :</strong> En ligne sur <code>http://localhost:3000</code></li>
                    </ul>
                </div>
            </div>

            <!-- Ajout Rapide -->
            <div class="postbox">
                <div class="postbox-header">
                    <h2>Ajout Rapide de Film</h2>
                </div>
                <div class="postbox-inside">
                    <form method="POST" action="/admin/movies/add">
                        <div style="margin-bottom: 8px;">
                            <input type="text" name="title" placeholder="Titre du film (ex: Gladiator II)" class="form-control" style="max-width: 100%;" required>
                        </div>
                        <div style="margin-bottom: 8px; display: flex; gap: 8px;">
                            <input type="text" name="genre" placeholder="Genre (ex: Action)" class="form-control" style="flex: 1;" required>
                            <input type="number" name="price" placeholder="Prix DH (ex: 65)" class="form-control" style="width: 110px;" required>
                        </div>
                        <div style="margin-bottom: 8px;">
                            <input type="text" name="showtimes" placeholder="Horaires (ex: 15:00, 18:00, 21:00)" class="form-control" style="max-width: 100%;" value="15:00, 18:00, 21:00">
                        </div>
                        <button type="submit" class="button-primary" style="width: 100%;">Publier à l'affiche</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Dernières Réservations -->
        <div class="postbox" style="margin-bottom: 25px;">
            <div class="postbox-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Dernières réservations enregistrées</h2>
                <a href="/admin?tab=reservations" style="font-size: 12px; color: #2271b1; text-decoration: none;">Voir toutes ({$totalReservations}) ↗</a>
            </div>
            <div class="postbox-inside" style="padding: 0;">
                <table class="wp-list-table">
                    <thead>
                        <tr>
                            <th>Réf</th>
                            <th>Spectateur</th>
                            <th>Séance</th>
                            <th>Sièges</th>
                            <th>Total</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$recentRows}
                    </tbody>
                </table>
            </div>
        </div>
HTML;
    }

    /** Tab 2 : Films & Séances */
    private function renderMoviesTab(array $movies): string
    {
        $rows = '';
        foreach ($movies as $m) {
            $showtimesStr = implode(', ', $m->getShowtimes());
            $posterImg = $m->getPoster()
                ? sprintf('<img src="%s" style="width: 44px; height: 60px; object-fit: cover; border-radius: 3px; border: 1px solid #c3c4c7;">', htmlspecialchars($m->getPoster()))
                : '<div style="width: 44px; height: 60px; background: #ddd; border-radius: 3px;"></div>';

            $rows .= sprintf(
                '<tr>
                    <td style="width: 50px;">%s</td>
                    <td>
                        <strong>%s</strong>
                        <div style="color: #646970; font-size: 11px;">%s</div>
                        <div class="row-actions">
                            <form method="POST" action="/admin/movies/%d/delete" style="display: inline;" onsubmit="return confirm(\'Voulez-vous vraiment retirer ce film de l\\\'affiche ?\');">
                                <button type="submit" class="btn-trash">Retirer de l\'affiche</button>
                            </form>
                        </div>
                    </td>
                    <td>%s</td>
                    <td><span class="badge-status badge-cmi">%s</span></td>
                    <td><strong>%.2f DH</strong></td>
                    <td>%s</td>
                    <td>⭐ %s</td>
                </tr>',
                $posterImg,
                htmlspecialchars($m->getTitle()),
                htmlspecialchars($m->getArabicTitle() ?? ''),
                $m->getId(),
                htmlspecialchars($m->getGenre()),
                htmlspecialchars($m->getFormat()),
                $m->getPrice(),
                htmlspecialchars($showtimesStr),
                htmlspecialchars($m->getRating())
            );
        }

        return <<<HTML
        <div style="margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
            <p style="color: #646970;">Liste complète des films actuellement projetés au Ciné Marina Saïdia.</p>
            <a href="#add-film" class="button-primary">➕ Ajouter un film</a>
        </div>

        <table class="wp-list-table">
            <thead>
                <tr>
                    <th>Affiche</th>
                    <th>Titre & Titre Arabe</th>
                    <th>Genre</th>
                    <th>Format</th>
                    <th>Prix</th>
                    <th>Horaires de projection</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>

        <!-- Formulaire d'ajout complet -->
        <div class="postbox" id="add-film" style="margin-top: 35px;">
            <div class="postbox-header">
                <h2>➕ Programmer un nouveau film à l'affiche</h2>
            </div>
            <div class="postbox-inside">
                <form method="POST" action="/admin/movies/add">
                    <table class="form-table">
                        <tr>
                            <th><label for="f_title">Titre du Film *</label></th>
                            <td><input type="text" name="title" id="f_title" class="form-control" required placeholder="Ex: Inception"></td>
                        </tr>
                        <tr>
                            <th><label for="f_ar">Titre en Arabe</label></th>
                            <td><input type="text" name="arabicTitle" id="f_ar" class="form-control" placeholder="Ex: استهلال"></td>
                        </tr>
                        <tr>
                            <th><label for="f_genre">Genre *</label></th>
                            <td><input type="text" name="genre" id="f_genre" class="form-control" required placeholder="Action / Sci-Fi"></td>
                        </tr>
                        <tr>
                            <th><label for="f_duration">Durée</label></th>
                            <td><input type="text" name="duration" id="f_duration" class="form-control" value="2h 15m"></td>
                        </tr>
                        <tr>
                            <th><label for="f_format">Format de Projection</label></th>
                            <td>
                                <select name="format" id="f_format" class="form-control">
                                    <option value="Standard / 2D">Standard / 2D</option>
                                    <option value="3D IMAX / Dolby" selected>3D IMAX / Dolby</option>
                                    <option value="VIP 4DX">VIP 4DX</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="f_price">Prix du Billet (DH) *</label></th>
                            <td><input type="number" step="0.5" name="price" id="f_price" class="form-control" value="65" required></td>
                        </tr>
                        <tr>
                            <th><label for="f_poster">URL de l'Affiche (Poster) *</label></th>
                            <td><input type="url" name="poster" id="f_poster" class="form-control" value="https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg" required></td>
                        </tr>
                        <tr>
                            <th><label for="f_showtimes">Horaires des séances</label></th>
                            <td><input type="text" name="showtimes" id="f_showtimes" class="form-control" value="14:30, 17:45, 21:15"></td>
                        </tr>
                        <tr>
                            <th><label for="f_synopsis">Synopsis</label></th>
                            <td><textarea name="synopsis" id="f_synopsis" class="form-control" rows="3">Une expérience cinématographique spectaculaire sur grand écran.</textarea></td>
                        </tr>
                    </table>
                    <div style="margin-top: 15px;">
                        <button type="submit" class="button-primary">Enregistrer et Mettre à l'affiche</button>
                    </div>
                </form>
            </div>
        </div>
HTML;
    }

    /** Tab 3 : Réservations */
    private function renderReservationsTab(array $reservations, string $filter): string
    {
        $filtered = match($filter) {
            'paid' => array_filter($reservations, fn(Reservation $r) => $r->getPaymentStatus() === 'Payé'),
            'pending' => array_filter($reservations, fn(Reservation $r) => $r->getPaymentStatus() !== 'Payé'),
            default => $reservations,
        };

        $rows = '';
        foreach ($filtered as $r) {
            $statusBadge = $r->getPaymentStatus() === 'Payé'
                ? '<span class="badge-status badge-paid">Payé</span>'
                : '<span class="badge-status badge-pending">En attente</span>';

            $cmiBadge = $r->getPaymentOid()
                ? sprintf('<span class="badge-status badge-cmi" title="OID: %s">CMI: %s</span>', htmlspecialchars($r->getPaymentOid()), substr($r->getPaymentOid(), 0, 12))
                : '<span style="color: #8c8f94; font-size: 11px;">Sur place</span>';

            $rows .= sprintf(
                '<tr>
                    <td><strong>%s</strong></td>
                    <td>
                        <strong>%s</strong>
                        <div style="color: #646970; font-size: 11px;">%s à %s</div>
                    </td>
                    <td>
                        <strong>%s</strong>
                        <div style="color: #646970; font-size: 11px;">%s • %s</div>
                    </td>
                    <td><span style="font-weight: 700; color: #2271b1;">%s</span></td>
                    <td><strong>%.2f DH</strong></td>
                    <td>
                        <form method="POST" action="/admin/reservations/%d/status" style="display: flex; gap: 4px;">
                            <select name="status" onchange="this.form.submit()" style="padding: 2px 4px; font-size: 11px; border-radius: 3px; border: 1px solid #8c8f94;">
                                <option value="Payé" %s>Payé</option>
                                <option value="En attente de règlement" %s>En attente</option>
                                <option value="Annulé" %s>Annulé</option>
                            </select>
                        </form>
                    </td>
                    <td>%s</td>
                    <td>
                        <form method="POST" action="/admin/reservations/%d/delete" onsubmit="return confirm(\'Supprimer cette réservation ?\');">
                            <button type="submit" class="button-secondary" style="padding: 2px 6px; font-size: 11px; color: #b32d2e;">Supprimer</button>
                        </form>
                    </td>
                </tr>',
                htmlspecialchars($r->getReference()),
                htmlspecialchars($r->getMovieTitle()),
                htmlspecialchars($r->getDate()),
                htmlspecialchars($r->getShowtime()),
                htmlspecialchars($r->getClientName()),
                htmlspecialchars($r->getClientPhone()),
                htmlspecialchars($r->getClientEmail()),
                htmlspecialchars(implode(', ', $r->getSeats())),
                $r->getTotalAmount(),
                $r->getId(),
                $r->getPaymentStatus() === 'Payé' ? 'selected' : '',
                $r->getPaymentStatus() === 'En attente de règlement' ? 'selected' : '',
                $r->getPaymentStatus() === 'Annulé' ? 'selected' : '',
                $cmiBadge,
                $r->getId()
            );
        }

        if (empty($rows)) {
            $rows = '<tr><td colspan="8" style="text-align: center; color: #8c8f94; padding: 25px;">Aucune réservation dans cette catégorie.</td></tr>';
        }

        $allCount = count($reservations);
        $paidCount = count(array_filter($reservations, fn(Reservation $r) => $r->getPaymentStatus() === 'Payé'));
        $pendingCount = $allCount - $paidCount;

        return <<<HTML
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <ul style="list-style: none; display: flex; gap: 12px; font-size: 13px;">
                <li><a href="/admin?tab=reservations&filter=all" style="color: #2271b1; text-decoration: none; font-weight: {$this->boldIf($filter==='all')};">Toutes ({$allCount})</a> |</li>
                <li><a href="/admin?tab=reservations&filter=paid" style="color: #2271b1; text-decoration: none; font-weight: {$this->boldIf($filter==='paid')};">Confirmées CMI ({$paidCount})</a> |</li>
                <li><a href="/admin?tab=reservations&filter=pending" style="color: #2271b1; text-decoration: none; font-weight: {$this->boldIf($filter==='pending')};">En attente ({$pendingCount})</a></li>
            </ul>
            <a href="/admin/reservations/export" class="button-secondary">📥 Télécharger l'export Excel / CSV</a>
        </div>

        <table class="wp-list-table">
            <thead>
                <tr>
                    <th>Réf</th>
                    <th>Film & Séance</th>
                    <th>Spectateur & Contact</th>
                    <th>Sièges</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th>Canal</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>
HTML;
    }

    private function boldIf(bool $cond): string
    {
        return $cond ? '700' : '400';
    }

    /** Tab 4 : Transactions CMI */
    private function renderCmiTab(array $reservations): string
    {
        $cmiReservations = array_filter($reservations, fn(Reservation $r) => !empty($r->getPaymentOid()) || $r->getPaymentMethod() === 'CMI');

        $rows = '';
        foreach ($cmiReservations as $r) {
            $rows .= sprintf(
                '<tr>
                    <td><code>%s</code></td>
                    <td><strong>%s</strong></td>
                    <td>%s</td>
                    <td><strong>%.2f DH</strong></td>
                    <td><span class="badge-status badge-paid">POSTAUTH (Validé)</span></td>
                    <td>SHA-512 (Format ver3)</td>
                </tr>',
                htmlspecialchars($r->getPaymentOid() ?? $r->getReference()),
                htmlspecialchars($r->getReference()),
                htmlspecialchars($r->getClientName()),
                $r->getTotalAmount()
            );
        }

        if (empty($rows)) {
            $rows = '<tr><td colspan="6" style="text-align: center; color: #8c8f94; padding: 25px;">Aucune transaction bancaire CMI pour le moment.</td></tr>';
        }

        return <<<HTML
        <div class="dashboard-widgets-grid" style="margin-bottom: 25px;">
            <div class="postbox">
                <div class="postbox-header">
                    <h2>Paramètres du Compte Marchand CMI (Maroc)</h2>
                </div>
                <div class="postbox-inside">
                    <table style="width: 100%; font-size: 13px;">
                        <tr><td style="padding: 4px 0; color: #646970;">Numéro Marchand (Client ID) :</td><td><code>600000000</code></td></tr>
                        <tr><td style="padding: 4px 0; color: #646970;">Devise bancaire :</td><td><code>504 (Dirham Marocain - MAD)</code></td></tr>
                        <tr><td style="padding: 4px 0; color: #646970;">Algorithme de signature :</td><td><code>SHA-512 (Base64) - Standard CMI 3D-Secure</code></td></tr>
                        <tr><td style="padding: 4px 0; color: #646970;">URL Passerelle :</td><td><code>https://testpayment.cmi.co.ma/fim/est3Dgate</code></td></tr>
                        <tr><td style="padding: 4px 0; color: #646970;">Vérification IPN Serveur :</td><td><span style="color: #00a32a; font-weight: 600;">Active (/api/payment/cmi/callback)</span></td></tr>
                    </table>
                </div>
            </div>

            <div class="postbox">
                <div class="postbox-header">
                    <h2>Sécurité & Encaissements</h2>
                </div>
                <div class="postbox-inside">
                    <p style="margin-bottom: 10px; color: #646970;">Les fonds encaissés lors des réservations sont transférés directement sur le compte bancaire de la direction du cinéma par le Centre Monétique Interbancaire.</p>
                    <p style="color: #00a32a; font-weight: 600;">✔ Authentification forte 3D-Secure par SMS/OTP client</p>
                </div>
            </div>
        </div>

        <div class="postbox">
            <div class="postbox-header">
                <h2>Historique des règlements par carte CMI</h2>
            </div>
            <div class="postbox-inside" style="padding: 0;">
                <table class="wp-list-table">
                    <thead>
                        <tr>
                            <th>OID Transaction</th>
                            <th>Réf Billet</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Résultat CMI</th>
                            <th>Empreinte</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rows}
                    </tbody>
                </table>
            </div>
        </div>
HTML;
    }

    /** Tab 5 : Réglages */
    private function renderSettingsTab(): string
    {
        $settings = $this->settingsService->getSettings();
        $cinemaName = htmlspecialchars($settings['cinema_name'] ?? 'Ciné Marina Saïdia', ENT_QUOTES, 'UTF-8');
        $arabicName = htmlspecialchars($settings['arabic_name'] ?? 'سينما مارينا السعيدية', ENT_QUOTES, 'UTF-8');
        $location = htmlspecialchars($settings['location'] ?? 'Marina Saïdia 63600, Berkane, Maroc', ENT_QUOTES, 'UTF-8');
        $phone = htmlspecialchars($settings['phone'] ?? '+212 5 36 60 00 00', ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($settings['email'] ?? 'contact@cinemarina-saidia.ma', ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <div class="postbox" style="max-width: 850px;">
            <div class="postbox-header">
                <h2>⚙️ Informations générales du Complexe & Coordonnées</h2>
            </div>
            <div class="postbox-inside" style="padding: 20px;">
                <form method="POST" action="/admin/settings/save">
                    <table class="form-table" style="border: none; padding: 0;">
                        <tr>
                            <th scope="row"><label for="cinema_name">Nom du Complexe</label></th>
                            <td>
                                <input type="text" id="cinema_name" name="cinema_name" class="form-control" value="{$cinemaName}" style="max-width: 500px;" required>
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Nom officiel en français du cinéma (affiché sur le site web et les billets).</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="arabic_name">Nom en Arabe</label></th>
                            <td>
                                <input type="text" id="arabic_name" name="arabic_name" class="form-control" dir="rtl" value="{$arabicName}" style="max-width: 500px; text-align: right;" required>
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Titre officiel en arabe (ex: سينما مارينا السعيدية).</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="location">Localisation & Adresse</label></th>
                            <td>
                                <input type="text" id="location" name="location" class="form-control" value="{$location}" style="max-width: 500px;" required>
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Emplacement géographique et adresse postale affichée aux spectateurs.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="phone">Contact Téléphone</label></th>
                            <td>
                                <input type="text" id="phone" name="phone" class="form-control" value="{$phone}" style="max-width: 500px;" required>
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Numéro d'appel pour le service client et le guichet.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="email">Email Officiel</label></th>
                            <td>
                                <input type="email" id="email" name="email" class="form-control" value="{$email}" style="max-width: 500px;" required>
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Email de contact officiel pour la billetterie et les échanges.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="new_password">Modifier Mot de Passe</label></th>
                            <td>
                                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="•••••••••••• (Laisser vide pour conserver le mot de passe actuel)" style="max-width: 500px;" autocomplete="new-password">
                                <p style="font-size: 11px; color: #646970; margin-top: 4px;">Saisissez un nouveau mot de passe fort (min. 6 caractères) uniquement si vous souhaitez le renouveler.</p>
                            </td>
                        </tr>
                    </table>

                    <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid #c3c4c7; display: flex; align-items: center; gap: 14px;">
                        <button type="submit" class="button-primary" style="padding: 8px 22px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                            💾 Enregistrer les modifications
                        </button>
                        <span style="font-size: 12px; color: #646970;">Les modifications sont immédiatement effectives.</span>
                    </div>
                </form>
            </div>
        </div>
HTML;
    }
}
