<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/** Community checks: only your own verified forum, the key shown once, three at most, owner-only. */
class RelaysTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('ernestdefoe-lookout');
        $this->config('lookout', ['own_domains' => ['ernestdefoe.online'], 'self_hosts' => ['ernestdefoe.online']]);
        $this->prepareDatabase([
            'users' => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'other', 'email' => 'other@machine.local', 'is_email_confirmed' => 1, 'password' => 'x', 'joined_at' => Carbon::now()->subYear()],
            ],
            'group_permission' => [['permission' => 'ernestdefoe-lookout.use', 'group_id' => Group::MEMBER_ID]],
        ]);
        $this->database()->table('lookout_domains')->insert([
            'user_id' => 2, 'domain' => 'customer.example.com', 'method' => 'dns', 'token' => 'abcdef0123456789',
            'status' => 'verified', 'verified_at' => Carbon::now(), 'created_at' => Carbon::now(), 'updated_at' => Carbon::now(),
        ]);
    }

    private function add(int $as, string $url): ResponseInterface
    {
        return $this->send($this->request('POST', '/api/lookout-relays', [
            'authenticatedAs' => $as,
            'json' => ['data' => ['type' => 'lookout-relays', 'attributes' => ['url' => $url]]],
        ]));
    }

    /** @return array<string, mixed> */
    private function json(ResponseInterface $r): array
    {
        return json_decode((string) $r->getBody(), true) ?? [];
    }

    #[Test]
    public function a_member_adds_their_verified_forum_and_sees_the_key_once(): void
    {
        $r = $this->add(2, 'https://forum.customer.example.com/');
        $this->assertSame(201, $r->getStatusCode(), (string) $r->getBody());
        $a = $this->json($r)['data']['attributes'];
        $this->assertMatchesRegularExpression('/^lr1_[a-f0-9]{12}_[A-Za-z0-9_-]{43}$/', $a['relayKey']);
        $this->assertSame('https://forum.customer.example.com', $a['url']);
        $this->assertSame('pending', $a['status']);

        $row = $this->database()->table('lookout_relays')->first();
        $this->assertNotNull($row);
        $this->assertStringNotContainsString(explode('_', $a['relayKey'])[2], (string) $row->secret_sealed, 'the secret is stored sealed');

        $list = $this->json($this->send($this->request('GET', '/api/lookout-relays', ['authenticatedAs' => 2])));
        $this->assertArrayNotHasKey('relayKey', $list['data'][0]['attributes'], 'never shown again');
    }

    #[Test]
    public function someone_elses_forum_or_plain_http_is_refused(): void
    {
        $this->assertSame(422, $this->add(2, 'https://forum.stranger.example.org/')->getStatusCode());
        $this->assertSame(422, $this->add(2, 'http://forum.customer.example.com/')->getStatusCode());
        $this->assertSame(422, $this->add(3, 'https://forum.customer.example.com/')->getStatusCode(), 'verified by member 2, not 3');
        $this->assertSame(422, $this->add(2, 'https://ernestdefoe.online/')->getStatusCode(), 'our own site, not staff');
    }

    #[Test]
    public function three_relays_at_most(): void
    {
        foreach (['a', 'b', 'c'] as $sub) {
            $this->assertSame(201, $this->add(2, "https://$sub.customer.example.com")->getStatusCode());
        }
        $this->assertSame(422, $this->add(2, 'https://d.customer.example.com')->getStatusCode());
    }

    #[Test]
    public function only_the_owner_sees_switches_off_or_removes_it(): void
    {
        $id = $this->json($this->add(2, 'https://forum.customer.example.com'))['data']['id'];
        $this->assertSame([], $this->json($this->send($this->request('GET', '/api/lookout-relays', ['authenticatedAs' => 3])))['data']);
        $this->assertContains($this->send($this->request('DELETE', "/api/lookout-relays/$id", ['authenticatedAs' => 3]))->getStatusCode(), [403, 404]);

        $r = $this->send($this->request('PATCH', "/api/lookout-relays/$id", [
            'authenticatedAs' => 2,
            'json' => ['data' => ['type' => 'lookout-relays', 'id' => $id, 'attributes' => ['status' => 'off']]],
        ]));
        $this->assertSame('off', $this->json($r)['data']['attributes']['status']);
        $this->assertSame(204, $this->send($this->request('DELETE', "/api/lookout-relays/$id", ['authenticatedAs' => 2]))->getStatusCode());
    }

    #[Test]
    public function a_monitor_can_opt_out_of_community_checks(): void
    {
        $r = $this->send($this->request('POST', '/api/lookout-monitors', [
            'authenticatedAs' => 2,
            'json' => ['data' => ['type' => 'lookout-monitors', 'attributes' => ['type' => 'http', 'name' => 'Private', 'url' => 'https://www.customer.example.com/', 'community' => false]]],
        ]));
        $this->assertSame(201, $r->getStatusCode(), (string) $r->getBody());
        $this->assertFalse($this->json($r)['data']['attributes']['community']);
    }
}
