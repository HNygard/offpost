<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Thread.php';

/**
 * Thread::loadFromDatabase() selects an explicit column list (no content blobs). Every field
 * it maps onto ThreadEmail / ThreadEmailAttachment must still be in that list.
 */
class ThreadLoadFromDatabaseTest extends TestCase {
    private $threadId;

    protected function setUp(): void {
        Database::beginTransaction();

        $this->threadId = Database::queryValue(
            "INSERT INTO threads (id, entity_id, title, my_name, my_email)
             VALUES (gen_random_uuid(), '000000000-test-entity-development', 'Load test thread', 'Test User', 'load-from-db-test@example.com')
             RETURNING id"
        );
        $emailId = Database::queryValue(
            "INSERT INTO thread_emails
                (thread_id, id_old, timestamp_received, datetime_received, ignore, email_type,
                 status_type, status_text, description, answer, auto_classification, content)
             VALUES (?, '2026-01-15_100000 - IN', '2026-01-15 10:00:00', '2026-01-15 10:00:00', true, 'IN',
                     'INFORMATION_RELEASE', 'Svar', 'Email description', 'Email answer', 'prompt', 'raw email'::bytea)
             RETURNING id",
            [$this->threadId]
        );
        Database::execute(
            "INSERT INTO thread_email_attachments
                (email_id, name, filename, filetype, location, status_type, status_text, content)
             VALUES (?, 'doc.pdf', 'doc.pdf', 'pdf', '2026-01-15_100000 - IN - att 1.pdf', 'unknown', 'Uklassifisert', 'file'::bytea)",
            [$emailId]
        );
    }

    protected function tearDown(): void {
        Database::rollBack();
    }

    public function testMapsAllEmailAndAttachmentFields(): void {
        // :: Act
        $thread = Thread::loadFromDatabase($this->threadId);

        // :: Assert
        $this->assertCount(1, $thread->emails, json_encode($thread->emails, JSON_PRETTY_PRINT));
        $email = $thread->emails[0];
        $this->assertEquals('2026-01-15_100000 - IN', $email->id_old);
        $this->assertEquals('2026-01-15 10:00:00+00', $email->timestamp_received);
        $this->assertEquals('2026-01-15 10:00:00+00', $email->datetime_received);
        $this->assertTrue($email->ignore);
        $this->assertEquals('IN', $email->email_type);
        $this->assertEquals('INFORMATION_RELEASE', $email->status_type);
        $this->assertEquals('Svar', $email->status_text);
        $this->assertEquals('Email description', $email->description);
        $this->assertEquals('Email answer', $email->answer);
        $this->assertEquals('prompt', $email->auto_classification);
        $this->assertNotEmpty($email->id);

        $this->assertCount(1, $email->attachments, json_encode($email->attachments, JSON_PRETTY_PRINT));
        $attachment = $email->attachments[0];
        $this->assertNotEmpty($attachment->id);
        $this->assertEquals('doc.pdf', $attachment->name);
        $this->assertEquals('doc.pdf', $attachment->filename);
        $this->assertEquals('pdf', $attachment->filetype);
        $this->assertEquals('2026-01-15_100000 - IN - att 1.pdf', $attachment->location);
        $this->assertEquals('unknown', $attachment->status_type);
        $this->assertEquals('Uklassifisert', $attachment->status_text);
    }
}
