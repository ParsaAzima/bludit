<?php

namespace Bludit\Seo;

defined('BLUDIT') or die('Bludit CMS.');

use Bludit\Repository\SiteRepository;
use Bludit\Repository\PagesRepository;

/*
 * SEO engine: builds meta tags, Open Graph, Twitter cards and JSON-LD for a
 * page, produces the sitemap XML and runs basic content checks on a page.
 */
class SeoEngine
{
	protected $site;
	protected $pages;

	public function __construct(SiteRepository $site = null, PagesRepository $pages = null)
	{
		$this->site = $site !== null ? $site : new SiteRepository();
		$this->pages = $pages !== null ? $pages : new PagesRepository();
	}

	protected function escape($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}

	// Builds the structured SEO data for a page or any URL
	public function build(array $data)
	{
		$title = isset($data['title']) ? (string) $data['title'] : '';
		$description = isset($data['description']) ? (string) $data['description'] : '';
		$url = isset($data['url']) ? (string) $data['url'] : '';
		$siteName = isset($data['siteName']) ? (string) $data['siteName'] : (string) $this->site->get('title', '');
		$image = isset($data['image']) ? (string) $data['image'] : '';

		$robots = array('index', 'follow');
		if (!empty($data['noindex'])) {
			$robots[0] = 'noindex';
		}
		if (!empty($data['nofollow'])) {
			$robots[1] = 'nofollow';
		}
		if (!empty($data['noarchive'])) {
			$robots[] = 'noarchive';
		}

		$openGraph = array(
			'og:title' => $title,
			'og:description' => $description,
			'og:type' => isset($data['type']) ? $data['type'] : 'article',
			'og:url' => $url,
			'og:site_name' => $siteName
		);
		if ($image !== '') {
			$openGraph['og:image'] = $image;
		}

		$twitter = array(
			'twitter:card' => $image !== '' ? 'summary_large_image' : 'summary',
			'twitter:title' => $title,
			'twitter:description' => $description
		);

		$jsonLd = array(
			'@context' => 'https://schema.org',
			'@type' => isset($data['type']) && $data['type'] === 'website' ? 'WebSite' : 'Article',
			'headline' => $title,
			'description' => $description,
			'url' => $url,
			'name' => $siteName
		);
		if ($image !== '') {
			$jsonLd['image'] = $image;
		}
		if (!empty($data['datePublished'])) {
			$jsonLd['datePublished'] = $data['datePublished'];
		}
		if (!empty($data['dateModified'])) {
			$jsonLd['dateModified'] = $data['dateModified'];
		}
		if (!empty($data['author'])) {
			$jsonLd['author'] = array('@type' => 'Person', 'name' => $data['author']);
		}

		return array(
			'title' => $title,
			'description' => $description,
			'canonical' => isset($data['canonical']) ? $data['canonical'] : $url,
			'robots' => implode(',', $robots),
			'openGraph' => $openGraph,
			'twitter' => $twitter,
			'jsonLd' => $jsonLd
		);
	}

	// Returns the HTML tags for the built data
	public function render(array $data)
	{
		$seo = $this->build($data);
		$html = '';
		if ($seo['title'] !== '') {
			$html .= '<title>' . $this->escape($seo['title']) . '</title>' . PHP_EOL;
		}
		if ($seo['description'] !== '') {
			$html .= '<meta name="description" content="' . $this->escape($seo['description']) . '">' . PHP_EOL;
		}
		$html .= '<meta name="robots" content="' . $this->escape($seo['robots']) . '">' . PHP_EOL;
		if ($seo['canonical'] !== '') {
			$html .= '<link rel="canonical" href="' . $this->escape($seo['canonical']) . '">' . PHP_EOL;
		}
		foreach ($seo['openGraph'] as $property => $content) {
			if ($content === '') {
				continue;
			}
			$html .= '<meta property="' . $this->escape($property) . '" content="' . $this->escape($content) . '">' . PHP_EOL;
		}
		foreach ($seo['twitter'] as $name => $content) {
			if ($content === '') {
				continue;
			}
			$html .= '<meta name="' . $this->escape($name) . '" content="' . $this->escape($content) . '">' . PHP_EOL;
		}
		$html .= '<script type="application/ld+json">' . json_encode($seo['jsonLd'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . PHP_EOL;
		return $html;
	}

	// Builds the SEO data of a page stored in the database
	public function buildForPage($pageKey, $baseUrl = '')
	{
		$page = $this->pages->find($pageKey);
		if ($page === null) {
			return null;
		}
		$content = $this->pages->getContent($pageKey);
		$url = rtrim($baseUrl !== '' ? $baseUrl : (string) $this->site->get('url', ''), '/') . '/' . ltrim($pageKey, '/');
		$image = '';
		if (!empty($page['coverImage'])) {
			$image = $page['coverImage'];
		} elseif (preg_match('/<img[^>]+src=["\']([^"\']+)/i', (string) $content, $match)) {
			$image = $match[1];
		}
		return array(
			'title' => isset($page['title']) ? $page['title'] : '',
			'description' => isset($page['description']) ? $page['description'] : '',
			'url' => $url,
			'image' => $image,
			'type' => 'article',
			'noindex' => !empty($page['noindex']),
			'nofollow' => !empty($page['nofollow']),
			'noarchive' => !empty($page['noarchive']),
			'datePublished' => isset($page['date']) ? $page['date'] : '',
			'dateModified' => isset($page['dateModified']) ? $page['dateModified'] : '',
			'author' => isset($page['username']) ? $page['username'] : ''
		);
	}

	// Analyzes a page and returns a score from 0 to 100 with the checks
	public function analyzePage($pageKey)
	{
		$page = $this->pages->find($pageKey);
		if ($page === null) {
			return null;
		}
		$content = (string) $this->pages->getContent($pageKey);
		$title = isset($page['title']) ? (string) $page['title'] : '';
		$description = isset($page['description']) ? (string) $page['description'] : '';
		$titleLength = mb_strlen($title, 'UTF-8');
		$descriptionLength = mb_strlen($description, 'UTF-8');
		$wordCount = str_word_count(strip_tags($content));
		if ($wordCount === 0) {
			$wordCount = count(preg_split('/\s+/u', trim(strip_tags($content)), -1, PREG_SPLIT_NO_EMPTY));
		}
		$hasImage = !empty($page['coverImage']) || preg_match('/<img[^>]+src=/i', $content) === 1;

		$checks = array(
			array('name' => 'title-length', 'passed' => $titleLength >= 30 && $titleLength <= 60, 'message' => 'Title length is ' . $titleLength . ' (recommended 30-60)'),
			array('name' => 'description-length', 'passed' => $descriptionLength >= 120 && $descriptionLength <= 160, 'message' => 'Description length is ' . $descriptionLength . ' (recommended 120-160)'),
			array('name' => 'description-present', 'passed' => $descriptionLength > 0, 'message' => 'Meta description is ' . ($descriptionLength > 0 ? 'present' : 'missing')),
			array('name' => 'content-length', 'passed' => $wordCount >= 100, 'message' => 'Content has ' . $wordCount . ' words (recommended 100+)'),
			array('name' => 'has-image', 'passed' => $hasImage, 'message' => $hasImage ? 'Page has an image' : 'Page has no image'),
			array('name' => 'indexable', 'passed' => empty($page['noindex']), 'message' => empty($page['noindex']) ? 'Page is indexable' : 'Page is set to noindex')
		);
		$passed = 0;
		foreach ($checks as $check) {
			if ($check['passed']) {
				$passed++;
			}
		}
		$score = (int) round(($passed / count($checks)) * 100);
		return array('pageKey' => $pageKey, 'score' => $score, 'checks' => $checks);
	}

	// Builds a sitemap.xml string from the published pages
	public function sitemap($baseUrl = '')
	{
		$baseUrl = rtrim($baseUrl !== '' ? $baseUrl : (string) $this->site->get('url', ''), '/');
		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
		foreach ($this->pages->all() as $pageKey => $page) {
			$status = isset($page['type']) ? $page['type'] : '';
			if (!in_array($status, array('published', 'static', 'sticky'), true)) {
				continue;
			}
			$loc = $baseUrl . '/' . ltrim($pageKey, '/');
			$lastmod = !empty($page['dateModified']) ? $page['dateModified'] : (isset($page['date']) ? $page['date'] : '');
			$xml .= '  <url>' . PHP_EOL;
			$xml .= '    <loc>' . $this->escape($loc) . '</loc>' . PHP_EOL;
			if (!empty($lastmod)) {
				$xml .= '    <lastmod>' . $this->escape(date('Y-m-d', strtotime($lastmod))) . '</lastmod>' . PHP_EOL;
			}
			$xml .= '  </url>' . PHP_EOL;
		}
		$xml .= '</urlset>' . PHP_EOL;
		return $xml;
	}
}
