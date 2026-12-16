![](assets/img/banner-772x250.png)

# b83 Schneebericht

WordPress-Plugin für einen tagesaktuellen Schneebericht: Backend-Formular mit Autosave, frei verwaltbare Lifte und Loipen, Shortcodes, Backup und Einbettung auf anderen Websites.

Entwickelt von [b83 – Strategisches Online Marketing](https://b83.at), Wolfgang Grabs-Schrempf, office@b83.at.

- **Version:** 3.5.0
- **Voraussetzungen:** WordPress 6.2+, PHP 8.1+
- **Lizenz:** GPL-2.0-or-later

## Funktionen

- **Allgemein:** Datum, Richtext-Infos, Schneehöhen, Neuschnee, Temperatur, Lawinenwarnstufe, Link zur Wetter-App
- **Gruppen mit Einträgen**, zwei Typen:
  - *Loipen:* Ampel (rot/gelb/grün), Schwierigkeit, Stil, Notiz, Link
  - *Lifte / Anlagen:* geöffnet/geschlossen, Notiz
- **Lifte & Loipen verwalten** (Administratoren): Gruppen und Einträge anlegen, umbenennen, ausblenden, per Ziehen sortieren, löschen. IDs bleiben beim Umbenennen gleich.
- **Autosave** inklusive Richtext-Editor, Warnung bei ungespeicherten Änderungen, „Alle öffnen/schließen“
- **Berechtigungen:** Bearbeiten je Rolle freischaltbar; Struktur, Rollen, Import und Einstellungen nur für Administratoren
- **Backup:** Export/Import als JSON (auch Backups des alten „TVB Schneebericht“)
- **Einbettung** per iFrame auf freigegebenen Domains, Höhe passt sich automatisch an

## Backend

Alle b83-Plugins liegen im gemeinsamen Menü **b83** (mit Logo). Der Schneebericht ist unter *b83 → Schneebericht* erreichbar, die Übersicht *b83 → Übersicht* zeigt alle installierten b83-Plugins.

## Shortcodes

```
[b83_schneebericht bereich="allgemein"]
[b83_schneebericht bereich="loipen_postalm"]
[b83_schneebericht bereich="skilifte_postalm" eintraege="welserlift,edtlift" titel="0"]
```

Die bisherigen Shortcodes `[tvb_schnee_allgemein]`, `[tvb_schnee_loipen_abtenau]`, `[tvb_schnee_loipen_postalm]`, `[tvb_schnee_skipisten_sonnleiten]`, `[tvb_schnee_skilifte_karkogel]` und `[tvb_schnee_skilifte_postalm]` funktionieren weiter.

## Einbettung auf anderen Websites

```html
<div class="b83-sb-embed" data-origin="https://www.example.at/" data-section="loipen_postalm"></div>
<script async src="https://www.example.at/wp-content/plugins/b83-schneebericht/assets/js/embed.js"></script>
```

Optional:

- `data-items="id1,id2"`: nur bestimmte Einträge
- `data-title="0"`: Überschrift ausblenden
- `data-mode="inline"`: Der Bericht wird direkt in die Seite gesetzt und übernimmt Schrift, Farben und Abstände des Themes. Ohne diese Angabe erscheint er wie bisher in einem iFrame. Scheitert das Laden (Website nicht freigegeben, ältere Plugin-Version auf der Quellseite), kommt automatisch der iFrame.
- `data-lang="en"`: Sprache des Berichts. Ohne Angabe gilt das `lang`-Attribut der einbettenden Seite. Mit WPML schaltet die Quellseite auf diese Sprache um (Texte aus WPML String Translation der Quellseite), sonst werden nur die festen Texte aus `languages/` übersetzt.

Pro Container genau ein Bereich in `data-section`. Die einbettende Domain muss unter *Schneebericht → Shortcodes & Backup → Einstellungen* freigegeben sein. `https://*.example.at` gilt nur für Subdomains, `https://example.at` muss bei Bedarf zusätzlich eingetragen werden.

Läuft auf der einbettenden Seite WP Rocket mit „JavaScript verzögern“, `embed.js` dort als Ausnahme eintragen, sonst erscheint der Bericht erst nach der ersten Interaktion.

## Umstieg vom alten Plugin „TVB Schneebericht“

1. b83 Schneebericht installieren und aktivieren – Daten, Rollenfreigaben und die Embed-Freigabe für `*.abtenau-info.at` werden automatisch übernommen.
2. Im Backend kurz prüfen, ob alles stimmt.
3. Altes Plugin deaktivieren und löschen.
4. Bestehende Embed-Codes: Im `<script>`-Tag den Pfad von `/plugins/tvb-schneebericht/embed/tvb-sb-embed.js` auf `/plugins/b83-schneebericht/assets/js/embed.js` ändern. Die `<div class="tvb-sb-embed" …>`-Container können bleiben.

## Mehrsprachigkeit (WPML)

- Feste Texte (z. B. „Schneehöhe Tal“, „Mittel“) sind im Ordner `languages/` ins Englische übersetzt (`en_GB`, `en_US`).
- Im Backend eingegebene Texte (Gruppentitel, Namen, Notizen, Info-Text) brauchen WPML String Translation. Sie erscheinen dort unter der Domain `b83-schneebericht-inhalte`, sobald die Seite mit dem Schneebericht einmal aufgerufen wurde.
- Eine geänderte Notiz gilt als neuer Text und wird erst nach der Übersetzung wieder in der Fremdsprache angezeigt.

## Cache

Nach jedem Speichern leert das Plugin den Seiten-Cache der Seiten, auf denen der Schneebericht vorkommt (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround). Seiten werden erkannt, wenn sie den Shortcode ausgeben, und zusätzlich über eine Suche in Inhalten und Elementor-Daten. Abschaltbar unter *Shortcodes & Backup → Einstellungen*.

## Updates

Das Plugin holt Updates aus den GitHub-Releases dieses Repositorys (`Update URI` im Header). Unter *Plugins* lässt sich „Automatische Updates aktivieren“ einschalten.

**Neue Version veröffentlichen:**

1. Version im Plugin-Header **und** in `B83_SB_VERSION` erhöhen (z. B. `3.1.1`)
2. Abschnitt `## 3.1.1 – Datum` in `CHANGELOG.md` ergänzen
3. Auf `main` pushen – die GitHub Action prüft die Angaben und erstellt das Release `v3.1.1` mit `b83-schneebericht.zip`

**Privates Repository:** Jede Website braucht einen Lese-Token in der `wp-config.php`:

```php
define( 'B83_GITHUB_TOKEN', 'github_pat_…' ); // Fine-grained Token, nur „Contents: Read“
```

Bei einem öffentlichen Repository ist kein Token nötig.

## Erweitern

| Hook | Typ | Zweck |
|---|---|---|
| `b83_schneebericht_loaded` | Action | Plugin geladen, Instanz als Parameter |
| `b83_schneebericht_data_saved` | Action | Nach jedem Speichern des Schneeberichts |
| `b83_schneebericht_config_saved` | Action | Nach Änderung der Struktur |
| `b83_schneebericht_section_html` | Filter | HTML eines Bereichs anpassen |
| `b83_schneebericht_embed_locale` | Filter | Locale für eingebettete Berichte (Parameter: Locale, Sprachcode der einbettenden Seite) |
| `b83_schneebericht_text` | Filter | Im Backend eingegebenen Text vor der Ausgabe ändern (z. B. übersetzen) |
| `b83_schneebericht_default_config` | Filter | Ausgangsstruktur bei Neuinstallation |
| `b83_schneebericht_purge_post_ids` | Filter | Seiten, deren Cache nach dem Speichern geleert wird |
| `b83_admin_plugin_links` | Filter | Link je b83-Plugin auf der b83-Übersichtsseite |
| `b83_schneebericht_purge_cache` | Action | Nach dem Cache-Leeren (für weitere Cache-Lösungen) |

## Aufbau

```
b83-schneebericht.php      Plugin-Header, Konstanten, Autoloader
uninstall.php              Daten nur entfernen, wenn in den Einstellungen gewünscht
src/
  Plugin.php               verdrahtet alle Komponenten
  Repository.php           Datenhaltung (wp_options)
  Sanitizer.php            zentrale Validierung aller Eingaben
  GroupTypes.php           Gruppentypen und ihre Felder
  Capabilities.php         Berechtigungen
  Migration.php            Installation, Datenbank-Versionen, Übernahme aus TVB-Plugin
  Updater.php              Updates über GitHub-Releases
  Integrations/            Cache-Leerung
  Admin/                   Backend (Status, Struktur, Werkzeuge, gemeinsames b83-Menü)
  Frontend/                Renderer, Shortcodes, Embed
assets/css, assets/js      Styles und Skripte
```

Gespeichert wird in den Optionen `b83_schneebericht_config`, `b83_schneebericht_data` und `b83_schneebericht_settings`.
