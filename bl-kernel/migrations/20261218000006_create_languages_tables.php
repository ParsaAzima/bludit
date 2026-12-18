<?php

return array(
	'up' => function (PDO $pdo, $migrator) {
		$pdo->exec('CREATE TABLE IF NOT EXISTS languages (
			code VARCHAR(16) PRIMARY KEY,
			name TEXT,
			native TEXT,
			locale TEXT,
			direction VARCHAR(3) NOT NULL DEFAULT \'ltr\',
			active INTEGER NOT NULL DEFAULT 1,
			is_default INTEGER NOT NULL DEFAULT 0,
			ord INTEGER NOT NULL DEFAULT 0
		)');
		$pdo->exec('CREATE TABLE IF NOT EXISTS translations (
			language_code VARCHAR(16) NOT NULL,
			string_key VARCHAR(255) NOT NULL,
			value LONGTEXT,
			PRIMARY KEY (language_code, string_key)
		)');
		$pdo->exec('CREATE TABLE IF NOT EXISTS page_translations (
			page_key VARCHAR(255) NOT NULL,
			language_code VARCHAR(16) NOT NULL,
			title TEXT,
			description TEXT,
			content LONGTEXT,
			PRIMARY KEY (page_key, language_code)
		)');
	},
	'down' => function (PDO $pdo, $migrator) {
		$pdo->exec('DROP TABLE IF EXISTS page_translations');
		$pdo->exec('DROP TABLE IF EXISTS translations');
		$pdo->exec('DROP TABLE IF EXISTS languages');
	}
);
