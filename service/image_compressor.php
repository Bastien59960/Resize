<?php
/**
 * Image Resize & Compress Extension for phpBB
 *
 * @package bastien59960/resize
 * @license GPL-2.0-only
 */

namespace bastien59960\resize\service;

class image_compressor
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\log\log */
	protected $log;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $attachments_table;

	/** @var float */
	protected $start_time;

	/** @var int */
	protected $timeout;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param \phpbb\config\config $config
	 * @param \phpbb\log\log $log
	 * @param \phpbb\user $user
	 * @param string $root_path
	 * @param string $attachments_table
	 */
	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		\phpbb\config\config $config,
		\phpbb\log\log $log,
		\phpbb\user $user,
		string $root_path,
		string $attachments_table
	)
	{
		$this->db = $db;
		$this->config = $config;
		$this->log = $log;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->attachments_table = $attachments_table;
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
	 * Compress a single JPEG image
	 *
	 * @param string $filepath
	 * @param int $quality
	 * @param int $max_width
	 * @param int $max_height
	 * @return array
	 */
	public function compress_image(string $filepath, int $quality = 85, int $max_width = 0, int $max_height = 0): array
	{
		if (!file_exists($filepath))
		{
			return [
				'success' => false,
				'error' => 'File not found',
				'filepath' => $filepath,
			];
		}

		// Get original file info
		$original_size = filesize($filepath);
		$image_info = @getimagesize($filepath);

		if ($image_info === false)
		{
			return [
				'success' => false,
				'error' => 'Could not read image info',
				'filepath' => $filepath,
			];
		}

		$original_width = $image_info[0];
		$original_height = $image_info[1];
		$mime_type = $image_info['mime'];

		// Only process JPEG
		if ($mime_type !== 'image/jpeg' && $mime_type !== 'image/jpg')
		{
			return [
				'success' => false,
				'error' => 'Not a JPEG image',
				'filepath' => $filepath,
				'mimetype' => $mime_type,
			];
		}

		// Load image
		$image = @imagecreatefromjpeg($filepath);
		if ($image === false)
		{
			return [
				'success' => false,
				'error' => 'Could not load JPEG image',
				'filepath' => $filepath,
			];
		}
		// Calculate new dimensions if resize needed
		$new_width = $original_width;
		$new_height = $original_height;
		$needs_resize = false;

		if ($max_width > 0 && $original_width > $max_width)
		{
			$ratio = $max_width / $original_width;
			$new_width = $max_width;
			$new_height = (int) ($original_height * $ratio);
			$needs_resize = true;
		}

		if ($max_height > 0 && $new_height > $max_height)
		{
			$ratio = $max_height / $new_height;
			$new_height = $max_height;
			$new_width = (int) ($new_width * $ratio);
			$needs_resize = true;
		}

		// Resize if needed
		if ($needs_resize)
		{
			$resized = imagecreatetruecolor($new_width, $new_height);

			// Preserve quality during resize
			imagecopyresampled(
				$resized,
				$image,
				0, 0, 0, 0,
				$new_width, $new_height,
				$original_width, $original_height
			);

			imagedestroy($image);
			$image = $resized;
		}

		// Create backup
		$backup_path = $filepath . '.backup';
		if (!copy($filepath, $backup_path))
		{
			imagedestroy($image);
			return [
				'success' => false,
				'error' => 'Could not create backup',
				'filepath' => $filepath,
			];
		}

		// Save compressed image to a temporary file first.
		// We then re-inject original JPEG metadata segments (EXIF/XMP/IPTC/ICC/COM)
		// so date/time, GPS and camera information are preserved.
		$tmp_path = $filepath . '.tmp_resize';
		$success = imagejpeg($image, $tmp_path, $quality);
		imagedestroy($image);

		if (!$success)
		{
			@unlink($tmp_path);
			// Restore backup
			rename($backup_path, $filepath);
			return [
				'success' => false,
				'error' => 'Could not save compressed image',
				'filepath' => $filepath,
			];
		}

		$metadata_ok = $this->write_jpeg_with_preserved_metadata($backup_path, $tmp_path, $filepath);
		@unlink($tmp_path);
		if (!$metadata_ok)
		{
			rename($backup_path, $filepath);
			return [
				'success' => false,
				'error' => 'Could not preserve JPEG metadata',
				'filepath' => $filepath,
			];
		}

		// Get new size
		clearstatcache(true, $filepath);
		$new_size = filesize($filepath);

		// Check if compression was effective
		if ($new_size >= $original_size)
		{
			// Restore original - compression wasn't helpful
			rename($backup_path, $filepath);
			return [
				'success' => true,
				'skipped' => true,
				'reason' => 'Compression would increase file size',
				'original_size' => $original_size,
				'new_size' => $new_size,
				'saved' => 0,
			];
		}

		// Remove backup
		@unlink($backup_path);

		$saved = $original_size - $new_size;

		return [
			'success' => true,
			'skipped' => false,
			'original_size' => $original_size,
			'new_size' => $new_size,
			'saved' => $saved,
			'original_dimensions' => [$original_width, $original_height],
			'new_dimensions' => [$new_width, $new_height],
			'resized' => $needs_resize,
		];
	}

	/**
	 * Write a compressed JPEG while preserving metadata segments from original JPEG.
	 *
	 * @param string $original_path
	 * @param string $compressed_path
	 * @param string $final_path
	 * @return bool
	 */
	protected function write_jpeg_with_preserved_metadata(string $original_path, string $compressed_path, string $final_path): bool
	{
		$compressed_data = @file_get_contents($compressed_path);
		$original_data = @file_get_contents($original_path);
		if ($compressed_data === false || $original_data === false)
		{
			return false;
		}

		$metadata_segments = $this->extract_jpeg_metadata_segments($original_data);
		if ($metadata_segments === false)
		{
			return false;
		}

		$payload_offset = $this->find_jpeg_payload_offset_after_metadata($compressed_data);
		if ($payload_offset === false)
		{
			return false;
		}

		$rebuilt = substr($compressed_data, 0, 2)
			. implode('', $metadata_segments)
			. substr($compressed_data, $payload_offset);

		if ($rebuilt === false || $rebuilt === '')
		{
			return false;
		}

		return @file_put_contents($final_path, $rebuilt, LOCK_EX) !== false;
	}

	/**
	 * Extract metadata segments (APP0..APP15 and COM) from a JPEG binary.
	 *
	 * @param string $jpeg_data
	 * @return array|false
	 */
	protected function extract_jpeg_metadata_segments(string $jpeg_data)
	{
		$len = strlen($jpeg_data);
		if ($len < 4 || substr($jpeg_data, 0, 2) !== "\xFF\xD8")
		{
			return false;
		}

		$offset = 2;
		$segments = [];
		while ($offset + 4 <= $len)
		{
			$marker_start = $offset;
			if (ord($jpeg_data[$offset]) !== 0xFF)
			{
				return false;
			}

			while ($offset < $len && ord($jpeg_data[$offset]) === 0xFF)
			{
				$offset++;
			}
			if ($offset >= $len)
			{
				return false;
			}

			$marker = ord($jpeg_data[$offset]);
			$offset++;

			// Standalone markers without length
			if (($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01)
			{
				continue;
			}

			if ($marker === 0xD9 || $marker === 0xDA)
			{
				break;
			}

			if ($offset + 2 > $len)
			{
				return false;
			}

			$seg_len = unpack('n', substr($jpeg_data, $offset, 2))[1];
			if ($seg_len < 2 || ($offset + $seg_len) > $len)
			{
				return false;
			}

			if (($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE)
			{
				$segments[] = substr($jpeg_data, $marker_start, 2 + $seg_len);
			}

			$offset += $seg_len;
		}

		return $segments;
	}

	/**
	 * Find start offset in a JPEG binary after SOI and leading metadata segments.
	 * Returns offset of first non-metadata marker (typically DQT/SOF), preserving
	 * the compressed payload generated by GD.
	 *
	 * @param string $jpeg_data
	 * @return int|false
	 */
	protected function find_jpeg_payload_offset_after_metadata(string $jpeg_data)
	{
		$len = strlen($jpeg_data);
		if ($len < 4 || substr($jpeg_data, 0, 2) !== "\xFF\xD8")
		{
			return false;
		}

		$offset = 2;
		while ($offset + 4 <= $len)
		{
			$marker_start = $offset;
			if (ord($jpeg_data[$offset]) !== 0xFF)
			{
				return false;
			}

			while ($offset < $len && ord($jpeg_data[$offset]) === 0xFF)
			{
				$offset++;
			}
			if ($offset >= $len)
			{
				return false;
			}

			$marker = ord($jpeg_data[$offset]);
			$offset++;

			// Standalone markers without length
			if (($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01)
			{
				return $marker_start;
			}

			if ($marker === 0xD9 || $marker === 0xDA)
			{
				return $marker_start;
			}

			if ($offset + 2 > $len)
			{
				return false;
			}

			$seg_len = unpack('n', substr($jpeg_data, $offset, 2))[1];
			if ($seg_len < 2 || ($offset + $seg_len) > $len)
			{
				return false;
			}

			$is_metadata = (($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE);
			if (!$is_metadata)
			{
				return $marker_start;
			}

			$offset += $seg_len;
		}

		return false;
	}

	/**
	 * Compress a batch of images with timeout management
	 *
	 * @param array $images Array of images from file_scanner
	 * @param int $timeout_seconds
	 * @return array
	 */
	public function compress_batch(array $images, int $timeout_seconds = 25): array
	{
		$this->start_time = microtime(true);
		$this->timeout = $timeout_seconds;

		$quality = (int) $this->config['resize_jpeg_quality'];
		$max_width = (int) $this->config['resize_max_width'];
		$max_height = (int) $this->config['resize_max_height'];

		$results = [
			'processed' => 0,
			'success' => 0,
			'skipped' => 0,
			'failed' => 0,
			'total_saved' => 0,
			'completed' => false,
			'details' => [],
		];

		foreach ($images as $image)
		{
			if ($this->is_timeout_approaching())
			{
				return $results;
			}

			$result = $this->compress_image(
				$image['filepath'],
				$quality,
				$max_width,
				$max_height
			);

			$results['processed']++;

			if ($result['success'])
			{
				if (!empty($result['skipped']))
				{
					$results['skipped']++;
				}
				else
				{
					$results['success']++;
					$results['total_saved'] += $result['saved'];

					// Update database with new file size
					$this->update_attachment_size($image['attach_id'], $result['new_size']);
				}
			}
			else
			{
				$results['failed']++;
			}

			$results['details'][] = array_merge($result, [
				'attach_id' => $image['attach_id'],
				'filename' => $image['real_filename'],
			]);
		}

		$results['completed'] = true;

		// Update global stats
		$this->update_global_stats($results['total_saved'], $results['processed']);

		return $results;
	}

	/**
	 * Update attachment size in database
	 *
	 * @param int $attach_id
	 * @param int $new_size
	 */
	protected function update_attachment_size(int $attach_id, int $new_size): void
	{
		$sql = 'UPDATE ' . $this->attachments_table . '
				SET filesize = ' . (int) $new_size . '
				WHERE attach_id = ' . (int) $attach_id;
		$this->db->sql_query($sql);
	}

	/**
	 * Update global statistics
	 *
	 * @param int $bytes_saved
	 * @param int $files_processed
	 */
	protected function update_global_stats(int $bytes_saved, int $files_processed): void
	{
		$this->config->set('resize_total_saved', (int) $this->config['resize_total_saved'] + $bytes_saved);
		$this->config->set('resize_files_processed', (int) $this->config['resize_files_processed'] + $files_processed);
		$this->config->set('resize_last_scan', time());
	}

	/**
	 * Log compression action
	 *
	 * @param string $action
	 * @param array $data
	 */
	public function log_action(string $action, array $data = []): void
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_RESIZE_' . strtoupper($action), time(), [$data]);
	}

	/**
	 * Get compression statistics
	 *
	 * @return array
	 */
	public function get_stats(): array
	{
		return [
			'total_saved' => (int) $this->config['resize_total_saved'],
			'files_processed' => (int) $this->config['resize_files_processed'],
			'last_scan' => (int) $this->config['resize_last_scan'],
			'jpeg_quality' => (int) $this->config['resize_jpeg_quality'],
			'min_filesize' => (int) $this->config['resize_min_filesize'],
			'max_width' => (int) $this->config['resize_max_width'],
			'max_height' => (int) $this->config['resize_max_height'],
		];
	}

	/**
	 * Reset statistics
	 */
	public function reset_stats(): void
	{
		$this->config->set('resize_total_saved', 0);
		$this->config->set('resize_files_processed', 0);
		$this->config->set('resize_last_scan', 0);
	}
}
