// node tools/pdf/build.js  -> writes assets/downloads/VPS-Global-School-Admission-Form.pdf (needs playwright)
const { chromium } = require('playwright'); const path = require('path');
(async () => { const b = await chromium.launch(); const p = await b.newPage();
  await p.goto('file://' + path.resolve(__dirname, 'admission-form.html')); await p.waitForLoadState('networkidle');
  await p.pdf({ path: path.resolve(__dirname, '../../assets/downloads/VPS-Global-School-Admission-Form.pdf'), format: 'A4', printBackground: true, margin: { top: '12mm', bottom: '12mm', left: '13mm', right: '13mm' } });
  await b.close(); })();
