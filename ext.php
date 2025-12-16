<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize;

class ext extends \phpbb\extension\base
{
	/**
	 * Check if extension can be enabled
	 *
	 * @return bool|array True if enableable, array of errors otherwise
	 */
	public function is_enableable()
	{
		$config = $this->container->get('config');
		$phpbb_version = $config['version'];

		// Require phpBB 3.3.0 minimum
		if (phpbb_version_compare($phpbb_version, '3.3.0', '<'))
		{
			return [
				'phpBB version 3.3.0 or higher is required for this extension.',
			];
		}

		// Require GD extension for image processing
		if (!extension_loaded('gd'))
		{
			return [
				'The GD PHP extension is required for image compression.',
			];
		}

		// Check for JPEG support in GD
		$gd_info = gd_info();
		if (empty($gd_info['JPEG Support']))
		{
			return [
				'GD must have JPEG support enabled for this extension.',
			];
		}

		return true;
	}

	/**
	 * Get extension version
	 *
	 * @return string
	 */
	public function get_version()
	{
		return '1.0.0';
	}
}
