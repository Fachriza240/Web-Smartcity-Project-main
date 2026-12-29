(function () {
    'use strict';

    function ready() {
        var serial = 0;
        var fields = [];
        var context = null;
        try {
            context = document.createElement('canvas').getContext('2d');
        } catch (error) {
        }

        function update(field) {
            var select = field.select;
            var option = select.options[select.selectedIndex];
            var text = option ? option.text.trim() : '';
            var available = Math.max(0, select.clientWidth - 48);
            var styles = window.getComputedStyle(select);
            var width = text.length * (parseFloat(styles.fontSize) || 16) * 0.55;
            if (context) {
                context.font = styles.font || styles.fontSize + ' ' + styles.fontFamily;
                width = context.measureText(text).width;
            }
            var show = select.clientWidth > 0 && text !== '' && width > available;
            if (field.caption.textContent !== text) {
                field.caption.textContent = text;
            }
            field.caption.hidden = !show;
            var ids = (select.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) {
                return id && id !== field.caption.id;
            });
            if (show) {
                ids.push(field.caption.id);
            }
            if (ids.length) {
                select.setAttribute('aria-describedby', ids.join(' '));
            } else {
                select.removeAttribute('aria-describedby');
            }
        }

        document.querySelectorAll('select:not([multiple])').forEach(function (select) {
            var caption = document.createElement('p');
            do {
                serial++;
                caption.id = 'select-full-value-' + serial;
            } while (document.getElementById(caption.id));
            caption.className = 'select-full-value';
            caption.hidden = true;
            (select.closest('.input-group, .form-floating') || select).insertAdjacentElement('afterend', caption);
            var field = { select: select, caption: caption };
            fields.push(field);
            select.addEventListener('change', function () { update(field); });
            if (typeof MutationObserver !== 'undefined') {
                new MutationObserver(function () { update(field); }).observe(select, { childList: true, subtree: true, characterData: true });
            }
            update(field);
        });

        if (typeof ResizeObserver !== 'undefined') {
            var observer = new ResizeObserver(function () {
                fields.forEach(update);
            });
            fields.forEach(function (field) { observer.observe(field.select); });
        } else {
            window.addEventListener('resize', function () { fields.forEach(update); });
        }
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () { fields.forEach(update); });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }
})();
