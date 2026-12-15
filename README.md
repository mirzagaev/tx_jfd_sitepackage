# tx_jfd_sitepackage

TYPO3-v14-Sitepackage für [www.jfd-ev.de](https://www.jfd-ev.de) (Jugend für Deutschland e.V.).

- Extension-Key: `jfd_sitepackage` · Composer: `jfd/sitepackage`
- Rendering: PAGEVIEW + fluid_styled_content; das Site Set bindet zusätzlich `bootstrap-package/full` ein
- Eigene Inhaltselemente ohne Zusatz-Extension (TCA + TypoScript + Fluid im Sitepackage)
- Design-Vorlage: HTML-Prototyp `_claude/jfd-prototyp`

## Installation

```bash
composer require jfd/sitepackage
```

Im Backend unter **Sites → Setup** der Site das Set **„JFD e.V. – Sitepackage“** (`jfd/sitepackage`) zuweisen.
Es bringt `typo3/fluid-styled-content`, `typo3/form` und `bootstrap-package/full` mit.

Nach Installation und nach jeder Änderung an `ext_tables.sql`:
**Wartung → Datenbank analysieren** (legt Felder/Tabelle an) und **Caches leeren**.

## Einrichtung

**Site Settings** (Sites → Settings → „JFD Sitepackage“):

| Setting | Zweck |
|---|---|
| `jfd.pages.donate` | Seite für den Spenden-Button im Header |
| `jfd.pages.contact` | Seite „Kontakt“ (Link im Footer) |
| `jfd.menu.footerVerein`, `jfd.menu.footerAcademy`, `jfd.menu.footerLegal` | Seiten-UIDs der drei Footer-Spalten |
| `jfd.contact.*` | Vereinsname, Adresse, E-Mail, Copyright-Zeile |

**Backend-Layouts** (Seiteneigenschaften → Erscheinungsbild):

| Layout | Template | Verwendung |
|---|---|---|
| Standard | `Pages/Default.fluid.html` | alle normalen Seiten |
| Startseite | `Pages/Startseite.fluid.html` | Startseite, Spalten „Bühne (Hero)“ + „Inhalt“ |
| Zweispaltig | `Pages/Zweispaltig.fluid.html` | Oben (volle Breite) · Links breit / Rechts schmal · Unten (volle Breite) – z. B. Kontakt, Spenden |
| JFD-Academy | `Pages/Academy.fluid.html` | wie „Zweispaltig“, plus Unternavigation (auf der Academy-Seite auch als „Backend-Layout für Unterseiten“ setzen) |

Die Hauptnavigation zeigt die erste Ebene unter der Startseite (Seiten mit „Im Menü verbergen“ fehlen).

**Abschnitts-Stile** über das Feld *Rahmen* im Inhaltselement: „Weißes Band“, „Dunkles Band“, „Kasten“.

## Inhaltselemente (Gruppe „JFD e.V.“)

| Element | CType | Felder / Varianten | Beispiel im Prototyp |
|---|---|---|---|
| Seitenkopf | `jfd_hero` | Kopfzeile, H1, Einleitung, Schlagwörter, ≤ 2 Buttons, optional Bild | Kopf jeder Seite, Hero der Startseite |
| Raster | `jfd_features` | Darstellung: Farbbalken · Nummern · Schritte · Liste 01–06 · Textspalten · Kontaktangaben; 1–4 Spalten | Werte, Kurse, Eltern-Tipps, Mitgliedschaft-Schritte, Sprösslinge-Liste, Über uns, Kontaktdaten |
| Teaser-Karten | `jfd_teasers` | Karten mit Zielgruppe, Titel, Text, Link; „Alle ansehen“-Link | Academy-Angebote |
| Kennzahlen | `jfd_stats` | Kennzahl + Erläuterung (Standard: dunkles Band) | „Was unsere Teilnehmenden erreichen“ |
| Handlungsaufruf | `jfd_cta` | hell · dunkel · zentriert; Überschrift, Text, ≤ 3 Buttons (Stile: dunkel, Rahmen, Rot, Gelb) | „Unterstützen Sie unsere Arbeit“ |
| Info-Kasten | `jfd_infobox` | Kopfzeile, Titel, optional Foto + Unterzeile, Text, Angaben-Liste, Buttons | „Auf einen Blick“, Spendenkonto, Online spenden, Ansprechperson |
| Zitat / Motto | `jfd_quote` | Kopfzeile, Zitat (Standard: dunkles Band) | Motto der Eliten |
| Spenden-Box | `jfd_donation` | links Spendenkonto (Angaben), rechts Online-Spende mit Betrags-Buttons + PayPal-Spendenbutton (siehe unten) | Spenden |
| Kontakt | `jfd_contact` | Kontaktangaben mit Symbolen, Bild/Karte, daneben Kontaktformular aus `Kontakt.form.yaml` | Kontakt |
| Text & Bild | `jfd_textmedia` | Überschrift, Text, Link, Bild links/rechts (4:3) | Über uns „Was wir tun“, Eliten |
| Bildergalerie | `jfd_gallery` | Überschrift, Einleitung, Bilder im Raster (1–4 Spalten) | Vereinsheim, Sprösslinge-Fotos |

Standard-Elemente: *Text & Medien* (Über uns „Was wir tun“, Eliten), *Bilder* (Vereinsheim-Galerie),
*Text* (Danke-Text), *Formular* → „Kontakt“ aus `Resources/Private/Forms/Kontakt.form.yaml`.

Listeneinträge (Buttons, Raster-Einträge, Karten, Kennzahlen, Angaben) liegen in der Tabelle `tx_jfdsitepackage_item`.

### PayPal-Spendenbutton

In der Spenden-Box (Reiter „Online spenden“) die **PayPal Button-ID** (`hosted_button_id`, z. B. `XT8J5XT77PK7U`) eintragen.
Beim Seitenaufruf lädt `Resources/Public/JavaScript/paypal-donate.js` das PayPal Donate SDK und rendert den offiziellen Button unsichtbar.
Ein Klick auf einen Betrag oder auf „Mit PayPal spenden“ öffnet direkt das eingebettete PayPal-Spendenfenster. Den Betrag wählt man bei PayPal.
Solange das SDK nicht geladen ist (oder ohne JavaScript), führen die Links zu `paypal.com/donate/?hosted_button_id=…`.
Ohne ID verlinken Beträge und Button auf den Link des ersten Buttons.

Die nötigen CSP-Freigaben (paypalobjects.com, *.paypal.com) setzt `Configuration/ContentSecurityPolicies.php`.
Eine Site-`csp.yaml` mit `inheritDefault: false` hebt sie auf. In dem Fall die Domains dort eintragen.

### Seitenaufbau nach Prototyp

| Seite | Layout | Elemente |
|---|---|---|
| Startseite | Startseite | Bühne: Seitenkopf mit Bild · Inhalt: Raster *Farbbalken* (Weißes Band), Teaser-Karten, Kennzahlen, Bilder, Handlungsaufruf |
| Über uns | Standard | Seitenkopf, Text & Medien, Raster *Farbbalken* (Weißes Band), Raster *Textspalten* 2, Handlungsaufruf |
| JFD-Academy | JFD-Academy | Seitenkopf mit Bild, Raster *Farbbalken* 4 (Weißes Band), Teaser-Karten, Kennzahlen, Handlungsaufruf |
| Sprösslinge | JFD-Academy | Links: Seitenkopf mit Schlagwörtern · Rechts: Info-Kasten · Unten: Raster *Liste* (Weißes Band), Bilder |
| Eliten | JFD-Academy | Links: Seitenkopf · Rechts: Info-Kasten · Unten: Zitat, Text & Medien |
| Für Eltern | JFD-Academy | Links: Seitenkopf · Rechts: Info-Kasten mit Foto · Unten: Raster *Nummern* (Weißes Band), Handlungsaufruf |
| Mitgliedschaft | Standard | Seitenkopf, Raster *Schritte*, Raster *Textspalten* 2 (Weißes Band), Handlungsaufruf |
| Spenden | Zweispaltig | Oben: Seitenkopf · Links/Rechts: Info-Kasten Spendenkonto / Online · Unten: Raster *Farbbalken* (Weißes Band), Text zentriert |
| Vereinsheim | Standard | Seitenkopf, Bilder (3 Spalten), Raster *Kontaktangaben* (Adresse, Anfahrt) – im Prototyp noch ein Abschnitt der Startseite |
| Kontakt | Zweispaltig | Oben: Seitenkopf · Links: Raster *Kontaktangaben* 1 Spalte, Bild/Karte · Rechts: Formular „Kontakt“ |

## Struktur

```
Configuration/Sets/Site/        Site Set: config, settings, TypoScript, Page TSconfig
Configuration/TCA/              Inhaltselemente (Overrides/tt_content.php), Tabelle tx_jfdsitepackage_item
Configuration/TypoScript/       Rendering der Inhaltselemente
Configuration/Form/             Formular-Setup (Formulare aus dem Sitepackage erlauben)
Resources/Private/PageView/     Layouts, Pages (= Backend-Layouts), Partials (Header, AcademyNav, Footer, Logo)
Resources/Private/ContentElements/  Templates + Partials der Inhaltselemente
Resources/Private/Forms/        Kontakt.form.yaml
ext_tables.sql                  Zusatzfelder tt_content + Tabelle tx_jfdsitepackage_item
Resources/Public/Css/           fonts.css (lokale Schriften), custom.css (Tokens + Komponenten)
Resources/Public/Fonts/         Inter, Source Serif 4 (WOFF2, variabel)
Resources/Public/Icons/         favicon.svg, Extension.svg
```

## Offen

- Karte mit Zwei-Klick-Lösung
- Inhalte: IBAN/BIC, Sprösslinge Werte 5/6, Eliten-Termine, Mitgliedschaft.pdf, Postanschrift
