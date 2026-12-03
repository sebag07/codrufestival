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
        codru: {
          main: '#071466',
          secondary: '#12139b',
          accent: '#67e816',
          yellow: '#fbd233',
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
        heading: ['"Science Gothic"', 'sans-serif'],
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

