/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        primary: '#f59e0b',
        primaryDark: '#d97706',
        secondary: '#6b7280',
        dark: '#1f2937',
        'itcha-yellow': '#FFD700',
        'itcha-yellow-dark': '#E6C200',
      },
    },
  },
  plugins: [],
}
