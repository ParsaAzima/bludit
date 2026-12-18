<?php

return array(
	'up' => function (PDO $pdo, $migrator) {
		$pdo->exec('CREATE TABLE IF NOT EXISTS cache (cache_key VARCHAR(255) PRIMARY KEY, value LONGTEXT, expires_at INTEGER)');
	},
	'down' => function (PDO $pdo, $migrator) {
		$pdo->exec('DROP TABLE IF EXISTS cache');
	}
);
