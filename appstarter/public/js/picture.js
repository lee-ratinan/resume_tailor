// Crops the chosen picture to a square, resizes it to 600x600 and uploads it as WebP.
(() => {
    const SIZE = 600;
    const input = document.getElementById('picture-file');
    const dialog = document.getElementById('crop-dialog');
    const image = document.getElementById('crop-image');
    const save = document.getElementById('crop-save');
    const pickError = document.getElementById('picture-error');
    const cropError = document.getElementById('crop-error');
    let cropper = null;

    input.addEventListener('change', async () => {
        const file = input.files[0];
        input.value = ''; // so the same file can be chosen again
        pickError.textContent = '';
        cropError.textContent = '';
        if (!file) return;
        image.src = URL.createObjectURL(file);
        try {
            await image.decode();
        } catch {
            URL.revokeObjectURL(image.src);
            pickError.textContent = 'This browser cannot open that file. Choose a JPG, PNG or WebP picture.';
            return;
        }
        dialog.showModal();
        cropper = new Cropper(image, { aspectRatio: 1, viewMode: 1, dragMode: 'move', autoCropArea: 1, background: false });
    });

    dialog.addEventListener('close', () => {
        cropper?.destroy();
        cropper = null;
        URL.revokeObjectURL(image.src);
        image.removeAttribute('src');
    });
    document.getElementById('crop-cancel').addEventListener('click', () => dialog.close());
    document.getElementById('crop-rotate').addEventListener('click', () => cropper?.rotate(90));

    save.addEventListener('click', async () => {
        const canvas = cropper?.getCroppedCanvas({ width: SIZE, height: SIZE, fillColor: '#fff', imageSmoothingQuality: 'high' });
        if (!canvas) return;
        save.disabled = true;
        cropError.textContent = '';
        try {
            // Browsers that cannot write WebP return PNG here. The server converts it.
            const blob = await new Promise(done => canvas.toBlob(done, 'image/webp', 0.9));
            const body = new FormData();
            body.append(dialog.dataset.csrfName, dialog.dataset.csrf);
            body.append('picture', blob, 'picture');
            const res = await fetch(dialog.dataset.action, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (!data.url) throw new Error(data.error);
            location.reload();
        } catch (e) {
            cropError.textContent = e instanceof TypeError || e instanceof SyntaxError || !e.message ? 'The picture could not be uploaded. Try again.' : e.message;
            save.disabled = false;
        }
    });
})();
