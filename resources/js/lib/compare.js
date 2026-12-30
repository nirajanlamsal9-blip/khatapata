export const rs = n => 'Rs ' + n.toLocaleString('en-IN')
export const limit = n => (n == null ? 'Not stated' : n === Infinity ? 'No limit' : n.toLocaleString('en-IN'))
