import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { X, ShieldCheck, Lock, ArrowLeft, Tag, Loader2, ExternalLink } from 'lucide-react';
import { apiService } from '../services/apiService';

export default function CheckoutModal({ movie, date, showtime, selectedSeats, totalPrice: initialSeatPrice, onClose, onBackToSeats, onCompleteBooking }) {
  const [formData, setFormData] = useState({
    fullName: '', phone: '', email: '',
    cardNumber: '', cardExpiry: '', cardCvc: '',
  });

  const [selectedSnacks, setSelectedSnacks] = useState({ popcorn: 0, packDuo: 0, nachos: 0 });
  const [promoCode, setPromoCode] = useState('');
  const [discountPercent, setDiscountPercent] = useState(0);
  const [promoMsg, setPromoMsg] = useState(null);
  const [errors, setErrors] = useState({});
  const [isProcessing, setIsProcessing] = useState(false);

  const snackPrices = { popcorn: 25, packDuo: 45, nachos: 35 };
  const snacksTotal = (selectedSnacks.popcorn * snackPrices.popcorn) +
                      (selectedSnacks.packDuo * snackPrices.packDuo) +
                      (selectedSnacks.nachos * snackPrices.nachos);
  const subTotal = initialSeatPrice + snacksTotal;
  const discountAmount = Math.round((subTotal * discountPercent) / 100);
  const finalTotalPrice = subTotal - discountAmount;

  // Escape key
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  // Format card number as groups of 4
  const formatCardNumber = (val) => {
    const digits = val.replace(/\D/g, '').slice(0, 16);
    return digits.replace(/(.{4})/g, '$1 ').trim();
  };

  const formatExpiry = (val) => {
    const digits = val.replace(/\D/g, '').slice(0, 4);
    if (digits.length >= 3) return digits.slice(0, 2) + '/' + digits.slice(2);
    return digits;
  };

  const handleApplyPromo = () => {
    const code = promoCode.trim().toUpperCase();
    if (code === 'MARINA20' || code === 'SAIDIA20') {
      setDiscountPercent(20);
      setPromoMsg({ type: 'success', text: 'Code promo appliqué : -20% !' });
    } else {
      setDiscountPercent(0);
      setPromoMsg({ type: 'error', text: 'Code invalide. Essayez MARINA20' });
    }
  };

  const handleInputChange = (e) => {
    let { name, value } = e.target;
    if (name === 'cardNumber') value = formatCardNumber(value);
    if (name === 'cardExpiry') value = formatExpiry(value);
    if (name === 'cardCvc') value = value.replace(/\D/g, '').slice(0, 4);
    setFormData({ ...formData, [name]: value });
    if (errors[name]) setErrors({ ...errors, [name]: null });
  };

  const validate = () => {
    const err = {};
    if (!formData.fullName.trim()) err.fullName = "Nom complet obligatoire.";
    if (!/^(\+?212|0)[5-7]\d{8}$/.test(formData.phone.replace(/\s/g, '')))
      err.phone = "Numéro marocain invalide (ex: 06 12 34 56 78).";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email))
      err.email = "Email valide requis pour recevoir le billet.";
    return err;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const newErrors = validate();
    if (Object.keys(newErrors).length > 0) { setErrors(newErrors); return; }

    setIsProcessing(true);
    const bookingPayload = {
      movieTitle: movie.title,
      date, showtime,
      clientName: formData.fullName,
      clientPhone: formData.phone,
      clientEmail: formData.email,
      seats: selectedSeats,
      totalAmount: finalTotalPrice,
      snacks: selectedSnacks,
      discountApplied: discountPercent > 0 ? `${discountPercent}%` : null,
    };

    const res = await apiService.initiateCmiPayment(bookingPayload);
    if (!res.redirected) {
      setIsProcessing(false);
      alert(res.error || "Passerelle CMI non joignable. Assurez-vous que le backend Symfony est en cours d'exécution sur le port 8000.");
    }
  };

  const SnackItem = ({ emoji, label, desc, price, snackKey }) => (
    <div style={{
      background: 'rgba(5, 10, 24, 0.5)', border: '1px solid var(--border-subtle)',
      borderRadius: 'var(--radius-md)', padding: '0.85rem',
      display: 'flex', justifyContent: 'space-between', alignItems: 'center',
    }}>
      <div>
        <div style={{ fontWeight: 700, fontSize: '0.88rem' }}>{emoji} {label}</div>
        <div style={{ fontSize: '0.73rem', color: 'var(--text-dim)' }}>{desc} ({price} DH)</div>
      </div>
      <div style={{ display: 'flex', alignItems: 'center', gap: '0.4rem' }}>
        <button type="button"
          onClick={() => setSelectedSnacks({ ...selectedSnacks, [snackKey]: Math.max(0, selectedSnacks[snackKey] - 1) })}
          style={{ background: 'rgba(255,255,255,0.08)', width: '26px', height: '26px', borderRadius: '4px', color: '#fff', fontWeight: 700, fontSize: '0.9rem' }}
        >−</button>
        <span style={{ fontWeight: 700, fontSize: '0.88rem', width: '20px', textAlign: 'center' }}>{selectedSnacks[snackKey]}</span>
        <button type="button"
          onClick={() => setSelectedSnacks({ ...selectedSnacks, [snackKey]: selectedSnacks[snackKey] + 1 })}
          style={{ background: 'var(--primary)', width: '26px', height: '26px', borderRadius: '4px', color: '#fff', fontWeight: 700, fontSize: '0.9rem' }}
        >+</button>
      </div>
    </div>
  );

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
          maxWidth: '760px', width: '100%', maxHeight: '92vh',
          overflowY: 'auto', position: 'relative', padding: '2rem',
        }}
      >
        {/* Top */}
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '1.25rem' }}>
          <button onClick={onBackToSeats}
            style={{ display: 'flex', alignItems: 'center', gap: '0.35rem', color: 'var(--text-muted)', fontSize: '0.85rem', fontWeight: 600 }}
          >
            <ArrowLeft size={15} /> Retour
          </button>
          <button onClick={onClose} aria-label="Fermer"
            style={{
              background: 'rgba(255,255,255,0.05)', border: '1px solid var(--border-subtle)',
              borderRadius: '50%', width: '34px', height: '34px',
              display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)',
            }}
          >
            <X size={16} />
          </button>
        </div>

        {/* Order Summary */}
        <div style={{
          background: 'rgba(5, 10, 24, 0.55)', borderRadius: 'var(--radius-md)',
          padding: '1.1rem', border: '1px solid var(--border-subtle)',
          marginBottom: '1.75rem', display: 'flex', justifyContent: 'space-between',
          alignItems: 'center', flexWrap: 'wrap', gap: '0.75rem',
        }}>
          <div>
            <span style={{ fontSize: '0.73rem', color: 'var(--text-dim)' }}>Film & Séance</span>
            <div style={{ fontSize: '1.05rem', fontWeight: 800, color: '#fff' }}>{movie.title}</div>
            <div style={{ fontSize: '0.8rem', color: '#60a5fa' }}>{date} à {showtime} — {selectedSeats.join(', ')}</div>
          </div>
          <div style={{ textAlign: 'right' }}>
            <span style={{ fontSize: '0.73rem', color: 'var(--text-dim)' }}>Total</span>
            <div style={{ fontSize: '1.4rem', fontWeight: 900, color: 'var(--accent-cyan)' }}>
              {finalTotalPrice} DH
              {discountPercent > 0 && <span style={{ fontSize: '0.73rem', color: '#fbbf24', display: 'block' }}>(-{discountPercent}%)</span>}
            </div>
          </div>
        </div>

        <form onSubmit={handleSubmit}>
          {/* 1. Customer Info */}
          <h3 style={{ fontSize: '1rem', fontWeight: 700, marginBottom: '0.85rem' }}>
            1. Vos Informations <span style={{ fontSize: '0.75rem', color: 'var(--text-dim)', fontWeight: 400 }}>(Sans inscription)</span>
          </h3>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '0.85rem', marginBottom: '1.5rem' }}>
            {[
              { name: 'fullName', label: 'Nom & Prénom *', placeholder: 'Ex: Youssef Benali', type: 'text' },
              { name: 'phone', label: 'Téléphone *', placeholder: '06 61 23 45 67', type: 'tel' },
              { name: 'email', label: 'Email (pour le billet QR) *', placeholder: 'client@gmail.com', type: 'email', span: true },
            ].map(f => (
              <div key={f.name} className="form-group" style={{ margin: 0, gridColumn: f.span ? '1 / -1' : undefined }}>
                <label>{f.label}</label>
                <input type={f.type} name={f.name} placeholder={f.placeholder}
                  value={formData[f.name]} onChange={handleInputChange} className="form-input" />
                {errors[f.name] && <span style={{ color: 'var(--rose)', fontSize: '0.73rem' }}>{errors[f.name]}</span>}
              </div>
            ))}
          </div>

          {/* 2. Snack Bar */}
          <h3 style={{ fontSize: '1rem', fontWeight: 700, marginBottom: '0.85rem', color: '#fbbf24', display: 'flex', alignItems: 'center', gap: '0.4rem' }}>
            🍿 Snack Bar <span style={{ fontSize: '0.75rem', color: 'var(--text-dim)', fontWeight: 400 }}>(Optionnel)</span>
          </h3>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '0.75rem', marginBottom: '1.5rem' }}>
            <SnackItem emoji="🍿" label="Grand Pop-corn" desc="Sucré ou Salé" price={25} snackKey="popcorn" />
            <SnackItem emoji="🥤" label="Pack Duo Cinema" desc="Popcorn + 2 Sodas" price={45} snackKey="packDuo" />
            <SnackItem emoji="🧀" label="Nachos Cheese" desc="Sauce Fromage" price={35} snackKey="nachos" />
          </div>

          {/* 3. Promo */}
          <div style={{
            background: 'rgba(5, 10, 24, 0.45)', border: '1px solid var(--border-subtle)',
            borderRadius: 'var(--radius-md)', padding: '0.85rem',
            marginBottom: '1.5rem', display: 'flex', alignItems: 'center',
            gap: '0.6rem', flexWrap: 'wrap',
          }}>
            <Tag size={16} color="#fbbf24" />
            <input type="text" placeholder="Code Promo (ex: MARINA20)"
              value={promoCode} onChange={(e) => setPromoCode(e.target.value)}
              style={{ background: 'transparent', border: 'none', color: '#fff', outline: 'none', fontSize: '0.85rem', flex: 1, minWidth: '150px', fontFamily: 'inherit' }}
            />
            <button type="button" onClick={handleApplyPromo} className="btn-secondary"
              style={{ padding: '0.38rem 0.85rem', fontSize: '0.78rem' }}
            >
              Appliquer
            </button>
            {promoMsg && (
              <div style={{ width: '100%', fontSize: '0.75rem', color: promoMsg.type === 'success' ? '#34d399' : 'var(--rose)', marginTop: '0.15rem' }}>
                {promoMsg.text}
              </div>
            )}
          </div>

          {/* 4. Payment CMI */}
          <h3 style={{ fontSize: '1rem', fontWeight: 700, marginBottom: '0.85rem', display: 'flex', alignItems: 'center', gap: '0.4rem', color: '#fbbf24' }}>
            <Lock size={15} /> Paiement Sécurisé CMI (Maroc) 🇲🇦
          </h3>
          <div style={{
            background: 'rgba(250, 204, 21, 0.05)', borderRadius: 'var(--radius-md)',
            padding: '1.15rem', border: '1px solid rgba(250, 204, 21, 0.3)', marginBottom: '1.75rem',
          }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '0.75rem', flexWrap: 'wrap', gap: '0.4rem' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '0.4rem', fontSize: '0.85rem', color: '#fbbf24', fontWeight: 700 }}>
                <ShieldCheck size={16} /> Authentification 3D-Secure
              </div>
              <div style={{ display: 'flex', gap: '0.35rem' }}>
                <span className="badge badge-gold" style={{ fontSize: '0.72rem' }}>CMI</span>
                <span className="badge badge-cyan" style={{ fontSize: '0.72rem' }}>Visa</span>
                <span className="badge" style={{ fontSize: '0.72rem', background: '#334155' }}>Mastercard</span>
              </div>
            </div>

            <p style={{ color: 'var(--text-muted)', fontSize: '0.8rem', lineHeight: 1.5, margin: 0 }}>
              Vous allez être redirigé en toute sécurité vers la passerelle de paiement du <strong>Centre Monétique Interbancaire (CMI)</strong> pour régler votre commande par carte bancaire.
            </p>
          </div>

          {/* Bouton de Paiement CMI Unique */}
          <button type="submit" disabled={isProcessing}
            className="btn-cyan"
            style={{
              width: '100%', justifyContent: 'center', padding: '0.95rem', fontSize: '1rem',
              fontWeight: 800, background: '#fbbf24', color: '#050a18', border: 'none',
              opacity: isProcessing ? 0.7 : 1, cursor: isProcessing ? 'wait' : 'pointer',
              boxShadow: '0 4px 20px rgba(250, 204, 21, 0.35)',
              display: 'flex', alignItems: 'center', gap: '0.5rem',
            }}
          >
            {isProcessing ? (
              <><Loader2 size={18} style={{ animation: 'spin 0.8s linear infinite' }} /> Redirection vers la banque...</>
            ) : (
              <><Lock size={18} /> Payer {finalTotalPrice} DH via CMI (3D-Secure 🇲🇦)</>
            )}
          </button>
        </form>
      </motion.div>
    </div>
  );
}
