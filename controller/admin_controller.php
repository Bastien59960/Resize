<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\controller;

use bastien59960\resize\service\file_scanner;
use bastien59960\resize\service\image_compressor;

class admin_controller
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\request\request */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log */
	protected $log;

	/** @var \phpbb\user */
	protected $user;

	/** @var file_scanner */
	protected $file_scanner;

	/** @var image_compressor */
	protected $image_compressor;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var string */
	protected $u_action;

	/**
	 * Constructor
	 */
	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		\phpbb\config\config $config,
		\phpbb\request\request $request,
		\phpbb\template\template $template,
		\phpbb\language\language $language,
		\phpbb\log\log $log,
		\phpbb\user $user,
		file_scanner $file_scanner,
		image_compressor $image_compressor,
		string $root_path,
		string $php_ext
	)
	{
		$this->db = $db;
		$this->config = $config;
		$this->request = $request;
		$this->template = $template;
		$this->language = $language;
		$this->log = $log;
		$this->user = $user;
		$this->file_scanner = $file_scanner;
		$this->image_compressor = $image_compressor;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Set page URL
	 *
	 * @param string $u_action
	 */
	public function set_page_url(string $u_action): void
	{
		$this->u_action = $u_action;
	}

	/**
	 * Handle settings page
	 */
	public function handle_settings(): void
	{
		add_form_key('bastien59960_resize_settings');

		$submit = $this->request->is_set_post('submit');

		if ($submit)
		{
			if (!check_form_key('bastien59960_resize_settings'))
			{
				trigger_error('FORM_INVALID', E_USER_WARNING);
			}

			// Get form values
			$jpeg_quality = $this->request->variable('resize_jpeg_quality', 85);
			$min_filesize = $this->request->variable('resize_min_filesize', 100) * 1024; // KB to bytes
			$max_width = $this->request->variable('resize_max_width', 1920);
			$max_height = $this->request->variable('resize_max_height', 1080);
			$batch_size = $this->request->variable('resize_batch_size', 50);
			$batch_timeout = $this->request->variable('resize_batch_timeout', 25);

			// Validate
			$jpeg_quality = max(1, min(100, $jpeg_quality));
			$min_filesize = max(0, $min_filesize);
			$max_width = max(0, $max_width);
			$max_height = max(0, $max_height);
			$batch_size = max(1, min(200, $batch_size));
			$batch_timeout = max(5, min(300, $batch_timeout));

			// Save settings
			$this->config->set('resize_jpeg_quality', $jpeg_quality);
			$this->config->set('resize_min_filesize', $min_filesize);
			$this->config->set('resize_max_width', $max_width);
			$this->config->set('resize_max_height', $max_height);
			$this->config->set('resize_batch_size', $batch_size);
			$this->config->set('resize_batch_timeout', $batch_timeout);

			// Log action
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_RESIZE_SETTINGS_UPDATED', time());

			trigger_error($this->language->lang('ACP_RESIZE_SETTINGS_SAVED') . adm_back_link($this->u_action));
		}

		// Get current stats
		$stats = $this->image_compressor->get_stats();

		// Assign template variables
		$this->template->assign_vars([
			'U_ACTION' => $this->u_action,

			'RESIZE_JPEG_QUALITY' => $this->config['resize_jpeg_quality'],
			'RESIZE_MIN_FILESIZE' => (int) $this->config['resize_min_filesize'] / 1024, // bytes to KB
			'RESIZE_MAX_WIDTH' => $this->config['resize_max_width'],
			'RESIZE_MAX_HEIGHT' => $this->config['resize_max_height'],
			'RESIZE_BATCH_SIZE' => $this->config['resize_batch_size'],
			'RESIZE_BATCH_TIMEOUT' => $this->config['resize_batch_timeout'],

			'RESIZE_TOTAL_SAVED' => file_scanner::format_bytes($stats['total_saved']),
			'RESIZE_FILES_PROCESSED' => $stats['files_processed'],
			'RESIZE_LAST_SCAN' => $stats['last_scan'] > 0 ? $this->user->format_date($stats['last_scan']) : $this->language->lang('NEVER'),
		]);
	}

	/**
	 * Handle scan page
	 */
	public function handle_scan(): void
	{
		$action = $this->request->variable('action', '');

		// Get directory stats (quick method from DB)
		$stats = $this->file_scanner->get_directory_stats_quick();

		if (isset($stats['error']))
		{
			trigger_error($stats['error'] . adm_back_link($this->u_action), E_USER_WARNING);
		}

		// Get compressible images count
		$compressible_count = $this->file_scanner->count_compressible_images();
		$savings_estimate = $this->file_scanner->estimate_savings();

		// Prepare category data for template
		foreach ($stats['by_category'] as $category => $data)
		{
			$this->template->assign_block_vars('categories', [
				'NAME' => $this->language->lang('ACP_RESIZE_CATEGORY_' . strtoupper($category)),
				'COUNT' => $data['count'],
				'SIZE' => file_scanner::format_bytes($data['size']),
				'SIZE_RAW' => $data['size'],
				'PERCENT' => $stats['total_size'] > 0 ? round(($data['size'] / $stats['total_size']) * 100, 1) : 0,
			]);
		}

		// Prepare mimetype data for template
		$mime_count = 0;
		foreach ($stats['by_mimetype'] as $mimetype => $data)
		{
			if ($mime_count >= 20)
			{
				break; // Limit to top 20
			}
			$this->template->assign_block_vars('mimetypes', [
				'NAME' => $mimetype,
				'COUNT' => $data['count'],
				'SIZE' => file_scanner::format_bytes($data['size']),
				'SIZE_RAW' => $data['size'],
			]);
			$mime_count++;
		}

		$this->template->assign_vars([
			'U_ACTION' => $this->u_action,
			'U_COMPRESS' => str_replace('mode=scan', 'mode=compress', $this->u_action),

			'FILES_PATH' => $stats['path'],
			'TOTAL_FILES' => number_format($stats['total_files']),
			'TOTAL_SIZE' => file_scanner::format_bytes($stats['total_size']),
			'TOTAL_SIZE_RAW' => $stats['total_size'],

			'COMPRESSIBLE_COUNT' => number_format($compressible_count),
			'COMPRESSIBLE_SIZE' => file_scanner::format_bytes($savings_estimate['current_size']),
			'ESTIMATED_SAVINGS' => file_scanner::format_bytes($savings_estimate['estimated_savings']),
			'ESTIMATED_NEW_SIZE' => file_scanner::format_bytes($savings_estimate['estimated_new_size']),

			'MIN_FILESIZE' => file_scanner::format_bytes((int) $this->config['resize_min_filesize']),
		]);
	}

	/**
	 * Handle compress page
	 */
	public function handle_compress(): void
	{
		add_form_key('bastien59960_resize_compress');

		$action = $this->request->variable('action', '');
		$offset = $this->request->variable('offset', 0);

		// Get compressible images
		$batch_size = (int) $this->config['resize_batch_size'];
		$batch_timeout = (int) $this->config['resize_batch_timeout'];

		$compressible_count = $this->file_scanner->count_compressible_images();
		$images = $this->file_scanner->get_compressible_images(0, $batch_size, $offset);

		if ($action === 'compress' && $this->request->is_set_post('submit'))
		{
			if (!check_form_key('bastien59960_resize_compress'))
			{
				trigger_error('FORM_INVALID', E_USER_WARNING);
			}

			// Get selected images or process all in batch
			$selected = $this->request->variable('selected', [0]);

			if (empty($selected))
			{
				// Process current batch
				$to_process = $images;
			}
			else
			{
				// Filter to selected only
				$to_process = array_filter($images, function ($img) use ($selected) {
					return in_array($img['attach_id'], $selected);
				});
			}

			// Compress images
			$results = $this->image_compressor->compress_batch($to_process, $batch_timeout);

			// Log action
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_RESIZE_COMPRESS_BATCH', time(), [
				'processed' => $results['processed'],
				'saved' => file_scanner::format_bytes($results['total_saved']),
			]);

			// Show results
			$this->template->assign_vars([
				'S_SHOW_RESULTS' => true,
				'RESULTS_PROCESSED' => $results['processed'],
				'RESULTS_SUCCESS' => $results['success'],
				'RESULTS_SKIPPED' => $results['skipped'],
				'RESULTS_FAILED' => $results['failed'],
				'RESULTS_SAVED' => file_scanner::format_bytes($results['total_saved']),
				'RESULTS_COMPLETED' => $results['completed'],
			]);

			// Show details
			foreach ($results['details'] as $detail)
			{
				$this->template->assign_block_vars('results', [
					'FILENAME' => $detail['filename'],
					'SUCCESS' => $detail['success'],
					'SKIPPED' => !empty($detail['skipped']),
					'ERROR' => $detail['error'] ?? '',
					'ORIGINAL_SIZE' => isset($detail['original_size']) ? file_scanner::format_bytes($detail['original_size']) : '',
					'NEW_SIZE' => isset($detail['new_size']) ? file_scanner::format_bytes($detail['new_size']) : '',
					'SAVED' => isset($detail['saved']) ? file_scanner::format_bytes($detail['saved']) : '',
				]);
			}

			// Recalculate remaining
			$compressible_count = $this->file_scanner->count_compressible_images();
			$images = $this->file_scanner->get_compressible_images(0, $batch_size, 0);
		}

		// Display images list
		foreach ($images as $image)
		{
			$this->template->assign_block_vars('images', [
				'ATTACH_ID' => $image['attach_id'],
				'FILENAME' => $image['real_filename'],
				'PHYSICAL' => $image['physical_filename'],
				'FILESIZE' => file_scanner::format_bytes($image['filesize']),
				'FILESIZE_RAW' => $image['filesize'],
				'FILETIME' => $this->user->format_date($image['filetime']),
			]);
		}

		// Pagination
		$total_pages = ceil($compressible_count / $batch_size);
		$current_page = floor($offset / $batch_size) + 1;

		$this->template->assign_vars([
			'U_ACTION' => $this->u_action . '&amp;action=compress',
			'U_SCAN' => str_replace('mode=compress', 'mode=scan', $this->u_action),

			'COMPRESSIBLE_COUNT' => number_format($compressible_count),
			'BATCH_SIZE' => $batch_size,
			'CURRENT_OFFSET' => $offset,
			'TOTAL_PAGES' => $total_pages,
			'CURRENT_PAGE' => $current_page,
			'HAS_IMAGES' => count($images) > 0,

			'JPEG_QUALITY' => $this->config['resize_jpeg_quality'],
			'MAX_WIDTH' => $this->config['resize_max_width'],
			'MAX_HEIGHT' => $this->config['resize_max_height'],
			'MIN_FILESIZE' => file_scanner::format_bytes((int) $this->config['resize_min_filesize']),

			// Pagination URLs
			'U_PREV_PAGE' => $offset > 0 ? $this->u_action . '&amp;offset=' . max(0, $offset - $batch_size) : '',
			'U_NEXT_PAGE' => ($offset + $batch_size) < $compressible_count ? $this->u_action . '&amp;offset=' . ($offset + $batch_size) : '',
		]);
	}
}
