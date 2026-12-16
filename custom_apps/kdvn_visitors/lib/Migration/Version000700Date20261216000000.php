<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Regular visitors (postman, couriers, cleaners): one row per permanent QR card. */
class Version000700Date20261216000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('kdvnv_regulars')) {
			return null;
		}

		$table = $schema->createTable('kdvnv_regulars');
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('company', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('kind', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->addColumn('building_id', Types::BIGINT, ['notnull' => false]);                // office; null = any reception
		$table->addColumn('token_hash', Types::STRING, ['notnull' => true, 'length' => 64]);   // sha256 of the card token
		$table->addColumn('token_enc', Types::TEXT, ['notnull' => false]);                     // encrypted token, so the card can be printed again
		$table->addColumn('valid_until', Types::BIGINT, ['notnull' => true]);
		$table->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'active']); // active | withdrawn
		$table->addColumn('created_by', Types::STRING, ['notnull' => true, 'length' => 64]);
		$table->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
		$table->addColumn('ended_at', Types::BIGINT, ['notnull' => false]);                    // when it was withdrawn
		$table->addColumn('last_used_at', Types::BIGINT, ['notnull' => false]);

		$table->setPrimaryKey(['id']);
		$table->addUniqueIndex(['token_hash'], 'kdvnv_reg_tok');

		return $schema;
	}
}
