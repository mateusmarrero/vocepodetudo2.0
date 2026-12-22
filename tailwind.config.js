/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  future: { hoverOnlyWhenSupported: true },
  content: [
    './*.html',
    './*.php',
    './src/**/*.js',
    './api/seed_blog.json'
  ],
  theme: {
    extend: {
      screens: {
        xs: '420px'
      },
      colors: {
        blue: {
          850: '#1b3668'
        },
        brand: {
          green: '#009B3A',
          yellow: '#FFDF00',
          blue: '#002776',
          navy: '#002776',
          amber: '#d97706',
          dark: '#0a192f'
        },
        brgreen: {
          DEFAULT: '#009639',
          dark: '#00702a',
          light: '#e8f5e9'
        },
        bryellow: {
          DEFAULT: '#ffcc29',
          dark: '#d97706',
          light: '#fef9c3'
        },
        brblue: {
          DEFAULT: '#002776',
          dark: '#001a4e',
          light: '#e0f2fe'
        },
        pcd: {
          50: '#f0f9ff',
          100: '#e0f2fe',
          200: '#bae6fd',
          300: '#7dd3fc',
          400: '#38bdf8',
          500: '#0ea5e9',
          600: '#0284c7',
          700: '#0369a1',
          800: '#075985',
          900: '#0c4a6e',
          950: '#082f49'
        }
      }
    }
  },
  plugins: []
};
