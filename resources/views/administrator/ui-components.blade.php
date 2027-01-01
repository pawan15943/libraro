@extends('layouts.admin')

@section('title', 'UI Components')
@section('ax_hide_head', '1')

@section('content')
@php
    $brand = [
        ['Navy', '--ax-navy', '#18225F'], ['Navy 700', '--ax-navy-700', '#25317A'], ['Navy 100', '--ax-navy-100', '#E6E8F6'], ['Navy 50', '--ax-navy-50', '#F3F4FB'],
        ['Teal', '--ax-teal', '#34939F'], ['Teal 700', '--ax-teal-700', '#277680'], ['Teal 100', '--ax-teal-100', '#DCF0F2'], ['Teal 50', '--ax-teal-50', '#EEF8F9'],
    ];
    $neutrals = [['Ink', '--ax-ink', '#0F172A'], ['Ink 2', '--ax-ink-2', '#334155'], ['Muted', '--ax-muted', '#64748B'], ['Subtle', '--ax-subtle', '#94A3B8'], ['Line', '--ax-line', '#E5E8F0'], ['Background', '--ax-bg', '#F5F6FA']];
    $tones = [['green', 'Money in · success'], ['amber', 'Pending · warning'], ['red', 'Money out · danger'], ['blue', 'Info'], ['navy', 'Brand · neutral'], ['teal', 'Brand accent']];
    $grads = [['--ax-grad-brand', 'Brand (navy → teal)'], ['--ax-grad-brand-h', 'Brand horizontal'], ['--ax-grad-soft', 'Soft tint'], ['--ax-grad-mist', 'Mist'], ['--ax-grad-teal', 'Teal']];
    $icons = ['layout-dashboard','building-2','users','user-plus','user-check','credit-card','wallet','indian-rupee','receipt','headset','phone','phone-call','bell','mail','message-square','calendar','calendar-clock','clock','hourglass','chart-column','chart-line','chart-pie','trending-up','trending-down','settings','shield','key-round','lock','search','filter','plus','pencil','trash-2','eye','download','upload','refresh-cw','check','x','circle-check','circle-x','triangle-alert','info','sparkles','star','layers','package','globe','pen-line','file-text','video','image','link','external-link','log-out','menu','ellipsis','arrow-right','chevron-right','chevron-down'];
    $sections = ['Foundations' => 'foundations', 'Icons' => 'icons', 'Buttons' => 'buttons', 'Badges' => 'badges', 'Cards & KPIs' => 'cards', 'Alerts' => 'alerts', 'Forms' => 'forms', 'Navigation' => 'navigation', 'Data' => 'data', 'Feedback' => 'feedback', 'Motion' => 'motion'];
@endphp

<x-admin.page-head title="UI Components" subtitle="Libraro admin design system — tokens and reusable building blocks. Copy the snippet under each example." :crumbs="['Dashboard' => route('home'), 'UI Components' => route('admin.ui.components')]">
    <x-slot:actions>
        <x-admin.badge tone="teal" icon="component">{{ count(glob(resource_path('views/components/admin/*.blade.php'))) }} components</x-admin.badge>
        <x-admin.badge tone="navy" icon="blocks">8px grid</x-admin.badge>
    </x-slot:actions>
</x-admin.page-head>

<div class="ds">
    <div class="ds-toc ax-card" role="navigation" aria-label="On this page">
        <p class="ax-caption" style="padding:0 8px 8px">On this page</p>
        @foreach($sections as $label => $id)
            <a href="#ds-{{ $id }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="ds-main">

        {{-- FOUNDATIONS --}}
        <section id="ds-foundations" class="ds-sec">
            <h2 class="ax-h2">Foundations</h2>
            <p class="ax-small">Logo navy + teal with light tints in gradients. Four behaviour tones carry meaning — never use them for decoration.</p>

            <x-admin.card title="Brand colours">
                <div class="ds-swatches">
                    @foreach($brand as [$n, $v, $hex])
                        <button type="button" class="ds-sw" data-copy="var({{ $v }})"><span style="background:var({{ $v }})"></span><b>{{ $n }}</b><code>{{ $hex }}</code></button>
                    @endforeach
                </div>
                <hr class="ax-divider">
                <div class="ds-swatches">
                    @foreach($neutrals as [$n, $v, $hex])
                        <button type="button" class="ds-sw" data-copy="var({{ $v }})"><span style="background:var({{ $v }})"></span><b>{{ $n }}</b><code>{{ $hex }}</code></button>
                    @endforeach
                </div>
            </x-admin.card>

            <div class="ax-grid ax-grid-2">
                <x-admin.card title="Gradients">
                    <div class="ax-stack">
                        @foreach($grads as [$v, $n])
                            <button type="button" class="ds-grad" data-copy="var({{ $v }})" style="background:var({{ $v }})"><span>{{ $n }}</span><code>{{ $v }}</code></button>
                        @endforeach
                    </div>
                </x-admin.card>
                <x-admin.card title="Behaviour tones">
                    <div class="ax-stack">
                        @foreach($tones as [$t, $use])
                            <div class="ax-row" style="justify-content:space-between">
                                <span class="ax-row"><span class="ax-tile ax-tile--sm ax-tone-{{ $t }}"><x-admin.icon name="circle-dot" /></span><b class="ax-ink" style="font-weight:600">{{ ucfirst($t) }}</b></span>
                                <span class="ax-small">{{ $use }}</span>
                                <code class="ds-inline">.ax-tone-{{ $t }}</code>
                            </div>
                        @endforeach
                    </div>
                </x-admin.card>
            </div>

            <x-admin.card title="Type scale" subtitle="Outfit for headings & numbers · Plus Jakarta Sans for text">
                <div class="ds-type">
                    <div><code>.ax-display</code><span class="ax-small">32/40 · 24 on mobile</span><p class="ax-display">Libraro admin</p></div>
                    <div><code>.ax-h1</code><span class="ax-small">24/32 · 20 on mobile</span><p class="ax-h1">Page title</p></div>
                    <div><code>.ax-h2</code><span class="ax-small">20/28</span><p class="ax-h2">Section heading</p></div>
                    <div><code>.ax-h3</code><span class="ax-small">16/24</span><p class="ax-h3">Card title</p></div>
                    <div><code>.ax-body</code><span class="ax-small">14/24</span><p class="ax-body">Body text for paragraphs, table cells and form values.</p></div>
                    <div><code>.ax-small</code><span class="ax-small">13/20</span><p class="ax-small">Helper and secondary text.</p></div>
                    <div><code>.ax-caption</code><span class="ax-small">12/16 uppercase</span><p class="ax-caption">Label · overline</p></div>
                    <div><code>.ax-stat__value</code><span class="ax-small">28/32 tabular</span><p class="ax-stat__value">₹1,24,560</p></div>
                </div>
            </x-admin.card>

            <x-admin.card title="Spacing — 8px grid" subtitle="Use the tokens, not raw pixels">
                <div class="ds-space">
                    @foreach([['--s-half', 4], ['--s-1', 8], ['--s-2', 16], ['--s-3', 24], ['--s-4', 32], ['--s-5', 40], ['--s-6', 48], ['--s-8', 64]] as [$v, $px])
                        <div><span style="width:{{ $px }}px"></span><code>{{ $v }}</code><span class="ax-small">{{ $px }}px</span></div>
                    @endforeach
                </div>
                <hr class="ax-divider">
                <div class="ax-row" style="gap:16px">
                    @foreach([['--r-1', 8], ['--r-2', 12], ['--r-3', 16], ['--r-4', 24], ['--r-pill', 999]] as [$v, $r])
                        <div class="ds-radius" style="border-radius:var({{ $v }})"><code>{{ $v }}</code></div>
                    @endforeach
                    @foreach(['--sh-xs', '--sh-sm', '--sh-md', '--sh-lg'] as $v)
                        <div class="ds-radius" style="box-shadow:var({{ $v }});border-color:transparent"><code>{{ $v }}</code></div>
                    @endforeach
                </div>
            </x-admin.card>
        </section>

        {{-- ICONS --}}
        <section id="ds-icons" class="ds-sec">
            <h2 class="ax-h2">Icons</h2>
            <p class="ax-small">Lucide line icons (ISC licence), served from one cached sprite. Click an icon to copy its tag. Sizes: sm 16 · default 20 · lg 24 · xl 32.</p>
            <x-admin.card>
                <div class="ds-icons">
                    @foreach($icons as $ic)
                        <button type="button" class="ds-icon" data-copy='<x-admin.icon name="{{ $ic }}" />' title="{{ $ic }}"><x-admin.icon :name="$ic" size="lg" /><span>{{ $ic }}</span></button>
                    @endforeach
                </div>
                <x-slot:footer>
                    <span class="ax-small">Need another one? Add its name to the list in the sprite (public/img/admin-icons.svg) — every name from lucide.dev works.</span>
                </x-slot:footer>
            </x-admin.card>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.icon name="users" /&gt;
&lt;x-admin.icon name="bell" size="sm" class="ax-muted" /&gt;</code></pre>@endverbatim
        </section>

        {{-- BUTTONS --}}
        <section id="ds-buttons" class="ds-sec">
            <h2 class="ax-h2">Buttons</h2>
            <p class="ax-small">One primary action per view. Heights 32 / 40 / 48 on the grid; ripple + press feedback built in.</p>
            <x-admin.card>
                <div class="ax-stack">
                    <div class="ax-row">
                        <x-admin.button icon="plus">Primary</x-admin.button>
                        <x-admin.button variant="teal" icon="send">Teal</x-admin.button>
                        <x-admin.button variant="secondary" icon="download">Secondary</x-admin.button>
                        <x-admin.button variant="soft">Soft</x-admin.button>
                        <x-admin.button variant="ghost">Ghost</x-admin.button>
                        <x-admin.button variant="danger" icon="trash-2">Delete</x-admin.button>
                        <x-admin.button variant="link" icon-right="arrow-right">Link</x-admin.button>
                    </div>
                    <div class="ax-row">
                        <x-admin.button size="sm">Small</x-admin.button>
                        <x-admin.button>Medium</x-admin.button>
                        <x-admin.button size="lg">Large</x-admin.button>
                        <x-admin.button variant="secondary" icon="settings" aria-label="Settings" />
                        <x-admin.button variant="secondary" class="is-loading">Saving</x-admin.button>
                        <x-admin.button disabled>Disabled</x-admin.button>
                        <x-admin.button variant="secondary" size="sm" class="ds-loading-demo" icon="refresh-cw">Click: loading</x-admin.button>
                    </div>
                </div>
            </x-admin.card>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.button icon="plus" :href="route('library.create')"&gt;Add library&lt;/x-admin.button&gt;
&lt;x-admin.button variant="secondary" size="sm" type="submit"&gt;Save&lt;/x-admin.button&gt;
&lt;x-admin.button variant="ghost" icon="eye" aria-label="View" /&gt;   {{-- icon only --}}</code></pre>@endverbatim
        </section>

        {{-- BADGES --}}
        <section id="ds-badges" class="ds-sec">
            <h2 class="ax-h2">Badges & avatars</h2>
            <x-admin.card>
                <div class="ax-stack">
                    <div class="ax-row">
                        @foreach(['neutral', 'navy', 'teal', 'green', 'amber', 'red', 'blue', 'brand'] as $t)
                            <x-admin.badge :tone="$t">{{ ucfirst($t) }}</x-admin.badge>
                        @endforeach
                    </div>
                    <div class="ax-row">
                        <x-admin.badge tone="green" dot>Active</x-admin.badge>
                        <x-admin.badge tone="red" dot>Unpaid</x-admin.badge>
                        <x-admin.badge tone="amber" icon="clock">3d left</x-admin.badge>
                        <span class="ax-delta ax-delta--up"><x-admin.icon name="arrow-up-right" />12%</span>
                        <span class="ax-delta ax-delta--down"><x-admin.icon name="arrow-down-right" />4%</span>
                        <span class="ax-delta ax-delta--flat"><x-admin.icon name="arrow-right" />0</span>
                    </div>
                    <div class="ax-row">
                        <x-admin.avatar name="Pawan Rathore" />
                        <x-admin.avatar name="Heena Kaushar" size="lg" />
                        <x-admin.avatar name="Gyan Deep Library" tone="soft" size="lg" />
                        <x-admin.avatar name="Sandeep" tone="teal" size="lg" />
                        <kbd class="ax-kbd">⌘K</kbd>
                    </div>
                </div>
            </x-admin.card>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.badge tone="green" dot&gt;Active&lt;/x-admin.badge&gt;
&lt;x-admin.badge tone="amber" icon="clock"&gt;3d left&lt;/x-admin.badge&gt;
&lt;x-admin.avatar :name="$library-&gt;library_name" tone="soft" size="lg" /&gt;</code></pre>@endverbatim
        </section>

        {{-- CARDS --}}
        <section id="ds-cards" class="ds-sec">
            <h2 class="ax-h2">Cards & KPIs</h2>
            <div class="ax-grid ax-grid-3" data-ax-reveal>
                <x-admin.stat label="Total libraries" :value="313" icon="building-2" :spark="[4,8,6,12,9,15,13]" delta="+12" hint="this month" accent />
                <x-admin.stat label="Revenue" :value="45833" prefix="₹" icon="indian-rupee" tone="teal" delta="8%" hint="vs last month" />
                <x-admin.stat label="Unpaid" :value="26" icon="hourglass" tone="amber" delta="3" trend="down" hint="need follow-up" />
            </div>
            <div class="ax-grid ax-grid-2">
                <x-admin.card title="Card with header" subtitle="Optional subtitle" icon="layers" icon-tone="teal" hover>
                    <x-slot:actions><x-admin.button variant="secondary" size="sm" icon="settings">Action</x-admin.button></x-slot:actions>
                    <p class="ax-body">Body uses 24px padding (16 on mobile). Add <code class="ds-inline">hover</code> for a lift on hover.</p>
                    <x-slot:footer><span class="ax-small">Footer for meta or secondary actions</span></x-slot:footer>
                </x-admin.card>
                <div class="ax-card ax-card--brand ax-card__body">
                    <p class="ax-caption" style="color:rgba(255,255,255,.7)">Brand card</p>
                    <p class="ax-h2" style="color:#fff;margin:8px 0">.ax-card--brand</p>
                    <p class="ax-small" style="color:rgba(255,255,255,.8)">Use sparingly — one highlight per screen.</p>
                </div>
            </div>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.stat label="Revenue" :value="$revenue" prefix="₹" icon="indian-rupee" tone="teal"
               delta="8%" trend="up" hint="vs last month" :spark="$monthly" /&gt;

&lt;x-admin.card title="Recent" subtitle="Last 5" icon="users" :flush="true" hover&gt;
    &lt;x-slot:actions&gt;…&lt;/x-slot:actions&gt;
    …
&lt;/x-admin.card&gt;</code></pre>@endverbatim
        </section>

        {{-- ALERTS --}}
        <section id="ds-alerts" class="ds-sec">
            <h2 class="ax-h2">Alerts</h2>
            <div class="ax-stack">
                <x-admin.alert tone="brand" title="12 libraries renewing this week">Reach out before their plan ends. <x-slot:actions><x-admin.button variant="link" size="sm" icon-right="arrow-right">Review</x-admin.button></x-slot:actions></x-admin.alert>
                <x-admin.alert tone="success" title="Saved">The plan was updated.</x-admin.alert>
                <x-admin.alert tone="warning" title="Payment pending">This library has not paid yet.</x-admin.alert>
                <x-admin.alert tone="danger" title="Could not save">Please fix the highlighted fields.</x-admin.alert>
                <x-admin.alert tone="info">Information without a title.</x-admin.alert>
            </div>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.alert tone="warning" title="Payment pending"&gt;Message &lt;x-slot:actions&gt;…&lt;/x-slot:actions&gt;&lt;/x-admin.alert&gt;</code></pre>@endverbatim
        </section>

        {{-- FORMS --}}
        <section id="ds-forms" class="ds-sec">
            <h2 class="ax-h2">Forms</h2>
            <x-admin.card>
                <div class="ax-grid ax-grid-2">
                    <div class="ax-field">
                        <label class="ax-label" for="ds1">Library name <span class="ax-req">*</span></label>
                        <input id="ds1" class="ax-input" placeholder="e.g. Gyan Deep Library">
                        <span class="ax-help">Shown on receipts and ID cards.</span>
                    </div>
                    <div class="ax-field">
                        <label class="ax-label" for="ds2">Plan</label>
                        <select id="ds2" class="ax-select"><option>Basic Plan</option><option>Pro Plan</option></select>
                    </div>
                    <div class="ax-field">
                        <label class="ax-label" for="ds3">Search</label>
                        <label class="ax-input-wrap" style="margin:0"><x-admin.icon name="search" size="sm" /><input id="ds3" class="ax-input ax-input--pill" placeholder="Name, mobile, city"></label>
                    </div>
                    <div class="ax-field">
                        <label class="ax-label" for="ds4">Mobile</label>
                        <input id="ds4" class="ax-input is-invalid" value="98765">
                        <span class="ax-help ax-help--error">Enter a 10-digit mobile number.</span>
                    </div>
                    <div class="ax-field" style="grid-column:1/-1">
                        <label class="ax-label" for="ds5">Notes</label>
                        <textarea id="ds5" class="ax-textarea" placeholder="Anything the team should know"></textarea>
                    </div>
                    <div class="ax-row" style="gap:24px">
                        <label class="ax-check"><input type="checkbox" checked> Send receipt</label>
                        <label class="ax-check"><input type="checkbox"> Mark as paid</label>
                        <label class="ax-check"><input type="radio" name="dsr" checked> Monthly</label>
                        <label class="ax-check"><input type="radio" name="dsr"> Yearly</label>
                    </div>
                    <div class="ax-row" style="gap:24px">
                        <label class="ax-switch"><input type="checkbox" checked> Active</label>
                        <label class="ax-switch"><input type="checkbox"> Notifications</label>
                    </div>
                </div>
            </x-admin.card>
            @verbatim<pre class="ds-code"><code>&lt;div class="ax-field"&gt;
    &lt;label class="ax-label" for="name"&gt;Library name &lt;span class="ax-req"&gt;*&lt;/span&gt;&lt;/label&gt;
    &lt;input id="name" name="name" class="ax-input @error('name') is-invalid @enderror"&gt;
    @error('name')&lt;span class="ax-help ax-help--error"&gt;{{ $message }}&lt;/span&gt;@enderror
&lt;/div&gt;
&lt;label class="ax-switch"&gt;&lt;input type="checkbox" name="status"&gt; Active&lt;/label&gt;</code></pre>@endverbatim
        </section>

        {{-- NAVIGATION --}}
        <section id="ds-navigation" class="ds-sec">
            <h2 class="ax-h2">Navigation</h2>
            <x-admin.card>
                <div class="ax-stack" style="gap:24px">
                    <div class="ax-seg" role="tablist" data-ds-group>
                        <button type="button" class="ax-seg__btn">7 days</button>
                        <button type="button" class="ax-seg__btn is-active">30 days</button>
                        <button type="button" class="ax-seg__btn">90 days</button>
                        <button type="button" class="ax-seg__btn">12 months</button>
                    </div>
                    <div class="ax-tabs" role="tablist" data-ds-group>
                        <button type="button" class="ax-tab is-active"><x-admin.icon name="list" size="sm" />Overview</button>
                        <button type="button" class="ax-tab"><x-admin.icon name="users" size="sm" />Learners</button>
                        <button type="button" class="ax-tab"><x-admin.icon name="credit-card" size="sm" />Payments</button>
                        <button type="button" class="ax-tab"><x-admin.icon name="settings" size="sm" />Settings</button>
                    </div>
                    <x-admin.page-head title="Page head" subtitle="Title, breadcrumb and actions" :crumbs="['Dashboard' => '#', 'Libraries' => '#', 'Edit' => '#']" style="margin:0">
                        <x-slot:actions><x-admin.button variant="secondary" icon="download">Export</x-admin.button><x-admin.button icon="plus">New</x-admin.button></x-slot:actions>
                    </x-admin.page-head>
                </div>
            </x-admin.card>
            @verbatim<pre class="ds-code"><code>&lt;div class="ax-seg"&gt;&lt;button class="ax-seg__btn is-active"&gt;30 days&lt;/button&gt;…&lt;/div&gt;
&lt;div class="ax-tabs"&gt;&lt;a class="ax-tab is-active" href="…"&gt;Overview&lt;/a&gt;…&lt;/div&gt;
&lt;x-admin.page-head title="Libraries" :crumbs="$breadcrumb"&gt;&lt;x-slot:actions&gt;…&lt;/x-slot:actions&gt;&lt;/x-admin.page-head&gt;</code></pre>@endverbatim
        </section>

        {{-- DATA --}}
        <section id="ds-data" class="ds-sec">
            <h2 class="ax-h2">Data</h2>
            <x-admin.card title="Table" subtitle=".ax-table inside .ax-table-wrap (scrolls sideways on mobile)" :flush="true">
                <div class="ax-table-wrap">
                    <table class="ax-table">
                        <thead><tr><th>Library</th><th>Plan</th><th>Status</th><th class="is-right">Revenue</th><th class="is-right">Actions</th></tr></thead>
                        <tbody>
                            @foreach([['Gyan Deep Library', 'Pro Plan', true, 1999], ['Prephub library', 'Basic Plan', false, 0], ['Paramount library', 'Basic Plan', true, 499]] as [$n, $p, $a, $r])
                                <tr>
                                    <td><span class="ax-row" style="flex-wrap:nowrap"><x-admin.avatar :name="$n" tone="soft" /><b class="ax-ink" style="font-weight:600">{{ $n }}</b></span></td>
                                    <td>{{ $p }}</td>
                                    <td><x-admin.badge :tone="$a ? 'green' : 'red'" dot>{{ $a ? 'Paid' : 'Unpaid' }}</x-admin.badge></td>
                                    <td class="is-right ax-num">₹{{ number_format($r, 2) }}</td>
                                    <td class="is-right"><x-admin.button variant="ghost" size="sm" icon="eye" aria-label="View" /><x-admin.button variant="ghost" size="sm" icon="pencil" aria-label="Edit" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
            <div class="ax-grid ax-grid-2">
                <x-admin.card title="List" :flush="true">
                    <ul class="ax-list">
                        <li class="ax-list__item"><x-admin.avatar name="Prephub library" tone="soft" size="lg" /><div class="ax-list__main"><p class="ax-list__title">Prephub library</p><div class="ax-list__meta"><span>Basic Plan</span><span>·</span><span>2 days ago</span></div></div><div class="ax-list__end"><x-admin.badge tone="green" dot>Active</x-admin.badge></div></li>
                        <li class="ax-list__item"><x-admin.avatar name="Peace Library" tone="soft" size="lg" /><div class="ax-list__main"><p class="ax-list__title">Peace Library</p><div class="ax-list__meta"><span>Pro Plan</span><span>·</span><span>ends 04 Jan</span></div></div><div class="ax-list__end"><x-admin.badge tone="amber" icon="clock">4d left</x-admin.badge></div></li>
                    </ul>
                </x-admin.card>
                <x-admin.card title="Progress & sparkline">
                    <div class="ax-stack">
                        @foreach([28, 64, 92] as $i => $v)
                            <div><div class="ax-row" style="justify-content:space-between"><span class="ax-small">Paid conversion</span><b class="ax-num ax-ink">{{ $v }}%</b></div><x-admin.progress :value="$v" style="--i:{{ $i }}" /></div>
                        @endforeach
                        <x-admin.sparkline :points="[3,6,4,9,7,12,10,15]" style="width:100%;height:48px" />
                    </div>
                </x-admin.card>
            </div>
            @verbatim<pre class="ds-code"><code>&lt;div class="ax-table-wrap"&gt;&lt;table class="ax-table"&gt;…&lt;/table&gt;&lt;/div&gt;
&lt;x-admin.progress :value="64" /&gt;
&lt;x-admin.sparkline :points="$monthly" color="#18225F" /&gt;</code></pre>@endverbatim
        </section>

        {{-- FEEDBACK --}}
        <section id="ds-feedback" class="ds-sec">
            <h2 class="ax-h2">Empty & loading states</h2>
            <div class="ax-grid ax-grid-2">
                <x-admin.card>
                    <x-admin.empty icon="inbox" title="No leads yet" text="Import a CSV or add a lead to start calling.">
                        <x-admin.button size="sm" icon="upload">Import leads</x-admin.button>
                    </x-admin.empty>
                </x-admin.card>
                <x-admin.card>
                    <div class="ax-stack">
                        <div class="ax-row" style="flex-wrap:nowrap"><div class="ax-skeleton" style="width:40px;height:40px;border-radius:50%"></div><div style="flex:1" class="ax-stack"><div class="ax-skeleton" style="height:16px;width:60%"></div><div class="ax-skeleton" style="height:12px;width:40%"></div></div></div>
                        <div class="ax-skeleton" style="height:96px;border-radius:12px"></div>
                        <div class="ax-skeleton" style="height:16px;width:80%"></div>
                    </div>
                </x-admin.card>
            </div>
            @verbatim<pre class="ds-code"><code>&lt;x-admin.empty icon="inbox" title="No leads yet" text="…"&gt;&lt;x-admin.button size="sm"&gt;Import&lt;/x-admin.button&gt;&lt;/x-admin.empty&gt;
&lt;div class="ax-skeleton" style="height:16px;width:60%"&gt;&lt;/div&gt;</code></pre>@endverbatim
        </section>

        {{-- MOTION --}}
        <section id="ds-motion" class="ds-sec">
            <h2 class="ax-h2">Motion</h2>
            <p class="ax-small">150ms for hovers, 240ms for UI state, 400ms for entrances. Everything turns off for users who prefer reduced motion.</p>
            <x-admin.card>
                <div class="ds-motion">
                    <div><code>data-ax-reveal</code><span class="ax-small">Children fade up one by one when the block scrolls into view.</span></div>
                    <div><code>data-ax-count="1234"</code><span class="ax-small">Number counts up (Indian grouping). Add data-prefix="₹", data-decimals="2".</span></div>
                    <div><code>.ax-card--hover</code><span class="ax-small">Card lifts 2px with a deeper shadow.</span></div>
                    <div><code>.ax-btn.is-loading</code><span class="ax-small">Button shows a spinner and blocks clicks.</span></div>
                    <div><code>.ax-skeleton</code><span class="ax-small">Shimmer placeholder while data loads.</span></div>
                    <div><code>Top bar</code><span class="ax-small">Thin navy→teal bar runs at the top on every page navigation.</span></div>
                </div>
                <x-slot:footer>
                    <span class="ax-row"><span class="ax-small">Live count-up:</span><b class="ax-h2 ax-num" data-ax-count="124560" data-prefix="₹">₹1,24,560</b><x-admin.button variant="secondary" size="sm" icon="refresh-cw" class="ds-replay">Replay</x-admin.button></span>
                </x-slot:footer>
            </x-admin.card>
        </section>
    </div>
</div>

<div class="ds-toast" id="dsToast" role="status" aria-live="polite">Copied</div>

@push('styles')
<style>
    .ds{display:grid;grid-template-columns:200px minmax(0,1fr);gap:32px;align-items:start}
    .ds-toc{position:sticky;top:88px;display:flex;flex-direction:column;padding:16px 8px}
    body.ax .ds-toc a{display:block;padding:4px 8px;border-radius:8px;font:500 13px/24px var(--f-body)!important;color:var(--ax-muted)!important}
    body.ax .ds-toc a:hover,body.ax .ds-toc a.is-on{color:var(--ax-navy)!important;background:var(--ax-teal-50)}
    .ds-main{display:flex;flex-direction:column;gap:48px;min-width:0}
    .ds-sec{display:flex;flex-direction:column;gap:16px;scroll-margin-top:88px}
    .ds-sec > .ax-small{margin-top:-8px}
    .ds-code{margin:0;padding:16px;border-radius:16px;background:var(--ax-navy-950);color:#d6dcf5;font:500 12px/20px ui-monospace,SFMono-Regular,Menlo,monospace;overflow-x:auto;position:relative}
    .ds-code code{color:inherit;white-space:pre}
    .ds-copybtn{position:absolute;top:8px;right:8px;height:32px;padding:0 12px;border-radius:999px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.08);color:#fff;font:600 12px/16px var(--f-body);cursor:pointer;transition:background .15s}
    .ds-copybtn:hover{background:rgba(255,255,255,.18)}
    .ds-inline{font:600 12px/16px ui-monospace,Menlo,monospace;color:var(--ax-teal-700);background:var(--ax-teal-50);padding:2px 6px;border-radius:6px}
    .ds-swatches{display:grid;grid-template-columns:repeat(auto-fill,minmax(128px,1fr));gap:16px}
    .ds-sw{display:flex;flex-direction:column;gap:4px;padding:0;border:0;background:none;text-align:left;cursor:pointer}
    .ds-sw span{height:64px;border-radius:12px;border:1px solid rgba(15,23,42,.06);transition:transform .24s var(--ease)}
    .ds-sw:hover span{transform:translateY(-2px)}
    .ds-sw b{font:600 13px/20px var(--f-body);color:var(--ax-ink)}
    .ds-sw code,.ds-grad code,.ds-type code,.ds-space code,.ds-radius code,.ds-motion code{font:500 12px/16px ui-monospace,Menlo,monospace;color:var(--ax-muted)}
    .ds-grad{display:flex;align-items:flex-end;justify-content:space-between;height:64px;padding:12px 16px;border-radius:16px;border:1px solid rgba(15,23,42,.06);cursor:pointer;text-align:left}
    .ds-grad span{font:600 13px/20px var(--f-body);color:var(--ax-ink)}
    .ds-grad:nth-child(-n+2) span,.ds-grad:nth-child(-n+2) code,.ds-grad:nth-child(5) span,.ds-grad:nth-child(5) code{color:#fff}
    .ds-type{display:flex;flex-direction:column}
    .ds-type > div{display:grid;grid-template-columns:140px 140px minmax(0,1fr);align-items:center;gap:16px;padding:12px 0;border-bottom:1px solid var(--ax-line-2)}
    .ds-type > div:last-child{border-bottom:0}
    .ds-space{display:flex;flex-direction:column;gap:8px}
    .ds-space > div{display:grid;grid-template-columns:72px 88px 1fr;align-items:center;gap:16px}
    .ds-space > div > span:first-child{height:16px;border-radius:4px;background:var(--ax-grad-brand-h);order:3}
    .ds-radius{width:96px;height:72px;display:flex;align-items:flex-end;padding:8px;border:1px solid var(--ax-line);background:#fff}
    .ds-icons{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:8px}
    .ds-icon{display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 8px;border:1px solid transparent;border-radius:12px;background:none;color:var(--ax-navy);cursor:pointer;transition:background .15s,border-color .15s,transform .24s var(--ease)}
    .ds-icon span{font:500 11px/16px var(--f-body);color:var(--ax-muted);max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .ds-icon:hover{background:var(--ax-teal-50);border-color:var(--ax-teal-100);transform:translateY(-2px)}
    .ds-icon:hover .ax-i{color:var(--ax-teal)}
    .ds-motion{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px}
    .ds-motion > div{display:flex;flex-direction:column;gap:4px;padding:16px;border-radius:12px;background:var(--ax-grad-mist);border:1px solid var(--ax-line-2)}
    .ds-motion code{color:var(--ax-teal-700);font-weight:600}
    .ds-toast{position:fixed;left:50%;bottom:32px;transform:translate(-50%,16px);opacity:0;pointer-events:none;z-index:2000;padding:8px 16px;border-radius:999px;background:var(--ax-navy);color:#fff;font:600 13px/20px var(--f-body);box-shadow:var(--sh-lg);transition:opacity .24s var(--ease),transform .24s var(--ease)}
    .ds-toast.is-on{opacity:1;transform:translate(-50%,0)}
    @media (max-width:991.98px){.ds{grid-template-columns:minmax(0,1fr)}.ds-toc{position:static;flex-direction:row;flex-wrap:wrap;gap:4px;padding:12px}.ds-toc .ax-caption{width:100%}}
    @media (max-width:767.98px){.ds-icons{grid-template-columns:repeat(auto-fill,minmax(88px,1fr))}.ds-main{gap:32px}.ds-type > div{grid-template-columns:1fr;gap:4px}.ds-toast{bottom:96px}}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var toast = document.getElementById('dsToast'), t;
    function copy(text) {
        (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).catch(function () {
            var ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (e) {} ta.remove();
        });
        toast.textContent = 'Copied: ' + (text.length > 48 ? text.slice(0, 48) + '…' : text);
        toast.classList.add('is-on'); clearTimeout(t); t = setTimeout(function () { toast.classList.remove('is-on'); }, 1600);
    }
    document.querySelectorAll('.ds-code').forEach(function (pre) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'ds-copybtn'; b.textContent = 'Copy';
        b.addEventListener('click', function () { copy(pre.querySelector('code').textContent); b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1200); });
        pre.appendChild(b);
    });
    document.addEventListener('click', function (e) {
        var c = e.target.closest('[data-copy]'); if (c) copy(c.getAttribute('data-copy'));
        var g = e.target.closest('[data-ds-group] > *');
        if (g) { [].forEach.call(g.parentNode.children, function (x) { x.classList.toggle('is-active', x === g); }); }
        var l = e.target.closest('.ds-loading-demo');
        if (l) { l.classList.add('is-loading'); setTimeout(function () { l.classList.remove('is-loading'); }, 1500); }
        var r = e.target.closest('.ds-replay');
        if (r) { var n = document.querySelector('#ds-motion [data-ax-count]'); var to = +n.getAttribute('data-ax-count'), s = null;
            requestAnimationFrame(function step(ts) { if (!s) s = ts; var p = Math.min((ts - s) / 900, 1); n.textContent = '₹' + Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString('en-IN'); if (p < 1) requestAnimationFrame(step); }); }
    });
    // highlight the TOC entry for the section in view
    var links = [].slice.call(document.querySelectorAll('.ds-toc a'));
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) {
            es.forEach(function (en) { if (en.isIntersecting) links.forEach(function (a) { a.classList.toggle('is-on', a.getAttribute('href') === '#' + en.target.id); }); });
        }, { rootMargin: '-30% 0px -60% 0px' });
        document.querySelectorAll('.ds-sec').forEach(function (s) { io.observe(s); });
    }
})();
</script>
@endpush
@endsection
