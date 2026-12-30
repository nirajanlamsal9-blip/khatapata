/** [name, price, two tile colours] */
export const ITEMS = [
  ['Rice 5 kg', 850, '#fff3d9', '#f3dba2'],
  ['Oil 1 L', 280, '#fff0cf', '#ffd778'],
  ['Tea 250 g', 195, '#e2f3dc', '#a9d79b'],
  ['Noodles', 25, '#ffe5dd', '#ffb39d'],
  ['Soap', 45, '#e0f3fa', '#a5d9ea'],
  ['Biscuit', 30, '#fbe8d2', '#eec08c'],
  ['Milk 500 ml', 55, '#e6edfb', '#b5c8f0'],
  ['Juice 1 L', 240, '#ffeadf', '#ffc59a'],
  ['Toothpaste', 120, '#e0f5ef', '#a4dfcc']
]

export const WAYS = [
  ['cash', 'Cash', '#efc268'],
  ['qr', 'QR', '#d79be4'],
  ['card', 'Card', '#93d184']
]

// Sales for each hour from 8 am to 5 pm. The hours and the ways of paying both add up to 41,400.
export const START = {
  hours: [900, 2100, 3400, 2600, 4200, 6100, 5200, 3900, 5600, 7400],
  ways: { cash: 17900, qr: 16300, card: 7200 },
  sold: [12, 9, 14, 38, 21, 27, 33, 8, 11],
  bills: 64
}

export const rs = n => n.toLocaleString('en-IN')
export const sum = b => b.reduce((s, [i, n]) => s + ITEMS[i][1] * n, 0)
export const all = a => a.reduce((x, y) => x + y, 0)

export const POINTS = [
  ['sound', 'Scan or tap, and hear the beep', 'Works with any USB barcode scanner. Each item you add makes a sound.'],
  ['wallet', 'Cash, QR, card or credit', 'Split one bill between ways of paying. The change is worked out for you.'],
  ['list', 'Hold a bill', 'Keep a table or a customer waiting while you serve the next one.'],
  ['print', 'Receipt in a moment', 'Prints on 80 mm and 58 mm paper, with your logo and a barcode.'],
  ['stock', 'Stock and VAT by themselves', 'Every sale is a real invoice, so nothing is typed again at night.'],
  ['reports', 'Close the day', 'See sales by cash, Fonepay, eSewa and card, and what is still owed.']
]
