export function maskLast10Digits(value: string | null | undefined): string {
    const clean = String(value ?? "").trim();
    if (!clean) return "-";
    if (clean.length <= 10) return "X".repeat(clean.length);
    return clean.slice(0, clean.length - 10) + "XXXXXXXXXX";
}

export function formatTanggalIndonesia(date: Date = new Date()): string {
    return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}

export function printElement(element: HTMLElement | null, title: string): void {
    if (!element) return;

    const win = window.open("", "_blank");
    if (!win) {
        window.print();
        return;
    }

    const styles = Array.from(
        document.querySelectorAll('link[rel="stylesheet"], style'),
    )
        .map((node) => node.outerHTML)
        .join("\n");

    win.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>${title}</title>
    ${styles}
    <style>
        @page { size: A4 portrait; margin: 1.2cm; }
        body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0;
            padding: 12px;
        }
        .page-break { page-break-after: always; break-after: page; }
        .page-break:last-child { page-break-after: auto; break-after: auto; }
    </style>
</head>
<body>${element.innerHTML}</body>
</html>`);

    win.document.close();
    setTimeout(() => {
        win.focus();
        win.print();
    }, 500);
}
