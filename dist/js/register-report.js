(function () {
    'use strict';
    const source = document.querySelector('#outprint .report-grid');
    if (!source) return;
    // Continue wide registers across landscape pages, repeating student identity.
    // Clone the rendered cells so print never recalculates or omits report data.
    function buildPrintBands() {
        document.querySelector('.report-print-bands')?.remove();
        const container = document.createElement('div');
        container.className = 'report-print-bands';
        const count = source.tHead.rows[0].cells.length;
        const groupSize = source.dataset.kind === 'promotion' ? 3 : 2;
        const end = count - 6;
        const bands = [
            { title: 'Student details', columns: [0, 1, 2, 3, end, end + 1] },
            { title: 'Enrollment details', columns: [0, 1, end + 2, end + 3, end + 4, end + 5] }
        ];
        for (let start = 4; start < end; start += groupSize * 2) {
            const stop = Math.min(end, start + groupSize * 2);
            bands.push({ title: 'Subjects ' + ((start - 4) / groupSize + 1) + '–' + ((stop - 4) / groupSize),
                columns: [0, 1, ...Array.from({ length: stop - start }, (_, i) => start + i)] });
        }
        bands.forEach((band, i) => {
            const section = document.createElement('section');
            section.className = 'report-print-band';
            const title = document.createElement('h2');
            title.textContent = document.querySelector('.report-heading h1').textContent + ' — ' + band.title + ' (' + (i + 1) + '/' + bands.length + ')';
            const context = document.createElement('p');
            context.textContent = document.querySelector('.report-heading p').textContent;
            const table = document.createElement('table');
            [source.tHead, source.tBodies[0]].forEach((part) => {
                const target = document.createElement(part.tagName);
                Array.from(part.rows).forEach((row) => {
                    const copy = document.createElement('tr');
                    if (row.cells.length === 1) {
                        const cell = row.cells[0].cloneNode(true);
                        cell.colSpan = band.columns.length;
                        copy.appendChild(cell);
                    } else band.columns.forEach((column) => copy.appendChild(row.cells[column].cloneNode(true)));
                    target.appendChild(copy);
                });
                table.appendChild(target);
            });
            section.append(title, context, table);
            container.appendChild(section);
        });
        source.closest('.report-scroll').after(container);
    }
    buildPrintBands();
    window.addEventListener('beforeprint', buildPrintBands);
}());
