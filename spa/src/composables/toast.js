export function toast(msg, kind = 'ok') {
  if (!msg) return
  const el = document.createElement('div')
  el.className = `toast ${kind}`
  const svgOk = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ic"><polyline points="20 6 9 17 4 12"/></svg>'
  const svgErr = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ic"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
  const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
  el.innerHTML = `${kind === 'ok' ? svgOk : svgErr}<span>${esc(msg)}</span>`
  document.body.append(el)
  requestAnimationFrame(() => el.classList.add('in'))
  setTimeout(() => { el.classList.remove('in'); setTimeout(() => el.remove(), 300) }, 2800)
}

export const fail = (e) => toast(e?.response?.data?.message || e?.message || 'صار خطأ، جرّب كمان مرة.', 'err')
