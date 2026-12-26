// node tools/pdf/build-guide.js docs/guide.html docs/How-to-use-the-VPS-portal.pdf
const { chromium } = require('playwright'); const path = require('path');
(async () => { const b = await chromium.launch(); const p = await b.newPage();
  await p.goto('file://' + path.resolve(process.argv[2])); await p.waitForLoadState('networkidle');
  await p.pdf({ path: path.resolve(process.argv[3]), format: 'A4', printBackground: true, margin: { top: '14mm', bottom: '14mm', left: '14mm', right: '14mm' } }); await b.close(); })();
