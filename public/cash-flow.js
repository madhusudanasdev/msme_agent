const sampleButton = document.querySelector('#load-sample');
const amountInputs = document.querySelectorAll('#cash-flow-form input[data-sample]');

if (sampleButton) sampleButton.hidden = false;
sampleButton?.addEventListener('click', () => {
    for (const input of amountInputs) {
        input.value = input.dataset.sample;
    }
});

const passwordToggle = document.querySelector('#password-toggle');
const passwordInput = document.querySelector('#password');

if (passwordToggle && passwordInput) {
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    });
}

const demoLogins = document.querySelector('#demo-logins');
if (demoLogins) {
    demoLogins.hidden = false;
    for (const button of demoLogins.querySelectorAll('button')) {
        button.addEventListener('click', () => {
            button.form.elements.email.value = button.dataset.email;
            passwordInput.value = demoLogins.dataset.password;
        });
    }
}

const schemeJurisdiction = document.querySelector('[data-scheme-jurisdiction]');

if (schemeJurisdiction) {
    const stateField = schemeJurisdiction.form.querySelector('[data-scheme-state]');
    const stateSelect = stateField.querySelector('select');
    const stateError = stateField.querySelector('.error');
    const jurisdictionField = schemeJurisdiction.closest('.field');
    const jurisdictionDescription = schemeJurisdiction.getAttribute('aria-describedby');

    const syncStateField = () => {
        const isStateDocument = schemeJurisdiction.value === 'state';
        stateField.hidden = !isStateDocument;
        stateSelect.disabled = !isStateDocument;

        if (stateError) {
            (isStateDocument ? stateField : jurisdictionField).append(stateError);
            const descriptions = [jurisdictionDescription, isStateDocument ? null : stateError.id].filter(Boolean);
            if (descriptions.length) {
                schemeJurisdiction.setAttribute('aria-describedby', descriptions.join(' '));
            } else {
                schemeJurisdiction.removeAttribute('aria-describedby');
            }
        }
    };

    syncStateField();
    schemeJurisdiction.addEventListener('change', syncStateField);
    window.addEventListener('pageshow', syncStateField);
}

const schemePdf = document.querySelector('[data-scheme-pdf]');

if (schemePdf) {
    const filename = schemePdf.form.querySelector('[data-scheme-filename]');
    const reselect = schemePdf.form.querySelector('#pdf-reselect');
    const pdfDescriptions = schemePdf.getAttribute('aria-describedby').split(' ');

    const warning = schemePdf.form.querySelector('#pdf-size-warning');
    const syncPdfName = () => {
        let selectedFile = schemePdf.files[0];
        if (selectedFile && selectedFile.size > Number(schemePdf.dataset.maxBytes)) {
            schemePdf.value = '';
            selectedFile = null;
            warning.hidden = false;
        } else {
            warning.hidden = true;
        }
        filename.hidden = !selectedFile;
        filename.textContent = selectedFile ? `Selected file: ${selectedFile.name}` : '';
        if (reselect) {
            reselect.hidden = Boolean(selectedFile);
            schemePdf.setAttribute('aria-describedby', pdfDescriptions.filter(
                id => id !== reselect.id || !selectedFile
            ).join(' '));
        }
    };

    syncPdfName();
    schemePdf.addEventListener('change', syncPdfName);
    schemePdf.form.addEventListener('submit', event => {
        syncPdfName();
        if (!schemePdf.files.length) {
            event.preventDefault();
            schemePdf.focus();
        }
    });
    window.addEventListener('pageshow', syncPdfName);
}
