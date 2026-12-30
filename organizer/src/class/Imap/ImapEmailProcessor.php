<?php

namespace Imap;

use Exception;

require_once __DIR__ . '/ImapEmail.php';

class ImapEmailProcessor {
    private ImapConnection $connection;
    private string $cacheFile;
    private ?object $cache = null;
    private array $listingDiagnostics = [];

    public function getListingDiagnostics(): array {
        return $this->listingDiagnostics;
    }

    public function __construct(ImapConnection $connection, string $cacheFile = '/organizer-data/cache-threads.json') {
        $this->connection = $connection;
        $this->cacheFile = $cacheFile;
        $this->loadCache();
    }

    /**
     * Load the email cache from file
     */
    private function loadCache(): void {
        if (file_exists($this->cacheFile)) {
            $this->cache = json_decode(file_get_contents($this->cacheFile));
        }
        
        if ($this->cache === null) {
            $this->cache = new \stdClass();
            $this->cache->thread_modified = array();
        }
    }

    /**
     * Save the email cache to file
     */
    private function writeCache(): void {
        file_put_contents(
            $this->cacheFile, 
            json_encode($this->cache, JSON_PRETTY_PRINT ^ JSON_UNESCAPED_SLASHES ^ JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * Update cache timestamp for a folder
     */
    public function updateFolderCache(string $folderPath): void {
        $this->cache->{$folderPath} = time();
        $this->writeCache();
    }

    /**
     * Check if folder needs update based on cache
     */
    public function needsUpdate(string $folderPath, ?string $updateOnlyBefore = null): bool {
        if (!isset($this->cache->{$folderPath})) {
            return true;
        }

        if ($updateOnlyBefore === null) {
            return false;
        }

        $lastModified = $this->cache->{$folderPath};
        return $lastModified <= strtotime($updateOnlyBefore);
    }

    /**
     * Process emails in a folder
     * 
     * @return ImapEmail[] List of emails
     */
    public function getEmails(string $folder, bool $collectDiagnostics = false): array {
        $this->listingDiagnostics = [];
        $imapStream = $this->connection->openConnection($folder);
        if (!$imapStream) {
            throw new \Exception('No active IMAP connection');
        }

        $emails = [];
        if ($collectDiagnostics) {
            $this->listingDiagnostics['before_search'] = $this->connection->getMailboxState($folder);
        }
        $mailUIDs = $this->connection->search("ALL", SE_UID);
        if ($collectDiagnostics) {
            $this->listingDiagnostics['search'] = [
                'time' => microtime(true),
                'criteria' => 'ALL',
                'options' => SE_UID,
                'uid_count' => count($mailUIDs),
                'uid_sample' => array_slice($mailUIDs, 0, 20),
            ];
        }

        if (!$mailUIDs) {
            $this->connection->logDebug('No emails found in folder: ' . $folder);
            return $emails;
        }

        foreach ($mailUIDs as $uid) {
            $this->connection->logDebug("Fetching email UID: $uid");
            try {
                $email = $this->getEmail($uid);
            } catch (MalformedImapEmailException $e) {
                $sanitizedMessage = preg_replace('/:\s*\{.*$/s', '', $e->getMessage()) ?? '';
                $sanitizedMessage = preg_replace('/\s+/', ' ', $sanitizedMessage) ?? '';
                $sanitizedMessage = trim($sanitizedMessage);
                if (mb_strlen($sanitizedMessage) > 500) {
                    $sanitizedMessage = mb_substr($sanitizedMessage, 0, 500) . '...';
                }

                $this->connection->logDebug("Skipping email UID {$uid} due to processing error (" . $e::class . "): {$sanitizedMessage}");
                continue;
            }

            if ($email !== null) {
                $emails[] = $email;
            }
        }

        return $emails;
    }

    /**
     * Process a single email
     * 
     * @param int $uid Email UID
     * @return ImapEmail Email object
     */
    private function getEmail(int $uid): ?ImapEmail {
        $msgNo = $this->connection->getMsgno($uid);
        $headers = $this->connection->getHeaderInfo($msgNo);

        if (!$headers) {
            throw new Exception('Failed to get email headers');
        }

        // Headers only. Listing runs for every email in the folder on every scheduled run, so
        // downloading bodies here would download every attachment again each time.
        return ImapEmail::fromImap($this->connection, $uid, $headers);
    }
}
