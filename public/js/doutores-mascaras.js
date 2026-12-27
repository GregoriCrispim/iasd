(function () {
    function onlyDigits(value) {
        return String(value || '').replace(/\D+/g, '');
    }

    function formatCep(value) {
        var digits = onlyDigits(value).slice(0, 8);
        if (digits.length <= 5) return digits;
        return digits.slice(0, 5) + '-' + digits.slice(5);
    }

    function formatPhone(value) {
        var digits = onlyDigits(value).slice(0, 11);
        if (!digits) return '';

        var ddd = digits.slice(0, 2);
        var rest = digits.slice(2);

        if (digits.length <= 10) {
            var land1 = rest.slice(0, 4);
            var land2 = rest.slice(4, 8);
            if (!rest) return digits.length === 2 ? '(' + ddd + ') ' : '(' + ddd;
            if (rest.length <= 4) return '(' + ddd + ') ' + land1;
            return '(' + ddd + ') ' + land1 + '-' + land2;
        }

        var mob1 = rest.slice(0, 5);
        var mob2 = rest.slice(5, 9);
        if (!rest) return '(' + ddd + ') ';
        if (rest.length <= 5) return '(' + ddd + ') ' + mob1;
        return '(' + ddd + ') ' + mob1 + '-' + mob2;
    }

    function setHint(el, text, state) {
        if (!el) return;
        el.textContent = text;
        el.classList.remove('is-error', 'is-ok', 'is-loading');
        if (state) el.classList.add(state);
    }

    function markInvalid(input, invalid) {
        input.classList.toggle('is-invalid', !!invalid);
        input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    }

    function applyMaskedValue(input, formatter) {
        var next = formatter(input.value);
        if (input.value !== next) input.value = next;
    }

    function bindDigitsOnly(input, formatter, onChange) {
        function handle() {
            applyMaskedValue(input, formatter);
            if (onChange) onChange(input);
        }

        input.addEventListener('keydown', function (event) {
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            var allowed = ['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
            if (allowed.indexOf(event.key) !== -1) return;
            if (event.key.length === 1 && !/\d/.test(event.key)) {
                event.preventDefault();
            }
        });

        input.addEventListener('input', handle);
        input.addEventListener('blur', handle);
        input.addEventListener('paste', function () {
            setTimeout(handle, 0);
        });

        handle();
    }

    function lookupUrl(form, cep) {
        var template = form.getAttribute('data-cep-lookup') || '';
        return template.replace(/00000000$/, cep);
    }

    function fillAddress(form, data) {
        var endereco = form.querySelector('[data-dd-endereco]');
        var cidade = form.querySelector('[data-dd-cidade]');
        var uf = form.querySelector('[data-dd-uf]');
        if (endereco && data.endereco) endereco.value = data.endereco;
        if (cidade && data.cidade) cidade.value = data.cidade;
        if (uf && data.uf) {
            uf.value = data.uf;
            uf.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function bindCep(form, input) {
        var hint = form.querySelector('[data-dd-cep-hint]');
        var lastLookup = onlyDigits(input.value).length === 8 ? onlyDigits(input.value) : '';
        var requestId = 0;

        function onCepChange() {
            var digits = onlyDigits(input.value);
            markInvalid(input, false);

            if (digits.length === 0) {
                lastLookup = '';
                setHint(hint, 'Somente números. Ao completar o CEP, o endereço é preenchido.');
                return;
            }

            if (digits.length < 8) {
                lastLookup = '';
                setHint(hint, 'Informe os 8 dígitos do CEP.');
                return;
            }

            if (digits === lastLookup) return;
            lastLookup = digits;
            var current = ++requestId;
            setHint(hint, 'Buscando endereço pelo CEP...', 'is-loading');

            fetch(lookupUrl(form, digits), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            }).then(function (response) {
                return response.json().then(function (payload) {
                    return { ok: response.ok, payload: payload };
                }).catch(function () {
                    return { ok: false, payload: { message: 'Não foi possível consultar o CEP agora.' } };
                });
            }).then(function (result) {
                if (current !== requestId) return;
                if (!result.ok) {
                    markInvalid(input, true);
                    setHint(hint, result.payload.message || 'CEP não encontrado. Preencha o endereço manualmente.', 'is-error');
                    return;
                }
                fillAddress(form, result.payload);
                setHint(hint, 'Endereço preenchido pelo CEP. Você pode editar os campos.', 'is-ok');
            }).catch(function () {
                if (current !== requestId) return;
                markInvalid(input, true);
                setHint(hint, 'Não foi possível consultar o CEP agora. Preencha o endereço manualmente.', 'is-error');
            });
        }

        bindDigitsOnly(input, formatCep, onCepChange);
    }

    function bindPhone(form, input) {
        var hint = form.querySelector('[data-dd-phone-hint]');

        function onPhoneChange() {
            var digits = onlyDigits(input.value);
            if (!digits) {
                markInvalid(input, false);
                setHint(hint, 'Somente números. A máscara é aplicada automaticamente.');
                return;
            }
            if (digits.length < 10) {
                markInvalid(input, false);
                setHint(hint, 'Informe DDD + número, com 10 ou 11 dígitos.');
                return;
            }
            markInvalid(input, false);
            setHint(hint, digits.length === 11 ? 'Celular identificado.' : 'Telefone fixo identificado.', 'is-ok');
        }

        bindDigitsOnly(input, formatPhone, onPhoneChange);
    }

    function validateForm(form) {
        var nome = form.querySelector('[name="nome"]');
        var uf = form.querySelector('[name="uf"]');
        var status = form.querySelector('[name="status"]');
        var cep = form.querySelector('[data-dd-cep]');
        var phone = form.querySelector('[data-dd-phone]');
        var firstInvalid = null;

        function fail(input, hint, message) {
            markInvalid(input, true);
            setHint(hint, message, 'is-error');
            if (!firstInvalid) firstInvalid = input;
        }

        if (nome && !String(nome.value || '').trim()) {
            markInvalid(nome, true);
            if (!firstInvalid) firstInvalid = nome;
        } else if (nome) {
            markInvalid(nome, false);
        }

        if (uf && !String(uf.value || '').trim()) {
            markInvalid(uf, true);
            if (!firstInvalid) firstInvalid = uf;
        } else if (uf) {
            markInvalid(uf, false);
        }

        if (status && !String(status.value || '').trim()) {
            markInvalid(status, true);
            if (!firstInvalid) firstInvalid = status;
        } else if (status) {
            markInvalid(status, false);
        }

        if (cep) {
            var cepDigits = onlyDigits(cep.value);
            if (cepDigits && cepDigits.length !== 8) {
                fail(cep, form.querySelector('[data-dd-cep-hint]'), 'Informe um CEP válido com 8 dígitos.');
            }
        }

        if (phone) {
            var phoneDigits = onlyDigits(phone.value);
            if (phoneDigits && phoneDigits.length !== 10 && phoneDigits.length !== 11) {
                fail(phone, form.querySelector('[data-dd-phone-hint]'), 'Informe um telefone com DDD, usando 10 ou 11 dígitos.');
            }
        }

        if (firstInvalid) {
            firstInvalid.focus();
            return false;
        }

        return true;
    }

    function initForm(wrap) {
        var form = wrap.closest('form') || wrap;
        var cep = wrap.querySelector('[data-dd-cep]');
        var phone = wrap.querySelector('[data-dd-phone]');
        if (cep) bindCep(wrap, cep);
        if (phone) bindPhone(wrap, phone);

        var submitForm = wrap.closest('form');
        if (submitForm && !submitForm.dataset.ddHospitalBound) {
            submitForm.dataset.ddHospitalBound = '1';
            submitForm.addEventListener('submit', function (event) {
                if (!validateForm(submitForm)) {
                    event.preventDefault();
                }
            });
        }
    }

    function init() {
        document.querySelectorAll('[data-dd-hospital-form]').forEach(initForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
