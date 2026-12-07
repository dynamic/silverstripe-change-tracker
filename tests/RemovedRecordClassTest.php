<?php

namespace Dynamic\ChangeTracker\Tests;

use Dynamic\ChangeTracker\Model\DataChangeRecord;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\ORM\DB;

/**
 * Change records whose ChangeRecordClass is no longer a DataObject class: the class was renamed or removed after
 * the change was recorded.
 */
class RemovedRecordClassTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        TestTrackedObject::class,
    ];

    private const REMOVED_CLASS = 'Dynamic\\ChangeTracker\\Tests\\NoSuchRecordClass';

    public function testRecordTypeOfAnExistingClassIsItsSingularName()
    {
        $object = new TestTrackedObject();
        $object->Title = 'Title';
        $object->write();

        $record = $object->getDataChangesList()->first();
        $this->assertNotNull($record);
        $this->assertSame(TestTrackedObject::singleton()->singular_name(), $record->getRecordClassSingularName());
    }

    public function testRecordTypeOfARemovedClassIsTheStoredName()
    {
        $this->assertFalse(class_exists(self::REMOVED_CLASS));
        $this->assertSame(self::REMOVED_CLASS, $this->removedClassRecord()->getRecordClassSingularName());
    }

    public function testRecordTypeOfAClassThatIsNoDataObjectIsTheStoredName()
    {
        $record = $this->removedClassRecord();
        $record->ChangeRecordClass = self::class;
        $this->assertSame(self::class, $record->getRecordClassSingularName());
    }

    public function testRecordTypeWithoutAClassIsNull()
    {
        $record = $this->removedClassRecord();
        $record->ChangeRecordClass = null;
        $this->assertNull($record->getRecordClassSingularName());
    }

    public function testAdminListsARecordOfARemovedClass()
    {
        $this->removedClassRecord();

        $this->logInWithPermission('ADMIN');
        $response = $this->get('admin/datachanges');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('NoSuchRecordClass', $response->getBody());
    }

    /**
     * A stored change record of a class that no longer exists. ChangeRecordClass is an enum of the DataObject classes
     * and of the names its rows hold already, so a site's table keeps the name of a removed class while the table of
     * a test database never had it: the column is widened here to store one.
     */
    private function removedClassRecord(): DataChangeRecord
    {
        $record = DataChangeRecord::create();
        $record->ChangeType = 'Change';
        $record->ObjectTitle = 'A record of a removed class';
        $record->ChangeRecordID = 1;
        $record->write();

        DB::query('ALTER TABLE "DataChangeRecord" MODIFY "ChangeRecordClass" VARCHAR(255)');
        DB::prepared_query(
            'UPDATE "DataChangeRecord" SET "ChangeRecordClass" = ? WHERE "ID" = ?',
            [self::REMOVED_CLASS, $record->ID]
        );

        return DataChangeRecord::get()->byID($record->ID);
    }
}
