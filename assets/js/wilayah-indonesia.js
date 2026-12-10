(function () {
    'use strict';

    /**
     * Hubungkan pasangan dropdown Provinsi -> Kota/Kabupaten menggunakan window.WILAYAH_INDONESIA.
     */
    function initWilayahCascade(provinsiEl, kotaEl) {
        if (!provinsiEl || !kotaEl || typeof window.WILAYAH_INDONESIA !== 'object') {
            return;
        }

        const data = window.WILAYAH_INDONESIA;
        const selectedProv = provinsiEl.dataset.selected || '';
        const selectedKota = kotaEl.dataset.selected || '';

        const populateProvinsi = () => {
            const provinces = Object.keys(data);
            provinsiEl.innerHTML = '<option value="">-- Pilih Provinsi --</option>';
            provinces.forEach((prov) => {
                const opt = document.createElement('option');
                opt.value = prov;
                opt.textContent = prov;
                if (prov === selectedProv) {
                    opt.selected = true;
                }
                provinsiEl.appendChild(opt);
            });
        };

        const populateKota = (provinsi, preselectKota) => {
            const cities = Array.isArray(data[provinsi]) ? data[provinsi] : [];
            kotaEl.innerHTML = '';

            if (!provinsi || cities.length === 0) {
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '-- Pilih Provinsi Terlebih Dahulu --';
                kotaEl.appendChild(emptyOpt);
                kotaEl.disabled = true;
                return;
            }

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '-- Pilih Kota / Kabupaten --';
            kotaEl.appendChild(defaultOpt);

            cities.forEach((city) => {
                const opt = document.createElement('option');
                opt.value = city;
                opt.textContent = city;
                if (preselectKota && city === preselectKota) {
                    opt.selected = true;
                }
                kotaEl.appendChild(opt);
            });
            kotaEl.disabled = false;
        };

        populateProvinsi();
        populateKota(provinsiEl.value || selectedProv, selectedKota);

        provinsiEl.addEventListener('change', function () {
            populateKota(this.value, '');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-wilayah-pair]').forEach((container) => {
            const provEl = container.querySelector('[data-wilayah-provinsi]');
            const kotaEl = container.querySelector('[data-wilayah-kota]');
            initWilayahCascade(provEl, kotaEl);
        });
    });
})();
