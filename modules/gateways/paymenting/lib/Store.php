<?php
/**
 * Paymenting for WHMCS — invoice ↔ Paymenting payment records (table mod_paymenting).
 *
 * Every payment ever created for an invoice is kept (a repeat deposit points to an old one
 * through parent_payment_id); the newest row is the invoice's current payment.
 *
 * @package Paymenting
 */

namespace Paymenting\Whmcs;

use WHMCS\Database\Capsule;

class Store
{
    const TABLE = 'mod_paymenting';

    public static function ensureTable()
    {
        $schema = Capsule::schema();
        if ($schema->hasTable(self::TABLE)) {
            return;
        }
        $schema->create(self::TABLE, function ($t) {
            $t->increments('id');
            $t->integer('invoice_id')->unsigned()->index();
            $t->string('uuid', 64)->unique();
            $t->decimal('amount', 16, 2);
            $t->string('currency', 10);
            $t->string('status', 20)->default('awaiting');
            $t->string('state', 190)->default('');
            $t->string('pay_url', 500)->default('');
            $t->string('tx_hash', 190)->default('');
            $t->string('crypto', 64)->default('');
            $t->string('received', 40)->default('');
            $t->integer('expires_at')->unsigned()->default(0);
            $t->integer('checked_at')->unsigned()->default(0);
            $t->integer('created_at')->unsigned()->default(0);
        });
    }

    /** @return object|null */
    public static function byUuid($uuid)
    {
        self::ensureTable();

        return Capsule::table(self::TABLE)->where('uuid', (string) $uuid)->first();
    }

    /** Current (newest) payment of an invoice. @return object|null */
    public static function currentForInvoice($invoiceId)
    {
        self::ensureTable();

        return Capsule::table(self::TABLE)->where('invoice_id', (int) $invoiceId)->orderBy('id', 'desc')->first();
    }

    public static function insert(array $row)
    {
        self::ensureTable();
        $exists = Capsule::table(self::TABLE)->where('uuid', $row['uuid'])->first();
        if ($exists) {
            Capsule::table(self::TABLE)->where('id', $exists->id)->update(array(
                'pay_url' => $row['pay_url'], 'expires_at' => $row['expires_at'],
            ));
            return;
        }
        $row['created_at'] = time();
        Capsule::table(self::TABLE)->insert($row);
    }

    public static function update($id, array $fields)
    {
        Capsule::table(self::TABLE)->where('id', (int) $id)->update($fields);
    }

    /**
     * Open payments to re-check: not final, last 7 days, newest first.
     *
     * @return array
     */
    public static function open($limit)
    {
        self::ensureTable();

        return Capsule::table(self::TABLE)
            ->whereNotIn('status', array('completed', 'expired', 'failed', 'refunded'))
            ->where('created_at', '>', time() - 7 * 86400)
            ->orderBy('id', 'desc')
            ->limit((int) $limit)
            ->get()
            ->all();
    }

    /** Whether WHMCS already recorded this transaction id for the gateway (no double payment). */
    public static function transactionExists($transId)
    {
        return Capsule::table('tblaccounts')->where('gateway', 'paymenting')->where('transid', (string) $transId)->exists();
    }

    /** @return object|null tblinvoices row */
    public static function invoice($invoiceId)
    {
        return Capsule::table('tblinvoices')->where('id', (int) $invoiceId)->first();
    }
}
