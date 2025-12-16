<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\migrations;

class release_1_0_0 extends \phpbb\db\migration\migration
{
	/**
	 * @inheritdoc
	 */
	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	/**
	 * Check if already installed
	 *
	 * @return bool
	 */
	public function effectively_installed()
	{
		return $this->config->offsetExists('resize_jpeg_quality');
	}

	/**
	 * @inheritdoc
	 */
	public function update_data()
	{
		return [
			// Configuration defaults
			['config.add', ['resize_jpeg_quality', 85]],
			['config.add', ['resize_min_filesize', 102400]], // 100KB minimum
			['config.add', ['resize_max_width', 1920]],
			['config.add', ['resize_max_height', 1080]],
			['config.add', ['resize_batch_size', 50]],
			['config.add', ['resize_batch_timeout', 25]], // seconds before timeout
			['config.add', ['resize_last_scan', 0]],
			['config.add', ['resize_total_saved', 0]], // Total bytes saved
			['config.add', ['resize_files_processed', 0]],

			// Add ACP module
			['module.add', [
				'acp',
				'ACP_CAT_DOT_MODS',
				'ACP_RESIZE_TITLE',
			]],
			['module.add', [
				'acp',
				'ACP_RESIZE_TITLE',
				[
					'module_basename'	=> '\bastien59960\resize\acp\main_module',
					'modes'				=> ['settings', 'scan', 'compress'],
				],
			]],
		];
	}

	/**
	 * @inheritdoc
	 */
	public function revert_data()
	{
		return [
			['config.remove', ['resize_jpeg_quality']],
			['config.remove', ['resize_min_filesize']],
			['config.remove', ['resize_max_width']],
			['config.remove', ['resize_max_height']],
			['config.remove', ['resize_batch_size']],
			['config.remove', ['resize_batch_timeout']],
			['config.remove', ['resize_last_scan']],
			['config.remove', ['resize_total_saved']],
			['config.remove', ['resize_files_processed']],
			['module.remove', [
				'acp',
				'ACP_RESIZE_TITLE',
				[
					'module_basename'	=> '\bastien59960\resize\acp\main_module',
					'modes'				=> ['settings', 'scan', 'compress'],
				],
			]],
			['module.remove', [
				'acp',
				'ACP_CAT_DOT_MODS',
				'ACP_RESIZE_TITLE',
			]],
		];
	}
}
