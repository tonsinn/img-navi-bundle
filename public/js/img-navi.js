/*!
 * tonsinn/img-navi-bundle – Steuerung der Bildnavigation.
 *
 * Vanilla JS, ohne Abhängigkeiten, mehrfach ausführbar (Guard über
 * data-imgnav-init sowie eine einzige globale Instanz).
 *
 * Sobald dieses Skript ein Element initialisiert hat, setzt es
 * data-imgnav-init auf den Wrapper. Die Hover-Regeln in img-navi.css sind
 * dann abgeschaltet und der Zustand läuft ausschließlich über .is-active –
 * nur so lassen sich ein vorab geöffnetes Panel und das Offenbleiben nach
 * dem Verlassen umsetzen. Ohne JavaScript greift der CSS-Hover als Fallback.
 *
 * Verhalten:
 *  - Zeigergeräte: Überfahren öffnet ein Panel. Beim Verlassen kehrt die
 *    Navigation zum Startpanel zurück – oder bleibt stehen, wenn
 *    data-imgnav-sticky gesetzt ist.
 *  - Touch-Geräte / schmale Bildschirme: Der erste Tap öffnet das Panel (ein
 *    Klick auf den Button wird dabei unterdrückt), der zweite Tap auf den
 *    Button folgt dem Link. Tap daneben schließt bzw. kehrt zum Startpanel
 *    zurück.
 *  - Tastatur: Fokus auf den Button (bzw. auf ein Panel ohne Link, das das
 *    Template fokussierbar macht) öffnet das Panel, Escape schließt es und
 *    setzt den Fokus auf den Wrapper statt ihn zu verlieren. Auch im Tap-Modus
 *    folgt Enter auf dem Link sofort, nur echte Berührungen brauchen zwei Taps.
 *
 * Nach dynamischem Nachladen von Inhalten: window.ImgNavi.init(container)
 */
(function () {
    'use strict';

    if (window.ImgNavi) {
        return;
    }

    var hoverNone = window.matchMedia('(hover: none)');
    var narrow = window.matchMedia('(max-width: 767.98px)');
    var roots = [];

    function isTapMode() {
        return hoverNone.matches || narrow.matches;
    }

    /**
     * Scrollbarer Kurztext: nur dann ein Tab-Stopp, wenn das Panel offen ist
     * und der Text tatsächlich überläuft – sonst käme man mit der Tastatur nicht
     * an den Rest (WCAG 2.1.1). Das Template setzt tabindex="-1" auf den Text.
     * Das ist wichtig: Chrome macht scrollbare Bereiche von sich aus fokussierbar
     * und entzieht den Fokus wieder, sobald der Text beim Aufklappen des Panels
     * nicht mehr überläuft – der Fokus fiele dann auf <body>. Mit tabindex=-1
     * bleibt der Text immer fokussierbar, nur seine Position in der
     * Tab-Reihenfolge ändert sich.
     */
    function updateScroller(panel) {
        var text = panel.querySelector('.imgnav__text');

        if (!text) {
            return;
        }

        var open = panel.classList.contains('is-active') || panel.matches(':focus-within');
        var overflows = text.scrollHeight > text.clientHeight + 1;

        text.setAttribute('tabindex', open && overflows ? '0' : '-1');
    }

    function setActive(root, panel) {
        root.panels.forEach(function (candidate) {
            candidate.classList.toggle('is-active', candidate === panel);
            updateScroller(candidate);
        });

        root.container.classList.toggle('has-active', Boolean(panel));
    }

    /**
     * Zustand nach dem Verlassen bzw. einem Tap daneben: Startpanel wieder
     * öffnen, alles schließen – oder unverändert lassen, wenn das Panel laut
     * Einstellung offen bleiben soll.
     */
    function restore(root) {
        if (root.sticky) {
            return;
        }

        setActive(root, root.initialPanel);
    }

    function focusInside(root) {
        var active = document.activeElement;

        return Boolean(active && active !== document.body && root.el.contains(active));
    }

    function blurInside(root) {
        if (focusInside(root)) {
            document.activeElement.blur();
        }
    }

    /**
     * Escape: Der Fokus darf nicht auf <body> fallen, sonst beginnt die
     * Tastaturnavigation wieder am Seitenanfang. Er wandert deshalb auf den
     * Wrapper (tabindex=-1) – der liegt ausserhalb von .imgnav__panels, hält
     * also kein Panel per :focus-within offen, und Tab führt von dort zurück
     * in die Panels.
     */
    function moveFocusToRoot(root) {
        if (!focusInside(root)) {
            return;
        }

        if (!root.el.hasAttribute('tabindex')) {
            root.el.setAttribute('tabindex', '-1');
        }

        root.el.focus({ preventScroll: true });
    }

    /**
     * Tastatur bzw. Hilfstechnik: Ein Klick mit detail === 0 stammt nicht von
     * einem Zeiger (Enter auf dem Link, Aktivierung durch einen Screenreader)
     * und soll dem Link sofort folgen – das Zwei-Tap-Muster gilt nur für
     * echte Berührungen.
     */
    function isSyntheticActivation(event) {
        return event.detail === 0;
    }

    function isKeyboardFocus(target) {
        try {
            return target.matches(':focus-visible');
        } catch (e) {
            return false;
        }
    }

    function initRoot(el) {
        if (el.hasAttribute('data-imgnav-init')) {
            return;
        }

        var panels = Array.prototype.slice.call(el.querySelectorAll('[data-imgnav-panel]'));
        var initial = parseInt(el.getAttribute('data-imgnav-initial'), 10);

        var root = {
            el: el,
            container: el.querySelector('.imgnav__panels') || el,
            panels: panels,
            sticky: el.hasAttribute('data-imgnav-sticky'),
            initialPanel: initial > 0 ? panels[initial - 1] || null : null
        };

        roots.push(root);

        panels.forEach(function (panel) {
            // Beim Aufklappen ändert sich die Breite und damit, ob der Text überläuft
            var text = panel.querySelector('.imgnav__text');

            if (text && window.ResizeObserver) {
                new ResizeObserver(function () {
                    updateScroller(panel);
                }).observe(text);
            }

            // Zeigergeräte: Überfahren öffnet das Panel
            panel.addEventListener('mouseenter', function () {
                if (isTapMode()) {
                    return;
                }

                setActive(root, panel);
            });

            panel.addEventListener('click', function (event) {
                if (!isTapMode()) {
                    return;
                }

                if (panel.classList.contains('is-active')) {
                    // bereits offen: ein Tap auf den Button folgt dem Link
                    return;
                }

                var link = event.target.closest ? event.target.closest('a') : null;

                if (link && panel.contains(link) && !isSyntheticActivation(event)) {
                    // erster Tap öffnet nur
                    event.preventDefault();
                }

                setActive(root, panel);
            });

            panel.addEventListener('focusin', function (event) {
                // Touch: das Öffnen übernimmt der Click-Handler. Tastaturfokus
                // dagegen öffnet immer, auch im Tap-Modus (schmales Fenster,
                // starker Zoom) – sonst bliebe ein anderes Panel offen und der
                // erste Enter würde nur öffnen statt dem Link zu folgen.
                if (isTapMode() && !isKeyboardFocus(event.target)) {
                    return;
                }

                setActive(root, panel);
            });
        });

        el.addEventListener('mouseleave', function () {
            if (isTapMode()) {
                return;
            }

            restore(root);
        });

        el.addEventListener('focusout', function (event) {
            if (!event.relatedTarget || !el.contains(event.relatedTarget)) {
                restore(root);
            }
        });

        // Ab hier steuert das Skript den Zustand, der CSS-Hover ist abgeschaltet
        el.setAttribute('data-imgnav-init', '');
        setActive(root, root.initialPanel);
    }

    function initAll(scope) {
        var nodes = (scope || document).querySelectorAll('[data-imgnav]');

        for (var i = 0; i < nodes.length; i++) {
            initRoot(nodes[i]);
        }
    }

    document.addEventListener('click', function (event) {
        roots.forEach(function (root) {
            if (!root.el.contains(event.target)) {
                restore(root);
                blurInside(root);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        // Escape ist eine bewusste Geste: schließt auch bei "geöffnet lassen"
        roots.forEach(function (root) {
            setActive(root, root.initialPanel);
            moveFocusToRoot(root);
        });
    });

    window.ImgNavi = { init: initAll };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAll();
        });
    } else {
        initAll();
    }
})();
