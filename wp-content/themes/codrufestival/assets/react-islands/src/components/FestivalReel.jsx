import React, { useEffect, useRef, useState } from 'react';
import { MediaLightbox } from './MediaLightbox.jsx';

/*
 * The strip is a row of small bento blocks, each filling the full height. A tile with a shape is cut like
 * the letters of the CODRU logo (o, d, u) or the leaves on the festival flags, on a block of neon.
 * Photos fill the tiles in order, so the list in codrufestival_reel_photos() is arranged for this layout.
 */
const BLOCKS = [
  { layout: 'wide-top', tiles: [{}, { shape: 'o', color: 'pink' }, {}] },
  { layout: 'tall', tiles: [{}] },
  { layout: 'stack', tiles: [{ shape: 'd', color: 'yellow' }, {}] },
  { layout: 'full', tiles: [{}] },
  { layout: 'wide-bottom', tiles: [{ shape: 'o', color: 'orange' }, {}, {}] },
  { layout: 'tall', tiles: [{ shape: 'u', color: 'green' }] },
  { layout: 'stack', tiles: [{}, { shape: 'leaf', color: 'pink' }] },
  { layout: 'wide-top', tiles: [{}, { shape: 'o', color: 'yellow' }, {}] },
];

const DRAG_THRESHOLD = 6;
const MAX_GLIDE_SPEED = 36; // px per frame, about 600px of glide
const GLIDE_TIMEOUT = 60; // ms; a pause before letting go means no glide
const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Blocks that cannot be filled completely are left out. */
const fillBlocks = (photos) => {
  let next = 0;

  return BLOCKS.flatMap((block) => {
    if (next + block.tiles.length > photos.length) {
      return [];
    }

    const tiles = block.tiles.map((tile) => ({ ...tile, index: next++ }));
    return [{ ...block, tiles }];
  });
};

/** Touch screens scroll the strip natively; this adds the same gesture, with momentum, for a mouse. */
const useMouseDrag = (trackRef) => {
  const wasDragged = useRef(false);

  useEffect(() => {
    const track = trackRef.current;
    let startX = 0;
    let startScroll = 0;
    let lastX = 0;
    let lastMove = 0;
    let velocity = 0;
    let isDown = false;
    let frame = 0;

    const glide = () => {
      velocity *= 0.94;
      track.scrollLeft -= velocity;
      frame = Math.abs(velocity) > 0.4 ? requestAnimationFrame(glide) : 0;
    };

    const handleDown = (event) => {
      wasDragged.current = false;

      if (event.pointerType !== 'mouse' || event.button !== 0) {
        return;
      }

      cancelAnimationFrame(frame);
      isDown = true;
      velocity = 0;
      startX = event.clientX;
      lastX = event.clientX;
      startScroll = track.scrollLeft;
    };

    const handleMove = (event) => {
      if (!isDown) {
        return;
      }

      const distance = event.clientX - startX;

      if (Math.abs(distance) > DRAG_THRESHOLD) {
        wasDragged.current = true;
        track.classList.add('is-dragging');
      }

      if (wasDragged.current) {
        track.scrollLeft = startScroll - distance;
        velocity = Math.max(-MAX_GLIDE_SPEED, Math.min(MAX_GLIDE_SPEED, event.clientX - lastX));
        lastMove = performance.now();
      }

      lastX = event.clientX;
    };

    const handleUp = () => {
      if (!isDown) {
        return;
      }

      isDown = false;
      track.classList.remove('is-dragging');

      if (wasDragged.current && performance.now() - lastMove < GLIDE_TIMEOUT && !prefersReducedMotion()) {
        frame = requestAnimationFrame(glide);
      }
    };

    const stopGlide = () => cancelAnimationFrame(frame);

    track.addEventListener('pointerdown', handleDown);
    track.addEventListener('wheel', stopGlide, { passive: true });
    window.addEventListener('pointermove', handleMove);
    window.addEventListener('pointerup', handleUp);
    window.addEventListener('pointercancel', handleUp);

    return () => {
      cancelAnimationFrame(frame);
      track.removeEventListener('pointerdown', handleDown);
      track.removeEventListener('wheel', stopGlide);
      window.removeEventListener('pointermove', handleMove);
      window.removeEventListener('pointerup', handleUp);
      window.removeEventListener('pointercancel', handleUp);
    };
  }, [trackRef]);

  return wasDragged;
};

function Arrow({ direction }) {
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path
        d={direction === 'next' ? 'M9 5 16 12 9 19' : 'M15 5 8 12l7 7'}
        fill="none"
        stroke="currentColor"
        strokeWidth="2.4"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
    </svg>
  );
}

export function FestivalReel({ title, film, photos = [], galleryUrl, copy = {} }) {
  const trackRef = useRef(null);
  const wasDragged = useMouseDrag(trackRef);
  const [edges, setEdges] = useState({ start: true, end: false });
  const [openPhoto, setOpenPhoto] = useState(-1);
  const [isFilmOpen, setIsFilmOpen] = useState(false);
  const blocks = fillBlocks(photos);

  useEffect(() => {
    const track = trackRef.current;
    const updateEdges = () => {
      const start = track.scrollLeft < 8;
      const end = track.scrollLeft + track.clientWidth > track.scrollWidth - 8;
      setEdges((current) => (current.start === start && current.end === end ? current : { start, end }));
    };

    updateEdges();
    track.addEventListener('scroll', updateEdges, { passive: true });
    window.addEventListener('resize', updateEdges);

    return () => {
      track.removeEventListener('scroll', updateEdges);
      window.removeEventListener('resize', updateEdges);
    };
  }, []);

  const page = (direction) => {
    const track = trackRef.current;
    track.scrollBy({
      left: direction * track.clientWidth * 0.8,
      behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });
  };

  // The click that ends a drag must not open the tile under the cursor.
  const handleClickCapture = (event) => {
    if (wasDragged.current) {
      event.preventDefault();
      event.stopPropagation();
      wasDragged.current = false;
    }
  };

  return (
    <div className="codru-reel">
      <div className="codru-reel__head">
        <h2 className="codru-reel__title">{title}</h2>
        <div className="codru-reel__arrows">
          <button type="button" aria-label={copy.scrollBack} disabled={edges.start} onClick={() => page(-1)}>
            <Arrow direction="previous" />
          </button>
          <button type="button" aria-label={copy.scrollForward} disabled={edges.end} onClick={() => page(1)}>
            <Arrow direction="next" />
          </button>
        </div>
      </div>

      <div className="codru-reel__track" ref={trackRef} onClickCapture={handleClickCapture} onDragStart={(event) => event.preventDefault()}>
        <button type="button" className="codru-reel__film" onClick={() => setIsFilmOpen(true)}>
          <img src={film.poster} alt="" draggable="false" />
          <span className="codru-reel__play" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <path d="M8 5v14l11-7z" fill="currentColor" />
            </svg>
          </span>
          <span className="codru-reel__film-label">
            <span className="codru-reel__film-name">{copy.watchFilm}</span>
            <span className="codru-reel__film-time">{film.duration}</span>
          </span>
        </button>

        {blocks.map((block, blockIndex) => (
          <div key={blockIndex} className={`codru-reel__block is-${block.layout}`}>
            {block.tiles.map(({ index, shape, color }) => (
              <button
                key={index}
                type="button"
                className={`codru-reel__tile${shape ? ` has-shape is-${shape} on-${color}` : ''}`}
                aria-label={`${copy.openPhoto} ${index + 1} / ${photos.length}`}
                onClick={() => setOpenPhoto(index)}
              >
                <img
                  src={photos[index].src}
                  alt=""
                  // The first block peeks in beside the film, so it should not wait for a scroll.
                  loading={blockIndex === 0 ? 'eager' : 'lazy'}
                  decoding="async"
                  draggable="false"
                  style={{ objectPosition: photos[index].focus }}
                />
              </button>
            ))}
          </div>
        ))}

        <a className="codru-reel__more" href={galleryUrl} draggable="false">
          <span>{copy.allPhotos}</span>
          <Arrow direction="next" />
        </a>
      </div>

      {isFilmOpen ? (
        <MediaLightbox
          items={[{ youtubeId: film.youtubeId, title: film.title }]}
          index={0}
          labels={copy}
          onClose={() => setIsFilmOpen(false)}
        />
      ) : null}
      {openPhoto >= 0 ? (
        <MediaLightbox
          items={photos}
          index={openPhoto}
          labels={copy}
          onChange={setOpenPhoto}
          onClose={() => setOpenPhoto(-1)}
        />
      ) : null}
    </div>
  );
}
