export const SIDE = 400

/** Redraws any picture as a small PNG. That also drops hidden details such as where a photo was taken. */
export async function shrink(file) {
  if (file.size > 5e6) throw new Error('Pick a picture under 5 MB')
  const img = await createImageBitmap(file).catch(() => {
    throw new Error('Pick a PNG, JPG or WebP picture')
  })
  const k = Math.min(1, SIDE / Math.max(img.width, img.height)),
    c = document.createElement('canvas')
  c.width = Math.max(1, Math.round(img.width * k))
  c.height = Math.max(1, Math.round(img.height * k))
  c.getContext('2d').drawImage(img, 0, 0, c.width, c.height)
  return new Promise((ok, no) => c.toBlob(b => (b ? ok(b) : no(new Error('That picture could not be read'))), 'image/png'))
}

export const logoUrl = c => (c?.logo ? `/api/c/${c.id}/logo?v=${c.logo}` : null)
