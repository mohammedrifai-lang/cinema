import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { X, Star, Clock, Calendar, Ticket, Play } from 'lucide-react';

export default function MovieModal({ movie, onClose, onProceedToSeats }) {
  if (!movie) return null;

  const [selectedDate, setSelectedDate] = useState(movie.dates[0] || "Aujourd'hui");
  const [selectedTime, setSelectedTime] = useState(movie.showtimes[0] || "18:00");
  const [showTrailer, setShowTrailer] = useState(false);

  // Close on Escape
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  return (
    <div className="modal-overlay" onClick={onClose}>
      <motion.div
        initial={{ opacity: 0, scale: 0.92, y: 20 }}
        animate={{ opacity: 1, scale: 1, y: 0 }}
        exit={{ opacity: 0, scale: 0.96 }}
        transition={{ type: 'spring', damping: 28, stiffness: 320 }}
        className="glass-card"
        onClick={(e) => e.stopPropagation()}
        style={{
          maxWidth: '850px', width: '100%', maxHeight: '90vh',
          overflowY: 'auto', position: 'relative', padding: 0,
        }}
      >
        {/* Close */}
        <button
          onClick={onClose}
          aria-label="Fermer"
          style={{
            position: 'absolute', top: '1rem', right: '1rem', zIndex: 10,
            background: 'rgba(9, 13, 22, 0.8)', border: '1px solid var(--border-subtle)',
            borderRadius: '50%', width: '38px', height: '38px',
            display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff',
          }}
        >
          <X size={18} />
        </button>

        {/* Backdrop */}
        <div style={{ position: 'relative', height: '300px', background: '#000' }}>
          {showTrailer && movie.trailerUrl ? (
            <iframe
              src={`${movie.trailerUrl}?autoplay=1`}
              title={movie.title}
              style={{ width: '100%', height: '100%', border: 'none' }}
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowFullScreen
            />
          ) : (
            <>
              <img
                src={movie.backdrop || movie.poster}
                alt={movie.title}
                loading="lazy"
                style={{ width: '100%', height: '100%', objectFit: 'cover', opacity: 0.55 }}
              />
              <div style={{
                position: 'absolute', inset: 0,
                background: 'linear-gradient(0deg, rgba(13,22,50,0.98) 0%, transparent 100%)',
              }} />
              {movie.trailerUrl && (
                <button
                  onClick={() => setShowTrailer(true)}
                  className="btn-secondary"
                  style={{
                    position: 'absolute', inset: 0, margin: 'auto',
                    width: 'fit-content', height: 'fit-content',
                    backdropFilter: 'blur(8px)', padding: '0.65rem 1.15rem',
                  }}
                >
                  <Play size={18} fill="#fff" /> Bande-annonce
                </button>
              )}
            </>
          )}
        </div>

        {/* Body */}
        <div style={{ padding: '1.75rem' }}>
          <div style={{ display: 'flex', gap: '0.4rem', marginBottom: '0.65rem', flexWrap: 'wrap' }}>
            <span className="badge badge-cyan">{movie.format}</span>
            <span className="badge badge-gold">
              <Star size={11} fill="#fbbf24" color="#fbbf24" /> {movie.rating}
            </span>
            <span className="badge">{movie.ageRating}</span>
          </div>

          <h2 style={{ fontSize: '1.8rem', fontWeight: 800, marginBottom: '0.15rem' }}>{movie.title}</h2>
          <div style={{
            fontFamily: 'var(--font-arabic)', fontSize: '1.15rem',
            color: '#60a5fa', fontWeight: 700, marginBottom: '1.1rem',
          }}>
            {movie.arabicTitle}
          </div>

          {/* Meta Grid */}
          <div style={{
            display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))',
            gap: '1.25rem', marginBottom: '1.25rem',
            background: 'rgba(5, 10, 24, 0.5)', padding: '1.1rem',
            borderRadius: 'var(--radius-md)', border: '1px solid var(--border-subtle)',
          }}>
            <div>
              <div style={{ fontSize: '0.75rem', color: 'var(--text-dim)' }}>Genre & Durée</div>
              <div style={{ fontWeight: 600, fontSize: '0.9rem' }}>{movie.genre} ({movie.duration})</div>
            </div>
            <div>
              <div style={{ fontSize: '0.75rem', color: 'var(--text-dim)' }}>Réalisateur</div>
              <div style={{ fontWeight: 600, fontSize: '0.9rem' }}>{movie.director || 'N/A'}</div>
            </div>
            <div>
              <div style={{ fontSize: '0.75rem', color: 'var(--text-dim)' }}>Acteurs principaux</div>
              <div style={{ fontWeight: 600, fontSize: '0.9rem' }}>{movie.cast ? movie.cast.join(', ') : 'N/A'}</div>
            </div>
          </div>

          <p style={{ color: 'var(--text-muted)', fontSize: '0.92rem', lineHeight: 1.7, marginBottom: '1.75rem' }}>
            {movie.synopsis}
          </p>

          {/* Date & Showtime Selector */}
          <div style={{ borderTop: '1px solid var(--border-subtle)', paddingTop: '1.25rem', marginBottom: '1.75rem' }}>
            <h3 style={{ fontSize: '1rem', fontWeight: 700, marginBottom: '0.85rem', display: 'flex', alignItems: 'center', gap: '0.4rem' }}>
              <Calendar size={16} color="var(--accent-cyan)" /> Choisissez la Date et Séance
            </h3>

            <div style={{ display: 'flex', gap: '0.5rem', marginBottom: '1rem', flexWrap: 'wrap' }}>
              {movie.dates.map(d => (
                <button
                  key={d}
                  onClick={() => setSelectedDate(d)}
                  style={{
                    padding: '0.5rem 1.1rem', borderRadius: 'var(--radius-md)',
                    fontWeight: 600, fontSize: '0.85rem',
                    background: selectedDate === d ? 'var(--primary)' : 'rgba(255,255,255,0.05)',
                    color: selectedDate === d ? '#fff' : 'var(--text-muted)',
                    border: selectedDate === d ? 'none' : '1px solid var(--border-subtle)',
                    transition: 'all 200ms ease',
                  }}
                >
                  {d}
                </button>
              ))}
            </div>

            <div style={{ display: 'flex', gap: '0.5rem', flexWrap: 'wrap' }}>
              {movie.showtimes.map(t => (
                <button
                  key={t}
                  onClick={() => setSelectedTime(t)}
                  style={{
                    padding: '0.5rem 1.1rem', borderRadius: 'var(--radius-md)',
                    fontWeight: 700, fontSize: '0.92rem',
                    display: 'flex', alignItems: 'center', gap: '0.35rem',
                    background: selectedTime === t ? 'linear-gradient(135deg, #06b6d4 0%, #0284c7 100%)' : 'rgba(255,255,255,0.05)',
                    color: selectedTime === t ? '#fff' : 'var(--text-main)',
                    border: selectedTime === t ? 'none' : '1px solid var(--border-subtle)',
                    transition: 'all 200ms ease',
                  }}
                >
                  <Clock size={14} /> {t}
                </button>
              ))}
            </div>
          </div>

          {/* Footer Action */}
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '1rem' }}>
            <div>
              <span style={{ fontSize: '0.78rem', color: 'var(--text-dim)' }}>Tarif par billet</span>
              <div style={{ fontSize: '1.3rem', fontWeight: 800, color: 'var(--accent-cyan)' }}>
                {movie.price} DH <span style={{ fontSize: '0.75rem', color: 'var(--text-dim)', fontWeight: 400 }}>/ place</span>
              </div>
            </div>
            <button
              onClick={() => onProceedToSeats(movie, selectedDate, selectedTime)}
              className="btn-cyan"
              style={{ padding: '0.8rem 1.5rem', fontSize: '0.95rem' }}
            >
              <Ticket size={18} /> Choisir mes sièges
            </button>
          </div>
        </div>
      </motion.div>
    </div>
  );
}
