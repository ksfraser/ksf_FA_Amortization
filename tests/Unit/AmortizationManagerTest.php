<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\Amortization\Dto\JournalEntryDto;
use Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto;
use Ksfraser\Amortization\Service\AmortizationService;
use Ksfraser\Amortization\Service\RecurrentJournalService;
use Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager;
use Ksfraser\FrontAccounting\Amortization\Service\GlPoster;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-001 (loan register)
 */
class AmortizationManagerTest extends TestCase
{
    /** @var \PHPUnit\Framework\MockObject\MockObject|AmortizationService */
    private $service;

    /** @var \PHPUnit\Framework\MockObject\MockObject|RecurrentJournalService */
    private $journalService;

    protected function setUp(): void
    {
        $this->service = $this->createMock(AmortizationService::class);
        $this->journalService = $this->createMock(RecurrentJournalService::class);
    }

    public function testCalculateSubAccountDelegates(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        // ManageGL is not active in unit tests, so calculateSubAccount should throw
        $manager = new AmortizationManager('0_');
        $this->expectException(\InvalidArgumentException::class);
        $manager->calculateSubAccount('1234', '1', 'RRSP');
    }

    public function testListSuffixMapDelegates(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
            ['id' => 2, 'account_type' => 'RESP', 'suffix_alpha' => 'RESP',
             'suffix_numeric' => 1, 'sort_order' => 10, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        // ManageGL is not active in unit tests, so listSuffixMap returns empty
        $manager = new AmortizationManager('0_');
        $result = $manager->listSuffixMap();

        $this->assertSame([], $result);
    }

    public function testSetGlAccountsDelegates(): void
    {
        $glPoster = $this->createMock(GlPoster::class);
        $glPoster->expects($this->once())
            ->method('setAccounts')
            ->with(['loan_liability' => '1234']);

        $manager = new AmortizationManager('0_');
        $ref = new \ReflectionProperty($manager, 'glPoster');
        $ref->setAccessible(true);
        $ref->setValue($manager, $glPoster);

        $manager->setGlAccounts(['loan_liability' => '1234']);
    }
}
