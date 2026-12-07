import React from 'react';

/**
 * The festival's values as neon poster tiles: solid CODRU 7 colours butted together, black text, the number and
 * keywords along the top, the name and description at the bottom.
 *
 * The values come from Options > Brand culture. Their icon images are no longer shown.
 */

// A plain cycle of four colours. Tiles touch their neighbours 1 and 2 or 3 places away (2 in the two-column
// grid, 3 in the three-column grid), none of which is a multiple of 4, so two tiles of the same colour never
// touch, whatever the number of values.
const ACCENTS = ['green', 'pink', 'yellow', 'orange'];

export function BrandCultureCards({ values = [], emptyText = 'Values will be added soon.' }) {
  if (!values.length) {
    return <p className="codru-island codru-brand-culture-cards__empty">{emptyText}</p>;
  }

  return (
    <ol className="codru-island codru-brand-culture-cards">
      {values.map((value, index) => {
        const keywords = (value.keywords || '')
          .split('/')
          .map((keyword) => keyword.trim())
          .filter(Boolean);

        return (
          <li
            key={value.id || `${value.title}-${index}`}
            className={`codru-brand-culture-card codru-brand-culture-card--${ACCENTS[index % ACCENTS.length]}`}
          >
            <div className="codru-brand-culture-card__top">
              <span className="codru-brand-culture-card__number" aria-hidden="true">
                {String(index + 1).padStart(2, '0')}
              </span>
              {keywords.length ? (
                <p className="codru-brand-culture-card__keywords">{keywords.join(' · ')}</p>
              ) : null}
            </div>
            <h3>{value.title}</h3>
            {value.description ? (
              <div
                className="codru-brand-culture-card__description"
                dangerouslySetInnerHTML={{ __html: value.description }}
              />
            ) : null}
          </li>
        );
      })}
    </ol>
  );
}
