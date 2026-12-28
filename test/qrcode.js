/* 专项测试：小码/偏移码（333.jpg）+ 回归（code.jpg / 111.jpg / 222.jpg） */
const puppeteer = require('puppeteer-core');
const BASE = 'http://127.0.0.1:8080';
let failures = 0;
const check = (n, c, e) => { c ? console.log(`  PASS  ${n}`) : (failures++, console.log(`  FAIL  ${n}${e ? '  <<< ' + e : ''}`)); };

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    headless: 'new', args: ['--no-sandbox', '--disable-gpu'],
  });
  const page = await browser.newPage();
  await page.setViewport({ width: 480, height: 1000 });
  const errors = [];
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  page.on('console', m => {
    if (m.type() === 'error' && !/status of (400|422)/.test(m.text())) errors.push('console: ' + m.text());
  });

  await page.goto(BASE + '/', { waitUntil: 'networkidle0' });

  async function upload(file) {
    await page.evaluate(() => {
      document.getElementById('result').style.display = 'none'; // 重置，等新结果
    });
    const input = await page.$('#file');
    await input.uploadFile(file);
    // 采样状态，避免静默超时
    for (let t = 0; t < 15; t++) {
      await new Promise(r => setTimeout(r, 2000));
      const st = await page.evaluate(() => ({
        status: document.getElementById('status').textContent,
        sVisible: document.getElementById('status').style.display,
        rVisible: document.getElementById('result').style.display,
      }));
      if (t === 0 || t % 3 === 0) console.log(`    [${file.split(/[\\/]/).pop()} t=${(t+1)*2}s]`, JSON.stringify(st));
      if ((st.sVisible === 'block' && st.status && !/^(解析中…|识别中…)$/.test(st.status)) || st.rVisible === 'block') break;
    }
    await page.waitForFunction(() => {
      const s = document.getElementById('status');
      const r = document.getElementById('result');
      return (s.style.display === 'block' && s.textContent
              && !/^(解析中…|识别中…)$/.test(s.textContent)) || r.style.display === 'block';
    }, { timeout: 30000 });
    await new Promise(r => setTimeout(r, 500));
    return page.evaluate(() => ({
      status: document.getElementById('status').textContent,
      statusVisible: document.getElementById('status').style.display === 'block',
      height: document.getElementById('rHeight').textContent,
      params: document.getElementById('rParams').textContent,
    }));
  }

  console.log('[1] 333.jpg（小码偏移码 → 区域扫描）');
  let r = await upload('D:\\sky\\outfittool\\333.jpg');
  check('识别成功（height=2.94）', r.height === '2.94', 'height=' + r.height + ' status=' + r.status);
  check('scale/height 显示', r.params.includes('-0.093281604'), r.params);

  console.log('[2] code.jpg 回归（快速路径不回归）');
  r = await upload('D:\\sky\\outfittool\\code.jpg');
  check('height=9.54', r.height === '9.54', 'height=' + r.height);

  console.log('[3] 111.jpg 回归（负 scale）');
  r = await upload('D:\\sky\\outfittool\\111.jpg');
  check('height=2.94', r.height === '2.94', 'height=' + r.height);

  console.log('[4] 222.jpg 回归（错误提示）');
  r = await upload('D:\\sky\\outfittool\\222.jpg');
  check('错误可见且有内容', r.statusVisible && r.status.length > 0, JSON.stringify(r.status));

  console.log('[5] 无 JS 报错');
  check('无页面错误', errors.length === 0, errors.join(' | '));

  await browser.close();
  console.log(failures === 0 ? '\nALL PASS' : `\n${failures} FAILURES`);
  process.exit(failures === 0 ? 0 : 1);
})().catch(e => { console.error('TEST CRASH:', e); process.exit(2); });