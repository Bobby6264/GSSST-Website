(() => {
    function render(control) {
        const image = control.querySelector('img');
        const value = name => control.querySelector(`[data-frame-value="${name}"]`).value;
        const position = `${value('x')}% ${value('y')}%`;
        image.style.objectPosition = position;
        image.style.transformOrigin = position;
        image.style.scale = Number(value('zoom')) / 100;
    }

    function reset(control) {
        control.querySelector('[data-frame-enabled]').value = '0';
        control.querySelector('[data-frame-value="x"]').value = '50';
        control.querySelector('[data-frame-value="y"]').value = control.dataset.frameDefaultY;
        control.querySelector('[data-frame-value="zoom"]').value = '100';
        render(control);
    }

    document.addEventListener('input', event => {
        if (!event.target.matches('[data-frame-value]')) return;
        const control = event.target.closest('[data-image-frame]');
        control.querySelector('[data-frame-enabled]').value = '1';
        render(control);
    });

    document.addEventListener('click', event => {
        const resetButton = event.target.closest('[data-frame-reset]');
        if (resetButton) reset(resetButton.closest('[data-image-frame]'));
    });

    document.addEventListener('cic:frame-image', event => {
        const control = event.target;
        const image = control.querySelector('img');
        if (event.detail) image.src = event.detail;
        else image.removeAttribute('src');
        control.hidden = !event.detail;
        reset(control);
    });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-person-photo-picker]').forEach(picker => {
            const field = picker.querySelector('[data-person-photo-id]');
            const control = picker.querySelector('[data-image-frame]');
            const remove = picker.querySelector('[data-person-photo-remove]');
            const media = wp.media({ title: 'Choose a profile photo', library: { type: 'image' }, multiple: false });
            const show = (id, url) => {
                field.value = id;
                control.dispatchEvent(new CustomEvent('cic:frame-image', { bubbles: true, detail: url }));
                remove.hidden = !url;
            };
            media.on('select', () => {
                const image = media.state().get('selection').first().toJSON();
                show(image.id, image.sizes?.large?.url || image.url);
            });
            picker.querySelector('[data-person-photo-choose]').addEventListener('click', () => media.open());
            remove.addEventListener('click', () => show('', ''));
        });
    });
})();
