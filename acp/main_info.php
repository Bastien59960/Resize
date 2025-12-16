<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\acp;

class main_info
{
	/**
	 * Define ACP module structure
	 *
	 * @return array
	 */
	public function module()
	{
		return [
			'filename'	=> '\bastien59960\resize\acp\main_module',
			'title'		=> 'ACP_RESIZE_TITLE',
			'modes'		=> [
				'settings'	=> [
					'title'	=> 'ACP_RESIZE_SETTINGS',
					'auth'	=> 'ext_bastien59960/resize && acl_a_board',
					'cat'	=> ['ACP_RESIZE_TITLE'],
				],
				'scan'		=> [
					'title'	=> 'ACP_RESIZE_SCAN',
					'auth'	=> 'ext_bastien59960/resize && acl_a_board',
					'cat'	=> ['ACP_RESIZE_TITLE'],
				],
				'compress'	=> [
					'title'	=> 'ACP_RESIZE_COMPRESS',
					'auth'	=> 'ext_bastien59960/resize && acl_a_board',
					'cat'	=> ['ACP_RESIZE_TITLE'],
				],
			],
		];
	}
}
