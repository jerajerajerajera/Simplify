/* Simplify Embed: draws the panel's public server list on any website.
   <div id="simplify-servers"></div><script src="https://panel.example.com/simplify/embed.js" defer></script>
   Optional data-* attributes on the script: style (auto|light|dark), accent (#rrggbb), corners (round|square),
   players, modpack, join, uptime (on|off), server (short ID: only that server), servers (short IDs, comma separated),
   game (only this game), target (CSS selector), incidents (on: the banner and the incident log, as on the status page). */
(() => {
  const script = document.currentScript;
  if (!script || !script.src) return;
  const origin = new URL(script.src).origin;
  const attr = script.dataset;
  let host = attr.target ? document.querySelector(attr.target) : document.getElementById('simplify-servers');
  if (!host || host.dataset.simplifyEmbed) { host = document.createElement('div'); script.after(host); }
  host.dataset.simplifyEmbed = '1';
  const root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  const flag = (value, fallback) => value === undefined ? fallback : !/^(off|false|0|no)$/i.test(value);

  // Each colour, the corners and the font can come from the page around the list (--simplify-embed-*; custom properties
  // pass the shadow root), such as a theme add-on on the status page; without them the list keeps its own.
  const css = `
    :host{display:block}
    .wrap{--bg:var(--simplify-embed-bg,#fff);--card:var(--simplify-embed-card,#fff);--ink:var(--simplify-embed-ink,#18181b);--muted:var(--simplify-embed-muted,#71717a);--line:var(--simplify-embed-line,#e4e4e7);--soft:var(--simplify-embed-soft,#f4f4f5);--ok:var(--simplify-embed-ok,#16a34a);--warn:var(--simplify-embed-warn,#ca8a04);--bad:var(--simplify-embed-bad,#dc2626);--none:#e4e4e7;
      font:14px/1.45 var(--simplify-embed-font,Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif);color:var(--ink)}
    .list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px;align-items:start}
    .wrap.dark{--card:var(--simplify-embed-card,#18181b);--ink:var(--simplify-embed-ink,#f4f4f5);--muted:var(--simplify-embed-muted,#a1a1aa);--line:var(--simplify-embed-line,#2e2e33);--soft:var(--simplify-embed-soft,#232327);--ok:var(--simplify-embed-ok,#4ade80);--warn:var(--simplify-embed-warn,#facc15);--bad:var(--simplify-embed-bad,#f87171);--none:#2e2e33}
    @media (prefers-color-scheme:dark){.wrap.auto{--card:var(--simplify-embed-card,#18181b);--ink:var(--simplify-embed-ink,#f4f4f5);--muted:var(--simplify-embed-muted,#a1a1aa);--line:var(--simplify-embed-line,#2e2e33);--soft:var(--simplify-embed-soft,#232327);--ok:var(--simplify-embed-ok,#4ade80);--warn:var(--simplify-embed-warn,#facc15);--bad:var(--simplify-embed-bad,#f87171);--none:#2e2e33}}
    .card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:14px;display:grid;gap:10px;align-content:start;min-width:0}
    .top{display:flex;gap:10px;align-items:center;min-width:0}
    .icon{width:40px;height:40px;border-radius:calc(var(--r) - 2px);flex:none;object-fit:cover;background:var(--accent);color:#fff;display:grid;place-items:center;font-weight:700}
    /* A software logo keeps its own shape and colours on a soft tile. */
    .icon.logo{object-fit:contain;padding:6px;box-sizing:border-box;background:var(--soft)}
    .title{display:grid;min-width:0;flex:1}
    .name{font-weight:600;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sub{color:var(--muted);font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .state{font-size:12px;font-weight:600;color:var(--muted);display:flex;gap:6px;align-items:center;white-space:nowrap}
    .state::before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
    .state.online{color:var(--ok)}.state.offline{color:var(--bad)}.state.starting,.state.installing,.state.stopping{color:var(--warn)}
    .pack{display:flex;gap:8px;align-items:center;border:1px solid var(--line);border-radius:calc(var(--r) - 4px);padding:6px 8px;color:inherit;text-decoration:none;min-width:0}
    a.pack:hover{border-color:var(--accent)}
    .pack img,.pack .dot{width:22px;height:22px;border-radius:5px;flex:none;object-fit:cover;background:var(--accent)}
    .pack span{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:13px}
    .pack small{color:var(--muted);font-size:12px}
    .join{display:flex;gap:6px;align-items:center;background:var(--soft);border-radius:calc(var(--r) - 4px);padding:4px 4px 4px 10px;min-width:0}
    .join code{flex:1;min-width:0;display:flex;white-space:nowrap;font:12.5px ui-monospace,Menlo,Consolas,monospace}
    .join code span{min-width:0;overflow:hidden;text-overflow:ellipsis}.join code span+span{flex:none}
    .join button{flex:none;border:0;border-radius:calc(var(--r) - 6px);background:var(--accent);color:#fff;font-family:inherit;font-size:12px;font-weight:600;padding:5px 10px;cursor:pointer}
    .join button:focus-visible,a.pack:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
    .uptime{display:grid;gap:5px}
    .uptime-head,.uptime-foot{display:flex;justify-content:space-between;gap:8px;font-size:12px;color:var(--muted)}
    .uptime-head b{color:var(--ink);font-weight:600;white-space:nowrap}
    .uptime-foot{font-size:11px}
    .days{display:grid;grid-template-columns:repeat(30,1fr);gap:2px;height:22px}
    .days i{border-radius:2px;background:var(--none)}
    .days i.up{background:var(--ok)}.days i.some{background:var(--warn)}.days i.down{background:var(--bad)}
    .empty{color:var(--muted);font-size:13px}
    .pin{color:var(--muted);font-size:11.5px;font-weight:500;margin-left:6px}
    .card.down{border-color:color-mix(in srgb,var(--bad) 55%,var(--line));box-shadow:0 0 0 3px color-mix(in srgb,var(--bad) 12%,transparent)}
    .wrap{display:grid;gap:14px}
    .banner{display:grid;gap:2px;border:1px solid color-mix(in srgb,var(--bad) 40%,transparent);background:color-mix(in srgb,var(--bad) 9%,var(--card));border-radius:var(--r);padding:10px 14px;color:var(--ink)}
    .banner b{color:var(--bad);font-size:14px}.banner span{color:var(--muted);font-size:13px;overflow-wrap:anywhere}
    .log{background:var(--card);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;color:var(--ink)}
    .log h2{margin:0;padding:10px 14px;font-size:14px;font-weight:600;border-bottom:1px solid var(--line)}
    .log ol{margin:0;padding:0;list-style:none}
    .incident{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:4px 10px;align-items:baseline;padding:10px 14px;border-top:1px solid var(--line);font-size:13px}
    .incident:first-child{border-top:0}
    .incident .what{font-weight:600;min-width:0;overflow-wrap:anywhere}
    .incident .when{color:var(--muted);font-size:12px;white-space:nowrap}
    .incident .note{grid-column:2/4;color:var(--muted);font-size:12.5px;overflow-wrap:anywhere}
    .tag{font-size:11px;font-weight:700;border-radius:5px;padding:1px 6px;white-space:nowrap}
    .tag.open{color:var(--bad);background:color-mix(in srgb,var(--bad) 12%,transparent)}
    .tag.resolved{color:var(--ok);background:color-mix(in srgb,var(--ok) 12%,transparent)}
    .tag.planned{color:var(--warn);background:color-mix(in srgb,var(--warn) 14%,transparent)}
    .tag.next{color:var(--accent);background:color-mix(in srgb,var(--accent) 13%,transparent)}
    .log .empty{padding:10px 14px;margin:0}
    @media (max-width:420px){.incident{grid-template-columns:auto minmax(0,1fr)}.incident .when{grid-column:2}}`;

  const el = (tag, props = {}, ...children) => {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(props)) {
      if (value === null || value === undefined || value === false) continue;
      if (key === 'class') node.className = value; else if (key === 'text') node.textContent = value; else node.setAttribute(key, value);
    }
    for (const child of children) if (child) node.append(child);
    return node;
  };
  // English until the list arrives with the panel's own texts.
  let t = { online: 'Online', starting: 'Starting', stopping: 'Stopping', installing: 'Installing', offline: 'Offline',
    players: ':count/:max players', players_count: ':count players', copy: 'Copy', copied: 'Copied', selected: 'Selected', view: 'View ↗',
    empty: 'No servers to show right now.', copy_address: 'Copy the address of :name',
    online_for: 'Online for :time', offline_for: 'Offline for :time', uptime: ':percent uptime', last_days: 'Last :days days',
    days_ago: ':days days ago', today: 'Today', day_tip: ':date · :percent', day_none: ':date · no data',
    unit_d: ':count d', unit_h: ':count h', unit_m: ':count min', pinned: 'Pinned', alert_down: ':name is unreachable',
    machine_down: 'A machine is unreachable', node_down: 'Node :name is unreachable', machine_servers: 'Servers on it: :names.',
    banner_since: 'Since :time (:duration).', incidents: 'Incidents · last :days days', incidents_none: 'No incidents in the last :days days.',
    ongoing: 'Ongoing', resolved: 'Resolved', planned: 'Maintenance', upcoming: 'Coming up · next 24 hours', restart: 'Restart', stop: 'Stop' };

  // "3 d 4 h", "2 h 15 min", "5 min": the two largest units.
  const span = (seconds) => {
    const d = Math.floor(seconds / 86400); const h = Math.floor((seconds % 86400) / 3600); const m = Math.floor((seconds % 3600) / 60);
    const unit = (key, count) => t[key].replace(':count', count);
    if (d) return [unit('unit_d', d), h ? unit('unit_h', h) : ''].filter(Boolean).join(' ');
    if (h) return [unit('unit_h', h), m ? unit('unit_m', m) : ''].filter(Boolean).join(' ');
    return unit('unit_m', Math.max(1, m));
  };
  const percent = (value) => `${Number(value).toLocaleString(undefined, { maximumFractionDigits: 1 })}%`;

  // How long it is in its state, the uptime of the last days and one bar per day, like a status page.
  const uptime = (server, now) => {
    const data = server.uptime;
    const days = Array.isArray(data.days) ? data.days : [];
    if (!days.length) return null;
    const since = Number.isFinite(data.since) && data.since > 0 && data.since * 1000 <= now
      ? t[server.state === 'online' ? 'online_for' : 'offline_for'].replace(':time', span(Math.floor(now / 1000) - data.since))
      : t.last_days.replace(':days', days.length);
    const date = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
    const bars = el('div', { class: 'days', role: 'img', 'aria-label': `${t.last_days.replace(':days', days.length)}: ${data.percent === null ? '–' : t.uptime.replace(':percent', percent(data.percent))}` });
    days.forEach((value, index) => {
      const day = date.format(new Date(now - (days.length - 1 - index) * 86400000));
      const kind = value === null ? '' : value >= 99 ? 'up' : value >= 90 ? 'some' : 'down';
      bars.append(el('i', { class: kind, title: value === null ? t.day_none.replace(':date', day) : t.day_tip.replace(':date', day).replace(':percent', percent(value)) }));
    });
    return el('div', { class: 'uptime', part: 'uptime' },
      el('div', { class: 'uptime-head' }, el('span', { text: since }), data.percent === null ? null : el('b', { text: t.uptime.replace(':percent', percent(data.percent)) })),
      bars,
      el('div', { class: 'uptime-foot' }, el('span', { text: t.days_ago.replace(':days', days.length) }), el('span', { text: t.today })));
  };

  const copy = async (button, text) => {
    try { await navigator.clipboard.writeText(text); button.textContent = t.copied; }
    catch { const range = document.createRange(); range.selectNodeContents(button.previousSibling); const selection = window.getSelection(); selection.removeAllRanges(); selection.addRange(range); button.textContent = t.selected; }
    setTimeout(() => { button.textContent = t.copy; }, 1600);
  };

  const card = (server, show, down) => {
    const initials = server.name.split(/\s+/).map((word) => word[0] || '').join('').slice(0, 2).toUpperCase();
    const icon = server.icon ? el('img', { class: server.logo ? 'icon logo' : 'icon', part: 'icon', src: server.icon, alt: '', loading: 'lazy' }) : el('span', { class: 'icon', part: 'icon', text: initials, 'aria-hidden': 'true' });
    // Without a maximum (none, or 0 as Factorio's MAX_SLOTS means "no limit") only the count, as on the server card (K-B145).
    const max = Number(server.max_players);
    const players = show.players && server.players !== null && server.state === 'online'
      ? (server.max_players != null && Number.isFinite(max) && max >= 1 ? t.players.replace(':count', server.players).replace(':max', max) : (t.players_count || ':count players').replace(':count', server.players))
      : '';
    const detail = [server.game, server.modpack ? '' : (server.version || server.software || ''), players,
      ...(Array.isArray(server.extra) ? server.extra.map((one) => one.text) : [])].filter(Boolean).join(' · ');
    const nodes = [el('div', { class: 'top' }, icon,
      el('div', { class: 'title' }, el('span', { class: 'name', part: 'name', title: server.name }, document.createTextNode(server.name), server.pinned ? el('span', { class: 'pin', text: `· ${t.pinned}` }) : null),
        el('span', { class: 'sub', text: detail })),
      el('span', { class: `state ${server.state}`, part: `state state-${server.state}`, text: t[server.state] || t.offline }))];
    if (show.modpack && server.modpack) {
      const pack = server.modpack;
      const inner = [pack.icon ? el('img', { src: pack.icon, alt: '', loading: 'lazy' }) : el('i', { class: 'dot' }),
        el('span', {}, el('b', { text: pack.name }), document.createTextNode(pack.version ? ` ${pack.version}` : '')),
        pack.url ? el('small', { text: t.view }) : null];
      nodes.push(pack.url ? el('a', { class: 'pack', href: pack.url, target: '_blank', rel: 'noopener' }, ...inner) : el('div', { class: 'pack' }, ...inner));
    }
    if (show.join && server.address) {
      const button = el('button', { type: 'button', text: t.copy, 'aria-label': t.copy_address.replace(':name', server.name) });
      button.addEventListener('click', () => copy(button, server.address));
      // A long host name gets shortened, the port always stays whole.
      const port = server.address.lastIndexOf(':');
      const host = port > 0 ? server.address.slice(0, port) : server.address;
      nodes.push(el('div', { class: 'join', part: 'join' }, el('code', { title: server.address }, el('span', { text: host }), port > 0 ? el('span', { text: server.address.slice(port) }) : null), button));
    }
    if (show.uptime && server.uptime) nodes.push(uptime(server, Date.now()));
    return el('article', { class: down ? 'card down' : 'card', part: down ? 'card card-down' : 'card' }, ...nodes);
  };

  const clock = (seconds) => new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit' }).format(new Date(seconds * 1000));
  const when = (seconds, now) => {
    const date = new Date(seconds * 1000);
    if (new Date(now).toDateString() === date.toDateString()) return `${t.today} ${clock(seconds)}`;
    return `${new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short' }).format(date)} ${clock(seconds)}`;
  };

  // An incident of a whole machine has no server of its own, only the list of its servers, and the machine's name when
  // the admin shares that.
  const ofMachine = (incident) => incident.server === '' && Array.isArray(incident.servers);
  const headline = (incident, name) => ofMachine(incident) ? (incident.node ? t.node_down.replace(':name', () => incident.node) : t.machine_down) : t.alert_down.replace(':name', name);

  // A pinned server that is unreachable for a while gets a banner above the list; a planned stop does not. The pinned
  // servers of one machine share a banner. Returns the banners, each with the ids of its servers.
  const banners = (servers, incidents, after, now) => {
    const open = incidents.filter((incident) => incident.ended === null && !incident.planned && now / 1000 - incident.started >= after * 60);
    const about = new Map();
    for (const server of servers.filter((one) => one.pinned && one.state === 'offline')) {
      const incident = open.find((one) => one.server === server.id) || open.find((one) => ofMachine(one) && one.servers.includes(server.id));
      if (incident) about.set(incident, [...(about.get(incident) || []), server]);
    }
    return [...about].map(([incident, down]) => {
      const since = t.banner_since.replace(':time', clock(incident.started)).replace(':duration', span(Math.floor(now / 1000) - incident.started));
      const behind = ofMachine(incident) ? t.machine_servers.replace(':names', () => down.map((server) => server.name).join(', ')) : '';
      return { ids: down.map((server) => server.id), node: el('div', { class: 'banner', part: 'banner', role: 'status' }, el('b', { text: headline(incident, down[0].name) }),
        el('span', { text: [since, behind, incident.note].filter(Boolean).join(' ') })) };
    });
  };

  // The incidents of the last days, newest first: ongoing, resolved or planned, with the admin's note.
  const log = (incidents, now) => {
    const days = 14;
    const list = el('ol');
    for (const incident of incidents) {
      const kind = incident.planned ? 'planned' : incident.ended === null ? 'open' : 'resolved';
      const label = incident.planned ? t.planned : incident.ended === null ? t.ongoing : t.resolved;
      const time = incident.ended === null ? when(incident.started, now) : `${when(incident.started, now)} · ${span(incident.ended - incident.started)}`;
      list.append(el('li', { class: 'incident', part: 'incident' }, el('span', { class: `tag ${kind}`, text: label }),
        el('span', { class: 'what', text: headline(incident, incident.name) }), el('span', { class: 'when', text: time }),
        ofMachine(incident) ? el('span', { class: 'note', text: t.machine_servers.replace(':names', () => incident.name) }) : null,
        incident.note ? el('span', { class: 'note', text: incident.note }) : null));
    }
    return el('section', { class: 'log', part: 'incidents', 'aria-label': t.incidents.replace(':days', days) }, el('h2', { text: t.incidents.replace(':days', days) }),
      incidents.length ? list : el('p', { class: 'empty', text: t.incidents_none.replace(':days', days) }));
  };

  // The next Restart or Stop from the Schedules, within a day, of the servers this list shows. A schedule that only
  // runs while the server is online is left out while it is not.
  const coming = (upcoming, servers, now) => {
    const shown = new Map(servers.map((server) => [server.id, server]));
    const rows = upcoming.filter((event) => shown.has(event.server) && event.at * 1000 >= now && (!event.when_online || shown.get(event.server).state === 'online'));
    if (!rows.length) return null;
    const list = el('ol');
    for (const event of rows) {
      list.append(el('li', { class: 'incident', part: 'upcoming-item' }, el('span', { class: 'tag next', text: t[event.action] || t.restart }),
        el('span', { class: 'what', text: event.name }), el('span', { class: 'when', text: when(event.at, now) })));
    }
    return el('section', { class: 'log', part: 'upcoming', 'aria-label': t.upcoming }, el('h2', { text: t.upcoming }), list);
  };

  const render = (data) => {
    const options = data.options || {};
    if (data.texts && typeof data.texts === 'object') t = { ...t, ...data.texts };
    const show = { players: flag(attr.players, options.players !== false), modpack: flag(attr.modpack, options.modpack !== false), join: flag(attr.join, options.join !== false),
      uptime: flag(attr.uptime, options.uptime !== false) };
    const style = ['auto', 'light', 'dark'].includes(attr.style) ? attr.style : (options.style || 'auto');
    const accent = /^#[0-9a-fA-F]{6}$/.test(attr.accent || '') ? attr.accent : (options.accent || '#5b8fd0');
    const corners = (attr.corners || options.corners) === 'square' ? '4px' : '12px';
    let servers = Array.isArray(data.servers) ? data.servers : [];
    if (attr.server) servers = servers.filter((server) => server.id === attr.server);
    if (attr.servers) { const ids = attr.servers.split(','); servers = servers.filter((server) => ids.includes(server.id)); }
    if (attr.game) servers = servers.filter((server) => String(server.game).toLowerCase() === attr.game.toLowerCase());
    const extras = attr.page === '1' || flag(attr.incidents, false);
    const incidents = extras && Array.isArray(data.incidents) ? data.incidents : [];
    const now = Date.now();
    const top = extras ? banners(servers, incidents, Number(options.banner_after ?? 15), now) : [];
    const down = new Set(top.flatMap((banner) => banner.ids));
    const list = el('div', { class: 'list', part: 'list', role: 'list', 'aria-label': `${data.name || 'Game'} servers` });
    for (const server of servers) { const item = card(server, show, down.has(server.id)); item.setAttribute('role', 'listitem'); list.append(item); }
    if (!servers.length) list.append(el('p', { class: 'empty', text: t.empty }));
    const wrap = el('div', { class: `wrap ${style}`, style: `--accent:var(--simplify-embed-accent,${accent});--r:var(--simplify-embed-radius,${corners})` }, ...top.map((banner) => banner.node), list,
      extras && options.upcoming !== false && Array.isArray(data.upcoming) ? coming(data.upcoming, servers, now) : null,
      extras && options.incidents !== false ? log(incidents, now) : null);
    root.replaceChildren(el('style', { text: css }), wrap);
  };

  // The status page's RSS panel (EmbedController) copies the feed's address; the page itself runs no script of its own.
  if (attr.page === '1') {
    for (const button of document.querySelectorAll('[data-simplify-copy]')) {
      button.addEventListener('click', () => copy(button, button.previousSibling?.textContent || ''));
    }
  }

  const load = () => fetch(`${origin}/simplify/embed/servers.json${attr.page === '1' ? '?page=1' : ''}`, { credentials: 'omit' })
    .then((response) => response.ok ? response.json() : Promise.reject(response.status))
    .then(render)
    .catch(() => { if (!root.querySelector('.list')) root.replaceChildren(el('style', { text: css }), el('p', { class: 'empty', text: 'The server list is not available right now.' })); });
  load();
  // Status and players follow the panel's one-minute cache; hidden tabs do not ask.
  setInterval(() => { if (!document.hidden) load(); }, 60000);
})();
