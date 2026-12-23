(function () {
    'use strict';

    var html = document.documentElement;
    var THEME_KEY = 'adm-theme';
    var ACCENT_KEY = 'adm-accent';

    function storageGet(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    function storageSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (e) {
        }
    }

    function isDark() {
        return html.getAttribute('data-theme') === 'dark';
    }

    function applyTheme(dark) {
        html.setAttribute('data-theme', dark ? 'dark' : '');
        html.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        storageSet(THEME_KEY, dark ? 'dark' : 'light');

        var sw = document.getElementById('darkModeSwitch');
        if (sw) {
            sw.checked = dark;
        }

        var text = document.getElementById('dmStatusText');
        if (text) {
            text.textContent = dark
                ? 'Mode gelap aktif. Matikan untuk kembali ke mode terang.'
                : 'Aktifkan untuk tampilan gelap yang nyaman di malam hari.';
        }
        document.dispatchEvent(new Event('adm:appearance-change'));
    }

    function hexToRgb(hex) {
        return [1, 3, 5].map(function (i) {
            return parseInt(hex.slice(i, i + 2), 16);
        });
    }

    function applyAccent(color, save) {
        if (!/^#[0-9a-f]{6}$/i.test(color || '')) {
            return;
        }

        var rgb = hexToRgb(color);
        var dark = '#' + rgb.map(function (v) {
            return Math.max(0, Math.floor(v * 0.85))
                .toString(16)
                .padStart(2, '0');
        }).join('');

        html.style.setProperty('--adm-primary', color);
        html.style.setProperty('--adm-primary-dark', dark);
        html.style.setProperty('--adm-on-primary', readableText(color));
        html.style.setProperty('--adm-on-primary-hover', readableText(dark));
        html.style.setProperty('--adm-primary-rgb', rgb.join(','));
        html.style.setProperty('--adm-primary-light', 'rgba(' + rgb.join(',') + ',0.1)');
        html.style.setProperty('--adm-brand-logo-bg', color);

        if (save) {
            storageSet(ACCENT_KEY, color);
        }
        document.dispatchEvent(new Event('adm:appearance-change'));
    }

    function readableText(color) {
        function luminance(rgb) {
            return rgb.map(function (value) {
                value /= 255;
                return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
            }).reduce(function (sum, value, index) {
                return sum + value * [0.2126, 0.7152, 0.0722][index];
            }, 0);
        }
        var background = luminance(hexToRgb(color));
        var ink = luminance([15, 23, 42]);
        return (background + 0.05) / (ink + 0.05) >= 1.05 / (background + 0.05) ? '#0f172a' : '#ffffff';
    }

    function initTheme() {
        applyTheme(storageGet(THEME_KEY) === 'dark');

        var sw = document.getElementById('darkModeSwitch');
        if (sw) {
            sw.addEventListener('change', function () {
                applyTheme(sw.checked);
            });
        }

        var quick = document.getElementById('quickDarkToggle');
        if (quick) {
            quick.addEventListener('click', function () {
                applyTheme(!isDark());
            });
        }

        var saved = storageGet(ACCENT_KEY);
        if (saved) {
            applyAccent(saved, false);
        }

        var dots = document.querySelectorAll('.adm-color-dot');

        dots.forEach(function (dot) {
            dot.style.background = dot.getAttribute('data-color');

            if (saved) {
                dot.classList.toggle(
                    'selected',
                    dot.getAttribute('data-accent') === saved
                );
            }

            dot.addEventListener('click', function () {
                dots.forEach(function (d) {
                    d.classList.remove('selected');
                });

                dot.classList.add('selected');
                applyAccent(dot.getAttribute('data-accent'), true);
            });
        });
    }

    function initSidebar() {
        var sidebar = document.getElementById('admSidebar');
        var toggle = document.getElementById('sidebarToggle');
        var close = document.getElementById('sidebarClose');
        var backdrop = document.getElementById('admBackdrop');

        if (!sidebar || !toggle) {
            return;
        }

        var mobile = window.matchMedia('(max-width: 991.98px)');

        function setOpen(open) {
            sidebar.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.classList.toggle('adm-no-scroll', open);

            if (backdrop) {
                backdrop.hidden = !open;
            }

            if (open) {
                var first = sidebar.querySelector('.nav-link');
                if (first) {
                    first.focus();
                }
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('open'));
        });

        if (close) {
            close.addEventListener('click', function () {
                setOpen(false);
                toggle.focus();
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        mobile.addEventListener('change', function () {
            if (!mobile.matches) {
                setOpen(false);
            }
        });
    }

    function initConfirmForms() {
        document.addEventListener('submit', function (event) {
            var form = event.target;

            if (form instanceof HTMLFormElement
                && form.hasAttribute('data-confirm')
                && !window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
    }

    function initTableLabels() {
        document.querySelectorAll('.data-table:not([data-scroll-table])').forEach(function (table) {
            var heads = Array.prototype.map.call(
                table.querySelectorAll('thead th'),
                function (th) {
                    return th.textContent.trim();
                }
            );

            table.querySelectorAll('tbody tr').forEach(function (row) {
                var cells = row.children;

                if (cells.length === 1) {
                    row.classList.add('is-empty-row');
                    return;
                }

                var column = 0;

                Array.prototype.forEach.call(cells, function (cell) {
                    var span = cell.colSpan || 1;

                    if (!cell.hasAttribute('data-label')) {
                        var label = span > 1
                            ? heads.slice(column, column + span).join(' / ')
                            : heads[column];

                        if (label) {
                            cell.setAttribute('data-label', label);
                        }
                    }

                    column += span;

                    if (!cell.querySelector(':scope > .adm-cell')) {
                        var wrap = document.createElement('div');
                        wrap.className = 'adm-cell';

                        while (cell.firstChild) {
                            wrap.appendChild(cell.firstChild);
                        }

                        cell.appendChild(wrap);
                    }
                });
            });

            table.classList.add('is-stackable');
        });
    }

    function fitTable(table) {
        var wrap = table.parentElement;
        var width = wrap.clientWidth;

        if (!width) {
            return;
        }

        table.classList.remove('is-stacked', 'is-compact');

        if (window.innerWidth < 768) {
            table.classList.add('is-stacked');
            return;
        }

        if (table.scrollWidth > width + 1) {
            table.classList.add('is-compact');
        }

        if (table.scrollWidth > width + 1) {
            table.classList.remove('is-compact');
            table.classList.add('is-stacked');
        }
    }

    function initTableFit() {
        var tables = document.querySelectorAll('.data-table.is-stackable');

        tables.forEach(function (table) {
            fitTable(table);

            if (typeof ResizeObserver === 'undefined') {
                window.addEventListener('resize', function () {
                    fitTable(table);
                });
                return;
            }

            var lastWidth = table.parentElement.clientWidth;
            new ResizeObserver(function () {
                var width = table.parentElement.clientWidth;
                if (width === lastWidth) {
                    return;
                }
                lastWidth = width;
                window.requestAnimationFrame(function () {
                    fitTable(table);
                });
            }).observe(table.parentElement);
        });

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                tables.forEach(fitTable);
            });
        }
    }

    function initSwitchPanels() {
        document.querySelectorAll('input[data-switch]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                var form = radio.closest('form') || document;

                form.querySelectorAll('[data-switch-panel]').forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-switch-panel') !== radio.value;
                });
            });
        });
    }

    initConfirmForms();

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initSidebar();
        initTableLabels();
        initTableFit();
        initSwitchPanels();
    });
})();