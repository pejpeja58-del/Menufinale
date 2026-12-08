// JavaScript i vogël për panelin e adminit (pa biblioteka të jashtme)

// 1) Konfirmim para veprimeve të rrezikshme:  <form data-confirm="Je i sigurt?">
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// 2) Filtrat që dërgohen vetë kur ndryshon zgjedhja:  <select data-autosubmit>
document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
    select.addEventListener('change', function () {
        select.form.submit();
    });
});

// 3) Parapamje e fotos para ngarkimit
var imageInput = document.getElementById('image');
var imagePreview = document.getElementById('image-preview');

if (imageInput && imagePreview) {
    imageInput.addEventListener('change', function () {
        var file = imageInput.files && imageInput.files[0];
        if (!file || file.type.indexOf('image/') !== 0) {
            return;
        }
        var img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = 'Parapamje';
        imagePreview.innerHTML = '';
        imagePreview.appendChild(img);
    });
}
