function toDate(value) {
  if (!value) return null
  if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value
  // Date-only strings (YYYY-MM-DD) are parsed as UTC by JS; anchor at noon to avoid day shifts.
  const normalized = typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
    ? `${value}T12:00:00`
    : value
  const date = new Date(normalized)
  return Number.isNaN(date.getTime()) ? null : date
}

export function formatPrice(amount, currency = 'XOF', locale = 'fr-FR') {
  return new Intl.NumberFormat(locale, {
    style: 'currency',
    currency,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(Number(amount) || 0)
}

export function formatXOF(amount, locale = 'fr-FR') {
  const value = Math.round(Number(amount) || 0)
  return `${new Intl.NumberFormat(locale, { maximumFractionDigits: 0 }).format(value)} FCFA`
}

export function formatDate(dateString, locale = 'fr-FR') {
  const date = toDate(dateString)
  if (!date) return '—'
  return new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

export function formatDateShort(dateString, locale = 'fr-FR') {
  return formatDate(dateString, locale)
}

export function formatDateLong(dateString, locale = 'fr-FR') {
  const date = toDate(dateString)
  if (!date) return '—'
  return new Intl.DateTimeFormat(locale, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(date)
}

export function formatDateTime(dateString, locale = 'fr-FR') {
  const date = toDate(dateString)
  if (!date) return '—'
  return new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

export const industryOptions = [
  'Agriculture & Agroalimentaire',
  'Commerce & Distribution',
  'BTP & Immobilier',
  'Industrie & Manufacture',
  'Services & Consulting',
  'Transport & Logistique',
  'Santé & Pharmacie',
  'Éducation & Formation',
  'Technologie & Télécoms',
  'Finance & Assurance',
  'Hôtellerie & Restauration',
  'Énergie & Environnement',
  'Autre',
]
