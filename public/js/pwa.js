(function () {
  'use strict';

  // Registra o service worker (necessário para o PWA ser instalável).
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function (error) {
        console.warn('PWA: falha ao registrar o service worker', error);
      });
    });
  }

  var item = document.getElementById('pwa-install-item');
  var button = document.getElementById('pwa-install-btn');
  var deferredPrompt = null;
  var ua = navigator.userAgent || '';
  var isIOS = /iphone|ipad|ipod/i.test(ua);
  var modes = [
    '(display-mode: standalone)',
    '(display-mode: minimal-ui)',
    '(display-mode: fullscreen)',
    '(display-mode: window-controls-overlay)'
  ];

  if (!item || !button) {
    return;
  }

  function estaInstalado() {
    if (window.navigator.standalone === true) {
      return true;
    }

    for (var i = 0; i < modes.length; i++) {
      if (window.matchMedia(modes[i]).matches) {
        return true;
      }
    }

    return false;
  }

  function mostrarBotao() {
    item.classList.remove('d-none');
  }

  function esconderBotao() {
    item.classList.add('d-none');
  }

  function sincronizarVisibilidade() {
    if (estaInstalado()) {
      esconderBotao();
    } else {
      mostrarBotao();
    }
  }

  function abrirInstrucoes() {
    var modal = document.getElementById('pwa-install-modal');

    if (modal && window.jQuery) {
      window.jQuery(modal).modal('show');
      return;
    }

    if (isIOS) {
      alert('No Safari, toque em Compartilhar e depois em "Adicionar à Tela de Início".');
      return;
    }

    alert('Para instalar, abra o menu do navegador e escolha "Instalar aplicativo" ou "Adicionar à tela inicial".');
  }

  // Fora do modo instalado, o botão fica visível. Dentro do app instalado, some.
  sincronizarVisibilidade();

  for (var i = 0; i < modes.length; i++) {
    var mq = window.matchMedia(modes[i]);
    if (typeof mq.addEventListener === 'function') {
      mq.addEventListener('change', sincronizarVisibilidade);
    } else if (typeof mq.addListener === 'function') {
      mq.addListener(sincronizarVisibilidade);
    }
  }

  window.addEventListener('beforeinstallprompt', function (event) {
    // Impede o mini-infobar automático e deixa o botão do sistema no menu.
    event.preventDefault();
    deferredPrompt = event;
    sincronizarVisibilidade();
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    esconderBotao();
  });

  button.addEventListener('click', function (event) {
    event.preventDefault();

    if (deferredPrompt) {
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function (choice) {
        if (choice && choice.outcome === 'accepted') {
          esconderBotao();
        }
        deferredPrompt = null;
      }).catch(function () {
        deferredPrompt = null;
      });
      return;
    }

    abrirInstrucoes();
  });
})();
