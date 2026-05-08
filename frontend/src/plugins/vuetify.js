import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import { createVuetify } from 'vuetify'

const psicolLight = {
  dark: false,
  colors: {
    background: '#F5F7FA',
    surface: '#FFFFFF',
    'surface-variant': '#EAF4FB',
    'on-surface-variant': '#1A4F76',

    primary: '#3A8DC9',
    'primary-darken-1': '#1A4F76',
    secondary: '#4BAE68',
    'secondary-darken-1': '#236337',
    accent: '#F47D20',
    'accent-darken-1': '#8F420A',
    indigo: '#5C73E0',

    error: '#E53E3E',
    info: '#3A8DC9',
    success: '#4BAE68',
    warning: '#F47D20',

    'on-primary': '#FFFFFF',
    'on-secondary': '#FFFFFF',
    'on-accent': '#FFFFFF',
    'on-background': '#1E2328',
    'on-surface': '#1E2328',
  },
  variables: {
    'border-color': '#D8DCE2',
    'border-opacity': 1,
    'medium-emphasis-opacity': 0.72,
  }
}

const psicolDark = {
  dark: true,
  colors: {
    background: '#0F1419',
    surface: '#171C23',
    'surface-variant': '#1F2630',
    'on-surface-variant': '#B8D9F0',

    primary: '#5BA8DD',
    secondary: '#6BC585',
    accent: '#F89B4C',
    indigo: '#7C8FE8',

    error: '#FF6B6B',
    info: '#5BA8DD',
    success: '#6BC585',
    warning: '#F89B4C',

    'on-primary': '#0F1419',
    'on-secondary': '#0F1419',
    'on-accent': '#0F1419',
    'on-background': '#E8EDF2',
    'on-surface': '#E8EDF2',
  },
  variables: {
    'border-color': '#2A3340',
    'border-opacity': 1,
  }
}

export default createVuetify({
  theme: {
    defaultTheme: 'psicolLight',
    themes: { psicolLight, psicolDark }
  },
  defaults: {
    VBtn: {
      rounded: 'lg',
      style: 'text-transform: none; letter-spacing: 0; font-weight: 500; font-family: "DM Sans", sans-serif;'
    },
    VCard: { rounded: 'lg', elevation: 0 },
    VTextField: { variant: 'outlined', density: 'comfortable', color: 'primary' },
    VSelect: { variant: 'outlined', density: 'comfortable', color: 'primary' },
    VTextarea: { variant: 'outlined', density: 'comfortable', color: 'primary' },
    VAutocomplete: { variant: 'outlined', density: 'comfortable', color: 'primary' },
    VDataTable: { density: 'comfortable' },
    VChip: { rounded: 'md' },
  }
})
