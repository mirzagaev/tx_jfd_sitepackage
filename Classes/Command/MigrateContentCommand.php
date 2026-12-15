<?php

declare(strict_types=1);

/*
 * JFD e.V. – Inhaltsmigration in die JFD-Inhaltselemente des Sitepackages
 *
 * Ablage:   <sitepackage>/Classes/Command/MigrateContentCommand.php
 *           (Namespace unten an den Namespace des Sitepackages anpassen)
 *
 * Aufruf:   vendor/bin/typo3 jfd:migrate-content                 # Probelauf, ändert nichts
 *           vendor/bin/typo3 jfd:migrate-content --fix-layout    # Probelauf inkl. Backend-Layout-Korrektur
 *           vendor/bin/typo3 jfd:migrate-content --fix-layout --execute
 *
 * Optionen: --page=89        nur diese Seite(n) migrieren (mehrfach möglich)
 *           --colpos=0       Spalte erzwingen (Standard: wie die JFD-Elemente auf der Startseite)
 *
 * Verhalten bei --execute:
 *   1. Elemente aus einem früheren Lauf (Markierung in „Beschreibung“) werden gelöscht → beliebig oft wiederholbar
 *   2. Bisher sichtbare Inhalte der Seite werden AUSGEBLENDET (nicht gelöscht). Ausnahmen: Formulare, HTML, Verweise.
 *      Seiten mit 'hideOld' => false (Vereinsheim) behalten ihre Inhalte.
 *   3. Neue JFD-Elemente werden oben auf der Seite in der richtigen Reihenfolge angelegt.
 *   4. Caches werden geleert.
 */

namespace Jfd\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(name: 'jfd:migrate-content', description: 'Migriert die Inhalte von jfd-ev.de in die JFD-Inhaltselemente.')]
final class MigrateContentCommand extends Command
{
    private const MARKER = 'jfd-migration-2026-12';

    /** Wizard-Bezeichnungen der JFD-Elemente → interner Schlüssel */
    private const CTYPE_LABELS = [
        'seitenkopf' => 'Seitenkopf',
        'raster' => 'Raster',
        'teaser' => 'Teaser-Karten',
        'kennzahlen' => 'Kennzahlen',
        'cta' => 'Handlungsaufruf',
        'infobox' => 'Info-Kasten',
        'zitat' => 'Zitat / Motto',
        'spenden' => 'Spenden-Box',
        'kontakt' => 'Kontakt',
    ];

    /** PayPal hosted_button_id für den Spendenbutton (Donate SDK) in der Spenden-Box */
    private const PAYPAL_BUTTON_ID = 'XT8J5XT77PK7U';

    /** Falls die automatische Erkennung scheitert: CType hier fest eintragen, z. B. 'raster' => 'jfd_raster' */
    private const CTYPE_OVERRIDE = [];

    /** Diese alten Inhaltstypen werden nicht ausgeblendet */
    private const KEEP_CTYPES = ['form_formframework', 'html', 'shortcut'];

    private const STARTPAGE = 1;
    private const SUBPAGES = [87, 92, 89, 93, 94, 95, 90, 83];

    /** Kandidaten für Spaltennamen (exakt oder als Endung „_kandidat“, z. B. bei Content Blocks) */
    private const FIELD_CANDIDATES = [
        'header' => ['header', 'headline', 'title'],
        'eyebrow' => ['eyebrow', 'kicker', 'overline', 'topline', 'kopfzeile', 'tagline', 'subheader'],
        'intro' => ['bodytext', 'intro', 'lead', 'teaser', 'text', 'description', 'einleitung'],
        'quote' => ['quote', 'citation', 'zitat', 'motto', 'bodytext', 'text'],
        'tags' => ['tags', 'keywords', 'chips', 'schlagwoerter', 'labels'],
        'link' => ['all_link', 'more_link', 'overview_link', 'header_link', 'link', 'url'],
        'link_label' => ['all_label', 'more_label', 'link_label', 'link_text', 'linktext', 'header_link_label'],
        // Kindelemente (Einträge, Karten, Kennzahlen, Angaben, Buttons)
        'title' => ['header', 'title', 'headline', 'name'],
        'label' => ['subheader', 'eyebrow', 'kicker', 'label', 'meta', 'term', 'overline'],
        'text' => ['bodytext', 'text', 'description', 'teaser', 'content', 'definition'],
        'value' => ['value', 'number', 'figure', 'stat', 'kennzahl', 'amount'],
        'link_child' => ['link', 'url', 'header_link', 'target', 'href'],
        'link_label_child' => ['link_label', 'link_text', 'linktext', 'button_text', 'label'],
    ];

    /** Wenn ein Feld fehlt, ersatzweise dieses verwenden */
    private const FALLBACK = ['value' => 'title', 'label' => 'title', 'title' => 'label', 'text' => 'value'];

    private const IGNORE_FIELDS = [
        'CType', 'colPos', 'sys_language_uid', 'hidden', 'starttime', 'endtime', 'fe_group', 'layout', 'frame_class',
        'space_before_class', 'space_after_class', 'sectionIndex', 'linkToTop', 'categories', 'rowDescription',
        'editlock', 'l18n_parent', 'l10n_parent', 'header_layout', 'header_position', 'date', 'pid', 'sorting',
    ];

    private SymfonyStyle $io;
    private array $ctypes = [];
    private int $colPos = 0;
    private array $warnings = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly LanguageServiceFactory $languageServiceFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Änderungen wirklich schreiben (ohne: Probelauf)')
            ->addOption('fix-layout', null, InputOption::VALUE_NONE, 'Backend-Layout der Startseite an Unterseiten vererben')
            ->addOption('page', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Nur diese Seiten-IDs')
            ->addOption('colpos', null, InputOption::VALUE_REQUIRED, 'Spalte (colPos) erzwingen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);
        Bootstrap::initializeBackendAuthentication();
        $GLOBALS['LANG'] = $this->languageServiceFactory->create('de');
        $write = (bool)$input->getOption('execute');

        $this->io->title('JFD Inhaltsmigration ' . ($write ? '(SCHREIBEN)' : '(Probelauf)'));

        if (!$this->detectCTypes()) {
            return Command::FAILURE;
        }
        $this->colPos = $input->getOption('colpos') !== null ? (int)$input->getOption('colpos') : $this->detectColPos();
        $this->io->writeln('Spalte (colPos): <info>' . $this->colPos . '</info>');

        $pages = $this->content();
        $only = array_map('intval', (array)$input->getOption('page'));
        if ($only !== []) {
            $pages = array_intersect_key($pages, array_flip($only));
        }

        // Zuordnung prüfen und anzeigen
        $plan = [];
        foreach ($pages as $pid => $page) {
            foreach ($page['elements'] as $i => [$key, $data]) {
                $plan[$pid][$i] = $this->buildRecord($key, $data, $pid);
            }
        }
        $this->showMapping($plan);
        if ($this->warnings !== []) {
            $this->io->section('Hinweise');
            $this->io->listing(array_unique($this->warnings));
        }

        if ($input->getOption('fix-layout')) {
            $this->fixLayout($write);
        }

        if (!$write) {
            $this->io->note('Probelauf – nichts geändert. Mit --execute ausführen.');
            return Command::SUCCESS;
        }

        foreach ($pages as $pid => $page) {
            $this->io->section('Seite ' . $pid . ' – ' . $page['title']);
            $deleted = $this->deleteMarked($pid);
            $hidden = $page['hideOld'] ? $this->hideExisting($pid) : 0;
            $after = 0;
            foreach ($plan[$pid] as $record) {
                $after = $this->insert($pid, $after, $record);
                $this->io->writeln(sprintf('  + %s (uid %d)', $record['label'], $after));
            }
            $this->io->writeln(sprintf('  %d alte Migrationselemente gelöscht, %d bisherige Inhalte ausgeblendet', $deleted, $hidden));
        }

        $dh = GeneralUtility::makeInstance(DataHandler::class);
        $dh->start([], []);
        $dh->clear_cacheCmd('all');
        $this->io->success('Fertig. Caches geleert.');
        return Command::SUCCESS;
    }

    // ---------------------------------------------------------------------------------------------
    // Inhalte
    // ---------------------------------------------------------------------------------------------

    private function content(): array
    {
        $mail = 'mailto:info@jfd-ev.de';
        $p = static fn(int $uid): string => 't3://page?uid=' . $uid;
        $pdf = $this->fileLink('Mitgliedschaft.pdf');
        $band = ['frame_class' => 'band-surface'];
        $dark = ['frame_class' => 'band-dark'];

        return [
            1 => ['title' => 'Startseite', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'Ehrenamtlich in Horb-Bittelbronn',
                    'header' => 'Bildung, Gemeinschaft und Perspektiven für junge Menschen',
                    'intro' => 'Wir begleiten Kinder und Jugendliche – besonders mit Migrationshintergrund – mit Nachhilfe, Seminaren, Freizeitangeboten und Ferienfahrten auf ihrem Weg in Schule, Beruf und Gesellschaft.',
                    'buttons' => [['Zur JFD-Academy', $p(89), 'primary'], ['Mitglied werden', $p(92), 'secondary']],
                ]],
                ['raster', [
                    'header' => 'Wofür wir stehen',
                    'intro' => 'Der Verein wird von jungen Menschen getragen, die sich aktiv in die Gesellschaft einbringen wollen – fern von Extremen jeder Art.',
                    'fields' => ['tx_jfd_variant' => 'bars', 'tx_jfd_columns' => 3] + $band,
                    'items' => [
                        ['title' => 'Chancen aufzeigen', 'text' => 'Wir zeigen Jugendlichen Perspektiven, die ein Leben in einer demokratischen Gesellschaft ermöglicht.'],
                        ['title' => 'Ausgewogenes Religionsverständnis', 'text' => 'Wir stärken junge Muslime, selbstbewusst mit Vorurteilen umzugehen und ihren Glauben realistisch und offen zu vermitteln.'],
                        ['title' => 'Zusammenarbeit', 'text' => 'Wir kooperieren gern mit Bildungseinrichtungen und Vereinen, die ähnliche Ziele verfolgen.'],
                    ],
                ]],
                ['teaser', [
                    'header' => 'JFD-Academy',
                    'intro' => 'Kurse zu Bildung und Sprache, EDV und Lernmethodik – passend für jedes Alter.',
                    'buttons' => [['Alle Angebote ansehen', $p(89)]],
                    'items' => $this->academyCards($p),
                ]],
                ['kennzahlen', [
                    'header' => 'Was unsere Teilnehmenden erreichen',
                    'fields' => $dark,
                    'items' => [
                        ['value' => '+1 Note', 'text' => 'Viele verbessern sich in den Hauptfächern um mindestens eine Notenstufe.'],
                        ['value' => 'Schulwechsel', 'text' => 'Einige schaffen den Wechsel von der Haupt- zur Realschule oder aufs Gymnasium.'],
                    ],
                ]],
                ['cta', [
                    'header' => 'Unterstützen Sie unsere Arbeit',
                    'intro' => 'Als Mitglied oder mit einer Spende ermöglichen Sie Kurse, Seminare und Ferienfahrten.',
                    'fields' => ['tx_jfd_style' => 'light'],
                    'buttons' => [['Jetzt spenden', $p(83), 'cta'], ['Mitglied werden', $p(92), 'secondary']],
                ]],
            ]],

            87 => ['title' => 'Vereinsheim', 'hideOld' => false, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'Vereinsheim',
                    'header' => 'Unser Vereinsheim',
                    'intro' => 'Ein Ort zum Lernen, für Seminare und Begegnungen – im Espenlochweg 2 A in Horb-Bittelbronn.',
                ]],
            ]],

            92 => ['title' => 'Mitgliedschaft', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'Mitgliedschaft',
                    'header' => 'Sei auch Du ein Mitglied unseres Vereins',
                    'intro' => 'Eine Mitgliedschaft kann jede und jeder Interessierte beantragen. Wir freuen uns über jedes weitere Mitglied, das unseren Verein bereichert.',
                ]],
                ['raster', [
                    'fields' => ['tx_jfd_variant' => 'steps', 'tx_jfd_columns' => 3],
                    'items' => [
                        ['title' => 'Formular herunterladen', 'text' => 'Lade das Anmeldeformular als PDF herunter und drucke es aus.', 'link' => $pdf, 'link_label' => 'Mitgliedschaft.pdf', 'fields' => ['icon' => 'download']],
                        ['title' => 'Ausfüllen', 'text' => 'Trage Deine Angaben ein und unterschreibe das Formular.'],
                        ['title' => 'Zuschicken', 'text' => 'Schick uns das ausgefüllte Formular per Post oder per E-Mail.'],
                    ],
                ]],
                ['raster', [
                    'fields' => ['tx_jfd_variant' => 'text', 'tx_jfd_columns' => 2] + $band,
                    'items' => [
                        ['title' => 'Per Post', 'text' => "Jugend für Deutschland e.V.\nBergstr. 6\n72184 Eutingen im Gäu"],
                        ['title' => 'Per E-Mail', 'text' => 'Formular einscannen oder fotografieren und senden an:', 'link' => $mail, 'link_label' => 'info@jfd-ev.de'],
                    ],
                ]],
                ['cta', [
                    'header' => 'Noch Fragen zur Mitgliedschaft?',
                    'intro' => 'Schreib uns – wir melden uns gern bei Dir.',
                    'fields' => ['tx_jfd_style' => 'dark'],
                    'buttons' => [['E-Mail schreiben', $mail, 'accent']],
                ]],
            ]],

            89 => ['title' => 'JFD-Academy', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'JFD-Academy',
                    'header' => 'Bildung ist der Schlüssel zur Integration',
                    'intro' => "Unser primäres Ziel ist es, das Bildungsniveau besonders unter Migrantinnen und Migranten anzuheben. Denn eine erfolgreiche Integration in die Gesellschaft und die Lösung vieler sozialer Probleme liegen in der Bildung und der Beherrschung der Sprache.",
                ]],
                ['raster', [
                    'header' => 'Unsere Kurse und Seminare',
                    'intro' => 'Neben Bildung und Sprache gehören weitere Themen zu unserem Angebot.',
                    'fields' => ['tx_jfd_variant' => 'bars', 'tx_jfd_columns' => 4] + $band,
                    'items' => [
                        ['title' => 'Bildung & Sprache', 'text' => 'Förderung in den Hauptfächern und sichere Beherrschung der deutschen Sprache.'],
                        ['title' => 'EDV-Kenntnisse', 'text' => 'Grundlagen am Computer, die in Schule und Beruf gebraucht werden.'],
                        ['title' => 'Lernmethodik', 'text' => 'Lernen lernen: Strategien, die den Schulalltag leichter machen.'],
                        ['title' => 'Elternarbeit', 'text' => 'Wir helfen Eltern, ihre Kinder besser zu verstehen und gerade in der Pubertät leichter mit ihnen zu sprechen.'],
                    ],
                ]],
                ['teaser', [
                    'header' => 'Angebote nach Zielgruppe',
                    'items' => $this->academyCards($p),
                ]],
                ['kennzahlen', [
                    'header' => 'Die Erfolge bestätigen die Idee',
                    'fields' => $dark,
                    'items' => [
                        ['value' => '+1 Note', 'text' => 'Die meisten Teilnehmenden haben sich in den Hauptfächern um mindestens eine Notenstufe verbessert.'],
                        ['value' => 'Schulwechsel', 'text' => 'Viele schafften den Wechsel von der Haupt- auf die Realschule, manche sogar aufs Gymnasium.'],
                    ],
                ]],
                ['cta', [
                    'header' => 'Partnerschaften willkommen',
                    'intro' => 'Wir würden uns sehr freuen, mit anderen Institutionen Partnerschaften einzugehen, um unsere Ziele noch besser zu verwirklichen.',
                    'fields' => ['tx_jfd_style' => 'light'],
                    'buttons' => [['Partner werden', $mail, 'primary']],
                ]],
            ]],

            93 => ['title' => 'Sprösslinge', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'JFD-Academy · Jungen von 7 bis 12 Jahren',
                    'header' => 'Sprösslinge',
                    'intro' => 'Wir unterstützen Eltern bei der Erziehung, vermitteln ethische Werte und bieten den Kindern eine sinnvolle Freizeit in guter Gemeinschaft.',
                    'tags' => ['Islam', 'Koran', 'Spiele', 'Kino', 'Sport'],
                ]],
                ['infobox', [
                    'header' => 'Auf einen Blick',
                    'items' => [
                        ['label' => 'Wer', 'value' => 'Jungen, 7–12 Jahre'],
                        ['label' => 'Wie oft', 'value' => '6 Treffen im Jahr'],
                        ['label' => 'Wann', 'value' => 'Sa 17:00 bis So 10:00 Uhr, mit Übernachtung'],
                        ['label' => 'Kosten', 'value' => '10 € für die Verpflegung'],
                        ['label' => 'Wo', 'value' => 'Vereinsheim Horb-Bittelbronn'],
                    ],
                    'buttons' => [['Kind anmelden', $mail, 'primary']],
                ]],
                ['raster', [
                    'header' => 'Was wir den Kindern mitgeben',
                    'fields' => ['tx_jfd_variant' => 'list', 'tx_jfd_columns' => 3] + $band,
                    'items' => [
                        ['title' => 'Motivation für die Schule'],
                        ['title' => 'Ein besseres Bild vom Islam'],
                        ['title' => 'Vorurteile abbauen'],
                        ['title' => 'Gute Freunde wählen'],
                        // Werte 5 und 6 hier ergänzen
                    ],
                ]],
            ]],

            94 => ['title' => 'Eliten', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'JFD-Academy · 13 bis 30 Jahre',
                    'header' => 'Eliten',
                    'intro' => "Als Eliten bezeichnen wir junge Menschen, die sich gute Ziele gesetzt haben und konsequent darauf hinarbeiten. Sie kennen unser Motto und identifizieren sich damit.\n\nGemeinsam besprechen wir altersgerechte Themen und unternehmen passende Aktivitäten.",
                ]],
                ['infobox', [
                    'header' => 'Auf einen Blick',
                    'items' => [
                        ['label' => 'Wer', 'value' => 'Jugendliche und junge Erwachsene, 13–30 Jahre'],
                        ['label' => 'Was', 'value' => 'Altersgerechte Themen und Aktivitäten'],
                        ['label' => 'Wo', 'value' => 'Vereinsheim Horb-Bittelbronn'],
                    ],
                    'buttons' => [['Mitmachen', $mail, 'primary']],
                ]],
                ['zitat', [
                    'eyebrow' => 'Unser Motto',
                    'quote' => '„Wer die Last in der Gesellschaft nicht mitträgt, wird selbst zur Last.“',
                    'fields' => $dark,
                ]],
            ]],

            95 => ['title' => 'Für Eltern', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'JFD-Academy · Für Familien',
                    'header' => 'Für Eltern',
                    'intro' => 'Jedes Kind ist anders – deshalb helfen pauschale Erziehungstipps aus dem Internet selten weiter. Wir setzen auf persönliche Gespräche, in denen wir Ihr Kind und Sie als Eltern kennenlernen.',
                ]],
                ['infobox', [
                    'eyebrow' => 'Ansprechpartnerin',
                    'header' => 'Sara Emara',
                    'intro' => "B.A. DaF u. Erziehungswissenschaft\n\nSie haben Fragen zur Erziehung oder möchten ein persönliches Beratungsgespräch?",
                    'buttons' => [['Gespräch vereinbaren', $mail, 'primary']],
                ]],
                ['raster', [
                    'header' => 'Drei Tipps, die immer helfen',
                    'intro' => 'Unabhängig vom Alter und Charakter Ihres Kindes.',
                    'fields' => ['tx_jfd_variant' => 'numbers', 'tx_jfd_columns' => 3] + $band,
                    'items' => [
                        ['title' => 'Viel Zuneigung zeigen', 'text' => 'Liebevolle Worte des Vaters stärken das Selbstbewusstsein, die der Mutter geben Geborgenheit.'],
                        ['title' => 'Zeit für die Familie', 'text' => 'Schaffen Sie bewusst freie Zeit, die Sie gemeinsam als Familie verbringen.'],
                        ['title' => 'Mithelfen lassen', 'text' => 'Beziehen Sie Ihre Kinder zu Hause ein, zum Beispiel beim Aufräumen.'],
                    ],
                ]],
                ['cta', [
                    'header' => 'Besonders in der Pubertät',
                    'intro' => 'Wir helfen Ihnen, Ihr Kind besser zu verstehen und leichter mit ihm im Gespräch zu bleiben.',
                    'fields' => ['tx_jfd_style' => 'dark'],
                    'buttons' => [['Beratung anfragen', $mail, 'accent']],
                ]],
            ]],

            90 => ['title' => 'Kontakt', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'Kontakt',
                    'header' => 'Wir freuen uns auf Ihre Nachricht',
                    'intro' => 'Ob Fragen zur JFD-Academy, zur Mitgliedschaft oder zu einer Partnerschaft – schreiben Sie uns.',
                ]],
                ['kontakt', [
                    'fields' => ['subheader' => 'Nachricht senden', 'tx_jfd_form' => 'kontakt'],
                    'items' => [
                        ['title' => 'E-Mail', 'link' => $mail, 'link_label' => 'info@jfd-ev.de', 'fields' => ['icon' => 'mail']],
                        ['title' => 'Vereinsheim', 'text' => "Espenlochweg 2 A\nHorb-Bittelbronn", 'fields' => ['icon' => 'location']],
                        ['title' => 'Postanschrift', 'text' => "Jugend für Deutschland e.V.\nBergstr. 6\n72184 Eutingen im Gäu", 'fields' => ['icon' => 'post']],
                    ],
                ]],
            ]],

            83 => ['title' => 'Spenden', 'hideOld' => true, 'elements' => [
                ['seitenkopf', [
                    'eyebrow' => 'Spenden',
                    'header' => 'Jede kleine Spende hält unser Vereinsleben lebendig',
                    'intro' => 'Als gemeinnütziger Verein für Erwachsene, Jugendliche und Kinder aus Baden-Württemberg sagen wir herzlich Danke für Ihre bisherigen großzügigen Spenden und Ihre Unterstützung bei unseren Arbeitseinsätzen.',
                ]],
                ['spenden', [
                    'eyebrow' => 'Überweisung',
                    'header' => 'Spendenkonto',
                    'fields' => [
                        'tx_jfd_eyebrow2' => 'Online',
                        'subheader' => 'Sicher online spenden',
                        'bodytext' => 'Schnell und bequem per PayPal, Kreditkarte oder SEPA-Lastschrift.',
                        'tx_jfd_tags' => "10 €\n25 €\n50 €\nAnderer Betrag",
                        'tx_jfd_paypal' => self::PAYPAL_BUTTON_ID,
                    ],
                    'items' => [
                        ['label' => 'Kontoinhaber', 'value' => 'Jugend für Deutschland e.V.'],
                        ['label' => 'IBAN', 'value' => 'DE17 8306 5408 0004 8219 98'],
                        ['label' => 'Verwendungszweck', 'value' => 'Spende'],
                    ],
                    'buttons' => [['Mit PayPal spenden', '']],
                ]],
                ['raster', [
                    'header' => 'Ihre Spende hilft bei',
                    'fields' => ['tx_jfd_variant' => 'bars', 'tx_jfd_columns' => 3] + $band,
                    'items' => [
                        ['title' => 'Kursen & Seminaren', 'text' => 'Lernförderung, Sprache, EDV und Lernmethodik in der JFD-Academy.'],
                        ['title' => 'Freizeit & Ferienfahrten', 'text' => 'Gemeinschaftserlebnisse für Kinder und Jugendliche.'],
                        ['title' => 'Unserem Vereinsheim', 'text' => 'Ein Ort zum Lernen und für Begegnungen in Horb-Bittelbronn.'],
                    ],
                ]],
                ['cta', [
                    'header' => 'Vielen herzlichen Dank!',
                    'intro' => 'Fragen zu Spenden oder einer Zuwendungsbestätigung? Schreiben Sie uns.',
                    'fields' => ['tx_jfd_style' => 'plain'],
                    'buttons' => [['info@jfd-ev.de', $mail, 'secondary']],
                ]],
            ]],
        ];
    }

    private function academyCards(\Closure $p): array
    {
        return [
            ['label' => 'Jungen · 7–12 Jahre', 'title' => 'Sprösslinge', 'text' => 'Werte, Gemeinschaft und Freizeit – sechs Wochenendtreffen im Jahr mit Übernachtung.', 'link' => $p(93), 'link_label' => 'Mehr erfahren'],
            ['label' => '13–30 Jahre', 'title' => 'Eliten', 'text' => 'Für junge Menschen mit klaren Zielen, die Verantwortung in der Gesellschaft übernehmen.', 'link' => $p(94), 'link_label' => 'Mehr erfahren'],
            ['label' => 'Familien', 'title' => 'Für Eltern', 'text' => 'Persönliche Beratung statt Internet-Tipps – damit Erziehung im Alltag gelingt.', 'link' => $p(95), 'link_label' => 'Mehr erfahren'],
        ];
    }

    // ---------------------------------------------------------------------------------------------
    // Erkennung von Inhaltstypen und Feldern
    // ---------------------------------------------------------------------------------------------

    private function detectCTypes(): bool
    {
        $items = $GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'] ?? [];
        $byLabel = [];
        foreach ($items as $item) {
            $label = (string)($item['label'] ?? $item[0] ?? '');
            $value = (string)($item['value'] ?? $item[1] ?? '');
            if ($value === '' || $value === '--div--') {
                continue;
            }
            $byLabel[$this->norm($GLOBALS['LANG']->sL($label))] = $value;
        }
        $rows = [];
        $missing = [];
        foreach (self::CTYPE_LABELS as $key => $label) {
            $ctype = self::CTYPE_OVERRIDE[$key] ?? $byLabel[$this->norm($label)] ?? null;
            if ($ctype === null || !isset($GLOBALS['TCA']['tt_content']['types'][$ctype])) {
                $missing[] = $label;
                continue;
            }
            $this->ctypes[$key] = $ctype;
            $rows[] = [$label, $ctype];
        }
        $this->io->section('JFD-Inhaltselemente');
        $this->io->table(['Element', 'CType'], $rows);
        if ($missing !== []) {
            $this->io->error('Nicht gefunden: ' . implode(', ', $missing) . '. Bitte CTYPE_OVERRIDE oben im Code eintragen.');
            return false;
        }
        return true;
    }

    private function norm(string $s): string
    {
        return mb_strtolower(preg_replace('/\s+/', '', $s) ?? $s);
    }

    private function detectColPos(): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('colPos')->from('tt_content')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter(self::STARTPAGE, Connection::PARAM_INT)),
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->in('CType', $qb->createNamedParameter(array_values($this->ctypes), Connection::PARAM_STR_ARRAY)),
            )
            ->setMaxResults(1)->executeQuery()->fetchAssociative();
        if ($row === false) {
            $this->warnings[] = 'Keine JFD-Elemente auf der Startseite gefunden – colPos 0 wird verwendet (oder --colpos=X angeben).';
            return 0;
        }
        return (int)$row['colPos'];
    }

    /** Felder eines Typs aus showitem inkl. Paletten, mit columnsOverrides */
    private function fieldsOf(string $table, ?string $type = null): array
    {
        $tca = $GLOBALS['TCA'][$table] ?? [];
        $types = $tca['types'] ?? [];
        $type ??= (string)array_key_first($types);
        $showitem = (string)($types[$type]['showitem'] ?? '');
        $names = [];
        foreach (GeneralUtility::trimExplode(',', $showitem, true) as $part) {
            $bits = GeneralUtility::trimExplode(';', $part);
            if ($bits[0] === '--palette--') {
                foreach (GeneralUtility::trimExplode(',', (string)($tca['palettes'][$bits[2] ?? '']['showitem'] ?? ''), true) as $pp) {
                    $f = GeneralUtility::trimExplode(';', $pp)[0];
                    if ($f !== '' && !str_starts_with($f, '--')) {
                        $names[] = $f;
                    }
                }
                continue;
            }
            if (!str_starts_with($bits[0], '--')) {
                $names[] = $bits[0];
            }
        }
        $out = [];
        foreach (array_unique($names) as $f) {
            if (!isset($tca['columns'][$f]) || in_array($f, self::IGNORE_FIELDS, true)) {
                continue;
            }
            $out[$f] = array_replace_recursive(
                $tca['columns'][$f]['config'] ?? [],
                $types[$type]['columnsOverrides'][$f]['config'] ?? []
            );
        }
        return $out;
    }

    private function match(array $fields, string $semantic, array $used = []): ?string
    {
        foreach (self::FIELD_CANDIDATES[$semantic] ?? [] as $cand) {
            foreach (array_keys($fields) as $f) {
                if (in_array($f, $used, true)) {
                    continue;
                }
                $type = $fields[$f]['type'] ?? '';
                if (in_array($type, ['inline', 'file', 'passthrough', 'none'], true)) {
                    continue;
                }
                if ($f === $cand || str_ends_with($f, '_' . $cand)) {
                    return $f;
                }
            }
        }
        return null;
    }

    private function inlineFields(array $fields): array
    {
        return array_filter($fields, static fn(array $c): bool => ($c['type'] ?? '') === 'inline' && !empty($c['foreign_table']));
    }

    // ---------------------------------------------------------------------------------------------
    // Datensätze bauen
    // ---------------------------------------------------------------------------------------------

    private function buildRecord(string $key, array $data, int $pid): array
    {
        $ctype = $this->ctypes[$key];
        $fields = $this->fieldsOf('tt_content', $ctype);
        $label = self::CTYPE_LABELS[$key] . ' „' . ($data['header'] ?? $data['eyebrow'] ?? '') . '“';
        $row = [];
        $map = [];
        $children = [];
        $used = [];

        foreach (['header', 'eyebrow', 'intro', 'quote', 'link', 'link_label', 'tags'] as $sem) {
            if (!isset($data[$sem]) || $data[$sem] === '' || $data[$sem] === []) {
                continue;
            }
            $col = $this->match($fields, $sem, $used);
            if ($col === null) {
                $this->warnings[] = "Seite $pid, $label: kein Feld für „$sem“ – wird ausgelassen.";
                continue;
            }
            $used[] = $col;
            $value = $data[$sem];
            if ($sem === 'tags') {
                $value = implode(($fields[$col]['type'] ?? '') === 'text' ? "\n" : ', ', $value);
            }
            $row[$col] = $this->format($value, $fields[$col]);
            $map[$sem] = $col;
        }

        // Direkt gesetzte Felder (Darstellung, Rahmen, Spalten …)
        foreach ($data['fields'] ?? [] as $col => $value) {
            if (!isset($GLOBALS['TCA']['tt_content']['columns'][$col])) {
                $this->warnings[] = "Seite $pid, $label: Feld „$col“ existiert nicht – wird ausgelassen.";
                continue;
            }
            $row[$col] = $value;
            $map[$col] = '= ' . $value;
        }

        $inline = $this->inlineFields($fields);
        $buttonCol = null;
        $itemCol = null;
        foreach (array_keys($inline) as $col) {
            if (str_contains(strtolower($col), 'button') || str_contains(strtolower($col), 'link')) {
                $buttonCol ??= $col;
            } else {
                $itemCol ??= $col;
            }
        }

        // Einträge (Raster, Karten, Kennzahlen, Angaben)
        if (!empty($data['items'])) {
            if ($itemCol !== null) {
                $children[$itemCol] = $this->buildChildren($inline[$itemCol], $data['items'], "Seite $pid, $label");
                $map['items'] = $itemCol . ' → ' . $inline[$itemCol]['foreign_table'];
            } else {
                $col = $this->match($fields, 'text', $used) ?? $this->match($fields, 'intro', $used);
                if ($col !== null && ($fields[$col]['type'] ?? '') === 'text') {
                    $lines = array_map(static fn(array $i): string => trim(($i['label'] ?? $i['title'] ?? '') . ': ' . ($i['value'] ?? $i['text'] ?? ''), ': '), $data['items']);
                    $row[$col] = implode("\n", $lines);
                    $map['items'] = $col . ' (als Text)';
                    $used[] = $col;
                } else {
                    $this->warnings[] = "Seite $pid, $label: kein Feld für die Einträge gefunden.";
                }
            }
        }

        // Buttons
        if (!empty($data['buttons'])) {
            if ($buttonCol !== null) {
                $items = array_map(static fn(array $b): array => ['link_label' => $b[0], 'link' => $b[1], 'fields' => isset($b[2]) ? ['style' => $b[2]] : []], $data['buttons']);
                $children[$buttonCol] = $this->buildChildren($inline[$buttonCol], $items, "Seite $pid, $label (Buttons)");
                $map['buttons'] = $buttonCol . ' → ' . $inline[$buttonCol]['foreign_table'];
            } else {
                $map['buttons'] = $this->numberedButtons($fields, $data['buttons'], $row, "Seite $pid, $label");
            }
        }

        return ['ctype' => $ctype, 'label' => $label, 'row' => $row, 'children' => $children, 'map' => $map];
    }

    private function buildChildren(array $config, array $items, string $ctx): array
    {
        $table = $config['foreign_table'];
        $fields = $this->fieldsOf($table);
        $rows = [];
        foreach ($items as $item) {
            $r = [];
            $used = [];
            foreach (['title', 'label', 'text', 'value', 'link', 'link_label'] as $sem) {
                if (!isset($item[$sem]) || $item[$sem] === '' || $item[$sem] === null) {
                    continue;
                }
                $lookup = in_array($sem, ['link', 'link_label'], true) ? $sem . '_child' : $sem;
                $col = $this->match($fields, $lookup, $used);
                if ($col === null && isset(self::FALLBACK[$sem])) {
                    $col = $this->match($fields, self::FALLBACK[$sem], $used);
                }
                if ($col === null) {
                    $this->warnings[] = "$ctx: kein Feld für „$sem“ in $table – wird ausgelassen.";
                    continue;
                }
                $used[] = $col;
                $r[$col] = $this->format((string)$item[$sem], $fields[$col]);
            }
            foreach ($item['fields'] ?? [] as $col => $value) {
                if (isset($GLOBALS['TCA'][$table]['columns'][$col])) {
                    $r[$col] = $value;
                }
            }
            $rows[] = $r;
        }
        return ['table' => $table, 'rows' => $rows];
    }

    private function numberedButtons(array $fields, array $buttons, array &$row, string $ctx): string
    {
        $found = [];
        foreach (array_keys($fields) as $f) {
            if (preg_match('/button_?(\d)_?(label|text|title)$/i', $f, $m)) {
                $found[(int)$m[1]]['label'] = $f;
            } elseif (preg_match('/button_?(\d)_?(link|url|target)$/i', $f, $m)) {
                $found[(int)$m[1]]['link'] = $f;
            }
        }
        ksort($found);
        $slots = array_values(array_filter($found, static fn(array $s): bool => isset($s['label'], $s['link'])));
        if ($slots === []) {
            $this->warnings[] = "$ctx: keine Button-Felder gefunden – Buttons werden ausgelassen.";
            return '—';
        }
        foreach ($buttons as $i => [$label, $link]) {
            if (!isset($slots[$i])) {
                $this->warnings[] = "$ctx: nur " . count($slots) . ' Button-Plätze, „' . $label . '“ ausgelassen.';
                continue;
            }
            $row[$slots[$i]['label']] = $label;
            $row[$slots[$i]['link']] = $link;
        }
        return implode(', ', array_map(static fn(array $s): string => $s['label'] . '/' . $s['link'], $slots));
    }

    private function format(string $value, array $config): string
    {
        if (($config['type'] ?? '') === 'text' && !empty($config['enableRichtext'])) {
            $paras = preg_split('/\n{2,}/', trim($value)) ?: [];
            return implode('', array_map(
                static fn(string $p): string => '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES | ENT_HTML5), false) . '</p>',
                $paras
            ));
        }
        return $value;
    }

    private function showMapping(array $plan): void
    {
        $this->io->section('Geplante Elemente und Feldzuordnung');
        $rows = [];
        foreach ($plan as $pid => $records) {
            foreach ($records as $r) {
                $rows[] = [$pid, $r['label'], implode("\n", array_map(
                    static fn(string $k, string $v): string => "$k → $v",
                    array_keys($r['map']),
                    $r['map']
                ))];
            }
        }
        $this->io->table(['Seite', 'Element', 'Zuordnung'], $rows);
    }

    private function fileLink(string $name): ?string
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('sys_file');
        $uid = $qb->select('uid')->from('sys_file')
            ->where($qb->expr()->eq('name', $qb->createNamedParameter($name)))
            ->setMaxResults(1)->executeQuery()->fetchOne();
        if ($uid === false) {
            $this->warnings[] = "Datei $name nicht in der Dateiliste gefunden – Download-Link wird ausgelassen.";
            return null;
        }
        return 't3://file?uid=' . (int)$uid;
    }

    // ---------------------------------------------------------------------------------------------
    // Schreiben
    // ---------------------------------------------------------------------------------------------

    private function insert(int $pid, int $afterUid, array $record): int
    {
        $parent = $record['row'] + [
            'pid' => $afterUid > 0 ? -$afterUid : $pid,
            'CType' => $record['ctype'],
            'colPos' => $this->colPos,
            'sys_language_uid' => 0,
            'rowDescription' => self::MARKER,
        ];
        $data = ['tt_content' => ['NEW_parent' => $parent]];
        $n = 0;
        foreach ($record['children'] as $col => $child) {
            $ids = [];
            $langField = $GLOBALS['TCA'][$child['table']]['ctrl']['languageField'] ?? null;
            foreach ($child['rows'] as $childRow) {
                $id = 'NEW_child_' . (++$n);
                $childRow['pid'] = $pid;
                if ($langField) {
                    $childRow[$langField] = 0;
                }
                $data[$child['table']][$id] = $childRow;
                $ids[] = $id;
            }
            $data['tt_content']['NEW_parent'][$col] = implode(',', $ids);
        }
        $dh = GeneralUtility::makeInstance(DataHandler::class);
        $dh->start($data, []);
        $dh->process_datamap();
        if ($dh->errorLog !== []) {
            throw new \RuntimeException($record['label'] . ': ' . implode(' | ', $dh->errorLog));
        }
        return (int)$dh->substNEWwithIDs['NEW_parent'];
    }

    private function deleteMarked(int $pid): int
    {
        $uids = $this->contentUids($pid, true);
        if ($uids === []) {
            return 0;
        }
        $cmd = ['tt_content' => array_fill_keys($uids, ['delete' => 1])];
        $dh = GeneralUtility::makeInstance(DataHandler::class);
        $dh->start([], $cmd);
        $dh->process_cmdmap();
        return count($uids);
    }

    private function hideExisting(int $pid): int
    {
        $uids = $this->contentUids($pid, false);
        if ($uids === []) {
            return 0;
        }
        $data = ['tt_content' => array_fill_keys($uids, ['hidden' => 1])];
        $dh = GeneralUtility::makeInstance(DataHandler::class);
        $dh->start($data, []);
        $dh->process_datamap();
        return count($uids);
    }

    /** $marked=true: frühere Migrationselemente; false: sichtbare alte Inhalte (Standardsprache) */
    private function contentUids(int $pid, bool $marked): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('pid', $qb->createNamedParameter($pid, Connection::PARAM_INT)),
            $qb->expr()->eq('deleted', 0),
        );
        if ($marked) {
            $qb->andWhere($qb->expr()->eq('rowDescription', $qb->createNamedParameter(self::MARKER)));
        } else {
            $qb->andWhere(
                $qb->expr()->eq('hidden', 0),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->notIn('CType', $qb->createNamedParameter(self::KEEP_CTYPES, Connection::PARAM_STR_ARRAY)),
                $qb->expr()->or(
                    $qb->expr()->isNull('rowDescription'),
                    $qb->expr()->neq('rowDescription', $qb->createNamedParameter(self::MARKER)),
                ),
            );
        }
        return array_map('intval', $qb->executeQuery()->fetchFirstColumn());
    }

    private function fixLayout(bool $write): void
    {
        $this->io->section('Backend-Layout');
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'title', 'backend_layout', 'backend_layout_next_level')->from('pages')
            ->where($qb->expr()->in('uid', $qb->createNamedParameter(array_merge([self::STARTPAGE], self::SUBPAGES), Connection::PARAM_INT_ARRAY)))
            ->executeQuery()->fetchAllAssociative();
        $byUid = array_column($rows, null, 'uid');
        $layout = (string)($byUid[self::STARTPAGE]['backend_layout'] ?? '');
        if ($layout === '' || $layout === '0') {
            $this->warnings[] = 'Startseite hat kein eigenes Backend-Layout – --fix-layout übersprungen.';
            return;
        }
        $table = [];
        $data = ['pages' => []];
        if ((string)$byUid[self::STARTPAGE]['backend_layout_next_level'] !== $layout) {
            $data['pages'][self::STARTPAGE] = ['backend_layout_next_level' => $layout];
            $table[] = [self::STARTPAGE, 'Unterseiten-Layout', $byUid[self::STARTPAGE]['backend_layout_next_level'] ?: '(leer)', $layout];
        }
        foreach (self::SUBPAGES as $uid) {
            $r = $byUid[$uid] ?? null;
            if ($r === null) {
                continue;
            }
            if ((string)$r['backend_layout'] !== '' || (string)$r['backend_layout_next_level'] !== '') {
                $data['pages'][$uid] = ['backend_layout' => '', 'backend_layout_next_level' => ''];
                $table[] = [$uid, $r['title'], ($r['backend_layout'] ?: '(leer)') . ' / ' . ($r['backend_layout_next_level'] ?: '(leer)'), 'erbt von Startseite'];
            }
        }
        if ($table === []) {
            $this->io->writeln('Nichts zu ändern.');
            return;
        }
        $this->io->table(['Seite', 'Titel', 'Bisher', 'Neu'], $table);
        if ($write) {
            $dh = GeneralUtility::makeInstance(DataHandler::class);
            $dh->start($data, []);
            $dh->process_datamap();
            $this->io->writeln('<info>Backend-Layouts gesetzt.</info>');
        }
    }
}
