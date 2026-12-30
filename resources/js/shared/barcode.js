// Barcodes drawn by us, so nothing is loaded from another site. Returns bars as a string of 1 (ink) and 0 (paper).
const W = '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232 2331112'.split(' ')
const bars = w => [...w].map((n, i) => (i % 2 ? '0' : '1').repeat(+n)).join('')

export function code128(text) {
  if (!/^[ -~]{1,40}$/.test(text)) return null
  const v = [104, ...[...text].map(c => c.charCodeAt(0) - 32)]
  const check = v.reduce((s, x, i) => s + x * (i || 1), 0) % 103
  return [...v, check, 106].map(x => bars(W[x])).join('')
}

const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011']
const FIRST = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL']
const flip = s => [...s].map(b => (b === '1' ? '0' : '1')).join('')
export const eanCheck = d12 => (10 - ([...d12].reduce((s, d, i) => s + d * (i % 2 ? 3 : 1), 0) % 10)) % 10
export const isEan13 = s => /^\d{13}$/.test(s) && eanCheck(s.slice(0, 12)) === +s[12]
export function ean13(s) {
  const p = FIRST[s[0]]
  const left = [...s.slice(1, 7)].map((d, i) => (p[i] === 'L' ? L[d] : [...flip(L[d])].reverse().join(''))).join('')
  return '101' + left + '01010' + [...s.slice(7)].map(d => flip(L[d])).join('') + '101'
}
/** Shop numbers: 200 marks a code made for use inside one shop, so it never clashes with a factory barcode. */
export const shopCode = id => { const d = '200' + String(id).padStart(9, '0'); return d + eanCheck(d) }
export const encode = text => (isEan13(text) ? ean13(text) : code128(text))
