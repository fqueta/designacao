/**
 * Adiciona o botão "olhinho" para mostrar/ocultar senhas.
 *
 * Funciona tanto em campos simples (Qlib) quanto em campos dentro de
 * .input-group (tela de login). A inicialização é automática.
 */
(function () {
    'use strict';

    function togglePassword(input, button) {
        var showing = input.type === 'password';

        input.type = showing ? 'text' : 'password';

        var icon = button.querySelector('i');
        if (icon) {
            icon.classList.toggle('fa-eye', !showing);
            icon.classList.toggle('fa-eye-slash', showing);
        }

        var label = showing ? 'Ocultar senha' : 'Mostrar senha';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', showing ? 'true' : 'false');
    }

    function createButton(input) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link text-secondary password-toggle-btn';
        button.setAttribute('aria-label', 'Mostrar senha');
        button.setAttribute('title', 'Mostrar senha');
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = '<i class="fas fa-eye" aria-hidden="true"></i>';

        button.addEventListener('click', function () {
            togglePassword(input, button);
        });

        return button;
    }

    function addToggle(input) {
        if (!input || input.dataset.passwordToggleReady === '1') {
            return;
        }

        input.dataset.passwordToggleReady = '1';

        var button = createButton(input);
        var inputGroup = input.closest('.input-group');

        if (inputGroup) {
            // Mantém o ícone original (ex.: cadeado) e acrescenta o olhinho
            // ao final do grupo, sem sobrepor o texto digitado.
            var append = inputGroup.querySelector('.input-group-append');
            if (!append) {
                append = document.createElement('div');
                append.className = 'input-group-append';
                inputGroup.appendChild(append);
            }

            var holder = document.createElement('div');
            holder.className = 'input-group-text p-0';
            holder.appendChild(button);
            append.appendChild(holder);
            return;
        }

        // Campo simples: cria um wrapper relativo e posiciona o olhinho
        // dentro do campo, à direita.
        var wrapper = document.createElement('div');
        wrapper.className = 'position-relative password-toggle-wrapper';

        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        wrapper.appendChild(button);

        button.style.cssText = 'position:absolute;right:.5rem;top:50%;transform:translateY(-50%);z-index:5;padding:0 .25rem;line-height:1.4;';
        input.style.paddingRight = '2.5rem';
    }

    function initPasswordToggles() {
        var inputs = document.querySelectorAll('input[type="password"]');

        for (var i = 0; i < inputs.length; i++) {
            addToggle(inputs[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPasswordToggles);
    } else {
        initPasswordToggles();
    }
})();
