const imageProfiles = {
    logo: { width: 512, height: 512, fit: 'contain', refine: false },
    banner: { width: 1600, height: 600, fit: 'cover', refine: true },
    product: { width: 1200, height: 1200, fit: 'cover', refine: true },
    occasion: { width: 1200, height: 900, fit: 'cover', refine: true },
};

function formatMegabytes(bytes) {
    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

function drawImage(context, image, width, height, fit) {
    if (fit === 'contain') {
        const scale = Math.min(width / image.width, height / image.height);
        const drawWidth = Math.round(image.width * scale);
        const drawHeight = Math.round(image.height * scale);

        context.drawImage(image, Math.round((width - drawWidth) / 2), Math.round((height - drawHeight) / 2), drawWidth, drawHeight);

        return;
    }

    const scale = Math.max(width / image.width, height / image.height);
    const sourceWidth = width / scale;
    const sourceHeight = height / scale;
    const sourceX = (image.width - sourceWidth) / 2;
    const sourceY = (image.height - sourceHeight) / 2;

    context.drawImage(image, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, width, height);
}

function outputWebp(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (!blob || blob.type !== 'image/webp') {
                reject(new Error('This browser could not create the optimized WebP image. Try a current version of Chrome, Edge, or Firefox.'));

                return;
            }

            resolve(blob);
        }, 'image/webp', 0.9);
    });
}

async function normalizeImage(input, profile, file) {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });

    try {
        if (bitmap.width * bitmap.height > 40_000_000) {
            throw new Error('This image is too large to process safely. Please choose an image under 40 megapixels.');
        }

        const canvas = document.createElement('canvas');
        canvas.width = profile.width;
        canvas.height = profile.height;

        const context = canvas.getContext('2d', { alpha: profile.fit === 'contain' });

        if (!context) {
            throw new Error('Image processing is unavailable in this browser.');
        }

        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';

        if (profile.refine) {
            context.filter = 'brightness(1.02) contrast(1.025) saturate(1.035)';
        }

        drawImage(context, bitmap, profile.width, profile.height, profile.fit);

        const blob = await outputWebp(canvas);
        const filename = `${file.name.replace(/\.[^.]+$/, '') || input.id}-giftmi.webp`;
        const optimizedFile = new File([blob], filename, { type: 'image/webp', lastModified: Date.now() });
        return optimizedFile;
    } finally {
        bitmap.close();
    }
}

export function setupImageNormalizer() {
    document.querySelectorAll('input[type="file"][data-image-profile]').forEach((input) => {
        const profile = imageProfiles[input.dataset.imageProfile];

        if (!profile) {
            return;
        }

        const feedback = document.createElement('p');
        feedback.className = 'mt-2 text-xs leading-5 text-[#73776F]';
        feedback.setAttribute('aria-live', 'polite');
        input.insertAdjacentElement('afterend', feedback);
        let previewUrl = null;

        input.addEventListener('change', async () => {
            const files = [...(input.files ?? [])];

            if (!files.length) {
                feedback.textContent = '';
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                feedback.nextElementSibling?.remove();

                return;
            }

            if (files.length > 5) {
                feedback.textContent = 'Choose no more than five photos.';
                input.value = '';
                return;
            }

            if (files.some((file) => !file.type.startsWith('image/'))) {
                feedback.textContent = 'Choose a JPG, PNG, or WebP image.';
                input.value = '';
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                feedback.nextElementSibling?.remove();

                return;
            }

            feedback.textContent = 'Straightening, sizing, and refining your image…';
            input.disabled = true;
            const submitButtons = [...(input.form?.querySelectorAll('button[type="submit"], input[type="submit"]') ?? [])];
            const previousButtonStates = submitButtons.map((button) => button.disabled);
            submitButtons.forEach((button) => { button.disabled = true; });

            try {
                const normalizedFiles = await Promise.all(files.map((file) => normalizeImage(input, profile, file)));
                const transfer = new DataTransfer();
                normalizedFiles.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
                feedback.textContent = `${normalizedFiles.length} photo${normalizedFiles.length === 1 ? '' : 's'} refined to ${profile.width} × ${profile.height} px · WebP.`;
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                }

                const previewGroup = document.createElement('div');
                previewGroup.className = 'mt-3 flex flex-wrap gap-2';
                normalizedFiles.forEach((file) => {
                    const preview = document.createElement('img');
                    preview.className = 'size-20 rounded-xl border border-[#E7E0D2] bg-[#F2F1E9] object-cover';
                    preview.alt = 'Preview of an optimized seller photo';
                    preview.src = URL.createObjectURL(file);
                    previewGroup.append(preview);
                });
                feedback.nextElementSibling?.remove();
                feedback.insertAdjacentElement('afterend', previewGroup);
            } catch (error) {
                input.value = '';
                feedback.textContent = error instanceof Error ? error.message : 'This image could not be processed. Please choose another image.';
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                feedback.nextElementSibling?.remove();
            } finally {
                input.disabled = false;
                submitButtons.forEach((button, index) => { button.disabled = previousButtonStates[index]; });
            }
        });
    });
}
