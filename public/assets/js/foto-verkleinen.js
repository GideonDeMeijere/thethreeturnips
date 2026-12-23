// Shrinks a photo in the browser before upload (max 1600px = het formaat dat de site bewaart, JPEG), keeping it upright.
export const READ_ERROR = 'Deze foto kan niet gelezen worden (misschien een iPhone-foto). Zet hem eerst om naar JPG.';

async function decode(file) {
  if ('createImageBitmap' in window) {
    try {
      return await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch (e) { /* fall through to <img> */ }
  }
  const url = URL.createObjectURL(file);
  try {
    const img = new Image();
    img.decoding = 'async';
    img.src = url;
    await img.decode();
    return img;
  } finally {
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
}

export async function resizeImage(file, max = 1600) {
  let src;
  try {
    src = await decode(file);
  } catch (e) {
    throw new Error(READ_ERROR);
  }
  const w = src.width || src.naturalWidth;
  const h = src.height || src.naturalHeight;
  if (!w || !h) throw new Error(READ_ERROR);
  const scale = Math.min(1, max / Math.max(w, h));
  const canvas = document.createElement('canvas');
  canvas.width = Math.round(w * scale);
  canvas.height = Math.round(h * scale);
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  ctx.drawImage(src, 0, 0, canvas.width, canvas.height);
  if (src.close) src.close();
  const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
  if (!blob) throw new Error(READ_ERROR);
  return blob;
}

// De foto als tekst (base64), zodat de server geen tijdelijke uploadmap nodig heeft.
export function toBase64(blob) {
  return new Promise((resolve, reject) => {
    const r = new FileReader();
    r.onload = () => resolve(String(r.result).replace(/^data:[^,]*,/, ''));
    r.onerror = () => reject(new Error('Deze foto kan niet gelezen worden.'));
    r.readAsDataURL(blob);
  });
}
