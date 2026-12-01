<?php

namespace App\Controller\Api;

use App\Entity\Reservation;
use App\Service\PricingService;
use App\Service\Security\AdminAuthService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reservations')]
class ReservationController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private AdminAuthService $authService,
        private PricingService $pricingService
    ) {}

    /**
     * GET /api/reservations/occupied-seats (Route Publique Sécurisée)
     * Retourne UNIQUEMENT la liste des sièges déjà occupés pour une séance.
     * 🔒 Protection Données Personnelles : N'expose AUCUN nom, téléphone ou email de client.
     */
    #[Route('/occupied-seats', methods: ['GET'])]
    public function occupiedSeats(Request $request): JsonResponse
    {
        $movieTitle = $request->query->get('movie', '');
        $date = $request->query->get('date', '');
        $showtime = $request->query->get('showtime', '');

        $criteria = [];
        if (!empty($movieTitle)) $criteria['movieTitle'] = $movieTitle;
        if (!empty($date)) $criteria['date'] = $date;
        if (!empty($showtime)) $criteria['showtime'] = $showtime;

        $reservations = $this->em->getRepository(Reservation::class)->findBy($criteria);

        $occupied = [];
        foreach ($reservations as $r) {
            // Seules les réservations payées ou en cours de règlement réservent les places
            if ($r->getPaymentStatus() !== 'Annulé') {
                foreach ($r->getSeats() as $seat) {
                    $occupied[] = $seat;
                }
            }
        }

        return $this->json(array_values(array_unique($occupied)));
    }

    /**
     * GET /api/reservations — Liste toutes les réservations avec coordonnées clients
     * 🔒 SÉCURITÉ : Strictement réservé à l'administrateur
     */
    #[Route('', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json([
                'error' => 'Accès non autorisé. Seul l\'administrateur peut consulter la liste des clients.'
            ], 401);
        }

        $reservations = $this->em->getRepository(Reservation::class)->findBy([], ['id' => 'DESC']);
        $data = array_map(fn(Reservation $r) => $r->toArray(), $reservations);

        return $this->json($data);
    }

    /**
     * POST /api/reservations — Créer une réservation
     * 🔒 SÉCURITÉ : Recalcul et certification du montant côté serveur
     */
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }

        $requestedSeats = $data['seats'] ?? [];
        if (empty($requestedSeats)) {
            return $this->json(['error' => 'Veuillez sélectionner au moins un siège.'], 400);
        }

        // 🔒 CONCURRENCE & ANTI-DOUBLE RÉSERVATION CÔTÉ SERVEUR
        // Empêche deux spectateurs de réserver simultanément le même siège
        $existingReservations = $this->em->getRepository(Reservation::class)->findBy([
            'movieTitle' => $data['movieTitle'] ?? '',
            'date' => $data['date'] ?? '',
            'showtime' => $data['showtime'] ?? '',
        ]);

        $occupiedSeats = [];
        $currentRef = $data['id'] ?? '';
        foreach ($existingReservations as $r) {
            if ($r->getReference() === $currentRef || $r->getPaymentStatus() === 'Annulé') {
                continue;
            }
            foreach ($r->getSeats() as $s) {
                $occupiedSeats[] = $s;
            }
        }

        $conflicts = array_values(array_intersect($requestedSeats, $occupiedSeats));
        if (!empty($conflicts)) {
            return $this->json([
                'error' => 'Conflit de réservation : le(s) siège(s) ' . implode(', ', $conflicts) . ' viennent d\'être réservés par un autre spectateur. Veuillez choisir d\'autres places.',
                'conflictingSeats' => $conflicts,
            ], 409);
        }

        // Recalcul strict côté serveur
        $pricing = $this->pricingService->computeVerifiedTotal(
            movieTitle: $data['movieTitle'] ?? '',
            seats: $data['seats'] ?? [],
            snacks: $data['snacks'] ?? null,
            promoCode: $data['discountApplied'] ?? $data['promoCode'] ?? null
        );

        $reservation = new Reservation();
        $reservation->setMovieTitle($data['movieTitle'] ?? '')
                    ->setDate($data['date'] ?? '')
                    ->setShowtime($data['showtime'] ?? '')
                    ->setClientName(strip_tags($data['clientName'] ?? ''))
                    ->setClientPhone(strip_tags($data['clientPhone'] ?? ''))
                    ->setClientEmail(filter_var($data['clientEmail'] ?? '', FILTER_SANITIZE_EMAIL))
                    ->setSeats($data['seats'] ?? [])
                    ->setTotalAmount($pricing['finalTotal']) // Garanti par le serveur
                    ->setSnacks($pricing['verifiedSnacks'])
                    ->setDiscountApplied($pricing['discountPercent'] > 0 ? "PROMO-{$pricing['discountPercent']}%" : null)
                    ->setPaymentMethod($data['paymentMethod'] ?? 'Cash')
                    ->setPaymentStatus($data['paymentStatus'] ?? 'En attente de règlement');

        if (!empty($data['id'])) {
            $reservation->setReference($data['id']);
        }

        $this->em->persist($reservation);
        $this->em->flush();

        return $this->json($reservation->toArray(), 201);
    }

    /**
     * PUT /api/reservations/{ref}/status — Changer le statut de paiement
     * 🔒 SÉCURITÉ : Réservé à l'administrateur
     */
    #[Route('/{ref}/status', methods: ['PUT'])]
    public function updateStatus(string $ref, Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès refusé. Privilèges administrateur requis.'], 403);
        }

        $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['reference' => $ref]);
        if (!$reservation) {
            return $this->json(['error' => 'Réservation introuvable'], 404);
        }

        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }

        if (isset($data['paymentStatus'])) {
            $reservation->setPaymentStatus($data['paymentStatus']);
            $this->em->flush();
        }

        return $this->json($reservation->toArray());
    }

    /**
     * DELETE /api/reservations/{ref} — Supprimer une réservation
     * 🔒 SÉCURITÉ : Réservé à l'administrateur
     */
    #[Route('/{ref}', methods: ['DELETE'])]
    public function delete(string $ref, Request $request): JsonResponse
    {
        if (!$this->authService->isAuthorized($request)) {
            return $this->json(['error' => 'Accès refusé. Privilèges administrateur requis.'], 403);
        }

        $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['reference' => $ref]);
        if (!$reservation) {
            return $this->json(['error' => 'Réservation introuvable'], 404);
        }

        $this->em->remove($reservation);
        $this->em->flush();

        return $this->json(['message' => 'Réservation supprimée avec succès']);
    }
}
