<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** 0.2: every box has a look ("plain" card or "union", the tone of the Union poster). */
class Version000200Date20261202120000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		$table = $schema->getTable('kdvno_boxes');
		if ($table->hasColumn('theme')) {
			return null;
		}
		$table->addColumn('theme', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'plain']);
		return $schema;
	}
}
