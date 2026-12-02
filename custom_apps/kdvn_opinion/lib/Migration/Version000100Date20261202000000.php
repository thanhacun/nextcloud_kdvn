<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Migration;

use Closure;
use OCA\KdvnOpinion\Service\BoxDefaults;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Creates the boxes and items tables and the two default boxes (switched off).
 * Items of an anonymous opinion have submitter_uid NULL and created_at at midnight (the app writes that, see ItemStore).
 */
class Version000100Date20261202000000 extends SimpleMigrationStep {
	public function __construct(
		private IDBConnection $db,
	) {
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		$changed = false;

		if (!$schema->hasTable('kdvno_boxes')) {
			$t = $schema->createTable('kdvno_boxes');
			$t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$t->addColumn('slug', Types::STRING, ['notnull' => true, 'length' => 40]);
			$t->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 120]);
			$t->addColumn('lang', Types::STRING, ['notnull' => true, 'length' => 8, 'default' => 'vi']);
			$t->addColumn('intro', Types::TEXT, ['notnull' => false]);
			$t->addColumn('consent', Types::TEXT, ['notnull' => false]);
			$t->addColumn('thanks', Types::TEXT, ['notnull' => false]);
			$t->addColumn('anon_allowed', Types::SMALLINT, ['notnull' => true, 'default' => 1]);
			$t->addColumn('anon_text', Types::TEXT, ['notnull' => false]);
			$t->addColumn('pub_text', Types::TEXT, ['notnull' => false]);
			$t->addColumn('pub_tick', Types::STRING, ['notnull' => false, 'length' => 500]);
			$t->addColumn('topics', Types::TEXT, ['notnull' => false]);       // JSON list of topic labels
			$t->addColumn('allow_other', Types::SMALLINT, ['notnull' => true, 'default' => 0]);
			$t->addColumn('reader_group', Types::STRING, ['notnull' => false, 'length' => 64]);
			$t->addColumn('enabled', Types::SMALLINT, ['notnull' => true, 'default' => 0]);
			$t->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
			$t->setPrimaryKey(['id']);
			$t->addUniqueIndex(['slug'], 'kdvno_boxes_slug');
			$changed = true;
		}

		if (!$schema->hasTable('kdvno_items')) {
			$t = $schema->createTable('kdvno_items');
			$t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$t->addColumn('box_id', Types::BIGINT, ['notnull' => true]);
			$t->addColumn('topic', Types::STRING, ['notnull' => false, 'length' => 120]);
			$t->addColumn('topic_other', Types::STRING, ['notnull' => false, 'length' => 255]);
			$t->addColumn('body', Types::TEXT, ['notnull' => true]);
			$t->addColumn('anonymous', Types::SMALLINT, ['notnull' => true, 'default' => 0]);
			$t->addColumn('submitter_uid', Types::STRING, ['notnull' => false, 'length' => 64]); // NULL when anonymous
			$t->addColumn('created_at', Types::BIGINT, ['notnull' => true]);                       // midnight when anonymous
			$t->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'new']);
			$t->addColumn('note', Types::TEXT, ['notnull' => false]);
			$t->addColumn('handled_at', Types::BIGINT, ['notnull' => false]);
			$t->setPrimaryKey(['id']);
			$t->addIndex(['box_id', 'created_at'], 'kdvno_items_box');
			$changed = true;
		}

		return $changed ? $schema : null;
	}

	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->count('*', 'n'))->from('kdvno_boxes');
		$res = $qb->executeQuery();
		$count = (int)$res->fetchOne();
		$res->closeCursor();
		if ($count > 0) {
			return;
		}
		foreach (BoxDefaults::all() as $box) {
			$ins = $this->db->getQueryBuilder();
			$ins->insert('kdvno_boxes')->values([
				'slug' => $ins->createNamedParameter($box['slug']),
				'name' => $ins->createNamedParameter($box['name']),
				'lang' => $ins->createNamedParameter($box['lang']),
				'intro' => $ins->createNamedParameter($box['intro']),
				'consent' => $ins->createNamedParameter($box['consent']),
				'thanks' => $ins->createNamedParameter($box['thanks']),
				'anon_allowed' => $ins->createNamedParameter($box['anonAllowed'] ? 1 : 0, IQueryBuilder::PARAM_INT),
				'anon_text' => $ins->createNamedParameter($box['anonText']),
				'pub_text' => $ins->createNamedParameter($box['pubText']),
				'pub_tick' => $ins->createNamedParameter($box['pubTick'] === '' ? null : $box['pubTick']),
				'topics' => $ins->createNamedParameter(json_encode($box['topics'], JSON_UNESCAPED_UNICODE)),
				'allow_other' => $ins->createNamedParameter($box['allowOther'] ? 1 : 0, IQueryBuilder::PARAM_INT),
				'enabled' => $ins->createNamedParameter(0, IQueryBuilder::PARAM_INT),
				'created_at' => $ins->createNamedParameter(time(), IQueryBuilder::PARAM_INT),
			]);
			$ins->executeStatement();
		}
	}
}
