<?php

namespace ErnestDefoe\MemberMap\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use IanM\Gravatar\Gravatar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * With Gravatar the map shows the picture the rest of the forum shows: each
 * test compares the map's rows with the user resource's avatarUrl, for the
 * same viewer. Member 3 has no picture, member 4 uploaded one.
 */
class GravatarTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    private const NONE = 3;
    private const UPLOADED = 4;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => self::NONE, 'username' => 'plain', 'email' => 'Plain@machine.local', 'is_email_confirmed' => 1, 'avatar_url' => null],
                ['id' => self::UPLOADED, 'username' => 'uploaded', 'email' => 'uploaded@machine.local', 'is_email_confirmed' => 1, 'avatar_url' => 'own.png'],
            ],
            'group_permission' => [
                ['group_id' => Group::GUEST_ID, 'permission' => 'member-map.view'],
            ],
            'member_map_locations' => [$this->place(self::NONE), $this->place(self::UPLOADED)],
            'member_map_trips' => [$this->trip(self::NONE), $this->trip(self::UPLOADED)],
        ]);
    }

    private function place(int $user): array
    {
        return ['user_id' => $user, 'lat' => 36.16, 'lng' => -86.77, 'precision' => 'city', 'label' => 'Nashville, United States', 'show_on_profile' => 1, 'updated_at' => Carbon::now()];
    }

    private function trip(int $user): array
    {
        return ['user_id' => $user, 'lat' => 41.88, 'lng' => -87.63, 'label' => 'Chicago, United States', 'starts_on' => Carbon::today()->toDateString(), 'ends_on' => Carbon::today()->addDays(3)->toDateString(), 'created_at' => Carbon::now()];
    }

    /** @param array<string, mixed> $settings of ianm-gravatar */
    private function with(array $settings = []): void
    {
        $this->extension('ianm-gravatar', 'ernestdefoe-member-map');
        foreach ($settings as $key => $value) {
            $this->setting("ianm-gravatar.$key", $value);
        }
    }

    /** @return array<string, mixed> */
    private function get(string $path, ?int $as): array
    {
        $response = $this->send($this->request('GET', $path, array_filter(['authenticatedAs' => $as])));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * The pictures by member id, the same on the pins and on the trips (which
     * guests don't get), and the same as the forum's API gives this viewer.
     *
     * @return array<int, string|null>
     */
    private function pictures(?int $as): array
    {
        $map = $this->get('/api/member-map', $as);
        $pictures = array_column($map['members'], 5, 0);
        ksort($pictures);
        $this->assertSame([self::NONE, self::UPLOADED], array_keys($pictures));

        $trips = array_column($map['trips'], 8, 0);
        ksort($trips);
        $this->assertSame($as ? $pictures : [], $trips);

        foreach ($pictures as $id => $picture) {
            $this->assertSame($this->get("/api/users/$id", $as)['data']['attributes']['avatarUrl'], $picture);
        }

        return $pictures;
    }

    private static function hash(string $email): string
    {
        return 'https://www.gravatar.com/avatar/'.md5($email).'.png';
    }

    /** @return array<string, array{int|null}> */
    public static function viewers(): array
    {
        return ['guest' => [null], 'member' => [2]];
    }

    #[Test]
    #[DataProvider('viewers')]
    public function without_the_extension_only_uploaded_pictures_show(?int $as): void
    {
        $this->extension('ernestdefoe-member-map');
        $pictures = $this->pictures($as);

        $this->assertNull($pictures[self::NONE]);
        $this->assertStringEndsWith('/assets/avatars/own.png', $pictures[self::UPLOADED]);
    }

    #[Test]
    #[DataProvider('viewers')]
    public function a_member_without_a_picture_gets_their_gravatar(?int $as): void
    {
        $this->with(['default' => 'retro', 'rating' => 'pg']);
        $pictures = $this->pictures($as);

        $this->assertSame(self::hash('plain@machine.local').'?s=100&d=retro&r=pg', $pictures[self::NONE]);
        $this->assertStringEndsWith('/assets/avatars/own.png', $pictures[self::UPLOADED]);
    }

    #[Test]
    #[DataProvider('viewers')]
    public function replace_custom_pictures_covers_uploaded_ones(?int $as): void
    {
        $this->with(['replace-flarum-custom' => '1']);

        $this->assertStringStartsWith(self::hash('uploaded@machine.local'), $this->pictures($as)[self::UPLOADED]);
    }

    #[Test]
    #[DataProvider('viewers')]
    public function allowing_uploads_keeps_the_uploaded_picture(?int $as): void
    {
        if (! method_exists(Gravatar::class, 'allowsUploads')) {
            $this->markTestSkipped('Gravatar 2.0.0 has no "allow uploads" setting.');
        }
        $this->with(['replace-flarum-custom' => '1', 'allow-uploads' => '1']);
        $pictures = $this->pictures($as);

        $this->assertStringStartsWith(self::hash('plain@machine.local'), $pictures[self::NONE]);
        $this->assertStringEndsWith('/assets/avatars/own.png', $pictures[self::UPLOADED]);
    }

    #[Test]
    #[DataProvider('viewers')]
    public function with_the_proxy_no_email_hash_leaves_the_server(?int $as): void
    {
        $this->with(['proxy' => '1', 'replace-flarum-custom' => '1']);
        $pictures = $this->pictures($as);

        $this->assertStringEndsWith('/api/users/3/gravatar.jpg', $pictures[self::NONE]);
        $this->assertStringEndsWith('/api/users/4/gravatar.jpg', $pictures[self::UPLOADED]);
        $this->assertStringNotContainsString(md5('plain@machine.local'), json_encode($this->get('/api/member-map', $as)));
    }

    /** A viewer who can't open members in the API gets none of their addresses from the map either. */
    #[Test]
    public function a_guest_who_cannot_see_the_forum_gets_no_picture(): void
    {
        $this->with();
        $this->database()->table('group_permission')->where('permission', 'viewForum')->delete();

        $this->assertSame([], $this->get('/api/member-map', null)['members']);
        $this->assertSame(404, $this->send($this->request('GET', '/api/users/3'))->getStatusCode());
    }

    #[Test]
    #[DataProvider('viewers')]
    public function twenty_members_take_as_many_queries_as_one(?int $as): void
    {
        $this->with(['replace-flarum-custom' => '1']);
        $db = $this->database();
        $db->table('member_map_locations')->where('user_id', self::UPLOADED)->delete();
        $db->table('member_map_trips')->where('user_id', self::UPLOADED)->delete();

        $this->queries($as, 1); // Warms what the first request alone looks up.
        $one = $this->queries($as, 1);

        for ($id = 100; $id < 119; $id++) {
            $db->table('users')->insert(['id' => $id, 'username' => "many$id", 'email' => "many$id@machine.local", 'password' => '', 'is_email_confirmed' => 1]);
            $db->table('member_map_locations')->insert($this->place($id));
            $db->table('member_map_trips')->insert($this->trip($id));
        }

        $this->assertSame($one, $this->queries($as, 20));
    }

    private function queries(?int $as, int $members): int
    {
        $db = $this->database();
        $db->flushQueryLog();
        $db->enableQueryLog();
        $map = $this->get('/api/member-map', $as);
        $count = count($db->getQueryLog());
        $db->disableQueryLog();
        $this->assertCount($members, $map['members']);

        return $count;
    }
}
