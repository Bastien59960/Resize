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
	'ACP_RESIZE_TITLE'				=> 'Image Resize & Compress',
	'ACP_RESIZE_SETTINGS'			=> 'Settings',
	'ACP_RESIZE_SCAN'				=> 'Scan Files',
	'ACP_RESIZE_COMPRESS'			=> 'Compress Images',

	// Settings page
	'ACP_RESIZE_SETTINGS_SAVED'		=> 'Settings have been saved successfully.',
	'ACP_RESIZE_STATS'				=> 'Statistics',
	'ACP_RESIZE_TOTAL_SAVED'		=> 'Total space saved',
	'ACP_RESIZE_FILES_PROCESSED'	=> 'Files processed',
	'ACP_RESIZE_LAST_SCAN'			=> 'Last compression',

	'ACP_RESIZE_COMPRESSION_SETTINGS'	=> 'Compression Settings',
	'ACP_RESIZE_JPEG_QUALITY'			=> 'JPEG Quality',
	'ACP_RESIZE_JPEG_QUALITY_EXPLAIN'	=> 'Quality level for JPEG compression (1-100). Higher values mean better quality but larger files. Recommended: 80-90.',
	'ACP_RESIZE_MIN_FILESIZE'			=> 'Minimum file size',
	'ACP_RESIZE_MIN_FILESIZE_EXPLAIN'	=> 'Only compress files larger than this size. Smaller files often don\'t benefit from compression.',
	'ACP_RESIZE_MAX_WIDTH'				=> 'Maximum width',
	'ACP_RESIZE_MAX_WIDTH_EXPLAIN'		=> 'Images wider than this will be resized. Set to 0 to disable width limit.',
	'ACP_RESIZE_MAX_HEIGHT'				=> 'Maximum height',
	'ACP_RESIZE_MAX_HEIGHT_EXPLAIN'		=> 'Images taller than this will be resized. Set to 0 to disable height limit.',

	'ACP_RESIZE_BATCH_SETTINGS'			=> 'Batch Processing Settings',
	'ACP_RESIZE_BATCH_SIZE'				=> 'Batch size',
	'ACP_RESIZE_BATCH_SIZE_EXPLAIN'		=> 'Number of images to process per batch. Lower values are safer but slower.',
	'ACP_RESIZE_BATCH_TIMEOUT'			=> 'Batch timeout',
	'ACP_RESIZE_BATCH_TIMEOUT_EXPLAIN'	=> 'Maximum time for processing a batch before pausing. Should be lower than PHP max_execution_time.',

	// Scan page
	'ACP_RESIZE_SCAN_EXPLAIN'			=> 'Analyze the files directory to see statistics and identify compressible images.',
	'ACP_RESIZE_OVERVIEW'				=> 'Overview',
	'ACP_RESIZE_FILES_PATH'				=> 'Files directory',
	'ACP_RESIZE_TOTAL_FILES'			=> 'Total attachments',
	'ACP_RESIZE_TOTAL_SIZE'				=> 'Total size',

	'ACP_RESIZE_BY_CATEGORY'			=> 'Files by Category',
	'ACP_RESIZE_BY_MIMETYPE'			=> 'Files by MIME Type (Top 20)',
	'ACP_RESIZE_CATEGORY'				=> 'Category',
	'ACP_RESIZE_MIMETYPE'				=> 'MIME Type',
	'ACP_RESIZE_COUNT'					=> 'Count',
	'ACP_RESIZE_SIZE'					=> 'Size',
	'ACP_RESIZE_PERCENT'				=> 'Percentage',

	'ACP_RESIZE_CATEGORY_IMAGE'			=> 'Images',
	'ACP_RESIZE_CATEGORY_DOCUMENT'		=> 'Documents',
	'ACP_RESIZE_CATEGORY_ARCHIVE'		=> 'Archives',
	'ACP_RESIZE_CATEGORY_VIDEO'			=> 'Videos',
	'ACP_RESIZE_CATEGORY_AUDIO'			=> 'Audio',
	'ACP_RESIZE_CATEGORY_OTHER'			=> 'Other',

	'ACP_RESIZE_COMPRESSIBLE'			=> 'Compressible Images',
	'ACP_RESIZE_COMPRESSIBLE_EXPLAIN'	=> 'JPEG images that meet the minimum file size requirement and can be compressed.',
	'ACP_RESIZE_COMPRESSIBLE_COUNT'		=> 'Number of compressible images',
	'ACP_RESIZE_JPEG_FILES'				=> 'JPEG files',
	'ACP_RESIZE_COMPRESSIBLE_SIZE'		=> 'Current total size',
	'ACP_RESIZE_ESTIMATED_SAVINGS'		=> 'Estimated potential savings',
	'ACP_RESIZE_ESTIMATED_SAVINGS_NOTE'	=> 'based on ~30% average compression',
	'ACP_RESIZE_GO_TO_COMPRESS'			=> 'Go to Compression',

	// Compress page
	'ACP_RESIZE_CURRENT_SETTINGS'		=> 'Current Compression Settings',
	'ACP_RESIZE_MAX_DIMENSIONS'			=> 'Maximum dimensions',
	'ACP_RESIZE_COMPRESSIBLE_IMAGES'	=> 'Compressible Images',
	'ACP_RESIZE_COMPRESS_EXPLAIN'		=> 'Select images to compress or process the entire batch. Images that cannot be further compressed will be skipped automatically.',
	'ACP_RESIZE_FILENAME'				=> 'Filename',
	'ACP_RESIZE_DATE'					=> 'Upload Date',
	'ACP_RESIZE_PAGE'					=> 'Page',
	'ACP_RESIZE_COMPRESS_SELECTED'		=> 'Compress Selected',
	'ACP_RESIZE_COMPRESS_BATCH'			=> 'Compress Entire Batch',
	'ACP_RESIZE_NO_COMPRESSIBLE'		=> 'No compressible images found! All images are either below the minimum file size or have already been optimized.',
	'ACP_RESIZE_BACK_TO_SCAN'			=> 'Back to Scan',

	// Results
	'ACP_RESIZE_RESULTS'				=> 'Compression Results',
	'ACP_RESIZE_COMPRESSION_COMPLETE'	=> 'Compression batch completed!',
	'ACP_RESIZE_PROCESSED'				=> 'Images processed',
	'ACP_RESIZE_SUCCESS'				=> 'Successfully compressed',
	'ACP_RESIZE_SKIPPED'				=> 'Skipped',
	'ACP_RESIZE_SKIPPED_EXPLAIN'		=> 'already optimized or compression would increase size',
	'ACP_RESIZE_FAILED'					=> 'Failed',
	'ACP_RESIZE_SPACE_SAVED'			=> 'Space saved',
	'ACP_RESIZE_DETAILS'				=> 'Details',
	'ACP_RESIZE_STATUS'					=> 'Status',
	'ACP_RESIZE_ORIGINAL'				=> 'Original',
	'ACP_RESIZE_NEW'					=> 'New',
	'ACP_RESIZE_SAVED'					=> 'Saved',
	'ACP_RESIZE_STATUS_SUCCESS'			=> 'Compressed',
	'ACP_RESIZE_STATUS_SKIPPED'			=> 'Skipped',
	'ACP_RESIZE_STATUS_FAILED'			=> 'Failed',

	// Misc
	'SECONDS'							=> 'seconds',
	'NEVER'								=> 'Never',
	'NO_DATA'							=> 'No data available',
]);
