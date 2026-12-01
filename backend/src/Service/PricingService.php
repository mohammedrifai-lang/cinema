<?php

namespace App\Service;

use App\Entity\Movie;
use Doctrine\ORM\EntityManagerInterface;

class PricingService
{
    // Catalogue officiel des prix des snacks côté serveur
    private const SNACK_PRICES = [
        'popcorn' => 25.00,
        'packDuo' => 45.00,
        'nachos' => 35.00,
    ];

    // Codes promotionnels autorisés côté serveur
    private const VALID_PROMO_CODES = [
        'MARINA20' => 20, // 20% de réduction sur les places
        'OPENING20' => 20,
    ];

    public function __construct(private EntityManagerInterface $em) {}

    /**
     * Recalcule et certifie le prix total exact d'une réservation côté serveur.
     * Le serveur ne fait JAMAIS confiance au prix transmis par le navigateur client.
     */
    public function computeVerifiedTotal(
        string $movieTitle,
        array $seats,
        ?array $snacks = null,
        ?string $promoCode = null
    ): array {
        // 1. Récupération du film et de son tarif officiel en BDD
        $movie = $this->em->getRepository(Movie::class)->findOneBy(['title' => $movieTitle]);
        $unitPrice = $movie ? (float)$movie->getPrice() : 65.00;

        // 2. Calcul du sous-total des sièges
        $seatsCount = count($seats);
        $seatsSubtotal = $seatsCount * $unitPrice;

        // 3. Calcul de la réduction promo (si valide côté serveur)
        $discountPercent = 0;
        $cleanPromo = strtoupper(trim($promoCode ?? ''));
        if (!empty($cleanPromo) && isset(self::VALID_PROMO_CODES[$cleanPromo])) {
            $discountPercent = self::VALID_PROMO_CODES[$cleanPromo];
        }

        $discountAmount = ($seatsSubtotal * $discountPercent) / 100;
        $discountedSeatsTotal = $seatsSubtotal - $discountAmount;

        // 4. Calcul officiel des snacks
        $snacksTotal = 0.00;
        $verifiedSnacks = [];
        if (!empty($snacks) && is_array($snacks)) {
            foreach ($snacks as $key => $qty) {
                $qty = (int)$qty;
                if ($qty > 0 && isset(self::SNACK_PRICES[$key])) {
                    $itemPrice = self::SNACK_PRICES[$key];
                    $snacksTotal += ($qty * $itemPrice);
                    $verifiedSnacks[$key] = [
                        'qty' => $qty,
                        'unitPrice' => $itemPrice,
                        'total' => $qty * $itemPrice,
                    ];
                }
            }
        }

        // 5. Total final certifié par le serveur
        $finalTotal = round($discountedSeatsTotal + $snacksTotal, 2);

        return [
            'finalTotal' => $finalTotal,
            'unitPrice' => $unitPrice,
            'seatsCount' => $seatsCount,
            'seatsSubtotal' => $seatsSubtotal,
            'discountPercent' => $discountPercent,
            'discountAmount' => $discountAmount,
            'snacksTotal' => $snacksTotal,
            'verifiedSnacks' => $verifiedSnacks,
        ];
    }
}
