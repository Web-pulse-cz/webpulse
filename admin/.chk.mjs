import { parse, compileTemplate, compileScript } from '@vue/compiler-sfc';
import fs from 'fs';
let bad = 0;
for (const f of process.argv.slice(2)) {
  const src = fs.readFileSync(f, 'utf8');
  const { descriptor, errors } = parse(src, { filename: f });
  if (errors.length) { bad++; console.log(f, errors.map(String)); continue; }
  try {
    const s = compileScript(descriptor, { id: 'x', inlineTemplate: true });
  } catch (e) { bad++; console.log(f, String(e).slice(0, 400)); }
}
console.log('checked', process.argv.length - 2, 'bad', bad);
