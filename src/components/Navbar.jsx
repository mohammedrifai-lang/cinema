import React, { useState, useEffect, useRef } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { Film, Search, Menu, X, Ticket } from 'lucide-react';

export default function Navbar({ activeTab, setActiveTab, searchQuery, setSearchQuery, totalBookingsCount = 0 }) {
  const [scrolled, setScrolled] = useState(false);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [searchFocused, setSearchFocused] = useState(false);
  const searchRef = useRef(null);

  // Scroll-aware header
  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24);
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  // Close mobile menu on escape
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') setMobileMenuOpen(false); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  return (
    <>
      <motion.header
        initial={{ y: -20, opacity: 0 }}
        animate={{ y: 0, opacity: 1 }}
        transition={{ duration: 0.5, ease: [0.16, 1, 0.3, 1] }}
        style={{
          position: 'sticky',
          top: 0,
          zIndex: 90,
          background: scrolled ? 'rgba(5, 10, 24, 0.97)' : 'rgba(6, 12, 29, 0.88)',
          backdropFilter: 'blur(20px)',
          WebkitBackdropFilter: 'blur(20px)',
          borderBottom: `1px solid ${scrolled ? 'rgba(255,255,255,0.1)' : 'transparent'}`,
          boxShadow: scrolled ? '0 4px 30px rgba(0, 0, 0, 0.4)' : 'none',
          transition: 'background 300ms, border-color 300ms, box-shadow 300ms',
        }}
      >
        <div className="container" style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          height: '72px',
          gap: '1rem'
        }}>
          {/* Brand Logo */}
          <div
            onClick={() => { setActiveTab('catalog'); setMobileMenuOpen(false); }}
            style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', cursor: 'pointer', flexShrink: 0 }}
          >
            <img
              src="/logo.svg"
              alt="Ciné Marina Saïdia"
              style={{
                height: '42px',
                width: 'auto',
                filter: scrolled ? 'none' : 'drop-shadow(0 0 8px rgba(59, 130, 246, 0.25))',
                transition: 'filter 300ms',
              }}
            />
            <div style={{ display: 'flex', flexDirection: 'column' }}>
              <span style={{
                fontFamily: 'var(--font-heading)',
                fontSize: '1.2rem',
                fontWeight: 900,
                letterSpacing: '-0.02em',
                color: '#ffffff',
                lineHeight: 1.1,
              }}>
                Ciné Marina <span style={{ color: 'var(--accent-cyan)' }}>Saïdia</span>
              </span>
              <span style={{
                fontFamily: 'var(--font-arabic)',
                fontSize: '0.7rem',
                fontWeight: 700,
                color: '#60a5fa',
                lineHeight: 1,
              }}>
                سينما مارينا السعيدية
              </span>
            </div>
          </div>

          {/* Desktop Search */}
          <div style={{
            flex: 1,
            maxWidth: '400px',
            position: 'relative',
            display: 'flex',
          }}
            className="desktop-search"
          >
            <div style={{
              display: 'flex',
              alignItems: 'center',
              width: '100%',
              background: searchFocused ? 'rgba(13, 22, 50, 0.95)' : 'rgba(13, 22, 50, 0.65)',
              border: `1px solid ${searchFocused ? 'var(--accent-cyan)' : 'var(--border-subtle)'}`,
              borderRadius: 'var(--radius-full)',
              padding: '0.45rem 1rem',
              gap: '0.5rem',
              transition: 'all 200ms ease',
              boxShadow: searchFocused ? '0 0 0 3px rgba(56, 189, 248, 0.1)' : 'none',
            }}>
              <Search size={16} color={searchFocused ? 'var(--accent-cyan)' : 'var(--text-dim)'} style={{ flexShrink: 0 }} />
              <input
                ref={searchRef}
                type="text"
                placeholder="Rechercher un film, genre..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                onFocus={() => setSearchFocused(true)}
                onBlur={() => setSearchFocused(false)}
                style={{
                  background: 'transparent',
                  border: 'none',
                  color: '#ffffff',
                  fontSize: '0.85rem',
                  outline: 'none',
                  width: '100%',
                  fontFamily: 'inherit',
                }}
              />
              {searchQuery && (
                <button
                  onClick={() => { setSearchQuery(''); searchRef.current?.focus(); }}
                  style={{ color: 'var(--text-dim)', flexShrink: 0, padding: '2px' }}
                  aria-label="Effacer la recherche"
                >
                  <X size={14} />
                </button>
              )}
            </div>
          </div>

          {/* Desktop Actions */}
          <div style={{ display: 'flex', alignItems: 'center', gap: '0.6rem', flexShrink: 0 }}
            className="desktop-nav"
          >
            <button
              onClick={() => setActiveTab('catalog')}
              className={activeTab === 'catalog' ? 'btn-primary' : 'btn-secondary'}
              style={{ padding: '0.55rem 1.1rem', fontSize: '0.85rem', position: 'relative' }}
            >
              <Film size={17} />
              <span>Films & Horaires</span>
              {totalBookingsCount > 0 && (
                <span style={{
                  position: 'absolute',
                  top: '-6px',
                  right: '-6px',
                  background: 'var(--rose)',
                  color: '#fff',
                  fontSize: '0.65rem',
                  fontWeight: 800,
                  width: '18px',
                  height: '18px',
                  borderRadius: '50%',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                }}>
                  {totalBookingsCount > 9 ? '9+' : totalBookingsCount}
                </span>
              )}
            </button>
          </div>

          {/* Mobile Hamburger */}
          <button
            className="mobile-menu-btn"
            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            aria-label="Menu"
            style={{
              display: 'none',
              width: '40px',
              height: '40px',
              borderRadius: 'var(--radius-md)',
              background: 'rgba(255,255,255,0.06)',
              border: '1px solid var(--border-subtle)',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#fff',
            }}
          >
            {mobileMenuOpen ? <X size={20} /> : <Menu size={20} />}
          </button>
        </div>
      </motion.header>

      {/* Mobile Slide-down Panel */}
      <AnimatePresence>
        {mobileMenuOpen && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: 'auto', opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.3, ease: [0.16, 1, 0.3, 1] }}
            style={{
              position: 'sticky',
              top: '72px',
              zIndex: 89,
              background: 'rgba(5, 10, 24, 0.98)',
              borderBottom: '1px solid var(--border-subtle)',
              overflow: 'hidden',
            }}
          >
            <div className="container" style={{ padding: '1rem 1.5rem 1.25rem' }}>
              {/* Mobile Search */}
              <div style={{
                display: 'flex',
                alignItems: 'center',
                background: 'rgba(13, 22, 50, 0.8)',
                border: '1px solid var(--border-subtle)',
                borderRadius: 'var(--radius-full)',
                padding: '0.55rem 1rem',
                gap: '0.5rem',
                marginBottom: '1rem',
              }}>
                <Search size={16} color="var(--text-dim)" />
                <input
                  type="text"
                  placeholder="Rechercher..."
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  style={{
                    background: 'transparent',
                    border: 'none',
                    color: '#fff',
                    fontSize: '0.9rem',
                    outline: 'none',
                    width: '100%',
                    fontFamily: 'inherit',
                  }}
                />
              </div>

              <button
                onClick={() => { setActiveTab('catalog'); setMobileMenuOpen(false); }}
                className="btn-primary"
                style={{ width: '100%', justifyContent: 'center', padding: '0.7rem', fontSize: '0.9rem' }}
              >
                <Film size={18} /> Films & Horaires
              </button>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Responsive CSS for mobile */}
      <style>{`
        @media (max-width: 640px) {
          .desktop-search { display: none !important; }
          .desktop-nav { display: none !important; }
          .mobile-menu-btn { display: flex !important; }
        }
      `}</style>
    </>
  );
}
