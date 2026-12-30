<?php

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Imap\ImapEmail;

require_once __DIR__ . '/../../class/Imap/ImapEmail.php';
require_once __DIR__ . '/../../class/Extraction/ThreadEmailExtractorEmailBody.php';

/**
 * ThreadEmailMover and ThreadEmailDatabaseSaver match emails to threads from the header block
 * only (imap_fetchheader), not the full message. For every email in the parsing fixture corpus,
 * getEmailAddresses() must give the same addresses for the header block as for the full EML.
 */
class ImapEmailHeaderOnlyAddressesTest extends TestCase {

    public static function fixtureEmls(): array {
        $cases = [];
        foreach (glob(__DIR__ . '/../fixtures/email-parsing/*.eml') as $file) {
            $cases[basename($file)] = [$file];
        }
        return $cases;
    }

    private static function headerBlock(string $eml): string {
        foreach (["\r\n\r\n", "\n\n"] as $separator) {
            $end = strpos($eml, $separator);
            if ($end !== false) {
                return substr($eml, 0, $end + strlen($separator));
            }
        }
        return $eml;
    }

    private static function addresses(string $input): array {
        $email = new ImapEmail();
        $email->mailHeaders = (object) [];
        // A parse failure is reported as an address with a stack trace; the trace is not compared
        return array_map(
            fn($address) => preg_replace('/ b64 trace: .*$/', '', $address),
            $email->getEmailAddresses($input)
        );
    }

    #[DataProvider('fixtureEmls')]
    public function testHeaderBlockGivesSameAddressesAsFullEml(string $file): void {
        // :: Setup
        $eml = file_get_contents($file);

        // :: Act
        $fromHeaderBlock = self::addresses(self::headerBlock($eml));
        $fromFullEml = self::addresses($eml);

        // :: Assert
        $this->assertEquals($fromFullEml, $fromHeaderBlock);
    }

    public function testCorpusIsNotEmpty(): void {
        // :: Act
        $fixtures = self::fixtureEmls();

        // :: Assert
        $this->assertGreaterThan(50, count($fixtures),
            'The fixture corpus should be found: ' . json_encode(array_keys($fixtures), JSON_PRETTY_PRINT));
    }
}
