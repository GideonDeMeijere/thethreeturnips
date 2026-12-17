// Leest de opnamedatum (EXIF DateTimeOriginal) uit een JPEG, in de browser.
// Geeft 'JJJJ-MM-DD' terug, of null als de foto geen bruikbare datum heeft.
export async function photoDate(file) {
  try {
    const buf = await file.slice(0, 256 * 1024).arrayBuffer();
    return parseJpegDate(new DataView(buf));
  } catch (e) {
    return null;
  }
}

export function parseJpegDate(v) {
  if (v.byteLength < 4 || v.getUint16(0) !== 0xFFD8) return null;
  let p = 2;
  while (p + 4 <= v.byteLength) {
    const marker = v.getUint16(p);
    const len = v.getUint16(p + 2);
    if ((marker & 0xFF00) !== 0xFF00 || marker === 0xFFDA) return null;
    if (marker === 0xFFE1 && v.getUint32(p + 4) === 0x45786966) return fromTiff(v, p + 10);
    p += 2 + len;
  }
  return null;
}

function fromTiff(v, t) {
  const little = v.getUint16(t) === 0x4949;
  const u16 = (o) => v.getUint16(t + o, little);
  const u32 = (o) => v.getUint32(t + o, little);
  const entries = (ifd) => {
    const out = {};
    const n = u16(ifd);
    for (let i = 0; i < n; i++) {
      const e = ifd + 2 + i * 12;
      out[u16(e)] = e;
    }
    return out;
  };
  const text = (e) => {
    const count = u32(e + 4);
    const off = count > 4 ? u32(e + 8) : e + 8;
    let s = '';
    for (let i = 0; i < Math.min(count, 19); i++) s += String.fromCharCode(v.getUint8(t + off + i));
    return s;
  };
  const ifd0 = entries(u32(4));
  const exif = ifd0[0x8769] !== undefined ? entries(u32(ifd0[0x8769] + 8)) : {};
  const e = exif[0x9003] ?? exif[0x9004] ?? ifd0[0x0132];
  if (e === undefined) return null;
  const m = /^(\d{4}):(\d{2}):(\d{2})/.exec(text(e));
  if (!m || +m[1] < 2000) return null; // klok van de camera stond niet goed
  return `${m[1]}-${m[2]}-${m[3]}`;
}
