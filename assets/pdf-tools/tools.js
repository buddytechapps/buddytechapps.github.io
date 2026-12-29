(() => {
  'use strict';
  const mode = document.body.dataset.pdfTool;
  if (!mode) return;
  const $ = id => document.getElementById(id);
  const input = $('pdf-input'), drop = $('dropzone'), list = $('file-list'), status = $('status');
  const form = $('pdf-form'), run = $('run'), clear = $('clear'), pages = $('pages');
  const output = $('output'), download = $('download'), details = $('output-details');
  const maxBytes = 75 * 1024 * 1024, maxPages = 500, maxFiles = 20;
  let files = [], busy = false, url = null;
  const size = bytes => bytes < 1024 * 1024 ? Math.max(1, Math.round(bytes / 1024)) + ' KB' : (bytes / (1024 * 1024)).toFixed(1) + ' MB';
  const safeName = name => name.replace(/\.pdf$/i, '').replace(/[^a-zA-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 64) || 'document';
  function say(message, error = false) {
    status.textContent = message;
    status.classList.toggle('error', error);
    status.setAttribute('role', error ? 'alert' : 'status');
  }
  function invalidate() {
    if (url) URL.revokeObjectURL(url);
    url = null; output.hidden = true; download.removeAttribute('href');
  }
  function controls() {
    input.disabled = busy; clear.disabled = busy || !files.length;
    if (pages) pages.disabled = busy;
    run.disabled = busy || files.length < (mode === 'merge' ? 2 : 1) || !window.PDFLib || (mode === 'split' && !window.fflate);
    form.setAttribute('aria-busy', String(busy));
    drop.classList.toggle('disabled', busy);
    list.querySelectorAll('button').forEach(b => { b.disabled = busy || b.dataset.boundary === 'true'; });
  }
  function render() {
    list.replaceChildren();
    files.forEach((entry, index) => {
      const li = document.createElement('li'); li.className = 'file-row';
      const info = document.createElement('div'); info.className = 'file-info';
      const filename = document.createElement('strong'); filename.textContent = entry.file.name;
      const meta = document.createElement('span'); meta.textContent = entry.doc.getPageCount() + ' pages · ' + size(entry.file.size);
      info.append(filename, meta);
      const actions = document.createElement('div'); actions.className = 'file-actions';
      function action(label, text, handler, boundary = false) {
        const button = document.createElement('button'); button.type = 'button'; button.className = 'mini-button';
        button.textContent = text; button.setAttribute('aria-label', label); button.title = label;
        if (boundary) button.dataset.boundary = 'true';
        button.addEventListener('click', () => { invalidate(); handler(); render(); say('Files updated.'); });
        actions.append(button);
      }
      if (mode === 'merge') {
        action('Move ' + entry.file.name + ' up', '↑', () => { [files[index-1], files[index]] = [files[index], files[index-1]]; }, index === 0);
        action('Move ' + entry.file.name + ' down', '↓', () => { [files[index+1], files[index]] = [files[index], files[index+1]]; }, index === files.length - 1);
      }
      action('Remove ' + entry.file.name, 'Remove', () => files.splice(index, 1));
      li.append(info, actions); list.append(li);
    });
    $('selected-summary').textContent = files.length ? files.length + (files.length === 1 ? ' file' : ' files') + ' · ' + files.reduce((s, f) => s + f.doc.getPageCount(), 0) + ' pages' : 'No files selected';
    controls();
  }
  function errorText(error) {
    if (/encrypted|password/i.test(String(error.message))) return 'Password-protected or encrypted PDFs are not supported. Select an authorised unencrypted copy.';
    return 'This PDF could not be read or processed. Check that it opens normally and try a smaller or unprotected file.';
  }
  async function add(fileList) {
    if (busy || !fileList.length) return;
    if (!window.PDFLib) { say('The PDF engine could not load. Refresh this page and try again.', true); return; }
    invalidate(); busy = true; controls(); say('Reading PDFs locally…');
    const incoming = Array.from(fileList), errors = [];
    if (mode !== 'merge' && incoming.length !== 1) { busy = false; controls(); say('Please choose one PDF at a time.', true); return; }
    const next = mode === 'merge' ? files.slice() : [];
    for (const file of incoming) {
      if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') { errors.push(file.name + ': not a PDF.'); continue; }
      if (!file.size || next.length >= maxFiles || next.reduce((s, f) => s + f.file.size, 0) + file.size > maxBytes) { errors.push(file.name + ': empty file or file-size/count limit reached.'); continue; }
      try {
        const doc = await PDFLib.PDFDocument.load(await file.arrayBuffer(), { updateMetadata: false });
        const count = doc.getPageCount();
        if (!count || next.reduce((s, f) => s + f.doc.getPageCount(), 0) + count > maxPages) { errors.push(file.name + ': page limit reached or PDF has no pages.'); continue; }
        next.push({ file, doc });
      } catch (e) { errors.push(file.name + ': ' + errorText(e)); }
    }
    if (next.length || mode === 'merge') files = next;
    busy = false; render();
    say(errors.length ? errors.join(' ') : 'Ready. Choose your settings, then process the PDF.', errors.length > 0);
  }
  function range(text, count) {
    const value = text.trim();
    if (!value) throw new Error('Enter page numbers or ranges, for example 1, 3-5.');
    const result = [], seen = new Set();
    for (const part of value.split(',')) {
      const m = /^\s*(\d+)\s*(?:-\s*(\d+)\s*)?$/.exec(part);
      if (!m) throw new Error('Use comma-separated page numbers or ranges, for example 1, 3-5.');
      const from = Number(m[1]), to = Number(m[2] || m[1]);
      if (!Number.isSafeInteger(from) || !Number.isSafeInteger(to) || from < 1 || to < from || to > count) throw new Error('Enter valid page numbers between 1 and ' + count + '.');
      for (let n = from; n <= to; n++) {
        if (seen.has(n)) throw new Error('Each page may be selected only once. Remove overlapping or repeated ranges.');
        seen.add(n); result.push(n - 1);
      }
    }
    return result;
  }
  async function copy(doc, indices) {
    const result = await PDFLib.PDFDocument.create();
    for (const page of await result.copyPages(doc, indices)) result.addPage(page);
    return result.save();
  }
  async function process() {
    if (busy || run.disabled) return;
    invalidate(); busy = true; controls(); say('Processing your documents on this device…');
    // Let the busy state render before CPU-intensive PDF operations.
    await new Promise(resolve => requestAnimationFrame(() => setTimeout(resolve, 0)));
    try {
      let bytes, filename, mime = 'application/pdf', description;
      if (mode === 'merge') {
        const doc = await PDFLib.PDFDocument.create();
        for (const entry of files) for (const page of await doc.copyPages(entry.doc, entry.doc.getPageIndices())) doc.addPage(page);
        description = doc.getPageCount() + ' pages · PDF'; bytes = await doc.save(); filename = 'merged.pdf';
      } else {
        const { file, doc } = files[0], count = doc.getPageCount(), base = safeName(file.name);
        if (mode === 'split') {
          const n = Number(pages.value);
          if (!Number.isInteger(n) || n < 1 || n >= count) throw new Error('Enter a whole number of pages per file from 1 to ' + Math.max(1, count - 1) + '. A one-page PDF cannot be split.');
          const parts = Math.ceil(count / n);
          if (parts > 200) throw new Error('Choose more pages per file to create at most 200 PDFs.');
          const archive = {};
          for (let start = 0; start < count; start += n) {
            const end = Math.min(start + n, count);
            archive[base + '-pages-' + (start + 1) + '-' + end + '.pdf'] = await copy(doc, Array.from({length: end - start}, (_, i) => i + start));
          }
          bytes = fflate.zipSync(archive, { level: 0 }); filename = base + '-split.zip'; mime = 'application/zip'; description = parts + ' PDF files · ZIP archive';
        } else {
          const selected = range(pages.value, count);
          let indices = selected;
          if (mode === 'delete') {
            const remove = new Set(selected);
            indices = doc.getPageIndices().filter(n => !remove.has(n));
            if (!indices.length) throw new Error('At least one page must remain in the document.');
          }
          bytes = await copy(doc, indices); filename = base + (mode === 'delete' ? '-edited.pdf' : '-extracted.pdf'); description = indices.length + ' pages · PDF';
        }
      }
      url = URL.createObjectURL(new Blob([bytes], {type:mime})); download.href = url; download.download = filename;
      download.textContent = mime === 'application/zip' ? 'Download ZIP' : 'Download PDF';
      details.textContent = description + ' · ' + size(bytes.byteLength); output.hidden = false;
      say('Done. Your new file is ready to download.'); download.focus();
    } catch (e) {
      const valid = /^(Enter|Use|Each|Choose|At least)/.test(e.message);
      say(valid ? e.message : errorText(e), true);
    } finally { busy = false; controls(); }
  }
  input.addEventListener('change', () => { const picked = Array.from(input.files); input.value = ''; add(picked); });
  drop.addEventListener('dragover', e => { e.preventDefault(); if (!busy) drop.classList.add('dragging'); });
  drop.addEventListener('dragleave', () => drop.classList.remove('dragging'));
  drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('dragging'); add(e.dataTransfer.files); });
  clear.addEventListener('click', () => { files = []; invalidate(); render(); say('Files cleared from this page.'); });
  if (pages) pages.addEventListener('input', invalidate);
  form.addEventListener('submit', e => { e.preventDefault(); process(); });
  window.addEventListener('pagehide', invalidate);
  render();
  if (!window.PDFLib || (mode === 'split' && !window.fflate)) say('The local PDF engine did not load. Refresh this page to try again.', true);
})();
