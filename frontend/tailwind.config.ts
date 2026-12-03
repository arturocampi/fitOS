import type { Config } from 'tailwindcss'

export default <Partial<Config>>{
  theme: {
    extend: {
      colors: {
        lightbrand: {
          50: '#eff9ff', 100: '#dff2fc', 200: '#b9e4f5', 300: '#85cde9',
          400: '#429fbe', 500: '#036b91', 600: '#035c7d', 700: '#034d69',
          800: '#073f55', 900: '#0b3446', 950: '#062331',
        },
        brand: {
          50: '#effbff',
          100: '#dff7ff',
          200: '#b9edff',
          300: '#82defb',
          400: '#63d2f8',
          500: '#42c5f5',
          600: '#159fcd',
          700: '#147fa5',
          800: '#176987',
          900: '#185871',
          950: '#0f394d',
        },
      },
    },
  },
}
