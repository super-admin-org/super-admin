// Writes the dark version of built stylesheets: node scripts/dark.js [@<file.css> ...] [+<file.css> ...] <to.css>
// The last file gets the dark rules at its end, after its own bright ones. @<file.css> gives dark rules without being changed,
// and +<file.css> is added as it is.
//
// Every rule that sets a colour comes back with a dark colour, for pages with
// <html data-bs-theme="dark">. The condition is inside :where(), so a rule
// keeps its specificity and an application's own stylesheet still wins.
import { existsSync, readFileSync, writeFileSync } from 'fs';
import postcss from 'postcss';

const names = {
  white: [255, 255, 255, 1], black: [0, 0, 0, 1], red: [255, 0, 0, 1], green: [0, 128, 0, 1], blue: [0, 0, 255, 1],
  gray: [128, 128, 128, 1], grey: [128, 128, 128, 1], silver: [192, 192, 192, 1], orange: [255, 165, 0, 1],
  lightgray: [211, 211, 211, 1], lightgrey: [211, 211, 211, 1], whitesmoke: [245, 245, 245, 1], darkgray: [169, 169, 169, 1],
};
const colors = /#[0-9a-f]{3,8}\b|(?:rgb|hsl)a?\((?:[^()]|\([^()]*\))*\)|(?<![-\w.#])(?:white|black|red|green|blue|gr[ae]y|silver|orange|lightgr[ae]y|whitesmoke|darkgray)(?![-\w(])/gi;

function parse(text) {
  const word = text.toLowerCase();
  if (names[word]) return { rgb: names[word].slice(0, 3), alpha: '1' };
  if (word.startsWith('#')) {
    let hex = word.slice(1);
    if (hex.length < 5) hex = [...hex].map((c) => c + c).join('');
    const part = (i) => parseInt(hex.slice(i, i + 2), 16);
    return { rgb: [part(0), part(2), part(4)], alpha: hex.length === 8 ? String(+(part(6) / 255).toFixed(3)) : '1' };
  }
  const match = word.match(/^(rgb|hsl)a?\(\s*([\d.]+)(?:deg)?[\s,]+([\d.]+)%?[\s,]+([\d.]+)%?\s*(?:[,/]\s*(.+?)\s*)?\)$/);
  if (!match) return null;
  const n = [+match[2], +match[3], +match[4]];
  return { rgb: match[1] === 'rgb' ? n : fromHsl(n[0], n[1] / 100, n[2] / 100), alpha: match[5] ?? '1' };
}

function toHsl([r, g, b]) {
  r /= 255; g /= 255; b /= 255;
  const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min, l = (max + min) / 2;
  if (!d) return [220, 0, l];
  const s = d / (1 - Math.abs(2 * l - 1));
  const h = max === r ? ((g - b) / d + 6) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
  return [h * 60, s, l];
}

function fromHsl(h, s, l) {
  const a = s * Math.min(l, 1 - l);
  return [0, 8, 4].map((n) => { const k = (n + h / 30) % 12; return Math.round(255 * (l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1)))); });
}

const clamp = (n, low, high) => Math.min(high, Math.max(low, n));
// How colourful a colour looks: hsl calls #f1f5f9 as saturated as a button.
const chroma = ([r, g, b]) => (Math.max(r, g, b) - Math.min(r, g, b)) / 255;

const dark = {
  // White pages and cards become slate; pale tints keep their hue; buttons and the sidebar stay.
  surface(rgb, alpha) {
    const [h, s, l] = toHsl(rgb), c = chroma(rgb);
    if (l > 0.72 && alpha < 0.25) return { rgb, alpha: Math.min(alpha, 0.1) };
    if (c < 0.09) {
      if (l < 0.4) return { rgb, alpha };
      return { rgb: fromHsl(217, 0.33, clamp(0.17 + (1 - l) * 0.75, 0.17, 0.4)), alpha };
    }
    if (l > 0.72) return { rgb: fromHsl(h, clamp(s, 0.3, 0.6), 0.2), alpha };
    return { rgb, alpha };
  },
  // Dark text becomes light, and text that is light already stays.
  text(rgb, alpha) {
    const [h, s, l] = toHsl(rgb), c = chroma(rgb);
    if (l >= 0.75) return { rgb, alpha };
    if (c < 0.2 && s < 0.6) return { rgb: fromHsl(215, 0.22, clamp(1 - l * 0.72, 0.68, 0.95)), alpha };
    return { rgb: fromHsl(h, clamp(s, 0, 0.92), clamp(1.12 - l * 0.8, 0.7, 0.8)), alpha };
  },
  line(rgb, alpha) {
    const [h, s, l] = toHsl(rgb), c = chroma(rgb);
    if (l > 0.72 && alpha < 0.25) return { rgb, alpha };
    if (c < 0.12) {
      if (l <= 0.4) return { rgb, alpha };
      const most = l > 0.72 ? 0.2 : 0.4;
      return { rgb: [148, 163, 184], alpha: Math.min(alpha, most), scale: most };
    }
    if (l > 0.72) return { rgb: fromHsl(h, clamp(s, 0.3, 0.6), 0.35), alpha };
    return { rgb, alpha };
  },
  shadow(rgb, alpha) {
    const l = toHsl(rgb)[2];
    if (l > 0.72 && alpha > 0.25) return { rgb: [148, 163, 184], alpha: 0.12 };
    return chroma(rgb) < 0.12 && l < 0.3 ? { rgb: [0, 0, 0], alpha: Math.min(1, alpha * 2.5) } : { rgb, alpha };
  },
};

function convert(value, kind) {
  // Images inside url() keep their colours; they are middle grey.
  return value.split(/(url\((?:"[^"]*"|'[^']*'|[^)]*)\))/).map((piece, i) => (i % 2 ? piece : piece.replace(colors, (text) => {
    const color = parse(text);
    if (!color) return text;
    const fixed = Number(color.alpha);
    const next = dark[kind](color.rgb, Number.isNaN(fixed) ? 1 : fixed);
    return `rgb(${next.rgb.join(' ')} / ${Number.isNaN(fixed) ? (next.scale ? `calc(${color.alpha} * ${next.scale})` : color.alpha) : +next.alpha.toFixed(3)})`;
  }))).join('');
}

function kindOf(prop) {
  if (/^--tw-(gradient|bg)/.test(prop) || /^background/.test(prop) || /^--.*(bg|surface|background)/.test(prop)) return 'surface';
  if (/^(color|fill|stroke|caret-color|-webkit-text-fill-color|text-decoration(-color)?)$/.test(prop) || (/^--.*(text|link|color|muted|heading)$/.test(prop) && !/border/.test(prop))) return 'text';
  if (/^(border|outline|column-rule)/.test(prop) || /^--tw-ring|^--.*border/.test(prop)) return 'line';
  if (/shadow$/.test(prop) || prop === '--tw-shadow-colored') return 'shadow';
  return null;
}

// The parts of a value; what stands in brackets stays together.
function words(value) {
  const found = [''];
  let depth = 0;
  for (const letter of value) {
    depth += letter === '(' ? 1 : letter === ')' ? -1 : 0;
    if (letter === ' ' && !depth) found.push(''); else found[found.length - 1] += letter;
  }
  return found;
}

const shapes = /^(border-(radius|width|style|spacing|collapse|image)|border-(top|right|bottom|left)-(width|style)|border-(top|bottom)-(left|right)-radius|outline-(offset|width|style)|background-(clip|origin))/;
const keyword = /^(transparent|currentcolor|inherit|initial|unset|none|0)$/i;

function declare(decl) {
  const kind = kindOf(decl.prop);
  if (!kind || shapes.test(decl.prop)) return null;
  // The knob of a switch stays white.
  if (kind === 'surface' && /::?(after|before)\b/.test(decl.parent.selector) && /^(#fff|white)$/i.test(decl.value)) return null;
  const important = decl.important ? { important: true } : {};
  const value = convert(decl.value, kind);
  if (/^(border|outline)(-(top|right|bottom|left))?$/.test(decl.prop)) {
    const color = words(value).find((word) => /^(rgb|var|color-mix)\(|^(transparent|currentcolor|inherit)$/i.test(word));
    return color ? { prop: `${decl.prop}-color`, value: color, ...important } : null;
  }
  // A rule that only repeats a shape has nothing dark to say, but one that
  // resets a colour must stay behind the rules it resets.
  if (value === decl.value && !/^(background|color|fill|stroke)/.test(decl.prop) && !keyword.test(value) && !/var\(|rgb/.test(value)) return null;
  return { prop: decl.prop, value, ...important };
}

function scope(selector) {
  const on = ':where([data-bs-theme=dark])';
  const root = selector.match(/^(html|:root)(?![-\w])/);
  return root ? selector.replace(root[0], root[0] + on) : `${on} ${selector}`;
}

const mark = '/* Dark colours, written by scripts/dark.js. */';
const read = (file) => readFileSync(file, 'utf8').split(mark)[0].trimEnd();
const files = process.argv.slice(2);
const named = (sign) => files.filter((file) => file.startsWith(sign)).map((file) => file.slice(1));
const to = files.find((file) => !/^[@+]/.test(file));
const bright = existsSync(to) ? read(to) : '';
const own = named('+').map(read);
const out = postcss.root();
for (const text of [...named('@').map(read), bright]) {
  const css = postcss.parse(text);
  css.walkAtRules((rule) => { if (/keyframes$|^font-face$|^charset$|^import$|^print$/.test(rule.name) || (rule.name === 'media' && /print/.test(rule.params))) rule.remove(); });
  css.walkComments((comment) => { comment.remove(); });
  css.walkDecls((decl) => {
    const next = declare(decl);
    if (next) decl.replaceWith(postcss.decl(next)); else decl.remove();
  });
  css.walkRules((rule) => { if (rule.nodes.length) rule.selectors = rule.selectors.map(scope); else rule.remove(); });
  css.walkAtRules((rule) => { if (!rule.nodes?.length) rule.remove(); });
  out.append(css.nodes);
}
out.walk((node) => { node.raws = node.type === 'decl' ? { between: ':' } : { before: '', between: '', after: '', semicolon: false }; if (node.type === 'atrule') node.raws.afterName = ' '; });
const text = out.nodes.map(String).join('\n');
writeFileSync(to, `${bright ? `${bright}\n` : ''}${mark}\n:root[data-bs-theme=dark]{color-scheme:dark}\n${[text, ...own].join('\n')}\n`);
if (text.split('(').length !== text.split(')').length) throw new Error(`${to}: a bracket is missing, so browsers would skip rules.`);
console.log(`${to}: ${(text.length / 1024).toFixed(0)} KB of dark rules`);
