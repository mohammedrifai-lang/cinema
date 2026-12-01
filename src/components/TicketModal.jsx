import React, { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import { QRCodeSVG } from 'qrcode.react';
import confetti from 'canvas-confetti';
import { X, Printer, CheckCircle2, Ticket, Calendar, User, MessageSquare, Mail } from 'lucide-react';

export default function TicketModal({ booking, onClose }) {
  if (!booking) return null;
  const [sentEmailMsg, setSentEmailMsg] = useState(false);

  useEffect(() => {
    confetti({ particleCount: 80, spread: 70, origin: { y: 0.6 } });
  }, []);

  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  const handlePrint = () => window.print();

  const handleSendWhatsApp = () => {
    const text = encodeURIComponent(
      `🍿 *BILLET CONFIRMÉ - CINÉ MARINA SAÏDIA* 🎬\n\n` +
      `Bonjour *${booking.clientName}*,\n` +
      `Votre paiement pour *${booking.movieTitle}* a bien été validé !\n\n` +
      `🎟️ *Réf :* ${booking.id}\n` +
      `📅 *Séance :* ${booking.date} à ${booking.showtime}\n` +
      `💺 *Sièges :* ${booking.seats.join(', ')}\n` +
      `💳 *Montant :* ${booking.totalAmount} DH\n` +
      `📍 *Lieu :* Grande Salle, Ciné Marina Saïdia\n\n` +
      `Présentez votre QR Code à l'entrée. Bon film ! ⭐`
    );
    window.open(`https://wa.me/?text=${text}`, '_blank');
  };

  const handleSendEmail = () => {
    setSentEmailMsg(true);
    setTimeout(() => setSentEmailMsg(false), 4000);
  };

  return (
    <div className="modal-overlay" onClick={onClose}>
      <motion.div
        initial={{ opacity: 0, scale: 0.88, y: 30 }}
        animate={{ opacity: 1, scale: 1, y: 0 }}
        transition={{ type: 'spring', damping: 22, stiffness: 260 }}
        className="glass-card"
        onClick={(e) => e.stopPropagation()}
        style={{
          maxWidth: '620px', width: '100%', maxHeight: '92vh',
          overflowY: 'auto', position: 'relative', padding: '1.75rem',
        }}
      >
        {/* Close */}
        <button onClick={onClose} aria-label="Fermer"
          style={{
            position: 'absolute', top: '1rem', right: '1rem',
            background: 'rgba(255,255,255,0.05)', border: '1px solid var(--border-subtle)',
            borderRadius: '50%', width: '34px', height: '34px',
            display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)',
          }}
        >
          <X size={16} />
        </button>

        {/* Success Header */}
        <div style={{ textAlign: 'center', marginBottom: '1.5rem' }}>
          <motion.div
            initial={{ scale: 0 }}
            animate={{ scale: 1 }}
            transition={{ type: 'spring', damping: 10, stiffness: 200, delay: 0.2 }}
            style={{
              width: '52px', height: '52px', borderRadius: '50%',
              background: 'rgba(16, 185, 129, 0.15)', border: '1px solid rgba(16, 185, 129, 0.3)',
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              margin: '0 auto 0.65rem', color: 'var(--emerald)',
            }}
          >
            <CheckCircle2 size={28} />
          </motion.div>
          <h2 style={{ fontSize: '1.45rem', fontWeight: 800 }}>Réservation Confirmée !</h2>
          <p style={{ color: 'var(--text-muted)', fontSize: '0.85rem' }}>
            Votre billet électronique pour Ciné Marina Saïdia
          </p>
        </div>

        {/* Ticket Card */}
        <div id="printable-ticket" style={{
          background: 'linear-gradient(135deg, #0c1629 0%, #162044 100%)',
          border: '1px solid rgba(59, 130, 246, 0.25)',
          borderRadius: 'var(--radius-lg)', padding: '1.5rem',
          boxShadow: 'var(--shadow-md)', marginBottom: '1.25rem',
        }}>
          {/* Ticket Header */}
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '1rem', borderBottom: '1px solid var(--border-subtle)', paddingBottom: '0.85rem' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.55rem' }}>
              <img src="/logo.svg" alt="Ciné Marina" style={{ height: '36px', width: 'auto' }} />
              <div>
                <div style={{ fontWeight: 800, fontSize: '0.95rem', color: '#fff' }}>Ciné Marina Saïdia</div>
                <div style={{ fontSize: '0.7rem', color: '#60a5fa' }}>Réf: {booking.id}</div>
              </div>
            </div>
            <span className={booking.paymentStatus === 'Payé' ? 'badge badge-emerald' : 'badge badge-gold'}>
              {booking.paymentStatus === 'Payé' ? '✓ PAYÉ' : 'À PAYER'}
            </span>
          </div>

          {/* Details */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr auto', gap: '1rem', alignItems: 'center' }}>
            <div>
              <div style={{ fontSize: '0.73rem', color: 'var(--text-dim)', marginBottom: '0.15rem' }}>Film</div>
              <h3 style={{ fontSize: '1.15rem', fontWeight: 800, marginBottom: '0.7rem' }}>{booking.movieTitle}</h3>

              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '0.6rem', marginBottom: '0.75rem' }}>
                <div>
                  <div style={{ fontSize: '0.68rem', color: 'var(--text-dim)', display: 'flex', alignItems: 'center', gap: '0.2rem' }}>
                    <Calendar size={10} /> Date & Heure
                  </div>
                  <div style={{ fontWeight: 700, fontSize: '0.82rem', color: 'var(--accent-cyan)' }}>
                    {booking.date} • {booking.showtime}
                  </div>
                </div>
                <div>
                  <div style={{ fontSize: '0.68rem', color: 'var(--text-dim)', display: 'flex', alignItems: 'center', gap: '0.2rem' }}>
                    <Ticket size={10} /> Sièges ({booking.seats.length})
                  </div>
                  <div style={{ fontWeight: 800, fontSize: '0.88rem' }}>{booking.seats.join(', ')}</div>
                </div>
              </div>

              <div style={{ borderTop: '1px solid var(--border-subtle)', paddingTop: '0.6rem' }}>
                <div style={{ fontSize: '0.68rem', color: 'var(--text-dim)', display: 'flex', alignItems: 'center', gap: '0.2rem' }}>
                  <User size={10} /> Titulaire
                </div>
                <div style={{ fontWeight: 600, fontSize: '0.82rem' }}>{booking.clientName} ({booking.clientPhone})</div>
              </div>
            </div>

            {/* QR Code */}
            <div style={{
              background: '#fff', padding: '0.7rem', borderRadius: 'var(--radius-md)',
              display: 'flex', flexDirection: 'column', alignItems: 'center',
              boxShadow: '0 4px 12px rgba(0,0,0,0.3)',
            }}>
              <QRCodeSVG value={`CINEMARINA-${booking.id}-${booking.seats.join('-')}`} size={100} />
              <div style={{ fontSize: '0.58rem', color: '#0f172a', fontWeight: 800, marginTop: '0.35rem', letterSpacing: '0.06em' }}>
                SCAN GUICHET
              </div>
            </div>
          </div>

          {/* Total */}
          <div style={{
            marginTop: '1rem', paddingTop: '0.7rem',
            borderTop: '1px dashed var(--border-subtle)',
            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
            fontSize: '0.75rem', color: 'var(--text-dim)',
          }}>
            <span>Marina de Saïdia, Maroc</span>
            <strong style={{ color: 'var(--accent-cyan)', fontSize: '1.05rem' }}>Total: {booking.totalAmount} DH</strong>
          </div>
        </div>

        {/* Email toast */}
        {sentEmailMsg && (
          <motion.div
            initial={{ opacity: 0, y: -8 }}
            animate={{ opacity: 1, y: 0 }}
            style={{
              background: 'rgba(16, 185, 129, 0.15)', border: '1px solid rgba(16, 185, 129, 0.35)',
              color: '#34d399', borderRadius: 'var(--radius-md)', padding: '0.55rem 0.85rem',
              fontSize: '0.8rem', fontWeight: 600, textAlign: 'center', marginBottom: '0.85rem',
              display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '0.4rem',
            }}
          >
            <CheckCircle2 size={14} /> Billet envoyé à {booking.clientEmail}
          </motion.div>
        )}

        {/* Actions */}
        <div style={{ display: 'flex', gap: '0.55rem', justifyContent: 'center', flexWrap: 'wrap' }}>
          <button onClick={handleSendWhatsApp}
            style={{
              background: 'linear-gradient(135deg, #25d366, #128c7e)', color: '#fff',
              padding: '0.65rem 1.1rem', borderRadius: 'var(--radius-md)',
              fontWeight: 700, fontSize: '0.85rem', display: 'inline-flex',
              alignItems: 'center', gap: '0.4rem', border: 'none',
            }}
          >
            <MessageSquare size={16} /> WhatsApp
          </button>
          <button onClick={handleSendEmail} className="btn-secondary" style={{ padding: '0.65rem 1.1rem', fontSize: '0.85rem' }}>
            <Mail size={16} color="#60a5fa" /> Email
          </button>
          <button onClick={handlePrint} className="btn-secondary" style={{ padding: '0.65rem 1.1rem', fontSize: '0.85rem' }}>
            <Printer size={16} /> Imprimer
          </button>
          <button onClick={onClose} className="btn-cyan" style={{ padding: '0.65rem 1.1rem', fontSize: '0.85rem' }}>
            Terminer
          </button>
        </div>
      </motion.div>
    </div>
  );
}
