<?php
    // inc/wands.php: the magic wand's requests, kept by the bot, decided from the panel.
    require_once __DIR__ . '/../inc/wands.php';

    // answers every request with $answer and keeps what was sent
    function withWandBot(array $answer, &$sent)
    {
        $sent = [];
        $GLOBALS['SANAKAN_HTTP'] = function ($url, $options) use ($answer, &$sent) {
            $sent[] = [$url, $options];
            return $answer;
        };
    }

    test('wandPendingFromBot lists the waiting requests oldest first', function () {
        withWandBot(['[{"id":12,"userId":"123456789012345678","name":"B"},{"id":3,"name":"A"},"junk"]', 200], $sent);
        [$list, $error] = wandPendingFromBot();
        unset($GLOBALS['SANAKAN_HTTP']);

        assertNull($error);
        assertSame([3, 12], array_column($list, 'id'));
        assertSame('123456789012345678', $list[1]['userId']);
        assertContains('/api/waifu/character-requests?status=pending&limit=' . WAND_LIST_LIMIT, $sent[0][0]);
        assertSame('GET', $sent[0][1]['method']);
        assertContains('x-app-key: ' . botAppKey(), $sent[0][1]['header']);
    });

    test('wandPendingFromBot says when the bot does not answer or fails', function () {
        withWandBot([false, 0], $sent);
        assertSame([null, 'Bot nie odpowiada.'], wandPendingFromBot());
        withWandBot(['{"message":"no"}', 403], $sent);
        assertSame([null, 'Bot odpowiedział błędem 403.'], wandPendingFromBot());
        unset($GLOBALS['SANAKAN_HTTP']);
    });

    test('wandRequestId and wandCharacterId take only what the bot can take', function () {
        assertSame('12', wandRequestId('12'));
        assertNull(wandRequestId('0'));
        assertNull(wandRequestId('12/../accept'));
        assertNull(wandRequestId(''));

        assertSame('', wandCharacterId('  '));
        assertSame('1000000005', wandCharacterId(' 1000000005 '));
        assertNull(wandCharacterId('1000000000'));
        assertNull(wandCharacterId('54861'));
        assertNull(wandCharacterId('1e10'));
        assertSame('9223372036854775807', wandCharacterId('9223372036854775807'));
    });

    test('wandDecide accepts and rejects in the name of the owner', function () {
        withWandBot(['{"id":7,"status":"accepted","cardId":55}', 200], $sent);
        [$ok, $request] = wandDecide('7', true, '123456789012345678', '1000000005', 'ignored');
        assertTrue($ok);
        assertSame(55, $request['cardId']);
        assertContains('/api/waifu/character-requests/7/accept', $sent[0][0]);
        assertSame('POST', $sent[0][1]['method']);
        assertSame(['by' => '123456789012345678', 'characterId' => '1000000005'], json_decode($sent[0][1]['content'], true));

        withWandBot(['{"id":7,"status":"rejected"}', 200], $sent);
        wandDecide('7', false, '123456789012345678', '1000000005', 'Brak opisu ąę');
        assertContains('/character-requests/7/reject', $sent[0][0]);
        assertSame(['by' => '123456789012345678', 'reason' => 'Brak opisu ąę'], json_decode($sent[0][1]['content'], true));
        unset($GLOBALS['SANAKAN_HTTP']);
    });

    test('wandDecide tells the bot\'s refusals apart', function () {
        withWandBot(['{"code":"closed","message":"x"}', 409], $sent);
        assertSame([false, 'To zgłoszenie jest już zamknięte, odśwież stronę.', 409], wandDecide('7', true, '1'));
        withWandBot(['{"code":"character_not_found"}', 404], $sent);
        assertSame(404, wandDecide('7', true, '1', '1000000099')[2]);
        withWandBot(['Command timed out', 504], $sent);
        assertSame(504, wandDecide('7', false, '1')[2]);
        withWandBot([false, 0], $sent);
        assertSame([false, 'Bot nie odpowiada.', 502], wandDecide('7', false, '1'));
        unset($GLOBALS['SANAKAN_HTTP']);
    });

    test('wandLabel names the request for the history', function () {
        assertSame('#4 Ala Nowak (Opowieść)', wandLabel(['id' => 4, 'name' => 'Ala Nowak', 'title' => 'Opowieść']));
        assertSame('#4 Ala', wandLabel(['id' => 4, 'name' => 'Ala']));
    });
