#
# Zusatzfelder für die JFD-Inhaltselemente
#
CREATE TABLE tt_content (
	tx_jfd_eyebrow varchar(255) DEFAULT '' NOT NULL,
	tx_jfd_eyebrow2 varchar(255) DEFAULT '' NOT NULL,
	tx_jfd_paypal varchar(64) DEFAULT '' NOT NULL,
	tx_jfd_style varchar(30) DEFAULT 'light' NOT NULL,
	tx_jfd_imagepos varchar(10) DEFAULT 'right' NOT NULL,
	tx_jfd_form varchar(100) DEFAULT 'kontakt' NOT NULL,
	tx_jfd_tags text,
	tx_jfd_variant varchar(30) DEFAULT 'bars' NOT NULL,
	tx_jfd_columns smallint(5) unsigned DEFAULT '3' NOT NULL,
	tx_jfd_buttons int(11) unsigned DEFAULT '0' NOT NULL,
	tx_jfd_items int(11) unsigned DEFAULT '0' NOT NULL
);

#
# Listeneinträge (Buttons, Raster-Einträge, Karten, Kennzahlen, Angaben)
# Standardfelder (uid, pid, hidden, sorting, Sprache …) erzeugt TYPO3 aus dem TCA.
#
CREATE TABLE tx_jfdsitepackage_item (
	parentid int(11) unsigned DEFAULT '0' NOT NULL,
	parenttable varchar(255) DEFAULT '' NOT NULL,
	fieldname varchar(255) DEFAULT '' NOT NULL,
	icon varchar(30) DEFAULT '' NOT NULL,
	label varchar(255) DEFAULT '' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	text text,
	link varchar(1024) DEFAULT '' NOT NULL,
	style varchar(30) DEFAULT '' NOT NULL,

	KEY parent (parentid, parenttable, fieldname)
);
