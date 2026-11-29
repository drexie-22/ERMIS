/* Shared by enrollment applications and the staff student create/edit form. */
window.EnrollmentForm = {
    attach: function (form, textFields, requireAll) {
        requireAll = requireAll !== false;
        function requiredControls() {
            return Array.from(form.elements).filter(function (field) {
                return field.name && !field.disabled && !field.readOnly &&
                    !['hidden','checkbox','radio','submit','button'].includes(field.type) &&
                    field.name !== 'guardian_relationship_other';
            });
        }
        if (requireAll) requiredControls().forEach(function (field) { field.required = true; });
        var guardianNA = form.elements.namedItem('guardian_na');
        var guardianFields = ['guardian_name','guardian_address','guardian_relationship','guardian_number','guardian_relationship_other']
            .map(function (name) { return form.elements.namedItem(name); }).filter(Boolean);
        var guardianRequired = guardianFields.map(function (field) { return field.required; });
        function updateGuardian() {
            guardianFields.forEach(function (field, index) {
                field.disabled = guardianNA.checked;
                field.required = !guardianNA.checked && guardianRequired[index];
                field.setCustomValidity('');
                // Existing N/A behavior clears stale details on a toggle.
                if (guardianNA.checked || field.value === 'N/A') field.value = '';
            });
            var relationship = form.elements.namedItem('guardian_relationship');
            if (relationship) relationship.dispatchEvent(new Event('change'));
        }
        if (guardianNA) {
            if (form.elements.namedItem('guardian_name').value === 'N/A') guardianNA.checked = true;
            guardianNA.addEventListener('change', updateGuardian);
            updateGuardian();
        }
        function validateRequired(field) {
            field.setCustomValidity(field.required && !field.value.trim()
                ? (field.name.replace(/_/g, ' ') + ' is required.') : '');
        }
        Array.from(form.elements).forEach(function (field) {
            if (field.setCustomValidity) field.addEventListener('input', function () { validateRequired(field); });
        });
        function normalize(value) {
            return value.trim().replace(/(^|[\s\-\u2010\u2011])(\p{L}[\p{L}\p{M}'’]*)/gu, function (_, boundary, initial) {
                return boundary + (initial === initial.toLowerCase() ? initial.charAt(0).toUpperCase() + initial.slice(1) : initial);
            });
        }
        var fields = textFields.concat(['guardian_relationship_other']).map(function (name) {
            return form.elements.namedItem(name);
        }).filter(function (field) {
            return field && (field.tagName === 'TEXTAREA' || field.type === 'text');
        });
        fields.forEach(function (field) {
            // Do not rewrite historical prefilled values just by opening a form.
            field.addEventListener('blur', function () { field.value = normalize(field.value); });
        });
        var contacts = ['contact','guardian_number'].map(function (name) { return form.elements.namedItem(name); }).filter(Boolean);
        function validateMobile() {
            contacts.forEach(function (contact) {
                if (contact.disabled) { contact.setCustomValidity(''); return; }
                var valid = /^09[0-9]{9}$/.test(contact.value);
                if (!requireAll && contact.name === 'guardian_number' && (!contact.value || contact.value === 'N/A')) valid = true;
                contact.setCustomValidity(valid ? '' : 'Mobile number must contain exactly 11 digits and start with 09.');
            });
        }
        // Reject malformed input rather than stripping symbols or truncating it
        // into a different, apparently valid number.
        contacts.forEach(function (contact) { contact.addEventListener('input', validateMobile); });
        return {
            validate: function () {
                fields.forEach(function (field) { field.value = normalize(field.value); });
                if (requireAll) requiredControls().forEach(function (field) { field.required = true; });
                Array.from(form.elements).forEach(function (field) { if (field.setCustomValidity) validateRequired(field); });
                validateMobile();
                return form.reportValidity();
            }
        };
    }
};
