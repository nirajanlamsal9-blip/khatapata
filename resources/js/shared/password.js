/** What a new password must have. The sign-up form ticks these off while you type, and the server checks them again. */
export const PASSWORD_RULES = [
  ['At least 10 characters', p => p.length >= 10],
  ['A small letter (a to z)', p => /[a-z]/.test(p)],
  ['A capital letter (A to Z)', p => /[A-Z]/.test(p)],
  ['A number (0 to 9)', p => /\d/.test(p)],
  ['A symbol, such as @ # ! -', p => /[^A-Za-z0-9\s]/.test(p)]
]
export const PASSWORD_PATTERN = '(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\\s]).{10,}'
