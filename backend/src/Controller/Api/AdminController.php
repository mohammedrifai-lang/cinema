<?php

namespace App\Controller\Api;

use App\Entity\Movie;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
class AdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private \App\Service\Security\AdminAuthService $authService
    ) {}

    /** POST /api/admin/login — Vérifier le mot de passe admin via Bcrypt et Rate Limiter */
    #[Route('/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }
        $password = $data['pin'] ?? $data['password'] ?? '';
        $clientIp = $request->getClientIp() ?? '127.0.0.1';

        $authResult = $this->authService->authenticate($password, $clientIp);
        if ($authResult['success']) {
            return $this->json([
                'success' => true,
                'message' => 'Accès autorisé',
                'token' => $authResult['apiToken'],
            ]);
        }

        return $this->json([
            'success' => false,
            'message' => $authResult['error'] ?? 'Identifiant ou mot de passe incorrect'
        ], $authResult['status'] ?? 401);
    }

    /** GET /api/admin/stats — KPIs du dashboard (Protégé) */
    #[Route('/stats', methods: ['GET'])]
    public function stats(Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès non autorisé'], 401);
        }

        $movieRepo = $this->em->getRepository(Movie::class);
        $resRepo = $this->em->getRepository(Reservation::class);

        $totalMovies = $movieRepo->count([]);
        $totalReservations = $resRepo->count([]);

        $allRes = $resRepo->findAll();
        $totalRevenue = array_sum(array_map(fn(Reservation $r) => $r->getTotalAmount(), $allRes));
        $paidCount = count(array_filter($allRes, fn(Reservation $r) => $r->getPaymentStatus() === 'Payé'));
        $pendingCount = $totalReservations - $paidCount;

        return $this->json([
            'totalMovies' => $totalMovies,
            'totalReservations' => $totalReservations,
            'totalRevenue' => $totalRevenue,
            'paidReservations' => $paidCount,
            'pendingReservations' => $pendingCount,
        ]);
    }

    /** POST /api/admin/seed — Insérer les films initiaux dans la BDD (Protégé) */
    #[Route('/seed', methods: ['POST'])]
    public function seed(Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès non autorisé'], 401);
        }

        $movieRepo = $this->em->getRepository(Movie::class);
        if ($movieRepo->count([]) > 0) {
            return $this->json(['message' => 'Base de données déjà peuplée', 'count' => $movieRepo->count([])]);
        }

        $movies = [
            [
                'title' => 'Spider-Man: Brand New Day',
                'arabicTitle' => 'سبايدرمان: يوم جديد',
                'genre' => 'Marvel / Action / Sci-Fi',
                'duration' => '2h 20m',
                'rating' => '5.0',
                'ageRating' => 'Tous publics',
                'format' => '3D IMAX / Dolby',
                'price' => 70,
                'poster' => 'https://image.tmdb.org/t/p/w500/1g0dhYtq4irTY1GPXvft6k4YLjm.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/nDxJJyA5giRhXx96q1sWbOUjMBI.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/JfVOs4VSpmA',
                'synopsis' => 'Peter Parker fait face à de nouvelles menaces spectaculaires alors qu\'il tente de reconstruire sa vie secrète à New York.',
                'cast' => ['Tom Holland', 'Zendaya', 'Benedict Cumberbatch'],
                'director' => 'Jon Watts',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['14:00', '17:30', '21:00'],
            ],
            [
                'title' => 'Dune: Part Two',
                'arabicTitle' => 'كثيب: الجزء الثاني',
                'genre' => 'Science-Fiction / Action',
                'duration' => '2h 46m',
                'rating' => '4.9',
                'ageRating' => '+12',
                'format' => 'IMAX 3D',
                'price' => 65,
                'poster' => 'https://image.tmdb.org/t/p/w500/8b8R8l88Qje9dn9OE8PY05Nez7S.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/xOMo8BRK7PfcJv9JCnx7s5hj0PX.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/Way9Dexny3w',
                'synopsis' => 'Paul Atreides s\'unit à Chani et aux Fremen pour mener la révolte contre ceux qui ont détruit sa famille.',
                'cast' => ['Timothée Chalamet', 'Zendaya', 'Rebecca Ferguson'],
                'director' => 'Denis Villeneuve',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['15:00', '18:30', '21:45'],
            ],
            [
                'title' => 'Gladiator II',
                'arabicTitle' => 'المصارع 2',
                'genre' => 'Action / Historique',
                'duration' => '2h 28m',
                'rating' => '4.8',
                'ageRating' => '+16',
                'format' => '2D / Dolby Cinema',
                'price' => 55,
                'poster' => 'https://image.tmdb.org/t/p/w500/2cxhvwyEwRlysAmRH4iodkvo0z5.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/euYIwmwkmz95mnXvufEmbL6ovhZ.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/4rgYUipGJNo',
                'synopsis' => 'Des années après la mort de Maximus, Lucius est forcé d\'entrer dans le Colisée.',
                'cast' => ['Paul Mescal', 'Pedro Pascal', 'Denzel Washington'],
                'director' => 'Ridley Scott',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['14:30', '17:45', '21:00'],
            ],
            [
                'title' => 'Vice-Versa 2 (Inside Out 2)',
                'arabicTitle' => 'قلباً وقالباً 2',
                'genre' => 'Animation / Famille',
                'duration' => '1h 36m',
                'rating' => '4.9',
                'ageRating' => 'Tous publics',
                'format' => '3D VF',
                'price' => 50,
                'poster' => 'https://image.tmdb.org/t/p/w500/vpnVM9B6NMmQpWeZvzLvDESb2QY.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/xg27NrXi7VXCGUr7MN75UqLl6Vg.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/LEjhY15eCx0',
                'synopsis' => 'Riley est désormais une adolescente. De nouvelles émotions apparaissent : l\'Anxiété !',
                'cast' => ['Amy Poehler', 'Maya Hawke', 'Kensington Tallman'],
                'director' => 'Kelsey Mann',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['11:00', '14:00', '16:15'],
            ],
            [
                'title' => 'Bad Boys: Ride or Die',
                'arabicTitle' => 'أولاد شقيين: اركب أو مت',
                'genre' => 'Comédie / Action',
                'duration' => '1h 55m',
                'rating' => '4.7',
                'ageRating' => '+12',
                'format' => '2D VOSTFR',
                'price' => 55,
                'poster' => 'https://image.tmdb.org/t/p/w500/oGythE98MYleE6mZlGs5oBGkux1.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/gRApXuxWmO2forYTuTmcz5RaNUV.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/hRFY_Fxf544',
                'synopsis' => 'Les flics les plus célèbres de Miami sont de retour ! En cavale cette fois.',
                'cast' => ['Will Smith', 'Martin Lawrence', 'Vanessa Hudgens'],
                'director' => 'Adil El Arbi & Bilall Fallah',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['16:00', '19:15', '22:00'],
            ],
            [
                'title' => 'Mufasa: Le Roi Lion',
                'arabicTitle' => 'موفاسا: الأسد الملك',
                'genre' => 'Aventure / Animation',
                'duration' => '2h 00m',
                'rating' => '4.8',
                'ageRating' => 'Tous publics',
                'format' => '3D VF / IMAX',
                'price' => 60,
                'poster' => 'https://image.tmdb.org/t/p/w500/lurEK87kukYNPkSczAqIKRCvJsY.jpg',
                'backdrop' => 'https://image.tmdb.org/t/p/w1280/vFC8eFjn0VgVTsmJaSMm50a1Oq3.jpg',
                'trailerUrl' => 'https://www.youtube.com/embed/o17MF9vnabg',
                'synopsis' => 'Explorez l\'ascension improbable du grand roi des Terres de la Fierté.',
                'cast' => ['Aaron Pierre', 'Kelvin Harrison Jr.', 'Seth Rogen'],
                'director' => 'Barry Jenkins',
                'dates' => ["Aujourd'hui", "Demain", "Ce week-end"],
                'showtimes' => ['11:30', '15:15', '18:00'],
            ],
        ];

        foreach ($movies as $data) {
            $movie = new Movie();
            $movie->setTitle($data['title'])
                  ->setArabicTitle($data['arabicTitle'])
                  ->setGenre($data['genre'])
                  ->setDuration($data['duration'])
                  ->setRating($data['rating'])
                  ->setAgeRating($data['ageRating'])
                  ->setFormat($data['format'])
                  ->setPrice($data['price'])
                  ->setPoster($data['poster'])
                  ->setBackdrop($data['backdrop'])
                  ->setTrailerUrl($data['trailerUrl'])
                  ->setSynopsis($data['synopsis'])
                  ->setCast($data['cast'])
                  ->setDirector($data['director'])
                  ->setDates($data['dates'])
                  ->setShowtimes($data['showtimes']);
            $this->em->persist($movie);
        }

        $this->em->flush();

        return $this->json(['message' => 'Base de données peuplée avec succès', 'count' => count($movies)], 201);
    }
}
