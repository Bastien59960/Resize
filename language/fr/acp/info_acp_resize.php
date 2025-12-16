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
	// Module titles (menu ACP)
	'ACP_RESIZE_TITLE'				=> 'Compression d\'images',
	'ACP_RESIZE_SETTINGS'			=> 'Paramètres',
	'ACP_RESIZE_SCAN'				=> 'Scanner les fichiers',
	'ACP_RESIZE_COMPRESS'			=> 'Compresser',

	// Admin logs
	'LOG_RESIZE_SETTINGS_UPDATED'	=> '<strong>Paramètres de compression mis à jour</strong>',
	'LOG_RESIZE_COMPRESS_BATCH'		=> '<strong>Lot de compression d\'images exécuté</strong><br />» Traités : %1$d, Économisé : %2$s',
]);
