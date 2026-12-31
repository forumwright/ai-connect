@php
    use Forumwright\AiConnect\{Calls, SignIn\Ways};
    use Forumwright\View\Icons;
    $w = fn (string $key, array $with = []): string => __('ai-connect::owner.'.$key, $with);
    $root = \Forumwright\Support\SiteAddress::root();
@endphp
<x-filament-panels::page>
<div class="aica">
    @include('ai-connect::admin.style')
    <x-forumwright::admin.hero :hero="$hero" />
    @if ($quiet > 0)<p class="aica-tell" role="status">{{ Icons::svg('warning', 20) }}<span>{{ trans_choice('ai-connect::owner.quiet', $quiet, ['n' => $quiet]) }}</span></p>@endif

    <div class="aica-cols">
        <div class="aica-side">
            <section class="aica-card"><h3>{{ $w('who.title') }}</h3>
                @if ($mayRoles)<label class="aica-switch"><span><b>{{ $w('who.switch') }}</b><small>{{ $w('who.help') }}</small></span><input type="checkbox" role="switch" wire:model.live="everybody" aria-label="{{ $w('who.switch') }}"><i aria-hidden="true"></i></label>
                @else<p><b>{{ $w('who.switch') }}: {{ $on ? '✓' : '–' }}</b></p><small>{{ $w('who.not_you') }}</small>@endif
                @if ($some !== [])<p class="aica-tell">{{ Icons::svg('info', 20) }}<span>{{ $w('who.some', ['roles' => implode(', ', $some)]) }}</span></p>@endif
                @if ($toRoles !== null)<p class="aica-foot"><a class="aica-btn" href="{{ $toRoles }}">{{ $w('who.roles') }}</a></p>@endif
            </section>
            <section class="aica-card"><h3>{{ $w('apps.title') }}</h3><ul class="aica-list">
                @foreach ($n['apps'] as $app => $count)<li><span class="aica-sign is-{{ $app === 'others' ? 'wait' : 'ok' }}" aria-hidden="true">{{ Icons::svg($app === 'others' ? 'ai-connect:plug' : 'shield', 20) }}</span><span class="aica-grow"><b>{{ $w("apps.$app.0") }}</b><small>{{ $w("apps.$app.1") }}</small></span><b class="aica-n">{{ $say($count) }}</b></li>@endforeach
            </ul></section>
            <section class="aica-card"><h3>{{ $w('knows.title') }}</h3><p class="aica-mu">{{ $w('knows.help') }}</p><ul class="aica-list">
                @foreach (['talk' => ['chat', 'ok'], 'guides' => ['book', 'ok'], 'not' => ['lock', 'no']] as $what => [$icon, $state])<li><span class="aica-sign is-{{ $state }}" aria-hidden="true">{{ Icons::svg($icon, 20) }}</span><span class="aica-grow"><b>{{ $w("knows.$what.0") }}</b><small>{{ $w("knows.$what.1") }}</small></span></li>@endforeach
            </ul>
                @php $row = fn (array $p): string => $p['name'] ?? $w('knows.gone'); @endphp
                @if ($kept !== [])<h4>{{ $w('knows.out') }}</h4><p class="aica-mu">{{ $w('knows.out_help') }}</p><ul class="aica-list">
                    @foreach ($kept as $p)<li wire:key="kept-{{ $p['kind'] }}-{{ $p['id'] }}"><span class="aica-sign is-no" aria-hidden="true">{{ Icons::svg('eye-off', 20) }}</span><span class="aica-grow"><b><bdi>{{ $row($p) }}</bdi></b><small>{{ $w('knows.kinds.'.$p['kind']) }}</small></span><button type="button" class="aica-btn" wire:click="keep('{{ $p['kind'] }}', {{ $p['id'] }}, false)" aria-label="{{ $w('knows.let') }}: {{ $row($p) }}">{{ $w('knows.let') }}</button></li>@endforeach
                </ul>@endif
                <label class="aica-field"><b>{{ $w('knows.find') }}</b><input type="search" wire:model.live.debounce.300ms="find" autocomplete="off" maxlength="80"><small>{{ $w('knows.find_help') }}</small></label>
                <ul class="aica-list" role="status">
                    @foreach ($found as $p)<li wire:key="found-{{ $p['kind'] }}-{{ $p['id'] }}"><span class="aica-grow"><b><bdi>{{ $p['name'] }}</bdi></b><small>{{ $w('knows.kinds.'.$p['kind']) }}</small></span><button type="button" class="aica-btn" wire:click="keep('{{ $p['kind'] }}', {{ $p['id'] }}, true)" aria-label="{{ $w('knows.keep') }}: {{ $p['name'] }}">{{ $w('knows.keep') }}</button></li>@endforeach
                    @if ($found === [] && mb_strlen(trim($find)) > 1)<li class="aica-mu">{{ $w('knows.nothing') }}</li>@endif
                </ul></section>
        </div>
        <div class="aica-side">
            {{-- Asked from the owner's own browser, so that no server has to call itself. Without a cookie, as an app does it. --}}
            <section class="aica-card" x-data="{
                rows: [], busy: false, ran: false,
                server: {{ Js::from($server) }}, root: {{ Js::from($root) }},
                words: {{ Js::from(['https' => __('ai-connect::owner.host.https'), 'answers' => [$w('host.answers.0'), $w('host.answers.1', ['address' => $server])], 'key' => __('ai-connect::owner.host.key'), 'way' => [$w('host.way.0'), $w('host.way.1', ['address' => $root.'/.well-known/oauth-protected-resource/'.Ways::PATH])], 'broken' => $w('host.broken')]) }},
                ask(url, how) { return fetch(url, Object.assign({ credentials: 'omit', cache: 'no-store', redirect: 'manual' }, how || {})) },
                call(key) { return this.ask(this.server, { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' }, key ? { Authorization: 'Bearer hosting-check' } : {}), body: JSON.stringify({ jsonrpc: '2.0', id: 1, method: 'tools/list' }) }) },
                async json(url) { try { const r = await this.ask(url); return r.ok ? await r.json() : null } catch (e) { return null } },
                async go() {
                    this.busy = true;
                    const rows = [], say = (what, good, wait) => rows.push({ what: this.words[what][0], state: good ? 'ok' : (wait ? 'wait' : 'bad'), help: good ? '' : this.words[what][1] });
                    try {
                        const way = (r) => r.headers.get('WWW-Authenticate') || '', no = await this.call(false), wrong = await this.call(true);
                        say('https', this.server.startsWith('https://'));
                        const answers = no.status === 401 && way(no).includes('resource_metadata');
                        say('answers', answers);
                        if (answers) { say('key', wrong.status === 401 && way(wrong).includes('invalid_token')) }
                        const base = new URL(this.server), folder = base.origin + '/.well-known/', path = base.pathname;
                        const [a, b, c, d] = await Promise.all([this.json(folder + 'oauth-protected-resource' + path), this.json(folder + 'oauth-authorization-server' + path), this.json(this.server + '/.well-known/oauth-protected-resource'), this.json(this.server + '/.well-known/oauth-authorization-server')]);
                        const place = (j) => j !== null && j.resource === this.server, sign = (j) => j !== null && typeof j.token_endpoint === 'string';
                        say('way', place(a) && sign(b), place(c) && sign(d));
                    } catch (e) { rows.length = 0; rows.push({ what: this.words.broken, state: 'bad', help: '' }) }
                    this.rows = rows; this.busy = false; this.ran = true;
                },
            }"><h3>{{ $w('host.title') }}</h3><p class="aica-mu">{{ $w('host.help') }}</p>
                <ul class="aica-list" role="status"><template x-for="row in rows" x-bind:key="row.what"><li><span class="aica-sign" x-bind:class="'is-' + (row.state === 'bad' ? 'no' : row.state)" x-text="row.state === 'ok' ? '✓' : '!'" aria-hidden="true"></span><span class="aica-grow"><b x-text="row.what"></b><small x-show="row.help" x-text="row.help"></small></span></li></template></ul>
                <ul class="aica-list"><li><span class="aica-sign is-{{ $n['web'] === null ? 'wait' : 'ok' }}" aria-hidden="true">{{ $n['web'] === null ? '?' : '✓' }}</span><span class="aica-grow"><b>{{ $w($n['web'] === null ? 'host.not_came' : 'host.came') }}</b><small>{{ $n['web'] === null ? $w('host.came_help') : $n['web']->diffForHumans() }}</small></span></li></ul>
                <p class="aica-foot"><button type="button" class="aica-btn is-main" x-on:click="go()" x-bind:disabled="busy" x-text="busy ? {{ Js::from($w('host.busy')) }} : (ran ? {{ Js::from($w('host.again')) }} : {{ Js::from($w('host.do')) }})">{{ $w('host.do') }}</button></p>
            </section>
            <section class="aica-card"><h3>{{ $w('fails.title') }}</h3>
                @if ($n['refused'] === [])<p class="aica-mu">{{ $w('fails.none') }}</p>
                @else<p class="aica-mu">{{ $w('fails.help') }}</p><ul class="aica-list">@foreach ($n['refused'] as $why => $count)<li><span class="aica-grow">{{ $w("fails.why.$why") }}</span><b class="aica-n">{{ $say($count) }}</b></li>@endforeach</ul>@endif
            </section>
            <section class="aica-card"><h3>{{ $w('sees.title') }}</h3><ul class="aica-list">
                <li><span class="aica-sign is-ok" aria-hidden="true">{{ Icons::svg('eye', 20) }}</span><span class="aica-grow">{{ $w('sees.yes') }}</span></li>
                <li><span class="aica-sign is-no" aria-hidden="true">{{ Icons::svg('lock', 20) }}</span><span class="aica-grow">{{ $w('sees.no') }}</span></li>
                <li><span class="aica-sign" aria-hidden="true">{{ Icons::svg('clock', 20) }}</span><span class="aica-grow">{{ $w('sees.limit', ['minute' => $say(Calls::A_MINUTE), 'day' => $say(Calls::A_DAY)]) }}</span></li>
            </ul></section>
        </div>
    </div>
</div>
</x-filament-panels::page>
