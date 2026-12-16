<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Announcements shown in the thin bar. starts_at / ends_at are Unix seconds (ends_at NULL = no end). */
class Version000100Date20261217000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('kdvn_notice_items')) {
			return null;
		}
		$t = $schema->createTable('kdvn_notice_items');
		$t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$t->addColumn('level', Types::STRING, ['notnull' => true, 'length' => 8, 'default' => 'info']); // info | warn | urgent
		$t->addColumn('text_ja', Types::STRING, ['notnull' => false, 'length' => 400]);
		$t->addColumn('text_vi', Types::STRING, ['notnull' => false, 'length' => 400]);
		$t->addColumn('url', Types::STRING, ['notnull' => false, 'length' => 500]);
		$t->addColumn('starts_at', Types::BIGINT, ['notnull' => true]);
		$t->addColumn('ends_at', Types::BIGINT, ['notnull' => false]);
		$t->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
		$t->setPrimaryKey(['id']);
		$t->addIndex(['starts_at', 'ends_at'], 'kdvnnot_active');
		return $schema;
	}
}
