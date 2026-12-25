<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Cursor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->token = $this->login(User::factory()->create());
        User::factory(6)->create();
    }

    public function test_by_page(): void
    {
        $this->api('GET', '/api/v1/users?per_page=3&page=3', $this->token)->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination', ['total' => 7, 'per_page' => 3, 'current_page' => 3, 'last_page' => 3]);
    }

    public function test_a_cursor_neither_repeats_nor_skips_when_rows_come_and_go(): void
    {
        $expected = User::orderBy('id')->pluck('id');
        $page = $this->api('GET', '/api/v1/users?pagination=cursor&per_page=3', $this->token)->assertOk();
        $seen = collect($page->json('data.*.id'));

        // Offsets would move by one here and page two would miss a user.
        User::whereKey($seen->last())->delete();

        while ($cursor = $page->json('meta.pagination.next_cursor')) {
            $page = $this->api('GET', "/api/v1/users?per_page=3&cursor=$cursor", $this->token)->assertOk();
            $seen->push(...$page->json('data.*.id'));
        }

        $this->assertEquals($expected, $seen);
    }

    public static function badQueries(): array
    {
        $cursor = fn (array $parameters) => (new Cursor($parameters))->encode();

        return [
            'cursor=rubbish' => ['cursor=rubbish', 'cursor'],
            'cursor for another column' => ['cursor='.$cursor(['name' => 'x']), 'cursor'],
            'cursor with a list' => ['cursor='.$cursor(['id' => [1]]), 'cursor'],
            'cursor as a list' => ['cursor[]=1', 'cursor'],
            'too many' => ['per_page=101', 'per_page'],
            'none' => ['per_page=0', 'per_page'],
            'page that overflows' => ['page=999999999999999999', 'page'],
            'unknown kind' => ['pagination=pages', 'pagination'],
        ];
    }

    #[DataProvider('badQueries')]
    public function test_bad_queries_are_refused(string $query, string $field): void
    {
        $this->api('GET', "/api/v1/users?$query", $this->token)->assertStatus(422)->assertJsonValidationErrorFor($field);
    }
}
