/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './app/**/*.{js,jsx,ts,tsx}',
    './components/**/*.{js,jsx,ts,tsx}',
    './context/**/*.{js,jsx,ts,tsx}',
    './hooks/**/*.{js,jsx,ts,tsx}',
    './lib/**/*.{js,jsx,ts,tsx}',
  ],
  presets: [require('nativewind/preset')],
  theme: {
    extend: {
      colors: {
        navy: {
          950: '#040914',
          900: '#0B1426',
          850: '#0B1426',
          800: '#101C31',
          700: '#16243B',
          600: '#263B5B',
          500: '#395273',
        },
        ocean: {
          500: '#0891B2',
          400: '#00E5FF',
        },
        signal: {
          cyan: '#00E5FF',
          mint: '#10B981',
          amber: '#FFB020',
          rose: '#FF3B5C',
          violet: '#8B5CF6',
          lime: '#84CC16',
        },
        abyss: '#040914',
        hull: {
          DEFAULT: '#0B1426',
          soft: '#101C31',
          raised: '#16243B',
        },
        radar: {
          DEFAULT: '#00E5FF',
          soft: '#67F0FF',
          deep: '#0891B2',
        },
        harbor: {
          DEFAULT: '#FFB020',
          soft: '#FFD166',
          deep: '#B45309',
        },
        spb: {
          DEFAULT: '#10B981',
          soft: '#6EE7B7',
          deep: '#047857',
        },
        alert: {
          DEFAULT: '#FF3B5C',
          soft: '#FCA5B5',
          deep: '#BE123C',
        },
        hairline: 'rgba(56, 189, 248, 0.16)',
        mist: '#8BA6C9',
        steel: '#4C6584',
      },
      borderRadius: {
        '4xl': '2rem',
        '5xl': '2.5rem',
      },
      letterSpacing: {
        maritime: '0.24em',
      },
    },
  },
  plugins: [],
};
