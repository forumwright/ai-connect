// The pages work without this. With it: copying the address, and "Try it", which asks the way an app does.
const words = JSON.parse(document.getElementById('ai-words')?.innerHTML ?? '{}');
const line = (ok, text) => {
  const li = document.getElementById(ok ? 'ai-yes' : 'ai-no').content.firstElementChild.cloneNode(true);
  li.lastElementChild.textContent = text;
  return li;
};

// A yes counts once, so a double click mustn't be two.
document.addEventListener('submit', (e) => {
  if (!e.target.matches('[data-ai-once]')) return;
  if (e.target.dataset.aiOnce) e.preventDefault();
  e.target.dataset.aiOnce = 'sent';
});
addEventListener('pageshow', () => document.querySelectorAll('[data-ai-once]').forEach((f) => { f.dataset.aiOnce = ''; }));

document.addEventListener('click', async (e) => {
  const copy = e.target.closest('[data-ai-copy]');
  if (copy) {
    try { await navigator.clipboard.writeText(copy.dataset.aiCopy); } catch { copy.previousElementSibling.select(); return; }
    const was = copy.lastChild.textContent;
    copy.lastChild.textContent = copy.dataset.aiCopied;
    setTimeout(() => { copy.lastChild.textContent = was; }, 2000);
    return;
  }
  const button = e.target.closest('[data-ai-try]');
  if (!button) return;
  const out = button.closest('section').querySelector('.ai-tried');
  const ask = (at, key, method, params = {}) => fetch(at, {
    method: 'POST', credentials: 'omit', headers: { 'Content-Type': 'application/json', Accept: 'application/json', Authorization: `Bearer ${key}` },
    body: JSON.stringify({ jsonrpc: '2.0', id: 1, method, params }),
  });
  button.disabled = true;
  out.hidden = false;
  out.replaceChildren(Object.assign(document.createElement('li'), { textContent: words.trying }));
  const lines = [];
  try {
    const got = await fetch(button.dataset.aiTry, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
    if (!got.ok) throw new Error(String(got.status));
    const { at, key } = await got.json();
    const list = await ask(new URL(new URL(at).pathname, location.origin), key, 'tools/list');
    lines.push(line(true, words.found), line(list.ok, words.key));
    if (list.ok) {
      const { result } = await list.json();
      const { result: said } = await (await ask(new URL(new URL(at).pathname, location.origin), key, 'tools/call', { name: 'about_community', arguments: {} })).json();
      lines.push(said.isError ? line(false, `${words.no}: ${said.content[0].text}`) : line(true, words.reads));
      lines.push(line(result.tools.every((t) => t.annotations.destructiveHint === false && !/publish|post|send|delete/.test(t.name)), words.publish));
    }
  } catch { lines.push(line(false, words.net)); }
  out.replaceChildren(...lines);
  button.disabled = false;
});
