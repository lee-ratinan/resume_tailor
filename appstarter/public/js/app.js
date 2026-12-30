// Ask before deleting.
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
});

// Warn before leaving a form with unsaved changes, and block double submits.
document.querySelectorAll('form[data-guard]').forEach(form => {
    let changed = false;
    const warn = e => { if (changed) e.preventDefault(); };
    form.addEventListener('input', () => { changed = true; });
    addEventListener('beforeunload', warn);
    form.addEventListener('submit', e => {
        changed = false;
        if (form.dataset.sent) { e.preventDefault(); return; }
        form.dataset.sent = '1';
        const description = form.elements.description;
        if (form.dataset.busy && description && !description.value.trim()) e.submitter.textContent = form.dataset.busy;
    });
});
// Coming back with the Back button restores the page as it was left.
addEventListener('pageshow', e => { if (e.persisted) document.querySelectorAll('form[data-sent]').forEach(f => delete f.dataset.sent); });

document.querySelector('[data-print]')?.addEventListener('click', () => print());

document.querySelector('[data-copy]')?.addEventListener('click', async e => {
    const text = document.getElementById(e.currentTarget.dataset.copy);
    const status = document.getElementById('copy-status');
    let copied = true;
    try {
        await navigator.clipboard.writeText(text.value);
    } catch { // no clipboard access, for example over plain http from another device
        text.focus();
        text.select();
        copied = document.execCommand('copy');
    }
    status.textContent = copied ? 'Copied. Paste it into your AI chat.' : 'Could not copy. The text is selected: copy it with your keyboard.';
});

const tailor = document.getElementById('tailor-form');
tailor?.addEventListener('submit', async e => {
    e.preventDefault();
    const button = tailor.querySelector('button');
    const status = document.getElementById('tailor-status');
    button.disabled = true;
    button.textContent = 'Tailoring…';
    status.textContent = 'This usually takes a minute or two. Keep this page open.';
    try {
        const res = await fetch(tailor.action, { method: 'POST', body: new FormData(tailor), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (data.url) { location.href = data.url; return; }
        status.textContent = data.error || 'Something went wrong. Reload the page and try again.';
    } catch {
        status.textContent = 'The connection was lost. Reload the page: if the resume was finished, it is listed below.';
    }
    button.disabled = false;
    button.textContent = 'Tailor my resume';
});
