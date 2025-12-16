<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	// Module titles
	'ACP_RESIZE_TITLE'				=> 'Redimensionner & Compresser',
	'ACP_RESIZE_SETTINGS'			=> 'Paramètres',
	'ACP_RESIZE_SCAN'				=> 'Scanner les fichiers',
	'ACP_RESIZE_COMPRESS'			=> 'Compresser les images',

	// Settings page
	'ACP_RESIZE_SETTINGS_SAVED'		=> 'Les paramètres ont été sauvegardés avec succès.',
	'ACP_RESIZE_STATS'				=> 'Statistiques',
	'ACP_RESIZE_TOTAL_SAVED'		=> 'Espace total économisé',
	'ACP_RESIZE_FILES_PROCESSED'	=> 'Fichiers traités',
	'ACP_RESIZE_LAST_SCAN'			=> 'Dernière compression',

	'ACP_RESIZE_COMPRESSION_SETTINGS'	=> 'Paramètres de compression',
	'ACP_RESIZE_JPEG_QUALITY'			=> 'Qualité JPEG',
	'ACP_RESIZE_JPEG_QUALITY_EXPLAIN'	=> 'Niveau de qualité pour la compression JPEG (1-100). Des valeurs plus élevées signifient une meilleure qualité mais des fichiers plus volumineux. Recommandé : 80-90.',
	'ACP_RESIZE_MIN_FILESIZE'			=> 'Taille minimale',
	'ACP_RESIZE_MIN_FILESIZE_EXPLAIN'	=> 'Ne compresser que les fichiers plus grands que cette taille. Les petits fichiers ne bénéficient souvent pas de la compression.',
	'ACP_RESIZE_MAX_WIDTH'				=> 'Largeur maximale',
	'ACP_RESIZE_MAX_WIDTH_EXPLAIN'		=> 'Les images plus larges seront redimensionnées. Mettre à 0 pour désactiver la limite de largeur.',
	'ACP_RESIZE_MAX_HEIGHT'				=> 'Hauteur maximale',
	'ACP_RESIZE_MAX_HEIGHT_EXPLAIN'		=> 'Les images plus hautes seront redimensionnées. Mettre à 0 pour désactiver la limite de hauteur.',

	'ACP_RESIZE_BATCH_SETTINGS'			=> 'Paramètres de traitement par lots',
	'ACP_RESIZE_BATCH_SIZE'				=> 'Taille du lot',
	'ACP_RESIZE_BATCH_SIZE_EXPLAIN'		=> 'Nombre d\'images à traiter par lot. Des valeurs plus basses sont plus sûres mais plus lentes.',
	'ACP_RESIZE_BATCH_TIMEOUT'			=> 'Délai d\'expiration du lot',
	'ACP_RESIZE_BATCH_TIMEOUT_EXPLAIN'	=> 'Temps maximum pour traiter un lot avant de faire une pause. Doit être inférieur au max_execution_time de PHP.',

	// Scan page
	'ACP_RESIZE_SCAN_EXPLAIN'			=> 'Analysez le répertoire files pour voir les statistiques et identifier les images compressibles.',
	'ACP_RESIZE_OVERVIEW'				=> 'Vue d\'ensemble',
	'ACP_RESIZE_FILES_PATH'				=> 'Répertoire des fichiers',
	'ACP_RESIZE_TOTAL_FILES'			=> 'Total des pièces jointes',
	'ACP_RESIZE_TOTAL_SIZE'				=> 'Taille totale',

	'ACP_RESIZE_BY_CATEGORY'			=> 'Fichiers par catégorie',
	'ACP_RESIZE_BY_MIMETYPE'			=> 'Fichiers par type MIME (Top 20)',
	'ACP_RESIZE_CATEGORY'				=> 'Catégorie',
	'ACP_RESIZE_MIMETYPE'				=> 'Type MIME',
	'ACP_RESIZE_COUNT'					=> 'Nombre',
	'ACP_RESIZE_SIZE'					=> 'Taille',
	'ACP_RESIZE_PERCENT'				=> 'Pourcentage',

	'ACP_RESIZE_CATEGORY_IMAGE'			=> 'Images',
	'ACP_RESIZE_CATEGORY_DOCUMENT'		=> 'Documents',
	'ACP_RESIZE_CATEGORY_ARCHIVE'		=> 'Archives',
	'ACP_RESIZE_CATEGORY_VIDEO'			=> 'Vidéos',
	'ACP_RESIZE_CATEGORY_AUDIO'			=> 'Audio',
	'ACP_RESIZE_CATEGORY_OTHER'			=> 'Autres',

	'ACP_RESIZE_COMPRESSIBLE'			=> 'Images compressibles',
	'ACP_RESIZE_COMPRESSIBLE_EXPLAIN'	=> 'Images JPEG qui répondent à l\'exigence de taille minimale et peuvent être compressées.',
	'ACP_RESIZE_COMPRESSIBLE_COUNT'		=> 'Nombre d\'images compressibles',
	'ACP_RESIZE_JPEG_FILES'				=> 'fichiers JPEG',
	'ACP_RESIZE_COMPRESSIBLE_SIZE'		=> 'Taille totale actuelle',
	'ACP_RESIZE_ESTIMATED_SAVINGS'		=> 'Économie potentielle estimée',
	'ACP_RESIZE_ESTIMATED_SAVINGS_NOTE'	=> 'basé sur ~30% de compression moyenne',
	'ACP_RESIZE_GO_TO_COMPRESS'			=> 'Aller à la compression',

	// Compress page
	'ACP_RESIZE_CURRENT_SETTINGS'		=> 'Paramètres de compression actuels',
	'ACP_RESIZE_MAX_DIMENSIONS'			=> 'Dimensions maximales',
	'ACP_RESIZE_COMPRESSIBLE_IMAGES'	=> 'Images compressibles',
	'ACP_RESIZE_COMPRESS_EXPLAIN'		=> 'Sélectionnez les images à compresser ou traitez le lot entier. Les images qui ne peuvent pas être davantage compressées seront automatiquement ignorées.',
	'ACP_RESIZE_FILENAME'				=> 'Nom du fichier',
	'ACP_RESIZE_DATE'					=> 'Date d\'envoi',
	'ACP_RESIZE_PAGE'					=> 'Page',
	'ACP_RESIZE_COMPRESS_SELECTED'		=> 'Compresser la sélection',
	'ACP_RESIZE_COMPRESS_BATCH'			=> 'Compresser le lot entier',
	'ACP_RESIZE_NO_COMPRESSIBLE'		=> 'Aucune image compressible trouvée ! Toutes les images sont soit en dessous de la taille minimale, soit déjà optimisées.',
	'ACP_RESIZE_BACK_TO_SCAN'			=> 'Retour au scan',

	// Results
	'ACP_RESIZE_RESULTS'				=> 'Résultats de la compression',
	'ACP_RESIZE_COMPRESSION_COMPLETE'	=> 'Lot de compression terminé !',
	'ACP_RESIZE_PROCESSED'				=> 'Images traitées',
	'ACP_RESIZE_SUCCESS'				=> 'Compressées avec succès',
	'ACP_RESIZE_SKIPPED'				=> 'Ignorées',
	'ACP_RESIZE_SKIPPED_EXPLAIN'		=> 'déjà optimisées ou la compression augmenterait la taille',
	'ACP_RESIZE_FAILED'					=> 'Échecs',
	'ACP_RESIZE_SPACE_SAVED'			=> 'Espace économisé',
	'ACP_RESIZE_DETAILS'				=> 'Détails',
	'ACP_RESIZE_STATUS'					=> 'Statut',
	'ACP_RESIZE_ORIGINAL'				=> 'Original',
	'ACP_RESIZE_NEW'					=> 'Nouveau',
	'ACP_RESIZE_SAVED'					=> 'Économisé',
	'ACP_RESIZE_STATUS_SUCCESS'			=> 'Compressé',
	'ACP_RESIZE_STATUS_SKIPPED'			=> 'Ignoré',
	'ACP_RESIZE_STATUS_FAILED'			=> 'Échec',

	// Misc
	'SECONDS'							=> 'secondes',
	'NEVER'								=> 'Jamais',
	'NO_DATA'							=> 'Aucune donnée disponible',
]);
