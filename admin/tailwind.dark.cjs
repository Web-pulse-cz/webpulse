/**
 * Tmavý mód bez přepisování šablon.
 *
 * Šedé (slate-*) a primary jsou CSS proměnné, které .dark otočí ve style.css.
 * Tento plugin doplní pravidla pro třídy s pevnými barvami, které se v šablonách
 * používají jako světlé podklady: bg-white, barevné bg-*-50/100/200, tmavé texty
 * text-*-700/800/900 a světlé obrysy. V tmavém módu z nich udělá průhledný nádech
 * barvy a světlý text.
 */
const plugin = require('tailwindcss/plugin');

const FAMILIES = [
  'red',
  'orange',
  'amber',
  'yellow',
  'lime',
  'green',
  'emerald',
  'teal',
  'cyan',
  'sky',
  'blue',
  'indigo',
  'violet',
  'purple',
  'fuchsia',
  'pink',
  'rose',
];

function rgba(hex, alpha) {
  const h = hex.replace('#', '');
  const n = parseInt(h.length === 3 ? h.replace(/(.)/g, '$1$1') : h, 16);
  return `rgb(${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255} / ${alpha})`;
}

module.exports = plugin(({ addBase, theme }) => {
  const rules = {};
  const add = (selectors, decl) => {
    rules[selectors.map((s) => `.dark ${s}`).join(',\n')] = decl;
  };

  for (const c of FAMILIES) {
    const base = theme(`colors.${c}.500`);
    const light = theme(`colors.${c}.300`);
    const mid = theme(`colors.${c}.400`);
    if (!base) continue;

    add([`.bg-${c}-50`, `.hover\\:bg-${c}-50:hover`, `.bg-${c}-50\\/40`, `.bg-${c}-50\\/70`], {
      backgroundColor: rgba(base, 0.12),
    });
    add([`.bg-${c}-100`, `.hover\\:bg-${c}-100:hover`], { backgroundColor: rgba(base, 0.18) });
    add([`.bg-${c}-200`], { backgroundColor: rgba(base, 0.28) });
    add([`.text-${c}-700`, `.text-${c}-800`, `.text-${c}-900`, `.hover\\:text-${c}-700:hover`], {
      color: light,
    });
    add([`.text-${c}-600`, `.hover\\:text-${c}-600:hover`], { color: mid });
    add([`.ring-${c}-100`, `.ring-${c}-200`, `.ring-${c}-300`], {
      '--tw-ring-color': rgba(base, 0.35),
    });
    add([`.border-${c}-100`, `.border-${c}-200`, `.border-${c}-300`], {
      borderColor: rgba(base, 0.35),
    });
  }

  // Bílé plochy (karty, tabulky, dialogy, pole) → plocha tmavého módu
  add(['.bg-white', `.hover\\:bg-white:hover`, `.focus\\:bg-white:focus`], {
    backgroundColor: 'rgb(var(--color-surface))',
  });

  // Tmavé překryvy (pozadí dialogů) zůstávají tmavé – šedá škála se jinak otočí
  add(['[class*="bg-slate-900/"]', '[class*="bg-slate-950/"]'], {
    backgroundColor: 'rgb(0 0 0 / 0.55)',
  });

  // Inverzní prvky (tmavá pilulka s bílým textem) jsou v tmavém módu světlé → tmavý text
  add([':is(.bg-slate-700, .bg-slate-800, .bg-slate-900).text-white'], {
    color: 'rgb(var(--color-neutral-50))',
  });

  // Pole formulářů z @tailwindcss/forms mají v základu bílé pozadí
  add(
    [
      ":is([type='text'], [type='email'], [type='url'], [type='password'], [type='number'], [type='date'], [type='datetime-local'], [type='month'], [type='search'], [type='tel'], [type='time'], [type='week'], [multiple], textarea, select)",
      ":is([type='checkbox'], [type='radio']):not(:checked)",
    ],
    { backgroundColor: 'rgb(var(--color-surface))', borderColor: 'rgb(var(--color-neutral-300))' },
  );

  addBase(rules);
});
