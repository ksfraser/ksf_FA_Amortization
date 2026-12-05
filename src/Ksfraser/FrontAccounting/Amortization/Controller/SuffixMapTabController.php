<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;

/**
 * SuffixMapTabController — administer the GL suffix map.
 *
 * Admin tab (SA_AMORTIZATION_ADMIN) to view and maintain suffix mapping
 * entries: account type -> alpha/numeric suffix + cradle-to-grave sort order.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
 */
class SuffixMapTabController extends AbstractTabController
{
    protected function getPkField(): string
    {
        return 'id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'labelPlural' => 'GL Suffix Map',
            'fields' => [
                'id'             => ['label' => 'ID',      'showInTable' => true,  'showInForm' => false],
                'account_type'   => ['label' => 'Account Type',   'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'suffix_alpha'   => ['label' => 'Suffix (Alpha)', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'suffix_numeric' => ['label' => 'Suffix (Numeric)', 'showInTable' => true, 'showInForm' => true,  'type' => 'text'],
                'sort_order'     => ['label' => 'Sort Order', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'is_active'      => ['label' => 'Active',   'showInTable' => true,  'showInForm' => true,  'type' => 'checkbox'],
            ],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        global $db;
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM " . TB_PREF . "ksf_amortization_gl_suffix_map
            ORDER BY sort_order, account_type
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        $res = db_query($sql, 'Could not fetch suffix map');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = [
                'id'             => (int)$row['id'],
                'account_type'   => $row['account_type'],
                'suffix_alpha'   => $row['suffix_alpha'] ?? '',
                'suffix_numeric' => $row['suffix_numeric'] ?? '',
                'sort_order'     => (int)$row['sort_order'],
                'is_active'      => !empty($row['is_active']) ? 1 : 0,
            ];
        }
        return $out;
    }

    protected function countRows(): int
    {
        global $db;
        $res = db_query("SELECT COUNT(*) AS cnt FROM " . TB_PREF . "ksf_amortization_gl_suffix_map", 'Could not count suffix map');
        $row = db_fetch_assoc($res);
        return (int)($row['cnt'] ?? 0);
    }

    protected function findRecord(string $pk): ?array
    {
        global $db;
        $sql = "SELECT * FROM " . TB_PREF . "ksf_amortization_gl_suffix_map
            WHERE id = " . (int)$pk . " LIMIT 1";
        $res = db_query($sql, 'Could not fetch suffix map entry');
        $row = db_fetch_assoc($res);
        if (!$row) {
            return null;
        }
        return [
            'id'             => (int)$row['id'],
            'account_type'   => $row['account_type'],
            'suffix_alpha'   => $row['suffix_alpha'] ?? '',
            'suffix_numeric' => $row['suffix_numeric'] ?? '',
            'sort_order'     => (int)$row['sort_order'],
            'is_active'      => !empty($row['is_active']) ? 1 : 0,
        ];
    }

    protected function createRecord(array $data)
    {
        global $db;
        $sql = "INSERT INTO " . TB_PREF . "ksf_amortization_gl_suffix_map
            (account_type, suffix_alpha, suffix_numeric, sort_order, is_active)
            VALUES (
                " . db_escape($data['account_type'] ?? '') . ",
                " . db_escape($data['suffix_alpha'] ?? '') . ",
                " . (isset($data['suffix_numeric']) && $data['suffix_numeric'] !== '' ? (int)$data['suffix_numeric'] : 'NULL') . ",
                " . (int)($data['sort_order'] ?? 0) . ",
                " . (int)($data['is_active'] ?? 1) . "
            )";
        db_query($sql, 'Could not insert suffix map entry');
        return (int)db_insert_id($db, TB_PREF . 'ksf_amortization_gl_suffix_map');
    }

    protected function updateRecord(string $pk, array $data): void
    {
        global $db;
        $sql = "UPDATE " . TB_PREF . "ksf_amortization_gl_suffix_map SET
            account_type   = " . db_escape($data['account_type'] ?? '') . ",
            suffix_alpha   = " . db_escape($data['suffix_alpha'] ?? '') . ",
            suffix_numeric = " . (isset($data['suffix_numeric']) && $data['suffix_numeric'] !== '' ? (int)$data['suffix_numeric'] : 'NULL') . ",
            sort_order     = " . (int)($data['sort_order'] ?? 0) . ",
            is_active      = " . (int)($data['is_active'] ?? 1) . ",
            updated_at     = NOW()
            WHERE id = " . (int)$pk;
        db_query($sql, 'Could not update suffix map entry');
    }

    protected function deleteRecord(string $pk): void
    {
        global $db;
        db_query("DELETE FROM " . TB_PREF . "ksf_amortization_gl_suffix_map
            WHERE id = " . (int)$pk, 'Could not delete suffix map entry');
    }
}
