/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js}'],
  theme: {
    extend: {
      fontFamily: { sans: ['Inter Variable', 'Inter', 'system-ui', 'sans-serif'] },
      colors: {
        marine: '#102A4C',
        azur: '#1265D8',
        ciel: '#EAF3FF',
        fond: '#F3F8FF',
        encre: '#172B4D',
        trait: '#E2E8F0',
        doux: '#64748B',
      },
    },
  },
  plugins: [],
}