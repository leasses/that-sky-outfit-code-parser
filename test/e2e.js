/* 浏览器端到端测试：真实 Edge 渲染 + 交互（v2：负数参数/新格式/错误提示/排序） */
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
    // 预期内的 400（无效码被 API 拒绝）不算错误
    if (m.type() === 'error' && !/status of 400/.test(m.text())) errors.push('console: ' + m.text());
  });

  console.log('[1] 初始状态');
  await page.goto(BASE + '/', { waitUntil: 'networkidle0' });
  const init = await page.evaluate(() => ({
    resultHidden: getComputedStyle(document.getElementById('result')).display === 'none',
    statusHidden: getComputedStyle(document.getElementById('status')).display === 'none',
  }));
  check('结果区隐藏', init.resultHidden);
  check('初始无错误提示', init.statusHidden);

  console.log('[2] 上传 code.jpg（国服老格式）');
  let input = await page.$('#file');
  await input.uploadFile('D:\\sky\\outfittool\\code.jpg');
  await page.waitForFunction(() => document.getElementById('result').style.display === 'block', { timeout: 15000 });
  await new Promise(r => setTimeout(r, 600));
  let r = await page.evaluate(() => ({
    height: document.getElementById('rHeight').textContent,
    params: document.getElementById('rParams').textContent,
    formula: document.querySelector('.formula').textContent,
    outfitRows: document.querySelectorAll('#rOutfit .row').length,
    lb: [...document.querySelectorAll('#lb tr')].map(tr => tr.innerText.trim().replace(/\s+/g, ' ')),
    self: document.querySelector('#lb tr.self')?.innerText.trim().replace(/\s+/g, ' ') ?? null,
  }));
  check('身高 9.54', r.height === '9.54', r.height);
  check('显示 scale 与 height', r.params.includes('0.019448696') && r.params.includes('-0.7'), r.params);
  check('公式小字', r.formula.includes('7.6') && r.formula.includes('scale'), r.formula);
  check('服饰 10 行', r.outfitRows === 10, 'rows=' + r.outfitRows);
  check('排行榜 1 行', r.lb.length === 1, JSON.stringify(r.lb));
  check('自己第 1', r.self && r.self.startsWith('1'), r.self);

  console.log('[3] 上传 111.jpg（新国际服格式，负 scale）');
  input = await page.$('#file');
  await input.uploadFile('D:\\sky\\outfittool\\111.jpg');
  await page.waitForFunction(() => {
    const el = document.getElementById('rHeight');
    return el.textContent !== '9.54' && el.textContent !== '--';
  }, { timeout: 15000 });
  await new Promise(r2 => setTimeout(r2, 600));
  r = await page.evaluate(() => ({
    height: document.getElementById('rHeight').textContent,
    params: document.getElementById('rParams').textContent,
    outfit: [...document.querySelectorAll('#rOutfit .row')].map(x => x.innerText.trim()),
    lb: [...document.querySelectorAll('#lb tr')].map(tr => tr.innerText.trim().replace(/\s+/g, ' ')),
    self: document.querySelector('#lb tr.self')?.innerText.trim().replace(/\s+/g, ' ') ?? null,
  }));
  check('负 scale 解析 height=2.94', r.height === '2.94', r.height);
  check('params 含负 scale/正 height', r.params.includes('-0.093281604') && r.params.includes('1.8098817'), r.params);
  check('身体=Body_AP31WorkerDress', r.outfit.some(x => x.includes('Body_AP31WorkerDress')), JSON.stringify(r.outfit));
  check('发型=Hair_MischiefCat', r.outfit.some(x => x.includes('Hair_MischiefCat')));
  check('2 人榜，本人第 1（值小=高）', r.lb.length === 2 && r.self && r.self.startsWith('1'), JSON.stringify(r.lb) + ' self=' + r.self);
  check('9.54 排第 2', r.lb[1] && r.lb[1].startsWith('2') && r.lb[1].includes('9.54'), r.lb[1]);

  console.log('[4] 上传 222.jpg（无效码）→ 错误可见');
  input = await page.$('#file');
  await input.uploadFile('D:\\sky\\outfittool\\222.jpg');
  await page.waitForFunction(() => document.getElementById('status').style.display === 'block', { timeout: 15000 });
  await new Promise(r2 => setTimeout(r2, 400));
  const err = await page.evaluate(() => ({
    text: document.getElementById('status').textContent,
    visible: getComputedStyle(document.getElementById('status')).display !== 'none',
  }));
  check('错误信息可见', err.visible, 'hidden');
  check('错误内容明确', err.text.includes('无效') || err.text.includes('二维码') || err.text.includes('造型码'), err.text);

  console.log('[5] 无 JS 报错');
  check('无页面错误', errors.length === 0, errors.join(' | '));

  console.log('[6] 截图');
  await page.screenshot({ path: 'D:\\sky\\outfittool\\test\\final.png', fullPage: true });

  await browser.close();
  console.log(failures === 0 ? '\nALL PASS' : `\n${failures} FAILURES`);
  process.exit(failures === 0 ? 0 : 1);
})().catch(e => { console.error('TEST CRASH:', e); process.exit(2); });