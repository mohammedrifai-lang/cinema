import React, { useState, useEffect, useCallback } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import Navbar from './components/Navbar';
import HeroSlider from './components/HeroSlider';
import MovieGrid from './components/MovieGrid';
import MovieModal from './components/MovieModal';
import SeatPicker from './components/SeatPicker';
import CheckoutModal from './components/CheckoutModal';
import TicketModal from './components/TicketModal';
import Footer from './components/Footer';

import { apiService } from './services/apiService';


// Booking flow steps for stepper
const STEPS = [
  { key: 'movie', label: 'Film' },
  { key: 'seats', label: 'Sièges' },
  { key: 'payment', label: 'Paiement' },
  { key: 'ticket', label: 'Billet' },
];

export default function App() {
  const [movies, setMovies] = useState([]);
  const [settings, setSettings] = useState({
    cinemaName: 'Ciné Marina Saïdia',
    arabicName: 'سينما مارينا السعيدية',
    location: 'Marina Saïdia 63600, Berkane, Maroc',
    phone: '+212 5 36 60 00 00',
    email: 'contact@cinemarina-saidia.ma'
  });
  const [activeTab, setActiveTab] = useState('catalog');
  const [searchQuery, setSearchQuery] = useState('');
  const [isLoading, setIsLoading] = useState(true);

  // Toast state
  const [toast, setToast] = useState(null);

  // Modal flow states
  const [activeMovieModal, setActiveMovieModal] = useState(null);
  const [seatPickerState, setSeatPickerState] = useState(null);
  const [checkoutState, setCheckoutState] = useState(null);
  const [completedTicket, setCompletedTicket] = useState(null);
  const [trailerMovie, setTrailerMovie] = useState(null);

  // Current booking step for stepper
  const currentStep = completedTicket ? 3
    : checkoutState ? 2
    : seatPickerState ? 1
    : activeMovieModal ? 0
    : -1;

  // Toast helper
  const showToast = useCallback((message, type = 'success') => {
    setToast({ message, type });
    setTimeout(() => setToast(null), 4000);
  }, []);

  // Scroll to top on step change
  useEffect(() => {
    if (currentStep >= 0) window.scrollTo({ top: 0, behavior: 'smooth' });
  }, [currentStep]);

  // Initialize
  useEffect(() => {
    let isMounted = true;

    async function loadData() {
      try {
        const [fetchedMovies, fetchedSettings] = await Promise.all([
          apiService.getMovies(),
          apiService.getSettings()
        ]);
        if (isMounted) {
          if (fetchedMovies) setMovies(fetchedMovies);
          if (fetchedSettings) setSettings(fetchedSettings);
        }
      } catch (err) {
        console.error("Error loading data:", err);
      } finally {
        if (isMounted) {
          setIsLoading(false);
        }
      }
    }

    loadData();

    // Détection du retour de la passerelle CMI
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('payment') === 'success') {
      showToast('Paiement CMI validé avec succès ! Votre billet est confirmé. 🎬', 'success');
      window.history.replaceState({}, document.title, window.location.pathname);
    } else if (urlParams.get('payment') === 'failed') {
      showToast('Le paiement bancaire a été annulé ou refusé par le CMI.', 'error');
      window.history.replaceState({}, document.title, window.location.pathname);
    }

    return () => { isMounted = false; };
  }, []);

  // Booking Flow
  const handleOpenMovie = (movie) => setActiveMovieModal(movie);

  const handleProceedToSeats = (movie, date, showtime) => {
    setActiveMovieModal(null);
    setSeatPickerState({ movie, date, showtime });
  };

  const handleProceedToCheckout = (selectedSeats, totalPrice) => {
    const current = seatPickerState;
    setSeatPickerState(null);
    setCheckoutState({
      movie: current.movie, date: current.date,
      showtime: current.showtime, seats: selectedSeats, totalPrice,
    });
  };

  const handleCompleteBooking = async (newBooking) => {
    const saved = await apiService.createReservation(newBooking);
    setReservations(prev => [saved, ...prev]);
    setCheckoutState(null);
    setCompletedTicket(saved);
    showToast('Réservation confirmée ! 🎬');
  };

  // Loading screen
  if (isLoading) {
    return (
      <div className="loading-screen">
        <img src="/logo.svg" alt="Ciné Marina Saïdia" style={{ height: '56px', opacity: 0.8 }} />
        <div className="loading-spinner" />
        <div style={{ color: 'var(--text-dim)', fontSize: '0.85rem', fontWeight: 600 }}>
          Chargement...
        </div>
      </div>
    );
  }

  return (
    <div style={{ minHeight: '100vh', display: 'flex', flexDirection: 'column' }}>
      {/* Navbar */}
      <Navbar
        activeTab={activeTab}
        setActiveTab={setActiveTab}
        searchQuery={searchQuery}
        setSearchQuery={setSearchQuery}
      />

      {/* Booking Stepper */}
      <AnimatePresence>
        {currentStep >= 0 && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: 'auto', opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.3 }}
            style={{ overflow: 'hidden', background: 'rgba(5, 10, 24, 0.6)', borderBottom: '1px solid var(--border-subtle)' }}
          >
            <div className="booking-stepper" style={{ padding: '0.6rem 0' }}>
              {STEPS.map((step, i) => (
                <React.Fragment key={step.key}>
                  {i > 0 && (
                    <div className={`stepper-line ${i <= currentStep ? 'completed' : ''}`} />
                  )}
                  <div className={`stepper-step ${i === currentStep ? 'active' : ''} ${i < currentStep ? 'completed' : ''}`}>
                    <span className="stepper-dot">
                      {i < currentStep ? '✓' : i + 1}
                    </span>
                    <span>{step.label}</span>
                  </div>
                </React.Fragment>
              ))}
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Main */}
      <main className="container" style={{ flex: 1, paddingTop: '2rem', paddingBottom: '2rem' }}>
        {searchQuery === '' && (
          <HeroSlider
            movies={movies}
            onSelectMovie={handleOpenMovie}
            onPlayTrailer={(movie) => setTrailerMovie(movie)}
          />
        )}
        <MovieGrid
          movies={movies}
          onSelectMovie={handleOpenMovie}
          onPlayTrailer={(movie) => setTrailerMovie(movie)}
          searchQuery={searchQuery}
        />
      </main>

      {/* Footer */}
      <Footer settings={settings} />

      {/* Toast */}
      <AnimatePresence>
        {toast && (
          <motion.div
            initial={{ x: 100, opacity: 0 }}
            animate={{ x: 0, opacity: 1 }}
            exit={{ x: 100, opacity: 0 }}
            className={`toast toast-${toast.type}`}
          >
            {toast.message}
          </motion.div>
        )}
      </AnimatePresence>

      <AnimatePresence>
        {activeMovieModal && (
          <MovieModal
            movie={activeMovieModal}
            onClose={() => setActiveMovieModal(null)}
            onProceedToSeats={handleProceedToSeats}
          />
        )}
      </AnimatePresence>

      <AnimatePresence>
        {seatPickerState && (
          <SeatPicker
            movie={seatPickerState.movie}
            date={seatPickerState.date}
            showtime={seatPickerState.showtime}
            onClose={() => setSeatPickerState(null)}
            onProceedToCheckout={handleProceedToCheckout}
          />
        )}
      </AnimatePresence>

      <AnimatePresence>
        {checkoutState && (
          <CheckoutModal
            movie={checkoutState.movie}
            date={checkoutState.date}
            showtime={checkoutState.showtime}
            selectedSeats={checkoutState.seats}
            totalPrice={checkoutState.totalPrice}
            onClose={() => setCheckoutState(null)}
            onBackToSeats={() => {
              const c = checkoutState;
              setCheckoutState(null);
              setSeatPickerState({ movie: c.movie, date: c.date, showtime: c.showtime });
            }}
            onCompleteBooking={handleCompleteBooking}
          />
        )}
      </AnimatePresence>

      <AnimatePresence>
        {completedTicket && (
          <TicketModal
            booking={completedTicket}
            onClose={() => setCompletedTicket(null)}
          />
        )}
      </AnimatePresence>

      {/* Trailer Modal */}
      {trailerMovie && (
        <div className="modal-overlay" onClick={() => setTrailerMovie(null)}>
          <motion.div
            initial={{ opacity: 0, scale: 0.92 }}
            animate={{ opacity: 1, scale: 1 }}
            className="glass-card"
            onClick={(e) => e.stopPropagation()}
            style={{ maxWidth: '850px', width: '100%', padding: '0.75rem', position: 'relative' }}
          >
            <div style={{ position: 'relative', paddingTop: '56.25%', background: '#000', borderRadius: 'var(--radius-md)', overflow: 'hidden' }}>
              <iframe
                src={`${trailerMovie.trailerUrl}?autoplay=1`}
                title={trailerMovie.title}
                style={{ position: 'absolute', top: 0, left: 0, width: '100%', height: '100%', border: 'none' }}
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
              />
            </div>
          </motion.div>
        </div>
      )}
    </div>
  );
}
