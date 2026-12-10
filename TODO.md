# TODO

Erledigte Punkte stehen im Archiv am Ende von CHANGELOG.md.

## Offen

1. **Eigener Voter:** `img_navi_item` außerhalb einer `img_navi` im Backend
   ausblenden. Aktuell lässt sich ein Panel auch direkt im Artikel anlegen; es
   rendert dann ohne Wrapper-CSS als Einzel-Panel.
2. **`load_callback` für die Panel-Überschrift**, der leere Werte auf `h3`
   vorbelegt. Der SQL-Default ist `h2`; ein per-Typ-Default in der DCA greift
   bei Bestandsdatensätzen nicht.
3. **PHPUnit-Smoke-Test** für die beiden Controller.
4. **Kompatibilität mit dem Template-Studio** prüfen.
5. **Testinstallation zurückbauen**, wenn sie nicht mehr gebraucht wird:
   `bin/remote-uninstall.sh` auf `img-navi.tonsinn.de`.
6. **Textfarbe der Buttons** hat kein Backend-Feld, nur `--imgnav-btn-color`.
   Prüfen, ob ein Feld nötig ist, sobald jemand einen hellen Button-Hintergrund
   wählt und der weiße Text unlesbar wird. Ähnlich bei der Überschriftfarbe:
   für mittelhelle Farben ist der Kontrast nicht garantiert (`isDark()` kennt nur
   helle oder dunkle Hintergründe).
7. **GitHub-Repo abrunden:** Description und Topics im *About*-Kasten setzen,
   Website auf die Packagist-URL. Vorschläge stehen in CHANGELOG.md, Teil 2.
8. **Screenreader auf Touch-Geräten testen** (VoiceOver, TalkBack): ob die
   Aktivierung eines Links `event.detail === 0` liefert und damit dem Link sofort
   folgt, und ob der scrollbare Kurztext (Tab-Stopp ohne Rolle/Namen) sinnvoll
   vorgelesen wird. Außerdem Firefox und Safari prüfen.
9. **Falschen CSS-Kommentar korrigieren:** bei `isolation: isolate` am
   `.imgnav__panel` steht, der `outline` werde dadurch über den Overlays
   gezeichnet. Das stimmt nicht (deshalb liegt der Ring auf `::before`). Dabei
   prüfen, ob `isolation` noch gebraucht wird.
10. **Nächstes Release:** der Textschatten-Fix (`e1588b0`) steht unter
    „Unreleased“; im Browser ansehen, ausrollen, mit dem nächsten Tag
    veröffentlichen.
