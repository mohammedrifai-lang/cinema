<?php

namespace App\Controller\Api;

use App\Service\SettingsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/settings')]
class SettingsApiController extends AbstractController
{
    public function __construct(
        private SettingsService $settingsService
    ) {}

    #[Route('', name: 'api_settings_get', methods: ['GET'])]
    public function getSettings(): JsonResponse
    {
        $settings = $this->settingsService->getSettings();

        // Retourne uniquement les métadonnées publiques du cinéma (zéro secret)
        return $this->json([
            'cinemaName' => $settings['cinema_name'] ?? 'Ciné Marina Saïdia',
            'arabicName' => $settings['arabic_name'] ?? 'سينما مارينا السعيدية',
            'location' => $settings['location'] ?? 'Marina Saïdia 63600, Berkane, Maroc',
            'phone' => $settings['phone'] ?? '+212 5 36 60 00 00',
            'email' => $settings['email'] ?? 'contact@cinemarina-saidia.ma',
        ]);
    }
}
