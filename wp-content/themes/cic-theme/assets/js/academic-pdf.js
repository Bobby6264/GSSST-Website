(() => {
    const dialog = document.getElementById('academic-pdf-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const title = document.getElementById('academic-pdf-title');
    const canvas = dialog.querySelector('canvas');
    const pages = dialog.querySelector('.academic-pdf-pages');
    const text = dialog.querySelector('[data-pdf-text]');
    const status = dialog.querySelector('[data-pdf-status]');
    const pageLabel = dialog.querySelector('[data-pdf-page]');
    const previous = dialog.querySelector('[data-pdf-prev]');
    const next = dialog.querySelector('[data-pdf-next]');
    const zoom = dialog.querySelector('[data-pdf-zoom]');
    let library, documentTask, pdf, rendering, opener, pageNumber = 1, session = 0, drawing = 0;
    function controls(busy) {
        previous.disabled = busy || !pdf || pageNumber <= 1;
        next.disabled = busy || !pdf || pageNumber >= pdf.numPages;
        zoom.disabled = busy || !pdf;
    }
    async function renderPage() {
        const current = session;
        const draw = ++drawing;
        if (!pdf) return;
        controls(true);
        if (rendering) {
            rendering.cancel();
            try { await rendering.promise; } catch (_) { /* Cancelled render. */ }
        }
        try {
            const page = await pdf.getPage(pageNumber);
            if (current !== session || draw !== drawing) return;
            const width = Math.max(240, pages.clientWidth - 32);
            const scale = zoom.value === 'fit' ? Math.min(2, width / page.getViewport({scale: 1}).width) : Number(zoom.value);
            const viewport = page.getViewport({scale});
            const resolution = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(viewport.width * resolution);
            canvas.height = Math.floor(viewport.height * resolution);
            canvas.style.width = `${Math.floor(viewport.width)}px`;
            canvas.style.height = `${Math.floor(viewport.height)}px`;
            canvas.setAttribute('aria-label', `${title.textContent}, page ${pageNumber} of ${pdf.numPages}`);
            rendering = page.render({canvasContext: canvas.getContext('2d'), viewport, transform: resolution === 1 ? null : [resolution, 0, 0, resolution, 0, 0]});
            await rendering.promise;
            if (current !== session || draw !== drawing) return;
            const content = await page.getTextContent();
            if (current !== session || draw !== drawing) return;
            text.textContent = content.items.map(item => item.str || '').join(' ');
            pageLabel.textContent = `Page ${pageNumber} of ${pdf.numPages}`;
            pages.scrollTop = 0;
            status.textContent = '';
        } catch (error) {
            if (current === session && draw === drawing && error.name !== 'RenderingCancelledException') status.textContent = 'This page could not be displayed. Open the PDF in a new tab or download a copy.';
        } finally {
            if (current === session && draw === drawing) controls(false);
        }
    }
    document.querySelectorAll('[data-academic-pdf]').forEach(link => {
        link.addEventListener('click', async event => {
            event.preventDefault();
            const current = ++session;
            opener = link;
            title.textContent = link.dataset.pdfTitle;
            dialog.querySelector('[data-pdf-open]').href = link.href;
            dialog.querySelector('[data-pdf-download]').href = link.href;
            pdf = null;
            pageNumber = 1;
            zoom.value = 'fit';
            pageLabel.textContent = '';
            text.textContent = '';
            canvas.width = canvas.height = 0;
            status.textContent = 'Loading document…';
            controls(true);
            document.body.classList.add('academic-pdf-open');
            dialog.showModal();
            dialog.querySelector('[data-pdf-close]').focus();
            try {
                library ||= import(cicAcademicPdf.library + 'build/pdf.min.mjs');
                const pdfjs = await library;
                if (current !== session) return;
                pdfjs.GlobalWorkerOptions.workerSrc = cicAcademicPdf.library + 'build/pdf.worker.min.mjs';
                documentTask = pdfjs.getDocument({url: link.href, cMapUrl: cicAcademicPdf.library + 'cmaps/', cMapPacked: true, standardFontDataUrl: cicAcademicPdf.library + 'standard_fonts/', wasmUrl: cicAcademicPdf.library + 'wasm/', isEvalSupported: false});
                const loaded = await documentTask.promise;
                if (current !== session) { loaded.destroy(); return; }
                pdf = loaded;
                await renderPage();
            } catch (_) {
                if (current === session) status.textContent = 'The PDF preview is unavailable. You can open it in a new tab or download a copy.';
            }
        });
    });
    previous.addEventListener('click', () => { if (pdf && pageNumber > 1) { pageNumber--; renderPage(); } });
    next.addEventListener('click', () => { if (pdf && pageNumber < pdf.numPages) { pageNumber++; renderPage(); } });
    zoom.addEventListener('change', renderPage);
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => { if (dialog.open && pdf && zoom.value === 'fit') renderPage(); }, 150);
    });
    dialog.querySelector('[data-pdf-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => {
        session++;
        drawing++;
        if (rendering) rendering.cancel();
        if (documentTask) documentTask.destroy();
        pdf = documentTask = rendering = null;
        document.body.classList.remove('academic-pdf-open');
        if (opener) opener.focus();
    });
})();
