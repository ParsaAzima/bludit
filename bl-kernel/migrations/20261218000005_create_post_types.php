<?php

return array(
	'up' => function (PDO $pdo, $migrator) {
		$pdo->exec('CREATE TABLE IF NOT EXISTS post_types (
			type_key VARCHAR(64) PRIMARY KEY,
			name TEXT,
			description TEXT,
			template TEXT,
			icon TEXT,
			taxonomies LONGTEXT,
			fields LONGTEXT,
			created_at INTEGER
		)');

		// Add the post_type column to existing pages tables
		try {
			$pdo->exec("ALTER TABLE pages ADD COLUMN post_type VARCHAR(64) DEFAULT 'post'");
		} catch (Throwable $e) {
			// Column already exists
		}

		// Seed the built-in post types
		$now = time();
		$defaults = array(
			'post' => array('Post', 'Default blog post'),
			'page' => array('Page', 'Static page')
		);
		foreach ($defaults as $key => $info) {
			try {
				$stmt = $pdo->prepare('INSERT INTO post_types (type_key, name, description, template, icon, taxonomies, fields, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
				$stmt->execute(array($key, $info[0], $info[1], '', '', '[]', '[]', $now));
			} catch (Throwable $e) {
				// Row already exists
			}
		}
	},
	'down' => function (PDO $pdo, $migrator) {
		$pdo->exec('DROP TABLE IF EXISTS post_types');
	}
);
