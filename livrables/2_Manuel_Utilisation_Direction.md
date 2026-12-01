# 📖 MANUEL D'UTILISATION & GUIDE D'ADMINISTRATION
### Plateforme Numérique & Billetterie — Ciné Marina Saïdia
**Destinataires :** Direction, Responsables de Caisse & Contrôleurs d'Entrée  
**Version du document :** 2.0 (Production)  
**Auteur :** Mohammed Rifai — Concepteur & Développeur du Projet  

---

## Sommaire

1. [Accéder à l'Espace Administration Sécurisé](#1-accéder-à-lespace-administration-sécurisé)
2. [Gérer les Films à l'Affiche (Ajout, Modification, Retrait)](#2-gérer-les-films-à-laffiche)
3. [Gérer les Séances & Tarifications](#3-gérer-les-séances--tarifications)
4. [Suivi des Réservations & Encaissements](#4-suivi-des-réservations--encaissements)
5. [Contrôle des Billets à l'Entrée (Scan du QR Code)](#5-contrôle-des-billets-à-lentrée-scan-qr-code)
6. [Lecture des Statistiques & Chiffre d'Affaires](#6-lecture-des-statistiques--chiffre-daffaires)
7. [Foire Aux Questions & Dépannage Rapide](#7-foire-aux-questions--dépannage-rapide)

---

## 1. Accéder à l'Espace Administration Sécurisé (Back-Office)

L'administration du cinéma est **hébergée sur un back-office professionnel dédié**, totalement indépendant du site public des spectateurs (style WordPress). Cela garantit qu'aucun client ne peut accéder ou visualiser les fonctions de gestion.

### Accès au Back-Office :
* **En local :** Ouvrez votre navigateur et accédez à : **`http://127.0.0.1:8000/admin`**
* **En production :** Accédez à l'URL dédiée (ex: `https://admin.cinemarina-saidia.ma/admin`)

### Connexion :
1. Sur la page de connexion, renseignez :
   * **Identifiant :** `Directeur` (ou `admin`)
   * **Mot de passe :** **`CinemaMarina2026!`** *(Ancien PIN `8942` révoqué)*
2. Cliquez sur le bouton bleu **« Se connecter »**.
3. Vous accédez immédiatement au tableau de bord complet avec le menu latéral gauche (Tableau de bord, Films & Séances, Réservations, Paiements CMI, Réglages).

> [!NOTE]
> La session reste active tant que votre navigateur est ouvert. Vous pouvez vous déconnecter à tout moment via le lien rouge en haut à droite.

---

## 2. Gérer les Films à l'Affiche

### A. Ajouter un nouveau film
1. Depuis le tableau de bord admin, cliquez sur l'onglet **« Gestion des Films »**.
2. Cliquez sur le bouton doré **« + Ajouter un Film »**.
3. Renseignez les champs requis :
   * **Titre en français / international :** (ex. *Dune: Part Two*)
   * **Titre en arabe :** (ex. *كثيب: الجزء الثاني*)
   * **Genre :** Sélectionnez ou saisissez (ex. *Action / Science-Fiction*)
   * **Durée & Format :** (ex. *2h 45m* — Format : *IMAX 3D*, *Dolby Cinema*, *2D*)
   * **Tarif unitaire de base :** (ex. *65 DH*)
   * **Lien de l'affiche (Poster) :** URL directe de l'image (recommandé : format vertical haute définition).
   * **Lien Bande-Annonce YouTube :** Lien YouTube d'intégration (ex. `https://www.youtube.com/embed/XXXXX`).
   * **Dates programmées :** Cochez ou indiquez les dates (*Aujourd'hui, Demain, Ce week-end* ou date calendaire).
   * **Horaires des séances :** Indiquez les heures de projection (ex. *15:00, 18:30, 21:45*).
   * **Synopsis :** Court résumé captivant pour attirer les spectateurs.
4. Cliquez sur **« Enregistrer le Film »**. Le film apparaît immédiatement sur le site grand public.

### B. Modifier un film existant
* Cliquez sur l'icône **« Modifier / Crayon »** située sur la ligne du film correspondant.
* Ajustez les tarifs, les dates ou les horaires puis confirmez en cliquant sur **« Mettre à jour »**.

### C. Retirer un film de l'affiche
* Cliquez sur l'icône **« Supprimer / Corbeille »**.
* Un message de confirmation vous invite à valider le retrait pour éviter toute fausse manipulation.

---

## 3. Gérer les Séances & Tarifications

* **Tarif Standard :** Le prix par défaut appliqué au fauteuil.
* **Fauteuils VIP (Rangées C et D) :** Sont automatiquement mis en valeur avec un contour doré lors de la sélection interactive des places par le client.
* **Fermeture de séance :** Pour suspendre une séance sans supprimer le film, retirez simplement l'horaire de la fiche du film.

---

## 4. Suivi des Réservations & Encaissements

Depuis l'onglet **« Réservations & Ventes »** :
* Vous disposez de la liste complète de chaque commande en temps réel.
* Chaque entrée indique :
  * **Référence unique du billet :** (ex. `CMS-78291`)
  * **Nom, téléphone et email du client**
  * **Film, date et heure de la séance**
  * **Numéros exacts des sièges choisis** (ex. *C4, C5*)
  * **Montant total perçu** (incluant d'éventuelles consommations pop-corn / boissons)
  * **Statut de paiement :** 
    * 🟢 **`Payé`** (Paiement validé par carte bancaire en ligne)
    * 🟡 **`En attente`** (Réservation effectuée avec option de règlement sur place au guichet)

### Modifier le statut d'un client au guichet :
Dès qu'un client avec réservation *« En attente »* règle ses places au guichet, cliquez sur le statut pour le basculer en **`Payé`**.

---

## 5. Contrôle des Billets à l'Entrée (Scan QR Code)

Chaque spectateur qui réserve reçoit un **E-Billet numérique muni d'un QR Code de sécurité unique**.

### Procédure de contrôle à la porte de la salle :
1. **Matériel requis :** N'importe quel smartphone avec appareil photo, une tablette, ou une douchette scanner 2D branchée au comptoir d'accueil.
2. **Action :** Pointez l'objectif sur le QR Code affiché sur le smartphone du spectateur (ou son billet papier imprimé).
3. **Vérification :**
   * Le scan affiche instantanément la référence (ex. `CINEMARINA-CMS-78291-C4-C5`).
   * Le contrôleur valide que les sièges indiqués correspondent à la salle et à la séance en cours.
   * L'accès est validé !

---

## 6. Lecture des Statistiques & Chiffre d'Affaires

En haut du tableau de bord d'administration, quatre compteurs dynamiques vous offrent une visibilité financière permanente :
* 🎬 **Films actifs à l'affiche :** Nombre d'œuvres actuellement programmées.
* 🎟️ **Total des réservations :** Volume cumulé de commandes enregistrées.
* 💰 **Chiffre d'Affaires Global :** Total des revenus générés en Dirhams (DH).
* 📊 **Taux de conversion payé vs en attente :** Ratio des règlements en ligne.

---

## 7. Foire Aux Questions & Dépannage Rapide

**Q1 : Que faire si le site semble ne pas charger un nouveau film ajouté ?**  
*R :* Effectuez un rafraîchissement forcé de votre navigateur (`Ctrl + F5` sur Windows ou videz le cache). Si le serveur Symfony a été redémarré, assurez-vous que le service MySQL de XAMPP est bien au statut *« Running »*.

**Q2 : Peut-on exporter la liste des réservations ?**  
*R :* Oui, la liste des commandes peut être imprimée ou copiée directement depuis le tableau de bord pour les clôtures de caisse quotidiennes.

**Q3 : Comment contacter le support technique ?**  
*Prestataire :* **Mohammed Rifai**  
*Téléphone / WhatsApp d'astreinte :* `+212 [Votre Numéro]`  
*Email technique :* `rifai.mohammed.dev@gmail.com`
