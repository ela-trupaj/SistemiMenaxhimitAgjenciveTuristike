
// MENAXHIMI I FOTOGRAFIVE

const imageInput = document.getElementById('foto');
const imagePreview = document.getElementById('image-preview');
const uploadArea = document.getElementById('upload-area');
const imageName = document.getElementById('image-name');
const uploadError = document.getElementById('upload-error');

let previewUrl = null;

if (imageInput && imagePreview && uploadArea && imageName && uploadError) {
    const originalImage = imagePreview.getAttribute('src');

    // Validimi i fotografise
    function validateImage(file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        uploadError.hidden = true;

        if (!allowedTypes.includes(file.type)) {
            uploadError.textContent = 'Lejohen vetëm fotografitë JPG, PNG dhe WEBP.';
            uploadError.hidden = false;
            return false;
        }

        if (file.size > 5 * 1024 * 1024) {
            uploadError.textContent = 'Fotografia nuk duhet të kalojë 5 MB.';
            uploadError.hidden = false;
            return false;
        }

        return true;
    }

    // Rikthimi i fotografise ekzistuese
    function resetPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        imageInput.value = '';
        imageName.textContent = '';

        if (originalImage) {
            imagePreview.src = originalImage;
            imagePreview.hidden = false;
        } else {
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
        }
    }

    // Paraqitja e fotografise
    function showPreview(file) {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);

        imagePreview.src = previewUrl;
        imagePreview.hidden = false;
        imageName.textContent = 'Fotografia e zgjedhur: ' + file.name;
    }

    // Zgjedhja e fotografise nga pajisja
    imageInput.addEventListener('change', function () {
        const file = this.files[0];

        if (!file || !validateImage(file)) {
            resetPreview();
            return;
        }

        showPreview(file);
    });

    // Drag & Drop
    uploadArea.addEventListener('dragover', function (event) {
        event.preventDefault();
        uploadArea.classList.add('drag-over');
    });

    uploadArea.addEventListener('dragleave', function () {
        uploadArea.classList.remove('drag-over');
    });

    uploadArea.addEventListener('drop', function (event) {
        event.preventDefault();
        uploadArea.classList.remove('drag-over');

        const file = event.dataTransfer.files[0];

        if (!file) {
            return;
        }

        if (!validateImage(file)) {
            resetPreview();
            return;
        }

        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);

        imageInput.files = dataTransfer.files;

        showPreview(file);
    });
}
