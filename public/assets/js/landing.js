(function () {
    'use strict';

    // 1. Pestañas verticales interactivas (Personalización y Análisis)
    document.querySelectorAll('[data-gf-tabs]').forEach(function (group) {
        var tabs = group.querySelectorAll('[data-gf-tab]');
        var panels = group.querySelectorAll('[data-gf-panel]');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-gf-tab');

                tabs.forEach(function (item) {
                    var active = item === tab;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                panels.forEach(function (panel) {
                    var match = panel.getAttribute('data-gf-panel') === target;
                    panel.classList.toggle('is-active', match);
                    panel.hidden = !match;
                    panel.setAttribute('aria-hidden', match ? 'false' : 'true');
                });
            });
        });
    });

    // 2. Acordeón de Preguntas Frecuentes + botón «Expandir todo / Contraer todo»
    var faqList = document.querySelector('[data-gf-faq-list]');
    var toggleAllBtn = document.querySelector('[data-gf-faq-toggle-all]');

    if (faqList) {
        var triggers = Array.prototype.slice.call(faqList.querySelectorAll('.gf-faq-trigger'));

        var syncToggleAllLabel = function () {
            if (!toggleAllBtn) {
                return;
            }
            var allOpen = triggers.length > 0 && triggers.every(function (btn) {
                return btn.getAttribute('aria-expanded') === 'true';
            });
            toggleAllBtn.textContent = allOpen ? 'Contraer todo' : 'Expandir todo';
            toggleAllBtn.setAttribute('aria-expanded', allOpen ? 'true' : 'false');
        };

        var setFaqState = function (btn, open) {
            var panelId = btn.getAttribute('aria-controls');
            var panel = panelId ? document.getElementById(panelId) : null;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (panel) {
                panel.hidden = !open;
            }
        };

        triggers.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var isOpen = btn.getAttribute('aria-expanded') === 'true';
                setFaqState(btn, !isOpen);
                syncToggleAllLabel();
            });
        });

        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', function () {
                var expand = toggleAllBtn.getAttribute('aria-expanded') !== 'true';
                triggers.forEach(function (btn) {
                    setFaqState(btn, expand);
                });
                syncToggleAllLabel();
            });
        }
    }

    // 3. Subnavegación flotante: resalta la sección visible al hacer scroll
    var subnav = document.querySelector('[data-gf-subnav]');
    if (subnav && 'IntersectionObserver' in window) {
        var links = Array.prototype.slice.call(subnav.querySelectorAll('.gf-subnav-link'));
        var sections = links
            .map(function (link) {
                var href = link.getAttribute('href') || '';
                return href.charAt(0) === '#' ? document.querySelector(href) : null;
            })
            .filter(Boolean);

        var setActiveLink = function (id) {
            links.forEach(function (link) {
                var match = link.getAttribute('href') === '#' + id;
                link.classList.toggle('is-active', match);
            });
        };

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && entry.target.id) {
                    setActiveLink(entry.target.id);
                }
            });
        }, {
            rootMargin: '-25% 0px -60% 0px',
            threshold: 0
        });

        sections.forEach(function (sec) {
            observer.observe(sec);
        });
    }

    // 4. Consola interactiva del Hero (Constructor / Padrón / Analítica + estrellas)
    document.querySelectorAll('[data-vf-hero-demo]').forEach(function (demo) {
        var demoTabs = demo.querySelectorAll('[data-vf-demo-tab]');
        var demoPanes = demo.querySelectorAll('[data-vf-demo-pane]');

        demoTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-vf-demo-tab');
                demoTabs.forEach(function (btn) {
                    var active = btn === tab;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                demoPanes.forEach(function (pane) {
                    var match = pane.getAttribute('data-vf-demo-pane') === target;
                    pane.classList.toggle('is-active', match);
                    pane.hidden = !match;
                });
            });
        });

        var starWrap = demo.querySelector('[data-vf-demo-stars]');
        var starReadout = demo.querySelector('[data-vf-star-readout]');
        if (starWrap) {
            var starBtns = starWrap.querySelectorAll('[data-star]');
            starBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var val = parseInt(btn.getAttribute('data-star') || '4', 10);
                    starBtns.forEach(function (s) {
                        var n = parseInt(s.getAttribute('data-star') || '0', 10);
                        s.classList.toggle('is-on', n <= val);
                    });
                    if (starReadout) {
                        starReadout.textContent = val + ' / 5';
                    }
                });
            });
        }
    });
})();
