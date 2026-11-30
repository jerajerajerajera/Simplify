/* A Minecraft MOTD as the server list shows it: the § codes become coloured, styled pieces of text (never HTML).
   Minecraft semantics: a colour code clears bold/italic/…, and formatting carries over the line break.
   Editing a MOTD is the Toolkit's (its own editor). */
(() => {
  const HEX = {
    0: '#000000', 1: '#0000aa', 2: '#00aa00', 3: '#00aaaa', 4: '#aa0000', 5: '#aa00aa', 6: '#ffaa00', 7: '#aaaaaa',
    8: '#555555', 9: '#5555ff', a: '#55ff55', b: '#55ffff', c: '#ff5555', d: '#ff55ff', e: '#ffff55', f: '#ffffff',
  };
  // Bold, italic, underline, strikethrough, obfuscated.
  const FLAGS = ['l', 'o', 'n', 'm', 'k'];
  const DEFAULT_COLOR = '#aaaaaa';
  const plain = () => ({ c: '', l: false, o: false, n: false, m: false, k: false });
  const same = (a, b) => a.c === b.c && FLAGS.every((f) => a[f] === b[f]);
  const chars = (text) => Array.from(String(text ?? ''));

  /** Parse legacy text into lines of { chars, styles }. Formatting carries over the line break, as in Minecraft. */
  function parse(value) {
    const text = chars(String(value ?? '').replace(/\r\n?/g, '\n'));
    const lines = [{ chars: [], styles: [] }];
    let style = plain();
    for (let i = 0; i < text.length; i++) {
      const ch = text[i], next = (text[i + 1] || '').toLowerCase();
      if (ch === '§' && next === 'x' && /^(?:§[0-9a-f]){6}$/i.test(text.slice(i + 2, i + 14).join(''))) {
        style = { ...plain(), c: '#' + text.slice(i + 2, i + 14).filter((_, n) => n % 2).join('').toLowerCase() };
        i += 13;
      } else if (ch === '§' && /^[0-9a-fk-or]$/.test(next)) {
        if (HEX[next]) style = { ...plain(), c: next };
        else if (next === 'r') style = plain();
        else style = { ...style, [next]: true };
        i++;
      } else if (ch === '\n') lines.push({ chars: [], styles: [] });
      else {
        const line = lines[lines.length - 1];
        line.chars.push(ch);
        line.styles.push(style);
      }
    }
    return lines;
  }

  /** Consecutive characters with the same style, ready to render as spans (text only, never HTML). */
  function runs(line) {
    const parts = [];
    line.chars.forEach((ch, i) => {
      const s = line.styles[i], last = parts[parts.length - 1];
      if (last && same(last.s, s)) last.text += ch;
      else parts.push({ s, text: ch });
    });
    return parts.map(({ s, text }) => ({ text, obfuscated: s.k, style: css(s) }));
  }

  function css(s) {
    const decoration = [s.n && 'underline', s.m && 'line-through'].filter(Boolean).join(' ');
    return { color: s.c ? HEX[s.c] || s.c : DEFAULT_COLOR, fontWeight: s.l ? 'bold' : null, fontStyle: s.o ? 'italic' : null, textDecoration: decoration || null };
  }

  window.psMotd = { parse, runs };
})();
