/**
 * MediPass Ghana — Client-Side Form Validation
 * 
 * Pure vanilla JS — no dependencies.
 * Validates all auth and data-entry forms before submission.
 */

'use strict';""

// ─── Validation Rules ─────────────────────────────────────────────────────────
const Rules = {
    required: (val) => val.trim() !== '' || 'This field is required.',
    email:    (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) || 'Enter a valid email address.',
    minLen:   (n)  => (val) => val.length >= n || `Must be at least ${n} characters.`,
    maxLen:   (n)  => (val) => val.length <= n || `Must not exceed ${n} characters.`,
    phone:    (val) => /^\+?[0-9]{10,15}$/.test(val.replace(/\s/g, '')) || 'Enter a valid phone number (10-15 digits).',
    date:     (val) => !isNaN(Date.parse(val)) || 'Enter a valid date.',
    notFuture:(val) => new Date(val) <= new Date() || 'Date cannot be in the future.',
    strongPw: (val) => {
        if (val.length < 8)         return 'Password must be at least 8 characters.';
        if (!/[A-Z]/.test(val))     return 'Must contain at least one uppercase letter.';
        if (!/[a-z]/.test(val))     return 'Must contain at least one lowercase letter.';
        if (!/[0-9]/.test(val))     return 'Must contain at least one number.';
        if (!/[\W_]/.test(val))     return 'Must contain at least one special character.';
        return true;
    },
    nhis: (val) => val === '' || /^NHIS-[A-Z]{2,4}-\d{2}-\d{6,8}$/.test(val) || 'Invalid NHIS format (e.g. NHIS-AC-01-1234567).',
    nationalId: (val) => val === '' || /^GHA-\d{9,12}-\d{1,2}$/.test(val) || 'Invalid Ghana Card format (e.g. GHA-200190123-4).',
    licenseNo:  (val) => val.trim().length >= 4 || 'Enter a valid license number.',
};

// ─── Validator Class ──────────────────────────────────────────────────────────
class FormValidator {
    /**
     * @param {HTMLFormElement} form
     * @param {Object} schema  { fieldName: [ruleFn, ...], ... }
     */
    constructor(form, schema) {
        this.form   = form;
        this.schema = schema;
        this.errors = {};
    }

    validate() {
        this.errors = {};
        let isValid = true;

        for (const [fieldName, rules] of Object.entries(this.schema)) {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (!field || field.closest('[data-hidden]')?.style.display === 'none') continue;

            const value = field.value;

            for (const rule of rules) {
                const result = rule(value);
                if (result !== true) {
                    this.errors[fieldName] = result;
                    isValid = false;
                    break;
                }
            }
        }

        this.renderErrors();
        return isValid;
    }

    renderErrors() {
        // Clear previous errors
        this.form.querySelectorAll('.form-error').forEach(el => el.remove());
        this.form.querySelectorAll('.is-invalid, .is-valid').forEach(el => {
            el.classList.remove('is-invalid', 'is-valid');
        });

        // Mark valid fields
        for (const [fieldName] of Object.entries(this.schema)) {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (!field) continue;
            if (!this.errors[fieldName]) {
                if (field.value.trim()) field.classList.add('is-valid');
            }
        }

        // Render error messages
        for (const [fieldName, message] of Object.entries(this.errors)) {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (!field) continue;

            field.classList.add('is-invalid');

            const errEl = document.createElement('p');
            errEl.className = 'form-error';
            errEl.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg> ${message}`;

            // Insert after the input or its wrapper
            const wrapper = field.closest('.input-group') || field;
            wrapper.insertAdjacentElement('afterend', errEl);
        }

        // Focus first error field
        const firstError = Object.keys(this.errors)[0];
        if (firstError) {
            this.form.querySelector(`[name="${firstError}"]`)?.focus();
        }
    }

    clearErrors() {
        this.errors = {};
        this.renderErrors();
    }
}

// ─── Password strength indicator ──────────────────────────────────────────────
function initPasswordStrength(inputId, indicatorId) {
    const input     = document.getElementById(inputId);
    const indicator = document.getElementById(indicatorId);
    if (!input || !indicator) return;

    input.addEventListener('input', () => {
        const val = input.value;
        const score = [
            val.length >= 8,
            /[A-Z]/.test(val),
            /[a-z]/.test(val),
            /[0-9]/.test(val),
            /[\W_]/.test(val),
        ].filter(Boolean).length;

        const labels = ['', 'Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        const colors = ['', '#EF4444', '#F59E0B', '#F59E0B', '#10B981', '#059669'];
        const widths = [0, 20, 40, 60, 80, 100];

        indicator.innerHTML = `
            <div style="height:4px;background:#E2E8F0;border-radius:2px;margin-top:6px;overflow:hidden;">
                <div style="height:100%;width:${widths[score]}%;background:${colors[score]};border-radius:2px;transition:all 0.3s ease;"></div>
            </div>
            <span style="font-size:0.7rem;color:${colors[score]};font-weight:600;margin-top:3px;display:block;">
                ${labels[score] ? 'Strength: ' + labels[score] : ''}
            </span>
        `;
    });
}

// ─── Password visibility toggle ───────────────────────────────────────────────
function initPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.passwordToggle;
            const input    = document.getElementById(targetId);
            if (!input) return;
            const isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            btn.innerHTML = isText
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" x2="23" y1="1" y2="23"/></svg>';
        });
    });
}

// ─── Login Form ───────────────────────────────────────────────────────────────
function initLoginForm() {
    const form = document.getElementById('login-form');
    if (!form) return;

    const validator = new FormValidator(form, {
        email:    [Rules.required, Rules.email],
        password: [Rules.required, Rules.minLen(6)],
    });

    initPasswordToggle();

    form.addEventListener('submit', (e) => {
        if (!validator.validate()) {
            e.preventDefault();
        } else {
            const btn = form.querySelector('[type="submit"]');
            setButtonLoading(btn, true);
        }
    });
}

// ─── Registration Form ────────────────────────────────────────────────────────
function initRegisterForm() {
    const form = document.getElementById('register-form');
    if (!form) return;

    initPasswordToggle();
    initPasswordStrength('password', 'password-strength');

    // Dynamic role-based field sections
    const roleInputs = form.querySelectorAll('[name="role_id"]');
    const sections   = form.querySelectorAll('[data-role-section]');

    function updateRoleSections(roleId) {
        sections.forEach(sec => {
            sec.style.display = sec.dataset.roleSection === roleId.toString() ? 'block' : 'none';
        });
    }

    roleInputs.forEach(input => {
        if (input.checked) updateRoleSections(input.value);
        input.addEventListener('change', () => updateRoleSections(input.value));
    });

    // Confirm password validation
    const password  = form.querySelector('[name="password"]');
    const confirm   = form.querySelector('[name="password_confirm"]');

    // Define schema based on selected role
    const getSchema = () => {
        const roleId = parseInt(form.querySelector('[name="role_id"]:checked')?.value || 1);
        const base = {
            role_id:         [Rules.required],
            first_name:      [Rules.required, Rules.minLen(2), Rules.maxLen(80)],
            last_name:       [Rules.required, Rules.minLen(2), Rules.maxLen(80)],
            email:           [Rules.required, Rules.email],
            phone:           [Rules.required, Rules.phone],
            password:        [Rules.required, Rules.strongPw],
            password_confirm:[Rules.required, (val) => val === password?.value || 'Passwords do not match.'],
        };

        // Role-specific fields
        if (roleId === 1) { // Patient
            base.date_of_birth = [Rules.required, Rules.date, Rules.notFuture];
            base.gender        = [Rules.required];
        }
        if (roleId === 2) { // Doctor
            base.medical_license_no = [Rules.required, Rules.licenseNo];
            base.specialty          = [Rules.required];
        }
        if ([2, 3, 4, 5, 6].includes(roleId)) { // Non-patient
            base.facility_id = [Rules.required];
        }
        return base;
    };

    form.addEventListener('submit', (e) => {
        const schema    = getSchema();
        const validator = new FormValidator(form, schema);
        if (!validator.validate()) {
            e.preventDefault();
        } else {
            const btn = form.querySelector('[type="submit"]');
            setButtonLoading(btn, true);
        }
    });
}

// ─── Generic data form ────────────────────────────────────────────────────────
function initDataForm(formId, schema) {
    const form = document.getElementById(formId);
    if (!form) return;

    const validator = new FormValidator(form, schema);

    form.addEventListener('submit', (e) => {
        if (!validator.validate()) {
            e.preventDefault();
        } else {
            const btn = form.querySelector('[type="submit"]');
            if (btn) setButtonLoading(btn, true);
        }
    });

    // Real-time validation on blur
    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('blur', () => {
            const name = field.getAttribute('name');
            if (name && schema[name]) {
                const errEl = field.parentElement.querySelector('.form-error');
                let firstError = null;
                for (const rule of schema[name]) {
                    const result = rule(field.value);
                    if (result !== true) { firstError = result; break; }
                }
                if (firstError) {
                    field.classList.add('is-invalid');
                    field.classList.remove('is-valid');
                    if (!errEl) {
                        const e = document.createElement('p');
                        e.className = 'form-error';
                        e.textContent = firstError;
                        field.insertAdjacentElement('afterend', e);
                    } else {
                        errEl.textContent = firstError;
                    }
                } else {
                    field.classList.remove('is-invalid');
                    if (field.value.trim()) field.classList.add('is-valid');
                    errEl?.remove();
                }
            }
        });
    });
}

// ─── Auto-init on DOM ready ────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initLoginForm();
    initRegisterForm();
    initPasswordToggle();
});
