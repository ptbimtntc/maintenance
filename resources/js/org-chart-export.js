// Organization Chart export: SVG, PNG, JPG, PDF and Word, with no extra library.
//
// Everything comes from the chart that is on the page: the same people, order,
// colours and reporting lines (so the same filters and permissions apply).
// Collapsed teams are opened while measuring, so nobody is left out, and put
// back afterwards. The picture is a real SVG drawn from the rendered boxes;
// PNG / JPG / PDF are that SVG painted on a canvas. Nothing is sent anywhere.

import { buildPdf } from './lototo-print-pdf';
import { buildDocx } from './org-chart-docx';

const FONT = "Figtree, 'Segoe UI', Arial, sans-serif";
const MARGIN = 32;
const HEADER = 84;
const MIN_WIDTH = 760;
const PHOTO_PX = 192;
const MAX_SIDE = 16000;

const escapeXml = (value) => String(value)
    .replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/g, '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

const round = (n) => Math.round(n * 10) / 10;
const clean = (text) => (text ?? '').replace(/\s+/g, ' ').trim();
const isPainted = (color) => color && color !== 'transparent' && ! /rgba\([^)]*,\s*0\)$/.test(color);
// On screen a white card's outline is a shadow; on paper it needs a real border.
const isNearWhite = (color) => (color.match(/[\d.]+/g) ?? []).slice(0, 3).every((channel) => Number(channel) > 232);
const frame = () => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

/** Runs fn with every team open and the tree at 100%, then restores both. */
async function withFullTree(tree, fn) {
    const items = [...tree.querySelectorAll('li')].map((li) => ({ data: window.Alpine.$data(li), open: window.Alpine.$data(li).open }));
    const zoom = tree.style.zoom;

    items.forEach(({ data }) => { data.open = true; });
    tree.style.zoom = '1';

    try {
        await window.Alpine.nextTick();
        await document.fonts?.ready;
        await frame();

        return await fn();
    } finally {
        items.forEach(({ data, open }) => { data.open = open; });
        tree.style.zoom = zoom;
    }
}

/** A photo as a small square JPEG data URL (cover crop); null when it cannot be read. */
async function photoData(src) {
    try {
        const response = await fetch(src, { credentials: 'same-origin' });

        if (! response.ok) return null;

        const bitmap = await createImageBitmap(await response.blob());
        const side = Math.min(bitmap.width, bitmap.height);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = PHOTO_PX;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, PHOTO_PX, PHOTO_PX);
        context.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, PHOTO_PX, PHOTO_PX);
        bitmap.close();

        return canvas.toDataURL('image/jpeg', 0.88);
    } catch {
        return null;
    }
}

/** The text of an element line by line, as the browser wrapped it. */
function textLines(element, origin) {
    const lines = [];
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    const range = document.createRange();

    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        for (const match of node.textContent.matchAll(/\S+/g)) {
            range.setStart(node, match.index);
            range.setEnd(node, match.index + match[0].length);
            const box = range.getBoundingClientRect();

            if (! box.width) continue;

            let line = lines.find((l) => Math.abs(l.top - box.top) < box.height / 2);

            if (! line) {
                line = { top: box.top, height: box.height, left: box.left, right: box.right, words: [] };
                lines.push(line);
            }

            line.left = Math.min(line.left, box.left);
            line.right = Math.max(line.right, box.right);
            line.words.push(match[0]);
        }
    }

    return lines.map((l) => ({
        text: l.words.join(' '),
        x: l.left - origin.left,
        y: l.top + l.height / 2 - origin.top,
        width: l.right - l.left,
    }));
}

function relative(element, origin) {
    const box = element.getBoundingClientRect();

    return { x: box.left - origin.left, y: box.top - origin.top, width: box.width, height: box.height };
}

/** One person: the card's boxes and texts. The first child of the card is the photo or the initials. */
function readNode(li, origin) {
    const card = li.querySelector(':scope > .org-chart-node');
    const style = getComputedStyle(card);
    const [avatar, ...rows] = card.children;
    const avatarStyle = getComputedStyle(avatar);
    const textOf = (element) => {
        const s = getComputedStyle(element);

        return {
            lines: textLines(element, origin),
            size: parseFloat(s.fontSize),
            weight: s.fontWeight,
            color: s.color,
            chip: isPainted(s.backgroundColor) ? { ...relative(element, origin), color: s.backgroundColor } : null,
        };
    };
    const childList = li.querySelector(':scope > ul');
    const children = childList ? [...childList.querySelectorAll(':scope > li')].map((child) => readNode(child, origin)) : [];

    return {
        box: relative(card, origin),
        fill: style.backgroundColor,
        stroke: isNearWhite(style.borderTopColor) ? '#c3ced8' : style.borderTopColor,
        match: card.classList.contains('ring-4'),
        avatar: {
            ...relative(avatar, origin),
            src: avatar.tagName === 'IMG' ? avatar.currentSrc || avatar.src : null,
            initials: avatar.tagName === 'IMG' ? avatar.dataset.initials ?? '' : clean(avatar.textContent),
            fill: avatarStyle.backgroundColor,
            color: avatarStyle.color,
        },
        texts: rows.map(textOf),
        // Name, NIK, job title, then trade / team lines when the card has them.
        fields: rows.map((row) => clean(row.textContent)),
        stacked: childList?.classList.contains('org-chart-stack') ?? false,
        listTop: childList ? relative(childList, origin).y : null,
        childTops: childList ? [...childList.querySelectorAll(':scope > li')].map((child) => relative(child, origin).y) : [],
        children,
    };
}

const flatten = (nodes) => nodes.flatMap((node) => [node, ...flatten(node.children)]);

async function collect(viewer) {
    const tree = viewer.querySelector('.org-chart-tree');
    const model = await withFullTree(tree, () => {
        const origin = tree.getBoundingClientRect();

        return {
            width: Math.ceil(origin.width),
            height: Math.ceil(origin.height),
            roots: [...tree.querySelectorAll(':scope > li')].map((li) => readNode(li, origin)),
        };
    });

    const queue = flatten(model.roots).filter((node) => node.avatar.src);
    await Promise.all(Array.from({ length: 6 }, async () => {
        for (let node = queue.pop(); node; node = queue.pop()) {
            node.avatar.data = await photoData(node.avatar.src);
        }
    }));

    return model;
}

/** Reporting lines, following the page: an elbow to each report, or one line into a two-column team. */
function connectors(node, paths) {
    if (! node.children.length) return;

    const x = node.box.x + node.box.width / 2;
    const bottom = node.box.y + node.box.height;

    if (node.stacked) {
        paths.push(`M${round(x)} ${round(bottom)}V${round(Math.min(...node.children.map((c) => c.box.y)))}`);
    } else {
        const junction = Math.min(...node.childTops);
        const centres = node.children.map((c) => c.box.x + c.box.width / 2);
        paths.push(`M${round(x)} ${round(bottom)}V${round(junction)}`);
        paths.push(`M${round(Math.min(x, ...centres))} ${round(junction)}H${round(Math.max(x, ...centres))}`);
        node.children.forEach((child, i) => paths.push(`M${round(centres[i])} ${round(junction)}V${round(child.box.y)}`));
    }

    node.children.forEach((child) => connectors(child, paths));
}

function textSvg({ lines, size, weight, color }) {
    return lines.map((line) => `<text x="${round(line.x)}" y="${round(line.y)}" font-size="${size}" font-weight="${weight}" fill="${color}" dominant-baseline="central" textLength="${round(line.width)}" lengthAdjust="spacingAndGlyphs">${escapeXml(line.text)}</text>`).join('');
}

function nodeSvg(node, index) {
    const { box, avatar } = node;
    const cx = round(avatar.x + avatar.width / 2);
    const cy = round(avatar.y + avatar.height / 2);
    const r = round(avatar.width / 2);
    const rect = (extra) => `<rect x="${round(box.x)}" y="${round(box.y)}" width="${round(box.width)}" height="${round(box.height)}" rx="14" ${extra}/>`;
    const picture = avatar.data
        ? `<clipPath id="p${index}"><circle cx="${cx}" cy="${cy}" r="${r}"/></clipPath><image x="${round(avatar.x)}" y="${round(avatar.y)}" width="${round(avatar.width)}" height="${round(avatar.height)}" href="${avatar.data}" xlink:href="${avatar.data}" clip-path="url(#p${index})"/>`
        : `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${isPainted(avatar.fill) ? avatar.fill : '#f1f3f5'}"/><text x="${cx}" y="${cy}" font-size="16" font-weight="600" fill="${avatar.color}" text-anchor="middle" dominant-baseline="central">${escapeXml(avatar.initials)}</text>`;
    const chips = node.texts.filter((t) => t.chip).map(({ chip }) => `<rect x="${round(chip.x)}" y="${round(chip.y)}" width="${round(chip.width)}" height="${round(chip.height)}" rx="4" fill="${chip.color}"/>`).join('');

    return `<g>${rect('fill="#ffffff"')}${rect(`fill="${node.fill}" stroke="${node.match ? '#ff602c' : node.stroke}" stroke-width="${node.match ? 4 : 1}"`)}${picture}${chips}${node.texts.map(textSvg).join('')}</g>`;
}

function buildSvg(model, info) {
    const width = Math.max(model.width + MARGIN * 2, MIN_WIDTH);
    const height = model.height + HEADER + MARGIN * 2;
    const left = round((width - model.width) / 2);
    const paths = [];
    model.roots.forEach((root) => connectors(root, paths));
    const legend = [['#0189be', 'Blue Collar'], ['#ffffff', 'White Collar Management'], ['#ec4899', 'Internship']]
        .map(([color, label], i) => `<rect x="${MARGIN + i * 190}" y="${MARGIN + 54}" width="14" height="14" rx="4" fill="${color}" stroke="#8fa1b0"/><text x="${MARGIN + i * 190 + 20}" y="${MARGIN + 61}" font-size="12" fill="#44505c" dominant-baseline="central">${label}</text>`)
        .join('');

    const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}" font-family="${FONT}">
<rect width="${width}" height="${height}" fill="#ffffff"/>
<text x="${MARGIN}" y="${MARGIN + 12}" font-size="22" font-weight="700" fill="#17202a">${escapeXml(info.title)}</text>
<text x="${MARGIN}" y="${MARGIN + 36}" font-size="12" fill="#55606b">${escapeXml(`${info.subtitle} · ${info.count} orang`)}</text>
${legend}
<g transform="translate(${left} ${MARGIN + HEADER})">
<path d="${paths.join('')}" fill="none" stroke="#8fa1b0" stroke-width="2"/>
${flatten(model.roots).map(nodeSvg).join('\n')}
</g>
</svg>`;

    return { svg, width, height };
}

/** Paints the SVG at up to 2x, smaller when the browser could not hold a canvas that large. */
async function rasterize({ svg, width, height }, maxScale = 2) {
    const maxArea = window.matchMedia('(pointer: coarse)').matches ? 16e6 : 48e6;
    const url = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml;charset=utf-8' }));

    try {
        const image = new Image();
        image.src = url;
        await image.decode();

        const scale = Math.min(maxScale, MAX_SIDE / Math.max(width, height), Math.sqrt(maxArea / (width * height)));
        const canvas = document.createElement('canvas');
        canvas.width = Math.floor(width * scale);
        canvas.height = Math.floor(height * scale);
        const context = canvas.getContext('2d', { willReadFrequently: false });

        if (! context) throw new Error('canvas');

        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        return { canvas, scale };
    } finally {
        URL.revokeObjectURL(url);
    }
}

const toBlob = (canvas, type, quality) => new Promise((resolve, reject) => canvas.toBlob(
    (blob) => (blob ? resolve(blob) : reject(new Error('canvas'))), type, quality,
));

const bytesOf = async (blob) => new Uint8Array(await blob.arrayBuffer());

async function pdfBlob(drawing, title) {
    const { canvas, scale } = await rasterize(drawing);
    const rgba = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
    const rgb = new Uint8Array(canvas.width * canvas.height * 3);

    for (let from = 0, to = 0; from < rgba.length; from += 4) {
        rgb[to++] = rgba[from];
        rgb[to++] = rgba[from + 1];
        rgb[to++] = rgba[from + 2];
    }

    // One page the size of the chart (CSS pixels at 96 dpi), capped at the PDF limit of 200 inches.
    const mm = (px) => (px * 25.4) / 96;
    const fit = Math.min(1, 5000 / Math.max(mm(drawing.width), mm(drawing.height)));
    const bytes = await buildPdf([{
        widthMm: mm(drawing.width) * fit,
        heightMm: mm(drawing.height) * fit,
        pixelWidth: canvas.width,
        pixelHeight: canvas.height,
        rgb,
    }], { title });

    return { blob: new Blob([bytes], { type: 'application/pdf' }), scale };
}

function save(blob, filename) {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
}

/** format: svg | png | jpg | pdf | docx. Resolves with { count, reduced }. */
export async function exportChart(viewer, format) {
    const model = await collect(viewer);
    const people = flatten(model.roots);
    const now = new Date();
    const info = {
        title: viewer.dataset.exportTitle,
        subtitle: `${viewer.dataset.exportSubtitle} · Diunduh ${now.toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' })}`,
        count: people.length,
    };
    const name = `organization-chart-${now.toLocaleDateString('sv-SE')}`;
    const drawing = buildSvg(model, info);
    let blob;
    let scale = 2;

    if (format === 'svg') {
        blob = new Blob([drawing.svg], { type: 'image/svg+xml;charset=utf-8' });
    } else if (format === 'png' || format === 'jpg') {
        const painted = await rasterize(drawing);
        scale = painted.scale;
        blob = await toBlob(painted.canvas, format === 'png' ? 'image/png' : 'image/jpeg', 0.92);
    } else if (format === 'pdf') {
        ({ blob, scale } = await pdfBlob(drawing, info.title));
    } else if (format === 'docx') {
        const overview = await rasterize(drawing);
        blob = buildDocx({
            ...info,
            roots: model.roots,
            picture: { bytes: await bytesOf(await toBlob(overview.canvas, 'image/png')), width: drawing.width, height: drawing.height },
        });
    } else {
        throw new Error('format');
    }

    save(blob, `${name}.${format}`);

    return { count: people.length, reduced: scale < 1 };
}
