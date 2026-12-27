<?php

namespace Tests\Feature;

use App\Livewire\Admin\RoomIndex;
use App\Livewire\Admin\RoomShow;
use App\Livewire\Play\PlayRoom;
use App\Models\Participant;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanningPokerTest extends TestCase
{
    use RefreshDatabase;

    private function room(?User $po = null): Room
    {
        return Room::create(['user_id' => ($po ?? User::factory()->create())->id, 'name' => 'Sprint 1']);
    }

    private function seat(Room $room, string $name, string $gender = 'male'): Participant
    {
        return $room->participants()->create(['name' => $name, 'gender' => $gender]);
    }

    /** Roda o componente do jogador identificado pelo cookie do participante. */
    private function asPlayer(Room $room, Participant $p)
    {
        return Livewire::withCookie('sp_'.$room->id, $p->token)->test(PlayRoom::class, ['room' => $room]);
    }

    public function test_po_creates_room_with_shareable_link_and_first_round(): void
    {
        $po = User::factory()->create();

        Livewire::actingAs($po)->test(RoomIndex::class)->set('name', 'Sprint 42')->call('create');

        $room = $po->rooms()->firstOrFail();
        $this->assertNotEmpty($room->token);
        $this->assertSame(1, $room->rounds()->count());
        $this->get(route('play', $room->token))->assertOk()->assertSee('Sprint 42');
    }

    public function test_guest_joins_with_name_and_avatar_gender(): void
    {
        $room = $this->room();

        Livewire::test(PlayRoom::class, ['room' => $room])
            ->set('name', 'Ana')->set('gender', 'female')->call('join')
            ->assertHasNoErrors()
            ->assertSee('Escolha sua carta') // já mostra a mesa, sem precisar de reload
            ->assertDontSee('Sentar à mesa');

        $this->assertDatabaseHas('participants', ['room_id' => $room->id, 'name' => 'Ana', 'gender' => 'female']);
    }

    public function test_join_requires_name_and_valid_gender(): void
    {
        Livewire::test(PlayRoom::class, ['room' => $this->room()])
            ->set('name', '')->set('gender', 'x')->call('join')
            ->assertHasErrors(['name', 'gender']);
    }

    public function test_votes_stay_hidden_until_reveal_then_stats_are_shown(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana', 'female');
        $bob = $this->seat($room, 'Bob');
        $cy = $this->seat($room, 'Cy');

        $this->asPlayer($room, $ana)->call('vote', '3');
        $this->asPlayer($room, $bob)->call('vote', '8');

        $admin = Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room]);

        // Falta o Cy: não revela sem forçar.
        $admin->call('reveal')->assertSet('room.id', $room->id);
        $this->assertFalse($room->rounds()->first()->isRevealed());

        // Cartas viradas para baixo: os valores não vão para o HTML.
        $html = $this->asPlayer($room, $cy)->html();
        $this->assertSame(2, substr_count($html, 'text-[max(14px,3.8cqw)]')); // 2 cartas viradas
        $this->assertDoesNotMatchRegularExpression('/3\.8cqw\)\]">\s*[^<\s]/', $html); // faces vazias

        $this->asPlayer($room, $cy)->call('vote', '5');
        $admin->call('reveal');

        $round = $room->rounds()->with('votes')->first();
        $this->assertTrue($round->isRevealed());
        $stats = $round->stats();
        $this->assertSame(3, $stats['min']);
        $this->assertSame(8, $stats['max']);
        $this->assertEquals(5.3, $stats['average']);
        $this->assertSame('5', $stats['suggestion']);
    }

    public function test_cannot_vote_after_reveal_or_with_invalid_card(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana');

        $player = $this->asPlayer($room, $ana);
        $player->call('vote', '4'); // fora da sequência Fibonacci
        $this->assertSame(0, $room->rounds()->first()->votes()->count());

        $player->call('vote', '5');
        Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room])->call('reveal');
        $player->call('vote', '13');

        $this->assertSame('5', $room->rounds()->first()->votes()->first()->value);
    }

    public function test_clicking_same_card_retracts_vote_and_question_mark_is_excluded_from_stats(): void
    {
        $room = $this->room();
        $ana = $this->seat($room, 'Ana');
        $bob = $this->seat($room, 'Bob');

        $p = $this->asPlayer($room, $ana);
        $p->call('vote', '2')->call('vote', '2');
        $this->assertSame(0, $room->rounds()->first()->votes()->count());

        $p->call('vote', '?');
        $this->asPlayer($room, $bob)->call('vote', '13');

        $stats = $room->rounds()->with('votes')->first()->stats();
        $this->assertSame(1, $stats['count']);
        $this->assertSame(13, $stats['min']);
    }

    public function test_next_round_and_revote(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana');
        $this->asPlayer($room, $ana)->call('vote', '5');

        $admin = Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room]);
        $admin->call('reveal')->call('revote');
        $round = $room->rounds()->first();
        $this->assertFalse($round->isRevealed());
        $this->assertSame(0, $round->votes()->count());

        $admin->call('nextRound');
        $this->assertSame(2, $room->rounds()->count());
    }

    public function test_only_the_owner_can_open_the_admin_room(): void
    {
        $room = $this->room();

        $this->actingAs(User::factory()->create())->get(route('admin.rooms.show', $room))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.rooms.show', $room))->assertRedirect(route('login'));
    }

    public function test_removed_participant_goes_back_to_join_form(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana');

        Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room])->call('removeParticipant', $ana->id);

        $this->asPlayer($room, $ana)->assertSee('Sentar à mesa');
    }

    public function test_custom_deck_is_applied_to_players(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana');
        $bob = $this->seat($room, 'Bob');
        $this->asPlayer($room, $ana)->call('vote', '4'); // ainda Fibonacci: recusado
        $this->asPlayer($room, $bob)->call('vote', '13');

        Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room])
            ->set('deckType', 'custom')->set('customCards', ['5', '1', '4', '2', '3'])
            ->call('saveDeck')->assertHasNoErrors();

        $round = $room->rounds()->first();
        $this->assertSame(['1', '2', '3', '4', '5'], $round->cards());
        $this->assertSame(0, $round->votes()->count()); // o voto "13" saiu do baralho

        $player = $this->asPlayer($room, $ana)->assertSeeHtml("vote('4')")->assertDontSeeHtml("vote('13')");
        $player->call('vote', '13');
        $this->assertSame(0, $round->votes()->count());
        $player->call('vote', '4');
        $this->assertSame('4', $round->votes()->first()->value);
    }

    public function test_changing_deck_keeps_revealed_rounds_and_applies_to_the_next(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $this->asPlayer($room, $this->seat($room, 'Ana'))->call('vote', '13');
        $admin = Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room]);

        $admin->call('reveal')->set('deckType', 'custom')->set('customCards', ['1', '2'])->call('saveDeck');

        $first = $room->rounds()->with('votes')->oldest('id')->first();
        $this->assertSame('13', $first->stats()['suggestion']);

        $admin->call('nextRound');
        $this->assertSame(['1', '2'], $room->rounds()->latest('id')->first()->cards());

        $admin->set('deckType', 'fibonacci')->call('saveDeck');
        $this->assertSame(config('planning.deck'), $room->rounds()->latest('id')->first()->cards());
    }

    public function test_custom_deck_needs_at_least_two_valid_cards(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $admin = Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room])->set('deckType', 'custom');

        $admin->set('customCards', ['1'])->call('saveDeck')->assertHasErrors('customCards');
        $admin->set('customCards', ['1', '999'])->call('saveDeck')->assertHasErrors('customCards.1');
        $this->assertNull($room->fresh()->deck);
    }

    public function test_player_throws_at_a_colleague_and_it_reaches_the_other_screens(): void
    {
        $po = User::factory()->create();
        $room = $this->room($po);
        $ana = $this->seat($room, 'Ana');
        $bob = $this->seat($room, 'Bob');

        $this->asPlayer($room, $ana)->call('react', 'tomato', $bob->id);

        $this->assertDatabaseHas('reactions', ['participant_id' => $ana->id, 'target_id' => $bob->id, 'type' => 'tomato']);
        $expected = [['id' => $room->reactions()->first()->id, 'from' => $ana->id, 'to' => $bob->id, 'type' => 'tomato']];
        $this->asPlayer($room, $bob)->assertViewHas('reactions', $expected);
        Livewire::actingAs($po)->test(RoomShow::class, ['room' => $room])->assertViewHas('reactions', $expected);

        $this->travel(config('planning.reaction_window') + 1)->seconds();
        $this->asPlayer($room, $bob)->assertViewHas('reactions', []);
    }

    public function test_invalid_reactions_are_ignored(): void
    {
        $room = $this->room();
        $ana = $this->seat($room, 'Ana');
        $bob = $this->seat($room, 'Bob');
        $stranger = $this->seat($this->room(), 'Zed');

        // Antes dos demais: o cookie de teste do Livewire vale para as chamadas seguintes.
        Livewire::test(PlayRoom::class, ['room' => $room])->call('react', 'laugh'); // não sentou
        $this->assertDatabaseCount('reactions', 0);

        $this->asPlayer($room, $ana)
            ->call('react', 'tomato', $stranger->id) // outra sala
            ->call('react', 'tomato', $ana->id) // em si mesmo
            ->call('react', 'tomato') // arremesso sem alvo
            ->call('react', 'laugh', $bob->id) // reação com alvo
            ->call('react', 'bomb', $bob->id);

        $this->assertDatabaseCount('reactions', 0);
    }

    public function test_reactions_have_a_cooldown_and_old_ones_are_pruned(): void
    {
        $room = $this->room();
        $player = $this->asPlayer($room, $this->seat($room, 'Ana'));

        $player->call('react', 'laugh')->call('react', 'clap');
        $this->assertSame(['laugh'], $room->reactions()->pluck('type')->all());

        $this->travel(2)->minutes();
        $player->call('react', 'party');
        $this->assertSame(['party'], $room->reactions()->pluck('type')->all());
    }
}
