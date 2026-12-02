# Changelog

## v3.1.0

- die easyCredit-Web-Komponenten (Widget, Express-Button, Marketing-Komponenten, Bestellübersicht im Express-Checkout) werden serverseitig über den easyCredit-Prerender-Dienst vorgerendert (Declarative Shadow DOM) und sind damit ohne Warten auf JavaScript sichtbar
- das Widget auf der Produktdetailseite wird serverseitig ausgegeben, statt per JavaScript erzeugt zu werden
- ist der Prerender-Dienst nicht erreichbar, werden die Komponenten wie bisher im Browser gerendert (max. 1 Sekunde Wartezeit pro Seitenaufruf, Ergebnisse werden 1 Stunde gecacht)
- die URLs des Prerender-Dienstes und der Web-Komponenten können über die Umgebungsvariablen `EASYCREDIT_PRERENDER_URL` und `EASYCREDIT_COMPONENTS_URL` überschrieben werden

## v3.0.3

- Express-Checkout: behebt fehlerhafte Adressdarstellung, die durch die Übernahme von API-Gender-Werten in das Magento-Anrede-Feld verursacht wurde
- Barrierefreiheit: das Zahlungsart-Radio heißt jetzt `payment[method]`, damit die Tastaturnavigation zwischen den Zahlungsarten funktioniert

## v3.0.2

- Kompatibilität mit Magento 2.4.9 @ PHP 8.5
- die API-Bibliothek wurde auf ^2.0.8 aktualisiert
- Behebung von PHP-Deprecation-Warnungen (Payment, Setup/Schema)
- Code-Modernisierung für PHPStan 2 und Magento Coding Standard (u.a. Helper `EasyCreditData`, Rückgabetypen)
- CI-Tests für Magento 2.4.2–2.4.9 inkl. Composer 2 für ältere 2.4.x-Versionen
- Playwright-Tests an die Payment Page angepasst
