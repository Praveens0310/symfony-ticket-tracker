// Ticket Tracker front-end: jQuery + AJAX against the Symfony REST API.
// Filters, search, create and status changes all happen without a page reload.

(function ($) {
    'use strict';

    var $rows = $('#ticket-rows');

    function badge(text, kind) {
        return '<span class="badge badge-' + kind + '">' + escapeHtml(text).replace(/_/g, ' ') + '</span>';
    }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function formatDate(iso) {
        var d = new Date(iso);
        if (isNaN(d.getTime())) return iso;
        return d.getFullYear() + '-' +
            String(d.getMonth() + 1).padStart(2, '0') + '-' +
            String(d.getDate()).padStart(2, '0') + ' ' +
            String(d.getHours()).padStart(2, '0') + ':' +
            String(d.getMinutes()).padStart(2, '0');
    }

    function actionButtons(ticket) {
        var html = '';
        if (ticket.status !== 'resolved' && ticket.status !== 'closed') {
            html += '<button class="btn-small" data-action="resolve" data-id="' + ticket.id + '">Resolve</button>';
        }
        if (ticket.status !== 'closed') {
            html += '<button class="btn-small" data-action="close" data-id="' + ticket.id + '">Close</button>';
        }
        if (ticket.status === 'closed' || ticket.status === 'resolved') {
            html += '<button class="btn-small" data-action="reopen" data-id="' + ticket.id + '">Reopen</button>';
        }
        return html;
    }

    function renderTickets(tickets) {
        if (!tickets.length) {
            $rows.html('<tr><td colspan="7">No tickets match the current filters.</td></tr>');
            return;
        }
        $rows.html(tickets.map(function (t) {
            return '<tr data-id="' + t.id + '">' +
                '<td>#' + t.id + '</td>' +
                '<td><strong>' + escapeHtml(t.title) + '</strong><br><small>' + escapeHtml(t.description) + '</small></td>' +
                '<td>' + badge(t.status, t.status) + '</td>' +
                '<td>' + badge(t.priority, t.priority) + '</td>' +
                '<td>' + escapeHtml(t.category) + '</td>' +
                '<td>' + formatDate(t.createdAt) + '</td>' +
                '<td class="actions">' + actionButtons(t) + '</td>' +
                '</tr>';
        }).join(''));
    }

    function renderSummary(summary) {
        $('#stat-total').text(summary.total);
        $('#stat-open').text(summary.byStatus.open);
        $('#stat-in-progress').text(summary.byStatus.in_progress);
        $('#stat-resolved').text(summary.byStatus.resolved);
        $('#stat-closed').text(summary.byStatus.closed);
    }

    // Live filter/search: one AJAX GET, no page reload.
    function refreshList() {
        $.ajax({
            url: '/api/tickets',
            method: 'GET',
            data: {
                status: $('#filter-status').val(),
                priority: $('#filter-priority').val(),
                q: $('#filter-search').val()
            },
            dataType: 'json'
        }).done(function (data) {
            renderTickets(data.tickets);
            renderSummary(data.summary);
            $('#list-message').text(data.tickets.length + ' ticket(s) shown.');
        }).fail(function () {
            $('#list-message').text('Could not load tickets. Is the server running?');
        });
    }

    var searchTimer = null;
    $('#filter-status, #filter-priority').on('change', refreshList);
    $('#filter-search').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(refreshList, 250); // debounce so we don't fire on every keystroke
    });

    // Create a ticket via AJAX POST.
    $('#new-ticket-form').on('submit', function (event) {
        event.preventDefault();
        var $form = $(this);
        $.ajax({
            url: '/api/tickets',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                title: $form.find('[name="title"]').val(),
                description: $form.find('[name="description"]').val(),
                priority: $form.find('[name="priority"]').val(),
                category: $form.find('[name="category"]').val()
            }),
            dataType: 'json'
        }).done(function () {
            $('#form-message').text('Ticket created.');
            $form[0].reset();
            refreshList();
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Could not create the ticket.';
            $('#form-message').text(msg);
        });
    });

    // Status changes via AJAX PATCH (delegated: rows are re-rendered by AJAX).
    $rows.on('click', 'button[data-action]', function () {
        var $btn = $(this);
        var action = $btn.data('action');
        var status = action === 'resolve' ? 'resolved' : action === 'close' ? 'closed' : 'open';
        $.ajax({
            url: '/api/tickets/' + $btn.data('id'),
            method: 'PATCH',
            contentType: 'application/json',
            data: JSON.stringify({ status: status }),
            dataType: 'json'
        }).done(refreshList)
          .fail(function (xhr) {
              var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Status change failed.';
              $('#list-message').text(msg);
          });
    });
})(jQuery);
