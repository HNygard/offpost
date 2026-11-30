<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../class/ThreadEmailDatabaseSaver.php';
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Thread.php';

/**
 * What ThreadEmailDatabaseSaver::saveThreadEmails() downloads from IMAP.
 *
 * The scheduled email receiver goes through every thread folder in turn, so emails already
 * saved are listed again and again. Only the header may be downloaded for those; the full
 * raw message only for an email that is about to be saved.
 *
 * Not wrapped in a transaction: saveThreadEmails() manages its own. Cleanup is explicit.
 */
class ThreadEmailDatabaseSaverFetchTest extends PHPUnit\Framework\TestCase {
    const FOLDER = 'INBOX.test-saver-fetch';
    const MY_EMAIL = 'saver-fetch-test@example.com';

    private $mockConnection;
    private $mockEmailProcessor;
    private $mockAttachmentHandler;
    private $saver;
    private $threadId;

    protected function setUp(): void {
        $this->cleanupTestData();

        $this->threadId = Database::queryValue(
            "INSERT INTO threads (id, entity_id, title, my_name, my_email)
             VALUES (gen_random_uuid(), '000000000-test-entity-development', 'Test Thread Saver Fetch', 'Test User', ?)
             RETURNING id",
            [self::MY_EMAIL]
        );

        $this->mockConnection = $this->createMock(\Imap\ImapConnection::class);
        $this->mockEmailProcessor = $this->createMock(\Imap\ImapEmailProcessor::class);
        $this->mockAttachmentHandler = $this->createMock(\Imap\ImapAttachmentHandler::class);
        $this->mockAttachmentHandler->method('processAttachments')->willReturn([]);

        $this->saver = new ThreadEmailDatabaseSaver(
            $this->mockConnection,
            $this->mockEmailProcessor,
            $this->mockAttachmentHandler
        );
    }

    protected function tearDown(): void {
        if (Database::getInstance()->inTransaction()) {
            Database::rollBack();
        }
        $this->cleanupTestData();
    }

    private function cleanupTestData(): void {
        Database::execute(
            "DELETE FROM thread_email_history WHERE thread_id IN (SELECT id FROM threads WHERE my_email = ?)",
            [self::MY_EMAIL]
        );
        Database::execute(
            "DELETE FROM thread_emails WHERE thread_id IN (SELECT id FROM threads WHERE my_email = ?)",
            [self::MY_EMAIL]
        );
        Database::execute("DELETE FROM threads WHERE my_email = ?", [self::MY_EMAIL]);
        Database::execute("DELETE FROM imap_folder_status WHERE folder_name = ?", [self::FOLDER]);
    }

    private function makeEmail(int $uid, string $subject, string $date): \Imap\ImapEmail {
        $email = new \Imap\ImapEmail();
        $email->uid = $uid;
        $email->subject = $subject;
        $email->timestamp = strtotime($date);
        $email->date = $date;
        $email->mailHeaders = (object) [
            'to' => [(object) ['mailbox' => 'saver-fetch-test', 'host' => 'example.com']],
            'from' => [(object) ['mailbox' => 'sender', 'host' => 'external.example.com']],
        ];
        return $email;
    }

    public function testDownloadsFullMessageOnlyForEmailsNotYetSaved(): void {
        // :: Setup
        $existing = $this->makeEmail(1, 'Already saved', '2026-01-15 10:00:00');
        $new = $this->makeEmail(2, 'Not saved yet', '2026-01-15 11:00:00');
        Database::execute(
            "INSERT INTO thread_emails (id, thread_id, timestamp_received, datetime_received, content, id_old)
             VALUES (gen_random_uuid(), ?, '2026-01-15 10:00:00', '2026-01-15 10:00:00', 'saved before'::bytea, ?)",
            [$this->threadId, $existing->generateEmailFilename(self::MY_EMAIL)]
        );
        $this->mockEmailProcessor->method('getEmails')->willReturn([$existing, $new]);

        $headerUids = [];
        $this->mockConnection->method('getRawHeader')
            ->willReturnCallback(function (int $uid) use (&$headerUids) {
                $headerUids[] = $uid;
                return "Subject: header of $uid\r\n\r\n";
            });
        $rawEmailUids = [];
        $this->mockConnection->method('getRawEmail')
            ->willReturnCallback(function (int $uid) use (&$rawEmailUids) {
                $rawEmailUids[] = $uid;
                return "raw email $uid";
            });

        // :: Act
        $savedEmails = $this->saver->saveThreadEmails(self::FOLDER);

        // :: Assert
        $this->assertEquals([1, 2], $headerUids, 'Both emails are matched to the thread from their header');
        $this->assertEquals([2], $rawEmailUids, 'Only the email not yet in the database is downloaded in full');
        $this->assertCount(1, $savedEmails, json_encode($savedEmails, JSON_PRETTY_PRINT));
        $content = Database::queryValue(
            "SELECT content FROM thread_emails WHERE id = ?",
            [$savedEmails[0]]
        );
        $this->assertEquals('raw email 2', stream_get_contents($content), 'The full raw message is what gets saved');
    }

    public function testThrowsWhenHeaderFetchReturnsNothing(): void {
        // :: Setup
        $this->mockEmailProcessor->method('getEmails')
            ->willReturn([$this->makeEmail(1, 'Empty header', '2026-01-15 10:00:00')]);
        $this->mockConnection->method('getRawHeader')->willReturn('');
        $this->mockConnection->expects($this->never())->method('getRawEmail');

        // :: Act
        $thrown = null;
        try {
            $this->saver->saveThreadEmails(self::FOLDER);
        } catch (Exception $e) {
            $thrown = $e;
        }

        // :: Assert
        $this->assertNotNull($thrown, 'An empty header means the connection was lost');
        $this->assertEquals('Connection lost', $thrown->getPrevious()->getMessage());
    }
}
