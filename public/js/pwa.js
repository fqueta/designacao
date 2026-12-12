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

  var standalone = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true;
  var item = document.getElementById('pwa-install-item');
  var button = document.getElementById('pwa-install-btn');
  var deferredPrompt = null;

  if (!item || !button) {
    return;
  }

  function mostrarBotao() {
    item.classList.remove('d-none');
  }

  function esconderBotao() {
    item.classList.add('d-none');
  }

  if (standalone) {
    esconderBotao();
    return;
  }

  window.addEventListener('beforeinstallprompt', function (event) {
    // Impede o mini-infobar automático e deixa o botão do sistema no menu.
    event.preventDefault();
    deferredPrompt = event;
    mostrarBotao();
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    esconderBotao();
  });

  button.addEventListener('click', function (event) {
    event.preventDefault();

    if (deferredPrompt) {
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function () {
        deferredPrompt = null;
        esconderBotao();
      }).catch(function () {
        deferredPrompt = null;
      });
      return;
    }

    var ua = navigator.userAgent || '';
    if (/iphone|ipad|ipod/i.test(ua)) {
      alert('No Safari, toque em Compartilhar e depois em "Adicionar à Tela de Início".');
      return;
    }

    alert('Para instalar, abra o menu do navegador e escolha "Instalar aplicativo" ou "Adicionar à tela inicial".');
  });

  // iPhone/iPad não disparam beforeinstallprompt. Mostra o botão com instruções.
  if (/iphone|ipad|ipod/i.test(navigator.userAgent || '')) {
    mostrarBotao();
  }
})();
