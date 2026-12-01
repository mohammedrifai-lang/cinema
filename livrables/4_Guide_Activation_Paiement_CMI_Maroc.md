# 💳 GUIDE PRATIQUE D'ACTIVATION DU PAIEMENT CMI AU MAROC
### Procédure Bancaire & Technique pour Ciné Marina Saïdia
**Destiné à :** La Direction de Ciné Marina Saïdia & Le Développeur Web  
**Référence :** Normes du Centre Monétique Interbancaire (CMI) & Passerelle Payzone  

---

## 1. Vue d'Ensemble du Fonctionnement

Pour accepter les cartes bancaires marocaines (Attijariwafa Bank, Banque Populaire, CIH, BMCE Bank of Africa, etc.) ainsi que les cartes internationales (Visa, Mastercard), un contrat d'encaissement e-commerce doit être ouvert auprès de votre banque ou directement auprès du **Centre Monétique Interbancaire (CMI)**.

Le schéma de fonctionnement est le suivant :

```
Spectateur réserve sur le site
              ↓
  Redirection vers la passerelle sécurisée CMI
  (Le client saisit son numéro de carte sur les serveurs sécurisés de la banque)
              ↓
  Authentification 3D-Secure (SMS avec code OTP reçu par le client)
              ↓
  Validation par la banque
              ↓
  • Le compte bancaire de Ciné Marina est crédité du montant
  • Le site reçoit la confirmation automatique et génère le Billet QR Code
```

---

## 2. Dossier Administratif & Juridique (À fournir par le Cinéma)

L'entreprise gérant Ciné Marina Saïdia doit préparer les pièces suivantes :

* [ ] **Copie du Registre de Commerce (Modèle J récent)**
* [ ] **Attestation d'Identifiant Fiscal (IF)**
* [ ] **Identifiant Commun de l'Entreprise (ICE)**
* [ ] **Attestation d'inscription à la Taxe Professionnelle (Patente)**
* [ ] **Relevé d'Identité Bancaire (RIB) original** d'un compte professionnel ouvert dans une banque marocaine
* [ ] **Copie de la CIN du Gérant / Directeur signataire**
* [ ] **Statuts de la société** (SARL, SA ou attestation Auto-Entrepreneur)

---

## 3. Choix de la Solution d'Encaissement

Deux options principales existent sur le marché marocain :

### Option A : Contrat CMI Direct (La solution historique)
* **Partenaire :** Centre Monétique Interbancaire (cmi.co.ma)
* **Démarche :** Vous demandez un contrat VAD (Vente À Distance) auprès du conseiller pro de votre agence bancaire.
* **Frais usuels constatés :**
  * Frais de dossier / adhésion : environ 2 000 à 4 000 DH HT (frais uniques).
  * Commission par transaction : environ 1,5% à 2,5% selon le volume de billets vendus.

### Option B : Payzone / Vantage Payment Systems (Recommandée pour la rapidité)
* **Partenaire :** Payzone Morocco (vantage-payment.com)
* **Avantages :** Agrément officiel CMI, mise en service plus rapide, support technique dédié aux développeurs, portail de gestion des transactions en temps réel très intuitif.
* **Démarche :** Demande en ligne directement sur leur site ou par contact commercial.

---

## 4. Checklist d'Audit Obligatoire (Exigée par le CMI)

Avant de délivrer les clés de production, un inspecteur du CMI visite le site web pour valider sa conformité. **La plateforme livrée respecte déjà l'ensemble de ces critères :**

* [x] **Certificat SSL actif (HTTPS avec cadenas)**
* [x] **Affichage clair des prix en Dirhams Marocains (MAD / DH)**
* [x] **Récapitulatif détaillé du panier avant confirmation** (Film, Séance, Sièges, Suppléments)
* [x] **Logos de paiement officiels affichés au paiement** (CMI, Visa, Mastercard, 3D-Secure)
* [x] **Coordonnées de contact du cinéma** (Adresse physique à Saïdia, téléphone, email)
* [x] **Conditions Générales de Vente (CGV)** comprenant la politique d'annulation, de remboursement et de livraison immédiate du e-billet.

---

## 5. Rôle du Développeur (Mohammed Rifai) lors de l'activation

Dès que la banque ou le CMI valide votre dossier, ils vous transmettent un **Kit Technique Commerçant** contenant :
1. Votre **Merchant ID** (Identifiant commerçant unique).
2. Votre **Store Key** (Clé de chiffrement secrète).
3. L'accès à la plateforme de test.

### Mon intervention en 48h chrono :
1. **Configuration du connecteur :** Intégration du protocole d'échange sécurisé dans le backend Symfony.
2. **Calcul de la signature numérique :** Chiffrement des montants via l'algorithme officiel SHA-512 pour empêcher toute altération des prix.
3. **Tests Sandbox :** Réalisation de commandes tests avec cartes virtuelles (succès, échec de solde, refus 3D-Secure).
4. **Validation CMI & Bascule en Production (LIVE) :** Dès le feu vert du CMI, activation des vrais encaissements.
