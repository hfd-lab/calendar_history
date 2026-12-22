<?php

declare(strict_types=1);

namespace OCA\CalendarHistory\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * calhist_log:  one row per change of a calendar object
 * calhist_snap: last known iCalendar data per calendar object, used to compute the next diff
 */
class Version1000Date20261221000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('calhist_log')) {
			$table = $schema->createTable('calhist_log');
			$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('object_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('calendar_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('calendar_name', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('object_uri', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('uid', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('op', Types::STRING, ['notnull' => true, 'length' => 16]);
			$table->addColumn('actor', Types::STRING, ['notnull' => false, 'length' => 64]);
			$table->addColumn('actor_name', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('summary', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('classification', Types::SMALLINT, ['notnull' => true, 'default' => 0]);
			$table->addColumn('changes', Types::TEXT, ['notnull' => false]);
			$table->addColumn('origin', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'live']);
			$table->addColumn('created_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['object_id', 'created_at'], 'calhist_log_obj');
			$table->addIndex(['created_at'], 'calhist_log_time');
			$table->addIndex(['calendar_id'], 'calhist_log_cal');
		}

		if (!$schema->hasTable('calhist_snap')) {
			$table = $schema->createTable('calhist_snap');
			$table->addColumn('object_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('calendar_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('ics', Types::TEXT, ['notnull' => true]);
			$table->addColumn('updated_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
			$table->setPrimaryKey(['object_id']);
		}

		return $schema;
	}
}
