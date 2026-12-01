<?php

namespace DVC\FormLead\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Bis 5.7.0 wurde ein Lead über eine Notification-Center-Benachrichtigung (tl_form.leadNotification)
 * protokolliert. Ab 5.7.1 schreibt das Bundle die CSV selbst, gesteuert über tl_form.addLead.
 */
class LeadNotificationToAddLeadMigration extends AbstractMigration
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_form'])) {
            return false;
        }

        $columns = $schemaManager->listTableColumns('tl_form');

        if (!isset($columns['addlead'], $columns['leadnotification'])) {
            return false;
        }

        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM tl_form WHERE leadNotification > 0') > 0;
    }

    public function run(): MigrationResult
    {
        $count = $this->connection->executeStatement('UPDATE tl_form SET addLead = 1, leadNotification = 0 WHERE leadNotification > 0');

        return $this->createResult(true, \sprintf('Lead-Protokollierung für %d Formular(e) übernommen.', $count));
    }
}
