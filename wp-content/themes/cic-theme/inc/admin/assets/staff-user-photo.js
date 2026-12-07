document.addEventListener('DOMContentLoaded', () => {
    const choose = document.getElementById('cic-staff-choose-photo');
    if (!choose) return;

    const field = document.getElementById('cic-staff-photo');
    const preview = document.querySelector('#cic-staff-photo-preview [data-image-frame]');
    const picker = wp.media({
        title: 'Choose staff photo',
        button: { text: 'Use this photo' },
        library: { type: 'image' },
        multiple: false,
    });
    picker.on('select', () => {
        const photo = picker.state().get('selection').first().toJSON();
        field.value = photo.id;
        preview.dispatchEvent(new CustomEvent('cic:frame-image', {
            bubbles: true, detail: photo.sizes?.large?.url || photo.url
        }));
    });
    choose.addEventListener('click', () => picker.open());
    document.getElementById('cic-staff-remove-photo').addEventListener('click', () => {
        field.value = '';
        preview.dispatchEvent(new CustomEvent('cic:frame-image', { bubbles: true, detail: '' }));
    });
});
