(() => {
    const megabyte = 1024 * 1024;

    async function optimize(file) {
        const url = URL.createObjectURL(file);
        try {
            const image = new Image();
            image.src = url;
            await image.decode();

            const scale = Math.min(1, 1800 / Math.max(image.naturalWidth, image.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, file.type, 0.85));
            if (!blob || blob.type !== file.type) throw new Error();
            if (blob.size >= file.size) return file;

            return new File([blob], file.name, { type: file.type, lastModified: file.lastModified });
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    for (const form of document.querySelectorAll('form[data-management-photos]')) {
        const pending = new Map();
        const lockedButtons = new Set();

        function updateButtons() {
            if (pending.size) {
                for (const button of form.elements) {
                    if (button.type === 'submit' && !button.disabled) {
                        lockedButtons.add(button);
                        button.disabled = true;
                    }
                }
            } else {
                for (const button of lockedButtons) button.disabled = false;
                lockedButtons.clear();
            }
        }

        for (const input of form.querySelectorAll('[data-management-photo]')) {
            const status = document.createElement('span');
            status.className = 'block text-xs';
            status.setAttribute('role', 'status');
            input.after(status);

            input.addEventListener('change', async () => {
                const file = input.files[0];
                pending.delete(input);
                status.textContent = '';
                if (!file || file.size > 8 * megabyte ||
                    !['image/jpeg', 'image/png'].includes(file.type) || !/\.(jpe?g|png)$/i.test(file.name)) {
                    if (file) {
                        input.value = '';
                        status.textContent = 'Pilih foto JPG, JPEG, atau PNG berukuran maksimal 8 MB.';
                    }
                    updateButtons();
                    return;
                }

                pending.set(input, file);
                updateButtons();
                status.textContent = 'Mengoptimalkan foto...';
                try {
                    const result = await optimize(file);
                    if (pending.get(input) !== file) return;
                    const transfer = new DataTransfer();
                    transfer.items.add(result);
                    input.files = transfer.files;
                    status.textContent = `Siap diupload (${Math.ceil(result.size / 1024)} KB)`;
                } catch {
                    if (pending.get(input) === file) {
                        input.value = '';
                        status.textContent = 'Foto gagal dioptimalkan. Pilih kembali foto JPG, JPEG, atau PNG yang valid.';
                    }
                } finally {
                    if (pending.get(input) === file) pending.delete(input);
                    updateButtons();
                }
            });
        }

        form.addEventListener('submit', event => {
            if (pending.size) {
                event.preventDefault();
                return;
            }
            let total = 0;
            for (const input of form.elements) {
                if (input.type !== 'file' || input.disabled) continue;
                for (const file of input.files) total += file.size;
            }
            if (total >= 9 * megabyte) {
                event.preventDefault();
                alert('Total ukuran berkas harus kurang dari 9 MB. Pilih foto yang lebih kecil.');
            }
        });
    }
})();
