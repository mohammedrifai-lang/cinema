<?php

namespace App\Service;

use App\Entity\Reservation;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class CmiPaymentService
{
    public function __construct(
        #[Autowire(env: 'CMI_CLIENT_ID')]
        private string $clientId,

        #[Autowire(env: 'CMI_STORE_KEY')]
        private string $storeKey,

        #[Autowire(env: 'CMI_GATEWAY_URL')]
        private string $gatewayUrl,

        #[Autowire(env: 'APP_FRONTEND_URL')]
        private string $frontendUrl,

        #[Autowire(env: 'APP_BACKEND_URL')]
        private string $backendUrl,
    ) {}

    public function getGatewayUrl(): string
    {
        return $this->gatewayUrl;
    }

    /**
     * Prépare l'ensemble des paramètres requis par le CMI avec la signature HASH ver3
     */
    public function prepareCmiPayload(Reservation $reservation): array
    {
        // Numéro de commande unique (OID)
        $oid = 'CMS-OID-' . $reservation->getReference() . '-' . time();
        $reservation->setPaymentOid($oid);

        // Montant formaté à 2 décimales (ex: 130.00)
        $amount = number_format($reservation->getTotalAmount(), 2, '.', '');

        // URLs de retour
        $okUrl = rtrim($this->backendUrl, '/') . '/api/payment/cmi/ok';
        $failUrl = rtrim($this->backendUrl, '/') . '/api/payment/cmi/fail';
        $callbackUrl = rtrim($this->backendUrl, '/') . '/api/payment/cmi/callback';
        $shopUrl = rtrim($this->frontendUrl, '/');

        // Paramètres standards CMI / Asseco PayFor (HPP)
        $params = [
            'clientid' => $this->clientId,
            'amount' => $amount,
            'okUrl' => $okUrl,
            'failUrl' => $failUrl,
            'callbackUrl' => $callbackUrl,
            'shopurl' => $shopUrl,
            'TranType' => 'PreAuth', // ou Auth selon le contrat CMI
            'currency' => '504',     // 504 = Code ISO du Dirham Marocain (MAD)
            'rnd' => (string) microtime(true),
            'storetype' => '3D_PAY_HOSTING',
            'hashAlgorithm' => 'ver3',
            'lang' => 'fr',
            'refreshtime' => '5',
            'BillToName' => $reservation->getClientName(),
            'email' => $reservation->getClientEmail(),
            'tel' => $reservation->getClientPhone(),
            'oid' => $oid,
            'description' => 'Billetterie Ciné Marina Saïdia - ' . $reservation->getMovieTitle(),
        ];

        // Calcul du hash ver3 (SHA-512 + Base64)
        $hashCalculated = $this->calculateHash($params, $this->storeKey);
        $params['hash'] = $hashCalculated;
        $params['HASH'] = $hashCalculated;
        $params['encoding'] = 'UTF-8';

        return [
            'gatewayUrl' => $this->gatewayUrl,
            'parameters' => $params,
            'oid' => $oid,
        ];
    }

    /**
     * Algorithme de hachage officiel CMI "ver3" (SHA-512 + Base64 avec tri et séparateur |)
     */
    public function calculateHash(array $params, string $storeKey): string
    {
        // 1. Exclure hash et encoding
        $filtered = [];
        foreach ($params as $key => $val) {
            $lower = strtolower($key);
            if ($lower === 'hash' || $lower === 'encoding') {
                continue;
            }
            $filtered[$key] = (string) $val;
        }

        // 2. Trier les clés par ordre alphabétique insensible à la casse
        uksort($filtered, 'strcasecmp');

        // 3. Échapper les caractères '\' et '|' puis concaténer les valeurs avec '|'
        $escapedValues = [];
        foreach ($filtered as $value) {
            $escaped = str_replace(['\\', '|'], ['\\\\', '\\|'], trim($value));
            $escapedValues[] = $escaped;
        }

        // 4. Ajouter la storeKey à la fin
        $hashString = implode('|', $escapedValues) . '|' . str_replace(['\\', '|'], ['\\\\', '\\|'], trim($storeKey));

        // 5. Calculer le hash SHA-512 binaire et encoder en Base64
        return base64_encode(hash('sha512', $hashString, true));
    }

    /**
     * Vérification de la signature envoyée par le CMI lors du callback / webhook
     */
    public function verifyCallbackHash(array $postData, string $storeKey): bool
    {
        if (!isset($postData['HASH']) && !isset($postData['hash'])) {
            return false;
        }

        $receivedHash = $postData['HASH'] ?? $postData['hash'];

        // Si CMI transmet HASHPARAMS (ordre explicite des paramètres utilisés)
        if (!empty($postData['HASHPARAMS'])) {
            $hashParamsList = explode(':', $postData['HASHPARAMS']);
            $escapedValues = [];

            foreach ($hashParamsList as $paramName) {
                if (isset($postData[$paramName])) {
                    $escaped = str_replace(['\\', '|'], ['\\\\', '\\|'], trim((string) $postData[$paramName]));
                    $escapedValues[] = $escaped;
                }
            }

            $hashString = implode('|', $escapedValues) . '|' . str_replace(['\\', '|'], ['\\\\', '\\|'], trim($storeKey));
            $calculatedHash = base64_encode(hash('sha512', $hashString, true));

            return hash_equals($calculatedHash, $receivedHash);
        }

        // Sinon, calcul sur l'ensemble des paramètres triés
        $calculatedHash = $this->calculateHash($postData, $storeKey);
        return hash_equals($calculatedHash, $receivedHash);
    }
}
