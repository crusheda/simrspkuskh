/* ==========================================================
   SIRMED V3 - DISPLAY RATING
========================================================== */

(function () {
    'use strict';

    let ratingLock = false;

    /* ==========================================================
       FULLSCREEN
    =========================================================== */

    function toggleFullscreen() {
        const element = document.getElementById('rating-display');

        if (!element) return;

        if (!document.fullscreenElement) {
            if (element.requestFullscreen) {
                element.requestFullscreen();
            } else if (element.webkitRequestFullscreen) {
                element.webkitRequestFullscreen();
            } else if (element.msRequestFullscreen) {
                element.msRequestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    }

    /* ==========================================================
       TOGGLE RATING COUNT
    =========================================================== */

    function toggleRatingCount(button) {
        const currentlyShown = button.dataset.show === '1';

        document.querySelectorAll('.display-rating-count').forEach(element => {
            element.hidden = currentlyShown;
        });

        button.dataset.show = currentlyShown ? '0' : '1';

        if (currentlyShown) {
            button.classList.remove('btn-danger');
            button.classList.add('btn-info');

            button.innerHTML = '<i class="fas fa-eye"></i>';
            button.title = 'Tampilkan Nilai Rating';
        } else {
            button.classList.remove('btn-info');
            button.classList.add('btn-danger');

            button.innerHTML = '<i class="fas fa-eye-slash"></i>';
            button.title = 'Sembunyikan Nilai Rating';
        }
    }

    /* ==========================================================
       SUBMIT RATING
    =========================================================== */

    async function submitRating(emotElement) {
        if (ratingLock) return;

        ratingLock = true;

        const rating = emotElement.dataset.rating;
        const item = emotElement.closest('.display-rating-item');
        const container = document.querySelector('.display-rating-items');

        if (!rating || !item) {
            ratingLock = false;
            return;
        }

        container?.classList.add('is-selected');

        document.querySelectorAll('.display-rating-item').forEach(el => {
            el.classList.remove('is-active');
        });

        item.classList.add('is-active');

        document.querySelectorAll('.display-rating-emot').forEach(el => {
            el.disabled = true;
        });

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            const response = await fetch('/api/v2/rating', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify({
                    rating: rating,
                    _token: csrfToken
                })
            });

            if (!response.ok) {
                throw new Error('Terjadi kesalahan saat mengirim penilaian.');
            }

            const result = await response.json();

            if (result.status === false) {
                throw new Error(result.message || 'Rating gagal disimpan.');
            }

            const countElement = document.getElementById('rating-count-' + rating);

            if (countElement) {
                const current = parseInt(countElement.textContent || '0', 10);
                countElement.textContent = current + 1;
            }

            if (typeof iziToast !== 'undefined') {
                iziToast.success({
                    title: 'Yeayy Berhasil!',
                    message: 'Terima kasih atas penilaiannya 😊.',
                    position: 'topRight'
                });
            }

        } catch (error) {

            item.classList.remove('is-active');
            container?.classList.remove('is-selected');

            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'Ahh Maaf!',
                    message: error.message || 'Terjadi kesalahan saat mengirim penilaian.',
                    position: 'topRight'
                });
            }

        } finally {

            setTimeout(() => {

                document.querySelectorAll('.display-rating-item').forEach(el => {
                    el.classList.remove('is-active');
                });

                container?.classList.remove('is-selected');

                document.querySelectorAll('.display-rating-emot').forEach(el => {
                    el.disabled = false;
                });

                ratingLock = false;

            }, 2000);
        }
    }

    /* ==========================================================
       EVENT DELEGATION
    =========================================================== */

    document.addEventListener('click', function (event) {

        const fullscreenButton = event.target.closest('#rating-fullscreen');

        if (fullscreenButton) {
            toggleFullscreen();
            return;
        }

        const countButton = event.target.closest('#rating-toggle-count');

        if (countButton) {
            toggleRatingCount(countButton);
            return;
        }

        const emotElement = event.target.closest('.display-rating-emot');

        if (emotElement) {
            submitRating(emotElement);
        }
    });

    /* ==========================================================
       LIVEWIRE EVENTS
    =========================================================== */

    document.addEventListener('livewire:init', function () {

        Livewire.on('rating-report-error', (event) => {

            if (typeof iziToast !== 'undefined') {
                iziToast.error({
                    title: 'Gagal!',
                    message: event.message || 'Gagal membuat laporan rating.',
                    position: 'topRight'
                });
            }

        });

    });

})();
