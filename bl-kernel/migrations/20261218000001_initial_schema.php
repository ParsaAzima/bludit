<?php

/*
 * Baseline migration for the database edition. The base tables are created
 * by Database::createSchema(), this migration records the baseline and adds
 * the indexes used by the content queries.
 */
return array(
	'up' => function (PDO $pdo, $migrator) {
		$indexes = array(
			'idx_pages_type' => 'CREATE INDEX idx_pages_type ON pages (type)',
			'idx_pages_category' => 'CREATE INDEX idx_pages_category ON pages (category)',
			'idx_users_role' => 'CREATE INDEX idx_users_role ON users (role)'
		);
		foreach ($indexes as $sql) {
			try {
				$pdo->exec($sql);
			} catch (Throwable $e) {
				// The index already exists on databases created before this migration
			}
		}
	},
	'down' => function (PDO $pdo, $migrator) {
		$indexes = array('idx_pages_type', 'idx_pages_category', 'idx_users_role');
		foreach ($indexes as $index) {
			try {
				$pdo->exec('DROP INDEX ' . $index);
			} catch (Throwable $e) {
				// Index does not exist
			}
		}
	}
);
