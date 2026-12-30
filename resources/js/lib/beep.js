// The POS sound, made by the browser, so there is no sound file to load.
import { store } from './store.js'
let ctx
export const soundOn = () => store.get('pos-sound', true) !== false
export const setSound = on => store.set('pos-sound', on)
/** A short scanner beep, or a low double buzz when a code is not found. */
export function beep(bad) {
  try {
    ctx ??= new AudioContext(); if (ctx.state === 'suspended') ctx.resume()
    const one = (at, hz, long) => { const o = ctx.createOscillator(), g = ctx.createGain(), t = ctx.currentTime + at; o.type = bad ? 'square' : 'sine'; o.frequency.value = hz; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(bad ? 0.08 : 0.28, t + 0.008); g.gain.setValueAtTime(bad ? 0.08 : 0.28, t + long - 0.03); g.gain.exponentialRampToValueAtTime(0.0001, t + long); o.connect(g).connect(ctx.destination); o.start(t); o.stop(t + long + 0.02) }
    if (bad) { one(0, 190, 0.13); one(0.18, 190, 0.13) } else one(0, 1950, 0.1)
  } catch { /* no sound on this device; selling goes on */ }
}
