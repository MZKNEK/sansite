<?php
    // The magic wand's requests of made-up characters, kept by the bot (api/waifu/character-requests,
    // the site's key with Sansite rights): the panel lists the waiting ones and accepts or rejects them
    // in the owner's name. A character from Shinden never waits, the bot gives its card at once.
    require_once __DIR__ . '/auth.php';

    const WAND_REASON_LENGTH = 300;
    const WAND_LIST_LIMIT = 100;
    // the bot gives made-up characters ids above this one
    const WAND_CUSTOM_START = 1000000000;

    // one request to api/waifu/<path>; [answer as an array or null, status], status 0 without an answer
    function wandBot($method, $path, $body = null, $timeout = 6)
    {
        $lines = ['Accept: application/json', 'x-app-key: ' . botAppKey()];
        $options = ['method' => $method, 'timeout' => $timeout, 'ignore_errors' => true];
        if ($body !== null) {
            $lines[] = 'Content-Type: application/json';
            $options['content'] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }
        $options['header'] = implode("\r\n", $lines);

        [$json, $status] = httpRaw(botApiBase() . '/api/waifu/' . $path, $options);
        $data = $json === false ? null : json_decode((string)$json, true, 512, JSON_BIGINT_AS_STRING);

        return [is_array($data) ? $data : null, $status];
    }

    // the waiting requests, the oldest first: [list, null] or [null, what went wrong]
    function wandPending()
    {
        if (botAppKey() === '')
            return [null, 'Strona nie ma klucza do API bota (BOT_APP_KEY).'];

        return wandPendingFromBot();
    }

    function wandPendingFromBot()
    {
        // short, the panel waits for it while it opens
        [$data, $status] = wandBot('GET', 'character-requests?status=pending&limit=' . WAND_LIST_LIMIT, null, 4);
        if ($status !== 200 || !is_array($data))
            return [null, $status === 0 ? 'Bot nie odpowiada.' : 'Bot odpowiedział błędem ' . $status . '.'];

        $list = array_values(array_filter($data, 'is_array'));
        usort($list, function ($a, $b) { return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0); });

        return [$list, null];
    }

    // the number of a request as the panel sends it, null for anything else
    function wandRequestId($value)
    {
        $value = (string)$value;

        return preg_match('/^[1-9]\d{0,18}$/', $value) ? $value : null;
    }

    // an existing made-up character to put the card under, '' for none, null when it is not one
    function wandCharacterId($value)
    {
        $value = trim((string)$value);
        if ($value === '')
            return '';

        return preg_match('/^\d{10,19}$/', $value) && strcmp(str_pad($value, 19, '0', STR_PAD_LEFT), str_pad((string)WAND_CUSTOM_START, 19, '0', STR_PAD_LEFT)) > 0
            ? $value : null;
    }

    // accepts ($accept) or rejects a request in the name of the account $by: [true, the request] or [false, message, status]
    function wandDecide($id, $accept, $by, $characterId = '', $reason = '')
    {
        $body = ['by' => (string)$by];
        if ($accept && $characterId !== '')
            $body['characterId'] = $characterId;
        if (!$accept && $reason !== '')
            $body['reason'] = $reason;

        [$data, $status] = wandBot('POST', 'character-requests/' . $id . '/' . ($accept ? 'accept' : 'reject'), $body, 35);
        if ($status === 200 && is_array($data))
            return [true, $data];

        $code = is_array($data) ? (string)($data['code'] ?? '') : '';
        $messages = [
            'not_found' => ['Tego zgłoszenia już nie ma, odśwież stronę.', 404],
            'closed' => ['To zgłoszenie jest już zamknięte, odśwież stronę.', 409],
            'no_profile' => ['Gracz nie ma już profilu w grze; zgłoszenie można tylko odrzucić.', 409],
            'bad_character' => ['Podane id nie należy do wymyślonej postaci.', 400],
            'character_not_found' => ['Nie ma wymyślonej postaci o tym id.', 404],
        ];
        if (isset($messages[$code]))
            return [false, $messages[$code][0], $messages[$code][1]];
        if ($status === 504)
            return [false, 'Bot nie zdążył odpowiedzieć; decyzja może się jeszcze wykonać, odśwież stronę za chwilę.', 504];
        if ($status === 503)
            return [false, 'Kolejka bota jest pełna, spróbuj za chwilę.', 503];

        return [false, $status === 0 ? 'Bot nie odpowiada.' : 'Bot odpowiedział błędem ' . $status . '.', 502];
    }

    // what the request asks for, as the panel's history writes it
    function wandLabel(array $request)
    {
        $name = (string)($request['name'] ?? '');
        $title = (string)($request['title'] ?? '');

        return '#' . ($request['id'] ?? '?') . ' ' . $name . ($title !== '' ? ' (' . $title . ')' : '');
    }
