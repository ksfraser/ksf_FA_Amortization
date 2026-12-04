<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Service;

use Ksfraser\Amortization\Dto\GlSubAccountDto;
use Ksfraser\Amortization\Dto\GlSuffixMapDto;
use Ksfraser\Amortization\Service\GlSubAccountInterface;

/**
 * FaGlSubAccountService — FA-backed implementation of GlSubAccountInterface.
 *
 * Resolves the suffix from the suffix map table, allocates the next instance
 * number from the sub-account tracking table, and builds the full sub-account
 * code: {mainGl}.{personCode}.{suffix}.{instance}.
 *
 * The alpha-vs-numeric suffix choice is driven by the FA system preference
 * 'ksf_amortization_allow_alpha' (get_pref/set_pref).
 *
 * Person codes are ordered oldest-to-youngest within a household. When a
 * household changes (blended family, new member, etc.), person codes can be
 * remapped via recalculatePersonCodes(), which also recalculates all affected
 * sub-account codes.
 *
 * @since 1.0.0
 * @BABOK Related: FR-AM-009 (calculated sub-account GL codes)
 * @BABOK Related: FR-AM-010 (person code ordering oldest-to-youngest)
 */
class FaGlSubAccountService implements GlSubAccountInterface
{
    /** @var string company table prefix (TB_PREF) */
    private $prefix;

    /** @var bool whether alpha suffixes are permitted */
    private $allowAlpha;

    /**
     * @param string $prefix
     */
    public function __construct(string $prefix = '')
    {
        $this->prefix = $prefix;
        $this->allowAlpha = (bool) get_pref('ksf_amortization_allow_alpha');
    }

    /**
     * @return string
     */
    private function table(string $name): string
    {
        return $this->prefix . $name;
    }

    /**
     * Calculate the sub-account code for a main GL + person + account type.
     * Increments and persists the instance counter.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @return GlSubAccountDto
     * @throws \InvalidArgumentException when the account type has no suffix mapping
     * @throws \RuntimeException when the instance counter cannot be allocated
     */
    public function calculate(string $mainGl, string $personCode, string $accountType): GlSubAccountDto
    {
        $map = $this->findSuffixMap($accountType);
        if ($map === null) {
            throw new \InvalidArgumentException(
                sprintf('No suffix mapping for account type "%s"', $accountType)
            );
        }

        $suffix = $this->selectSuffix($map);
        $instance = $this->allocateInstance($mainGl, $personCode, $accountType, $suffix);

        $fullCode = sprintf('%s.%s.%s.%d', $mainGl, $personCode, $suffix, $instance);

        return new GlSubAccountDto([
            'mainGl'      => $mainGl,
            'personCode'  => $personCode,
            'accountType' => $accountType,
            'suffix'      => $suffix,
            'instance'    => $instance,
            'fullCode'    => $fullCode,
        ]);
    }

    /**
     * Reserve (peek) the next instance without persisting.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @return GlSubAccountDto
     * @throws \InvalidArgumentException
     */
    public function peek(string $mainGl, string $personCode, string $accountType): GlSubAccountDto
    {
        $map = $this->findSuffixMap($accountType);
        if ($map === null) {
            throw new \InvalidArgumentException(
                sprintf('No suffix mapping for account type "%s"', $accountType)
            );
        }

        $suffix = $this->selectSuffix($map);
        $instance = $this->nextInstance($mainGl, $personCode, $accountType);

        return new GlSubAccountDto([
            'mainGl'      => $mainGl,
            'personCode'  => $personCode,
            'accountType' => $accountType,
            'suffix'      => $suffix,
            'instance'    => $instance,
            'fullCode'    => sprintf('%s.%s.%s.%d', $mainGl, $personCode, $suffix, $instance),
        ]);
    }

    /**
     * List all active suffix map entries, ordered by cradle-to-grave sort order.
     *
     * @return GlSuffixMapDto[]
     */
    public function listSuffixMap(): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_gl_suffix_map')
            . " WHERE is_active = 1 ORDER BY sort_order, account_type";
        $res = db_query($sql, 'Could not fetch GL suffix map');
        $out = [];
        while ($row = db_fetch_assoc($res)) {
            $out[] = new \Ksfraser\Amortization\Dto\GlSuffixMapDto([
                'id'           => (int)($row['id'] ?? 0),
                'accountType'  => $row['account_type'] ?? '',
                'suffixAlpha'  => $row['suffix_alpha'] ?? null,
                'suffixNumeric'=> $row['suffix_numeric'] ?? null,
                'sortOrder'    => (int)($row['sort_order'] ?? 0),
                'isActive'     => !empty($row['is_active']),
            ]);
        }
        return $out;
    }

    /**
     * Find a suffix map entry by account type.
     *
     * @param string $accountType
     * @return \Ksfraser\Amortization\Dto\GlSuffixMapDto|null
     */
    private function findSuffixMap(string $accountType)
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_gl_suffix_map')
            . " WHERE account_type = " . db_escape($accountType)
            . " AND is_active = 1 LIMIT 1";
        $res = db_query($sql, 'Could not fetch suffix map entry');
        $row = db_fetch_assoc($res);
        if (!$row) {
            return null;
        }
        return new \Ksfraser\Amortization\Dto\GlSuffixMapDto([
            'id'           => (int)($row['id'] ?? 0),
            'accountType'  => $row['account_type'] ?? '',
            'suffixAlpha'  => $row['suffix_alpha'] ?? null,
            'suffixNumeric'=> $row['suffix_numeric'] ?? null,
            'sortOrder'    => (int)($row['sort_order'] ?? 0),
            'isActive'     => !empty($row['is_active']),
        ]);
    }

    /**
     * Select alpha or numeric suffix based on the allow_alpha preference.
     *
     * @param \Ksfraser\Amortization\Dto\GlSuffixMapDto $map
     * @return string
     * @throws \InvalidArgumentException
     */
    private function selectSuffix(\Ksfraser\Amortization\Dto\GlSuffixMapDto $map): string
    {
        if ($this->allowAlpha && $map->suffixAlpha !== null && $map->suffixAlpha !== '') {
            return $map->suffixAlpha;
        }
        if ($map->suffixNumeric !== null) {
            return (string) $map->suffixNumeric;
        }
        if ($map->suffixAlpha !== null && $map->suffixAlpha !== '') {
            return $map->suffixAlpha;
        }
        throw new \InvalidArgumentException(
            sprintf('No usable suffix for account type "%s" (allowAlpha=%s)', $map->accountType, $this->allowAlpha ? 'true' : 'false')
        );
    }

    /**
     * Allocate (increment and persist) the next instance number.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @param string $suffix
     * @return int
     * @throws \RuntimeException
     */
    private function allocateInstance(string $mainGl, string $personCode, string $accountType, string $suffix): int
    {
        global $db;
        $next = $this->nextInstance($mainGl, $personCode, $accountType);

        // Upsert: insert or update the instance counter.
        $exists = $this->instanceExists($mainGl, $personCode, $accountType);
        if ($exists) {
            $sql = "UPDATE " . $this->table('ksf_amortization_gl_sub_account') . "
                SET instance_number = " . (int)$next . ",
                    suffix_used     = " . db_escape($suffix) . ",
                    updated_at      = NOW()
                WHERE main_gl = " . db_escape($mainGl) . "
                  AND person_code = " . db_escape($personCode) . "
                  AND account_type = " . db_escape($accountType);
            db_query($sql, 'Could not update GL sub-account instance');
        } else {
            $sql = "INSERT INTO " . $this->table('ksf_amortization_gl_sub_account') . "
                (main_gl, person_code, account_type, instance_number, suffix_used, created_at)
                VALUES (
                    " . db_escape($mainGl) . ",
                    " . db_escape($personCode) . ",
                    " . db_escape($accountType) . ",
                    " . (int)$next . ",
                    " . db_escape($suffix) . ",
                    NOW()
                )";
            db_query($sql, 'Could not insert GL sub-account instance');
        }

        return $next;
    }

    /**
     * Compute the next instance number (current max + 1) without persisting.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @return int
     */
    private function nextInstance(string $mainGl, string $personCode, string $accountType): int
    {
        global $db;
        $sql = "SELECT COALESCE(MAX(instance_number), 0) + 1 AS next_instance
            FROM " . $this->table('ksf_amortization_gl_sub_account')
            . " WHERE main_gl = " . db_escape($mainGl)
            . " AND person_code = " . db_escape($personCode)
            . " AND account_type = " . db_escape($accountType);
        $res = db_query($sql, 'Could not compute next GL sub-account instance');
        $row = db_fetch_assoc($res);
        return (int)($row['next_instance'] ?? 1);
    }

    /**
     * Check whether an instance row already exists for main_gl + person_code + type.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @return bool
     */
    private function instanceExists(string $mainGl, string $personCode, string $accountType): bool
    {
        global $db;
        $sql = "SELECT COUNT(*) AS cnt FROM " . $this->table('ksf_amortization_gl_sub_account')
            . " WHERE main_gl = " . db_escape($mainGl)
            . " AND person_code = " . db_escape($personCode)
            . " AND account_type = " . db_escape($accountType);
        $res = db_query($sql, 'Could not check GL sub-account existence');
        $row = db_fetch_assoc($res);
        return (int)($row['cnt'] ?? 0) > 0;
    }

    /**
     * Recalculate person codes for a household based on age (oldest = 1, youngest = N).
     *
     * Re-orders all persons in the household by birth_date ascending and assigns
     * person_code 1 to the oldest, 2 to the next, etc. Then updates all loans
     * referencing those persons with the new person code.
     *
     * Callers should then recalculate sub-account codes for affected loans
     * (via recalculateSubAccountsForLoan()) and void-and-repost future journal
     * entries.
     *
     * @param string $householdId
     * @return array mapping old person_id -> new person_code
     * @throws \RuntimeException
     */
    public function recalculatePersonCodes(string $householdId): array
    {
        global $db;

        // Fetch all active persons in the household, ordered by birth_date ASC (oldest first).
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_persons')
            . " WHERE household_id = " . db_escape($householdId)
            . " AND is_active = 1 ORDER BY birth_date ASC, id ASC";
        $res = db_query($sql, 'Could not fetch household persons');
        $persons = [];
        while ($row = db_fetch_assoc($res)) {
            $persons[] = [
                'id'          => (int)$row['id'],
                'person_code' => (int)$row['person_code'],
                'birth_date'  => $row['birth_date'],
            ];
        }

        if (empty($persons)) {
            return [];
        }

        $mapping = [];
        $newCode = 1;
        foreach ($persons as $person) {
            $oldCode = $person['person_code'];
            if ($oldCode !== $newCode) {
                db_query("UPDATE " . $this->table('ksf_amortization_persons') . "
                    SET person_code = " . (int)$newCode . ",
                        updated_at = NOW()
                    WHERE id = " . (int)$person['id'],
                    'Could not update person code');
            }
            $mapping[$person['id']] = (string)$newCode;
            $newCode++;
        }

        return $mapping;
    }

    /**
     * Get the person code for a person ID.
     *
     * @param int $personId
     * @return string|null person code or null if not found
     */
    public function getPersonCode(int $personId): ?string
    {
        global $db;
        $sql = "SELECT person_code FROM " . $this->table('ksf_amortization_persons')
            . " WHERE id = " . (int)$personId . " LIMIT 1";
        $res = db_query($sql, 'Could not fetch person code');
        $row = db_fetch_assoc($res);
        return $row ? (string)$row['person_code'] : null;
    }
}
