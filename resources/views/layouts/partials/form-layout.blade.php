{{-- Super admin and clinic web dashboard forms: one grid, two fields per row; a cut label shows in full on hover (see admin/css/custom.css). --}}
<script nonce="{{ $cspNonce ?? '' }}">
    // A field label cut short with "…" (one line per label, see custom.css) shows its full text on hover.
    (function () {
        var mark = function () {
            document.querySelectorAll('.app-content .form-group > label, .app-content .form-group > .control-label').forEach(function (label) {
                if (label.scrollWidth > label.clientWidth + 1) {
                    if (!label.title) label.title = label.textContent.replace(/\s+/g, ' ').trim();
                }
            });
        };
        // Every saving form uses one grid: rows made only of fields join it (see custom.css).
        var grid = function () {
            document.querySelectorAll('.app-content form').forEach(function (form) {
                if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
                form.querySelectorAll('.row, .form-row').forEach(function (row) {
                    var kids = Array.prototype.filter.call(row.children, function (k) {
                        return ['SCRIPT', 'TEMPLATE', 'STYLE'].indexOf(k.tagName) === -1
                            && !(k.tagName === 'INPUT' && k.type === 'hidden');
                    });
                    var allFields = kids.length > 0 && kids.every(function (k) {
                        return k.classList.contains('form-group') && /(^|\s)col(-|\s|$)/.test(k.className)
                            // a group holding only buttons (save, cancel) is not a field
                            && k.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea') !== null;
                    });
                    if (!allFields) return;
                    row.classList.add('dl-field-row');
                    row.parentElement.classList.add('dl-field-grid');
                    kids.forEach(function (k) {
                        var size = k.className.match(/col-(?:md|lg|xl)-(\d+)/);
                        var wide = size ? size[1] === '12' : /(^|\s)col-(sm-)?12(\s|$)/.test(k.className);
                        if (wide || k.querySelector('textarea, table, .note-editor, .ql-editor')) k.classList.add('dl-field-wide');
                    });
                });
            });
        };
        grid();
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mark); else mark();
        window.addEventListener('resize', function () { clearTimeout(window.__dlinicLabelT); window.__dlinicLabelT = setTimeout(mark, 200); });
    })();
</script>
