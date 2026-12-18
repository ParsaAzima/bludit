<?php

namespace Bludit\Media;

defined('BLUDIT') or die('Bludit CMS.');

use Bludit\Repository\MediaRepository;

/*
 * Media library on top of the uploads directories and the media table.
 * Files stay on disk (served by the web server); metadata is stored in the
 * database through MediaRepository. Keys are "uuid/filename" for page uploads
 * and "filename" for the shared uploads directory.
 */
class MediaLibrary
{
	protected $repository;
	protected $extensions = array('gif', 'png', 'jpg', 'jpeg', 'svg', 'webp', 'avif');

	public function __construct(MediaRepository $repository = null)
	{
		$this->repository = $repository !== null ? $repository : new MediaRepository();
		if (isset($GLOBALS['ALLOWED_IMG_EXTENSION']) && is_array($GLOBALS['ALLOWED_IMG_EXTENSION'])) {
			$this->extensions = $GLOBALS['ALLOWED_IMG_EXTENSION'];
		}
	}

	public function extensions()
	{
		return $this->extensions;
	}

	protected function uploadsRoot()
	{
		return defined('PATH_UPLOADS') ? PATH_UPLOADS : '';
	}

	protected function uploadsPages()
	{
		return defined('PATH_UPLOADS_PAGES') ? PATH_UPLOADS_PAGES : '';
	}

	protected function uploadsThumbnails()
	{
		return defined('PATH_UPLOADS_THUMBNAILS') ? PATH_UPLOADS_THUMBNAILS : '';
	}

	// Returns the scanned files: key => array('key', 'filename', 'path', 'uuid')
	public function scan()
	{
		$items = array();

		$pagesDir = $this->uploadsPages();
		if ($pagesDir !== '' && is_dir($pagesDir)) {
			foreach (scandir($pagesDir) as $entry) {
				if ($entry === '.' || $entry === '..') {
					continue;
				}
				$dir = $pagesDir . $entry;
				if (is_link($dir) || !is_dir($dir)) {
					continue;
				}
				foreach (scandir($dir) as $file) {
					if ($file === '.' || $file === '..') {
						continue;
					}
					$path = $dir . DIRECTORY_SEPARATOR . $file;
					if (!is_file($path)) {
						continue;
					}
					$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
					if (!in_array($ext, $this->extensions, true)) {
						continue;
					}
					$key = $entry . '/' . $file;
					$items[$key] = array('key' => $key, 'filename' => $file, 'path' => $path, 'uuid' => $entry);
				}
			}
		}

		$root = $this->uploadsRoot();
		if ($root !== '' && is_dir($root)) {
			$restricted = defined('IMAGE_RESTRICT') && IMAGE_RESTRICT;
			foreach (scandir($root) as $file) {
				if ($file === '.' || $file === '..') {
					continue;
				}
				$path = $root . $file;
				if (!is_file($path)) {
					continue;
				}
				$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
				if (!in_array($ext, $this->extensions, true)) {
					continue;
				}
				$key = $restricted ? $file : $file;
				if (!isset($items[$key])) {
					$items[$key] = array('key' => $key, 'filename' => $file, 'path' => $path, 'uuid' => '');
				}
			}
		}

		ksort($items);
		return $items;
	}

	// Returns the path of a media key, or null if it is invalid or missing
	public function pathForKey($key)
	{
		$key = str_replace('\\', '/', (string) $key);
		if ($key === '' || strpos($key, '..') !== false) {
			return null;
		}
		if (strpos($key, '/') !== false) {
			$path = $this->uploadsPages() . $key;
			return is_file($path) ? $path : null;
		}
		$root = $this->uploadsRoot();
		return ($root !== '' && is_file($root . $key)) ? $root . $key : null;
	}

	protected function buildMetadata($item, array $stored = array())
	{
		$meta = $stored;
		$meta['alt'] = isset($meta['alt']) ? $meta['alt'] : '';
		$meta['bytes'] = is_file($item['path']) ? (int) filesize($item['path']) : 0;
		if (empty($meta['width']) || empty($meta['height']) || empty($meta['mime'])) {
			$info = @getimagesize($item['path']);
			if ($info !== false) {
				$meta['width'] = isset($meta['width']) && (int) $meta['width'] > 0 ? (int) $meta['width'] : (int) $info[0];
				$meta['height'] = isset($meta['height']) && (int) $meta['height'] > 0 ? (int) $meta['height'] : (int) $info[1];
				if (!empty($info['mime'])) {
					$meta['mime'] = $info['mime'];
				}
			}
		}
		$meta['width'] = isset($meta['width']) ? (int) $meta['width'] : 0;
		$meta['height'] = isset($meta['height']) ? (int) $meta['height'] : 0;
		$meta['mime'] = isset($meta['mime']) ? $meta['mime'] : '';
		return $meta;
	}

	// Lists the files with metadata, optional search and pagination
	public function listFiles($page = 1, $perPage = 20, $search = '')
	{
		$page = max(1, (int) $page);
		$perPage = max(1, (int) $perPage);
		$search = trim((string) $search);
		$stored = $this->repository->all();
		$items = array();
		foreach ($this->scan() as $key => $item) {
			$meta = $this->buildMetadata($item, isset($stored[$key]) && is_array($stored[$key]) ? $stored[$key] : array());
			if ($search !== '') {
				$haystack = $key . ' ' . $meta['alt'];
				if (stripos($haystack, $search) === false) {
					continue;
				}
			}
			$item['alt'] = $meta['alt'];
			$item['width'] = $meta['width'];
			$item['height'] = $meta['height'];
			$item['bytes'] = $meta['bytes'];
			$item['mime'] = $meta['mime'];
			$items[] = $item;
		}
		$total = count($items);
		$slice = array_slice($items, ($page - 1) * $perPage, $perPage);
		return array(
			'files' => $slice,
			'total' => $total,
			'page' => $page,
			'perPage' => $perPage,
			'numberOfPages' => $total === 0 ? 0 : (int) ceil($total / $perPage)
		);
	}

	public function find($key)
	{
		$items = $this->scan();
		if (!isset($items[$key])) {
			return null;
		}
		$item = $items[$key];
		$stored = $this->repository->find($key);
		$meta = $this->buildMetadata($item, is_array($stored) ? $stored : array());
		return array_merge($item, $meta);
	}

	public function metadata($key)
	{
		$data = $this->repository->find($key);
		return is_array($data) ? $data : array();
	}

	public function setMetadata($key, array $metadata)
	{
		$current = $this->metadata($key);
		return $this->repository->set($key, array_merge($current, $metadata));
	}

	public function deleteMetadata($key)
	{
		return $this->repository->delete($key);
	}

	// Scans the filesystem and updates the metadata table
	public function sync()
	{
		$items = $this->scan();
		$stored = $this->repository->all();
		$added = 0;
		$updated = 0;
		$removed = 0;
		foreach ($items as $key => $item) {
			$meta = $this->buildMetadata($item, isset($stored[$key]) && is_array($stored[$key]) ? $stored[$key] : array());
			if (!isset($stored[$key])) {
				$this->repository->set($key, $meta);
				$added++;
			} else {
				$current = $stored[$key];
				ksort($current);
				$compare = $meta;
				ksort($compare);
				if ($current !== $compare) {
					$this->repository->set($key, $meta);
					$updated++;
				}
			}
		}
		foreach (array_keys($stored) as $key) {
			if (!isset($items[$key])) {
				$this->repository->delete($key);
				$removed++;
			}
		}
		return array('added' => $added, 'updated' => $updated, 'removed' => $removed);
	}

	public function stats()
	{
		$totalBytes = 0;
		$byExtension = array();
		$items = $this->scan();
		foreach ($items as $item) {
			$bytes = is_file($item['path']) ? filesize($item['path']) : 0;
			$totalBytes += $bytes;
			$ext = strtolower(pathinfo($item['filename'], PATHINFO_EXTENSION));
			if (!isset($byExtension[$ext])) {
				$byExtension[$ext] = array('count' => 0, 'bytes' => 0);
			}
			$byExtension[$ext]['count']++;
			$byExtension[$ext]['bytes'] += $bytes;
		}
		return array('files' => count($items), 'bytes' => $totalBytes, 'byExtension' => $byExtension);
	}

	// Deletes a media file and its metadata and thumbnail
	public function deleteFile($key)
	{
		$path = $this->pathForKey($key);
		if ($path === null) {
			return false;
		}
		$deleted = @unlink($path);
		if ($deleted) {
			$this->repository->delete($key);
			$filename = basename($path);
			if (strpos($key, '/') !== false) {
				$thumb = $this->uploadsPages() . dirname($key) . DIRECTORY_SEPARATOR . 'thumbnails' . DIRECTORY_SEPARATOR . $filename;
				if (is_file($thumb)) {
					@unlink($thumb);
				}
			} else {
				$thumb = $this->uploadsThumbnails() . $filename;
				if ($this->uploadsThumbnails() !== '' && is_file($thumb)) {
					@unlink($thumb);
				}
			}
		}
		return $deleted;
	}
}
