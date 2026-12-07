const TZ = 'Asia/Gaza'
const tFmt   = new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: TZ, hour: 'numeric', minute: '2-digit' })
const dFmt   = new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long' })
const dShort = new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: 'UTC', day: 'numeric', month: 'short' })
const mFmt   = new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: 'UTC', month: 'long', year: 'numeric' })
const dtFmt  = new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: TZ, day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' })
const dateFmt= new Intl.DateTimeFormat('ar-EG-u-nu-latn', { timeZone: TZ, day: 'numeric', month: 'short', year: 'numeric' })
const asDate = (d) => new Date(String(d || '').slice(0, 10) + 'T12:00:00Z')

export const fTime     = (t) => t ? tFmt.format(new Date(t)) : '—'
export const fDay      = (d) => d ? dFmt.format(asDate(d)) : ''
export const fDayShort = (d) => d ? dShort.format(asDate(d)) : ''
export const fExpiry   = (d) => {
  if (!d) return ''
  const s = String(d)
  return fDay(s) + (s.length > 10 ? ' · ' + s.slice(11, 16) : '')
}
export const fMonth    = (m) => mFmt.format(asDate(m + '-15'))
export const fDate     = (t) => t ? dateFmt.format(new Date(t)) : ''

// Salary pay cycles. Weekly salaries are keyed by the week's start date
// (YYYY-MM-DD, see weekOf/fPeriod below), monthly ones by YYYY-MM.
export const PAY_PERIOD = { weekly: 'أسبوعي', monthly: 'شهري' }
export const fDT       = (t) => t ? dtFmt.format(new Date(t)) : ''
export const fNum      = (n) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 })
export const fMoney    = (n) => `${fNum(n)} ₪`

export function fDur(ms) {
  const m = Math.max(0, Math.round(ms / 60000))
  const h = Math.floor(m / 60)
  const r = m % 60
  return !h ? `${r} د` : (r ? `${h} س ${r} د` : `${h} س`)
}

export const fHours    = (h) => `${fNum(h)} ساعة`
export const shiftDay  = (day, d) => { const dt = asDate(day); dt.setUTCDate(dt.getUTCDate() + d); return dt.toISOString().slice(0, 10) }
export const shiftWeek = (w, d) => shiftDay(w, 7 * d)
export const weekOf    = (day) => { const dt = asDate(day); dt.setUTCDate(dt.getUTCDate() - (dt.getUTCDay() + 1) % 7); return dt.toISOString().slice(0, 10) }
export const fWeek     = (w) => `${dShort.format(asDate(w))} – ${dShort.format(new Date(asDate(shiftWeek(w, 1)) - 864e5))}`
export const fPeriod   = (p) => String(p).length === 7 ? fMonth(p) : `أسبوع ${fWeek(p)}`
export const clockStr  = (ms) => { const s = Math.max(0, Math.floor(ms / 1000)); return [Math.floor(s / 3600), Math.floor((s / 60) % 60), s % 60].map(x => String(x).padStart(2, '0')).join(':') }

export const METHOD = { jawwal: 'جوال باي', palpay: 'بال باي' }
export const PAYOUT = { bank: 'حساب بنكي', jawwal: 'محفظة جوال باي', palpay: 'محفظة بال باي', cash: 'نقداً' }
export const EXIT_KIND = { personal: 'خروج شخصي', work: 'مهمة شغل' }
