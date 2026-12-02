jQuery(function ($) {
    const links = document.getElementById('cic-card-links');
    if (!links) return;
    let nextIndex = 0;
    links.querySelectorAll('input[name$="[label]"]').forEach(input => {
        const match = input.name.match(/\[links\]\[(\d+)\]/);
        if (match) nextIndex = Math.max(nextIndex, Number(match[1]) + 1);
    });
    document.getElementById('cic-card-add-link').addEventListener('click', () => {
        const html = document.getElementById('cic-card-link-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        links.insertAdjacentHTML('beforeend', html);
        links.lastElementChild.querySelector('input').focus();
    });
    links.addEventListener('click', event => {
        if (event.target.matches('.cic-card-remove-link')) event.target.closest('.cic-card-link-row').remove();
    });
    const pdfId = document.getElementById('cic-card-pdf-id');
    const pdfName = document.getElementById('cic-card-pdf-name');
    let media;
    document.getElementById('cic-card-select-pdf').addEventListener('click', () => {
        if (!media) {
            media = wp.media({ title: 'Choose a programme PDF', button: { text: 'Use this PDF' }, library: { type: 'application/pdf' }, multiple: false });
            media.on('select', () => {
                const pdf = media.state().get('selection').first().toJSON();
                if (pdf.mime !== 'application/pdf') return;
                pdfId.value = pdf.id;
                pdfName.textContent = pdf.title || pdf.filename;
                const label = document.getElementById('cic-card-pdf-label');
                if (!label.value) label.value = pdf.title || pdf.filename;
            });
        }
        media.open();
    });
    document.getElementById('cic-card-remove-pdf').addEventListener('click', () => {
        pdfId.value = '0';
        pdfName.textContent = 'No PDF selected';
    });
});
