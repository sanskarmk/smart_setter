// Small progressive-enhancement helpers. The app works without JavaScript.

// Confirm before destructive actions:  <form data-confirm="Delete this question?">
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Live preview of a chosen question image.
var imageInput = document.getElementById('image');
var imagePreview = document.getElementById('image-preview');
if (imageInput && imagePreview) {
    imageInput.addEventListener('change', function () {
        var file = imageInput.files && imageInput.files[0];
        if (!file) {
            imagePreview.hidden = true;
            return;
        }
        imagePreview.src = URL.createObjectURL(file);
        imagePreview.hidden = false;
    });
}

// Blueprint editor: show a live tag count while typing.
var blueprint = document.getElementById('blueprint');
var blueprintCount = document.getElementById('blueprint-count');
if (blueprint && blueprintCount) {
    var update = function () {
        var tags = blueprint.value.split(/[\s,;]+/).filter(Boolean);
        blueprintCount.textContent = tags.length + ' slot' + (tags.length === 1 ? '' : 's');
    };
    blueprint.addEventListener('input', update);
    update();
}

// Print button and the "hide tags" toggle on the generated paper.
document.addEventListener('click', function (event) {
    if (event.target.closest('[data-print]')) {
        window.print();
    }
});
var tagToggle = document.querySelector('[data-toggle-tags]');
if (tagToggle) {
    tagToggle.addEventListener('change', function () {
        document.body.classList.toggle('hide-tags', tagToggle.checked);
    });
}
