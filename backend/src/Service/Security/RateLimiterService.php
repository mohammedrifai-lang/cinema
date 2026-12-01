<?php

namespace App\Service\Security;

class RateLimiterService
{
    private string $cacheFile;
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(\Symfony\Component\HttpKernel\KernelInterface $kernel)
    {
        $this->cacheFile = $kernel->getProjectDir() . '/var/cache/login_rate_limits.json';
        $dir = dirname($this->cacheFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    /** Vérifie si une IP est actuellement verrouillée */
    public function isLockedOut(string $ip): bool
    {
        $data = $this->loadData();
        if (!isset($data[$ip])) {
            return false;
        }

        $record = $data[$ip];
        if (isset($record['locked_until']) && $record['locked_until'] > time()) {
            return true;
        }

        return false;
    }

    /** Retourne le nombre de secondes restantes de verrouillage */
    public function getRemainingLockoutSeconds(string $ip): int
    {
        $data = $this->loadData();
        if (isset($data[$ip]['locked_until']) && $data[$ip]['locked_until'] > time()) {
            return $data[$ip]['locked_until'] - time();
        }
        return 0;
    }

    /** Enregistre une tentative infructueuse */
    public function recordFailure(string $ip): void
    {
        $data = $this->loadData();
        $now = time();

        if (!isset($data[$ip]) || (isset($data[$ip]['first_attempt']) && ($now - $data[$ip]['first_attempt'] > self::LOCKOUT_MINUTES * 60))) {
            $data[$ip] = [
                'attempts' => 1,
                'first_attempt' => $now,
                'last_attempt' => $now,
            ];
        } else {
            $data[$ip]['attempts'] = ($data[$ip]['attempts'] ?? 0) + 1;
            $data[$ip]['last_attempt'] = $now;

            if ($data[$ip]['attempts'] >= self::MAX_ATTEMPTS) {
                $data[$ip]['locked_until'] = $now + (self::LOCKOUT_MINUTES * 60);
            }
        }

        $this->saveData($data);
    }

    /** Réinitialise les tentatives après une connexion réussie */
    public function recordSuccess(string $ip): void
    {
        $data = $this->loadData();
        if (isset($data[$ip])) {
            unset($data[$ip]);
            $this->saveData($data);
        }
    }

    private function loadData(): array
    {
        if (!file_exists($this->cacheFile)) {
            return [];
        }
        $json = @file_get_contents($this->cacheFile);
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    private function saveData(array $data): void
    {
        // Nettoyer les enregistrements expirés
        $now = time();
        foreach ($data as $ip => $record) {
            if (isset($record['locked_until']) && $record['locked_until'] < $now) {
                unset($data[$ip]);
            } elseif (isset($record['last_attempt']) && ($now - $record['last_attempt'] > self::LOCKOUT_MINUTES * 60)) {
                unset($data[$ip]);
            }
        }

        @file_put_contents($this->cacheFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }
}
