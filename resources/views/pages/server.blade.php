@php($u = fn (string $key, array $values = []) => __('simplify::dashboard.ui.'.$key, $values))
{{-- A panel whose PHP still runs the previous version's ServerPage (opcache) passes no $locked: the page still opens (K-B60). --}}
@php($locked ??= null)
<div @class(['ps server-active ps-server-top', 'is-console' => $console, 'is-locked' => $locked !== null]) data-simplify-root x-cloak wire:ignore.self
     x-data="simplifyServer($wire, @js($this->initial()))"
     x-on:resize.window.debounce.150ms="applyScale()"
     :class="{'dark': themeDark, 'is-console': onConsole, 'is-server-full-width': overviewPreferences.fullWidth, 'ps-halloween': halloween()}"
     :data-season="seasonKeys()"
     :style="accentStyle(server.uuid)">
    @include('simplify::dashboard.assets')
    @include('simplify::dashboard.icons')
    @include('simplify::dashboard.halloween')
    @include('simplify::dashboard.seasons')
    {{-- Status bar: slides in once the server card scrolls out of view, so status and power stay in reach. --}}
    <div class="ps-statusbar" :class="{'is-visible': statusBarVisible}" :inert="!statusBarVisible" role="region" aria-label="{{ $u('server_status') }}">
        <span class="ps-statusbar-name" x-text="server.name"></span>
        <span class="ps-badge ps-status" :class="status"><i></i><span x-text="Simplify.status(status)"></span></span>
        <button type="button" class="ps-statusbar-item ps-statusbar-address" x-show="server.address" x-on:click="copyText(server.address)" data-tip="{{ $u('copy_server_address') }}"><svg aria-hidden="true"><use href="#ps-link"/></svg><span x-text="server.address"></span></button>
        <span class="ps-statusbar-item" x-show="server.players != null && playerCount(server)" data-tip="{{ $u('players_online') }}"><svg aria-hidden="true"><use href="#ps-players"/></svg><span x-text="playerCount(server)"></span></span>
        <div class="ps-statusbar-power">
            <button type="button" class="ps-btn is-sm is-primary" x-show="!installView()" x-on:click="power('start')" :disabled="busy || !server.permissions['control.start'] || status==='running'" aria-label="{{ $u('start_server') }}" data-tip="{{ $u('start') }}"><svg aria-hidden="true"><use href="#ps-play"/></svg></button>
            <button type="button" class="ps-btn is-sm" x-show="!installView()" x-on:click="power('restart')" :disabled="busy || !server.permissions['control.restart'] || !canRestart()" aria-label="{{ $u('restart_server') }}" data-tip="{{ $u('restart') }}"><svg aria-hidden="true"><use href="#ps-restart"/></svg></button>
            <button type="button" class="ps-btn is-sm" x-on:click="power('stop')" :disabled="busy || !server.permissions['control.stop'] || status==='offline'" aria-label="{{ $u('stop_server') }}" data-tip="{{ $u('stop') }}"><svg aria-hidden="true"><use href="#ps-stop"/></svg></button>
        </div>
    </div>
    <div class="ps-main">
        @include('simplify::dashboard.header', ['notes' => true])
        <article class="ps-server-info" aria-label="{{ $u('server_information') }}" x-init="watchServerInfo($el)">
            {{-- Artwork has its own clipping layer, so it stays inside the card while the ⋯ menu lets the card overflow. --}}
            <span class="ps-info-decor">
                <span class="ps-offline-artwork" x-show="status==='offline'" aria-label="{{ $u('server_offline') }}"><svg aria-hidden="true"><use href="#ps-offline"/></svg></span>
                <img class="ps-server-banner" x-show="server.background && status!=='offline'" :src="safeImage(server.background)" alt="" x-on:error="$el.style.visibility='hidden'">
            </span>
            {{-- Look (colour and background) on the server's icon, a pencil in its corner (F4): it is no action on the server, so it left ⋯. --}}
            <span class="ps-info-icons" x-on:click.outside="lookMenu=false" x-on:keydown.escape.stop="lookMenu=false">
                <button type="button" class="ps-look-button" x-show="server.can_edit" x-cloak x-on:click.stop="lookMenu=!lookMenu; infoMenu=false" :aria-expanded="lookMenu" aria-controls="ps-look-menu" data-tip="{{ $u('look') }}" aria-label="{{ $u('look') }}"><svg aria-hidden="true"><use href="#ps-edit"/></svg></button>
                <div id="ps-look-menu" class="ps-dropdown ps-look-menu" x-show="lookMenu" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from" role="menu">
                    <button type="button" class="ps-menu-item" role="menuitem" :disabled="busy" x-on:click.stop="lookMenu=false; setTimeout(() => openColorMenu())"><span class="ps-color-dot" aria-hidden="true"></span><span>{{ $u('server_color') }}</span></button>
                    <button type="button" class="ps-menu-item" role="menuitem" :disabled="busy" x-on:click.stop="lookMenu=false; setTimeout(() => openBannerMenu())"><svg aria-hidden="true"><use href="#ps-image"/></svg><span>{{ $u('server_background') }}</span></button>
                </div>
                {{-- The same order as the server's card on the overview: the game's own icon, then the icon set in Pelican. --}}
                <span class="ps-info-icon ps-custom-server-icon" x-show="server.server_icon || server.icon"><img :src="safeImage(server.server_icon || server.icon)" alt="" x-on:error="$el.style.visibility='hidden'"></span>
                <span class="ps-info-icon ps-software-icon" x-show="softwareIcon() || !(server.server_icon || server.icon)" :class="{'is-badge': server.server_icon || server.icon}" :data-tip="server.software || @js($u('server_software'))">
                    {{-- The egg's icon, else Simplify's picture of the game (a Minecraft block), else its kind of egg, else the cube or gamepad. --}}
                    <img x-show="softwareIcon()" :src="softwareIcon()" alt="" x-on:error="imageFailed($el.getAttribute('src'))">
                    <svg x-show="!softwareIcon()" aria-hidden="true"><use :href="kindIcon(server, server.minecraft ? '#ps-cube' : '#ps-gamepad')"/></svg>
                </span>
            </span>
            <div class="ps-info-content">
                {{-- The name is edited in place (Jeroen 3-11): the text selected at once, Enter or ✓ saves, Esc or ✕ puts it back.
                     A click beside it closes the field only when nothing changed (no autosave, P-38). --}}
                <div class="ps-game-title">
                    <h2 x-show="!naming" x-text="server.name" :class="{ 'is-editable': server.can_edit }" x-on:click="editName()"></h2>
                    <button type="button" class="ps-btn is-icon is-sm is-subtle ps-alias-button" x-show="server.can_edit && !naming" x-on:click="editName()" data-tip="{{ $u('rename') }}" aria-label="{{ $u('rename') }}"><svg aria-hidden="true"><use href="#ps-edit"/></svg></button>
                    <form class="ps-name-edit" x-show="naming" x-cloak x-on:submit.prevent="saveName()" x-on:keydown.escape.stop.prevent="naming = false" x-on:pointerdown.outside="naming && nameOutside()">
                        <input type="text" class="ps-input ps-name-input" x-ref="nameInput" x-model="nameDraft" maxlength="191" autocomplete="off" aria-label="{{ $u('server_name') }}" :disabled="busy">
                        <button type="button" class="ps-btn is-icon is-sm is-subtle ps-name-cancel" x-on:click="naming = false" data-tip="{{ $u('cancel') }}" aria-label="{{ $u('cancel') }}"><svg aria-hidden="true"><use href="#ps-close"/></svg><span>{{ $u('cancel') }}</span></button>
                        <button type="submit" class="ps-btn is-icon is-sm is-subtle ps-name-save" :disabled="busy || !nameDraft.trim()" data-tip="{{ $u('save') }}" aria-label="{{ $u('save') }}"><svg aria-hidden="true"><use href="#ps-check"/></svg><span>{{ $u('save') }}</span></button>
                    </form>
                </div>
                {{-- One line: status, software and version, what add-ons add, the address. --}}
                <div class="ps-info-meta">
                    <span class="ps-badge ps-status" :class="status"><i></i><span x-text="Simplify.status(status)"></span></span>
                    <span class="ps-badge ps-first-ready" x-show="firstStart()" x-cloak><svg aria-hidden="true"><use href="#ps-check"/></svg><span x-text="firstStartNote()"></span></span>
                    <span class="ps-info-meta-item" :data-tip="server.software || @js($u('not_reported'))"><svg aria-hidden="true"><use :href="server.minecraft ? '#ps-cube' : '#ps-gamepad'"/></svg><span x-text="softwareLabel()"></span></span>
                    <template x-for="badge in metaBadges()" :key="badge"><span class="ps-info-meta-item" x-text="badge"></span></template>
                    <button type="button" class="ps-address ps-info-address" x-on:click="copyText(server.address)" :disabled="!server.address" data-tip="{{ $u('copy_server_address') }}">
                        <svg aria-hidden="true"><use href="#ps-link"/></svg><span x-text="server.address || @js($u('no_address_assigned'))"></span><svg aria-hidden="true"><use href="#ps-copy"/></svg>
                    </button>
                    {{-- The address is set once, so its page is under Advanced (V71); this goes straight there. --}}
                    <a class="ps-btn is-icon is-sm is-subtle ps-address-edit" x-show="server.address_url" x-cloak :href="server.address_url" @if (\Simplify\Core\Server\ServerMenu::navigates()) wire:navigate @endif data-tip="{{ $u('change_address') }}" aria-label="{{ $u('change_address') }}"><svg aria-hidden="true"><use href="#ps-edit"/></svg></a>
                </div>
            </div>
            <div class="ps-motd-preview ps-motd-display ps-info-motd" x-show="server.motd" x-effect="server.motd; $nextTick(() => fitMotd($el))" aria-label="{{ $u('message_of_the_day') }}"><template x-for="(part, index) in motdPreview(server.motd || '')" :key="index"><span :style="part.style" x-text="part.text"></span></template></div>
            {{-- Power: one button that follows the state (Start, Stop, or Force stop while starting or stopping), Restart, and the rest under ⋯. None of them while the server installs. --}}
            <div class="ps-info-power" x-on:click.outside="colorMenu=false; bannerMenu=false; infoMenu=false" x-on:keydown.escape.stop="colorMenu=false; bannerMenu=false; infoMenu=false">
                @if ($locked !== null)
                    {{-- A server an add-on keeps to itself (Addon::lockedServer): only the add-on's buttons, and why. --}}
                    <div class="ps-locked-actions">
                        @if ($locked['actions'])
                            @livewire($locked['actions'], ['server' => $server->uuid], key('simplify-locked-'.$server->uuid))
                        @endif
                    </div>
                    @if ($locked['notice'] !== '')
                        <p class="ps-locked-notice"><svg aria-hidden="true"><use href="#ps-info"/></svg><span>{{ $locked['notice'] }}</span></p>
                    @endif
                @else
                {{-- Suspended by the hoster: why, and the add-ons' main links, such as Pay invoice; as on the server's card. --}}
                <div class="ps-info-suspended" x-show="(server.suspended || []).length" x-cloak>
                    <p>{{ $u('suspended_note') }}</p>
                    <template x-for="link in server.suspended || []" :key="link.url">
                        <a class="ps-btn is-primary" :href="safeLink(link.url)" target="_blank" rel="noopener noreferrer"><span x-text="link.label"></span><svg aria-hidden="true"><use href="#ps-external"/></svg></a>
                    </template>
                </div>
                {{-- First start of a Minecraft server with its EULA still open: the person ticks the box themselves (with the EULA a click away), then First start writes eula.txt and starts. --}}
                <label class="ps-eula-check" :class="{ 'is-pulse': eulaPulse }" x-show="firstStart() && eulaNeeded" x-cloak><input type="checkbox" x-model="eulaAccepted" :disabled="busy"><span>{{ $u('eula_check') }} · <a href="https://www.minecraft.net/eula" target="_blank" rel="noopener noreferrer">{{ $u('read_the_minecraft_eula') }}</a></span></label>
                <button type="button" class="ps-btn ps-power-main" x-show="!installView() && !(server.suspended || []).length" :class="{'is-primary': ['start', 'first'].includes(mainPower().action), 'is-danger': mainPower().action==='kill'}" x-on:click="power(mainPower().action)" :disabled="busy || !server.permissions[mainPower().permission] || (mainPower().action==='start' && !canRestart()) || (mainPower().action==='first' && eulaNeeded && !eulaAccepted)" :aria-label="Simplify.fill(@js($u('action_server')), { action: mainPower().label })"><svg aria-hidden="true"><use :href="'#ps-'+mainPower().icon"/></svg><span x-text="mainPower().label"></span></button>
                <button type="button" class="ps-btn ps-power-restart" x-show="!firstStart() && !installView() && !(server.suspended || []).length" x-on:click="power('restart')" :disabled="busy || !server.permissions['control.restart'] || !canRestart()" aria-label="{{ $u('restart_server') }}"><svg aria-hidden="true"><use href="#ps-restart"/></svg><span>{{ $u('restart') }}</span></button>
                <button type="button" class="ps-btn is-icon ps-info-more-button" aria-label="{{ $u('more_server_options') }}" aria-controls="ps-info-menu" :aria-expanded="infoMenu" x-on:click="infoMenu=!infoMenu; colorMenu=false; bannerMenu=false"><svg aria-hidden="true"><use href="#ps-dots"/></svg></button>
                <div id="ps-info-menu" class="ps-dropdown is-end ps-info-menu" x-show="infoMenu" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from" role="menu">
                    <span class="ps-label ps-menu-heading" x-show="server.sftp">{{ $u('sftp') }}</span>
                    <button type="button" class="ps-menu-item" role="menuitem" x-show="server.sftp" x-on:click="infoMenu=false; copyText(server.sftp.username, @js($u('username_copied')))"><svg aria-hidden="true"><use href="#ps-copy"/></svg><span>{{ $u('copy_sftp_username') }}</span></button>
                    <a class="ps-menu-item" role="menuitem" x-show="server.sftp?.url" :href="server.sftp?.url" x-on:click="infoMenu=false"><svg aria-hidden="true"><use href="#ps-link"/></svg><span>{{ $u('open_sftp_connection') }}</span></a>
                    <p class="ps-menu-note" x-show="server.sftp">{{ $u('password_your_panel_password') }}</p>
                    <template x-if="server.links?.length"><hr></template>
                    <template x-for="link in server.links || []" :key="link.url">
                        <a class="ps-menu-item" role="menuitem" :href="safeLink(link.url)" target="_blank" rel="noopener noreferrer" x-on:click="infoMenu=false"><svg aria-hidden="true"><use href="#ps-arrow-right"/></svg><span x-text="link.label"></span><svg class="ps-menu-item-out" aria-hidden="true"><use href="#ps-external"/></svg></a>
                    </template>
                    <hr>
                    <button type="button" class="ps-menu-item is-danger" role="menuitem" :disabled="busy || !server.permissions['control.stop'] || status==='offline'" x-on:click="infoMenu=false; power('kill')"><svg aria-hidden="true"><use href="#ps-kill"/></svg><span>{{ $u('force_stop') }}</span></button>
                    <button type="button" class="ps-menu-item is-danger" role="menuitem" x-show="server.can_leave" x-cloak :disabled="busy" x-on:click="infoMenu=false; leaveServer()"><svg aria-hidden="true"><use href="#ps-logout"/></svg><span>{{ $u('leave_server') }}</span></button>
                    <button type="button" class="ps-menu-item is-danger" role="menuitem" x-show="server.can_delete" :disabled="busy || !canDelete()" :data-tip="canDelete() ? null : @js($u('stop_to_delete'))" x-on:click="infoMenu=false; deleteServer()"><svg aria-hidden="true"><use href="#ps-trash"/></svg><span>{{ $u('delete_server') }}</span></button>
                </div>
                {{-- Background: automatic, one of Simplify's scenes, a banner uploaded for another server of theirs, or a new upload. --}}
                <div class="ps-dropdown is-end ps-banner-dropdown" x-show="bannerMenu" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from" x-on:click.stop>
                    <span class="ps-label">{{ $u('server_background') }}</span>
                    <div class="ps-banner-choices">
                        <button type="button" class="ps-banner-choice is-auto" :aria-pressed="server.background_id==='auto'" :disabled="busy" x-on:click="chooseBanner('auto')"><svg aria-hidden="true"><use href="#ps-sparkles"/></svg><span>{{ $u('automatic') }}</span></button>
                        <template x-for="choice in bannerChoices" :key="choice.id">
                            <button type="button" class="ps-banner-choice" :aria-pressed="server.background_id===choice.id" :aria-label="choice.upload ? @js($u('your_uploaded_banners')) : @js($u('standard_banners'))" :disabled="busy" x-on:click="chooseBanner(choice.id)"><img :src="safeImage(choice.url)" alt="" loading="lazy"></button>
                        </template>
                    </div>
                    {{-- Where the banner sits in the card: the frame has the card's shape, dragging moves it, Zoom enlarges it.
                         Nothing saves itself (V57): a change shows "Changes made" with Save. --}}
                    <div class="ps-banner-frame" x-show="server.background" :class="{'is-dragging': placeDrag}" role="img" aria-label="{{ $u('drag_to_move') }}" x-on:pointerdown="placeStart($event)" x-on:pointermove="placeMove($event)" x-on:pointerup="placeDrag=null" x-on:pointercancel="placeDrag=null">
                        <img :src="safeImage(server.background)" alt="" draggable="false" :style="placeStyle(placeDraft)">
                        <span class="ps-banner-frame-hint"><svg aria-hidden="true"><use href="#ps-arrows-move"/></svg>{{ $u('drag_to_move') }}</span>
                    </div>
                    <label class="ps-banner-zoom" x-show="server.background"><span>{{ $u('zoom') }}</span><input type="range" min="100" max="300" step="5" x-model.number="placeDraft.zoom" :disabled="busy"></label>
                    <div class="ps-banner-place-actions" x-show="server.background">
                        <span class="ps-changes" x-show="placeChanged()">{{ __('simplify::js.unsaved.changes_made') }}</span>
                        <button type="button" class="ps-btn is-sm" :disabled="busy || placeIsMiddle()" x-on:click="placeDraft={x: 50, y: 50, zoom: 100}">{{ $u('reset') }}</button>
                        <button type="button" class="ps-btn is-sm is-primary" x-show="placeChanged()" :disabled="busy" x-on:click="savePlace()">{{ $u('save') }}</button>
                    </div>
                    {{-- The server's own logo: a theme can show it on the card instead of the name (img.ps-card-logo). --}}
                    <span class="ps-label ps-logo-label">{{ $u('logo_optional') }}</span>
                    <div class="ps-logo-row">
                        <span class="ps-logo-preview"><img x-show="server.logo" :src="safeImage(server.logo)" alt="" x-on:error="$el.style.visibility='hidden'"><svg x-show="!server.logo" aria-hidden="true"><use href="#ps-image"/></svg></span>
                        <label class="ps-btn is-sm"><svg aria-hidden="true"><use href="#ps-upload"/></svg><span>{{ $u('upload') }}</span><input type="file" accept="image/png,image/webp,image/jpeg" hidden x-on:change="$event.target.files[0] && saveLogo($event.target.files[0]); $event.target.value=''"></label>
                        <button type="button" class="ps-btn is-sm" x-show="server.logo" :disabled="busy" x-on:click="saveLogo(null, true)">{{ $u('none') }}</button>
                    </div>
                    <p class="ps-menu-note ps-banner-help">{{ $u('banner_frame_help') }}</p>
                    {{-- How big a background may be here; only root admins can change PHP and NGINX, so only they read where. --}}
                    <p class="ps-menu-note ps-banner-limit">{{ $u('banner_limit', ['size' => \Simplify\Core\Support\UploadLimit::megabytes()]) }}@if (auth()->user()?->isRootAdmin()) {{ $u('upload_limit_admin') }}@endif</p>
                    <div class="ps-dropdown-actions">
                        <label class="ps-btn is-sm"><svg aria-hidden="true"><use href="#ps-plus"/></svg><span>{{ $u('upload_a_banner') }}</span><input type="file" accept="image/png,image/jpeg,image/webp" hidden x-on:change="$event.target.files[0] && saveLook(server.color, $event.target.files[0]); $event.target.value=''"></label>
                        <button type="button" class="ps-btn is-sm" x-on:click="bannerMenu=false">{{ $u('close') }}</button>
                    </div>
                </div>
                <div class="ps-dropdown is-end ps-color-dropdown" x-show="colorMenu" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from" x-on:click.stop>
                    <span class="ps-label">{{ $u('server_color') }}</span>
                    <div class="ps-swatches ps-color-presets">
                        <template x-for="(name, color) in COLORS" :key="color">
                            <button type="button" class="ps-swatch" :style="{'background-color': color}" :data-tip="name" :aria-label="Simplify.fill(@js($u('select_color')), { color: name })" :aria-pressed="colorDraft===color" :disabled="busy" x-on:click="colorDraft=color"></button>
                        </template>
                    </div>
                    <label class="ps-check ps-custom-color"><span>{{ $u('custom_color') }}</span><input type="color" class="ps-color-input" x-model="colorDraft" :disabled="busy" aria-label="{{ $u('choose_custom_server_color') }}"></label>
                    <div class="ps-dropdown-actions">
                        <button type="button" class="ps-btn is-sm is-subtle" x-on:click="saveLook(null)" :disabled="busy || !server.color">{{ $u('automatic') }}</button>
                        <button type="button" class="ps-btn is-sm" x-on:click="colorMenu=false" :disabled="busy">{{ $u('cancel') }}</button>
                        <button type="button" class="ps-btn is-sm is-primary" x-on:click="saveLook(colorDraft)" :disabled="busy">{{ $u('save') }}</button>
                    </div>
                </div>
                @endif
            </div>
        </article>

        {{-- A new or reinstalled server (as in 0.7.0): the steps and the time so far, until Pelican has finished. --}}
        <section class="ps-install" x-show="installView()" x-cloak role="status" aria-live="polite" :class="'is-' + server.setup" aria-label="{{ $u('installation_progress') }}">
            <div class="ps-install-head">
                <span class="ps-install-icon" aria-hidden="true">
                    <img x-show="server.egg_icon" :src="safeImage(server.egg_icon)" alt="" x-on:error="$el.style.visibility='hidden'">
                    <svg x-show="!server.egg_icon"><use :href="kindIcon(server, server.minecraft ? '#ps-cube' : '#ps-gamepad')"/></svg>
                </span>
                <div class="ps-install-title">
                    <h2 x-text="installTitle()"></h2>
                    <p x-text="installText()"></p>
                </div>
                <span class="ps-install-time" x-show="installElapsed()"><strong class="ps-install-elapsed" x-text="installElapsed()"></strong><small class="ps-install-typical" x-show="installTypical()" x-text="installTypical()"></small></span>
                <div class="ps-install-actions">
                    <button type="button" class="ps-btn" x-show="server.setup === 'installing'" :class="{'is-on': installNotify}" :aria-pressed="installNotify" x-on:click="toggleInstallNotify()"><svg aria-hidden="true"><use :href="installNotify ? '#ps-check' : '#ps-bell'"/></svg><span x-show="!installNotify">{{ $u('notify_me') }}<span class="ps-install-long"> {{ $u('when_ready') }}</span></span><span x-show="installNotify">{{ $u('you_get_a_notification') }}</span></button>
                    <button type="button" class="ps-btn is-primary" x-show="installFailed() && server.permissions['settings.reinstall']" x-on:click="reinstall()" :disabled="busy"><svg aria-hidden="true"><use href="#ps-restart"/></svg><span>{{ $u('try_again') }}</span></button>
                    {{-- An add-on such as Explain explains a failed installation here (ADDONS.md, Errors; InstallProblems). --}}
                    <span class="ps-problem" x-show="installFailed()">{{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:'.\Simplify\Core\Problems\InstallProblems::PREFIX.$server->uuid]) }}</span>
                </div>
            </div>
            <ol class="ps-install-steps" x-show="server.setup !== 'restoring_backup'">
                <template x-for="(step, index) in installSteps()" :key="step.key">
                    <li class="ps-install-step" :class="'is-' + step.state" :aria-current="step.state === 'active' ? 'step' : null">
                        <span class="ps-install-mark" aria-hidden="true">
                            <svg x-show="step.state === 'done'"><use href="#ps-check"/></svg>
                            <svg x-show="step.state === 'failed'"><use href="#ps-close"/></svg>
                            <i x-show="step.state === 'active'"></i>
                            <b x-show="step.state === 'todo'" x-text="index + 1"></b>
                        </span>
                        <span class="ps-install-step-text"><strong class="ps-install-step-label" x-text="step.label"></strong><small class="ps-install-step-detail" x-text="step.detail"></small></span>
                    </li>
                </template>
            </ol>
        </section>

        {{-- Live numbers in one row: players and the resource metrics. --}}
        <section class="ps-server-stats" x-show="!installView()" aria-label="{{ $u('server_status') }}">
            <article class="ps-card ps-stat ps-players-stat" x-show="server.players != null || server.minecraft">
                <div class="ps-stat-top"><span class="ps-stat-label">{{ $u('players') }}</span><svg class="ps-stat-icon" aria-hidden="true"><use href="#ps-players"/></svg></div>
                <strong class="ps-stat-value"><span x-text="server.players ?? '—'"></span><span class="ps-stat-total" x-text="server.max_players ? ' / '+server.max_players : ''"></span></strong>
                <small class="ps-stat-detail ps-player-empty" x-text="server.players>0 ? @js($u('names_not_available')) : @js($u('no_players_online'))"></small>
            </article>
            <template x-for="metric in metrics" :key="metric.key">
                <article class="ps-card ps-stat">
                    <div class="ps-stat-top" :data-tip="metric.title"><span class="ps-stat-label" x-text="metric.label"></span><svg class="ps-stat-icon" aria-hidden="true"><use :href="'#ps-'+metric.icon"/></svg></div>
                    <template x-if="metric.key !== 'network'"><strong class="ps-stat-value" x-text="metricValue(metric.key)"></strong></template>
                    {{-- Download and upload each with their own number: the line of bars has download above, upload below. --}}
                    <template x-if="metric.key === 'network'"><strong class="ps-stat-value ps-stat-rates"><span x-text="'↓ ' + rate('rx')"></span><span class="is-up" x-text="'↑ ' + rate('tx')"></span></strong></template>
                    {{-- The last measurements as bars next to the number, from 0 to the limit; only the bars take the colour of the load. --}}
                    <svg class="ps-spark" :class="metric.key === 'network' ? 'is-net' : metricLevel(metric.key)" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true">
                        <path class="ps-spark-axis" :d="metric.key === 'network' ? 'M0 15H100' : 'M0 28.5H100'"/>
                        <g :class="metric.key === 'network' && 'is-rx'"><path :d="spark(metric.key === 'network' ? 'rx' : metric.key)"/><path class="ps-spark-now" :d="spark(metric.key === 'network' ? 'rx' : metric.key, true)"/></g>
                        <g class="is-tx" x-show="metric.key === 'network'"><path :d="metric.key === 'network' ? spark('tx') : ''"/><path class="ps-spark-now" :d="metric.key === 'network' ? spark('tx', true) : ''"/></g>
                    </svg>
                    {{-- A long line (traffic "since server start") keeps its first part; the whole line is the tooltip. --}}
                    <small class="ps-stat-detail" x-text="metricLimit(metric.key).split(' · ')[0]" :data-tip="metricLimit(metric.key).includes(' · ') ? metricLimit(metric.key) : null"></small>
                </article>
            </template>
        </section>
        {{-- The last console lines while another page is open (Customize → Server pages). --}}
        <section class="ps-card ps-log-strip" x-show="!onConsole && overviewPreferences.serverConsoleLog && logLines.length" x-cloak aria-label="{{ $u('log_in_the_mini_console') }}">
            <template x-for="(line, index) in logLines" :key="index"><div x-text="line"></div></template>
        </section>
    </div>
    {{-- The server menu next to Pelican's page (ServerMenu): everyday pages and the add-ons' pages on top, Pelican's
         rarely used pages and deleting the server under Advanced. --}}
    @php($onAdvanced = in_array(true, array_column($menu['advanced'], 'active'), true))
    @php($navigate = \Simplify\Core\Server\ServerMenu::navigates())
    <nav class="ps-server-menu ps-side-menu" aria-label="{{ $u('server_sections') }}" wire:ignore>
        @foreach ($menu['main'] as $item)
            <a class="ps-widget ps-side-menu-link" href="{{ $item['url'] }}" @if ($navigate && ! $item['new_tab']) wire:navigate @endif data-ps-match="{{ implode(' ', array_map(fn ($url) => parse_url($url, PHP_URL_PATH), $item['match'])) }}" @if ($item['active']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif>
                <span class="ps-widget-icon">@if ($item['icon'])<x-filament::icon :icon="$item['icon']" />@endif</span>
                <span><strong class="ps-side-menu-label">{{ $item['label'] }}</strong></span>
                @include('simplify::partials.menu-badge')
            </a>
        @endforeach
        {{-- Someone who only has the console (or a suspended server) has nothing under Advanced: no empty group (K-B167). --}}
        @if ($menu['advanced'] !== [])
        <details class="ps-server-menu-more" @if ($onAdvanced) open @endif>
            <summary class="ps-widget"><span class="ps-widget-icon"><svg aria-hidden="true"><use href="#ps-advanced"/></svg></span><span><strong>{{ $u('advanced') }}</strong></span><svg class="ps-server-menu-chevron" aria-hidden="true"><use href="#ps-chevron"/></svg></summary>
            @foreach ($menu['advanced'] as $item)
                <a class="ps-widget ps-side-menu-link" href="{{ $item['url'] }}" @if ($navigate && ! $item['new_tab']) wire:navigate @endif data-ps-match="{{ implode(' ', array_map(fn ($url) => parse_url($url, PHP_URL_PATH), $item['match'])) }}" @if ($item['active']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif>
                    <span class="ps-widget-icon">@if ($item['icon'])<x-filament::icon :icon="$item['icon']" />@endif</span>
                    <span><strong class="ps-side-menu-label">{{ $item['label'] }}</strong></span>
                </a>
            @endforeach
        </details>
        @endif
    </nav>
    {{-- Phones: the same bottom bar everywhere (V55): Servers, New and Admin for who may use them, and Sections, which
         opens every section of this server as one sheet (V56), Console first. --}}
    <nav class="ps-phone-sections" aria-label="{{ $u('phone_navigation') }}" x-data="{ more: false }" x-on:click.outside="more=false" x-on:keydown.escape.stop="more=false" wire:ignore>
        <a class="ps-phone-section" href="{{ \Simplify\Core\Filament\App\Pages\Overview::getUrl(panel: 'app') }}"><svg class="ps-phone-section-icon" aria-hidden="true"><use href="#ps-grid"/></svg><span>{{ $u('servers') }}</span></a>
        <button type="button" class="ps-phone-section" x-show="createButtons().length" x-cloak x-on:click="more=false; openCreate(null, createButtons()[0]) || (location.href = createButtons()[0].url)"><svg class="ps-phone-section-icon" aria-hidden="true"><use href="#ps-plus"/></svg><span>{{ $u('new') }}</span></button>
        <a class="ps-phone-section" x-show="boot.admin_url" x-cloak :href="boot.admin_url + '#menu'"><svg class="ps-phone-section-icon" aria-hidden="true"><use href="#ps-shield"/></svg><span>{{ $u('admin') }}</span></a>
        <div class="ps-phone-more">
            <button type="button" class="ps-phone-section" aria-controls="ps-phone-more-menu" :aria-expanded="more" aria-current="page" x-on:click="more=!more"><svg class="ps-phone-section-icon" aria-hidden="true"><use href="#ps-list"/></svg><span>{{ $u('sections') }}</span></button>
            <div id="ps-phone-more-menu" class="ps-dropdown is-end ps-phone-more-menu" x-show="more" x-cloak x-transition:enter="ps-t-in" x-transition:enter-start="ps-t-from" x-transition:leave="ps-t-out" x-transition:leave-end="ps-t-from">
                <strong class="ps-dropdown-title" x-text="server.name"></strong>
                @foreach ($menu['main'] as $item)
                    <a class="ps-menu-item" href="{{ $item['url'] }}" @if ($navigate && ! $item['new_tab']) wire:navigate @endif data-ps-match="{{ implode(' ', array_map(fn ($url) => parse_url($url, PHP_URL_PATH), $item['match'])) }}" @if ($item['active']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif x-on:click="more=false">@if ($item['icon'])<x-filament::icon :icon="$item['icon']" />@endif<span>{{ $item['label'] }}</span>@include('simplify::partials.menu-badge')</a>
                @endforeach
                @if ($menu['advanced'] !== [])
                    <span class="ps-label ps-menu-heading">{{ $u('advanced') }}</span>
                    @foreach ($menu['advanced'] as $item)
                        <a class="ps-menu-item" href="{{ $item['url'] }}" @if ($navigate && ! $item['new_tab']) wire:navigate @endif data-ps-match="{{ implode(' ', array_map(fn ($url) => parse_url($url, PHP_URL_PATH), $item['match'])) }}" @if ($item['active']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif x-on:click="more=false">@if ($item['icon'])<x-filament::icon :icon="$item['icon']" />@endif<span>{{ $item['label'] }}</span></a>
                    @endforeach
                @endif
            </div>
        </div>
    </nav>
    {{-- The title row of Pelican's console, put above its output by server.js. --}}
    <template x-ref="consoleBar">
        <div class="ps-console-title ps-ui">
            <span class="ps-terminal-icon" aria-hidden="true">›_</span>
            <strong>{{ $u('live_console') }}</strong>
            <span class="ps-console-dot"></span>
            <span class="ps-live-bars" aria-hidden="true" hidden><i></i><i></i><i></i><i></i></span>
            <span class="ps-console-state" data-connecting="{{ $u('connecting_to_wings') }}" data-connected="{{ $u('connected_to_wings') }}">{{ $u('connecting_to_wings') }}</span>
            <button type="button" class="ps-console-clear ps-console-tool ps-console-grow" data-normal="{{ $u('normal_size') }}" data-bigger="{{ $u('bigger_console') }}" aria-label="{{ $u('bigger_console') }}" aria-pressed="false"><svg aria-hidden="true"><use href="#ps-expand"/></svg></button>
            <button type="button" class="ps-console-clear ps-console-tool ps-console-window" aria-label="{{ $u('open_the_console_in_a_new') }}" data-tip="{{ $u('open_in_a_new_window') }}"><svg aria-hidden="true"><use href="#ps-external"/></svg></button>
        </div>
    </template>
</div>
