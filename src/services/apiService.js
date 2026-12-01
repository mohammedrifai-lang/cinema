import {
  getStoredMovies,
  saveMovies,
  getStoredReservations
} from '../utils/storage';

const SYMFONY_API_BASE = 'http://127.0.0.1:8000/api';

export const apiService = {
  // Vérification de la disponibilité du backend Symfony
  async checkHealth() {
    try {
      const res = await fetch(`${SYMFONY_API_BASE}/movies`, { method: 'GET' });
      return res.ok;
    } catch {
      return false;
    }
  },

  // GET /api/settings (Public : informations du complexe)
  async getSettings() {
    try {
      const res = await fetch(`${SYMFONY_API_BASE}/settings`);
      if (res.ok) {
        return await res.json();
      }
    } catch (e) {
      // fallback
    }
    return {
      cinemaName: 'Ciné Marina Saïdia',
      arabicName: 'سينما مارينا السعيدية',
      location: 'Marina Saïdia 63600, Berkane, Maroc',
      phone: '+212 5 36 60 00 00',
      email: 'contact@cinemarina-saidia.ma'
    };
  },

  // GET /api/movies (Public : liste des films à l'affiche)
  async getMovies() {
    try {
      const res = await fetch(`${SYMFONY_API_BASE}/movies`);
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data) && data.length > 0) {
          saveMovies(data); // synchronisation avec le cache local
          return data;
        }
      }
    } catch (e) {
      console.info("Symfony Backend non connecté ou hors ligne, bascule automatique sur le cache local.");
    }
    return getStoredMovies();
  },

  // GET /api/reservations/occupied-seats (Public & Sécurisé : ne renvoie aucun PII client)
  async getOccupiedSeats(movieTitle, date, showtime) {
    try {
      const params = new URLSearchParams({ movie: movieTitle || '', date: date || '', showtime: showtime || '' });
      const res = await fetch(`${SYMFONY_API_BASE}/reservations/occupied-seats?${params.toString()}`);
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data)) return data;
      }
    } catch (e) {
      console.warn("API occupied-seats fallback local:", e);
    }
    const stored = getStoredReservations();
    const occupied = [];
    stored.forEach(r => {
      if (r.movieTitle === movieTitle && r.date === date && r.showtime === showtime && r.paymentStatus !== 'Annulé') {
        (r.seats || []).forEach(s => occupied.push(s));
      }
    });
    return occupied;
  },

  // POST /api/payment/cmi/initiate -> Soumission dynamique en POST vers la passerelle CMI
  async initiateCmiPayment(bookingData) {
    try {
      const res = await fetch(`${SYMFONY_API_BASE}/payment/cmi/initiate`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(bookingData)
      });
      const data = await res.json();
      if (res.ok && data.success && data.gatewayUrl && data.parameters) {
        // Création dynamique d'un formulaire HTML et soumission directe par le navigateur
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = data.gatewayUrl;
        form.style.display = 'none';

        for (const [key, value] of Object.entries(data.parameters)) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = key;
          input.value = value;
          form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        return { success: true, redirected: true };
      }
      return {
        success: false,
        redirected: false,
        error: data.error || data.message || "Erreur lors de l'initiation du paiement."
      };
    } catch (e) {
      console.warn("Erreur initiation CMI:", e);
      return {
        success: false,
        redirected: false,
        error: "Impossible de joindre le serveur de paiement. Vérifiez que le backend Symfony est actif."
      };
    }
  }
};
