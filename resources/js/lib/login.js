export const GOOGLE = {
  off: 'Google log in is not set up here.',
  stopped: 'You stopped before Google finished. Try again when you like.',
  again: 'That took too long or came from another window. Try again.',
  failed: 'Google log in did not work this time. Try again, or use your password.',
  password: 'An account with this email already exists. Log in with your password.',
  closed: 'New sign-ups are closed. Ask your company owner for an invite.'
}

export const hashToken = () => location.hash.slice(1)
