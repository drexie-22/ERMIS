(function () {
    function attach(root, data) {
        const saved = JSON.parse(root.dataset.saved);
        const checkbox = root.querySelector('#same_as_present');
        const field = (prefix, part) => root.querySelector('[name="' + prefix + '_' + part + '_code"]');
        function options(select, rows, value) {
            select.replaceChildren(new Option('Select...', ''));
            rows.slice().sort((a, b) => a.name.localeCompare(b.name)).forEach(row => select.add(new Option(row.name, row.id)));
            select.value = value || '';
        }
        function cityOptions(prefix, value) {
            options(field(prefix, 'municipality'), data.municipalities.filter(row => row.province === field(prefix, 'province').value), value);
        }
        function barangayOptions(prefix, value) {
            options(field(prefix, 'barangay'), data.barangays.filter(row => row.municipality === field(prefix, 'municipality').value), value);
        }
        function sync() {
            if (checkbox.checked) {
                field('permanent', 'province').value = field('present', 'province').value;
                cityOptions('permanent', field('present', 'municipality').value);
                barangayOptions('permanent', field('present', 'barangay').value);
            }
            ['province', 'municipality', 'barangay'].forEach(part => { field('permanent', part).disabled = checkbox.checked; });
        }
        ['present', 'permanent'].forEach(prefix => {
            options(field(prefix, 'province'), data.provinces, saved[prefix + '_province_code']);
            cityOptions(prefix, saved[prefix + '_municipality_code']);
            barangayOptions(prefix, saved[prefix + '_barangay_code']);
            field(prefix, 'province').addEventListener('change', () => { cityOptions(prefix); barangayOptions(prefix); if (prefix === 'present') sync(); });
            field(prefix, 'municipality').addEventListener('change', () => { barangayOptions(prefix); if (prefix === 'present') sync(); });
            field(prefix, 'barangay').addEventListener('change', () => { if (prefix === 'present') sync(); });
        });
        checkbox.checked = ['province', 'municipality', 'barangay'].every(part => field('present', part).value && field('present', part).value === field('permanent', part).value);
        checkbox.addEventListener('change', sync);
        sync();
    }
    function init() {
        document.querySelectorAll('.enrollment-address:not([data-ready])').forEach(root => {
            root.dataset.ready = 'loading';
            const source = document.querySelector('script[src*="dist/js/enrollment-address.js"]').src;
            fetch(new URL('../../assets/geography/philippines.json', source)).then(response => {
                if (!response.ok) throw new Error('Location data unavailable.');
                return response.json();
            }).then(data => { attach(root, data); root.dataset.ready = 'true'; }).catch(() => {
                root.querySelector('.address-error').textContent = 'Unable to load local address data. Reload the form and try again.';
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
