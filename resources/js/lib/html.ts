/**
 * Sanitasi aman untuk konten HTML dari editor Quill sebelum dirender ke halaman publik.
 */
export function hasHtmlTags(value: string | null | undefined): boolean {
    return Boolean(value && /<[a-z][\s\S]*>/i.test(value));
}

export function sanitizeRichHtml(raw: string | null | undefined): string {
    const value = (raw ?? '').trim();
    if (!value) return '';

    if (typeof window === 'undefined' || typeof DOMParser === 'undefined') {
        return value
            .replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, '')
            .replace(/\son\w+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, '');
    }

    const allowedTags = new Set([
        'P',
        'BR',
        'STRONG',
        'B',
        'EM',
        'I',
        'U',
        'S',
        'OL',
        'UL',
        'LI',
        'H1',
        'H2',
        'H3',
        'H4',
        'BLOCKQUOTE',
        'A',
        'SPAN',
    ]);

    const doc = new DOMParser().parseFromString(value, 'text/html');

    const cleanNode = (node: Node): void => {
        const children = Array.from(node.childNodes);
        for (const child of children) {
            if (child.nodeType !== Node.ELEMENT_NODE) continue;
            const el = child as HTMLElement;

            if (!allowedTags.has(el.tagName)) {
                const fragment = doc.createDocumentFragment();
                while (el.firstChild) {
                    fragment.appendChild(el.firstChild);
                }
                cleanNode(fragment);
                node.replaceChild(fragment, el);
                continue;
            }

            for (const attr of Array.from(el.attributes)) {
                const name = attr.name.toLowerCase();
                if (name === 'href' && el.tagName === 'A') {
                    const href = attr.value.trim();
                    if (!/^(https?:|mailto:|tel:|\/|#)/i.test(href)) {
                        el.removeAttribute(attr.name);
                    } else {
                        el.setAttribute('target', '_blank');
                        el.setAttribute('rel', 'noopener noreferrer');
                    }
                } else if (name === 'class' && attr.value.startsWith('ql-align-')) {
                    // Izinkan class perataan teks dari Quill
                } else {
                    el.removeAttribute(attr.name);
                }
            }

            cleanNode(el);
        }
    };

    cleanNode(doc.body);
    return doc.body.innerHTML;
}
