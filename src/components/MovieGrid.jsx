import React, { useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { Star, Ticket, Play, Film } from 'lucide-react';

const cardVariants = {
  hidden: { opacity: 0, y: 24 },
  visible: (i) => ({
    opacity: 1, y: 0,
    transition: { delay: i * 0.06, duration: 0.4, ease: [0.16, 1, 0.3, 1] }
  }),
  exit: { opacity: 0, scale: 0.95, transition: { duration: 0.2 } }
};

export default function MovieGrid({ movies, onSelectMovie, onPlayTrailer, searchQuery }) {
  const [selectedGenreFilter, setSelectedGenreFilter] = useState("Tous");
  const [selectedDateFilter, setSelectedDateFilter] = useState("Tous");

  const genres = ["Tous", "Action", "Comédie", "Animation", "Science-Fiction", "Historique"];
  const dateFilters = ["Tous", "Aujourd'hui", "Demain", "Ce week-end"];

  const filteredMovies = movies.filter(movie => {
    const matchesSearch = searchQuery === "" ||
      movie.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
      movie.genre.toLowerCase().includes(searchQuery.toLowerCase()) ||
      movie.arabicTitle.includes(searchQuery);
    const matchesGenre = selectedGenreFilter === "Tous" || movie.genre.includes(selectedGenreFilter);
    const matchesDate = selectedDateFilter === "Tous" || movie.dates.includes(selectedDateFilter);
    return matchesSearch && matchesGenre && matchesDate;
  });

  return (
    <section id="catalog" style={{ marginBottom: '4rem', paddingTop: '0.5rem' }}>
      {/* Header */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: '1rem', marginBottom: '1.75rem' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-end', flexWrap: 'wrap', gap: '1rem' }}>
          <div>
            <h2 style={{ fontSize: '1.75rem', fontWeight: 900, marginBottom: '0.15rem' }}>
              Films à l'affiche
            </h2>
            <p style={{ color: 'var(--text-muted)', fontSize: '0.88rem' }}>
              {filteredMovies.length} film{filteredMovies.length !== 1 ? 's' : ''} disponible{filteredMovies.length !== 1 ? 's' : ''} — réservez vos places en ligne
            </p>
          </div>

          {/* Date Filter Pills */}
          <div style={{ display: 'flex', gap: '0.4rem', overflowX: 'auto', paddingBottom: '0.15rem' }}>
            {dateFilters.map(df => (
              <button
                key={df}
                onClick={() => setSelectedDateFilter(df)}
                style={{
                  padding: '0.42rem 0.95rem',
                  borderRadius: 'var(--radius-pill)',
                  fontSize: '0.82rem',
                  fontWeight: 700,
                  whiteSpace: 'nowrap',
                  transition: 'all 200ms ease',
                  background: selectedDateFilter === df ? '#ffffff' : 'rgba(13, 22, 50, 0.6)',
                  color: selectedDateFilter === df ? '#050a18' : 'var(--text-muted)',
                  border: selectedDateFilter === df ? '1px solid #ffffff' : '1px solid var(--border-subtle)',
                }}
              >
                {df}
              </button>
            ))}
          </div>
        </div>
      </div>

      {/* Genre Pills */}
      <div style={{ display: 'flex', gap: '0.45rem', marginBottom: '2rem', overflowX: 'auto', paddingBottom: '0.4rem' }}>
        {genres.map(g => (
          <button
            key={g}
            onClick={() => setSelectedGenreFilter(g)}
            style={{
              padding: '0.38rem 0.9rem',
              borderRadius: 'var(--radius-md)',
              fontSize: '0.8rem',
              fontWeight: 700,
              whiteSpace: 'nowrap',
              transition: 'all 200ms ease',
              background: selectedGenreFilter === g ? 'rgba(56, 189, 248, 0.15)' : 'rgba(13, 22, 50, 0.4)',
              color: selectedGenreFilter === g ? 'var(--accent-cyan)' : 'var(--text-dim)',
              border: selectedGenreFilter === g ? '1px solid rgba(56, 189, 248, 0.4)' : '1px solid var(--border-subtle)',
            }}
          >
            {g}
          </button>
        ))}
      </div>

      {/* Movie Grid */}
      {filteredMovies.length === 0 ? (
        <div style={{
          textAlign: 'center', padding: '4rem 2rem',
          background: 'var(--bg-card)', borderRadius: 'var(--radius-lg)',
          border: '1px solid var(--border-subtle)',
        }}>
          <Film size={44} color="var(--text-dim)" style={{ marginBottom: '0.75rem' }} />
          <h3 style={{ fontSize: '1.15rem', marginBottom: '0.4rem' }}>Aucun film trouvé</h3>
          <p style={{ color: 'var(--text-dim)', fontSize: '0.88rem' }}>
            Modifiez vos filtres ou votre recherche.
          </p>
        </div>
      ) : (
        <motion.div
          layout
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))',
            gap: '1.75rem',
          }}
        >
          <AnimatePresence>
            {filteredMovies.map((movie, i) => (
              <motion.div
                key={movie.id}
                layout
                custom={i}
                variants={cardVariants}
                initial="hidden"
                animate="visible"
                exit="exit"
                whileHover={{ y: -6, transition: { duration: 0.25 } }}
                className="guichet-card"
                style={{ display: 'flex', flexDirection: 'column' }}
              >
                {/* Poster */}
                <div style={{
                  height: '400px', position: 'relative', overflow: 'hidden', background: '#040814',
                }}>
                  <img
                    src={movie.poster}
                    alt={movie.title}
                    loading="lazy"
                    style={{
                      width: '100%', height: '100%', objectFit: 'cover',
                      transition: 'transform 0.5s cubic-bezier(0.16, 1, 0.3, 1)',
                    }}
                    onError={(e) => { e.target.style.display = 'none'; }}
                  />

                  {/* Gradient */}
                  <div style={{
                    position: 'absolute', inset: 0,
                    background: 'linear-gradient(180deg, rgba(5,10,24,0.15) 0%, rgba(5,10,24,0.82) 88%)',
                    pointerEvents: 'none',
                  }} />

                  {/* Top Badges */}
                  <div style={{
                    position: 'absolute', top: '0.75rem', left: '0.75rem', right: '0.75rem',
                    display: 'flex', justifyContent: 'space-between', alignItems: 'center', zIndex: 2,
                  }}>
                    <span className="badge badge-gold">
                      <Star size={11} fill="#fbbf24" color="#fbbf24" /> {movie.rating}
                    </span>
                    <span className="badge badge-cyan">{movie.format}</span>
                  </div>

                  {/* Play Button */}
                  <button
                    onClick={(e) => { e.stopPropagation(); onPlayTrailer(movie); }}
                    aria-label={`Bande-annonce ${movie.title}`}
                    style={{
                      position: 'absolute', top: '50%', left: '50%',
                      transform: 'translate(-50%, -50%)',
                      width: '52px', height: '52px', borderRadius: '50%',
                      background: 'rgba(5, 10, 24, 0.75)', border: '2px solid rgba(255,255,255,0.35)',
                      display: 'flex', alignItems: 'center', justifyContent: 'center',
                      color: '#fff', backdropFilter: 'blur(6px)', zIndex: 3,
                      opacity: 0, transition: 'opacity 250ms ease',
                    }}
                    onMouseEnter={(e) => e.currentTarget.style.opacity = 1}
                    onMouseLeave={(e) => e.currentTarget.style.opacity = 0}
                  >
                    <Play size={20} fill="#fff" style={{ marginLeft: '2px' }} />
                  </button>

                  {/* Bottom Title Overlay */}
                  <div style={{
                    position: 'absolute', bottom: '0.9rem', left: '1rem', right: '1rem', zIndex: 3,
                  }}>
                    <div style={{ fontSize: '0.72rem', color: 'var(--accent-cyan)', fontWeight: 800, textTransform: 'uppercase', marginBottom: '0.15rem', letterSpacing: '0.04em' }}>
                      {movie.genre} • {movie.duration}
                    </div>
                    <h3 style={{
                      fontSize: '1.2rem', fontWeight: 900, color: '#fff', lineHeight: 1.15,
                      marginBottom: '0.15rem', textShadow: '0 2px 8px rgba(0,0,0,0.8)',
                    }}>
                      {movie.title}
                    </h3>
                    <div style={{
                      fontFamily: 'var(--font-arabic)', fontSize: '0.9rem',
                      color: '#60a5fa', fontWeight: 700,
                    }}>
                      {movie.arabicTitle}
                    </div>
                  </div>
                </div>

                {/* Footer */}
                <div style={{
                  padding: '1rem 1.15rem', background: 'var(--bg-card)',
                  display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                  borderTop: '1px solid var(--border-subtle)',
                }}>
                  <div>
                    <span style={{ fontSize: '0.7rem', color: 'var(--text-dim)', display: 'block', lineHeight: 1 }}>À partir de</span>
                    <span style={{ fontSize: '1.2rem', fontWeight: 900, color: '#fff' }}>{movie.price} <span style={{ fontSize: '0.8rem', fontWeight: 600 }}>DH</span></span>
                  </div>
                  <button
                    onClick={() => onSelectMovie(movie)}
                    className="btn-gold"
                    style={{ padding: '0.55rem 1.15rem', fontSize: '0.85rem' }}
                  >
                    <Ticket size={15} /> Réserver
                  </button>
                </div>
              </motion.div>
            ))}
          </AnimatePresence>
        </motion.div>
      )}
    </section>
  );
}
