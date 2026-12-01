import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { X, ChevronRight } from 'lucide-react';
import { apiService } from '../services/apiService';

export default function SeatPicker({ movie, date, showtime, onClose, onProceedToCheckout }) {
  const [occupiedSeats, setOccupiedSeats] = useState(new Set(['A3', 'A4', 'C2', 'D5', 'E7']));

  useEffect(() => {
    let active = true;
    apiService.getOccupiedSeats(movie.title, date, showtime).then(seats => {
      if (active && Array.isArray(seats) && seats.length > 0) {
        setOccupiedSeats(new Set([...seats]));
      }
    });
    return () => { active = false; };
  }, [movie.title, date, showtime]);

  const [selectedSeats, setSelectedSeats] = useState([]);

  // Close on Escape
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  const rows = ["A", "B", "C", "D", "E", "F"];
  const seatsPerRow = 8;

  const toggleSeat = (seatId) => {
    if (occupiedSeats.has(seatId)) return;
    if (selectedSeats.includes(seatId)) {
      setSelectedSeats(selectedSeats.filter(s => s !== seatId));
    } else {
      if (selectedSeats.length >= 8) return;
      setSelectedSeats([...selectedSeats, seatId]);
    }
  };

  const totalPrice = selectedSeats.length * movie.price;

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
          maxWidth: '800px', width: '100%', maxHeight: '92vh',
          overflowY: 'auto', position: 'relative', padding: '2rem',
        }}
      >
        {/* Header */}
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '1.25rem' }}>
          <div>
            <h2 style={{ fontSize: '1.45rem', fontWeight: 900 }}>Sélection des Sièges</h2>
            <div style={{ color: 'var(--text-muted)', fontSize: '0.85rem' }}>
              {movie.title} — <span style={{ color: 'var(--accent-cyan)', fontWeight: 700 }}>{date} à {showtime}</span>
            </div>
          </div>
          <motion.button
            whileHover={{ scale: 1.1, rotate: 90 }}
            whileTap={{ scale: 0.9 }}
            onClick={onClose}
            aria-label="Fermer"
            style={{
              background: 'rgba(255,255,255,0.05)', border: '1px solid var(--border-subtle)',
              borderRadius: '50%', width: '36px', height: '36px',
              display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)',
            }}
          >
            <X size={16} />
          </motion.button>
        </div>

        {/* Screen */}
        <div style={{ margin: '1.5rem 0 2.5rem' }}>
          <div className="cinema-screen-bar" />
        </div>

        {/* Seat Grid */}
        <div style={{
          display: 'flex', flexDirection: 'column', gap: '0.7rem',
          alignItems: 'center', marginBottom: '2rem',
          overflowX: 'auto', padding: '0.5rem 0',
        }}>
          {rows.map(row => (
            <div key={row} style={{ display: 'flex', alignItems: 'center', gap: '0.55rem' }}>
              <span style={{ width: '20px', fontSize: '0.8rem', fontWeight: 700, color: 'var(--text-dim)', textAlign: 'center' }}>
                {row}
              </span>
              <div style={{ display: 'flex', gap: '0.5rem' }}>
                {Array.from({ length: seatsPerRow }, (_, i) => {
                  const seatNum = i + 1;
                  const seatId = `${row}${seatNum}`;
                  const isOccupied = occupiedSeats.has(seatId);
                  const isSelected = selectedSeats.includes(seatId);
                  const isVIP = row === 'C' || row === 'D';

                  let bg = 'rgba(255,255,255,0.07)';
                  let border = '1px solid var(--border-subtle)';
                  let color = 'var(--text-main)';
                  let cursor = 'pointer';
                  let shadow = 'none';

                  if (isOccupied) {
                    bg = 'rgba(255,255,255,0.02)';
                    border = '1px solid rgba(255,255,255,0.04)';
                    color = '#334155';
                    cursor = 'not-allowed';
                  } else if (isSelected) {
                    bg = 'linear-gradient(135deg, #06b6d4, #0284c7)';
                    border = '1px solid #38bdf8';
                    color = '#fff';
                    shadow = '0 0 14px rgba(6, 182, 212, 0.5)';
                  } else if (isVIP) {
                    border = '1px solid rgba(250, 204, 21, 0.4)';
                  }

                  return (
                    <motion.button
                      key={seatId}
                      disabled={isOccupied}
                      whileHover={!isOccupied ? { scale: 1.15 } : {}}
                      whileTap={!isOccupied ? { scale: 0.92 } : {}}
                      onClick={() => toggleSeat(seatId)}
                      title={isOccupied ? `${seatId} — Occupé` : `${seatId} — ${movie.price} DH${isVIP ? ' (VIP)' : ''}`}
                      style={{
                        width: '38px', height: '38px',
                        borderRadius: 'var(--radius-sm)',
                        background: bg, border, color, cursor,
                        fontWeight: 800, fontSize: '0.78rem',
                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                        boxShadow: shadow, transition: 'box-shadow 200ms ease',
                      }}
                    >
                      {seatNum}
                    </motion.button>
                  );
                })}
              </div>
              <span style={{ width: '20px', fontSize: '0.8rem', fontWeight: 700, color: 'var(--text-dim)', textAlign: 'center' }}>
                {row}
              </span>
            </div>
          ))}
        </div>

        {/* Legend */}
        <div style={{
          display: 'flex', justifyContent: 'center', gap: '1.5rem',
          marginBottom: '1.75rem', padding: '0.75rem',
          background: 'rgba(5, 8, 22, 0.5)', borderRadius: 'var(--radius-md)',
          border: '1px solid var(--border-subtle)', flexWrap: 'wrap',
        }}>
          {[
            { label: 'Disponible', bg: 'rgba(255,255,255,0.07)', bd: 'var(--border-subtle)' },
            { label: 'Sélectionné', bg: '#06b6d4', bd: '#38bdf8' },
            { label: 'Occupé', bg: 'rgba(255,255,255,0.02)', bd: 'rgba(255,255,255,0.04)' },
            { label: 'VIP (C–D)', bg: 'rgba(250,204,21,0.12)', bd: 'rgba(250,204,21,0.4)', color: '#fbbf24' },
          ].map(l => (
            <div key={l.label} style={{ display: 'flex', alignItems: 'center', gap: '0.4rem', fontSize: '0.78rem', color: l.color || 'var(--text-muted)' }}>
              <div style={{ width: '14px', height: '14px', borderRadius: '3px', background: l.bg, border: `1px solid ${l.bd}` }} />
              {l.label}
            </div>
          ))}
        </div>

        {/* Action */}
        <div style={{
          display: 'flex', justifyContent: 'space-between', alignItems: 'center',
          borderTop: '1px solid var(--border-subtle)', paddingTop: '1.1rem',
          flexWrap: 'wrap', gap: '1rem',
        }}>
          <div>
            <div style={{ fontSize: '0.8rem', color: 'var(--text-dim)' }}>
              {selectedSeats.length > 0
                ? <>Sièges : <strong style={{ color: '#fff' }}>{selectedSeats.join(', ')}</strong></>
                : 'Sélectionnez vos sièges'}
            </div>
            <div style={{ fontSize: '1.4rem', fontWeight: 900, color: 'var(--accent-cyan)' }}>
              {totalPrice} DH
            </div>
          </div>

          <motion.button
            disabled={selectedSeats.length === 0}
            whileHover={selectedSeats.length > 0 ? { scale: 1.03 } : {}}
            whileTap={selectedSeats.length > 0 ? { scale: 0.97 } : {}}
            onClick={() => onProceedToCheckout(selectedSeats, totalPrice)}
            className="btn-gold"
            style={{
              padding: '0.8rem 1.6rem', fontSize: '0.95rem',
              opacity: selectedSeats.length === 0 ? 0.45 : 1,
              cursor: selectedSeats.length === 0 ? 'not-allowed' : 'pointer',
            }}
          >
            Continuer <ChevronRight size={16} />
          </motion.button>
        </div>
      </motion.div>
    </div>
  );
}
