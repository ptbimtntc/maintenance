// Minimal Word (.docx) writer for the Organization Chart: a landscape document with the chart picture followed by
// the hierarchy as a numbered, indented list (name, NIK, job title, photo when there is one). A .docx is a ZIP of
// XML parts; the parts are stored uncompressed, so no zip library is needed.

const encoder = new TextEncoder();

const CRC_TABLE = Uint32Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;

    return c >>> 0;
});

function crc32(bytes) {
    let crc = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) crc = CRC_TABLE[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8);

    return (crc ^ 0xffffffff) >>> 0;
}

function record(...fields) {
    const bytes = new Uint8Array(fields.reduce((sum, [size]) => sum + size, 0));
    const view = new DataView(bytes.buffer);
    let at = 0;

    for (const [size, value] of fields) {
        if (size === 2) view.setUint16(at, value, true);
        else view.setUint32(at, value, true);
        at += size;
    }

    return bytes;
}

/** files: [name, Uint8Array][] -> a ZIP (store only, UTF-8 names). */
function zip(files) {
    const parts = [];
    const directory = [];
    let offset = 0;

    for (const [name, data] of files) {
        const nameBytes = encoder.encode(name);
        const crc = crc32(data);
        const common = [[2, 20], [2, 0x0800], [2, 0], [2, 0], [2, 0x21], [4, crc], [4, data.length], [4, data.length], [2, nameBytes.length], [2, 0]];
        const local = record([4, 0x04034b50], ...common);
        parts.push(local, nameBytes, data);
        directory.push(record([4, 0x02014b50], [2, 20], ...common, [2, 0], [2, 0], [2, 0], [4, 0], [4, offset]), nameBytes);
        offset += local.length + nameBytes.length + data.length;
    }

    const size = directory.reduce((sum, part) => sum + part.length, 0);
    const end = record([4, 0x06054b50], [2, 0], [2, 0], [2, files.length], [2, files.length], [4, size], [4, offset], [2, 0]);

    return new Blob([...parts, ...directory, end], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
}

const xml = (value) => String(value)
    .replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/g, '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

const run = (text, { bold = false, size = 20, color = '1D2731' } = {}) => `<w:r><w:rPr>${bold ? '<w:b/>' : ''}<w:color w:val="${color}"/><w:sz w:val="${size}"/></w:rPr><w:t xml:space="preserve">${xml(text)}</w:t></w:r>`;

const paragraph = (runs, { indent = 0, after = 60, keepNext = false, pageBreak = false } = {}) => `<w:p><w:pPr>${keepNext ? '<w:keepNext/>' : ''}${pageBreak ? '<w:pageBreakBefore/>' : ''}<w:spacing w:after="${after}"/><w:ind w:left="${indent}"/></w:pPr>${runs}</w:p>`;

const drawing = (id, rel, cx, cy) => `<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="${cx}" cy="${cy}"/><wp:docPr id="${id}" name="Gambar ${id}"/><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="${id}" name="Gambar ${id}"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="${rel}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="${cx}" cy="${cy}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>`;

const fromDataUrl = (url) => Uint8Array.from(atob(url.slice(url.indexOf(',') + 1)), (c) => c.charCodeAt(0));

export function buildDocx({ title, subtitle, count, roots, picture }) {
    const media = [];
    const addImage = (extension, bytes) => {
        const rel = `rId${media.length + 1}`;
        media.push({ rel, name: `media/image${media.length + 1}.${extension}`, bytes });

        return { rel, id: media.length };
    };

    // The chart on the first page, as large as the landscape page allows.
    const EMU = 914400;
    const scale = Math.min((10.6 * EMU) / picture.width, (5.8 * EMU) / picture.height);
    const overview = addImage('png', picture.bytes);
    const body = [
        paragraph(run(title, { bold: true, size: 34 }), { after: 40 }),
        paragraph(run(`${subtitle} · ${count} orang`, { size: 18, color: '55606B' }), { after: 160 }),
        paragraph(drawing(overview.id, overview.rel, Math.round(picture.width * scale), Math.round(picture.height * scale))),
        paragraph(run('Struktur organisasi', { bold: true, size: 28 }), { pageBreak: true, after: 60 }),
        paragraph(run('Nomor dan indentasi menunjukkan tingkat atasan–bawahan (1.2 adalah bawahan langsung 1).', { size: 18, color: '55606B' }), { after: 160 }),
    ];

    const walk = (node, number, depth, boss) => {
        const [name = '', nik = '', position = '', ...extra] = node.fields;
        const photo = node.avatar.data ? addImage('jpg', fromDataUrl(node.avatar.data)) : null;
        const indent = Math.min(depth, 10) * 440;

        body.push(paragraph(
            (photo ? drawing(photo.id, photo.rel, 320040, 320040) + run('  ') : '') + run(`${number}  ${name}`, { bold: true, size: depth ? 20 : 22 }),
            { indent, after: 0, keepNext: true },
        ));
        body.push(paragraph(
            run([`NIK ${nik}`, position, ...extra].filter(Boolean).join(' · ') + (boss ? ` · Atasan: ${boss}` : ''), { size: 17, color: '55606B' }),
            { indent, after: 110 },
        ));
        node.children.forEach((child, i) => walk(child, `${number}.${i + 1}`, depth + 1, name));
    };

    roots.forEach((root, i) => walk(root, String(i + 1), 0, null));

    const document = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>${body.join('')}<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="360" w:gutter="0"/></w:sectPr></w:body></w:document>`;

    const types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Default Extension="jpg" ContentType="image/jpeg"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>';
    const rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>';
    const documentRels = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">${media.map((m) => `<Relationship Id="${m.rel}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="${m.name}"/>`).join('')}</Relationships>`;

    return zip([
        ['[Content_Types].xml', encoder.encode(types)],
        ['_rels/.rels', encoder.encode(rootRels)],
        ['word/document.xml', encoder.encode(document)],
        ['word/_rels/document.xml.rels', encoder.encode(documentRels)],
        ...media.map((m) => [`word/${m.name}`, m.bytes]),
    ]);
}
