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
	// Module titles (ACP menu)
	'ACP_RESIZE_TITLE'				=> 'Image Compression',
	'ACP_RESIZE_SETTINGS'			=> 'Settings',
	'ACP_RESIZE_SCAN'				=> 'Scan Files',
	'ACP_RESIZE_COMPRESS'			=> 'Compress',

	// Admin logs
	'LOG_RESIZE_SETTINGS_UPDATED'	=> '<strong>Image compression settings updated</strong>',
	'LOG_RESIZE_COMPRESS_BATCH'		=> '<strong>Image compression batch executed</strong><br />» Processed: %1$d, Saved: %2$s',
]);
