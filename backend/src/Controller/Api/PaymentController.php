<?php

namespace App\Controller\Api;

use App\Entity\Reservation;
use App\Service\CmiPaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/payment/cmi')]
class PaymentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private CmiPaymentService $cmiService,
        private \App\Service\PricingService $pricingService,

        #[Autowire(env: 'CMI_STORE_KEY')]
        private string $storeKey,

        #[Autowire(env: 'APP_FRONTEND_URL')]
        private string $frontendUrl,
    ) {}

    /**
     * POST /api/payment/cmi/initiate
     * Prépare la réservation et génère les paramètres signés (Hachage ver3) pour le formulaire CMI
     */
    #[Route('/initiate', methods: ['POST'])]
    public function initiate(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable $e) {
            $data = json_decode($request->getContent(), true) ?? [];
        }

        // 🔒 SÉCURITÉ SERVEUR : Recalcul obligatoire et certification du prix côté serveur
        // Impossible de payer 1 DH en modifiant la requête dans F12
        $pricing = $this->pricingService->computeVerifiedTotal(
            movieTitle: $data['movieTitle'] ?? '',
            seats: $data['seats'] ?? [],
            snacks: $data['snacks'] ?? null,
            promoCode: $data['discountApplied'] ?? $data['promoCode'] ?? null
        );
        $verifiedTotal = $pricing['finalTotal'];

        $requestedSeats = $data['seats'] ?? [];
        if (empty($requestedSeats)) {
            return $this->json(['error' => 'Veuillez sélectionner au moins un siège.'], 400);
        }

        // 🔒 CONCURRENCE & ANTI-DOUBLE RÉSERVATION avant paiement CMI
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

        // Si une référence de réservation existante est fournie
        $reservation = null;
        if (!empty($data['id'])) {
            $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['reference' => $data['id']]);
        }

        // Sinon créer une nouvelle réservation
        if (!$reservation) {
            $reservation = new Reservation();
            $reservation->setMovieTitle($data['movieTitle'] ?? '')
                        ->setDate($data['date'] ?? '')
                        ->setShowtime($data['showtime'] ?? '')
                        ->setClientName($data['clientName'] ?? '')
                        ->setClientPhone($data['clientPhone'] ?? '')
                        ->setClientEmail($data['clientEmail'] ?? '')
                        ->setSeats($data['seats'] ?? [])
                        ->setTotalAmount($verifiedTotal) // Prix certifié serveur
                        ->setSnacks($pricing['verifiedSnacks'])
                        ->setDiscountApplied($pricing['discountPercent'] > 0 ? "PROMO-{$pricing['discountPercent']}%" : null)
                        ->setPaymentMethod('Online (Carte Bancaire - CMI)')
                        ->setPaymentStatus('En attente de règlement');

            if (!empty($data['id'])) {
                $reservation->setReference($data['id']);
            }
        } else {
            // Mise à jour sécurisée avec le montant certifié
            $reservation->setTotalAmount($verifiedTotal);
        }

        // Préparer le payload avec le hachage sécurisé CMI
        $cmiData = $this->cmiService->prepareCmiPayload($reservation);

        $this->em->persist($reservation);
        $this->em->flush();

        return $this->json([
            'success' => true,
            'gatewayUrl' => $cmiData['gatewayUrl'],
            'parameters' => $cmiData['parameters'],
            'oid' => $cmiData['oid'],
            'reservation' => $reservation->toArray(),
        ]);
    }

    /**
     * POST /api/payment/cmi/callback
     * Notification directe de serveur à serveur envoyée par le CMI (IPN / Webhook)
     */
    #[Route('/callback', methods: ['POST'])]
    public function callback(Request $request): Response
    {
        $postData = $request->request->all();

        // 1. Vérification de la signature du CMI
        $isHashValid = $this->cmiService->verifyCallbackHash($postData, $this->storeKey);

        $oid = $postData['ReturnOid'] ?? $postData['oid'] ?? null;
        if (!$oid) {
            return new Response('FAILURE: Missing OID', 400);
        }

        // Recherche de la réservation
        $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['paymentOid' => $oid]);
        if (!$reservation) {
            return new Response('FAILURE: Reservation not found', 404);
        }

        // Sauvegarder la réponse brute du CMI pour traçabilité et conformité
        $reservation->setPaymentRawResponse($postData);

        // ProcReturnCode == '00' correspond à la transaction approuvée avec succès
        $procReturnCode = $postData['ProcReturnCode'] ?? '';
        $responseCode = $postData['Response'] ?? '';

        if ($isHashValid && ($procReturnCode === '00' || strtolower($responseCode) === 'approved')) {
            $reservation->setPaymentStatus('Payé');
            $this->em->flush();

            // Réponse obligatoire selon la spécification CMI / Asseco PayFor
            return new Response('ACTION=POSTAUTH');
        }

        $reservation->setPaymentStatus('Paiement Refusé (' . ($postData['ErrMsg'] ?? 'Erreur carte') . ')');
        $this->em->flush();

        return new Response('APPROVED=NO');
    }

    /**
     * POST /api/payment/cmi/ok
     * Redirection par le navigateur après succès
     */
    #[Route('/ok', methods: ['POST', 'GET'])]
    public function ok(Request $request): RedirectResponse
    {
        $oid = (string) ($request->request->get('ReturnOid') ?? $request->request->get('oid') ?? $request->query->get('ReturnOid') ?? $request->query->get('oid') ?? '');
        $targetUrl = rtrim($this->frontendUrl, '/') . '/?payment=success&oid=' . urlencode($oid);
        return new RedirectResponse($targetUrl);
    }

    /**
     * POST /api/payment/cmi/fail
     * Redirection par le navigateur après annulation ou refus
     */
    #[Route('/fail', methods: ['POST', 'GET'])]
    public function fail(Request $request): RedirectResponse
    {
        $oid = (string) ($request->request->get('ReturnOid') ?? $request->request->get('oid') ?? $request->query->get('ReturnOid') ?? $request->query->get('oid') ?? '');
        $targetUrl = rtrim($this->frontendUrl, '/') . '/?payment=failed&oid=' . urlencode($oid);
        return new RedirectResponse($targetUrl);
    }

    /**
     * GET/POST /api/payment/cmi/simulator
     * Simulateur visuel officiel CMI pour démonstration 100% fonctionnelle au Directeur
     */
    #[Route('/simulator', methods: ['POST', 'GET'])]
    public function simulator(Request $request): Response
    {
        $params = $request->isMethod('POST') ? $request->request->all() : $request->query->all();
        $oid = $params['oid'] ?? 'CMS-OID-' . time();
        $amount = $params['amount'] ?? '130.00';
        $clientName = $params['BillToName'] ?? 'Client Ciné Marina';
        $okUrl = $params['okUrl'] ?? rtrim($this->frontendUrl, '/') . '/?payment=success&oid=' . urlencode($oid);
        $failUrl = $params['failUrl'] ?? rtrim($this->frontendUrl, '/') . '/?payment=failed&oid=' . urlencode($oid);

        // Si le formulaire du simulateur est soumis avec validation
        if ($request->request->has('simulate_confirm')) {
            $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['paymentOid' => $oid]);
            if ($reservation) {
                $reservation->setPaymentStatus('Payé');
                $reservation->setPaymentRawResponse([
                    'ProcReturnCode' => '00',
                    'Response' => 'Approved',
                    'TransId' => 'CMI-SIM-' . mt_rand(100000, 999999),
                    'AuthCode' => 'AUTH' . mt_rand(1000, 9999),
                    'oid' => $oid,
                    'amount' => $amount,
                    'cardBrand' => 'VISA / CMI',
                    'date' => date('Y-m-d H:i:s'),
                ]);
                $this->em->flush();
            }

            return new RedirectResponse($okUrl . (str_contains($okUrl, '?') ? '&' : '?') . 'ReturnOid=' . urlencode($oid));
        }

        // Si l'utilisateur clique sur Annuler
        if ($request->request->has('simulate_cancel')) {
            return new RedirectResponse($failUrl . (str_contains($failUrl, '?') ? '&' : '?') . 'ReturnOid=' . urlencode($oid));
        }

        // 🔒 SÉCURITÉ : Assainissement strict contre les failles XSS (htmlspecialchars)
        $safeOid = htmlspecialchars((string)$oid, ENT_QUOTES, 'UTF-8');
        $safeAmount = htmlspecialchars((string)$amount, ENT_QUOTES, 'UTF-8');
        $safeClientName = htmlspecialchars((string)$clientName, ENT_QUOTES, 'UTF-8');
        $safeOkUrl = htmlspecialchars((string)$okUrl, ENT_QUOTES, 'UTF-8');
        $safeFailUrl = htmlspecialchars((string)$failUrl, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centre Monétique Interbancaire - Passerelle de Paiement Sécurisé</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .cmi-container { max-width: 580px; margin: 30px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #e2e8f0; }
        .cmi-banner { background: #b91c1c; color: #fff; text-align: center; padding: 6px; font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; }
        .cmi-header { display: flex; align-items: center; justify-content: space-between; padding: 18px 24px; border-bottom: 2px solid #f1f5f9; }
        .cmi-logo { font-size: 20px; font-weight: 900; color: #1e3a8a; letter-spacing: -0.5px; }
        .cmi-logo span { color: #dc2626; }
        .cmi-summary { background: #f8fafc; padding: 16px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .cmi-amount { font-size: 22px; font-weight: 800; color: #047857; }
        .cmi-body { padding: 24px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; text-transform: uppercase; }
        .form-control { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; outline: none; transition: border-color 0.2s; }
        .form-control:focus { border-color: #2563eb; ring: 2px solid rgba(37,99,235,0.2); }
        .form-row { display: flex; gap: 12px; }
        .btn-pay { background: #2563eb; color: #fff; border: none; border-radius: 6px; padding: 12px; font-size: 15px; font-weight: 700; width: 100%; cursor: pointer; transition: background 0.2s; }
        .btn-pay:hover { background: #1d4ed8; }
        .btn-cancel { background: transparent; color: #64748b; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; font-size: 13px; font-weight: 600; width: 100%; cursor: pointer; margin-top: 8px; }
        .cmi-footer { text-align: center; padding: 16px; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; background: #fff; }
        .badges { display: flex; justify-content: center; gap: 15px; margin-top: 10px; }
        .badge-img { font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 4px; background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
    <div class="cmi-container">
        <div class="cmi-banner">Attention ! Environnement de Test CMI (Centre Monétique Interbancaire)</div>
        <div class="cmi-header">
            <div class="cmi-logo">CMI<span>.ma</span></div>
            <div style="font-size: 12px; color: #64748b; font-weight: 600;">Paiement Sécurisé 3D-Secure</div>
        </div>
        <div class="cmi-summary">
            <div>
                <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Commerçant</div>
                <div style="font-size: 14px; font-weight: 700; color: #0f172a;">CINÉ MARINA SAÏDIA</div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Réf: {$safeOid}</div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Total à régler</div>
                <div class="cmi-amount">{$safeAmount} MAD</div>
            </div>
        </div>
        <div class="cmi-body">
            <form method="POST" action="">
                <input type="hidden" name="oid" value="{$safeOid}">
                <input type="hidden" name="amount" value="{$safeAmount}">
                <input type="hidden" name="okUrl" value="{$safeOkUrl}">
                <input type="hidden" name="failUrl" value="{$safeFailUrl}">

                <div class="form-group">
                    <label>Nom du Porteur de la Carte</label>
                    <input type="text" class="form-control" name="cardHolder" value="{$safeClientName}" required>
                </div>
                <div class="form-group">
                    <label>Numéro de Carte Bancaire</label>
                    <input type="text" class="form-control" name="cardNumber" value="4921 5500 0000 0000" maxlength="19" required>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">Cartes acceptées : Cartes bancaires marocaines (CMI), Visa, Mastercard</div>
                </div>
                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <label>Date d'expiration</label>
                        <input type="text" class="form-control" name="cardExpiry" value="12/28" placeholder="MM/AA" maxlength="5" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Cryptogramme (CVV/CVC)</label>
                        <input type="password" class="form-control" name="cardCvv" value="123" maxlength="3" required>
                    </div>
                </div>

                <div style="margin: 20px 0 10px;">
                    <button type="submit" name="simulate_confirm" value="1" class="btn-pay">
                        Confirmer le Paiement ({$safeAmount} MAD)
                    </button>
                    <button type="submit" name="simulate_cancel" value="1" class="btn-cancel">
                        Annuler la Transaction et Revenir au Site
                    </button>
                </div>
            </form>
        </div>
        <div class="cmi-footer">
            <div>Transaction chiffrée par protocole TLS 256 bits et garantie par 3D-Secure.</div>
            <div class="badges">
                <span class="badge-img">Verified by VISA</span>
                <span class="badge-img">Mastercard Identity Check</span>
                <span class="badge-img">CMI 3D-Secure</span>
            </div>
        </div>
    </div>
</body>
</html>
HTML;

        return new Response($html);
    }
}
