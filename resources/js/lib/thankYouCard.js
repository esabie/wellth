const WIDTH = 1080;
const HEIGHT = 1350;
const PAPER = '#f3ecdf';
const INK = '#3f342c';
const SERIF = '600 72px Fraunces, Georgia, serif';
const SCRIPT = '400 118px "Great Vibes", cursive';
const CLOSE = '400 168px "Great Vibes", cursive';

/**
 * @param {{ lines: Array<Array<{ text: string, style: string }>>, close: string }} note
 * @param {string|null} logoUrl
 * @returns {Promise<'shared' | 'downloaded' | 'cancelled'>}
 */
export async function shareThankYouCard(note, logoUrl) {
    await Promise.all([
        document.fonts?.load?.('600 72px Fraunces'),
        document.fonts?.load?.('400 168px "Great Vibes"'),
    ]);

    const blob = await renderThankYouCard(note, logoUrl);
    const file = new File([blob], 'wellth-thank-you.png', { type: 'image/png' });
    const text = 'If you made space in your budget for Wellth this year. wellthgh.com/thank-you';

    if (typeof navigator.canShare === 'function' && navigator.canShare({ files: [file] })) {
        try {
            await navigator.share({
                files: [file],
                title: 'Thank you',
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
 * @param {{ lines: Array<Array<{ text: string, style: string }>>, close: string }} note
 * @param {string|null} logoUrl
 */
async function renderThankYouCard(note, logoUrl) {
    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const context = canvas.getContext('2d');
    const logo = await loadLogo(logoUrl);

    context.fillStyle = PAPER;
    context.fillRect(0, 0, WIDTH, HEIGHT);
    context.fillStyle = INK;
    context.textBaseline = 'alphabetic';

    const lineGap = 168;
    const closeGap = 220;
    const blockHeight = (note.lines.length - 1) * lineGap + closeGap;
    let baseline = (HEIGHT - blockHeight) / 2 + 10;

    drawHeart(context, WIDTH / 2, baseline - 150, 96);

    note.lines.forEach((line) => {
        drawLine(context, line, baseline);
        baseline += lineGap;
    });

    context.font = CLOSE;
    context.textAlign = 'center';
    context.fillText(note.close, WIDTH / 2, baseline + closeGap - lineGap);

    if (logo) {
        const drawWidth = 168;
        const drawHeight = Math.round((drawWidth / logo.width) * logo.height);
        context.drawImage(logo, (WIDTH - drawWidth) / 2, HEIGHT - drawHeight - 78, drawWidth, drawHeight);
    }

    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);

                return;
            }

            reject(new Error('Could not save the card.'));
        }, 'image/png');
    });
}

/**
 * @param {CanvasRenderingContext2D} context
 * @param {Array<{ text: string, style: string }>} parts
 */
function drawLine(context, parts, baseline) {
    const width = measureLine(context, parts);
    let x = (WIDTH - width) / 2;

    parts.forEach((part, index) => {
        if (index > 0) {
            context.font = SERIF;
            x += context.measureText(' ').width;
        }

        context.font = part.style === 'script' ? SCRIPT : SERIF;
        context.textAlign = 'left';
        context.fillText(part.text, x, baseline);
        x += context.measureText(part.text).width;
    });
}

/**
 * @param {CanvasRenderingContext2D} context
 * @param {Array<{ text: string, style: string }>} parts
 */
function measureLine(context, parts) {
    return parts.reduce((width, part, index) => {
        let gap = 0;

        if (index > 0) {
            context.font = SERIF;
            gap = context.measureText(' ').width;
        }

        context.font = part.style === 'script' ? SCRIPT : SERIF;

        return width + gap + context.measureText(part.text).width;
    }, 0);
}

/**
 * @param {CanvasRenderingContext2D} context
 */
function drawHeart(context, cx, cy, width) {
    const scale = width / 64;

    context.save();
    context.translate(cx - 32 * scale, cy - 28 * scale);
    context.scale(scale, scale);
    context.lineWidth = 2.4;
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.stroke(new Path2D('M32 48c0 0-22-14-25.5-25.2C4.2 14.2 9.4 7.2 16.6 8.2c5 .7 8.6 4.2 11.4 9.2.8 1.4 2 3.6 4 3.6s3.2-2.2 4-3.6c2.8-5 6.4-8.5 11.4-9.2 7.2-1 12.4 6 10.1 14.6C54 34 32 48 32 48z'));
    context.restore();
}

function loadLogo(url) {
    return new Promise((resolve) => {
        if (!url) {
            resolve(null);

            return;
        }

        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);
        image.src = url;
    });
}
