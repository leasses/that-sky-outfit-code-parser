<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>光·遇 · 造型码解析</title>
<style>
  /* MD3 粉色高对比极简 —— 无渐变 */
  :root {
    --primary: #9F4B78;
    --primary-container: #FFD9E3;
    --on-primary-container: #5A1230;
    --surface: #FFFBFF;
    --surface-container: #F8EFF3;
    --on-surface: #1E1418;
    --on-surface-variant: #52443D;
    --outline: #D9C2CC;
    --err: #B3261E;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: "Microsoft YaHei", "PingFang SC", "Roboto", sans-serif;
    background: var(--surface); color: var(--on-surface);
    min-height: 100vh; display: flex; justify-content: center;
    padding: 48px 20px 64px;
  }
  .page { width: 100%; max-width: 480px; }

  h1 {
    font-size: 20px; font-weight: 700; letter-spacing: 6px;
    color: var(--primary); text-align: center; margin-bottom: 32px;
  }

  #drop {
    border: 2px dashed var(--outline); border-radius: 16px;
    padding: 44px 20px; text-align: center; cursor: pointer;
    color: var(--on-surface-variant); font-size: 14px;
    transition: border-color .15s, background-color .15s;
    background: var(--surface-container);
  }
  #drop:hover, #drop.drag { border-color: var(--primary); color: var(--primary); }
  #drop input { display: none; }
  #drop .big { font-size: 32px; line-height: 1; display: block; margin-bottom: 10px; }
  #preview { max-width: 180px; max-height: 180px; border-radius: 12px; display: none; margin: 14px auto 0; }

  /* 错误提示：独立于结果区，未解析时也能显示 */
  #status {
    text-align: center; font-size: 13px; color: var(--err);
    margin-top: 14px; min-height: 18px; line-height: 1.6;
    background: #FDECEA; border-radius: 8px; padding: 8px 12px; display: none;
  }

  /* 结果区（解析后显示） */
  #result { display: none; margin-top: 36px; }
  .height-row { text-align: center; margin-bottom: 6px; }
  .height-row .num { font-size: 56px; font-weight: 400; color: var(--primary); line-height: 1; }
  .height-row .lbl { font-size: 12px; color: var(--on-surface-variant); letter-spacing: 4px; margin-top: 6px; }
  .params {
    text-align: center; font-size: 12px; color: var(--on-surface-variant);
    margin-bottom: 6px; font-family: Consolas, monospace;
  }
  .formula { text-align: center; font-size: 11px; color: var(--on-surface-variant); margin-bottom: 28px; }

  .outfits { margin-bottom: 28px; }
  .outfits .row {
    display: flex; justify-content: space-between; gap: 16px;
    padding: 7px 4px; border-bottom: 1px solid var(--outline);
    font-size: 13px;
  }
  .outfits .slot { color: var(--on-surface-variant); flex-shrink: 0; }
  .outfits .item { text-align: right; overflow-wrap: anywhere; }
  .outfits .item.unknown { color: var(--err); }

  .lb-title { font-size: 13px; letter-spacing: 4px; color: var(--on-surface-variant); margin-bottom: 10px; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  th {
    font-weight: 500; font-size: 12px; letter-spacing: 2px;
    color: var(--on-surface-variant); text-align: left; padding: 6px 4px;
    border-bottom: 1px solid var(--outline);
  }
  td { padding: 9px 4px; border-bottom: 1px solid var(--outline); }
  td.rank { width: 44px; font-weight: 500; }
  td.h { width: 90px; font-variant-numeric: tabular-nums; }
  td.date { color: var(--on-surface-variant); font-size: 12px; text-align: right; }
  tr.self td { background: var(--primary-container); color: var(--on-primary-container); font-weight: 500; }
  tr.self td.date { color: var(--on-primary-container); }
  .empty { text-align: center; color: var(--on-surface-variant); font-size: 13px; padding: 20px 0; }
</style>
</head>
<body>
<div class="page">
  <h1>光遇全服身高</h1>

  <div id="drop">
    <span class="big"> ↑ </span>
    <span>点击或拖入二维码截图</span>
    <input type="file" id="file" accept="image/*">
  </div>
  <img id="preview" alt="">
  <div id="status"></div>

  <div id="result">
    <div class="height-row">
      <div class="num" id="rHeight">--</div>
      <div class="lbl">身 高</div>
    </div>
    <div class="params"><span id="rParams"></span></div>
    <div class="formula">= 7.6 − 8.3 × scale − 3 × height</div>
    <div class="outfits" id="rOutfit"></div>
    <div class="lb-title">排 行</div>
    <table>
      <thead><tr><th>排名</th><th>身高</th><th style="text-align:right">日期</th></tr></thead>
      <tbody id="lb"></tbody>
    </table>
  </div>
</div>

<script src="js/jsQR.js"></script>
<script src="js/zxing.js"></script>
<script>
const $ = id => document.getElementById(id);
const drop = $('drop'), fileInput = $('file'), preview = $('preview');
let myScale = null;

/* ---- 上传：jsQR 本地解码，图片不上传 ---- */
drop.addEventListener('click', () => fileInput.click());
['dragover', 'dragenter'].forEach(e =>
  drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('drag'); }));
['dragleave', 'drop'].forEach(e =>
  drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('drag'); }));
drop.addEventListener('drop', ev => {
  const f = ev.dataTransfer.files[0];
  if (f) handleFile(f);
});
fileInput.addEventListener('change', () => {
  if (fileInput.files[0]) handleFile(fileInput.files[0]);
});
document.addEventListener('paste', ev => {
  const t = (ev.clipboardData || {}).getData?.('text') || '';
  if (t.includes('sky.thatg.co') || t.includes('ImJlZHki') || t.includes('ImIiOls')) submitCode(t.trim());
});

function handleFile(file) {
  if (!file.type.startsWith('image/')) return setStatus('请选择图片文件');
  const reader = new FileReader();
  reader.onload = () => {
    preview.src = reader.result;
    preview.style.display = 'block';
    decodeImage(preview);
  };
  reader.readAsDataURL(file);
}

/* ---- 局部自适应二值化（高斯加权窗口，逼近 cv2 ADAPTIVE_THRESH_GAUSSIAN_C，
 *     专治低对比/光照不均小码；cv2 验证过的成功管线核心） ---- */
function boxBlur(src, width, height, radius) {
  const r = radius | 0;
  const II = new Float64Array((width + 1) * (height + 1));
  for (let y = 0; y < height; y++) {
    let row = 0;
    for (let x = 0; x < width; x++) {
      row += src[y * width + x];
      II[(y + 1) * (width + 1) + (x + 1)] = II[y * (width + 1) + (x + 1)] + row;
    }
  }
  const out = new Uint8Array(width * height);
  for (let y = 0; y < height; y++) {
    const y0 = Math.max(0, y - r), y1 = Math.min(height - 1, y + r);
    for (let x = 0; x < width; x++) {
      const x0 = Math.max(0, x - r), x1 = Math.min(width - 1, x + r);
      const sum = II[(y1 + 1) * (width + 1) + (x1 + 1)] - II[y0 * (width + 1) + (x1 + 1)]
                - II[(y1 + 1) * (width + 1) + x0] + II[y0 * (width + 1) + x0];
      out[y * width + x] = sum / ((x1 - x0 + 1) * (y1 - y0 + 1)) | 0;
    }
  }
  return out;
}

function localAdaptiveBinary(imgData, window, C) {
  const { data, width, height } = imgData;
  const gray = new Uint8Array(width * height);
  for (let i = 0, p = 0; i < data.length; i += 4, p++) {
    gray[p] = (data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114) | 0;
  }
  let lum = gray;
  for (let pass = 0; pass < 3; pass++) lum = boxBlur(lum, width, height, window); // 3遍box≈高斯
  const out = new Uint8ClampedArray(width * height * 4);
  for (let p = 0, o = 0; p < gray.length; p++, o += 4) {
    const v = gray[p] > lum[p] - C ? 255 : 0;
    out[o] = out[o + 1] = out[o + 2] = v;
    out[o + 3] = 255;
  }
  return new ImageData(out, width, height);
}

/* ---- Otsu 二值化（对比度差/小码回退） ---- */
function otsuThreshold(gray) {
  const hist = new Array(256).fill(0);
  for (let i = 0; i < gray.length; i++) hist[gray[i]]++;
  const total = gray.length;
  let sum = 0;
  for (let t = 0; t < 256; t++) sum += t * hist[t];
  let sumB = 0, wB = 0, maxVar = 0, threshold = 127;
  for (let t = 0; t < 256; t++) {
    wB += hist[t];
    if (wB === 0) continue;
    const wF = total - wB;
    if (wF === 0) break;
    sumB += t * hist[t];
    const mB = sumB / wB, mF = (sum - sumB) / wF;
    const between = wB * wF * (mB - mF) * (mB - mF);
    if (between > maxVar) { maxVar = between; threshold = t; }
  }
  return threshold;
}

/** 灰度 → Otsu 二值 ImageData（QR 专用二值图） */
function binarize(imgData) {
  const { data, width, height } = imgData;
  const gray = new Uint8Array(width * height);
  for (let i = 0, p = 0; i < data.length; i += 4, p++) {
    gray[p] = (data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114) | 0;
  }
  const t = otsuThreshold(gray);
  const out = new Uint8ClampedArray(width * height * 4);
  for (let p = 0, o = 0; p < gray.length; p++, o += 4) {
    const v = gray[p] > t ? 255 : 0;
    out[o] = out[o + 1] = out[o + 2] = v;
    out[o + 3] = 255;
  }
  return new ImageData(out, width, height);
}

/** 在 canvas 上画 img 的区域并取 ImageData（可放大） */
function drawRegion(img, sx, sy, sw, sh, scale) {
  const canvas = document.createElement('canvas');
  canvas.width = Math.max(1, Math.round(sw * scale));
  canvas.height = Math.max(1, Math.round(sh * scale));
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  ctx.imageSmoothingEnabled = true;
  ctx.imageSmoothingQuality = 'high';
  ctx.drawImage(img, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
  return ctx.getImageData(0, 0, canvas.width, canvas.height);
}

function tryJsQR(imgData) {
  const candidates = [
    jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'attemptBoth' }),
  ];
  for (const c of candidates) {
    if (c && c.data && c.data.trim()) return c; // 拒绝空数据的假阳性
  }
  return null;
}

/** zxing 解码（内部自带自适应二值化，专治低对比/小码/偏移码） */
function zxingDecode(imgData) {
  const Z = window.ZXing; // UMD 全局名
  if (!Z) return null;
  const { data, width, height } = imgData;
  const lum = new Uint8ClampedArray(width * height);
  for (let i = 0, p = 0; i < data.length; i += 4, p++) {
    lum[p] = (data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114) | 0;
  }
  try {
    const src = new Z.RGBLuminanceSource(lum, width, height);
    const bm = new Z.BinaryBitmap(new Z.HybridBinarizer(src));
    const r = new Z.QRCodeReader().decode(bm);
    if (r && r.getText && String(r.getText()).trim()) return r.getText();
  } catch (e) {}
  return null;
}

/** 双引擎尝试：jsQR（快）→ zxing（强） */
function decodeDataUrl(imgData) {
  const j = tryJsQR(imgData);
  if (j) return j.data;
  const z = zxingDecode(imgData);
  return z || null;
}

/** cv2 验证过的成功管线：局部自适应二值化 → 双引擎解码 */
function decodeAdaptive(imgData) {
  // 高斯自适应窗口随区域尺寸缩放（cv2 固定 51；区域 1x 时 25，3x 时 40）
  const win = Math.max(15, Math.min(40, Math.round(Math.min(imgData.width, imgData.height) / 16)));
  const bin = localAdaptiveBinary(imgData, win, 10);
  const j = jsQR(bin.data, bin.width, bin.height, { inversionAttempts: 'attemptBoth' });
  if (j && j.data && j.data.trim()) return j.data;
  // 二值图的灰度交给 zxing
  const lum = new Uint8ClampedArray(bin.width * bin.height);
  for (let p = 0, o = 0; p < bin.data.length; p += 4, o++) lum[o] = bin.data[p];
  try {
    const Z = window.ZXing;
    if (Z) {
      const src = new Z.RGBLuminanceSource(lum, bin.width, bin.height);
      const bm = new Z.BinaryBitmap(new Z.HybridBinarizer(src));
      const r = new Z.QRCodeReader().decode(bm);
      if (r && r.getText && String(r.getText()).trim()) return r.getText();
    }
  } catch (e) {}
  return null;
}

function decodeImage(img) {
  setStatus('');
  img.onload = () => {
    const W = img.naturalWidth, H = img.naturalHeight;
    if (!W || !H) return setStatus('图片加载失败');

    // 1) 快速路径：原尺寸（≤1400px）双引擎直解（常规码走这里）
    const k = Math.min(1, 1400 / Math.max(W, H));
    let code = decodeDataUrl(drawRegion(img, 0, 0, W, H, k));
    if (code) return submitCode(code);

    // 2) 滑动窗口扫描：小码/偏移码 —— 4x4 滑动网格（步长 20%，窗口 50%，
    //    保证任意位置/大小的码都能整块落入某个窗口），放大 2x/3x +
    //    cv2 同款局部自适应二值化链路
    const win = 0.5, step = 0.2;
    setStatus('识别中…');
    const nx = Math.ceil((1 - win) / step) + 1;
    const ny = Math.ceil((1 - win) / step) + 1;
    outer:
    for (let gy = 0; gy < ny; gy++) {
      for (let gx = 0; gx < nx; gx++) {
        const sx = Math.min(W * step * gx, W * (1 - win));
        const sy = Math.min(H * step * gy, H * (1 - win));
        const sw = W * win, sh = H * win;
        for (const scale of [2, 3]) {
          const d = drawRegion(img, sx, sy, sw, sh, scale);
          code = decodeAdaptive(d);
          if (code) { submitCode(code); return; }
          code = decodeDataUrl(d);
          if (code) { submitCode(code); return; }
        }
      }
    }
    setStatus('未检测到二维码，请重新截图（确保二维码完整清晰）');
  };
}

/* ---- 提交解析 ---- */
async function submitCode(url) {
  setStatus('解析中…');
  try {
    const resp = await fetch('api.php?action=parse', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'code=' + encodeURIComponent(url),
    });
    const data = await resp.json();
    if (!data.ok) return setStatus('解析失败：' + (data.error || '未知错误'));
    render(data.result);
  } catch (e) {
    setStatus('网络错误：' + e.message);
  }
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c =>
    ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function render(r) {
  myScale = r.scale;
  $('rHeight').textContent = r.height.toFixed(2);
  $('rParams').textContent = `scale ${r.scale} · height ${r.height_raw}`;

  const ob = $('rOutfit');
  ob.innerHTML = '';
  const list = Array.isArray(r.outfit) ? r.outfit : Object.values(r.outfit || {});
  list.forEach(o => {
    const div = document.createElement('div');
    div.className = 'row';
    div.innerHTML = `<span class="slot">${esc(o.cn)}</span>` +
      `<span class="item${o.name === '未知' ? ' unknown' : ''}">${esc(o.name)}</span>`;
    ob.appendChild(div);
  });

  loadLeaderboard();
  $('result').style.display = 'block';
  setStatus('');
}

/* ---- 排行榜（值小=高，第 1 名在最上） ---- */
async function loadLeaderboard() {
  const resp = await fetch('api.php?action=leaderboard');
  const data = await resp.json();
  const tb = $('lb');
  tb.innerHTML = '';
  if (!data.players || !data.players.length) {
    tb.innerHTML = '<tr><td colspan="3" class="empty">暂无记录</td></tr>';
    return;
  }
  data.players.forEach((p, i) => {
    const tr = document.createElement('tr');
    if (myScale !== null && p.scale === myScale) tr.className = 'self';
    const d = (p.updated_at || '').slice(0, 10);
    tr.innerHTML = `<td class="rank">${i + 1}</td><td class="h">${Number(p.height).toFixed(2)}</td>` +
                   `<td class="date">${esc(d)}</td>`;
    tb.appendChild(tr);
  });
}

function setStatus(msg) {
  const el = $('status');
  if (msg === '') { el.style.display = 'none'; el.textContent = ''; }
  else { el.textContent = msg; el.style.display = 'block'; }
}
</script>
</body>
</html>