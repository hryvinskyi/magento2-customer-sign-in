<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the engine's table rows as typed values, and writes moments the way the tables keep them
 *
 * Every moment is kept as a UTC date-time to the second.
 */
class RowValues
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    /**
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(private readonly \DateTimeImmutableFactory $dates)
    {
    }

    /**
     * A column's value as text
     *
     * @param array<mixed> $row
     * @param string $column
     * @return string
     * @throws \UnexpectedValueException When the column holds no scalar value
     */
    public function text(array $row, string $column): string
    {
        $value = $row[$column] ?? null;
        if (!is_string($value) && !is_int($value)) {
            throw new \UnexpectedValueException(sprintf('The row has no value in column "%s".', $column));
        }

        return (string) $value;
    }

    /**
     * The id the connection's last insert gave its row
     *
     * @param AdapterInterface $connection
     * @return int
     * @throws \UnexpectedValueException When the connection inserted no row with an id
     */
    public function insertedId(AdapterInterface $connection): int
    {
        $id = $connection->fetchOne('SELECT LAST_INSERT_ID()');
        if (!is_numeric($id) || (int) $id < 1) {
            throw new \UnexpectedValueException('The inserted row got no id.');
        }

        return (int) $id;
    }

    /**
     * A UTC moment as the tables keep it
     *
     * @param \DateTimeImmutable $moment
     * @return string
     */
    public function dateTime(\DateTimeImmutable $moment): string
    {
        return gmdate(self::DATE_FORMAT, $moment->getTimestamp());
    }

    /**
     * The moment a stored UTC date-time names
     *
     * @param string $dateTime
     * @return \DateTimeImmutable
     */
    public function moment(string $dateTime): \DateTimeImmutable
    {
        return $this->dates->create(['datetime' => $dateTime . '+00:00']);
    }
}
