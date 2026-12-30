<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../class/Entity.php';

/**
 * Guards the production recipient data in data/entities.json.
 *
 * The other entity tests run against data/entities_test.json, so a regression
 * in the production file - e.g. an entity losing its recipient email, which
 * removes it from MCP list_entities and from the NP API supported_entities -
 * would not be caught by any test.
 */
class EntitiesJsonTest extends PHPUnit\Framework\TestCase {
    private $originalJsonPath;

    protected function setUp(): void {
        // :: Setup
        $reflection = new ReflectionClass('Entity');
        $property = $reflection->getProperty('jsonPath');
        $property->setAccessible(true);
        $this->originalJsonPath = $property->getValue();

        // Point Entity at the production data file, not the test file
        $property->setValue(null, __DIR__ . '/../../../data/entities.json');

        $cacheProperty = $reflection->getProperty('entities');
        $cacheProperty->setAccessible(true);
        $cacheProperty->setValue(null, null);
    }

    protected function tearDown(): void {
        $reflection = new ReflectionClass('Entity');
        $property = $reflection->getProperty('jsonPath');
        $property->setAccessible(true);
        $property->setValue(null, $this->originalJsonPath);

        $cacheProperty = $reflection->getProperty('entities');
        $cacheProperty->setAccessible(true);
        $cacheProperty->setValue(null, null);
    }

    /**
     * Entity ids that MCP list_entities would return for a search, applying
     * the same rule as McpTools::listEntities: an entity with no recipient
     * email or a defunct entity cannot get a request and is not listed; the
     * search matches name or org number.
     */
    private function listEntitiesSearch(string $search): array {
        $found = [];
        foreach (Entity::getAll() as $entity) {
            if (trim((string)($entity->email ?? '')) === '' || Entity::isDefunct($entity)) {
                continue;
            }
            $matchesName = mb_stripos($entity->name ?? '', $search) !== false;
            $matchesOrgNum = mb_stripos((string)($entity->org_num ?? ''), $search) !== false;
            if (!$matchesName && !$matchesOrgNum) {
                continue;
            }
            $found[] = $entity->entity_id;
        }
        return $found;
    }

    public function testBronnoysundregistreneIsListable(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $byName = $this->listEntitiesSearch('Brønnøysund');
        $byShortName = $this->listEntitiesSearch('registrene');
        $byOrgNum = $this->listEntitiesSearch('974760673');

        // :: Assert
        $this->assertContains('974760673-bronnoysundregistrene', $byName,
            'list_entities search "Brønnøysund" must find Brønnøysundregistrene; found: ' . json_encode($byName));
        $this->assertContains('974760673-bronnoysundregistrene', $byShortName,
            'list_entities search "registrene" must find Brønnøysundregistrene; found: ' . json_encode($byShortName));
        $this->assertContains('974760673-bronnoysundregistrene', $byOrgNum,
            'list_entities search on org number 974760673 must find Brønnøysundregistrene; found: ' . json_encode($byOrgNum));
    }

    public function testBronnoysundregistreneRecipientEmail(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $entity = Entity::getById('974760673-bronnoysundregistrene');

        // :: Assert
        // firmapost@brreg.no is the only general written contact address
        // brreg.no publishes, cited on
        // https://www.brreg.no/hva-onsker-du-a-registrere-eller-endre/informasjon-om-klage/
        // ("Du må sende klagen skriftlig, gjerne på e-post til firmapost@brreg.no, eller i posten.")
        // and, for general questions, on
        // https://www.brreg.no/bruke-data-fra-bronnoysundregistrene/abonnement/opplysninger-for-bruk-i-direkte-markedsforing/
        // ("Hvis du har spørsmål om uthenting av data fra Reservasjonsregisteret, kan du henvende deg
        // til Brønnøysundregistrene, tlf. 75 00 75 00 eller e-post: firmapost@brreg.no").
        // brreg.no publishes no dedicated innsyn email: its innsyn page
        // (https://www.brreg.no/om-oss/pressetjenesten/innsyn-i-offentlig-postjournal/) points to
        // einnsyn.no and the contact form, and postmottak@brreg.no appears in no official source.
        $this->assertEquals('firmapost@brreg.no', $entity->email,
            'Brønnøysundregistrene must have its official recipient email so requests can be sent');
        $this->assertEquals('974760673', $entity->org_num,
            'Brønnøysundregistrene must keep its org number');
        $this->assertEquals('brreg', $entity->entity_id_norske_postlister,
            'Brønnøysundregistrene must keep its norske-postlister.no id');
    }

    public function testBronnoysundregistreneOpenDataEntity(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $entity = Entity::getById('974760673-bronnoysundregistrene-opendata');
        $byName = $this->listEntitiesSearch('åpne data');

        // :: Assert
        // opendata@brreg.no is the official contact for open data and API
        // access, including the register of beneficial owners (reelle
        // rettighetshavere), cited on
        // https://www.brreg.no/bruke-data-fra-bronnoysundregistrene/datasett-og-api/data-om-reelle-rettighetshavere/
        // ("For mer informasjon om tjenesten, vennligst ta kontakt med oss på e-post: opendata@brreg.no")
        $this->assertEquals('opendata@brreg.no', $entity->email,
            'The open data entity must have the official opendata@brreg.no address');
        $this->assertEquals('974760673', $entity->org_num,
            'The open data entity belongs to Brønnøysundregistrene, org number 974760673');
        $this->assertContains('974760673-bronnoysundregistrene-opendata', $byName,
            'list_entities search "åpne data" must find the open data entity; found: ' . json_encode($byName));
    }

    public function testLandbruksdirektoratetIsListableWithRecipientEmail(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $entity = Entity::getById('981544315-landbruksdirektoratet');
        $byName = $this->listEntitiesSearch('landbruksdirektoratet');
        $byOrgNum = $this->listEntitiesSearch('981544315');

        // :: Assert
        // https://www.landbruksdirektoratet.no/nb/om-direktoratet/kontakt-oss
        $this->assertEquals('postmottak@landbruksdirektoratet.no', $entity->email,
            'Landbruksdirektoratet must have its official recipient email so requests can be sent');
        $this->assertEquals(['981544315-landbruksdirektoratet'], $byName,
            'Only the current entity may be listed, not the defunct Alta one; found: ' . json_encode($byName));
        $this->assertEquals(['981544315-landbruksdirektoratet'], $byOrgNum,
            'list_entities search on org number 981544315; found: ' . json_encode($byOrgNum));
    }

    public function testNasjonalarkivetIsListableByNewAndOldNames(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $entity = Entity::getById('961181399-arkivverket');
        $found = [];
        foreach (['Nasjonalarkivet', 'Arkivverket', 'Riksarkivet', '961181399'] as $search) {
            $found[$search] = $this->listEntitiesSearch($search);
        }

        // :: Assert
        // innsynskravEpost for Nasjonalarkivet in
        // https://api.einnsyn.no/enhet?orgnummer=961181399
        $this->assertEquals('post@nasjonalarkivet.no', $entity->email,
            'Nasjonalarkivet must have its official recipient email so requests can be sent');
        foreach ($found as $search => $ids) {
            $this->assertContains('961181399-arkivverket', $ids,
                "list_entities search \"$search\" must find Nasjonalarkivet; found: " . json_encode($found, JSON_PRETTY_PRINT));
        }
    }

    public function testStatensKartverkRecipient(): void {
        // :: Setup
        $id = '971040238-statens-kartverk';

        // :: Act
        $entity = Entity::getById($id);
        $byName = $this->listEntitiesSearch('kartverk');
        $byOrgNum = $this->listEntitiesSearch('971040238');

        // :: Assert
        // innsynskravEpost for Statens kartverk in
        // https://api.einnsyn.no/enhet?orgnummer=971040238
        $this->assertSame('post@kartverket.no', $entity->email, 'Statens kartverk request recipient');
        $this->assertContains($id, $byName, 'Search by name; found: ' . json_encode($byName));
        $this->assertContains($id, $byOrgNum, 'Search by org number; found: ' . json_encode($byOrgNum));
    }

    public function testTaxAuthorityRecipients(): void {
        // :: Setup
        $recipients = [
            '974761076-skatteetaten' => ['Skatteetaten', '974761076'],
            '996250318-skattedirektoratet' => ['Skattedirektoratet', '996250318'],
        ];

        foreach ($recipients as $id => [$name, $orgNum]) {
            // :: Act
            $entity = Entity::getById($id);
            $byName = $this->listEntitiesSearch($name);
            $byOrgNum = $this->listEntitiesSearch($orgNum);

            // :: Assert
            // Both use Skattedirektoratet's innsynskravEpost from
            // https://api.einnsyn.no/enhet?orgnummer=996250318
            $this->assertSame('SKD.InnsynOEP@skatteetaten.no', $entity->email, "$name request recipient");
            $this->assertContains($id, $byName, "Search by name for $name");
            $this->assertContains($id, $byOrgNum, "Search by org number for $name");
        }
    }

    public function testNoDuplicateNorskePostlisterIds(): void {
        // :: Setup
        // Production entities.json is loaded in setUp()

        // :: Act
        $seen = [];
        $duplicates = [];
        foreach (Entity::getAll() as $entity) {
            $npId = $entity->entity_id_norske_postlister ?? null;
            if ($npId === null || trim((string)$npId) === '') {
                continue;
            }
            if (isset($seen[$npId])) {
                $duplicates[$npId] = [$seen[$npId], $entity->entity_id];
            } else {
                $seen[$npId] = $entity->entity_id;
            }
        }

        // :: Assert
        // Entity::getByNorskePostlisterId() returns the first match, so a
        // duplicate id makes lookup ambiguous.
        $this->assertEquals([], $duplicates,
            'entity_id_norske_postlister must be unique; duplicates: ' . json_encode($duplicates, JSON_PRETTY_PRINT));
    }
}
