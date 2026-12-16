import React, { useState } from 'react';
import { MediaLightbox } from './MediaLightbox.jsx';

export function FestivalGallery({ images = [] }) {
  const photos = Array.isArray(images) ? images.filter((image) => image?.src) : [];
  const [lightboxIndex, setLightboxIndex] = useState(-1);

  if (!photos.length) {
    return null;
  }

  return (
    <div className="codru-island codru-festival-gallery">
      <div className="codru-festival-gallery__grid">
        {photos.map((image, index) => (
          <button
            key={`${image.src}-${index}`}
            type="button"
            className="codru-festival-gallery__shot"
            onClick={() => setLightboxIndex(index)}
          >
            <img src={image.src} alt={image.alt || ''} loading="lazy" />
          </button>
        ))}
      </div>

      {lightboxIndex >= 0 ? (
        <MediaLightbox
          items={photos}
          index={lightboxIndex}
          onChange={setLightboxIndex}
          onClose={() => setLightboxIndex(-1)}
        />
      ) : null}
    </div>
  );
}
