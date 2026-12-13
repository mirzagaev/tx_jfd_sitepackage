# tx_jfd_sitepackage

TYPO3-v14-Sitepackage für [www.jfd-ev.de](https://www.jfd-ev.de) (Jugend für Deutschland e.V.).

- Extension-Key: `jfd_sitepackage` · Composer: `jfd/sitepackage`
- Rendering: PAGEVIEW + fluid_styled_content, **ohne** Bootstrap Package
  (kann bei Bedarf im Site Set als Abhängigkeit `bootstrap-package/full` ergänzt werden)
- Design-Vorlage: HTML-Prototyp `_claude/jfd-prototyp`

## Installation

```bash
composer require jfd/sitepackage
```

Im Backend unter **Sites → Setup** der Site das Set **„JFD e.V. – Sitepackage“** (`jfd/sitepackage`) zuweisen.
Es bringt `typo3/fluid-styled-content` und `typo3/form` mit.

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
| JFD-Academy | `Pages/Academy.fluid.html` | JFD-Academy und Unterseiten, mit Unternavigation (am besten auch als „Backend-Layout für Unterseiten“ setzen) |

Die Hauptnavigation zeigt die erste Ebene unter der Startseite (Seiten mit „Im Menü verbergen“ fehlen).

**Abschnitts-Stile** über das Feld *Rahmen* im Inhaltselement: „Weißes Band“, „Dunkles Band“, „Kasten“.

## Struktur

```
Configuration/Sets/Site/        Site Set: config, settings, TypoScript, Page TSconfig
Resources/Private/PageView/     Layouts, Pages (= Backend-Layouts), Partials (Header, AcademyNav, Footer, Logo)
Resources/Public/Css/           fonts.css (lokale Schriften), custom.css (Tokens + Komponenten)
Resources/Public/Fonts/         Inter, Source Serif 4 (WOFF2, variabel)
Resources/Public/Icons/         favicon.svg, Extension.svg
```

## Offen

- Eigene Inhaltselemente für Hero, Werte, Teaser-Karten, Kennzahlen, „Auf einen Blick“
  (CSS-Klassen `.eyebrow`, `.value`, `.card`, `.stat`, `.facts`, `.chips`, `.numbered` liegen schon in `custom.css`)
- Kontaktformular (EXT:form), Karte mit Zwei-Klick-Lösung, Spenden-Link
- Inhalte: IBAN/BIC, Sprösslinge Werte 5/6, Eliten-Termine, Mitgliedschaft.pdf, Postanschrift
