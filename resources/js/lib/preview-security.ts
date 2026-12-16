import DOMPurify from 'dompurify';

export const MAX_PREVIEW_BYTES = 10 * 1024 * 1024;

// Formatting only: no URL-bearing attributes, images, CSS, forms or embedded viewers.
export function sanitizeDocumentHtml(html: string): string {
    if (html.length > 2 * 1024 * 1024) throw new Error('Document formatting exceeds the preview limit.');
    return DOMPurify.sanitize(html, {
        ALLOWED_TAGS: ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'sub', 'sup', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'a'],
        ALLOWED_ATTR: ['colspan', 'rowspan'],
        ALLOW_DATA_ATTR: false,
        ALLOW_ARIA_ATTR: false,
    });
}

// Reject oversized/ZIP64 Office archives before conversion allocates expanded data.
export function assertBoundedOfficeArchive(buffer: ArrayBuffer): void {
    const view = new DataView(buffer);
    let end = buffer.byteLength - 22;
    const lower = Math.max(0, end - 65535);
    while (end >= lower && view.getUint32(end, true) !== 0x06054b50) end--;
    if (end < lower) throw new Error('Unsupported Office archive.');
    const count = view.getUint16(end + 10, true);
    let offset = view.getUint32(end + 16, true);
    if (count > 1000) throw new Error('Office archive contains too many parts.');
    let expanded = 0;
    for (let i = 0; i < count; i++) {
        if (offset + 46 > end || view.getUint32(offset, true) !== 0x02014b50) throw new Error('Invalid Office archive.');
        if (view.getUint16(offset + 8, true) & 1) throw new Error('Encrypted Office archives are unsupported.');
        expanded += view.getUint32(offset + 24, true);
        if (expanded > 32 * 1024 * 1024) throw new Error('Expanded Office document exceeds the preview limit.');
        offset += 46 + view.getUint16(offset + 28, true) + view.getUint16(offset + 30, true) + view.getUint16(offset + 32, true);
    }
}
