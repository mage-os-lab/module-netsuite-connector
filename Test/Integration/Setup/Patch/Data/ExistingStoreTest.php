<?php declare(strict_types=1);

namespace MageOS\NetSuiteConnector\Test\Integration\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Customer\Model\Customer;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\NetSuiteConnector\Setup\Patch\Data\AddNetSuiteInternalIdAttributePatch;
use MageOS\NetSuiteConnector\Setup\Patch\Data\AddNetsuiteStockUpdateAttributePatch;
use MageOS\NetSuiteConnector\Setup\Patch\Data\ImportedPwdNotSet;
use MageOS\NetSuiteConnector\Setup\Patch\Data\MarkExistingOrdersReservationCompensated;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A store that used the Rocket Web packages already has the attributes and orders of the connector. The setup patches
 * must keep the settings of that store.
 *
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ExistingStoreTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @param string $patchClass
     * @param string $entityType
     * @param string $attributeCode
     */
    #[DataProvider('attributePatchProvider')]
    public function testAnExistingAttributeKeepsItsSettings(
        string $patchClass,
        string $entityType,
        string $attributeCode
    ): void {
        $this->createEavSetup()->updateAttribute($entityType, $attributeCode, 'frontend_label', 'Label of the store');
        if ($entityType === Product::ENTITY) {
            $this->createEavSetup()->updateAttribute($entityType, $attributeCode, 'is_visible_on_front', 0);
            $this->createEavSetup()->updateAttribute($entityType, $attributeCode, 'used_in_product_listing', 0);
        }
        $before = $this->createEavSetup()->getAttribute($entityType, $attributeCode);

        Bootstrap::getObjectManager()->create($patchClass)->apply();

        $this->assertSame('Label of the store', $before['frontend_label']);
        $this->assertSame($before, $this->createEavSetup()->getAttribute($entityType, $attributeCode));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function attributePatchProvider(): array
    {
        return [
            'NetSuite id of a product' => [
                AddNetSuiteInternalIdAttributePatch::class,
                Product::ENTITY,
                'netsuite_internal_id',
            ],
            'stock update date of a product' => [
                AddNetsuiteStockUpdateAttributePatch::class,
                Product::ENTITY,
                'last_netsuite_stock_update',
            ],
            'password flag of a customer' => [
                ImportedPwdNotSet::class,
                Customer::ENTITY,
                'imported_pwd_not_set',
            ],
        ];
    }

    /**
     * The Rocket Web packages stored 0 for an order that was not exported yet
     *
     * @param int|null $netsuiteId
     * @param int|null $expected
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    #[DataProvider('orderProvider')]
    public function testOnlyExportedOrdersAreMarkedAsCompensated(?int $netsuiteId, ?int $expected): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('sales_order');
        $orderId = (int)$connection->fetchOne($connection->select()->from($table, ['MAX(entity_id)']));
        $connection->update(
            $table,
            ['netsuite_internal_id' => $netsuiteId, 'netsuite_reservation_compensated' => null],
            ['entity_id = ?' => $orderId]
        );

        Bootstrap::getObjectManager()->create(MarkExistingOrdersReservationCompensated::class)->apply();

        $compensated = $connection->fetchOne(
            $connection->select()->from($table, ['netsuite_reservation_compensated'])->where('entity_id = ?', $orderId)
        );
        $this->assertSame($expected, $compensated === null ? null : (int)$compensated);
    }

    /**
     * @return array<string, array{0: int|null, 1: int|null}>
     */
    public static function orderProvider(): array
    {
        return [
            'exported order' => [24769243, 1],
            'order that was not exported, old schema' => [0, null],
            'order that was not exported' => [null, null],
        ];
    }

    /**
     * Other systems read changed orders by their update date
     *
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testTheUpdateDateOfAnOrderDoesNotChange(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('sales_order');
        $orderId = (int)$connection->fetchOne($connection->select()->from($table, ['MAX(entity_id)']));
        $connection->update(
            $table,
            [
                'netsuite_internal_id' => 24769243,
                'netsuite_reservation_compensated' => null,
                'updated_at' => '2020-05-06 07:08:09',
            ],
            ['entity_id = ?' => $orderId]
        );

        Bootstrap::getObjectManager()->create(MarkExistingOrdersReservationCompensated::class)->apply();

        $order = $connection->fetchRow($connection->select()->from($table)->where('entity_id = ?', $orderId));
        $this->assertSame(1, (int)$order['netsuite_reservation_compensated']);
        $this->assertSame('2020-05-06 07:08:09', $order['updated_at']);
    }

    /**
     * Create a setup object with an empty attribute cache
     *
     * @return EavSetup
     */
    private function createEavSetup(): EavSetup
    {
        $objectManager = Bootstrap::getObjectManager();

        return $objectManager->get(EavSetupFactory::class)->create([
            'setup' => $objectManager->create(ModuleDataSetupInterface::class),
        ]);
    }
}
