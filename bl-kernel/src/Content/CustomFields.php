<?php

namespace Bludit\Content;

defined('BLUDIT') or die('Bludit CMS.');

use Bludit\Repository\SiteRepository;
use Bludit\Repository\PagesRepository;

/*
 * Custom fields engine. The field definitions are stored in the site setting
 * "customFields" (the same place the legacy admin uses), the values of each
 * page are stored in the page "custom" column.
 */
class CustomFields
{
	protected $site;
	protected $pages;
	protected $types = array('text', 'textarea', 'select', 'checkbox', 'number', 'date', 'url', 'email', 'color', 'html');

	public function __construct(SiteRepository $site = null, PagesRepository $pages = null)
	{
		$this->site = $site !== null ? $site : new SiteRepository();
		$this->pages = $pages !== null ? $pages : new PagesRepository();
	}

	public function types()
	{
		return $this->types;
	}

	// Returns the field definitions keyed by field name
	public function definitions()
	{
		$raw = $this->site->get('customFields', '{}');
		$definitions = is_array($raw) ? $raw : json_decode((string) $raw, true);
		if (!is_array($definitions)) {
			return array();
		}
		$result = array();
		foreach ($definitions as $name => $definition) {
			if (!is_array($definition)) {
				continue;
			}
			$result[$name] = array(
				'type' => isset($definition['type']) && in_array($definition['type'], $this->types, true) ? $definition['type'] : 'text',
				'label' => isset($definition['label']) ? $definition['label'] : $name,
				'default' => isset($definition['default']) ? $definition['default'] : '',
				'options' => isset($definition['options']) && is_array($definition['options']) ? $definition['options'] : array(),
				'required' => !empty($definition['required'])
			);
		}
		return $result;
	}

	protected function storeDefinitions(array $definitions)
	{
		return $this->site->set('customFields', json_encode($definitions));
	}

	public function exists($name)
	{
		$definitions = $this->definitions();
		return isset($definitions[$name]);
	}

	public function define($name, array $definition = array())
	{
		$name = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $name);
		if ($name === '') {
			return false;
		}
		$definitions = $this->definitions();
		$type = isset($definition['type']) && in_array($definition['type'], $this->types, true) ? $definition['type'] : 'text';
		$definitions[$name] = array(
			'type' => $type,
			'label' => isset($definition['label']) ? $definition['label'] : $name,
			'default' => isset($definition['default']) ? $definition['default'] : '',
			'options' => isset($definition['options']) && is_array($definition['options']) ? array_values($definition['options']) : array(),
			'required' => !empty($definition['required'])
		);
		$this->storeDefinitions($definitions);
		return $name;
	}

	public function remove($name)
	{
		$definitions = $this->definitions();
		if (!isset($definitions[$name])) {
			return false;
		}
		unset($definitions[$name]);
		$this->storeDefinitions($definitions);
		return true;
	}

	protected function clean($value)
	{
		if (is_array($value) || is_object($value)) {
			return $value;
		}
		if (class_exists('Sanitize')) {
			return \Sanitize::html($value);
		}
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}

	// Converts a raw value to the type of the field definition
	public function sanitizeValue(array $definition, $value)
	{
		$type = isset($definition['type']) ? $definition['type'] : 'text';
		switch ($type) {
			case 'checkbox':
				return (bool) $value;
			case 'number':
				if ($value === '' || $value === null) {
					return '';
				}
				return (strpos((string) $value, '.') !== false) ? (float) $value : (int) $value;
			case 'select':
				$options = isset($definition['options']) ? $definition['options'] : array();
				if (!empty($options) && !in_array($value, $options, true)) {
					return isset($definition['default']) ? $definition['default'] : '';
				}
				return $this->clean($value);
			case 'html':
				return (string) $value;
			default:
				return $this->clean($value);
		}
	}

	// Returns a list of validation errors, empty when the value is valid
	public function validate(array $definition, $value)
	{
		$errors = array();
		$type = isset($definition['type']) ? $definition['type'] : 'text';
		if (!empty($definition['required']) && ($value === '' || $value === null || $value === false)) {
			$errors[] = 'Field is required';
			return $errors;
		}
		if ($value === '' || $value === null) {
			return $errors;
		}
		if ($type === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
			$errors[] = 'Invalid email address';
		}
		if ($type === 'url' && filter_var($value, FILTER_VALIDATE_URL) === false) {
			$errors[] = 'Invalid URL';
		}
		if ($type === 'number' && !is_numeric($value)) {
			$errors[] = 'Value must be a number';
		}
		return $errors;
	}

	// Returns the values of a page: field name => value
	public function pageValues($pageKey)
	{
		$page = $this->pages->find($pageKey);
		if ($page === null) {
			return null;
		}
		$custom = isset($page['custom']) && is_array($page['custom']) ? $page['custom'] : array();
		$values = array();
		foreach ($this->definitions() as $name => $definition) {
			if (isset($custom[$name]['value'])) {
				$values[$name] = $custom[$name]['value'];
			} else {
				$values[$name] = $definition['default'];
			}
		}
		return $values;
	}

	// Saves the values of a page, only the defined fields are stored
	public function setPageValues($pageKey, array $values)
	{
		$page = $this->pages->find($pageKey);
		if ($page === null) {
			return false;
		}
		$custom = isset($page['custom']) && is_array($page['custom']) ? $page['custom'] : array();
		foreach ($this->definitions() as $name => $definition) {
			if (!array_key_exists($name, $values)) {
				continue;
			}
			$custom[$name] = array('value' => $this->sanitizeValue($definition, $values[$name]));
		}
		return $this->pages->update($pageKey, array('custom' => $custom));
	}

	// Renders a simple form input for the admin panel
	public function renderInput($name, array $definition, $value = null)
	{
		$type = isset($definition['type']) ? $definition['type'] : 'text';
		$label = isset($definition['label']) ? $definition['label'] : $name;
		if ($value === null) {
			$value = isset($definition['default']) ? $definition['default'] : '';
		}
		$escaped = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
		$fieldName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
		$html = '<label for="custom-' . $fieldName . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label>';
		switch ($type) {
			case 'textarea':
			case 'html':
				$html .= '<textarea id="custom-' . $fieldName . '" name="custom[' . $fieldName . ']">' . $escaped . '</textarea>';
				break;
			case 'checkbox':
				$html .= '<input type="checkbox" id="custom-' . $fieldName . '" name="custom[' . $fieldName . ']" value="1"' . ($value ? ' checked' : '') . '>';
				break;
			case 'select':
				$html .= '<select id="custom-' . $fieldName . '" name="custom[' . $fieldName . ']">';
				foreach ($definition['options'] as $option) {
					$selected = ((string) $option === (string) $value) ? ' selected' : '';
					$html .= '<option value="' . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>' . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '</option>';
				}
				$html .= '</select>';
				break;
			default:
				$html .= '<input type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '" id="custom-' . $fieldName . '" name="custom[' . $fieldName . ']" value="' . $escaped . '">';
		}
		return $html;
	}
}
