import React, { useState, useEffect, useRef, useCallback } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { Play, Ticket, Star, Sparkles, ChevronLeft, ChevronRight } from 'lucide-react';

export default function HeroSlider({ movies = [], onSelectMovie, onPlayTrailer }) {
  const featuredList = movies.slice(0, 5);
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const [progress, setProgress] = useState(0);
  const progressRef = useRef(null);
  const intervalDuration = 6000;

  // Touch swipe support
  const touchStartX = useRef(null);
  const touchEndX = useRef(null);

  // Autoplay with pause on hover
  useEffect(() => {
    if (featuredList.length <= 1 || isPaused) {
      setProgress(0);
      return;
    }

    const startTime = Date.now();
    const tick = () => {
      const elapsed = Date.now() - startTime;
      const pct = Math.min((elapsed / intervalDuration) * 100, 100);
      setProgress(pct);

      if (elapsed >= intervalDuration) {
        setCurrentIndex((prev) => (prev + 1) % featuredList.length);
      } else {
        progressRef.current = requestAnimationFrame(tick);
      }
    };

    progressRef.current = requestAnimationFrame(tick);
    return () => {
      if (progressRef.current) cancelAnimationFrame(progressRef.current);
    };
  }, [currentIndex, featuredList.length, isPaused]);

  const goTo = useCallback((idx) => {
    setProgress(0);
    setCurrentIndex(idx);
  }, []);

  const handlePrev = (e) => {
    e?.stopPropagation();
    goTo((currentIndex - 1 + featuredList.length) % featuredList.length);
  };
  const handleNext = (e) => {
    e?.stopPropagation();
    goTo((currentIndex + 1) % featuredList.length);
  };

  // Touch handlers
  const onTouchStart = (e) => { touchStartX.current = e.changedTouches[0].clientX; };
  const onTouchEnd = (e) => {
    touchEndX.current = e.changedTouches[0].clientX;
    const diff = touchStartX.current - touchEndX.current;
    if (Math.abs(diff) > 60) {
      diff > 0 ? handleNext() : handlePrev();
    }
  };

  if (featuredList.length === 0) return null;
  const currentMovie = featuredList[currentIndex];

  return (
    <div
      onMouseEnter={() => setIsPaused(true)}
      onMouseLeave={() => setIsPaused(false)}
      onTouchStart={onTouchStart}
      onTouchEnd={onTouchEnd}
      style={{
        position: 'relative',
        width: '100vw',
        marginLeft: 'calc(-50vw + 50%)',
        minHeight: 'min(620px, 75vh)',
        marginTop: '-2rem',
        marginBottom: '3rem',
        overflow: 'hidden',
        background: '#050816',
      }}
    >
      {/* Background Image */}
      <AnimatePresence mode="wait">
        <motion.div
          key={currentMovie.id}
          initial={{ opacity: 0, scale: 1.06 }}
          animate={{ opacity: 1, scale: 1 }}
          exit={{ opacity: 0, scale: 0.97 }}
          transition={{ duration: 0.7, ease: [0.16, 1, 0.3, 1] }}
          style={{
            position: 'absolute',
            inset: 0,
            backgroundImage: `url(${currentMovie.backdrop || currentMovie.poster})`,
            backgroundSize: 'cover',
            backgroundPosition: 'center top',
          }}
        >
          {/* Gradient overlays */}
          <div style={{
            position: 'absolute', inset: 0,
            background: 'linear-gradient(180deg, rgba(5,8,22,0.25) 0%, rgba(5,8,22,0.7) 55%, #050816 100%)',
          }} />
          <div style={{
            position: 'absolute', inset: 0,
            background: 'linear-gradient(90deg, rgba(5,8,22,0.85) 0%, transparent 40%, transparent 60%, rgba(5,8,22,0.85) 100%)',
          }} />
        </motion.div>
      </AnimatePresence>

      {/* Top Badge */}
      <div className="container" style={{ position: 'relative', paddingTop: '2.5rem', zIndex: 10 }}>
        <motion.div
          initial={{ opacity: 0, y: -12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.45, delay: 0.2 }}
          style={{ display: 'flex', gap: '0.6rem', flexWrap: 'wrap' }}
        >
          <span className="badge badge-gold" style={{ padding: '0.35rem 0.9rem' }}>
            <Sparkles size={13} /> EXCLUSIVITÉ CINÉ MARINA
          </span>
          <span className="badge badge-cyan" style={{ padding: '0.35rem 0.9rem' }}>
            {currentMovie.format}
          </span>
          <span className="badge" style={{ padding: '0.35rem 0.9rem' }}>
            <Star size={13} fill="#fbbf24" color="#fbbf24" /> {currentMovie.rating}
          </span>
        </motion.div>
      </div>

      {/* Nav Arrows */}
      {featuredList.length > 1 && (
        <>
          <motion.button
            whileHover={{ scale: 1.12, backgroundColor: 'rgba(37, 99, 235, 0.7)' }}
            whileTap={{ scale: 0.92 }}
            onClick={handlePrev}
            aria-label="Film précédent"
            style={{
              position: 'absolute', top: '50%', left: '1.25rem', transform: 'translateY(-50%)', zIndex: 20,
              width: '48px', height: '48px', borderRadius: '50%',
              background: 'rgba(10, 17, 40, 0.6)', border: '1px solid rgba(255,255,255,0.2)',
              color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center',
              backdropFilter: 'blur(10px)',
            }}
          >
            <ChevronLeft size={24} />
          </motion.button>
          <motion.button
            whileHover={{ scale: 1.12, backgroundColor: 'rgba(37, 99, 235, 0.7)' }}
            whileTap={{ scale: 0.92 }}
            onClick={handleNext}
            aria-label="Film suivant"
            style={{
              position: 'absolute', top: '50%', right: '1.25rem', transform: 'translateY(-50%)', zIndex: 20,
              width: '48px', height: '48px', borderRadius: '50%',
              background: 'rgba(10, 17, 40, 0.6)', border: '1px solid rgba(255,255,255,0.2)',
              color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center',
              backdropFilter: 'blur(10px)',
            }}
          >
            <ChevronRight size={24} />
          </motion.button>
        </>
      )}

      {/* Content */}
      <div className="container" style={{
        position: 'absolute', bottom: '3.5rem', left: 0, right: 0, zIndex: 10,
      }}>
        <div style={{ maxWidth: '720px' }}>
          <AnimatePresence mode="wait">
            <motion.div
              key={`hero-${currentMovie.id}`}
              initial={{ opacity: 0, y: 22 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -12 }}
              transition={{ duration: 0.45, ease: 'easeOut' }}
            >
              <div style={{ fontSize: '0.82rem', fontWeight: 800, color: 'var(--accent-cyan)', letterSpacing: '0.12em', textTransform: 'uppercase', marginBottom: '0.4rem' }}>
                {currentMovie.genre} • {currentMovie.duration}
              </div>

              <h1 style={{
                fontSize: 'clamp(2.2rem, 4.5vw, 3.8rem)',
                fontWeight: 900, lineHeight: 1.06, marginBottom: '0.25rem',
                fontFamily: 'var(--font-heading)',
                textShadow: '0 4px 24px rgba(0,0,0,0.9)',
              }}>
                {currentMovie.title}
              </h1>

              <div style={{ fontFamily: 'var(--font-arabic)', fontSize: '1.3rem', color: '#60a5fa', fontWeight: 800, marginBottom: '1rem' }}>
                {currentMovie.arabicTitle}
              </div>

              <p style={{
                color: '#cbd5e1', fontSize: '0.95rem', lineHeight: 1.65, marginBottom: '1.75rem',
                display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden',
                textShadow: '0 2px 8px rgba(0,0,0,0.7)', maxWidth: '600px',
              }}>
                {currentMovie.synopsis}
              </p>

              <div style={{ display: 'flex', gap: '1rem', alignItems: 'center', flexWrap: 'wrap' }}>
                <motion.button
                  whileHover={{ scale: 1.04, boxShadow: '0 8px 28px rgba(250, 204, 21, 0.5)' }}
                  whileTap={{ scale: 0.96 }}
                  onClick={() => onSelectMovie(currentMovie)}
                  className="btn-gold"
                  style={{ padding: '0.85rem 2rem', fontSize: '1rem' }}
                >
                  <Ticket size={20} /> Réserver ({currentMovie.price} DH)
                </motion.button>

                <motion.button
                  whileHover={{ scale: 1.08, backgroundColor: 'rgba(255,255,255,0.2)' }}
                  whileTap={{ scale: 0.93 }}
                  onClick={() => onPlayTrailer(currentMovie)}
                  aria-label="Bande-annonce"
                  style={{
                    width: '50px', height: '50px', borderRadius: 'var(--radius-md)',
                    background: 'rgba(255,255,255,0.12)', border: '1px solid rgba(255,255,255,0.25)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    color: '#fff', backdropFilter: 'blur(8px)',
                  }}
                >
                  <Play size={22} fill="#fff" style={{ marginLeft: '2px' }} />
                </motion.button>

                {/* Showtime pills */}
                <div style={{ display: 'flex', gap: '0.35rem' }}>
                  {currentMovie.showtimes.slice(0, 3).map(st => (
                    <span
                      key={st}
                      style={{
                        background: 'rgba(10, 17, 40, 0.8)', border: '1px solid var(--border-subtle)',
                        borderRadius: 'var(--radius-sm)', padding: '0.35rem 0.65rem',
                        fontSize: '0.78rem', fontWeight: 800, color: '#60a5fa',
                      }}
                    >
                      {st}
                    </span>
                  ))}
                </div>
              </div>
            </motion.div>
          </AnimatePresence>
        </div>
      </div>

      {/* Bottom: Indicators + Progress */}
      {featuredList.length > 1 && (
        <div style={{
          position: 'absolute', bottom: '1.5rem', right: '2rem',
          display: 'flex', flexDirection: 'column', alignItems: 'flex-end', gap: '0.75rem', zIndex: 20,
        }}>
          {/* Dots */}
          <div style={{ display: 'flex', gap: '0.5rem' }}>
            {featuredList.map((_, idx) => (
              <button
                key={idx}
                onClick={() => goTo(idx)}
                aria-label={`Slide ${idx + 1}`}
                style={{
                  width: currentIndex === idx ? '32px' : '10px',
                  height: '8px',
                  borderRadius: 'var(--radius-full)',
                  background: currentIndex === idx ? '#facc15' : 'rgba(255,255,255,0.3)',
                  transition: 'all 350ms cubic-bezier(0.4, 0, 0.2, 1)',
                }}
              />
            ))}
          </div>

          {/* Progress bar */}
          <div style={{
            width: '120px', height: '3px', borderRadius: '2px',
            background: 'rgba(255,255,255,0.15)', overflow: 'hidden',
          }}>
            <div style={{
              height: '100%', borderRadius: '2px',
              background: 'var(--accent-cyan)',
              width: `${progress}%`,
              transition: progress === 0 ? 'none' : 'width 60ms linear',
            }} />
          </div>
        </div>
      )}
    </div>
  );
}
