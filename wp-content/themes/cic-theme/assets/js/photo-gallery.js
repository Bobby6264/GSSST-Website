(() => {
    const photos = [...document.querySelectorAll('.gallery-photo')];
    const dialog = document.querySelector('.gallery-viewer');
    if (!photos.length || !dialog || !dialog.showModal) return;
    const full = dialog.querySelector('.gallery-full');
    const caption = dialog.querySelector('figcaption');
    let index = 0;
    let opener;
    function fitPhoto() {
        if (!full.naturalWidth || !full.naturalHeight) return;
        const area = dialog.querySelector('figure');
        const scale = Math.min(area.clientWidth / full.naturalWidth, area.clientHeight / full.naturalHeight);
        full.style.width = `${full.naturalWidth * scale}px`;
        full.style.height = `${full.naturalHeight * scale}px`;
    }
    full.addEventListener('load', fitPhoto);
    window.addEventListener('resize', fitPhoto);
    function show(next) {
        index = (next + photos.length) % photos.length;
        full.src = photos[index].href;
        full.alt = photos[index].querySelector('img').alt;
        caption.textContent = `${index + 1} / ${photos.length} — ${full.alt}`;
        history.replaceState(null, '', `#photo-${photos[index].dataset.photoKey}`);
        if (!dialog.open) {
            opener = document.activeElement;
            dialog.showModal();
            document.documentElement.classList.add('gallery-is-open');
        }
        if (full.complete) fitPhoto();
    }
    photos.forEach((photo, i) => photo.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault(); show(i);
    }));
    dialog.querySelector('.gallery-close').onclick = () => dialog.close();
    dialog.querySelector('.gallery-prev').onclick = () => show(index - 1);
    dialog.querySelector('.gallery-next').onclick = () => show(index + 1);
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault(); show(index + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
    dialog.addEventListener('click', event => {
        if (!event.target.closest('button') && event.target !== full) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('gallery-is-open');
        history.replaceState(null, '', location.pathname + location.search);
        if (opener && opener !== document.body) opener.focus();
        else photos[index].focus();
    });
    function openHash() {
        const i = photos.findIndex(photo => '#photo-' + photo.dataset.photoKey === location.hash);
        if (i >= 0) show(i);
    }
    window.addEventListener('hashchange', openHash);
    openHash();
})();
