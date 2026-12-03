// MENYJA RESPONSIVE
const menuButton = document.querySelector('.menu-toggle');
const navLinks = document.querySelector('.nav-links');

if (menuButton && navLinks) {
    function updateMenu(open) {
        navLinks.classList.toggle('open', open);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.setAttribute('aria-label', open ? 'Mbyll menynë' : 'Hap menynë');
        menuButton.querySelector('i').className = open ? 'bx bx-x' : 'bx bx-menu';
    }

    menuButton.addEventListener('click', () => {
        updateMenu(!navLinks.classList.contains('open'));
    });

    navLinks.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
            updateMenu(false);
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            updateMenu(false);
        }
    });
}

// DATAT E UDHETIMIT
const departure = document.getElementById('departure');
const returnDate = document.getElementById('return-date');

function localDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const today = localDate(new Date());

if (departure && returnDate) {
    departure.min = today;
    returnDate.min = departure.value || today;

    departure.addEventListener('change', () => {
        returnDate.min = departure.value || today;

        if (returnDate.value && returnDate.value < returnDate.min) {
            returnDate.value = '';
        }
    });
}

// KERKIMI I DESTINACIONEVE
const destinationInput = document.getElementById('destination');
const destinationId = document.getElementById('destination-id');
const suggestions = document.getElementById('destination-suggestions');

let searchTimer;
let searchController;

if (destinationInput && destinationId && suggestions) {
    destinationInput.addEventListener('input', () => {
        const search = destinationInput.value.trim();

        destinationId.value = '';
        suggestions.replaceChildren();
        suggestions.hidden = true;

        clearTimeout(searchTimer);

        if (searchController) {
            searchController.abort();
        }

        if (search.length < 2) {
            return;
        }

        searchTimer = setTimeout(async () => {
            searchController = new AbortController();

            try {
                const response = await fetch(
                    `api/search_destinations.php?q=${encodeURIComponent(search)}`,
                    { signal: searchController.signal }
                );

                if (!response.ok) {
                    throw new Error('Kërkimi dështoi.');
                }

                const destinations = await response.json();

                if (!Array.isArray(destinations) || destinationInput.value.trim() !== search) {
                    return;
                }

                suggestions.replaceChildren();

                if (destinations.length === 0) {
                    const message = document.createElement('button');

                    message.type = 'button';
                    message.disabled = true;
                    message.textContent = 'Nuk u gjet asnjë destinacion.';

                    suggestions.appendChild(message);
                } else {
                    destinations.forEach(destination => {
                        const button = document.createElement('button');

                        button.type = 'button';
                        button.textContent = `${destination.emri}, ${destination.shteti}`;

                        button.addEventListener('click', () => {
                            destinationInput.value = destination.emri;
                            destinationId.value = destination.id;
                            suggestions.hidden = true;
                        });

                        suggestions.appendChild(button);
                    });
                }

                suggestions.hidden = false;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    suggestions.hidden = true;
                }
            }
        }, 300);
    });

    document.addEventListener('click', event => {
        if (!destinationInput.contains(event.target) && !suggestions.contains(event.target)) {
            suggestions.hidden = true;
        }
    });

    destinationInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            suggestions.hidden = true;
        }
    });
}

// VALIDIMI I KERKIMIT
const searchForm = document.getElementById('search-form');
const feedback = document.getElementById('search-feedback');

if (searchForm && departure && returnDate) {
    searchForm.addEventListener('submit', event => {
        if (feedback) {
            feedback.textContent = '';
        }

        if (destinationInput && !destinationInput.value.trim()) {
            event.preventDefault();

            if (feedback) {
                feedback.textContent = 'Ju lutemi shkruani destinacionin.';
            }

            destinationInput.focus();
            return;
        }

        if (!departure.value || !returnDate.value) {
            event.preventDefault();

            if (feedback) {
                feedback.textContent = 'Ju lutemi zgjidhni datën e nisjes dhe të kthimit.';
            }

            return;
        }

        if (departure.value < today) {
            event.preventDefault();

            if (feedback) {
                feedback.textContent = 'Data e nisjes nuk mund të jetë në të kaluarën.';
            }

            departure.focus();
            return;
        }

        if (returnDate.value < departure.value) {
            event.preventDefault();

            if (feedback) {
                feedback.textContent = 'Data e kthimit nuk mund të jetë para datës së nisjes.';
            }

            returnDate.focus();
        }
    });
}

// SLIDER I DESTINACIONEVE
const sliderNext = document.getElementById('slider-next');
const destinationsTrack = document.getElementById('destinations-track');

if (sliderNext && destinationsTrack) {
    function updateSlider() {
        sliderNext.hidden = destinationsTrack.scrollWidth <= destinationsTrack.clientWidth;
    }

    sliderNext.addEventListener('click', () => {
        const end = destinationsTrack.scrollLeft + destinationsTrack.clientWidth;

        if (end >= destinationsTrack.scrollWidth - 5) {
            destinationsTrack.scrollTo({
                left: 0,
                behavior: 'smooth'
            });
        } else {
            destinationsTrack.scrollBy({
                left: 240,
                behavior: 'smooth'
            });
        }
    });

    window.addEventListener('resize', updateSlider);

    updateSlider();
}

// VITI NE FOOTER
const footerYear = document.getElementById('year');

if (footerYear) {
    footerYear.textContent = new Date().getFullYear();
}

// PAGE LOADER
const loader = document.getElementById('page-loader');
const loaderMessage = document.getElementById('loader-message');
const spinner = document.querySelector('.loader-spinner');
const offlineIcon = document.getElementById('offline-icon');

if (loader) {
    function hideLoader() {
        loader.classList.add('hidden');
    }

    function updateConnection() {
        if (!navigator.onLine) {
            loader.classList.remove('hidden');

            if (spinner) spinner.style.display = 'none';
            if (offlineIcon) offlineIcon.hidden = false;
            if (loaderMessage) {
                loaderMessage.textContent = 'Nuk ka lidhje me internetin.';
            }
        } else {
            hideLoader();
        }
    }

    window.addEventListener('online', updateConnection);
    window.addEventListener('offline', updateConnection);

    updateConnection();
}