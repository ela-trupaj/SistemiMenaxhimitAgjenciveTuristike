// KERKIMI DHE FILTRIMI I REZERVIMEVE

const bookingSearch = document.getElementById('booking-search');
const bookingFilter = document.getElementById('booking-filter');

if (bookingSearch && bookingFilter) {
    const rows = [...document.querySelectorAll('[data-booking-status]')];
    const from = document.getElementById('booking-from');
    const to = document.getElementById('booking-to');
    const size = document.getElementById('booking-size');
    const prev = document.getElementById('booking-prev');
    const next = document.getElementById('booking-next');

    let page = 1;
    let filtered = [];

    function filterBookings(reset = true) {
        if (reset) {
            page = 1;
        }

        const query = bookingSearch.value.trim().toLowerCase();

        filtered = rows.filter(row => {
            const date = row.dataset.bookingDate;

            return row.textContent.toLowerCase().includes(query) &&
                (!bookingFilter.value ||
                    row.dataset.bookingStatus === bookingFilter.value) &&
                (!from.value || (date && date >= from.value)) &&
                (!to.value || (date && date <= to.value));
        });

        document.getElementById('booking-pagination').style.display =
            filtered.length > 10 ? '' : 'none';

        const limit = Number(size.value);
        const pages = Math.max(1, Math.ceil(filtered.length / limit));

        page = Math.min(page, pages);

        rows.forEach(row => {
            row.hidden = true;
        });

        filtered.slice((page - 1) * limit, page * limit).forEach(row => {
            row.hidden = false;
        });

        document.getElementById('booking-empty').hidden =
            filtered.length !== 0;

        document.getElementById('booking-count').textContent =
            filtered.length;

        document.getElementById('booking-page').textContent =
            page + ' / ' + pages;

        prev.disabled = page <= 1;
        next.disabled = page >= pages;
    }

    [bookingSearch, bookingFilter, from, to, size].forEach(input => {
        input.addEventListener(
            input === bookingSearch ? 'input' : 'change',
            () => filterBookings()
        );
    });

    document.getElementById('booking-apply').addEventListener('click', () => {
        filterBookings();
    });

    prev.addEventListener('click', () => {
        page--;
        filterBookings(false);
    });

    next.addEventListener('click', () => {
        page++;
        filterBookings(false);
    });

    filterBookings();
}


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
        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        uploadError.hidden = true;

        if (!allowedTypes.includes(file.type)) {
            uploadError.textContent =
                'Lejohen vetëm fotografitë JPG, PNG dhe WEBP.';

            uploadError.hidden = false;

            return false;
        }

        if (file.size > 5 * 1024 * 1024) {
            uploadError.textContent =
                'Fotografia nuk duhet të kalojë 5 MB.';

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

        imageName.textContent =
            'Fotografia e zgjedhur: ' + file.name;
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


// MENAXHIMI DINAMIK I ITINERARIT

const itineraryDays = document.getElementById('itinerary-days');

if (itineraryDays) {
    const addDay = document.getElementById('add-itinerary-day');

    // Numerimi i diteve
    function renumberDays() {
        itineraryDays.querySelectorAll('.itinerary-day').forEach((day, i) => {
            day.querySelector('strong').textContent = 'Dita ' + (i + 1);

            day.querySelectorAll('[data-name]').forEach(input => {
                input.name = `itinerari[${i}][${input.dataset.name}]`;
            });
        });
    }

    // Shtimi i nje dite te re
    addDay.addEventListener('click', () => {
        const day = document.createElement('div');

        day.className = 'itinerary-day';

        day.innerHTML = `
            <div class="itinerary-day-head">
                <strong></strong>

                <button
                    type="button"
                    class="danger-link remove-day"
                    aria-label="Largo ditën"
                >
                    <i class="bx bx-trash"></i>
                    Largo
                </button>
            </div>

            <label>
                Titulli
                <input
                    type="text"
                    data-name="titulli"
                    maxlength="150"
                    required
                >
            </label>

            <label>
                Përshkrimi i aktiviteteve
                <textarea
                    data-name="pershkrimi"
                    rows="3"
                    required
                ></textarea>
            </label>
        `;

        itineraryDays.appendChild(day);

        renumberDays();

        day.querySelector('input').focus();
    });

    // Largimi i nje dite
    itineraryDays.addEventListener('click', event => {
        const button = event.target.closest('.remove-day');

        if (button) {
            button.closest('.itinerary-day').remove();

            renumberDays();
        }
    });

    // Validimi i programit te udhetimit
    itineraryDays.closest('form').addEventListener('submit', event => {
        const error = document.getElementById('itinerary-error');
        const start = document.getElementById('data_nisjes').value;
        const end = document.getElementById('data_kthimit').value;

        const count = itineraryDays.children.length;

        const expected =
            (Date.parse(end) - Date.parse(start)) / 86400000 + 1;

        const invalid = [
            ...itineraryDays.querySelectorAll('input, textarea')
        ].find(input => {
            return !input.value.trim() || !input.validity.valid;
        });

        let message = '';

        if (invalid) {
            message =
                'Plotësoni titullin dhe përshkrimin e secilës ditë.';
        } else if (
            count &&
            Number.isFinite(expected) &&
            expected !== count
        ) {
            message =
                'Programi duhet të ketë ' + expected + ' ditë.';
        }

        error.textContent = message;
        error.hidden = !message;

        if (message) {
            event.preventDefault();
            event.stopImmediatePropagation();

            (invalid || addDay).focus();
        }
    }, true);
}


// VALIDIMI I FORMULARIT

const entityForm = document.querySelector('.entity-form');

if (entityForm) {
    const fields = entityForm.querySelectorAll(
        '.field input:not([type="file"]), .field select, .field textarea'
    );

    const notice = document.querySelector('.form-notice');
    const departure = entityForm.querySelector('#data_nisjes');
    const arrival = entityForm.querySelector('#data_kthimit');

    // Validimi i seciles fushe
    function validateField(input) {
        const field = input.closest('.field');
        const error = field.querySelector('.field-error');

        let message = '';

        if (input.required && input.value.trim() === '') {
            message = 'Kjo fushë është e detyrueshme.';
        } else if (!input.validity.valid) {
            message = 'Shënoni një vlerë të vlefshme.';
        } else if (
            input === arrival &&
            departure &&
            departure.value &&
            arrival.value &&
            arrival.value < departure.value
        ) {
            message =
                'Data e kthimit nuk mund të jetë para nisjes.';
        }

        field.classList.toggle('has-error', message !== '');

        input.setAttribute(
            'aria-invalid',
            message ? 'true' : 'false'
        );

        input.setAttribute('aria-describedby', error.id);

        error.textContent = message;
        error.hidden = message === '';

        return message === '';
    }

    // Validimi gjate plotesimit
    fields.forEach(function (input) {
        const field = input.closest('.field');

        input.setAttribute(
            'aria-describedby',
            field.querySelector('.field-error').id
        );

        input.setAttribute(
            'aria-invalid',
            field.classList.contains('has-error') ? 'true' : 'false'
        );

        function updateField() {
            if (field.classList.contains('has-error')) {
                validateField(input);
            }

            if (
                input === departure &&
                arrival &&
                arrival.closest('.field').classList.contains('has-error')
            ) {
                validateField(arrival);
            }
        }

        input.addEventListener('input', updateField);
        input.addEventListener('change', updateField);
    });

    // Validimi para dergimit te formularit
    entityForm.addEventListener('submit', function (event) {
        let firstInvalid = null;

        fields.forEach(function (input) {
            if (!validateField(input) && !firstInvalid) {
                firstInvalid = input;
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            event.stopImmediatePropagation();

            notice.querySelector('p').textContent =
                'Kontrolloni fushat e shënuara dhe provoni përsëri.';

            notice.hidden = false;

            firstInvalid.focus();
        }
    }, true);
}


// KERKIMI DHE FILTRIMI I PAGESAVE

const paymentSearch = document.getElementById('payment-search');
const paymentStatus = document.getElementById('payment-status');
const paymentMethod = document.getElementById('payment-method');

if (paymentSearch && paymentStatus && paymentMethod) {
    const paymentRows = document.querySelectorAll('[data-payment-status]');

    // Filtrimi i pagesave
    function filterPayments() {
        const query = paymentSearch.value.trim().toLowerCase();

        let count = 0;

        paymentRows.forEach(row => {
            const matches =
                row.textContent.toLowerCase().includes(query) &&
                (
                    !paymentStatus.value ||
                    row.dataset.paymentStatus === paymentStatus.value
                ) &&
                (
                    !paymentMethod.value ||
                    row.dataset.paymentMethod === paymentMethod.value
                );

            row.hidden = !matches;

            if (matches) {
                count++;
            }
        });

        document.getElementById('payment-count').textContent = count;

        document.getElementById('payment-empty').hidden =
            count !== 0;
    }

    // Kerkimi sipas tekstit
    paymentSearch.addEventListener('input', filterPayments);

    // Filtrimi sipas statusit
    paymentStatus.addEventListener('change', filterPayments);

    // Filtrimi sipas metodes se pageses
    paymentMethod.addEventListener('change', filterPayments);
}