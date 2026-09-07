@php
    use Illuminate\Support\Carbon;

    $biz = config('business');
    $primaryPhone = $biz['phones'][0] ?? '';
    $telHref = fn ($p) => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $p);
    $waHref = $biz['whatsapp'] ? 'https://wa.me/'.preg_replace('/\D/', '', $biz['whatsapp']) : null;
    $rupees = fn ($v) => $v === null ? null : '₹'.number_format((float) $v, 0);

    $price = $rupees($cylinderPrice);
    $deposit = $rupees($depositRate);
    $updated = $priceUpdatedAt ? Carbon::parse($priceUpdatedAt)->format('j M Y') : null;

    $segments = $biz['segments'];
    $segmentList = count($segments) > 1
        ? implode(', ', array_slice($segments, 0, -1)).' and '.end($segments)
        : ($segments[0] ?? '');
    $city = $biz['city'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $biz['name'] }} — {{ $biz['brand'] }} commercial LPG, {{ $city }}</title>
    <meta name="description" content="{{ $biz['distributor_line'] }}. Commercial LPG cylinders, standing refill schedules and priority delivery in {{ $biz['delivery_area'] }}.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,18..72,400;0,18..72,600;1,18..72,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --paper: #ffffff;
            --ink: #17140f;
            --ink-soft: #6b6357;
            --gold: #e8a020;
            --gold-deep: #b5761a;
            --red: #e11d2e;
            --red-deep: #b3121f;
            --haze: #fbf7ef;
            --rule: #e9dfca;
            --spectrum: linear-gradient(90deg, #e11d2e 0%, #f5a11e 34%, #37a64a 67%, #1c7fc4 100%);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; min-width: 0; }
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
        html, body { overflow-x: hidden; max-width: 100%; }
        svg { max-width: 100%; }
        h1, h2, h3, p, .rv, .use, .addr, .cv a { overflow-wrap: break-word; }
        body {
            font-family: "Archivo", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: var(--ink);
            background: var(--paper);
            font-size: 17px;
            line-height: 1.6;
            font-variant-numeric: tabular-nums;
            -webkit-font-smoothing: antialiased;
        }
        .wrap { width: 100%; max-width: 940px; margin: 0 auto; padding: 0 24px; }
        .board-col { min-width: 0; }
        .hero .wrap > div, .board, .board-col { min-width: 0; max-width: 100%; }
        h1, h2, h3, .serif { font-family: "Newsreader", Georgia, "Times New Roman", serif; font-weight: 600; letter-spacing: -0.01em; }

        a { color: inherit; text-decoration: none; }
        .link-u { text-decoration: underline; text-decoration-color: var(--gold); text-underline-offset: 3px; text-decoration-thickness: 1.5px; }
        .link-u:hover { text-decoration-color: var(--ink); }

        .btn {
            display: inline-flex; align-items: center; gap: 9px;
            font-family: "Archivo", sans-serif; font-weight: 600; font-size: 16px;
            padding: 14px 24px; border: 1.5px solid var(--ink);
            background: var(--paper); color: var(--ink);
            transition: background .14s ease, color .14s ease;
        }
        .btn:hover { background: var(--ink); color: var(--paper); }
        .btn-red { background: var(--red); border-color: var(--red); color: #fff; }
        .btn-red:hover { background: var(--red-deep); border-color: var(--red-deep); color: #fff; }

        /* masthead */
        .masthead { border-bottom: 1px solid var(--rule); }
        .masthead .wrap { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding-block: 18px; }
        .mark { display: flex; align-items: center; gap: 13px; }
        .mark svg { width: 37px; height: 44px; flex: none; }
        .mark .name { font-family: "Newsreader", serif; font-weight: 600; font-size: 21px; line-height: 1.05; }
        .mark .role { font-size: 12.5px; color: var(--ink-soft); letter-spacing: 0.01em; }
        .masthead .call { font-weight: 600; font-size: 15px; border-bottom: 2px solid var(--gold); padding-bottom: 2px; }
        .masthead .call:hover { border-color: var(--ink); }

        /* hero */
        .hero .wrap { padding-top: 64px; padding-bottom: 56px; display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 48px; align-items: start; }
        .hero h1 { font-size: clamp(33px, 5.4vw, 52px); line-height: 1.08; }
        .hero p.stand { margin-top: 20px; font-size: 19px; color: var(--ink-soft); max-width: 40ch; }
        .hero .actions { margin-top: 30px; display: flex; flex-wrap: wrap; gap: 12px; }
        .spectrum-rule { height: 3px; background: var(--spectrum); margin-top: 40px; }
        .hero .serving { margin-top: 16px; font-size: 15.5px; color: var(--ink-soft); }

        /* rate board — the one bold element */
        .board {
            position: relative; overflow: hidden;
            background: var(--ink); color: #f7f2e8;
            border: 1.5px solid var(--gold);
            padding: 26px 30px 26px;
        }
        .board-note {
            margin-top: 16px; display: grid; gap: 8px;
            font-size: 15px; color: var(--ink-soft);
        }
        .board-note div { display: flex; justify-content: space-between; border-top: 1px solid var(--rule); padding-top: 8px; }
        .board-note .bn-k { color: var(--ink-soft); }
        .board-note .bn-v { color: var(--ink); font-weight: 500; }
        .board::after {
            content: ""; position: absolute; top: -30px; right: -30px;
            width: 52px; height: 52px; background: var(--gold); transform: rotate(45deg);
        }
        .board .cap { font-family: "Newsreader", serif; font-style: italic; font-size: 17px; color: var(--gold); }
        .board .big { font-family: "Newsreader", serif; font-weight: 600; font-size: 60px; line-height: 1; margin-top: 6px; }
        .board .per { font-size: 15px; color: #c9c0ac; }
        .board .rows { margin-top: 20px; border-top: 1px solid #3a352b; padding-top: 16px; display: grid; gap: 11px; }
        .board .rows div { display: flex; flex-wrap: wrap; gap: 4px 14px; justify-content: space-between; font-size: 15.5px; }
        .board .rows .k { color: #c9c0ac; }
        .board .rows .v { font-weight: 600; }
        .board .upd { margin-top: 18px; font-family: "Newsreader", serif; font-style: italic; font-size: 14.5px; color: #a49a85; }
        .board.no-price .big { font-size: 34px; }

        /* ledger sections */
        section { padding-block: 52px; border-top: 1px solid var(--rule); }
        section h2 { font-size: clamp(23px, 3.4vw, 30px); }
        section > .wrap > .intro { margin-top: 8px; color: var(--ink-soft); max-width: 54ch; }
        .ledger { margin-top: 26px; }
        .row {
            display: grid; grid-template-columns: 200px 1fr; gap: 28px;
            padding: 20px 0; border-top: 1px solid var(--rule);
        }
        .row:last-child { border-bottom: 1px solid var(--rule); }
        .row .rk { font-family: "Newsreader", serif; font-weight: 600; font-size: 20px; }
        .row .rk .glyph { color: var(--gold-deep); margin-right: 8px; }
        .row .rv { color: var(--ink-soft); padding-top: 2px; }
        .row .rv b { color: var(--ink); font-weight: 600; }

        /* cylinder sizes */
        .sizes { margin-top: 26px; }
        .srow {
            display: grid; grid-template-columns: 64px 130px 1fr; gap: 22px; align-items: center;
            padding: 16px 0; border-top: 1px solid var(--rule);
        }
        .srow:last-child { border-bottom: 1px solid var(--rule); }
        .srow svg { display: block; justify-self: center; }
        .srow .kg { font-family: "Newsreader", serif; font-weight: 600; font-size: 22px; }
        .srow .use { color: var(--ink-soft); font-size: 15.5px; }

        /* accessories table */
        table.acc { width: 100%; border-collapse: collapse; margin-top: 24px; }
        table.acc th, table.acc td { text-align: left; padding: 13px 0; border-top: 1px solid var(--rule); font-size: 16px; }
        table.acc tr:last-child td { border-bottom: 1px solid var(--rule); }
        table.acc th { font-family: "Archivo", sans-serif; font-weight: 600; font-size: 13.5px; color: var(--ink-soft); }
        table.acc td.p { text-align: right; font-weight: 600; white-space: nowrap; }
        table.acc th:last-child { text-align: right; }

        /* contact */
        .contact-grid { margin-top: 26px; display: grid; grid-template-columns: 1.05fr 0.95fr; gap: 44px; }
        .contact-grid .addr { font-family: "Newsreader", serif; font-style: italic; font-size: 20px; line-height: 1.5; }
        .contact-grid .who { margin-top: 18px; font-style: normal; font-family: "Archivo", sans-serif; font-size: 15.5px; color: var(--ink-soft); }
        .contact-grid .who b { color: var(--ink); font-weight: 600; }
        .cline { display: flex; gap: 12px; padding: 12px 0; border-top: 1px solid var(--rule); font-size: 16px; }
        .cline:first-of-type { border-top: 0; }
        .cline .cl { width: 92px; flex: none; color: var(--ink-soft); font-size: 14.5px; padding-top: 1px; }
        .cline .cv { font-weight: 500; }
        .cline .cv span { display: block; }

        .strip { background: var(--haze); border-top: 1px solid var(--rule); }
        .strip .wrap { padding-block: 34px; display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 14px; }
        .strip .s-h { font-family: "Newsreader", serif; font-weight: 600; font-size: 24px; }
        .strip .s-p { color: var(--ink-soft); margin-top: 2px; font-size: 15.5px; }

        footer { border-top: 1px solid var(--rule); }
        footer .wrap { padding-block: 24px; display: flex; flex-wrap: wrap; gap: 8px 20px; justify-content: space-between; color: var(--ink-soft); font-size: 14px; }

        @media (prefers-reduced-motion: no-preference) {
            .board { animation: rise .5s cubic-bezier(.2,.7,.3,1) both; }
            @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
        }
        @media (max-width: 900px) {
            .hero .wrap { grid-template-columns: 1fr; gap: 36px; padding-top: 44px; }
            .contact-grid { grid-template-columns: 1fr; gap: 30px; }
            .row { grid-template-columns: 1fr; gap: 6px; padding: 16px 0; }
            .board-col { max-width: 460px; }
        }
        @media (max-width: 560px) {
            body { font-size: 16px; }
            .wrap { padding: 0 18px; }
            .masthead .wrap { flex-direction: column; align-items: flex-start; gap: 10px; }
            .srow { grid-template-columns: 44px 1fr; row-gap: 2px; }
            .srow .use { grid-column: 2 / -1; }
            .board .big { font-size: clamp(36px, 12vw, 52px); }
            table.acc th, table.acc td { font-size: 15px; }
        }
    </style>
</head>
<body>
    @php
        $flame = '<svg viewBox="0 0 40 48" aria-hidden="true"><defs><linearGradient id="fl" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e11d2e"/><stop offset="0.4" stop-color="#f5a11e"/><stop offset="0.72" stop-color="#37a64a"/><stop offset="1" stop-color="#1c7fc4"/></linearGradient></defs><path fill="url(#fl)" d="M21 1c1 7-4 10-7 15-2 3-3 7-1 11 1-4 3-6 6-8-1 6 2 8 2 13 0 4-3 7-7 7 8 3 17-2 18-11 1-7-3-11-6-16-2-3-3-6-1-10-3 1-5 3-6 6-1-8 5-12 6-19-2 1-4 2-5 4C13 8 18 5 21 1Z"/></svg>';
    @endphp

    <div class="masthead">
        <div class="wrap">
            <div class="mark">
                {!! $flame !!}
                <div>
                    <div class="name">{{ $biz['name'] }}</div>
                    <div class="role">{{ $biz['distributor_line'] }}</div>
                </div>
            </div>
            @if($primaryPhone)
                <a class="call" href="{{ $telHref($primaryPhone) }}">Call {{ $primaryPhone }}</a>
            @endif
        </div>
    </div>

    <div class="hero">
        <div class="wrap">
            <div>
                <h1>{{ $biz['tagline'] }}.</h1>
                <p class="stand">We keep {{ $biz['delivery_area'] }} supplied with {{ $biz['brand'] }} cylinders — one call opens an account, and we deliver the same day.</p>
                <div class="actions">
                    @if($primaryPhone)
                        <a class="btn btn-red" href="{{ $telHref($primaryPhone) }}">Call to open an account</a>
                    @endif
                    @if($waHref)
                        <a class="btn" href="{{ $waHref }}" target="_blank" rel="noopener">Message on WhatsApp</a>
                    @endif
                </div>
                <div class="spectrum-rule"></div>
                @if($segmentList)
                    <p class="serving">For {{ $segmentList }}@if($city !== 'your town') across {{ $city }}@endif.</p>
                @endif
            </div>

            <div class="board-col">
            <div class="board {{ $price ? '' : 'no-price' }}">
                <div class="cap">Today's cylinder rate</div>
                @if($price)
                    <div class="big">{{ $price }}</div>
                    <div class="per">per cylinder, on empty return</div>
                    <div class="rows">
                        <div><span class="k">Refundable deposit</span><span class="v">{{ $deposit ?? 'On call' }} / cylinder</span></div>
                        <div><span class="k">New account</span><span class="v">{{ ($cylinderPrice !== null && $depositRate !== null) ? $rupees((float) $cylinderPrice + (float) $depositRate) : 'On call' }}</span></div>
                    </div>
                    @if($updated)<div class="upd">Rate updated {{ $updated }}</div>@endif
                @else
                    <div class="big">Rates on call</div>
                    <div class="per">Ask for the day's {{ $biz['brand'] }} commercial rate.</div>
                    <div class="rows">
                        @if($primaryPhone)<div><span class="k">Phone</span><span class="v">{{ $primaryPhone }}</span></div>@endif
                        @if($biz['office_phone'])<div><span class="k">Office</span><span class="v">{{ $biz['office_phone'] }}</span></div>@endif
                    </div>
                @endif
            </div>

            @if($biz['phones'] || $biz['office_phone'])
            <div class="board-note">
                @foreach($biz['phones'] as $p)
                    <div><span class="bn-k">{{ $loop->first ? 'Orders & WhatsApp' : '' }}</span><a class="bn-v" href="{{ $telHref($p) }}">{{ $p }}</a></div>
                @endforeach
                @if($biz['office_phone'])
                    <div><span class="bn-k">Office</span><a class="bn-v" href="{{ $telHref($biz['office_phone']) }}">{{ $biz['office_phone'] }}</a></div>
                @endif
            </div>
            @endif
            </div>
        </div>
    </div>

    <section>
        <div class="wrap">
            <h2>What an account gives you</h2>
            <p class="intro">Register your establishment once. After that a single message keeps the gas coming.</p>
            <div class="ledger">
                <div class="row">
                    <div class="rk">Priority delivery</div>
                    <div class="rv">Same-day drops within <b>{{ $biz['delivery_area'] }}</b>. Our staff carry the cylinders to your bank and connect them if you want.</div>
                </div>
                <div class="row">
                    <div class="rk">Standing schedule</div>
                    <div class="rv">Set a weekly or monthly refill count and we arrive without a reminder. Change it any time by phone.</div>
                </div>
                <div class="row">
                    <div class="rk">One monthly bill</div>
                    <div class="rv">Every delivery and empty return recorded against your account, closed into a single <b>GST invoice</b> each month.</div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <h2>Opening an account</h2>
            <p class="intro">A one-time refundable deposit for every cylinder you hold, then gas at the day's rate on each refill.</p>
            <div class="ledger">
                <div class="row">
                    <div class="rk"><span class="glyph">₹</span>Deposit</div>
                    <div class="rv">{{ $deposit ? 'Currently '.$deposit : 'Set on the day' }} per cylinder in your custody. Returned in full when you close the account and hand back the empties.</div>
                </div>
                <div class="row">
                    <div class="rk"><span class="glyph">▪</span>First fill</div>
                    <div class="rv">{{ $price ? 'Currently '.$price : 'The day\'s rate' }} per cylinder, charged at the {{ $biz['brand'] }} commercial rate on the delivery date.</div>
                </div>
                <div class="row">
                    <div class="rk"><span class="glyph">↺</span>Every refill after</div>
                    <div class="rv">Only the gas — empties out, full in. The deposit is paid once and stays on your account.</div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <h2>Cylinder sizes we stock</h2>
            <p class="intro">The full {{ $biz['brand'] }} commercial range. Staff confirm what's on the shelf when you call.</p>
            <div class="sizes">
                @foreach($biz['cylinder_sizes'] as $i => $c)
                    @php $h = 20 + $i * 8; @endphp
                    <div class="srow">
                        <svg width="30" height="{{ $h + 8 }}" viewBox="0 0 30 {{ $h + 8 }}" aria-hidden="true">
                            <rect x="12" y="0" width="6" height="6" rx="2" fill="#b3121f"/>
                            <rect x="4" y="6" width="22" height="{{ $h }}" rx="7" fill="#e11d2e"/>
                        </svg>
                        <div class="kg">{{ $c['size'] }}</div>
                        <div class="use">{{ $c['use'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if($accessories->isNotEmpty())
    <section>
        <div class="wrap">
            <h2>Regulators &amp; fittings</h2>
            <p class="intro">Commercial-grade parts, added to any delivery.</p>
            <table class="acc">
                <thead><tr><th>Item</th><th>Sold by</th><th>Price</th></tr></thead>
                <tbody>
                @foreach($accessories as $a)
                    <tr>
                        <td>{{ $a->name }}</td>
                        <td>{{ $a->unit ?: 'piece' }}</td>
                        <td class="p">{{ $a->price !== null ? '₹'.number_format((float) $a->price, 0) : 'On call' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    <section>
        <div class="wrap">
            <h2>Safety on your premises</h2>
            <p class="intro">What keeps a commercial LPG bank compliant and free of incidents.</p>
            <div class="ledger">
                <div class="row">
                    <div class="rk">Keep the bank outside</div>
                    <div class="rv">Cylinders stand in a shaded, ventilated, restricted area away from the cooking line and any drain or pit.</div>
                </div>
                <div class="row">
                    <div class="rk">Check hoses monthly</div>
                    <div class="rv">Use ISI commercial regulators and armoured hoses. Replace hoses every two years, sooner if you see cracks.</div>
                </div>
                <div class="row">
                    <div class="rk">Close valves at night</div>
                    <div class="rv">Shut every cylinder valve at close of business, not only the appliance taps.</div>
                </div>
                <div class="row">
                    <div class="rk">If you smell gas</div>
                    <div class="rv">No flames, no switches. Clear the area, shut the bank, and call us — we will send someone.</div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <h2>Where to reach us</h2>
            <div class="contact-grid">
                <div>
                    @if($biz['address_lines'])
                        <div class="addr">
                            @foreach($biz['address_lines'] as $l){{ $l }}@if(!$loop->last)<br>@endif @endforeach
                        </div>
                    @endif
                    <div class="who">
                        @if($biz['branch_head'])Branch Head <b>{{ $biz['branch_head'] }}</b> — {{ $biz['branch_head_title'] }}.<br>@endif
                        {{ $biz['hours'] }}.
                    </div>
                    @if($biz['map_url'])
                        <p style="margin-top:14px"><a class="link-u" href="{{ $biz['map_url'] }}" target="_blank" rel="noopener">Open in maps</a></p>
                    @endif
                </div>
                <div>
                    @if($biz['phones'])
                    <div class="cline">
                        <span class="cl">Phone</span>
                        <span class="cv">
                            @foreach($biz['phones'] as $p)<span><a href="{{ $telHref($p) }}">{{ $p }}</a></span>@endforeach
                        </span>
                    </div>
                    @endif
                    @if($biz['office_phone'])
                    <div class="cline">
                        <span class="cl">Office</span>
                        <span class="cv"><a href="{{ $telHref($biz['office_phone']) }}">{{ $biz['office_phone'] }}</a></span>
                    </div>
                    @endif
                    @if($waHref)
                    <div class="cline">
                        <span class="cl">WhatsApp</span>
                        <span class="cv"><a href="{{ $waHref }}" target="_blank" rel="noopener">{{ $primaryPhone ?: 'Message us' }}</a></span>
                    </div>
                    @endif
                    @if($biz['emails'])
                    <div class="cline">
                        <span class="cl">Email</span>
                        <span class="cv">
                            @foreach($biz['emails'] as $e)<span><a href="mailto:{{ $e }}">{{ $e }}</a></span>@endforeach
                        </span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="strip">
        <div class="wrap">
            <div>
                <div class="s-h">Running low on the line?</div>
                <div class="s-p">Call before {{ \Illuminate\Support\Str::of($biz['hours'])->afterLast(' to ')->trim() ?: 'close' }} for same-day delivery.</div>
            </div>
            @if($primaryPhone)
                <a class="btn btn-red" href="{{ $telHref($primaryPhone) }}">Call {{ $primaryPhone }}</a>
            @elseif($waHref)
                <a class="btn btn-red" href="{{ $waHref }}" target="_blank" rel="noopener">Message on WhatsApp</a>
            @endif
        </div>
    </div>

    <footer>
        <div class="wrap">
            <span>© {{ date('Y') }} {{ $biz['name'] }} · {{ $biz['distributor_line'] }}@if(!empty($biz['gst'])) · GSTIN {{ $biz['gst'] }}@endif</span>
            <a class="link-u" href="{{ url('/admin') }}">Staff login</a>
        </div>
    </footer>
</body>
</html>
