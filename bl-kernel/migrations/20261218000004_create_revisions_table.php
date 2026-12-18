<?php

return array(
	'up' => function (PDO $pdo, $migrator) {
		$pdo->exec('CREATE TABLE IF NOT EXISTS revisions (
			id VARCHAR(32) PRIMARY KEY,
			page_key VARCHAR(255) NOT NULL,
			title TEXT,
			content LONGTEXT,
			fields LONGTEXT,
			username VARCHAR(191),
			created_at INTEGER NOT NULL
		)');
		try {
			$pdo->exec('CREATE INDEX idx_revisions_page_key ON revisions (page_key)');
		} catch (Throwable $e) {
			// Index already exists
		}
	},
	'down' => function (PDO $pdo, $migrator) {
		$pdo->exec('DROP TABLE IF EXISTS revisions');
	}
);
