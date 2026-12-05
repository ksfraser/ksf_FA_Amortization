<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;

/**
 * BankAccountTabController — administer bank accounts for funds transfer.
 *
 * Admin tab (SA_AMORTIZATION_ADMIN) to create and manage bank accounts
 * used for loan payment funds transfer. Each bank account maps to a GL
 * account for journal entry posting.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-012 (bank account setup)
 */
class BankAccountTabController extends AbstractTabController
{
    protected function getPkField(): string
    {
        return 'id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'labelPlural' => 'Bank Accounts',
            'fields' => [
                'id'             => ['label' => 'ID',      'showInTable' => true,  'showInForm' => false],
                'account_name'   => ['label' => 'Account Name',   'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'gl_account'     => ['label' => 'GL Account',     'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'account_number' => ['label' => 'Account Number', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'routing_number' => ['label' => 'Routing Number', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'is_active'      => ['label' => 'Active',         'showInTable' => true,  'showInForm' => true,  'type' => 'checkbox'],
            ],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        global $db;
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM " . TB_PREF . "ksf_amortization_bank_accounts
            ORDER BY account_name
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        $res = db_query($sql, 'Could not fetch bank accounts');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = [
                'id'            => (int)$row['id'],
                'account_name'  => $row['account_name'],
                'gl_account'    => $row['gl_account'],
                'account_number'=> $row['account_number'] ?? '',
                'routing_number'=> $row['routing_number'] ?? '',
                'is_active'     => !empty($row['is_active']) ? 1 : 0,
            ];
        }
        return $out;
    }

    protected function countRows(): int
    {
        global $db;
        $res = db_query("SELECT COUNT(*) AS cnt FROM " . TB_PREF . "ksf_amortization_bank_accounts",
            'Could not count bank accounts');
        $row = db_fetch_assoc($res);
        return (int)($row['cnt'] ?? 0);
    }

    protected function findRecord(string $pk): ?array
    {
        global $db;
        $sql = "SELECT * FROM " . TB_PREF . "ksf_amortization_bank_accounts
            WHERE id = " . (int)$pk . " LIMIT 1";
        $res = db_query($sql, 'Could not fetch bank account');
        $row = db_fetch_assoc($res);
        if (!$row) {
            return null;
        }
        return [
            'id'            => (int)$row['id'],
            'account_name'  => $row['account_name'],
            'gl_account'    => $row['gl_account'],
            'account_number'=> $row['account_number'] ?? '',
            'routing_number'=> $row['routing_number'] ?? '',
            'is_active'     => !empty($row['is_active']) ? 1 : 0,
        ];
    }

    protected function createRecord(array $data)
    {
        global $db;
        $sql = "INSERT INTO " . TB_PREF . "ksf_amortization_bank_accounts
            (account_name, gl_account, account_number, routing_number, is_active, created_at)
            VALUES (
                " . db_escape($data['account_name'] ?? '') . ",
                " . db_escape($data['gl_account'] ?? '') . ",
                " . db_escape($data['account_number'] ?? '') . ",
                " . db_escape($data['routing_number'] ?? '') . ",
                " . (int)($data['is_active'] ?? 1) . ",
                NOW()
            )";
        db_query($sql, 'Could not insert bank account');
        return (int)db_insert_id($db, TB_PREF . 'ksf_amortization_bank_accounts');
    }

    protected function updateRecord(string $pk, array $data): void
    {
        global $db;
        $sql = "UPDATE " . TB_PREF . "ksf_amortization_bank_accounts SET
            account_name   = " . db_escape($data['account_name'] ?? '') . ",
            gl_account     = " . db_escape($data['gl_account'] ?? '') . ",
            account_number = " . db_escape($data['account_number'] ?? '') . ",
            routing_number = " . db_escape($data['routing_number'] ?? '') . ",
            is_active      = " . (int)($data['is_active'] ?? 1) . ",
            updated_at     = NOW()
            WHERE id = " . (int)$pk;
        db_query($sql, 'Could not update bank account');
    }

    protected function deleteRecord(string $pk): void
    {
        global $db;
        db_query("DELETE FROM " . TB_PREF . "ksf_amortization_bank_accounts
            WHERE id = " . (int)$pk, 'Could not delete bank account');
    }
}
