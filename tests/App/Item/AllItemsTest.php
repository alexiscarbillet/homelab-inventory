<?php

declare(strict_types=1);

namespace App\Tests\App\Item;

use App\Enum\DisplayModeEnum;
use App\Tests\AppTestCase;
use App\Tests\Factory\CollectionFactory;
use App\Tests\Factory\ItemFactory;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class AllItemsTest extends AppTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function test_all_items_view_shows_the_current_users_catalog(): void
    {
        $user = UserFactory::createOne(['searchResultsDisplayMode' => DisplayModeEnum::DISPLAY_MODE_LIST]);
        $this->client->loginUser($user);

        $collection = CollectionFactory::createOne(['owner' => $user]);
        ItemFactory::createOne([
            'name' => 'Owned collectible',
            'collection' => $collection,
            'owner' => $user,
        ]);

        $otherUser = UserFactory::createOne();
        $otherCollection = CollectionFactory::createOne(['owner' => $otherUser]);
        ItemFactory::createOne([
            'name' => 'Another users collectible',
            'collection' => $otherCollection,
            'owner' => $otherUser,
        ]);

        $crawler = $this->client->request(Request::METHOD_GET, '/items');

        $this->assertResponseIsSuccessful();
        $this->assertSame('All items', $crawler->filter('h1')->text());
        $this->assertSelectorTextContains('tbody', 'Owned collectible');
        $this->assertStringNotContainsString('Another users collectible', $crawler->filter('body')->text());
    }
}
