import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(
  new URL('../../dt-assets/js/shared-functions.js', import.meta.url),
  'utf8',
);
const context = vm.createContext({ URL, window: { wpApiShare: {} } });
vm.runInContext(
  source.slice(
    source.indexOf('window.SHAREDFUNCTIONS = {'),
    source.indexOf('\nlet date_ranges ='),
  ),
  context,
);
const { escapeAndLinkText } = context.window.SHAREDFUNCTIONS;
const link = (url, label = url) =>
  `<a href="${url}" target="_blank">${label}</a>`;

test('escapes markup and links bare and labelled urls', () => {
  assert.equal(
    escapeAndLinkText('<img src=x onerror=alert(1)> "q"'),
    '&lt;img src=x onerror=alert(1)&gt; &quot;q&quot;',
  );
  assert.equal(
    escapeAndLinkText(
      'see [Site <b>](https://a.test/x) or https://b.test/?a=1',
    ),
    `see ${link('https://a.test/x', 'Site &lt;b&gt;')} or ${link('https://b.test/?a=1')}`,
  );
});

test('repeated urls and urls that start with another url stay separate links', () => {
  assert.equal(
    escapeAndLinkText('https://a.test https://a.test/b https://a.test'),
    [
      link('https://a.test'),
      link('https://a.test/b'),
      link('https://a.test'),
    ].join(' '),
  );
  const crafted = 'http://x/onmouseover=innerHTML=textContent//&lt;img/src/';
  const html = escapeAndLinkText(`${crafted} ${crafted}`);
  assert.equal(
    html.match(/<a href="[^"<>]*" target="_blank">[^<>]*<\/a>/g).length,
    2,
  );
  assert.equal(
    html.replace(/<a href="[^"<>]*" target="_blank">[^<>]*<\/a>/g, ''),
    ' ',
  );
});

test('urls with regex characters are linked, and quotes end a url', () => {
  assert.equal(
    escapeAndLinkText('https://en.test/wiki/C++'),
    link('https://en.test/wiki/C++'),
  );
  assert.equal(
    escapeAndLinkText('"https://a.test"'),
    `&quot;${link('https://a.test')}&quot;`,
  );
  assert.equal(escapeAndLinkText(null), '');
});
