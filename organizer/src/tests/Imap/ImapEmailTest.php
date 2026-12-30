<?php

use PHPUnit\Framework\TestCase;
use Imap\ImapEmail;

require_once __DIR__ . '/../../class/Imap/ImapEmail.php';

class ImapEmailTest extends TestCase {

    public function testGetEmailSubjectWithValidEml() {
        // :: Setup
        $validEml = "Return-Path: <test@example.com>\r\n" .
                   "From: Test Sender <test@example.com>\r\n" .
                   "To: recipient@example.com\r\n" .
                   "Subject: Test Subject Line\r\n" .
                   "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                   "Message-ID: <test123@example.com>\r\n" .
                   "Content-Type: text/plain\r\n" .
                   "\r\n" .
                   "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($validEml);

        // :: Assert
        $this->assertEquals('Test Subject Line', $subject, 'Should extract subject from valid EML');
    }

    public function testGetEmailSubjectWithEncodedSubject() {
        // :: Setup
        $emlWithEncodedSubject = "Return-Path: <test@example.com>\r\n" .
                                "From: Test Sender <test@example.com>\r\n" .
                                "To: recipient@example.com\r\n" .
                                "Subject: =?iso-8859-1?Q?Offentlig_journal_for_M=F8re_og_Romsdal_politidistrikt_uke?=\r\n" .
                                " =?iso-8859-1?Q?_15_-_2025_?=\r\n" .
                                "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                                "Message-ID: <test123@example.com>\r\n" .
                                "Content-Type: text/plain\r\n" .
                                "\r\n" .
                                "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithEncodedSubject);

        // :: Assert
        $this->assertEquals('Offentlig journal for Møre og Romsdal politidistrikt uke 15 - 2025 ', $subject, 
                           'Should decode encoded subject header');
    }

    public function testGetEmailSubjectWithNoSubjectHeader() {
        // :: Setup
        $emlWithoutSubject = "Return-Path: <test@example.com>\r\n" .
                            "From: Test Sender <test@example.com>\r\n" .
                            "To: recipient@example.com\r\n" .
                            "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                            "Message-ID: <test123@example.com>\r\n" .
                            "Content-Type: text/plain\r\n" .
                            "\r\n" .
                            "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithoutSubject);

        // :: Assert
        $this->assertStringStartsWith('Error getting subject - ', $subject, 
                                     'Should return error message when subject header is missing');
    }

    public function testGetEmailSubjectWithEmptySubject() {
        // :: Setup
        $emlWithEmptySubject = "Return-Path: <test@example.com>\r\n" .
                              "From: Test Sender <test@example.com>\r\n" .
                              "To: recipient@example.com\r\n" .
                              "Subject: \r\n" .
                              "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                              "Message-ID: <test123@example.com>\r\n" .
                              "Content-Type: text/plain\r\n" .
                              "\r\n" .
                              "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithEmptySubject);

        // :: Assert
        $this->assertEquals('', $subject, 'Should return empty string for empty subject');
    }

    public function testGetEmailSubjectWithMalformedEml() {
        // :: Setup
        $malformedEml = "This is not a valid EML format";

        // :: Act
        $subject = ImapEmail::getEmailSubject($malformedEml);

        // :: Assert
        $this->assertStringStartsWith('Error getting subject - ', $subject, 
                                     'Should return error message for malformed EML');
        $this->assertStringContainsString('subject not found', $subject, 
                                         'Error message should indicate subject header not found');
    }

    public function testGetEmailSubjectWithPartialEml() {
        // :: Setup
        $partialEml = "Subject: Partial EML Test\r\n" .
                     "From: test@example.com\r\n";

        // :: Act
        $subject = ImapEmail::getEmailSubject($partialEml);

        // :: Assert
        $this->assertEquals('Partial EML Test', $subject, 
                           'Should extract subject from partial EML with minimal headers');
    }

    public function testGetEmailSubjectWithMultilineSubject() {
        // :: Setup
        $emlWithMultilineSubject = "Return-Path: <test@example.com>\r\n" .
                                  "From: Test Sender <test@example.com>\r\n" .
                                  "To: recipient@example.com\r\n" .
                                  "Subject: This is a very long subject line that spans\r\n" .
                                  " multiple lines in the email header\r\n" .
                                  "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                                  "Message-ID: <test123@example.com>\r\n" .
                                  "Content-Type: text/plain\r\n" .
                                  "\r\n" .
                                  "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithMultilineSubject);

        // :: Assert
        $this->assertEquals('This is a very long subject line that spans multiple lines in the email header', $subject, 
                           'Should handle multiline subject headers correctly');
    }

    public function testGetEmailSubjectWithSpecialCharacters() {
        // :: Setup
        $emlWithSpecialChars = "Return-Path: <test@example.com>\r\n" .
                              "From: Test Sender <test@example.com>\r\n" .
                              "To: recipient@example.com\r\n" .
                              "Subject: Test with special chars: åæø ÄÖÜ €£$\r\n" .
                              "Date: Mon, 14 Apr 2025 12:16:03 +0000\r\n" .
                              "Message-ID: <test123@example.com>\r\n" .
                              "Content-Type: text/plain; charset=utf-8\r\n" .
                              "\r\n" .
                              "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithSpecialChars);

        // :: Assert
        // Raw non-ASCII bytes in headers are repaired by the extraction pipeline,
        // so the subject is returned instead of an "Invalid header value" error
        $this->assertEquals('Test with special chars: åæø ÄÖÜ €£$', $subject,
                            'Should repair raw special characters and return the subject');
    }

    public function testGetEmailSubjectWithRawUtf8InUnterminatedEncodedWord() {
        // :: Setup
        // Production case: Exchange emits an unterminated iso-8859-1 encoded-word with
        // raw UTF-8 bytes inside the From header. Parsing the raw EML fails, so the
        // subject must be retrieved via the repair pipeline.
        $emlWithMangledFrom = "From: =?iso-8859-1?Q?Postmottak_BYR_-_Byr\xc3\xa5dsavdelingene?    <postmottak@byr.oslo.kommune.no>\r\n" .
                              "To: recipient@example.com\r\n" .
                              "Subject: Innsynshenvendelse - Wilsters vei 18\r\n" .
                              "Content-Type: text/plain\r\n" .
                              "\r\n" .
                              "This is the email body.";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithMangledFrom);

        // :: Assert
        $this->assertEquals('Innsynshenvendelse - Wilsters vei 18', $subject,
                            'Should repair the mangled From header and return the subject');
    }

    public function testGetEmailSubjectWithEmptyString() {
        // :: Setup
        $emptyEml = "";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emptyEml);

        // :: Assert
        $this->assertStringStartsWith('Error getting subject - ', $subject, 
                                     'Should return error message for empty EML string');
    }

    public function testGetEmailSubjectWithUtf8ImapHeader() {
        // :: Setup
        $emlWithUtf8Header = "Subject: =?UTF-8?Q?Re:=20Innsyn=20valggjennomf=C3=B8ring=2C=20Nord-Odal=20kommune?=";

        // :: Act
        $subject = ImapEmail::getEmailSubject($emlWithUtf8Header);
        
        // :: Assert
        $this->assertEquals('Re: Innsyn valggjennomføring, Nord-Odal kommune', $subject, 
                           'Should handle UTF-8 encoded subject header correctly');
    }

    private function forwardedEmailHeaderBlock(): string {
        return "Return-Path: <sender@example.com>\r\n" .
            "From: Sender <sender@example.com>\r\n" .
            "To: thread-a@offpost.no\r\n" .
            "Subject: Forwarded request\r\n" .
            "Date: Mon, 15 Jan 2026 10:00:00 +0100\r\n" .
            "X-Forwarded-For: forwarded-a@offpost.no\r\n" .
            "MIME-Version: 1.0\r\n" .
            "Content-Type: multipart/mixed; boundary=\"b1\"\r\n" .
            "\r\n";
    }

    private function forwardedEmail(): ImapEmail {
        $email = new ImapEmail();
        $email->mailHeaders = (object) [
            'to' => [(object) ['mailbox' => 'thread-a', 'host' => 'offpost.no']],
            'from' => [(object) ['mailbox' => 'sender', 'host' => 'example.com']],
        ];
        return $email;
    }

    public function testGetEmailAddressesReadsXForwardedForFromHeaderBlock(): void {
        // :: Setup
        // ThreadEmailMover and ThreadEmailDatabaseSaver pass only the header block (imap_fetchheader).
        $email = $this->forwardedEmail();

        // :: Act
        $addresses = $email->getEmailAddresses($this->forwardedEmailHeaderBlock());

        // :: Assert
        $this->assertEquals(
            ['thread-a@offpost.no', 'sender@example.com', 'forwarded-a@offpost.no'],
            $addresses
        );
    }

    public function testGetEmailAddressesSameForHeaderBlockAndFullMessage(): void {
        // :: Setup
        $headerBlock = $this->forwardedEmailHeaderBlock();
        $fullMessage = $headerBlock .
            "--b1\r\n" .
            "Content-Type: text/plain; charset=utf-8\r\n" .
            "\r\n" .
            "Body text\r\n" .
            "--b1\r\n" .
            "Content-Type: application/pdf; name=\"doc.pdf\"\r\n" .
            "Content-Transfer-Encoding: base64\r\n" .
            "Content-Disposition: attachment; filename=\"doc.pdf\"\r\n" .
            "\r\n" .
            chunk_split(base64_encode(str_repeat('%PDF-1.4 fixed content ', 200))) .
            "--b1--\r\n";

        // :: Act
        $fromHeader = $this->forwardedEmail()->getEmailAddresses($headerBlock);
        $fromFullMessage = $this->forwardedEmail()->getEmailAddresses($fullMessage);

        // :: Assert
        $this->assertEquals($fromFullMessage, $fromHeader);
    }

    public function testGetEmailAddressesReadsXForwardedForFromHeaderOfSinglePartBase64Email(): void {
        // :: Setup
        // Routing used to pass ImapConnection::getRawEmail(), which base64-decodes the whole
        // message (headers too) when the top-level part is base64. The headers were destroyed and
        // X-Forwarded-For lost, so the email stayed unmatched. The header block keeps them intact.
        $headerBlock = "From: Sender <sender@example.com>\r\n" .
            "To: thread-a@offpost.no\r\n" .
            "Subject: Single part base64\r\n" .
            "X-Forwarded-For: forwarded-a@offpost.no\r\n" .
            "MIME-Version: 1.0\r\n" .
            "Content-Type: text/plain; charset=utf-8\r\n" .
            "Content-Transfer-Encoding: base64\r\n" .
            "\r\n";

        // :: Act
        $addresses = $this->forwardedEmail()->getEmailAddresses($headerBlock);

        // :: Assert
        $this->assertEquals(
            ['thread-a@offpost.no', 'sender@example.com', 'forwarded-a@offpost.no'],
            $addresses
        );
    }
}
