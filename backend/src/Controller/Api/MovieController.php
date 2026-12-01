<?php

namespace App\Controller\Api;

use App\Entity\Movie;
use App\Service\Security\AdminAuthService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/movies')]
class MovieController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private AdminAuthService $authService
    ) {}

    /** GET /api/movies — Liste tous les films (Public) */
    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $movies = $this->em->getRepository(Movie::class)->findAll();
        $data = array_map(fn(Movie $m) => $m->toArray(), $movies);

        return $this->json($data);
    }

    /** GET /api/movies/{id} — Détails d'un film (Public) */
    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $movie = $this->em->getRepository(Movie::class)->find($id);
        if (!$movie) {
            return $this->json(['error' => 'Film introuvable'], 404);
        }
        return $this->json($movie->toArray());
    }

    /**
     * POST /api/movies — Ajouter un film
     * 🔒 SÉCURITÉ : Réservé à l'administrateur
     */
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès non autorisé. Authentification administrateur requise.'], 401);
        }

        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }

        $movie = new Movie();
        $movie->setTitle(strip_tags($data['title'] ?? ''))
              ->setArabicTitle(strip_tags($data['arabicTitle'] ?? ''))
              ->setGenre(strip_tags($data['genre'] ?? ''))
              ->setDuration(strip_tags($data['duration'] ?? ''))
              ->setRating(strip_tags($data['rating'] ?? '0'))
              ->setAgeRating(strip_tags($data['ageRating'] ?? 'Tous publics'))
              ->setFormat(strip_tags($data['format'] ?? '2D'))
              ->setPrice((float)($data['price'] ?? 0))
              ->setPoster(filter_var($data['poster'] ?? '', FILTER_SANITIZE_URL))
              ->setBackdrop(filter_var($data['backdrop'] ?? '', FILTER_SANITIZE_URL))
              ->setTrailerUrl(filter_var($data['trailerUrl'] ?? '', FILTER_SANITIZE_URL))
              ->setSynopsis(strip_tags($data['synopsis'] ?? ''))
              ->setCast($data['cast'] ?? [])
              ->setDirector(strip_tags($data['director'] ?? ''))
              ->setDates($data['dates'] ?? [])
              ->setShowtimes($data['showtimes'] ?? []);

        $this->em->persist($movie);
        $this->em->flush();

        return $this->json($movie->toArray(), 201);
    }

    /**
     * PUT /api/movies/{id} — Modifier un film
     * 🔒 SÉCURITÉ : Réservé à l'administrateur
     */
    #[Route('/{id}', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès non autorisé. Authentification administrateur requise.'], 401);
        }

        $movie = $this->em->getRepository(Movie::class)->find($id);
        if (!$movie) {
            return $this->json(['error' => 'Film introuvable'], 404);
        }

        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }

        if (isset($data['title'])) $movie->setTitle(strip_tags($data['title']));
        if (isset($data['arabicTitle'])) $movie->setArabicTitle(strip_tags($data['arabicTitle']));
        if (isset($data['genre'])) $movie->setGenre(strip_tags($data['genre']));
        if (isset($data['duration'])) $movie->setDuration(strip_tags($data['duration']));
        if (isset($data['rating'])) $movie->setRating(strip_tags($data['rating']));
        if (isset($data['ageRating'])) $movie->setAgeRating(strip_tags($data['ageRating']));
        if (isset($data['format'])) $movie->setFormat(strip_tags($data['format']));
        if (isset($data['price'])) $movie->setPrice((float)$data['price']);
        if (isset($data['poster'])) $movie->setPoster(filter_var($data['poster'], FILTER_SANITIZE_URL));
        if (isset($data['backdrop'])) $movie->setBackdrop(filter_var($data['backdrop'], FILTER_SANITIZE_URL));
        if (isset($data['trailerUrl'])) $movie->setTrailerUrl(filter_var($data['trailerUrl'], FILTER_SANITIZE_URL));
        if (isset($data['synopsis'])) $movie->setSynopsis(strip_tags($data['synopsis']));
        if (isset($data['cast'])) $movie->setCast($data['cast']);
        if (isset($data['director'])) $movie->setDirector(strip_tags($data['director']));
        if (isset($data['dates'])) $movie->setDates($data['dates']);
        if (isset($data['showtimes'])) $movie->setShowtimes($data['showtimes']);

        $this->em->flush();

        return $this->json($movie->toArray());
    }

    /**
     * DELETE /api/movies/{id} — Supprimer un film
     * 🔒 SÉCURITÉ : Réservé à l'administrateur
     */
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id, Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès non autorisé. Authentification administrateur requise.'], 401);
        }

        $movie = $this->em->getRepository(Movie::class)->find($id);
        if (!$movie) {
            return $this->json(['error' => 'Film introuvable'], 404);
        }

        $this->em->remove($movie);
        $this->em->flush();

        return $this->json(['message' => 'Film supprimé avec succès']);
    }
}
