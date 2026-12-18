<?php

return array(
	'up' => function (PDO $pdo, $migrator) {
		$pdo->exec('CREATE TABLE IF NOT EXISTS jobs (
			id VARCHAR(32) PRIMARY KEY,
			queue VARCHAR(64) NOT NULL,
			job VARCHAR(255) NOT NULL,
			payload LONGTEXT,
			attempts INTEGER NOT NULL DEFAULT 0,
			max_attempts INTEGER NOT NULL DEFAULT 3,
			available_at INTEGER NOT NULL,
			reserved_at INTEGER,
			created_at INTEGER NOT NULL,
			failed_at INTEGER,
			last_error TEXT
		)');
	},
	'down' => function (PDO $pdo, $migrator) {
		$pdo->exec('DROP TABLE IF EXISTS jobs');
	}
);
