import React from 'react';
import { MapPin, Phone, Mail, ExternalLink, Instagram, Facebook } from 'lucide-react';

export default function Footer({ onOpenAdmin, settings = {} }) {
  const cinemaName = settings.cinemaName || 'Ciné Marina Saïdia';
  const arabicName = settings.arabicName || 'سينما مارينا السعيدية';
  const location = settings.location || 'Marina Saïdia 63600, Berkane, Maroc';
  const phone = settings.phone || '+212 5 36 60 00 00';
  const email = settings.email || 'contact@cinemarina-saidia.ma';

  return (
    <footer style={{
      background: 'rgba(5, 8, 20, 0.98)',
      borderTop: '1px solid var(--border-subtle)',
      paddingTop: '3rem',
      paddingBottom: '2rem',
      color: 'var(--text-muted)',
      marginTop: 'auto',
    }}>
      <div className="container">
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
          gap: '2.5rem',
          marginBottom: '2.5rem',
        }}>
          {/* Brand */}
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.65rem', marginBottom: '0.85rem' }}>
              <img src="/logo.svg" alt={cinemaName} style={{ height: '40px', width: 'auto' }} />
              <div>
                <div style={{ fontWeight: 800, fontSize: '1rem', color: '#fff' }}>{cinemaName}</div>
                <div style={{ fontFamily: 'var(--font-arabic)', fontSize: '0.72rem', color: '#60a5fa' }}>{arabicName}</div>
              </div>
            </div>
            <p style={{ fontSize: '0.82rem', lineHeight: 1.65, color: 'var(--text-dim)', marginBottom: '1rem' }}>
              Le premier complexe cinématographique moderne de la Marina de Saïdia. Billetterie directe en ligne et sur place.
            </p>

            {/* Social Links */}
            <div style={{ display: 'flex', gap: '0.5rem' }}>
              {[
                { icon: <Instagram size={16} />, label: 'Instagram', url: 'https://instagram.com/cinemarina_saidia' },
                { icon: <Facebook size={16} />, label: 'Facebook', url: 'https://facebook.com/CineMarinaSaidia' },
                { icon: <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.88-2.88 2.89 2.89 0 012.88-2.88c.28 0 .56.04.82.11v-3.5a6.37 6.37 0 00-.82-.05A6.34 6.34 0 003.15 15.2a6.34 6.34 0 006.34 6.34 6.34 6.34 0 006.34-6.34V8.87a8.16 8.16 0 004.76 1.52v-3.4a4.85 4.85 0 01-1-.3z"/></svg>, label: 'TikTok', url: 'https://tiktok.com/@cinemarina_saidia' },
              ].map(s => (
                <a
                  key={s.label}
                  href={s.url}
                  target="_blank"
                  rel="noopener noreferrer"
                  aria-label={s.label}
                  style={{
                    width: '34px', height: '34px', borderRadius: 'var(--radius-md)',
                    background: 'rgba(255,255,255,0.06)', border: '1px solid var(--border-subtle)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    color: 'var(--text-muted)', transition: 'all 200ms ease',
                  }}
                  onMouseEnter={(e) => { e.currentTarget.style.background = 'rgba(255,255,255,0.15)'; e.currentTarget.style.color = '#fff'; }}
                  onMouseLeave={(e) => { e.currentTarget.style.background = 'rgba(255,255,255,0.06)'; e.currentTarget.style.color = 'var(--text-muted)'; }}
                >
                  {s.icon}
                </a>
              ))}
            </div>
          </div>

          {/* Contact */}
          <div>
            <h4 style={{ color: '#fff', fontSize: '0.92rem', marginBottom: '0.85rem', fontWeight: 700 }}>Contact & Accès</h4>
            <ul style={{ listStyle: 'none', display: 'flex', flexDirection: 'column', gap: '0.6rem', fontSize: '0.82rem' }}>
              <li style={{ display: 'flex', alignItems: 'flex-start', gap: '0.45rem' }}>
                <MapPin size={15} color="var(--accent-cyan)" style={{ marginTop: '2px', flexShrink: 0 }} />
                <span>{location}</span>
              </li>
              <li style={{ display: 'flex', alignItems: 'center', gap: '0.45rem' }}>
                <Phone size={14} color="var(--accent-cyan)" style={{ flexShrink: 0 }} />
                <a href={`tel:${phone.replace(/\s+/g, '')}`} style={{ color: 'inherit', textDecoration: 'none' }}>{phone}</a>
              </li>
              <li style={{ display: 'flex', alignItems: 'center', gap: '0.45rem' }}>
                <Mail size={14} color="var(--accent-cyan)" style={{ flexShrink: 0 }} />
                <a href={`mailto:${email}`} style={{ color: 'inherit', textDecoration: 'none' }}>{email}</a>
              </li>
            </ul>

            {/* Google Maps */}
            <a
              href="https://maps.google.com/?q=Marina+Saidia+Maroc"
              target="_blank"
              rel="noopener noreferrer"
              style={{
                display: 'inline-flex', alignItems: 'center', gap: '0.35rem',
                marginTop: '0.85rem', fontSize: '0.78rem', fontWeight: 600,
                color: 'var(--accent-cyan)',
              }}
            >
              <ExternalLink size={13} /> Voir sur Google Maps
            </a>
          </div>

          {/* Hours & Payment */}
          <div>
            <h4 style={{ color: '#fff', fontSize: '0.92rem', marginBottom: '0.85rem', fontWeight: 700 }}>Horaires du Guichet</h4>
            <div style={{ fontSize: '0.82rem', lineHeight: 1.65, marginBottom: '1rem' }}>
              <div><strong style={{ color: 'var(--text-main)' }}>Lun — Dim :</strong> 10h30 — 23h30</div>
              <div style={{ fontSize: '0.75rem', color: 'var(--text-dim)' }}>Ouvert 7j/7 durant la saison</div>
            </div>
            <div style={{ fontSize: '0.75rem', color: 'var(--text-dim)', marginBottom: '0.45rem' }}>Paiement accepté :</div>
            <div style={{ display: 'flex', gap: '0.35rem', flexWrap: 'wrap' }}>
              <span className="badge">Espèces</span>
              <span className="badge badge-cyan">CMI</span>
              <span className="badge badge-gold">Visa / MC</span>
            </div>
          </div>
        </div>

        {/* Bottom */}
        <div style={{
          borderTop: '1px solid var(--border-subtle)',
          paddingTop: '1.5rem',
          display: 'flex', justifyContent: 'space-between', alignItems: 'center',
          flexWrap: 'wrap', gap: '0.75rem', fontSize: '0.75rem',
        }}>
          <div style={{ color: 'var(--text-dim)' }}>
            © {new Date().getFullYear()} <strong>{cinemaName}</strong> — Tous droits réservés • Billetterie Officielle
          </div>
          <div style={{ color: 'var(--text-dim)', fontSize: '0.72rem' }}>
            Station Balnéaire Saïdia Resorts, Maroc 🇲🇦
          </div>
        </div>
      </div>
    </footer>
  );
}
