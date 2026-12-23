<?php
    // The magic wand's requests of made-up characters waiting for the owner (inc/wands.php).
    // A view of admin/index.php, included where it stands, with its variables.
?>
      <h2 class="panel-section" data-section="rozgi" data-label="Rózgi"<?=$wandRequests ? ' data-count="' . count($wandRequests) . '"' : ''?>>Rózgi</h2>

      <section class="card wide requests" data-state="<?=$wandError !== null ? 'bad' : ($wandRequests ? 'warn' : 'ok')?>" data-sum="<?=e($wandError !== null ? 'błąd' : (string)count($wandRequests))?>">
        <h2><i>R</i>Zgłoszenia postaci</h2>
        <p class="hint">Wymyślone postacie, na które gracze zużyli magiczną rózgę (postać z Shindena bot tworzy od razu). Przyjęcie daje graczowi kartę, odrzucenie oddaje mu rózgę; gracz dostaje PW od bota.</p>
<?php if ($wandError !== null): ?>
        <p><b class="warn"><?=e($wandError)?></b></p>
<?php elseif (!$wandRequests): ?>
        <p class="muted">Nie ma czekających zgłoszeń.</p>
<?php else: ?>
        <ul class="people">
<?php foreach ($wandRequests as $request):
        $requestId = (string)($request['id'] ?? '');
        $characterId = (string)($request['characterId'] ?? '0');
        $link = (string)($request['link'] ?? '');
        $safeLink = preg_match('~^https?://~i', $link) ? $link : '';
        $created = strtotime((string)($request['createdAt'] ?? ''));
?>
          <li>
            <?=accountCell((string)($request['userId'] ?? ''), $logins)?>
            <span class="note">#<?=e($requestId)?> <b><?=e((string)($request['name'] ?? ''))?></b> (<?=e((string)($request['title'] ?? ''))?>)<?=$characterId !== '0' ? ' &middot; kolejna karta postaci <code>' . e($characterId) . '</code>' : ''?></span>
<?php if ($safeLink !== ''): ?>
            <a href="<?=e($safeLink)?>" target="_blank" rel="noopener noreferrer nofollow">opis postaci</a>
<?php endif; ?>
<?php if ($created): ?>
            <span class="muted"><?=e(ago($created))?></span>
<?php endif; ?>
            <form class="grant" data-action="wand-accept">
              <input type="hidden" name="request" value="<?=e($requestId)?>" />
<?php if ($characterId === '0'): ?>
              <input type="text" class="field" name="character" inputmode="numeric" pattern="\d{10,19}" placeholder="Id istniejącej postaci (opcjonalnie)" aria-label="Id istniejącej wymyślonej postaci" />
<?php endif; ?>
              <button type="submit" class="admin-btn small">Przyjmij</button>
            </form>
            <form class="grant" data-action="wand-reject">
              <input type="hidden" name="request" value="<?=e($requestId)?>" />
              <input type="text" class="field" name="reason" maxlength="<?=WAND_REASON_LENGTH?>" placeholder="Powód (opcjonalnie)" aria-label="Powód odrzucenia" />
              <button type="submit" class="admin-btn small danger">Odrzuć</button>
            </form>
          </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </section>
