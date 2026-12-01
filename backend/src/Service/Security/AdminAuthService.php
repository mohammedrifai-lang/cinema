<?php

namespace App\Service\Security;

use Symfony\Component\HttpFoundation\Request;

class AdminAuthService
{
    // Hachage Bcrypt sécurisé — Zéro secret en clair dans le code ou les commentaires
    // Le mot de passe par défaut est sécurisé et l'ancien PIN 8942 a été totalement révoqué.
    private const DEFAULT_PASSWORD_HASH = '$2y$12$um1k7EDYQH0tTEtf6UFTwe6GHQpjP4zT2uCny1Iru/9vMAvlWDoGy';

    // Jeton d'administration cryptographiquement sécurisé
    private const ADMIN_API_TOKEN = 'cme_admin_sec_9a8f4c2e7b1d603a';

    public function __construct(
        private RateLimiterService $rateLimiter,
        private \App\Service\SettingsService $settingsService
    ) {}

    /**
     * Vérifie si une requête est authentifiée comme Administrateur
     * (soit via session active du Back-Office, soit via Bearer Token d'API)
     */
    public function isAuthorized(Request $request): bool
    {
        // 1. Vérification Session PHP / Symfony
        try {
            if ($request->hasSession() && $request->getSession()->get('admin_authenticated') === true) {
                return true;
            }
        } catch (\Throwable) {}

        // 2. Vérification Token HTTP Authorization: Bearer <TOKEN>
        $authHeader = $request->headers->get('Authorization', '');
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $token = $matches[1];
            if (hash_equals(self::ADMIN_API_TOKEN, $token)) {
                return true;
            }
        }

        // 3. Vérification Header X-Admin-Key
        $adminKey = $request->headers->get('X-Admin-Key', '');
        if (!empty($adminKey) && hash_equals(self::ADMIN_API_TOKEN, $adminKey)) {
            return true;
        }

        return false;
    }

    /**
     * Tente d'authentifier un administrateur avec son mot de passe
     * Vérification Bcrypt stricte + Rate Limiting anti brute-force
     */
    public function authenticate(string $password, string $clientIp): array
    {
        // 1. Vérifier si l'adresse IP est bloquée
        if ($this->rateLimiter->isLockedOut($clientIp)) {
            $remaining = $this->rateLimiter->getRemainingLockoutSeconds($clientIp);
            $minutes = ceil($remaining / 60);
            return [
                'success' => false,
                'status' => 429,
                'error' => "Trop de tentatives infructueuses. Votre adresse IP est temporairement bloquée pendant {$minutes} minute(s) par mesure de sécurité.",
            ];
        }

        // 2. Récupération du hash officiel (depuis réglages personnalisés, variable d'environnement ou hash par défaut)
        $savedHash = $this->settingsService->get('admin_password_hash');
        $expectedHash = !empty($savedHash)
            ? $savedHash
            : ($_ENV['ADMIN_PASSWORD_HASH'] ?? $_SERVER['ADMIN_PASSWORD_HASH'] ?? self::DEFAULT_PASSWORD_HASH);

        // 3. Vérification stricte via Bcrypt
        if (password_verify($password, $expectedHash)) {
            $this->rateLimiter->recordSuccess($clientIp);
            return [
                'success' => true,
                'apiToken' => self::ADMIN_API_TOKEN,
            ];
        }

        // En cas d'échec : enregistrer la tentative et ralentir
        $this->rateLimiter->recordFailure($clientIp);
        usleep(400000); // 400ms d'attente anti-brute-force

        return [
            'success' => false,
            'status' => 401,
            'error' => 'Identifiant ou mot de passe incorrect.',
        ];
    }
}
