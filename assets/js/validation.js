/**
 * MealLink Client-Side Form Validation
 * Validates forms with [data-validate="true"] before submission.
 */

document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-validate="true"]');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!validateForm(form)) {
                event.preventDefault();
            }
        });

        form.querySelectorAll('input, select, textarea').forEach((field) => {
            field.addEventListener('input', () => clearFieldError(field));
            field.addEventListener('change', () => clearFieldError(field));
        });
    });
});

function clearFieldError(field) {
    field.classList.remove('is-invalid');
    const group = field.closest('.form-group');
    if (!group) {
        return;
    }
    const errEl = group.querySelector('.field-error');
    if (errEl) {
        errEl.textContent = '';
    }
}

function setFieldError(field, message) {
    field.classList.add('is-invalid');
    const group = field.closest('.form-group');
    if (!group) {
        return;
    }
    let errEl = group.querySelector('.field-error');
    if (!errEl) {
        errEl = document.createElement('span');
        errEl.className = 'field-error';
        group.appendChild(errEl);
    }
    errEl.textContent = message;
}

function validateForm(form) {
    let valid = true;
    const fields = form.querySelectorAll('input, select, textarea');

    fields.forEach((field) => {
        if (field.disabled || field.closest('.hidden')) {
            return;
        }

        const value = field.value.trim();
        clearFieldError(field);

        if (field.hasAttribute('required') && value === '') {
            setFieldError(field, 'This field is required.');
            valid = false;
            return;
        }

        if (value === '') {
            return;
        }

        if (field.type === 'email') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                setFieldError(field, 'Please enter a valid email address.');
                valid = false;
                return;
            }
        }

        const minLength = field.getAttribute('minlength');
        if (minLength && value.length < parseInt(minLength, 10)) {
            setFieldError(field, `Must be at least ${minLength} characters.`);
            valid = false;
            return;
        }

        if (field.type === 'number') {
            const num = parseFloat(value);
            const min = field.getAttribute('min');
            const max = field.getAttribute('max');
            if (Number.isNaN(num)) {
                setFieldError(field, 'Please enter a valid number.');
                valid = false;
                return;
            }
            if (min !== null && num < parseFloat(min)) {
                setFieldError(field, `Value must be at least ${min}.`);
                valid = false;
                return;
            }
            if (max !== null && num > parseFloat(max)) {
                setFieldError(field, `Value must not exceed ${max}.`);
                valid = false;
                return;
            }
        }

        const matchTargetId = field.getAttribute('data-match');
        if (matchTargetId) {
            const target = document.getElementById(matchTargetId);
            if (target && field.value !== target.value) {
                setFieldError(field, 'Values do not match.');
                valid = false;
            }
        }
    });

    return valid;
}
