const WIDTH = 1080;
const HEIGHT = 1920;
const CREAM = '#f6f1e7';
const MUTED = 'rgba(246, 241, 231, 0.72)';
const FOREST = '#10261a';
const PUNCH = '#e85d2a';

/**
 * Lines for the share card. The private story link is never included.
 *
 * @param {{ slides?: Array<{ key: string, title: string, stat: string|null, body: string }> }} review
 * @returns {Array<{ stat: string, label: string }>}
 */
export function wrappedShareLines(review) {
    const slides = review.slides ?? [];
    const slide = (key) => slides.find((item) => item.key === key);
    const lines = [];
    const orders = slide('orders');
    const bottles = slide('bottles');
    const large = slide('large');
    const favorite = slide('favorite');
    const rank = slide('rank');

    if (orders?.stat) {
        lines.push({ stat: orders.stat, label: orders.title });
    }

    if (bottles?.stat) {
        lines.push({ stat: bottles.stat, label: bottles.title });
    }

    if (large?.stat) {
        const generic = large.title === 'bottle' || large.title === 'bottles';
        lines.push({ stat: large.stat, label: generic ? large.kicker.toLowerCase() : large.title });
    }

    if (favorite?.title) {
        lines.push({ stat: favorite.title, label: favorite.stat ?? 'Top blend' });
    }

    if (rank?.title?.startsWith('Top')) {
        lines.push({ stat: rank.title, label: 'this year' });
    }

    return lines;
}

/**
 * @param {{ year: number|string, slides?: Array<{ key: string, title: string }> }} review
 * @param {string|null} logoUrl
 * @returns {Promise<'shared' | 'downloaded' | 'cancelled'>}
 */
export async function shareWrappedCard(review, logoUrl) {
    await document.fonts?.load?.('800 96px Outfit');
    const blob = await renderCard(review, logoUrl);
    const file = new File([blob], `wellth-${review.year}.png`, { type: 'image/png' });
    const text = `My Wellth ${review.year}. wellthgh.com`;

    if (typeof navigator.canShare === 'function' && navigator.canShare({ files: [file] })) {
        try {
            await navigator.share({
                files: [file],
                title: `Wellth ${review.year}`,
                text,
            });

            return 'shared';
        } catch (error) {
            if (error?.name === 'AbortError') {
                return 'cancelled';
            }
        }
    }

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = file.name;
    link.click();
    URL.revokeObjectURL(url);

    return 'downloaded';
}

/**
 * @param {{ year: number|string, slides?: Array<{ key: string, title: string, stat: string|null }> }} review
 * @param {string|null} logoUrl
 */
async function renderCard(review, logoUrl) {
    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const context = canvas.getContext('2d');
    const logo = await loadLogo(logoUrl);
    const headline = review.slides?.find((item) => item.key === 'open')?.title ?? `This was your ${review.year}.`;
    const lines = wrappedShareLines(review);

    context.fillStyle = FOREST;
    context.fillRect(0, 0, WIDTH, HEIGHT);
    context.fillStyle = 'rgba(63, 143, 90, 0.45)';
    context.beginPath();
    context.arc(160, 280, 340, 0, Math.PI * 2);
    context.fill();
    context.fillStyle = 'rgba(232, 93, 42, 0.28)';
    context.beginPath();
    context.arc(980, 1680, 420, 0, Math.PI * 2);
    context.fill();

    context.fillStyle = 'rgba(246, 241, 231, 0.08)';
    context.font = '800 420px Outfit, sans-serif';
    context.textAlign = 'right';
    context.fillText(String(review.year), 1180, 520);

    let y = 150;

    if (logo) {
        const ribbonHeight = Math.round(logo.height * 0.68);
        const drawWidth = 360;
        const drawHeight = Math.round((drawWidth / logo.width) * ribbonHeight);
        context.drawImage(logo, 0, 0, logo.width, ribbonHeight, (WIDTH - drawWidth) / 2, y, drawWidth, drawHeight);
        y += drawHeight + 36;
    }

    context.textAlign = 'center';
    context.fillStyle = PUNCH;
    context.font = '700 28px Outfit, sans-serif';
    context.fillText(`WELLTH  ${review.year}`, WIDTH / 2, y + 28);
    y += 90;

    context.fillStyle = CREAM;
    context.font = '800 92px Outfit, sans-serif';
    const headlineLines = wrapText(context, headline, 900);

    headlineLines.forEach((line) => {
        context.fillText(line, WIDTH / 2, y + 92);
        y += 104;
    });

    y += 48;
    const rowTop = Math.max(y, 860);
    const rowGap = lines.length > 4 ? 150 : 170;

    lines.forEach((line, index) => {
        const rowY = rowTop + index * rowGap;
        context.textAlign = 'left';
        context.fillStyle = CREAM;
        context.font = line.stat.length > 12 ? '800 64px Outfit, sans-serif' : '800 92px Outfit, sans-serif';
        context.fillText(line.stat, 120, rowY);
        context.fillStyle = MUTED;
        context.font = '700 32px Outfit, sans-serif';
        context.fillText(line.label, 120, rowY + 52);
    });

    context.textAlign = 'center';
    context.fillStyle = CREAM;
    context.font = '700 36px Outfit, sans-serif';
    context.fillText('wellthgh.com', WIDTH / 2, 1800);

    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), 'image/png');
    });
}

function wrapText(context, text, maxWidth) {
    const words = text.split(/\s+/).filter(Boolean);
    const lines = [];
    let line = '';

    words.forEach((word) => {
        const next = line === '' ? word : `${line} ${word}`;

        if (context.measureText(next).width > maxWidth && line !== '') {
            lines.push(line);
            line = word;

            return;
        }

        line = next;
    });

    if (line !== '') {
        lines.push(line);
    }

    return lines.length > 0 ? lines : [text];
}

function loadLogo(url) {
    return new Promise((resolve) => {
        if (!url) {
            resolve(null);

            return;
        }

        const image = new Image();

        image.onload = () => resolve(knockOutBlack(image));
        image.onerror = () => resolve(null);
        image.src = url;
    });
}

function knockOutBlack(image) {
    const canvas = document.createElement('canvas');
    canvas.width = image.width;
    canvas.height = image.height;
    const context = canvas.getContext('2d');
    context.drawImage(image, 0, 0);
    const frame = context.getImageData(0, 0, canvas.width, canvas.height);
    const pixels = frame.data;

    for (let index = 0; index < pixels.length; index += 4) {
        if (pixels[index] < 28 && pixels[index + 1] < 28 && pixels[index + 2] < 28) {
            pixels[index + 3] = 0;
        }
    }

    context.putImageData(frame, 0, 0);

    return canvas;
}
