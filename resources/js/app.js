import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import ApexCharts from 'apexcharts';
import i18n, {
  LANGUAGES,
  formatCurrency,
  formatCurrencyCompact,
  formatCompact,
  formatDate,
  formatDateTime,
  formatDayMonth,
  formatTime,
  formatNumber,
  formatPercent,
  formatDuration,
  toInputDateTime,
  fromInputDateTime,
} from './i18n.js';
import './pwa.js';

window.Alpine = Alpine;

// ─── Magics do Alpine expostos como globais ─────────────────────────────────
// As fábricas de página (homePage(), sessionPage(), …) são funções declaradas
// num <script>, fora do escopo de expressão do Alpine — que é onde o with(scope)
// coloca os magics. O Alpine injeta os magics no OBJETO DE DADOS
// (injectMagics), não no window, então um `$store` ou `$t` nu dentro dessas
// funções seria ReferenceError. Espelhamos os magics em window para que elas
// continuem legíveis. Alpine.store() devolve o mesmo proxy reativo do magic,
// então os getters que leem daqui continuam reativos.
window.$store = new Proxy(
  {},
  { get: (_target, name) => (typeof name === 'string' ? Alpine.store(name) : undefined) }
);
const registerMagic = Alpine.magic.bind(Alpine);
Alpine.magic = (name, callback) => {
  registerMagic(name, callback);
  Object.defineProperty(window, `$${name}`, { configurable: true, get: () => callback() });
};

Alpine.plugin(collapse);
window.ApexCharts = ApexCharts;

// ─── localStorage helpers (espelham o persist do zustand) ───────────────────
function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    // o persist do zustand embrulha o estado em { state, version }
    return parsed && parsed.state ? parsed.state : parsed;
  } catch (_) {
    return fallback;
  }
}
function save(key, state, version = 0) {
  try {
    localStorage.setItem(key, JSON.stringify({ state, version }));
  } catch (_) {}
}

const CN = window.CN || {};
const clone = (value) => JSON.parse(JSON.stringify(value ?? null));
const nextId = (rows) => (rows.length ? Math.max(...rows.map((r) => r.id)) + 1 : 1);

const MS_DAY = 86400000;
const MS_MINUTE = 60000;

/** Assentos por compra. É o limite que quase toda rede pratica no site. */
const MAX_SEATS_PER_PURCHASE = CN.maxSeatsPerPurchase ?? 6;
window.MAX_SEATS_PER_PURCHASE = MAX_SEATS_PER_PURCHASE;

/** Cliente que representa o visitante logado na demonstração. */
const VISITOR_ID = CN.visitorId ?? 1;
window.VISITOR_ID = VISITOR_ID;

// ===========================================================================
// Imagens — porte de cinema/react src/data/mock.ts
// Nunca use picsum.photos: a URL é determinística por semente.
// ===========================================================================
const IMG = {
  poster: [
    '1489599849927-2ee91cede3ba',
    '1440404653325-ab127d49abc1',
    '1517604931442-7e0c8ed2963c',
    '1536440136628-849c177e76a1',
    '1594909122845-11baa439b7bf',
    '1478720568477-152d9b164e26',
    '1485846234645-a62644f84728',
    '1512149673953-1e251807ec7c',
    '1574267432553-4b4628081c31',
    '1596727147705-61a532a659bd',
    '1626814026160-2237a95fc5a0',
    '1542204165-65bf26472b9b',
  ],
  room: [
    '1595769816263-9b910be24d5f',
    '1503095396549-807759245b35',
    '1524985069026-dd778a71c7b4',
    '1517400508447-f8dd518b86db',
  ],
  snack: [
    '1578849278619-e73505e9610f',
    '1585647347483-22b66260dfff',
    '1505686994434-e3cc5abf1330',
    '1600891964092-4316c288032e',
    '1541599468348-e96984315921',
    '1571091718767-18b5b1457add',
  ],
  people: [
    '1500648767791-00dcc994a43e',
    '1494790108377-be9c29b29330',
    '1507003211169-0a1dd7228f2d',
    '1438761681033-6461ffad8d80',
    '1633332755192-727a05c4013d',
    '1573496359142-b8d87734a5a2',
  ],
};

function imgHash(s) {
  let h = 0;
  const str = String(s);
  for (let i = 0; i < str.length; i++) h = (h * 31 + str.charCodeAt(i)) >>> 0;
  return h;
}

function imgCategory(seed) {
  const s = String(seed).toLowerCase();
  if (/avatar|cliente|people|person|profile|user/.test(s)) return 'people';
  if (/combo|pipoca|snack|bomboniere|refri|doce/.test(s)) return 'snack';
  if (/sala|room|projec|tela|hall|foyer/.test(s)) return 'room';
  return 'poster';
}

function unsplash(id, w, h) {
  return `https://images.unsplash.com/photo-${id}?w=${w}&h=${h}&fit=crop&q=70&auto=format`;
}

/** URL determinística por semente — cartazes, cenas, combos e avatares. */
export function cnImage(seed, w = 960, h = 640) {
  const ids = IMG[imgCategory(seed)];
  return unsplash(ids[imgHash('cn-' + String(seed)) % ids.length], w, h);
}
window.cnImage = cnImage;

// ===========================================================================
// Consultas derivadas — porte 1:1 de cinema/react src/data/query.ts
//
// Regra de ouro deste template: **nada de ocupação gravada na sessão**. O mapa
// de poltronas, a taxa de ocupação e a cota de meia-entrada saem sempre dos
// ingressos válidos, então cancelar um ingresso devolve a poltrona ao mapa e
// recalcula tudo na mesma hora.
// ===========================================================================
const CNQ = {
  MS_DAY,

  /** Fração legal de meias-entradas por sessão (Lei 12.933/2013). */
  HALF_PRICE_SHARE: 0.4,
  MAX_SEATS_PER_PURCHASE,

  // ---- Buscas ----
  movieById: (list, id) => list.find((m) => m.id === id),
  movieBySlug: (list, slug) => list.find((m) => m.slug === slug),
  roomById: (list, id) => list.find((r) => r.id === id),
  theaterById: (list, id) => list.find((t) => t.id === id),
  sessionById: (list, id) => list.find((s) => s.id === id),
  customerById: (list, id) => list.find((c) => c.id === id),
  genreById: (list, id) => list.find((g) => g.id === id),
  comboById: (list, id) => list.find((c) => c.id === id),

  /** O cinema a que a sessão pertence, seguindo sala → cinema. */
  theaterOfSession(session, rooms, theaters) {
    const room = CNQ.roomById(rooms, session.roomId);
    return room ? CNQ.theaterById(theaters, room.theaterId) : undefined;
  },

  slugify(value) {
    return String(value)
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '');
  },

  // ---- Capacidade e mapa de poltronas ----

  /** Todos os códigos de assento da sala, na ordem da grade. */
  roomSeatCodes(room) {
    const out = [];
    for (const row of room.rows) {
      for (let n = 1; n <= room.seatsPerRow; n++) out.push(`${row}${n}`);
    }
    return out;
  },

  /**
   * Assentos que a bilheteria pode vender: a grade inteira menos os bloqueados
   * por manutenção. É esta a base da ocupação — contar a grade cheia inflaria a
   * capacidade de uma sala com poltrona quebrada.
   */
  usableSeats(room) {
    return CNQ.roomSeatCodes(room).filter((code) => !room.blocked.includes(code));
  },
  roomCapacity(room) {
    return CNQ.usableSeats(room).length;
  },
  seatKindOf(room, code) {
    const found = room.special.find((s) => s.seat === code);
    return found ? found.kind : 'normal';
  },

  /** Ingressos que ainda ocupam lugar: cancelado devolve a poltrona. */
  activeTickets(tickets, sessionId) {
    return tickets.filter((t) => t.sessionId === sessionId && t.status !== 'cancelado');
  },
  ticketsOfSession(tickets, sessionId) {
    return tickets.filter((t) => t.sessionId === sessionId);
  },

  /**
   * Monta a grade da sala para uma sessão, cruzando os assentos bloqueados, os
   * especiais e os ingressos já vendidos. É a fonte única do mapa de poltronas —
   * o do site público e o do painel do gerente leem daqui.
   */
  seatMap(room, tickets, sessionId) {
    const taken = new Set(CNQ.activeTickets(tickets, sessionId).map((t) => t.seat));
    return room.rows.map((row) => {
      const seats = [];
      for (let n = 1; n <= room.seatsPerRow; n++) {
        const code = `${row}${n}`;
        seats.push({
          code,
          row,
          number: n,
          kind: CNQ.seatKindOf(room, code),
          state: room.blocked.includes(code) ? 'bloqueada' : taken.has(code) ? 'ocupada' : 'livre',
          aisleAfter: room.aisleAfter.includes(n),
        });
      }
      return { row, seats };
    });
  },

  /** Ocupação da sessão, de 0 a 1, sobre os assentos utilizáveis. */
  sessionOccupancy(room, tickets, sessionId) {
    const cap = CNQ.roomCapacity(room);
    return cap === 0 ? 0 : CNQ.activeTickets(tickets, sessionId).length / cap;
  },
  seatsLeft(room, tickets, sessionId) {
    return CNQ.roomCapacity(room) - CNQ.activeTickets(tickets, sessionId).length;
  },

  /**
   * Meias-entradas ainda disponíveis na sessão.
   *
   * A lei limita a meia a 40% dos assentos, e o balcão precisa saber quantas
   * sobraram antes de vender — por isso o número aparece no mapa, não só no
   * fechamento do caixa.
   */
  halfPriceLeft(room, tickets, sessionId) {
    const cap = Math.floor(CNQ.roomCapacity(room) * 0.4);
    const sold = CNQ.activeTickets(tickets, sessionId).filter((t) => t.kind === 'meia').length;
    return Math.max(0, cap - sold);
  },
  /** Teto legal de meias-entradas da sala (40% da capacidade). */
  halfPriceCap(room) {
    return Math.floor(CNQ.roomCapacity(room) * 0.4);
  },

  // ---- Grade: fim de sessão e conflito ----

  /**
   * Quando a sala volta a ficar livre: início + duração do filme + limpeza.
   *
   * A limpeza entra aqui de propósito. Sem ela a grade aceita a próxima sessão
   * colada no crédito final do filme anterior, que é justamente o erro que o
   * gerente comete montando a semana no olho.
   */
  sessionEndsAtMs(session, movies, rooms) {
    const movie = CNQ.movieById(movies, session.movieId);
    const room = CNQ.roomById(rooms, session.roomId);
    const dur = (movie ? movie.durationMin : 0) + (room ? room.cleanupMin : 0);
    return new Date(session.startsAt).getTime() + dur * MS_MINUTE;
  },
  sessionEndsAt(session, movies, rooms) {
    return new Date(CNQ.sessionEndsAtMs(session, movies, rooms)).toISOString();
  },
  /** Quando o filme termina, sem contar a limpeza — é o que o site mostra. */
  movieEndsAt(session, movies) {
    const movie = CNQ.movieById(movies, session.movieId);
    return new Date(
      new Date(session.startsAt).getTime() + (movie ? movie.durationMin : 0) * MS_MINUTE
    ).toISOString();
  },

  /**
   * Procura na sala uma sessão cujo intervalo cruze o da candidata.
   *
   * `ignoreId` existe para a edição: ao salvar a sessão 42 ela não pode
   * conflitar consigo mesma. Devolve a sessão que bateu já com o título do
   * filme e o horário em que a sala vagaria — é o que a mensagem de erro
   * precisa dizer.
   */
  findConflict(candidate, sessions, movies, rooms, ignoreId) {
    const room = CNQ.roomById(rooms, candidate.roomId);
    const movie = CNQ.movieById(movies, candidate.movieId);
    if (!room || !movie) return null;

    const start = new Date(candidate.startsAt).getTime();
    if (Number.isNaN(start)) return null;
    const end = start + (movie.durationMin + room.cleanupMin) * MS_MINUTE;

    for (const other of sessions) {
      if (other.roomId !== candidate.roomId) continue;
      if (ignoreId !== undefined && other.id === ignoreId) continue;

      const otherStart = new Date(other.startsAt).getTime();
      const otherEnd = CNQ.sessionEndsAtMs(other, movies, rooms);
      // Intervalos semiabertos: encostar o início no fim exato é permitido.
      if (start < otherEnd && otherStart < end) {
        const otherMovie = CNQ.movieById(movies, other.movieId);
        return {
          session: other,
          movieTitle: otherMovie ? otherMovie.title : '',
          endsAt: new Date(otherEnd).toISOString(),
        };
      }
    }
    return null;
  },

  // ---- Listagens do site público ----
  nowPlaying(movies) {
    return movies.filter((m) => m.status === 'em-cartaz');
  },
  comingSoon(movies) {
    return movies
      .filter((m) => m.status === 'em-breve')
      .sort((a, b) => new Date(a.releaseAt).getTime() - new Date(b.releaseAt).getTime());
  },

  /** Meia-noite do dia informado, para agrupar a grade. */
  startOfDay(value) {
    const x = new Date(value);
    x.setHours(0, 0, 0, 0);
    return x.getTime();
  },

  /** Sessões de um filme; por padrão só as que ainda não começaram. */
  sessionsOfMovie(sessions, movieId, fromNow = true, now = Date.now()) {
    return sessions
      .filter((s) => s.movieId === movieId && (!fromNow || new Date(s.startsAt).getTime() > now))
      .sort((a, b) => new Date(a.startsAt).getTime() - new Date(b.startsAt).getTime());
  },

  groupByDay(sessions) {
    const map = new Map();
    for (const s of sessions) {
      const key = CNQ.startOfDay(new Date(s.startsAt));
      const list = map.get(key);
      if (list) list.push(s);
      else map.set(key, [s]);
    }
    return [...map.entries()]
      .sort((a, b) => a[0] - b[0])
      .map(([day, list]) => ({
        day,
        sessions: list.sort(
          (a, b) => new Date(a.startsAt).getTime() - new Date(b.startsAt).getTime()
        ),
      }));
  },

  /** Sessões de um dia inteiro, opcionalmente filtradas por sala. */
  sessionsOfDay(sessions, dayMs, roomId) {
    const from = CNQ.startOfDay(dayMs);
    const to = from + MS_DAY;
    return sessions
      .filter((s) => {
        const t = new Date(s.startsAt).getTime();
        if (t < from || t >= to) return false;
        return roomId === undefined || s.roomId === roomId;
      })
      .sort((a, b) => new Date(a.startsAt).getTime() - new Date(b.startsAt).getTime());
  },

  /** Os próximos N horários a partir de agora, para o painel. */
  upcomingSessions(sessions, limit = 6, now = Date.now()) {
    return sessions
      .filter((s) => new Date(s.startsAt).getTime() > now)
      .sort((a, b) => new Date(a.startsAt).getTime() - new Date(b.startsAt).getTime())
      .slice(0, limit);
  },

  /** Filme em destaque na home: a melhor nota entre os que estão em cartaz. */
  featuredMovie(movies) {
    return [...CNQ.nowPlaying(movies)].sort((a, b) => b.score - a.score)[0];
  },

  /** Filmes parecidos: mesmo gênero, sem repetir o próprio. */
  similarMovies(movies, movie, limit = 4) {
    return movies
      .filter((m) => m.id !== movie.id && m.status !== 'encerrado')
      .map((m) => ({ m, shared: m.genreIds.filter((g) => movie.genreIds.includes(g)).length }))
      .sort((a, b) => b.shared - a.shared || b.m.score - a.m.score)
      .slice(0, limit)
      .map((x) => x.m);
  },

  sortMovies(movies, sort) {
    const out = [...movies];
    switch (sort) {
      case 'nota':
        return out.sort((a, b) => b.score - a.score);
      case 'titulo':
        return out.sort((a, b) => a.title.localeCompare(b.title, 'pt-BR'));
      case 'duracao':
        return out.sort((a, b) => a.durationMin - b.durationMin);
      case 'estreia':
      default:
        return out.sort((a, b) => new Date(b.releaseAt).getTime() - new Date(a.releaseAt).getTime());
    }
  },

  searchMovies(movies, term) {
    const q = String(term || '').trim().toLowerCase();
    if (!q) return movies;
    return movies.filter(
      (m) =>
        m.title.toLowerCase().includes(q) ||
        m.originalTitle.toLowerCase().includes(q) ||
        m.director.toLowerCase().includes(q) ||
        m.cast.some((c) => c.toLowerCase().includes(q))
    );
  },

  // ---- Ingressos ----
  ticketsOfCustomer(tickets, customerId) {
    return tickets
      .filter((t) => t.customerId === customerId)
      .sort((a, b) => new Date(b.boughtAt).getTime() - new Date(a.boughtAt).getTime());
  },

  /** "Próximo" é o ingresso válido de uma sessão que ainda não começou. */
  ticketGroupOf(ticket, sessions, now = Date.now()) {
    if (ticket.status === 'cancelado') return 'cancelados';
    const session = CNQ.sessionById(sessions, ticket.sessionId);
    if (!session) return 'usados';
    return new Date(session.startsAt).getTime() > now ? 'proximos' : 'usados';
  },
  ticketsByGroup(tickets, sessions, group, now = Date.now()) {
    return tickets.filter((t) => CNQ.ticketGroupOf(t, sessions, now) === group);
  },

  // ---- Números do painel ----

  /**
   * Ingressos válidos de hoje, pela data da sessão (não a da compra).
   *
   * O casamento é feito por um `Set` de ids de sessão: com ~13 mil ingressos,
   * um `find` por ingresso viraria milhões de comparações a cada render.
   */
  ticketsToday(tickets, sessions, now = Date.now()) {
    const from = CNQ.startOfDay(now);
    const to = from + MS_DAY;
    const ids = new Set(
      sessions
        .filter((s) => {
          const at = new Date(s.startsAt).getTime();
          return at >= from && at < to;
        })
        .map((s) => s.id)
    );
    return tickets.filter((t) => t.status !== 'cancelado' && ids.has(t.sessionId));
  },
  boxOfficeToday(tickets, sessions, now = Date.now()) {
    return CNQ.ticketsToday(tickets, sessions, now).reduce((sum, t) => sum + t.price, 0);
  },
  /** Ticket médio do dia — a meia-entrada puxa este número para baixo. */
  averageTicket(tickets, sessions, now = Date.now()) {
    const list = CNQ.ticketsToday(tickets, sessions, now);
    return list.length === 0 ? 0 : list.reduce((sum, t) => sum + t.price, 0) / list.length;
  },
  /** Ocupação média de hoje, ponderada pela capacidade das salas. */
  averageOccupancyToday(sessions, rooms, tickets, now = Date.now()) {
    const list = CNQ.sessionsOfDay(sessions, now);
    let sold = 0;
    let cap = 0;
    for (const s of list) {
      const room = CNQ.roomById(rooms, s.roomId);
      if (!room) continue;
      sold += CNQ.activeTickets(tickets, s.id).length;
      cap += CNQ.roomCapacity(room);
    }
    return cap === 0 ? 0 : sold / cap;
  },

  /** Série de bilheteria por dia, terminando hoje. */
  boxOfficeByDay(tickets, sessions, daysBack = 7, now = Date.now()) {
    const out = [];
    for (let i = daysBack - 1; i >= 0; i--) {
      const from = CNQ.startOfDay(now - i * MS_DAY);
      out.push({ label: new Date(from).toISOString(), value: CNQ.revenueInDay(tickets, sessions, from) });
    }
    return out;
  },

  /**
   * Série de bilheteria de uma janela que também olha para a frente.
   *
   * A grade de um cinema é publicada com dias de antecedência, então o gráfico
   * do gerente precisa mostrar o que já vendeu das sessões que ainda vão
   * acontecer: olhar só para trás esconde metade da semana.
   */
  boxOfficeWindow(tickets, sessions, daysBack = 1, daysAhead = 6, now = Date.now()) {
    const out = [];
    for (let offset = -daysBack; offset <= daysAhead; offset++) {
      const from = CNQ.startOfDay(now + offset * MS_DAY);
      out.push({ label: new Date(from).toISOString(), value: CNQ.revenueInDay(tickets, sessions, from) });
    }
    return out;
  },

  /** Soma dos ingressos não cancelados das sessões de um dia. */
  revenueInDay(tickets, sessions, fromMs) {
    const to = fromMs + MS_DAY;
    const ids = new Set(
      sessions
        .filter((s) => {
          const at = new Date(s.startsAt).getTime();
          return at >= fromMs && at < to;
        })
        .map((s) => s.id)
    );
    return tickets.reduce(
      (sum, t) => (t.status !== 'cancelado' && ids.has(t.sessionId) ? sum + t.price : sum),
      0
    );
  },

  /** Ranking de filmes por bilheteria na janela informada. */
  movieRanking(sessions, rooms, tickets, movies, daysBack = 7, limit = 5, now = Date.now()) {
    const from = CNQ.startOfDay(now - (daysBack - 1) * MS_DAY);
    const rows = new Map();
    const bySession = new Map();
    for (const t of tickets) {
      if (t.status === 'cancelado') continue;
      const row = bySession.get(t.sessionId) || { tickets: 0, revenue: 0 };
      row.tickets++;
      row.revenue += t.price;
      bySession.set(t.sessionId, row);
    }

    for (const s of sessions) {
      if (new Date(s.startsAt).getTime() < from) continue;
      const room = CNQ.roomById(rooms, s.roomId);
      if (!room) continue;
      const active = bySession.get(s.id) || { tickets: 0, revenue: 0 };
      const row = rows.get(s.movieId) || { tickets: 0, revenue: 0, cap: 0 };
      row.tickets += active.tickets;
      row.revenue += active.revenue;
      row.cap += CNQ.roomCapacity(room);
      rows.set(s.movieId, row);
    }

    return [...rows.entries()]
      .map(([movieId, row]) => ({
        movie: CNQ.movieById(movies, movieId),
        tickets: row.tickets,
        revenue: row.revenue,
        occupancy: row.cap === 0 ? 0 : row.tickets / row.cap,
      }))
      .filter((r) => r.movie)
      .sort((a, b) => b.revenue - a.revenue)
      .slice(0, limit);
  },

  /** Ocupação de uma sala na janela, para a página de salas. */
  roomOccupancy(room, sessions, tickets, daysBack = 7, now = Date.now()) {
    const from = CNQ.startOfDay(now - (daysBack - 1) * MS_DAY);
    let sold = 0;
    let cap = 0;
    for (const s of sessions) {
      if (s.roomId !== room.id) continue;
      if (new Date(s.startsAt).getTime() < from) continue;
      sold += CNQ.activeTickets(tickets, s.id).length;
      cap += CNQ.roomCapacity(room);
    }
    return cap === 0 ? 0 : sold / cap;
  },

  /** Quantas sessões acontecem hoje na rede. */
  sessionCountToday(sessions, now = Date.now()) {
    return CNQ.sessionsOfDay(sessions, now).length;
  },

  // ---- Agregados de catálogo e grade ----

  /** Gêneros do filme, resolvidos na ordem em que foram cadastrados. */
  genresOf(movie, genres) {
    return movie.genreIds.map((id) => CNQ.genreById(genres, id)).filter(Boolean);
  },
  genreNames(movie, genres) {
    return CNQ.genresOf(movie, genres)
      .map((g) => g.name)
      .join(' · ');
  },

  /** A próxima sessão do filme a partir de agora. */
  nextSessionOf(sessions, movieId, now = Date.now()) {
    return CNQ.sessionsOfMovie(sessions, movieId, true, now)[0];
  },
  /** Quantas sessões o filme ainda tem na grade. */
  sessionCountOfMovie(sessions, movieId, now = Date.now()) {
    return CNQ.sessionsOfMovie(sessions, movieId, true, now).length;
  },

  /**
   * Dias que a grade ainda cobre, da meia-noite de hoje em diante.
   *
   * O dia de hoje entra mesmo quando a matinê já passou — o site precisa
   * oferecer "hoje" enquanto sobrar uma sessão à noite.
   */
  scheduleDays(sessions, now = Date.now(), limit = 7) {
    const today = CNQ.startOfDay(now);
    const set = new Set();
    for (const s of sessions) {
      const day = CNQ.startOfDay(new Date(s.startsAt).getTime());
      if (day >= today) set.add(day);
    }
    return [...set].sort((a, b) => a - b).slice(0, limit);
  },

  /** Formatos presentes na grade — de um filme, quando informado. */
  formatsAvailable(sessions, movieId) {
    const order = ['2D', '3D', 'IMAX', 'VIP'];
    const set = new Set();
    for (const s of sessions) {
      if (movieId !== undefined && s.movieId !== movieId) continue;
      set.add(s.format);
    }
    return order.filter((f) => set.has(f));
  },

  /** Filmes com pelo menos uma sessão no dia informado. */
  moviesOnDay(sessions, movies, dayMs) {
    const ids = new Set(CNQ.sessionsOfDay(sessions, dayMs).map((s) => s.movieId));
    return movies.filter((m) => ids.has(m.id));
  },

  /** Sessões de uma sala, da mais próxima para a mais distante. */
  sessionsOfRoom(sessions, roomId, fromNow = false, now = Date.now()) {
    return sessions
      .filter((s) => s.roomId === roomId && (!fromNow || new Date(s.startsAt).getTime() > now))
      .sort((a, b) => new Date(a.startsAt).getTime() - new Date(b.startsAt).getTime());
  },

  /** Sessões de um filme dentro de um dia. */
  sessionsOfMovieOnDay(sessions, movieId, dayMs) {
    return CNQ.sessionsOfDay(sessions, dayMs).filter((s) => s.movieId === movieId);
  },

  /**
   * Tabela de preços da rede, derivada da grade.
   *
   * O preço não é uma constante da página: ele sai da sessão, então mexer no
   * valor de uma sala no painel muda a tabela pública sem tocar no texto.
   */
  priceRows(sessions, rooms) {
    const order = ['2D', '3D', 'IMAX', 'VIP'];
    const map = new Map();
    for (const s of sessions) {
      const row = map.get(s.format);
      if (row) {
        row.sessions++;
        row.full = Math.min(row.full, s.priceFull);
        row.half = Math.min(row.half, s.priceHalf);
      } else {
        map.set(s.format, { full: s.priceFull, half: s.priceHalf, sessions: 1 });
      }
    }
    return order
      .filter((format) => map.has(format))
      .map((format) => {
        const row = map.get(format);
        return {
          format,
          full: row.full,
          half: row.half,
          sessions: row.sessions,
          rooms: rooms.filter((r) => r.kind === format).length,
        };
      });
  },

  /**
   * Matriz dia da semana x formato com o preço praticado na grade.
   *
   * A tabela pública sai daqui em vez de uma constante escrita à mão: se a
   * quinta passar a ter sessão IMAX, a linha aparece sozinha.
   */
  priceMatrix(sessions) {
    const rows = [];
    for (let weekday = 0; weekday < 7; weekday++) rows.push({ weekday, prices: {} });
    for (const s of sessions) {
      const weekday = new Date(s.startsAt).getDay();
      const row = rows[weekday];
      const current = row.prices[s.format];
      if (!current) row.prices[s.format] = { full: s.priceFull, half: s.priceHalf };
      else {
        current.full = Math.min(current.full, s.priceFull);
        current.half = Math.min(current.half, s.priceHalf);
      }
    }
    return rows;
  },

  // ---- Bilheteria ----

  /** Soma o preço dos ingressos que não foram cancelados. */
  ticketsRevenue(tickets) {
    return tickets.reduce((sum, t) => (t.status === 'cancelado' ? sum : sum + t.price), 0);
  },

  /** Ingressos da janela, pela data da sessão — é assim que a bilheteria fecha. */
  ticketsInRange(tickets, sessions, daysBack = 7, now = Date.now()) {
    const from = CNQ.startOfDay(now - (daysBack - 1) * MS_DAY);
    const to = CNQ.startOfDay(now) + MS_DAY;
    const ids = new Set(
      sessions
        .filter((s) => {
          const at = new Date(s.startsAt).getTime();
          return at >= from && at < to;
        })
        .map((s) => s.id)
    );
    return tickets.filter((t) => ids.has(t.sessionId));
  },

  /** Vendas por canal — site, aplicativo, bilheteria e totem. */
  salesByChannel(tickets) {
    const order = ['site', 'app', 'bilheteria', 'totem'];
    return order
      .map((channel) => {
        const list = tickets.filter((t) => t.channel === channel && t.status !== 'cancelado');
        return { channel, tickets: list.length, revenue: CNQ.ticketsRevenue(list) };
      })
      .filter((row) => row.tickets > 0);
  },

  /** Quantos ingressos saíram inteira e quantos saíram meia. */
  ticketKindSplit(tickets) {
    let inteira = 0;
    let meia = 0;
    for (const t of tickets) {
      if (t.status === 'cancelado') continue;
      if (t.kind === 'meia') meia++;
      else inteira++;
    }
    return { inteira, meia };
  },

  /**
   * Ocupação por faixa de horário do dia.
   *
   * É o número que explica a matinê vazia e a sessão das 21h lotada — e o que o
   * gerente usa para decidir onde colocar a estreia.
   */
  occupancyBySlot(sessions, rooms, tickets, daysBack = 7, now = Date.now()) {
    const from = CNQ.startOfDay(now - (daysBack - 1) * MS_DAY);
    const map = new Map();
    const sold = new Map();
    for (const t of tickets) {
      if (t.status === 'cancelado') continue;
      sold.set(t.sessionId, (sold.get(t.sessionId) || 0) + 1);
    }
    for (const s of sessions) {
      const at = new Date(s.startsAt).getTime();
      if (at < from) continue;
      const room = CNQ.roomById(rooms, s.roomId);
      if (!room) continue;
      const hour = new Date(at).getHours();
      const row = map.get(hour) || { sold: 0, capacity: 0 };
      row.sold += sold.get(s.id) || 0;
      row.capacity += CNQ.roomCapacity(room);
      map.set(hour, row);
    }
    return [...map.entries()]
      .sort((a, b) => a[0] - b[0])
      .map(([hour, row]) => ({
        hour,
        sold: row.sold,
        capacity: row.capacity,
        occupancy: row.capacity === 0 ? 0 : row.sold / row.capacity,
      }));
  },
};

window.CNQ = CNQ;

/** Formatadores expostos para as fábricas de página (fora do escopo do Alpine). */
window.cnFormat = {
  currency: (v) => formatCurrency(v ?? 0, i18n.lang),
  compact: (v) => formatCompact(v ?? 0, i18n.lang),
  currencyCompact: (v) => formatCurrencyCompact(v ?? 0, i18n.lang),
  number: (v) => formatNumber(v ?? 0, i18n.lang),
  percent: (v) => formatPercent(v ?? 0, i18n.lang),
  duration: (mins) => formatDuration(mins ?? 0),
  date: (iso) => (iso ? formatDate(iso, i18n.lang) : '—'),
  datetime: (iso) => (iso ? formatDateTime(iso, i18n.lang) : '—'),
  time: (iso) => (iso ? formatTime(iso, i18n.lang) : '—'),
  dayMonth: (iso) => (iso ? formatDayMonth(iso, i18n.lang) : '—'),
  toInputDateTime,
  fromInputDateTime,
};

// ─── Magics de i18n e formatação ────────────────────────────────────────────
// Cada magic toca o `ui.lang` reativo para que x-text/x-bind rodem de novo
// quando o idioma muda (deixa a interface inteira reativa à troca de idioma).
const touchLang = () => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
};

Alpine.magic('t', () => (key, params) => {
  touchLang();
  return i18n.t(key, params);
});
Alpine.magic('tArray', () => (key) => {
  touchLang();
  return i18n.tArray(key);
});
Alpine.magic('lang', () => {
  touchLang();
  return i18n.lang;
});
/** Moeda com centavos — ingressos, combos e bilheteria. */
Alpine.magic('money', () => (value) => {
  touchLang();
  return formatCurrency(value ?? 0, i18n.lang);
});
Alpine.magic('currency', () => (value) => {
  touchLang();
  return formatCurrency(value ?? 0, i18n.lang);
});
Alpine.magic('compact', () => (value) => {
  touchLang();
  return formatCompact(value ?? 0, i18n.lang);
});
Alpine.magic('moneyCompact', () => (value) => {
  touchLang();
  return formatCurrencyCompact(value ?? 0, i18n.lang);
});
Alpine.magic('number', () => (value) => {
  touchLang();
  return formatNumber(value ?? 0, i18n.lang);
});
Alpine.magic('percent', () => (value) => {
  touchLang();
  return formatPercent(value ?? 0, i18n.lang);
});
Alpine.magic('date', () => (iso) => {
  touchLang();
  return iso ? formatDate(iso, i18n.lang) : '—';
});
Alpine.magic('datetime', () => (iso) => {
  touchLang();
  return iso ? formatDateTime(iso, i18n.lang) : '—';
});
Alpine.magic('time', () => (iso) => {
  touchLang();
  return iso ? formatTime(iso, i18n.lang) : '—';
});
Alpine.magic('dayMonth', () => (iso) => {
  touchLang();
  return iso ? formatDayMonth(iso, i18n.lang) : '—';
});
/** Duração humana a partir de minutos, ex.: 128 -> "2h08". */
Alpine.magic('duration', () => (mins) => formatDuration(mins ?? 0));
/** Consultas derivadas, disponíveis em qualquer expressão do Alpine. */
Alpine.magic('q', () => CNQ);
/** Imagem determinística por semente. */
Alpine.magic('img', () => (seed, w, h) => cnImage(seed, w, h));

// ===========================================================================
// Emissão dos ingressos — porte de `buildTickets` em src/data/mock.ts
//
// São ~13 mil ingressos: é o único pedaço da semente que não cabe no HTML.
// Como a função é pura (sessões + salas + nº de clientes + base de tempo), ela
// roda aqui com a mesma base do servidor (`CN.seededAt`) e sai idêntica à do
// React. A ocupação segue o horário: matinê fraca, 19h e 21h cheias, fim de
// semana acima da semana; sessão que ainda não aconteceu está no meio da venda,
// então aparece com menos gente que uma já encerrada.
// ===========================================================================
function rng(seed) {
  let s = seed >>> 0;
  return () => {
    s = (s * 1664525 + 1013904223) >>> 0;
    return s / 4294967296;
  };
}

function occupancyTarget(session, r, base) {
  const d = new Date(session.startsAt);
  const hour = d.getHours();
  const weekday = d.getDay();
  const isWeekend = weekday === 0 || weekday === 6;

  let target;
  if (hour < 15) target = 0.14;
  else if (hour < 17) target = 0.26;
  else if (hour < 20) target = 0.52;
  else target = 0.68;

  if (isWeekend) target += 0.14;
  if (session.format === 'IMAX') target += 0.08;
  if (session.format === 'VIP') target -= 0.06;
  if (d.getTime() > base) target *= 0.62;

  return Math.max(0.03, Math.min(0.94, target + (r() - 0.5) * 0.16));
}

const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function ticketCode(n) {
  let out = '';
  let v = imgHash('code-' + n);
  for (let i = 0; i < 4; i++) {
    out += CODE_ALPHABET[v % CODE_ALPHABET.length];
    v = Math.floor(v / CODE_ALPHABET.length) + 7;
  }
  return `SSA-${out}`;
}

const CHANNELS = ['site', 'app', 'bilheteria', 'totem'];

function buildTickets(sessions, rooms, customerCount, base) {
  const out = [];
  let id = 1;

  for (const session of sessions) {
    const room = rooms.find((x) => x.id === session.roomId);
    if (!room) continue;
    const r = rng(imgHash(`tick-${session.id}`));

    const usable = [];
    for (const row of room.rows) {
      for (let n = 1; n <= room.seatsPerRow; n++) {
        const code = `${row}${n}`;
        if (!room.blocked.includes(code)) usable.push(code);
      }
    }

    const target = Math.round(usable.length * occupancyTarget(session, r, base));
    // A plateia enche do meio para as bordas — é o que dá cara de mapa real.
    const midRow = Math.floor(room.rows.length / 2);
    const order = usable
      .map((code) => {
        const rowIdx = room.rows.indexOf(code[0]);
        const num = parseInt(code.slice(1), 10);
        const rowScore = Math.abs(rowIdx - midRow);
        const colScore = Math.abs(num - (room.seatsPerRow + 1) / 2) / 2;
        return { code, weight: rowScore + colScore + r() * 2.5 };
      })
      .sort((a, b) => a.weight - b.weight)
      .map((x) => x.code);

    const started = new Date(session.startsAt).getTime() < base;
    let halfSold = 0;
    const halfCap = Math.floor(usable.length * 0.4);

    for (let i = 0; i < target; i++) {
      const seat = order[i];
      const wantsHalf = r() < 0.34 && halfSold < halfCap;
      if (wantsHalf) halfSold++;
      const canceled = r() < 0.035;
      const status = canceled ? 'cancelado' : started ? 'usado' : 'valido';

      out.push({
        id,
        code: ticketCode(id),
        sessionId: session.id,
        seat,
        kind: wantsHalf ? 'meia' : 'inteira',
        price: wantsHalf ? session.priceHalf : session.priceFull,
        customerId: 1 + Math.floor(r() * customerCount),
        channel: CHANNELS[Math.floor(r() * CHANNELS.length)],
        status,
        boughtAt: new Date(
          new Date(session.startsAt).getTime() - (30 + Math.floor(r() * 4000)) * MS_MINUTE
        ).toISOString(),
      });
      id++;
    }
  }

  return out;
}

function makeCode() {
  let out = '';
  for (let i = 0; i < 4; i++) {
    out += CODE_ALPHABET[Math.floor(Math.random() * CODE_ALPHABET.length)];
  }
  return `SSA-${out}`;
}

// ─── UI store — chave: cn-ui ────────────────────────────────────────────────
let toastId = 0;
const savedUi = load('cn-ui', {});
Alpine.store('ui', {
  darkMode: savedUi.darkMode ?? false,
  sidebarCollapsed: savedUi.sidebarCollapsed ?? false,
  sidebarMobileOpen: false,
  toasts: [],
  cookiesAccepted: savedUi.cookiesAccepted ?? false,
  showCookieBanner: false,
  /** Grade ou lista na vitrine "Em cartaz" — persistido. */
  movieView: savedUi.movieView ?? 'grid',
  lang: i18n.lang,

  init() {
    this.applyTheme();
    Alpine.effect(() => {
      this.darkMode;
      this.sidebarCollapsed;
      this.cookiesAccepted;
      this.movieView;
      this.applyTheme();
      save('cn-ui', {
        darkMode: this.darkMode,
        sidebarCollapsed: this.sidebarCollapsed,
        cookiesAccepted: this.cookiesAccepted,
        movieView: this.movieView,
      });
    });
    document.addEventListener('i18n:changed', (e) => {
      this.lang = e.detail.lang;
    });
    if (!this.cookiesAccepted) {
      setTimeout(() => this.openCookieBanner(), 800);
    }
  },
  applyTheme() {
    const root = document.documentElement;
    if (this.darkMode) root.classList.add('dark');
    else root.classList.remove('dark');
  },
  toggleDarkMode() {
    this.darkMode = !this.darkMode;
  },
  setDarkMode(v) {
    this.darkMode = v;
  },
  toggleSidebar() {
    this.sidebarCollapsed = !this.sidebarCollapsed;
  },
  toggleSidebarMobile(v) {
    this.sidebarMobileOpen = v !== undefined ? v : !this.sidebarMobileOpen;
  },
  setMovieView(view) {
    this.movieView = view;
  },
  setLang(lang) {
    i18n.setLang(lang);
    this.lang = lang;
  },
  get languages() {
    return LANGUAGES;
  },
  get currentLanguage() {
    return LANGUAGES.find((l) => l.code === this.lang) || LANGUAGES[0];
  },

  notify(message, type = 'info', duration = 4000) {
    const id = ++toastId;
    this.toasts.push({ id, message, type, duration });
    setTimeout(() => this.dismissToast(id), duration);
  },
  notifySuccess(m) {
    this.notify(m, 'success');
  },
  notifyError(m) {
    this.notify(m, 'error');
  },
  notifyWarning(m) {
    this.notify(m, 'warning');
  },
  dismissToast(id) {
    const i = this.toasts.findIndex((t) => t.id === id);
    if (i !== -1) this.toasts.splice(i, 1);
  },
  acceptCookies() {
    this.cookiesAccepted = true;
    this.showCookieBanner = false;
  },
  declineCookies() {
    this.cookiesAccepted = false;
    this.showCookieBanner = false;
  },
  openCookieBanner() {
    this.showCookieBanner = true;
  },
  closeCookieBanner() {
    this.showCookieBanner = false;
  },
});

// ─── Auth store — chave: cn-auth (demo gerente@sessao.com / demo123) ────────
Alpine.store('auth', {
  user: load('cn-auth', { user: null }).user ?? null,

  init() {
    // A sessão do Laravel é a fonte da verdade: entrou pelo /login, o store
    // acompanha; saiu, o store esvazia.
    this.user = CN.user ?? null;
    Alpine.effect(() => {
      this.user;
      save('cn-auth', { user: this.user });
    });
  },
  get isAuthenticated() {
    return this.user !== null;
  },
  setUser(user) {
    this.user = user;
  },
  logout() {
    this.user = null;
  },
  updateProfile(patch) {
    if (!this.user) return;
    this.user = { ...this.user, ...patch };
  },
  get initials() {
    if (!this.user) return '?';
    return this.user.name
      .split(' ')
      .slice(0, 2)
      .map((w) => (w[0] || '').toUpperCase())
      .join('');
  },
});

// ===========================================================================
// Cinema store — chaves: cn-data (catálogo) e cn-tickets (bilheteria)
//
// Espelha cinema/react src/stores/cinema.ts: catálogo, grade, seleção de
// poltronas com meia-entrada e as mesmas ações (comprar, cancelar, marcar
// usado, CRUD de filme/sessão/sala, bloquear poltrona).
//
// A bilheteria é guardada como **remendo**, não como cópia: os ~13 mil
// ingressos são refeitos da grade a cada carga (função pura) e por cima
// aplicam-se as mudanças de status (por `sessão:poltrona`, que sobrevive a
// mudanças de id) e os ingressos comprados na demonstração. Guardar a lista
// inteira seriam 2,3 MB no localStorage a cada clique.
// ===========================================================================
const SEED_TTL_MS = CN.seedTtlMs || 6 * 3600000;

function seedCatalog() {
  return {
    genres: clone(CN.genres || []),
    theaters: clone(CN.theaters || []),
    rooms: clone(CN.rooms || []),
    movies: clone(CN.movies || []),
    sessions: clone(CN.sessions || []),
    customers: clone(CN.customers || []),
    combos: clone(CN.combos || []),
    seededAt: CN.seededAt || Date.now(),
  };
}

const savedCatalog = load('cn-data', null);
// Semente velha = grade toda no passado. Refaz em vez de mostrar um cinema sem
// nenhuma sessão futura.
const catalogFresh =
  savedCatalog &&
  Array.isArray(savedCatalog.sessions) &&
  savedCatalog.sessions.length > 0 &&
  Date.now() - (savedCatalog.seededAt || 0) <= SEED_TTL_MS;
const catalog = catalogFresh ? savedCatalog : seedCatalog();

const savedTickets = load('cn-tickets', null);
const ticketPatch =
  savedTickets && savedTickets.seededAt === catalog.seededAt
    ? { changed: savedTickets.changed || {}, extra: savedTickets.extra || [] }
    : { changed: {}, extra: [] };

function hydrateTickets(state, patch) {
  const base = buildTickets(state.sessions, state.rooms, state.customers.length, state.seededAt);
  const changed = patch.changed || {};
  for (const ticket of base) {
    const status = changed[`${ticket.sessionId}:${ticket.seat}`];
    if (status) ticket.status = status;
  }
  return [...base, ...clone(patch.extra || [])];
}

Alpine.store('cinema', {
  ...catalog,
  tickets: [],
  ticketChanges: ticketPatch.changed,
  extraTickets: ticketPatch.extra,

  /** Sessão cuja seleção de poltronas está aberta. */
  selectionSessionId: null,
  selection: [],

  init() {
    this.tickets = hydrateTickets(this, ticketPatch);

    Alpine.effect(() => {
      // Toca cada coleção para o efeito reagir a qualquer alteração.
      this.genres.length;
      this.theaters.length;
      this.rooms.length;
      this.movies.length;
      this.sessions.length;
      this.customers.length;
      this.combos.length;
      this.seededAt;
      save('cn-data', {
        genres: this.genres,
        theaters: this.theaters,
        rooms: this.rooms,
        movies: this.movies,
        sessions: this.sessions,
        customers: this.customers,
        combos: this.combos,
        seededAt: this.seededAt,
      });
    });
  },

  /** Grava o remendo da bilheteria (mudanças de status + compras da sessão). */
  persistTickets() {
    save('cn-tickets', {
      seededAt: this.seededAt,
      changed: this.ticketChanges,
      extra: this.extraTickets,
    });
  },

  // ---- seleção de poltronas (site público) ---------------------------------

  openSelection(sessionId) {
    // Trocar de sessão zera a escolha: assento é por sessão, não global.
    if (this.selectionSessionId !== sessionId) {
      this.selectionSessionId = sessionId;
      this.selection = [];
    }
  },

  toggleSeat(sessionId, code) {
    if (this.selectionSessionId !== sessionId) {
      this.selectionSessionId = sessionId;
      this.selection = [];
    }
    const already = this.selection.find((s) => s.code === code);
    if (already) {
      this.selection = this.selection.filter((s) => s.code !== code);
      return { ok: true };
    }

    const session = this.sessions.find((s) => s.id === sessionId);
    const room = session ? CNQ.roomById(this.rooms, session.roomId) : undefined;
    if (!session || !room) return { ok: false, error: 'bloqueada' };

    if (room.blocked.includes(code)) return { ok: false, error: 'bloqueada' };
    const taken = this.tickets.some(
      (t) => t.sessionId === sessionId && t.seat === code && t.status !== 'cancelado'
    );
    if (taken) return { ok: false, error: 'ocupada' };
    if (this.selection.length >= MAX_SEATS_PER_PURCHASE) {
      return { ok: false, error: 'limite', limit: MAX_SEATS_PER_PURCHASE };
    }

    this.selection = [...this.selection, { code, kind: 'inteira' }];
    return { ok: true };
  },

  /**
   * Troca inteira/meia de um assento já escolhido.
   *
   * A meia só entra enquanto houver cota: o teto de 40% conta as meias já
   * vendidas mais as que estão nesta seleção.
   */
  setSeatKind(code, kind) {
    const session = this.sessions.find((s) => s.id === this.selectionSessionId);
    const room = session ? CNQ.roomById(this.rooms, session.roomId) : undefined;
    if (!session || !room) return;

    if (kind === 'meia') {
      const left = CNQ.halfPriceLeft(room, this.tickets, session.id);
      const picked = this.selection.filter((s) => s.kind === 'meia' && s.code !== code).length;
      if (picked >= left) return;
    }

    this.selection = this.selection.map((s) => (s.code === code ? { ...s, kind } : s));
  },

  clearSelection() {
    this.selectionSessionId = null;
    this.selection = [];
  },

  selectionTotal() {
    const session = this.sessions.find((s) => s.id === this.selectionSessionId);
    if (!session) return 0;
    return this.selection.reduce(
      (sum, s) => sum + (s.kind === 'meia' ? session.priceHalf : session.priceFull),
      0
    );
  },

  buySelection(customerId) {
    const session = this.sessions.find((s) => s.id === this.selectionSessionId);
    if (!session || this.selection.length === 0) return { ok: false, tickets: [] };

    let id = nextId(this.tickets);
    const now = new Date().toISOString();
    const created = this.selection.map((pick) => ({
      id: id++,
      code: makeCode(),
      sessionId: session.id,
      seat: pick.code,
      kind: pick.kind,
      price: pick.kind === 'meia' ? session.priceHalf : session.priceFull,
      customerId,
      channel: 'site',
      status: 'valido',
      boughtAt: now,
    }));

    this.tickets = [...this.tickets, ...created];
    this.extraTickets = [...this.extraTickets, ...clone(created)];
    this.selection = [];
    this.selectionSessionId = null;
    this.persistTickets();
    return { ok: true, tickets: created };
  },

  // ---- ingressos -----------------------------------------------------------

  setTicketStatus(ticketId, status) {
    const target = this.tickets.find((t) => t.id === ticketId);
    if (!target) return;
    this.tickets = this.tickets.map((t) => (t.id === ticketId ? { ...t, status } : t));

    const extra = this.extraTickets.find((t) => t.id === ticketId);
    if (extra) {
      this.extraTickets = this.extraTickets.map((t) =>
        t.id === ticketId ? { ...t, status } : t
      );
    } else {
      this.ticketChanges = { ...this.ticketChanges, [`${target.sessionId}:${target.seat}`]: status };
    }
    this.persistTickets();
  },

  cancelTicket(ticketId) {
    this.setTicketStatus(ticketId, 'cancelado');
  },

  useTicket(ticketId) {
    this.setTicketStatus(ticketId, 'usado');
  },

  // ---- filmes --------------------------------------------------------------

  saveMovie(patch) {
    if (patch.id) {
      const updated = this.movies.map((m) => (m.id === patch.id ? { ...m, ...patch } : m));
      this.movies = updated;
      return updated.find((m) => m.id === patch.id);
    }
    const title = patch.title ?? 'Novo filme';
    const movie = {
      id: nextId(this.movies),
      slug: CNQ.slugify(title || 'novo-filme'),
      title,
      originalTitle: patch.originalTitle ?? title,
      synopsis: patch.synopsis ?? '',
      cast: patch.cast ?? [],
      director: patch.director ?? '',
      distributor: patch.distributor ?? '',
      durationMin: patch.durationMin ?? 100,
      rating: patch.rating ?? 'L',
      genreIds: patch.genreIds ?? [],
      status: patch.status ?? 'em-breve',
      releaseAt: patch.releaseAt ?? new Date().toISOString(),
      posterSeed: patch.posterSeed ?? `poster-${Date.now()}`,
      backdropSeed: patch.backdropSeed ?? `poster-${Date.now()}-back`,
      score: patch.score ?? 0,
    };
    this.movies = [...this.movies, movie];
    return movie;
  },

  removeMovie(id) {
    const sessionIds = this.sessions.filter((s) => s.movieId === id).map((s) => s.id);
    this.movies = this.movies.filter((m) => m.id !== id);
    this.sessions = this.sessions.filter((s) => s.movieId !== id);
    this.tickets = this.tickets.filter((t) => !sessionIds.includes(t.sessionId));
    this.extraTickets = this.extraTickets.filter((t) => !sessionIds.includes(t.sessionId));
    this.persistTickets();
  },

  // ---- sessões -------------------------------------------------------------

  /**
   * Grava a sessão só se a sala estiver livre no intervalo.
   *
   * A validação vive aqui, não na página: o editor, a duplicação de grade e
   * qualquer outra tela que crie sessão precisam da mesma recusa.
   */
  saveSession(patch) {
    const current = patch.id ? this.sessions.find((s) => s.id === patch.id) : undefined;
    const movieId = patch.movieId ?? (current ? current.movieId : undefined);
    const roomId = patch.roomId ?? (current ? current.roomId : undefined);
    const startsAt = patch.startsAt ?? (current ? current.startsAt : undefined);

    if (movieId && roomId && startsAt) {
      const conflict = CNQ.findConflict(
        { movieId, roomId, startsAt },
        this.sessions,
        this.movies,
        this.rooms,
        patch.id
      );
      if (conflict) return { ok: false, conflict };
    }

    if (patch.id) {
      const updated = this.sessions.map((s) => (s.id === patch.id ? { ...s, ...patch } : s));
      this.sessions = updated;
      return { ok: true, session: updated.find((s) => s.id === patch.id) };
    }

    const room = CNQ.roomById(this.rooms, roomId ?? 0);
    const session = {
      id: nextId(this.sessions),
      movieId: movieId ?? (this.movies[0] ? this.movies[0].id : 1),
      roomId: roomId ?? (this.rooms[0] ? this.rooms[0].id : 1),
      startsAt: startsAt ?? new Date().toISOString(),
      format: patch.format ?? (room ? room.kind : '2D'),
      audio: patch.audio ?? 'legendado',
      priceFull: patch.priceFull ?? 34,
      priceHalf: patch.priceHalf ?? 17,
    };
    this.sessions = [...this.sessions, session];
    return { ok: true, session };
  },

  removeSession(id) {
    this.sessions = this.sessions.filter((s) => s.id !== id);
    this.tickets = this.tickets.filter((t) => t.sessionId !== id);
    this.extraTickets = this.extraTickets.filter((t) => t.sessionId !== id);
    this.persistTickets();
  },

  // ---- salas ---------------------------------------------------------------

  saveRoom(patch) {
    if (patch.id) {
      const updated = this.rooms.map((r) => (r.id === patch.id ? { ...r, ...patch } : r));
      this.rooms = updated;
      return updated.find((r) => r.id === patch.id);
    }
    const room = {
      id: nextId(this.rooms),
      theaterId: patch.theaterId ?? (this.theaters[0] ? this.theaters[0].id : 1),
      name: patch.name ?? 'Nova sala',
      kind: patch.kind ?? '2D',
      rows: patch.rows ?? ['A', 'B', 'C', 'D', 'E', 'F'],
      seatsPerRow: patch.seatsPerRow ?? 12,
      aisleAfter: patch.aisleAfter ?? [4, 8],
      special: patch.special ?? [],
      blocked: patch.blocked ?? [],
      cleanupMin: patch.cleanupMin ?? 20,
    };
    this.rooms = [...this.rooms, room];
    return room;
  },

  /** Liga/desliga uma poltrona por manutenção, direto no mapa do painel. */
  toggleSeatBlock(roomId, code) {
    this.rooms = this.rooms.map((r) =>
      r.id === roomId
        ? {
            ...r,
            blocked: r.blocked.includes(code)
              ? r.blocked.filter((c) => c !== code)
              : [...r.blocked, code],
          }
        : r
    );
  },

  resetSeed() {
    const fresh = seedCatalog();
    Object.assign(this, fresh);
    this.ticketChanges = {};
    this.extraTickets = [];
    this.tickets = hydrateTickets(this, { changed: {}, extra: [] });
    this.selectionSessionId = null;
    this.selection = [];
    this.persistTickets();
  },
});

Alpine.start();
