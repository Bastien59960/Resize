<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\service;

class file_scanner
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $attachments_table;

	/** @var float */
	protected $start_time;

	/** @var int */
	protected $timeout;

	/** @var array MIME types mapping */
	protected $mime_categories = [
		'image' => [
			'image/jpeg' => 'jpeg',
			'image/jpg' => 'jpeg',
			'image/png' => 'png',
			'image/gif' => 'gif',
			'image/webp' => 'webp',
			'image/bmp' => 'bmp',
			'image/tiff' => 'tiff',
			'image/svg+xml' => 'svg',
		],
		'document' => [
			'application/pdf' => 'pdf',
			'application/msword' => 'doc',
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
			'application/vnd.ms-excel' => 'xls',
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
			'text/plain' => 'txt',
		],
		'archive' => [
			'application/zip' => 'zip',
			'application/x-rar-compressed' => 'rar',
			'application/x-7z-compressed' => '7z',
			'application/gzip' => 'gz',
			'application/x-tar' => 'tar',
		],
		'video' => [
			'video/mp4' => 'mp4',
			'video/webm' => 'webm',
			'video/avi' => 'avi',
			'video/quicktime' => 'mov',
		],
		'audio' => [
			'audio/mpeg' => 'mp3',
			'audio/wav' => 'wav',
			'audio/ogg' => 'ogg',
		],
	];

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param \phpbb\config\config $config
	 * @param string $root_path
	 * @param string $attachments_table
	 */
	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		\phpbb\config\config $config,
		string $root_path,
		string $attachments_table
	)
	{
		$this->db = $db;
		$this->config = $config;
		$this->root_path = $root_path;
		$this->attachments_table = $attachments_table;
	}

	/**
	 * Get the files directory path
	 *
	 * @return string
	 */
	public function get_files_path(): string
	{
		return $this->root_path . 'files/';
	}

	/**
	 * Check if we're approaching timeout
	 *
	 * @return bool
	 */
	protected function is_timeout_approaching(): bool
	{
		if ($this->start_time === null)
		{
			return false;
		}

		$elapsed = microtime(true) - $this->start_time;
		return $elapsed >= $this->timeout;
	}

	/**
	 * Get total size of files directory (quick method using disk_total_space)
	 *
	 * @return array
	 */
	public function get_directory_stats_quick(): array
	{
		$files_path = $this->get_files_path();

		if (!is_dir($files_path))
		{
			return [
				'error' => 'Files directory does not exist',
				'path' => $files_path,
			];
		}

		// Get from database for accurate attachment data
		$sql = 'SELECT COUNT(*) as total_files, SUM(filesize) as total_size
				FROM ' . $this->attachments_table;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		// Get file types breakdown from DB
		$sql = 'SELECT mimetype, COUNT(*) as count, SUM(filesize) as size
				FROM ' . $this->attachments_table . '
				GROUP BY mimetype
				ORDER BY size DESC';
		$result = $this->db->sql_query($sql);

		$by_type = [];
		$by_category = [];
		while ($type_row = $this->db->sql_fetchrow($result))
		{
			$mimetype = $type_row['mimetype'];
			$by_type[$mimetype] = [
				'count' => (int) $type_row['count'],
				'size' => (int) $type_row['size'],
			];

			// Categorize
			$category = $this->get_category_for_mimetype($mimetype);
			if (!isset($by_category[$category]))
			{
				$by_category[$category] = ['count' => 0, 'size' => 0];
			}
			$by_category[$category]['count'] += (int) $type_row['count'];
			$by_category[$category]['size'] += (int) $type_row['size'];
		}
		$this->db->sql_freeresult($result);

		// Sort by size
		uasort($by_category, function ($a, $b) {
			return $b['size'] <=> $a['size'];
		});

		return [
			'total_files' => (int) $row['total_files'],
			'total_size' => (int) $row['total_size'],
			'by_mimetype' => $by_type,
			'by_category' => $by_category,
			'path' => $files_path,
			'source' => 'database',
		];
	}

	/**
	 * Get category for a mimetype
	 *
	 * @param string $mimetype
	 * @return string
	 */
	protected function get_category_for_mimetype(string $mimetype): string
	{
		foreach ($this->mime_categories as $category => $types)
		{
			if (isset($types[$mimetype]))
			{
				return $category;
			}
		}
		return 'other';
	}

	/**
	 * Scan files directory with timeout management
	 * Returns statistics and list of compressible images
	 *
	 * @param int $timeout_seconds
	 * @param int $offset
	 * @param int $batch_size
	 * @return array
	 */
	public function scan_files_directory(int $timeout_seconds = 25, int $offset = 0, int $batch_size = 100): array
	{
		$this->start_time = microtime(true);
		$this->timeout = $timeout_seconds;

		$files_path = $this->get_files_path();

		if (!is_dir($files_path))
		{
			return [
				'error' => 'Files directory does not exist',
				'path' => $files_path,
			];
		}

		$stats = [
			'scanned' => 0,
			'total_size' => 0,
			'by_type' => [],
			'compressible_images' => [],
			'completed' => false,
			'next_offset' => $offset,
		];

		// Use database to get attachment list with pagination
		$min_filesize = (int) $this->config['resize_min_filesize'];

		$sql = 'SELECT attach_id, physical_filename, real_filename, mimetype, filesize, filetime
				FROM ' . $this->attachments_table . '
				ORDER BY attach_id ASC';
		$result = $this->db->sql_query_limit($sql, $batch_size, $offset);

		$processed = 0;
		while ($row = $this->db->sql_fetchrow($result))
		{
			if ($this->is_timeout_approaching())
			{
				$this->db->sql_freeresult($result);
				$stats['next_offset'] = $offset + $processed;
				return $stats;
			}

			$processed++;
			$stats['scanned']++;

			$filepath = $files_path . $row['physical_filename'];
			$mimetype = $row['mimetype'];
			$filesize = (int) $row['filesize'];

			// Update totals
			$stats['total_size'] += $filesize;

			if (!isset($stats['by_type'][$mimetype]))
			{
				$stats['by_type'][$mimetype] = ['count' => 0, 'size' => 0];
			}
			$stats['by_type'][$mimetype]['count']++;
			$stats['by_type'][$mimetype]['size'] += $filesize;

			// Check if it's a compressible JPEG image
			if (($mimetype === 'image/jpeg' || $mimetype === 'image/jpg') && $filesize >= $min_filesize)
			{
				// Verify file exists
				if (file_exists($filepath))
				{
					$stats['compressible_images'][] = [
						'attach_id' => (int) $row['attach_id'],
						'physical_filename' => $row['physical_filename'],
						'real_filename' => $row['real_filename'],
						'filesize' => $filesize,
						'filepath' => $filepath,
					];
				}
			}
		}
		$this->db->sql_freeresult($result);

		// If we processed fewer than batch_size, we're done
		if ($processed < $batch_size)
		{
			$stats['completed'] = true;
		}
		else
		{
			$stats['next_offset'] = $offset + $processed;
		}

		return $stats;
	}

	/**
	 * Get compressible images from database (JPEG files above min size)
	 *
	 * @param int $min_filesize Minimum file size in bytes
	 * @param int $limit
	 * @param int $offset
	 * @return array
	 */
	public function get_compressible_images(int $min_filesize = 0, int $limit = 100, int $offset = 0): array
	{
		if ($min_filesize === 0)
		{
			$min_filesize = (int) $this->config['resize_min_filesize'];
		}

		$files_path = $this->get_files_path();

		$sql = 'SELECT attach_id, physical_filename, real_filename, mimetype, filesize, filetime
				FROM ' . $this->attachments_table . '
				WHERE (mimetype = \'image/jpeg\' OR mimetype = \'image/jpg\')
					AND filesize >= ' . (int) $min_filesize . '
				ORDER BY filesize DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $offset);

		$images = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$filepath = $files_path . $row['physical_filename'];
			if (file_exists($filepath))
			{
				$images[] = [
					'attach_id' => (int) $row['attach_id'],
					'physical_filename' => $row['physical_filename'],
					'real_filename' => $row['real_filename'],
					'filesize' => (int) $row['filesize'],
					'filepath' => $filepath,
					'filetime' => (int) $row['filetime'],
				];
			}
		}
		$this->db->sql_freeresult($result);

		return $images;
	}

	/**
	 * Count total compressible images
	 *
	 * @param int $min_filesize
	 * @return int
	 */
	public function count_compressible_images(int $min_filesize = 0): int
	{
		if ($min_filesize === 0)
		{
			$min_filesize = (int) $this->config['resize_min_filesize'];
		}

		$sql = 'SELECT COUNT(*) as total
				FROM ' . $this->attachments_table . '
				WHERE (mimetype = \'image/jpeg\' OR mimetype = \'image/jpg\')
					AND filesize >= ' . (int) $min_filesize;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return (int) $row['total'];
	}

	/**
	 * Get total potential savings estimation
	 *
	 * @param int $min_filesize
	 * @param float $estimated_reduction Estimated compression ratio (0.0 to 1.0)
	 * @return array
	 */
	public function estimate_savings(int $min_filesize = 0, float $estimated_reduction = 0.3): array
	{
		if ($min_filesize === 0)
		{
			$min_filesize = (int) $this->config['resize_min_filesize'];
		}

		$sql = 'SELECT COUNT(*) as total_count, SUM(filesize) as total_size
				FROM ' . $this->attachments_table . '
				WHERE (mimetype = \'image/jpeg\' OR mimetype = \'image/jpg\')
					AND filesize >= ' . (int) $min_filesize;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$total_size = (int) $row['total_size'];
		$estimated_savings = (int) ($total_size * $estimated_reduction);

		return [
			'count' => (int) $row['total_count'],
			'current_size' => $total_size,
			'estimated_savings' => $estimated_savings,
			'estimated_new_size' => $total_size - $estimated_savings,
		];
	}

	/**
	 * Format bytes to human readable
	 *
	 * @param int $bytes
	 * @param int $precision
	 * @return string
	 */
	public static function format_bytes(int $bytes, int $precision = 2): string
	{
		$units = ['B', 'KB', 'MB', 'GB', 'TB'];

		$bytes = max($bytes, 0);
		$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
		$pow = min($pow, count($units) - 1);

		$bytes /= pow(1024, $pow);

		return round($bytes, $precision) . ' ' . $units[$pow];
	}
}
