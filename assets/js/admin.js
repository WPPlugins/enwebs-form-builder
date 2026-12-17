/* Enwebs Form Builder - admin screens. */
(function ($) {
    'use strict';

    var t = (window.enforms_admin_vars || {}).i18n || {};

    $(document).on('click', '.enfa-code', function () {
        var $b = $(this);
        var text = $b.data('copy');
        var done = function () {
            var html = $b.html();
            $b.html('<i class="bi bi-check2"></i> ' + t.copied);
            setTimeout(function () { $b.html(html); }, 1300);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        }
    });

    $(document).on('submit', '.enfa-confirm-delete', function (e) {
        if (!window.confirm(t.confirmDelete)) { e.preventDefault(); }
    });
    $(document).on('submit', '.enfa-bulk', function (e) {
        if ($(this).find('select[name=bulk]').val() === 'delete' && !window.confirm(t.confirmEntries)) { e.preventDefault(); }
    });
    $(document).on('click', '.enfa-confirm-entry', function (e) {
        if (!window.confirm(t.confirmEntries)) { e.preventDefault(); }
    });
    $(document).on('change', '.enfa-check-all', function () {
        $(this).closest('table').find('tbody input[type=checkbox]').prop('checked', this.checked);
    });

    // CAPTCHA keys of the chosen provider.
    function syncCaptcha() {
        var p = $('#enfa-captcha').val();
        $('.enfa-keys').each(function () { $(this).toggle($(this).data('captcha') === p); });
    }
    $(document).on('change', '#enfa-captcha', syncCaptcha);
    syncCaptcha();
})(jQuery);
