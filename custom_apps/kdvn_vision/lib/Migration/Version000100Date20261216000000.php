<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * One row per yearly version of the vision. `content` is JSON (see VersionStore::cleanContent).
 * status: draft | published | archived (at most one published row; publishing archives the previous one).
 * The 2027 draft is seeded lazily by VersionStore::ensureSeeded(): postSchemaChange is skipped on `occ app:enable`.
 */
class Version000100Date20261216000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('kdvn_vision_versions')) {
			return null;
		}
		$t = $schema->createTable('kdvn_vision_versions');
		$t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$t->addColumn('year', Types::INTEGER, ['notnull' => true]);
		$t->addColumn('effective_date', Types::STRING, ['notnull' => true, 'length' => 10]); // YYYY-MM-DD
		$t->addColumn('signer_ja', Types::STRING, ['notnull' => false, 'length' => 200]);
		$t->addColumn('signer_vi', Types::STRING, ['notnull' => false, 'length' => 200]);
		$t->addColumn('content', Types::TEXT, ['notnull' => true]);
		$t->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'draft']);
		$t->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
		$t->addColumn('updated_at', Types::BIGINT, ['notnull' => true]);
		$t->addColumn('published_at', Types::BIGINT, ['notnull' => false]);
		$t->setPrimaryKey(['id']);
		$t->addUniqueIndex(['year'], 'kdvnvis_year');
		return $schema;
	}
}
