/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './templates/**/*.php',
    './page-templates/**/*.php',
    './template-parts/**/*.php',
    './includes/**/*.php',
    './assets/react-islands/src/**/*.{js,jsx,ts,tsx}',
  ],
  theme: {
    container: {
      center: true,
      padding: {
        DEFAULT: '20px',
        sm: '24px',
        lg: '32px',
        xl: '40px',
      },
      screens: {
        sm: '540px',
        md: '720px',
        lg: '960px',
        xl: '1140px',
        '2xl': '1320px',
      },
    },
    extend: {
      colors: {
        // CODRU 7 palette, the same values as the --codru-* tokens in style.css.
        codru: {
          main: '#1a1a1a',
          secondary: '#0a0a0a',
          ink: '#0a0a0a',
          accent: '#67ea17',
          green: '#67ea17',
          pink: '#f3459a',
          yellow: '#fff80c',
          orange: '#ff8a1f',
        },
        // shadcn/ui tokens. The values are defined on .codru-ui in styles.css.
        background: 'hsl(var(--background))',
        foreground: 'hsl(var(--foreground))',
        border: 'hsl(var(--border))',
        input: 'hsl(var(--input))',
        ring: 'hsl(var(--ring))',
        primary: {
          DEFAULT: 'hsl(var(--primary))',
          foreground: 'hsl(var(--primary-foreground))',
        },
        secondary: {
          DEFAULT: 'hsl(var(--secondary))',
          foreground: 'hsl(var(--secondary-foreground))',
        },
        destructive: {
          DEFAULT: 'hsl(var(--destructive))',
          foreground: 'hsl(var(--destructive-foreground))',
        },
        muted: {
          DEFAULT: 'hsl(var(--muted))',
          foreground: 'hsl(var(--muted-foreground))',
        },
        accent: {
          DEFAULT: 'hsl(var(--accent))',
          foreground: 'hsl(var(--accent-foreground))',
        },
        card: {
          DEFAULT: 'hsl(var(--card))',
          foreground: 'hsl(var(--card-foreground))',
        },
        popover: {
          DEFAULT: 'hsl(var(--popover))',
          foreground: 'hsl(var(--popover-foreground))',
        },
      },
      spacing: {
        10: '2.5rem',
        15: '3.75rem',
        20: '5rem',
        25: '6.25rem',
        30: '7.5rem',
      },
      fontFamily: {
        // The same families as --font-display and --font-body in style.css. Pair font-display with
        // [font-stretch:150%] to get the wide cut.
        display: ['Anybody', '"Arial Black"', 'sans-serif'],
        body: ['Oswald', '"Arial Narrow"', 'sans-serif'],
      },
    },
  },
  safelist: [],
  // Tailwind's collapse utility (visibility: collapse) hijacks Bootstrap's .collapse and hides FAQ answers.
  blocklist: ['collapse'],
  corePlugins: {
    preflight: false,
  },
  plugins: [require('tailwindcss-animate')],
};

