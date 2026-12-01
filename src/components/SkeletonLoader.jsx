import React from 'react';
import { motion } from 'framer-motion';

export default function SkeletonLoader({ count = 4 }) {
  return (
    <div style={{
      display: 'grid',
      gridTemplateColumns: 'repeat(auto-fill, minmax(270px, 1fr))',
      gap: '2rem',
      width: '100%'
    }}>
      {Array.from({ length: count }).map((_, i) => (
        <div key={i} className="glass-card" style={{ padding: '1rem', overflow: 'hidden' }}>
          <motion.div
            animate={{ opacity: [0.3, 0.7, 0.3] }}
            transition={{ duration: 1.5, repeat: Infinity, ease: 'easeInOut' }}
            style={{
              height: '340px',
              background: 'rgba(255, 255, 255, 0.05)',
              borderRadius: 'var(--radius-md)',
              marginBottom: '1rem'
            }}
          />
          <motion.div
            animate={{ opacity: [0.3, 0.7, 0.3] }}
            transition={{ duration: 1.5, repeat: Infinity, ease: 'easeInOut', delay: 0.2 }}
            style={{
              height: '24px',
              width: '70%',
              background: 'rgba(255, 255, 255, 0.05)',
              borderRadius: '4px',
              marginBottom: '0.75rem'
            }}
          />
          <motion.div
            animate={{ opacity: [0.3, 0.7, 0.3] }}
            transition={{ duration: 1.5, repeat: Infinity, ease: 'easeInOut', delay: 0.4 }}
            style={{
              height: '18px',
              width: '40%',
              background: 'rgba(255, 255, 255, 0.05)',
              borderRadius: '4px'
            }}
          />
        </div>
      ))}
    </div>
  );
}
