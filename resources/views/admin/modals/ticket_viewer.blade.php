<div class="modal fade" id="ticketModal" tabindex="-1" role="dialog" aria-labelledby="ticketModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="max-width: 400px; margin: 30px auto;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ticketModalLabel">Vista Previa Ticket</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <iframe id="ticketFrame" src="" style="width: 100%; height: 600px; border: none;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="printTicketIframe()">Imprimir</button>
            </div>
        </div>
    </div>
</div>

<script>
    function openTicketModal(url, title) {
        $('#ticketModalLabel').text(title || 'Vista Previa Ticket');
        $('#ticketFrame').attr('src', url);
        $('#ticketModal').modal('show');
    }

    function printTicketIframe() {
        var iframe = document.getElementById('ticketFrame');
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }
</script>
