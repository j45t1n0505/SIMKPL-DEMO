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
          950: '#060B16',
          900: '#0B1120',
          850: '#0E1728',
          800: '#121E33',
          700: '#1B2C47',
          600: '#263B5B',
          500: '#395273',
        },
        ocean: {
          500: '#0EA5E9',
          400: '#22D3EE',
        },
        signal: {
          cyan: '#06B6D4',
          mint: '#2DD4BF',
          amber: '#F59E0B',
          rose: '#F43F5E',
          violet: '#8B5CF6',
          lime: '#84CC16',
        },
      },
      borderRadius: {
        '4xl': '2rem',
      },
      letterSpacing: {
        maritime: '0.24em',
      },
    },
  },
  plugins: [],
};
