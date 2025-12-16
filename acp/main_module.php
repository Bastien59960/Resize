<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\acp;

class main_module
{
	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/**
	 * Main ACP module handler
	 *
	 * @param string $id
	 * @param string $mode
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \bastien59960\resize\controller\admin_controller $controller */
		$controller = $phpbb_container->get('bastien59960.resize.controller.admin');
		$controller->set_page_url($this->u_action);

		// Load language
		$language = $phpbb_container->get('language');
		$language->add_lang('acp/resize', 'bastien59960/resize');

		switch ($mode)
		{
			case 'settings':
				$this->tpl_name = 'acp_resize_settings';
				$this->page_title = $language->lang('ACP_RESIZE_SETTINGS');
				$controller->handle_settings();
				break;

			case 'scan':
				$this->tpl_name = 'acp_resize_scan';
				$this->page_title = $language->lang('ACP_RESIZE_SCAN');
				$controller->handle_scan();
				break;

			case 'compress':
				$this->tpl_name = 'acp_resize_compress';
				$this->page_title = $language->lang('ACP_RESIZE_COMPRESS');
				$controller->handle_compress();
				break;
		}
	}
}
