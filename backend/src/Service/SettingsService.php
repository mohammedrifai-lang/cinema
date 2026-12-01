<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class SettingsService
{
    private string $filePath;

    private const DEFAULTS = [
        'cinema_name' => 'Ciné Marina Saïdia',
        'arabic_name' => 'سينما مارينا السعيدية',
        'location' => 'Marina Saïdia 63600, Berkane, Maroc',
        'phone' => '+212 5 36 60 00 00',
        'email' => 'contact@cinemarina-saidia.ma',
        'admin_password_hash' => null,
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/cinema_settings.json')]
        string $filePath
    ) {
        $this->filePath = $filePath;
    }

    /**
     * Récupère tous les réglages actuels
     */
    public function getSettings(): array
    {
        if (!file_exists($this->filePath)) {
            return self::DEFAULTS;
        }

        $content = @file_get_contents($this->filePath);
        if ($content === false) {
            return self::DEFAULTS;
        }

        $data = json_decode($content, true);
        if (!is_array($data)) {
            return self::DEFAULTS;
        }

        return array_merge(self::DEFAULTS, $data);
    }

    /**
     * Récupère une clé spécifique
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->getSettings();
        return $settings[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    /**
     * Met à jour les informations générales
     */
    public function updateSettings(array $data): void
    {
        $current = $this->getSettings();

        if (isset($data['cinema_name'])) {
            $current['cinema_name'] = trim(strip_tags((string) $data['cinema_name']));
        }
        if (isset($data['arabic_name'])) {
            $current['arabic_name'] = trim(strip_tags((string) $data['arabic_name']));
        }
        if (isset($data['location'])) {
            $current['location'] = trim(strip_tags((string) $data['location']));
        }
        if (isset($data['phone'])) {
            $current['phone'] = trim(strip_tags((string) $data['phone']));
        }
        if (isset($data['email'])) {
            $current['email'] = trim(strip_tags((string) $data['email']));
        }

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        file_put_contents($this->filePath, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Met à jour le mot de passe de la Direction avec hachage Bcrypt
     */
    public function updatePassword(string $newPassword): void
    {
        $current = $this->getSettings();
        $current['admin_password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        file_put_contents($this->filePath, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
