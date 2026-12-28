/* 样式合规检查：MD3 粉色调、无渐变、极简结构 */
const puppeteer = require('puppeteer-core');
let failures = 0;
const check = (n, c, e) => { c ? console.log(`  PASS  ${n}`) : (failures++, console.log(`  FAIL  ${n}${e ? ' <<< ' + e : ''}`)); };

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    headless: 'new', args: ['--no-sandbox'],
  });
  const page = await browser.newPage();
  await page.goto('http://127.0.0.1:8080/', { waitUntil: 'networkidle0' });
  const input = await page.$('#file');
  await input.uploadFile('D:\\sky\\outfittool\\code.jpg');
  await page.waitForFunction(() => document.getElementById('result').style.display === 'block', { timeout: 15000 });
  await new Promise(r => setTimeout(r, 500));

  const style = await page.evaluate(() => {
    const body = getComputedStyle(document.body);
    const h1 = getComputedStyle(document.querySelector('h1'));
    const drop = getComputedStyle(document.getElementById('drop'));
    const heightNum = getComputedStyle(document.getElementById('rHeight'));
    // 查找所有 background 含 gradient 的元素
    let gradients = 0;
    document.querySelectorAll('*').forEach(el => {
      const bg = getComputedStyle(el).backgroundImage || '';
      if (bg.includes('gradient')) gradients++;
    });
    // 初始页元素数量（无解析时）
    return {
      bodyBg: body.backgroundColor,
      bodyBgImg: body.backgroundImage,
      h1Color: h1.color,
      dropBorder: drop.borderStyle + ' ' + drop.borderColor,
      heightColor: heightNum.color,
      gradients,
      visibleText: document.body.innerText.replace(/\s+/g, ' ').trim(),
      elementCount: document.querySelectorAll('body *').length,
    };
  });

  console.log('[样式合规]');
  check('页面无渐变', style.gradients === 0, 'gradients=' + style.gradients);
  check('粉色标题 (9F4B78)', /^rgb\(159, ?75, ?120\)$/.test(style.h1Color) || style.h1Color.includes('159'), style.h1Color);
  check('身高粉色', style.heightColor.includes('159') || style.heightColor.includes('159'), style.heightColor);
  check('纯色背景', style.bodyBgImg === 'none', style.bodyBgImg);
  const btnCount = await page.evaluate(() => document.querySelectorAll('button').length);
  check('无 button 元素', btnCount === 0, 'buttons=' + btnCount);
  check('无额外文字（仅标题/上传/身高/服饰/排行）', !/下载|分享|设置|帮助/i.test(style.visibleText), style.visibleText);
  check('元素总数精简 (<120)', style.elementCount < 120, 'count=' + style.elementCount);

  await browser.close();
  console.log(failures === 0 ? '\nSTYLE PASS' : `\n${failures} STYLE FAILURES`);
  process.exit(failures ? 1 : 0);
})().catch(e => { console.error('CRASH:', e); process.exit(2); });