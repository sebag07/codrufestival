import React, { useLayoutEffect, useRef } from 'react';

const SWIPE_DISTANCE = 48;

/**
 * Full-screen viewer for photos ({ src, full, alt }) and YouTube videos ({ youtubeId, title }).
 * A modal <dialog> keeps keyboard focus inside and gives it back to the opener on close.
 */
export function MediaLightbox({ items, index, labels = {}, onChange, onClose }) {
  const dialogRef = useRef(null);
  const touchStart = useRef(null);
  const item = items[index];
  const hasMany = items.length > 1;
  const move = (step) => hasMany && onChange((index + step + items.length) % items.length);

  // A layout effect closes the dialog before React removes it, which is what hands focus back to the opener.
  useLayoutEffect(() => {
    const dialog = dialogRef.current;
    dialog.showModal();
    document.body.classList.add('codru-gallery-lightbox-open');

    return () => {
      document.body.classList.remove('codru-gallery-lightbox-open');
      dialog.close();
    };
  }, []);

  const handleKeyDown = (event) => {
    if (event.key === 'ArrowRight') {
      move(1);
    } else if (event.key === 'ArrowLeft') {
      move(-1);
    }
  };

  const handleTouchEnd = (event) => {
    if (touchStart.current === null) {
      return;
    }

    const distance = event.changedTouches[0].clientX - touchStart.current;
    touchStart.current = null;

    if (Math.abs(distance) > SWIPE_DISTANCE) {
      move(distance < 0 ? 1 : -1);
    }
  };

  return (
    <dialog
      ref={dialogRef}
      className="codru-festival-gallery__lightbox"
      aria-label={item.title || labels.photo || 'CODRU Festival'}
      onKeyDown={handleKeyDown}
      onCancel={(event) => {
        event.preventDefault();
        onClose();
      }}
    >
      <button
        type="button"
        className="codru-festival-gallery__lightbox-backdrop"
        tabIndex={-1}
        aria-hidden="true"
        onClick={onClose}
      />
      <div
        className="codru-festival-gallery__lightbox-stage"
        onTouchStart={(event) => {
          touchStart.current = event.touches.length === 1 ? event.touches[0].clientX : null;
        }}
        onTouchEnd={handleTouchEnd}
      >
        {hasMany ? (
          <button
            type="button"
            className="codru-festival-gallery__lightbox-nav is-prev"
            aria-label={labels.previous || 'Imaginea anterioară'}
            onClick={() => move(-1)}
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M15 5 8 12l7 7" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </button>
        ) : null}
        {item.youtubeId ? (
          <div className="codru-festival-gallery__lightbox-video">
            <iframe
              src={`https://www.youtube-nocookie.com/embed/${item.youtubeId}?autoplay=1&playsinline=1&rel=0`}
              title={item.title}
              allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
              referrerPolicy="strict-origin-when-cross-origin"
              allowFullScreen
            />
            <a href={`https://www.youtube.com/watch?v=${item.youtubeId}`} target="_blank" rel="noopener">
              {labels.watchOnYoutube || 'Vezi pe YouTube'}
            </a>
          </div>
        ) : (
          <figure className="codru-festival-gallery__lightbox-figure">
            <img src={item.full || item.src} alt={item.alt || ''} />
          </figure>
        )}
        {hasMany ? (
          <button
            type="button"
            className="codru-festival-gallery__lightbox-nav is-next"
            aria-label={labels.next || 'Imaginea următoare'}
            onClick={() => move(1)}
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M9 5 16 12 9 19" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </button>
        ) : null}
      </div>
      <button
        type="button"
        className="codru-festival-gallery__lightbox-close"
        aria-label={labels.close || 'Închide'}
        onClick={onClose}
      >
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" strokeWidth="2.6" strokeLinecap="round" />
        </svg>
      </button>
    </dialog>
  );
}
