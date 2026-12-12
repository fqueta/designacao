<div class="modal fade" id="pwa-install-modal" tabindex="-1" role="dialog" aria-labelledby="pwa-install-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pwa-install-modal-title">
                    <i class="fas fa-download mr-1"></i> Instalar aplicativo
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-2">O navegador ainda não liberou a instalação automática. Você pode instalar pelo próprio navegador:</p>
                <ol class="mb-2 pl-3">
                    <li>Abra o menu do navegador (<strong>&#8942;</strong> no Chrome/Edge).</li>
                    <li>Escolha <strong>“Instalar aplicativo”</strong> ou <strong>“Adicionar à tela inicial”</strong>.</li>
                    <li>Confirme a instalação.</li>
                </ol>
                <p class="mb-0">
                    <strong>No iPhone/iPad:</strong> toque em <strong>Compartilhar</strong> e depois em
                    <strong>“Adicionar à Tela de Início”</strong>.
                </p>
                <p class="text-muted small mb-0 mt-2">
                    Se a opção não aparecer, recarregue a página e tente novamente em alguns segundos.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/pwa.js') }}?v={{ urlencode(config('app.version')) }}" defer></script>
