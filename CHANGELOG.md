# Changelog

## 3.6.0 – 2026-12-16

### Neu
- Einbettung mit `data-mode="inline"`: Der Bericht steht direkt in der Seite und übernimmt Schrift und Farben der einbettenden Website
- Eingebettete Berichte erscheinen in der Sprache der einbettenden Seite (WPML und Sprachdateien), auch im iFrame

## 3.5.0 – 2026-12-11

### Neu
- Englische Übersetzung der Texte im Frontend
- Im Backend eingegebene Texte lassen sich mit WPML String Translation übersetzen

### Behoben
- Automatisches Speichern: Die Antwort wird nicht mehr durch fremde Ausgaben unlesbar

## 3.4.1 – 2026-11-01

### Behoben
- b83-Übersicht: Plugin-Icons erschienen als defekte Bilder
- Icons von Pro-Versionen fehlten im b83-Menü (b83-Menü Version 3)

## 3.4.0 – 2026-11-01

### Neu
- b83-Menü (Version 2): Übersicht und Menüpunkte zeigen das Icon jedes b83-Plugins

## 3.3.0 – 2026-11-01

### Neu
- Eigenes Icon und Banner im b83-Stil: erscheinen in der Update-Liste und unter „Details ansehen“
- „Details ansehen“ zeigt jetzt eine Beschreibung des Plugins

## 3.2.0 – 2026-10-15

### Neu
- Gemeinsames Hauptmenü „b83“ mit Logo für alle b83-Plugins; das Symbol passt sich dem Admin-Farbschema an
- Übersichtsseite „b83 Plugins“ mit allen installierten b83-Plugins, Version, Status und Direktlink

### Geändert
- Der Schneebericht liegt jetzt unter *b83 → Schneebericht* (Adresse der Seite unverändert). Redakteure ohne Administratorrechte sehen „b83“ und gelangen direkt zum Schneebericht.

## 3.1.0 – 2026-10-15

### Neu
- Cache wird nach dem Speichern automatisch geleert – nur für die Seiten, auf denen der Schneebericht steht (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround). Abschaltbar in den Einstellungen.
- Updates über GitHub: Neue Versionen erscheinen unter *Plugins*, automatische Updates lassen sich aktivieren.
- „Details ansehen“ zeigt die Änderungen der neuen Version.
- Releases mit installierbarer ZIP-Datei entstehen automatisch, sobald eine neue Version auf GitHub landet.

## 3.0.0 – 2026-10-15

Neuaufbau als b83-Plugin (Nachfolger von „TVB Schneebericht“ 2.3.1).

### Neu
- Lifte und Loipen im Backend verwalten: Gruppen und Einträge anlegen, umbenennen, ausblenden, sortieren, löschen
- Neuer Shortcode `[b83_schneebericht bereich="…" eintraege="…" titel="0"]`
- Erlaubte Embed-Domains in den Einstellungen pflegbar
- Autosave erkennt Änderungen im Richtext-Editor, Warnung vor ungespeicherten Änderungen
- „Heute“-Knopf beim Datum, „Alle öffnen/schließen“ bei Liften
- Option, beim Löschen des Plugins alle Daten zu entfernen (standardmäßig aus)

### Geändert
- Daten liegen in der Datenbank statt in einer JSON-Datei im Plugin-Ordner (gingen sonst bei Updates verloren und waren öffentlich abrufbar)
- Struktur, Rollen, Import und Einstellungen nur noch für Administratoren
- Import prüft Dateigröße, Format und alle Werte
- Einbettung über eigenen Endpunkt statt admin-ajax; Frontend-CSS nur noch auf Seiten mit Schneebericht
- Code in Klassen aufgeteilt, übersetzbar, WordPress-Coding-Standards

### Behoben
- Mehrere Einbettungen auf einer Seite beeinflussten gegenseitig ihre Höhe
- Rollen mit Schneebericht-Zugriff konnten den Zugriff an beliebige Rollen weitergeben

### Kompatibilität
- Alte Shortcodes `[tvb_schnee_…]`, alter Embed-Endpunkt und alte Embed-Container funktionieren weiter
- Daten, Rollenfreigaben und Embed-Freigabe werden bei der Aktivierung automatisch übernommen
- Alte Backups lassen sich importieren
