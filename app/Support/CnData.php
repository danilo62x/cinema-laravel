<?php

namespace App\Support;

/**
 * Sessão — dados fictícios da rede de cinemas.
 *
 * Porte de `cinema/react/src/data/mock.ts`. As sementes são as mesmas, o hash
 * é o mesmo (`h = (h * 31 + charCodeAt(i)) >>> 0`), o PRNG é o mesmo LCG
 * (`s = (s * 1664525 + 1013904223) >>> 0`) e a montagem segue a mesma ordem —
 * então gêneros, cinemas, salas, filmes, clientes e a grade de sessões saem
 * idênticos aos do React.
 *
 * Invariantes preservadas:
 *  - as datas são relativas ao instante da requisição: a grade cobre de ontem
 *    (-1) a +6 dias, para "hoje", "amanhã" e "sessão que já passou"
 *    continuarem corretos em qualquer dia da demonstração;
 *  - o horário de uma sessão já respeita duração do filme + limpeza da sala —
 *    a mesma regra que `findConflict` cobra do gerente no editor;
 *  - imagens sempre por semente determinística (Unsplash), nunca picsum.photos.
 *
 * O que **não** está aqui: a emissão dos ~13 mil ingressos. Ela é o único
 * pedaço da semente que não cabe no HTML (2,3 MB de JSON em toda página), e
 * como é uma função pura das sessões (`buildTickets` em `resources/js/app.js`),
 * roda no cliente com o mesmo algoritmo e a mesma base de tempo
 * (`CN.seededAt`), do jeito que o React faz.
 */
class CnData
{
    /** Cliente que representa o visitante logado na demonstração. */
    public const VISITOR_ID = 1;

    /** A semente é refeita quando o dado guardado passa de 6 horas. */
    public const SEED_TTL_MS = 21600000;

    /** Assentos por compra — o limite que quase toda rede pratica no site. */
    public const MAX_SEATS_PER_PURCHASE = 6;

    /** Fração legal de meias-entradas por sessão (Lei 12.933/2013). */
    public const HALF_PRICE_SHARE = 0.4;

    // ---- Imagens ---------------------------------------------------------
    // Conjuntos Unsplash curados (IDs já verificados no monorepo).

    /** @var array<string,array<int,string>> */
    private const IMG = [
        'poster' => [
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
        'room' => [
            '1595769816263-9b910be24d5f',
            '1503095396549-807759245b35',
            '1524985069026-dd778a71c7b4',
            '1517400508447-f8dd518b86db',
        ],
        'snack' => [
            '1578849278619-e73505e9610f',
            '1585647347483-22b66260dfff',
            '1505686994434-e3cc5abf1330',
            '1600891964092-4316c288032e',
            '1541599468348-e96984315921',
            '1571091718767-18b5b1457add',
        ],
        'people' => [
            '1500648767791-00dcc994a43e',
            '1494790108377-be9c29b29330',
            '1507003211169-0a1dd7228f2d',
            '1438761681033-6461ffad8d80',
            '1633332755192-727a05c4013d',
            '1573496359142-b8d87734a5a2',
        ],
    ];

    /** @var array<string,mixed> */
    private static array $cache = [];

    /** Instante da requisição, em ms — congelado para os dados saírem coerentes. */
    private static ?int $now = null;

    // =====================================================================
    // Catálogos estáticos — os mesmos literais de mock.ts
    // =====================================================================

    /** @return array<int,array<string,mixed>> */
    public static function genres(): array
    {
        return [
            ['id' => 1, 'slug' => 'acao', 'name' => 'Ação', 'icon' => 'zap', 'color' => '#f04438'],
            ['id' => 2, 'slug' => 'animacao', 'name' => 'Animação', 'icon' => 'smile', 'color' => '#f79009'],
            ['id' => 3, 'slug' => 'comedia', 'name' => 'Comédia', 'icon' => 'sun', 'color' => '#12b76a'],
            ['id' => 4, 'slug' => 'drama', 'name' => 'Drama', 'icon' => 'book', 'color' => '#465fff'],
            ['id' => 5, 'slug' => 'terror', 'name' => 'Terror', 'icon' => 'moon', 'color' => '#7a5af8'],
            ['id' => 6, 'slug' => 'ficcao', 'name' => 'Ficção científica', 'icon' => 'cpu', 'color' => '#0ba5ec'],
            ['id' => 7, 'slug' => 'documentario', 'name' => 'Documentário', 'icon' => 'camera', 'color' => '#667085'],
            ['id' => 8, 'slug' => 'suspense', 'name' => 'Suspense', 'icon' => 'eye', 'color' => '#b54708'],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function theaters(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'centro',
                'name' => 'Sessão Centro',
                'city' => 'São Paulo — SP',
                'address' => 'Rua Barão de Itapetininga, 255 — República',
            ],
            [
                'id' => 2,
                'slug' => 'parque-sul',
                'name' => 'Sessão Parque Sul',
                'city' => 'São Paulo — SP',
                'address' => 'Av. das Nações Unidas, 4200 — Shopping Parque Sul, piso 3',
            ],
            [
                'id' => 3,
                'slug' => 'litoral',
                'name' => 'Sessão Litoral',
                'city' => 'Santos — SP',
                'address' => 'Av. Ana Costa, 780 — Gonzaga',
            ],
        ];
    }

    private const ROW_LABELS = 'ABCDEFGHIJKLMNOP';

    /** Rótulos das fileiras, da tela para o fundo. */
    private static function rowLabels(int $n): array
    {
        return str_split(substr(self::ROW_LABELS, 0, $n));
    }

    /**
     * Salas da rede.
     *
     * `aisleAfter` desenha o corredor: em uma sala de 16 poltronas por fileira
     * com [4, 12], a grade sai 4 + 8 + 4. Os assentos PCD ficam na fileira de
     * acesso, com o acompanhante ao lado.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rooms(): array
    {
        return [
            [
                'id' => 1,
                'theaterId' => 1,
                'name' => 'Sala 1',
                'kind' => '2D',
                'rows' => self::rowLabels(10),
                'seatsPerRow' => 16,
                'aisleAfter' => [4, 12],
                'special' => [
                    ['seat' => 'F1', 'kind' => 'pcd'],
                    ['seat' => 'F2', 'kind' => 'acompanhante'],
                    ['seat' => 'F16', 'kind' => 'obeso'],
                ],
                'blocked' => ['A1', 'A16'],
                'cleanupMin' => 20,
            ],
            [
                'id' => 2,
                'theaterId' => 1,
                'name' => 'Sala 2',
                'kind' => '3D',
                'rows' => self::rowLabels(11),
                'seatsPerRow' => 18,
                'aisleAfter' => [5, 13],
                'special' => [
                    ['seat' => 'G1', 'kind' => 'pcd'],
                    ['seat' => 'G2', 'kind' => 'acompanhante'],
                    ['seat' => 'G17', 'kind' => 'obeso'],
                    ['seat' => 'G18', 'kind' => 'obeso'],
                ],
                'blocked' => [],
                'cleanupMin' => 25,
            ],
            [
                'id' => 3,
                'theaterId' => 1,
                'name' => 'Sala 3 — IMAX',
                'kind' => 'IMAX',
                'rows' => self::rowLabels(14),
                'seatsPerRow' => 22,
                'aisleAfter' => [6, 16],
                'special' => [
                    ['seat' => 'H1', 'kind' => 'pcd'],
                    ['seat' => 'H2', 'kind' => 'acompanhante'],
                    ['seat' => 'H21', 'kind' => 'acompanhante'],
                    ['seat' => 'H22', 'kind' => 'pcd'],
                ],
                'blocked' => ['N11', 'N12'],
                'cleanupMin' => 30,
            ],
            [
                'id' => 4,
                'theaterId' => 2,
                'name' => 'Sala 1',
                'kind' => '2D',
                'rows' => self::rowLabels(9),
                'seatsPerRow' => 14,
                'aisleAfter' => [4, 10],
                'special' => [
                    ['seat' => 'E1', 'kind' => 'pcd'],
                    ['seat' => 'E2', 'kind' => 'acompanhante'],
                ],
                'blocked' => [],
                'cleanupMin' => 20,
            ],
            [
                'id' => 5,
                'theaterId' => 2,
                'name' => 'Sala 2',
                'kind' => '2D',
                'rows' => self::rowLabels(10),
                'seatsPerRow' => 16,
                'aisleAfter' => [4, 12],
                'special' => [
                    ['seat' => 'F1', 'kind' => 'pcd'],
                    ['seat' => 'F2', 'kind' => 'acompanhante'],
                ],
                'blocked' => ['J8'],
                'cleanupMin' => 20,
            ],
            [
                'id' => 6,
                'theaterId' => 2,
                'name' => 'Sala 3 — VIP',
                'kind' => 'VIP',
                'rows' => self::rowLabels(6),
                'seatsPerRow' => 10,
                'aisleAfter' => [5],
                'special' => [
                    ['seat' => 'C1', 'kind' => 'pcd'],
                    ['seat' => 'C2', 'kind' => 'acompanhante'],
                ],
                'blocked' => [],
                'cleanupMin' => 35,
            ],
            [
                'id' => 7,
                'theaterId' => 3,
                'name' => 'Sala 1',
                'kind' => '2D',
                'rows' => self::rowLabels(9),
                'seatsPerRow' => 14,
                'aisleAfter' => [4, 10],
                'special' => [
                    ['seat' => 'E1', 'kind' => 'pcd'],
                    ['seat' => 'E2', 'kind' => 'acompanhante'],
                    ['seat' => 'E14', 'kind' => 'obeso'],
                ],
                'blocked' => [],
                'cleanupMin' => 20,
            ],
            [
                'id' => 8,
                'theaterId' => 3,
                'name' => 'Sala 2 — 3D',
                'kind' => '3D',
                'rows' => self::rowLabels(10),
                'seatsPerRow' => 16,
                'aisleAfter' => [4, 12],
                'special' => [
                    ['seat' => 'F1', 'kind' => 'pcd'],
                    ['seat' => 'F2', 'kind' => 'acompanhante'],
                ],
                'blocked' => ['B7', 'B8', 'B9'],
                'cleanupMin' => 25,
            ],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function combos(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Combo Solo',
                'description' => 'Pipoca média salgada + refrigerante 500 ml',
                'price' => 32,
                'priceOriginal' => 38,
                'seed' => 'combo-solo',
            ],
            [
                'id' => 2,
                'name' => 'Combo Casal',
                'description' => 'Pipoca grande + 2 refrigerantes 500 ml',
                'price' => 48,
                'priceOriginal' => 57,
                'seed' => 'combo-casal',
            ],
            [
                'id' => 3,
                'name' => 'Combo Família',
                'description' => '2 pipocas grandes + 4 refrigerantes + 2 chocolates',
                'price' => 89,
                'priceOriginal' => 108,
                'seed' => 'combo-familia',
            ],
            [
                'id' => 4,
                'name' => 'Combo Doce',
                'description' => 'Pipoca caramelizada + suco natural 400 ml',
                'price' => 36,
                'priceOriginal' => null,
                'seed' => 'combo-doce',
            ],
            [
                'id' => 5,
                'name' => 'Combo Matinê',
                'description' => 'Pipoca pequena + suco de caixinha — só até as 15h',
                'price' => 22,
                'priceOriginal' => 27,
                'seed' => 'combo-matine',
            ],
            [
                'id' => 6,
                'name' => 'Combo VIP',
                'description' => 'Pipoca trufada + espumante 187 ml, servido na poltrona',
                'price' => 74,
                'priceOriginal' => null,
                'seed' => 'combo-vip',
            ],
        ];
    }

    /**
     * Filmes. `rel` é o deslocamento em dias da estreia em relação a agora —
     * o mesmo `new Date(BASE ± days(n))` do React.
     *
     * @var array<int,array<string,mixed>>
     */
    private const MOVIE_SEEDS = [
        [
            'id' => 1,
            'slug' => 'o-ultimo-farol',
            'title' => 'O Último Farol',
            'originalTitle' => 'The Last Lighthouse',
            'synopsis' => 'Em uma ilha que o mapa esqueceu, o faroleiro Aurélio mantém acesa a luz que ninguém mais vem ver. Quando um naufrágio traz à praia uma mulher sem memória e uma mala cheia de cartas endereçadas a ele, o velho descobre que a solidão que escolheu tinha um remetente. Um drama sobre culpa, maré e o que a gente decide guardar.',
            'cast' => ['Nelson Ourives', 'Clara Baptista', 'Iracema Vaz', 'Otávio Rangel'],
            'director' => 'Helena Cordeiro',
            'distributor' => 'Maré Filmes',
            'durationMin' => 128,
            'rating' => '12',
            'genreIds' => [4, 8],
            'status' => 'em-cartaz',
            'rel' => -11,
            'posterSeed' => 'poster-farol',
            'backdropSeed' => 'poster-farol-back',
            'score' => 8.4,
        ],
        [
            'id' => 2,
            'slug' => 'protocolo-carvao',
            'title' => 'Protocolo Carvão',
            'originalTitle' => 'Coal Protocol',
            'synopsis' => 'Uma engenheira de segurança descobre que a usina onde trabalha nunca foi desligada — só reprogramada. Entre auditorias forjadas e um turno da noite que não consta em lugar nenhum, ela tem seis horas para provar o que viu antes que o sistema a apague junto com os registros.',
            'cast' => ['Bianca Toledo', 'Rui Marchetti', 'Samuel Antunes'],
            'director' => 'Diogo Lacerda',
            'distributor' => 'Vértice Distribuidora',
            'durationMin' => 116,
            'rating' => '14',
            'genreIds' => [1, 8],
            'status' => 'em-cartaz',
            'rel' => -4,
            'posterSeed' => 'poster-carvao',
            'backdropSeed' => 'poster-carvao-back',
            'score' => 7.6,
        ],
        [
            'id' => 3,
            'slug' => 'a-cidade-que-dorme-em-pe',
            'title' => 'A Cidade Que Dorme em Pé',
            'originalTitle' => 'A Cidade Que Dorme em Pé',
            'synopsis' => 'Três motoristas de aplicativo cruzam a madrugada de uma capital que nunca fecha. Cada corrida é uma história inteira: o passageiro que voltou para o próprio velório, a noiva que desistiu no meio do viaduto, o menino que só queria ver o mar. Uma comédia dramática sobre a cidade vista pelo retrovisor.',
            'cast' => ['Wagner Peçanha', 'Lourdes Ipiranga', 'Kiko Vasques', 'Tereza Nunes'],
            'director' => 'Marina Sampaio',
            'distributor' => 'Jangada Filmes',
            'durationMin' => 104,
            'rating' => '12',
            'genreIds' => [3, 4],
            'status' => 'em-cartaz',
            'rel' => -18,
            'posterSeed' => 'poster-cidade',
            'backdropSeed' => 'poster-cidade-back',
            'score' => 8.1,
        ],
        [
            'id' => 4,
            'slug' => 'bicho-do-mato',
            'title' => 'Bicho do Mato',
            'originalTitle' => 'Bicho do Mato',
            'synopsis' => 'Tiúba é um tamanduá desastrado que se perdeu do bando e foi parar no quintal de uma escola rural. Para voltar ao cerrado, ele vai precisar da ajuda de uma turma do quinto ano, de um cachorro que se acha onça e de um mapa desenhado com giz de cera.',
            'cast' => ['Vozes: Paulinho Curió', 'Dona Marieta', 'Zeca Bragança'],
            'director' => 'Rafael Pontes',
            'distributor' => 'Cerrado Animation',
            'durationMin' => 92,
            'rating' => 'L',
            'genreIds' => [2, 3],
            'status' => 'em-cartaz',
            'rel' => -25,
            'posterSeed' => 'poster-bicho',
            'backdropSeed' => 'poster-bicho-back',
            'score' => 7.9,
        ],
        [
            'id' => 5,
            'slug' => 'orbita-morta',
            'title' => 'Órbita Morta',
            'originalTitle' => 'Dead Orbit',
            'synopsis' => 'A tripulação da estação Caiçara acorda de um sono de dezoito meses e encontra a Terra sem responder. Enquanto o oxigênio dura, seis pessoas precisam decidir se descem para um planeta em silêncio ou se continuam girando em volta de uma resposta que talvez nunca venha.',
            'cast' => ['Adriana Yoshida', 'Caio Bettencourt', 'Nilza Farias', 'Ivan Krieger'],
            'director' => 'Sofia Vasconcelos',
            'distributor' => 'Órion Pictures BR',
            'durationMin' => 141,
            'rating' => '14',
            'genreIds' => [6, 8],
            'status' => 'em-cartaz',
            'rel' => -7,
            'posterSeed' => 'poster-orbita',
            'backdropSeed' => 'poster-orbita-back',
            'score' => 8.8,
        ],
        [
            'id' => 6,
            'slug' => 'a-casa-do-meio-dia',
            'title' => 'A Casa do Meio-Dia',
            'originalTitle' => 'The Noon House',
            'synopsis' => 'A família Aguiar herda um casarão no interior onde os relógios param sempre ao meio-dia. O que começa como piada de mudança vira contagem regressiva quando descobrem que alguém — ou alguma coisa — está aproveitando o minuto em que o tempo não anda.',
            'cast' => ['Renata Bulhões', 'Téo Machado', 'Anselmo Braga'],
            'director' => 'Gustavo Peixoto',
            'distributor' => 'Vértice Distribuidora',
            'durationMin' => 98,
            'rating' => '16',
            'genreIds' => [5, 8],
            'status' => 'em-cartaz',
            'rel' => -2,
            'posterSeed' => 'poster-casa',
            'backdropSeed' => 'poster-casa-back',
            'score' => 6.9,
        ],
        [
            'id' => 7,
            'slug' => 'meu-chefe-e-um-golfinho',
            'title' => 'Meu Chefe É um Golfinho',
            'originalTitle' => 'My Boss Is a Dolphin',
            'synopsis' => 'Depois de um acidente com um aparelho de tradução animal, o gerente regional mais temido da empresa acorda no corpo de um golfinho do aquário municipal. Para reverter, ele vai precisar da estagiária que demitiu na sexta-feira — a única pessoa que ainda o entende.',
            'cast' => ['Dedé Villanova', 'Cacá Prado', 'Isabel Sacramento'],
            'director' => 'Bruno Tavares',
            'distributor' => 'Jangada Filmes',
            'durationMin' => 101,
            'rating' => '10',
            'genreIds' => [3],
            'status' => 'em-cartaz',
            'rel' => -14,
            'posterSeed' => 'poster-golfinho',
            'backdropSeed' => 'poster-golfinho-back',
            'score' => 6.2,
        ],
        [
            'id' => 8,
            'slug' => 'linha-de-corte',
            'title' => 'Linha de Corte',
            'originalTitle' => 'Linha de Corte',
            'synopsis' => 'Documentário rodado durante quatro safras com os cortadores de cana do vale do Paranapanema. Sem narração: só o som do facão, o rádio de pilha e as conversas de quem levanta às três da manhã há trinta anos.',
            'cast' => [],
            'director' => 'Ana Lúcia Ferrão',
            'distributor' => 'Maré Filmes',
            'durationMin' => 87,
            'rating' => '12',
            'genreIds' => [7],
            'status' => 'em-cartaz',
            'rel' => -21,
            'posterSeed' => 'poster-corte',
            'backdropSeed' => 'poster-corte-back',
            'score' => 9.1,
        ],
        [
            'id' => 9,
            'slug' => 'tempestade-classe-5',
            'title' => 'Tempestade Classe 5',
            'originalTitle' => 'Category Five',
            'synopsis' => 'Um caçador de tempestades aposentado volta ao trabalho quando o furacão que matou seu irmão dá sinais de repetir a rota, vinte anos depois. Ação de catástrofe com a maior sequência de tornado já filmada em IMAX.',
            'cast' => ['Duda Marinho', 'Sergei Almendra', 'Yasmin Cordovil'],
            'director' => 'Ted Kowalski',
            'distributor' => 'Órion Pictures BR',
            'durationMin' => 119,
            'rating' => '12',
            'genreIds' => [1, 6],
            'status' => 'em-breve',
            'rel' => 3,
            'posterSeed' => 'poster-tempestade',
            'backdropSeed' => 'poster-tempestade-back',
            'score' => 7.2,
        ],
        [
            'id' => 10,
            'slug' => 'carta-para-o-inverno',
            'title' => 'Carta para o Inverno',
            'originalTitle' => 'Letter to Winter',
            'synopsis' => 'Uma professora aposentada começa a responder as cartas que encontra dentro dos livros doados à biblioteca municipal. Uma delas é de 1974 e ainda espera resposta.',
            'cast' => ['Lúcia Amarante', 'Bento Siqueira'],
            'director' => 'Helena Cordeiro',
            'distributor' => 'Maré Filmes',
            'durationMin' => 111,
            'rating' => '10',
            'genreIds' => [4],
            'status' => 'em-breve',
            'rel' => 10,
            'posterSeed' => 'poster-carta',
            'backdropSeed' => 'poster-carta-back',
            'score' => 8.0,
        ],
        [
            'id' => 11,
            'slug' => 'nucleo-zero',
            'title' => 'Núcleo Zero',
            'originalTitle' => 'Zero Core',
            'synopsis' => 'Continuação direta de Órbita Morta. O que a tripulação encontrou lá embaixo tem nome, e o nome está em todos os manuais que ninguém leu.',
            'cast' => ['Adriana Yoshida', 'Caio Bettencourt'],
            'director' => 'Sofia Vasconcelos',
            'distributor' => 'Órion Pictures BR',
            'durationMin' => 135,
            'rating' => '14',
            'genreIds' => [6, 1],
            'status' => 'em-breve',
            'rel' => 24,
            'posterSeed' => 'poster-nucleo',
            'backdropSeed' => 'poster-nucleo-back',
            'score' => 0,
        ],
        [
            'id' => 12,
            'slug' => 'sambaqui',
            'title' => 'Sambaqui',
            'originalTitle' => 'Sambaqui',
            'synopsis' => 'Arqueóloga volta ao litoral onde cresceu para escavar um sítio de cinco mil anos e encontra a própria família enterrada na disputa pela terra.',
            'cast' => ['Joana Belchior', 'Ubiratã Melo'],
            'director' => 'Marina Sampaio',
            'distributor' => 'Jangada Filmes',
            'durationMin' => 123,
            'rating' => '14',
            'genreIds' => [4, 8],
            'status' => 'encerrado',
            'rel' => -70,
            'posterSeed' => 'poster-sambaqui',
            'backdropSeed' => 'poster-sambaqui-back',
            'score' => 8.6,
        ],
    ];

    /** @var array<int,string> */
    private const CUSTOMER_NAMES = [
        'Ana Beatriz Rocha', 'Carlos Eduardo Lima', 'Mariana Prado', 'Rafael Nogueira',
        'Juliana Castro', 'Bruno Sampaio', 'Patrícia Amaral', 'Diego Fontana',
        'Letícia Bandeira', 'Marcos Vinícius Reis', 'Camila Duarte', 'Thiago Salles',
        'Fernanda Guedes', 'Rodrigo Bastos', 'Larissa Pontes', 'André Coutinho',
        'Vanessa Tavares', 'Gustavo Ribeiro', 'Priscila Monteiro', 'Leonardo Braga',
        'Isabela Cardoso', 'Felipe Andrade', 'Renata Vilela', 'Otávio Meireles',
        'Débora Falcão', 'Henrique Bittencourt', 'Aline Serrano', 'Vitor Hugo Paiva',
        'Natália Queiroz', 'Eduardo Mendonça', 'Sabrina Leal', 'Paulo Ricardo Neves',
        'Cristiane Moraes', 'Alexandre Pimenta', 'Bruna Carvalho', 'Danilo Estevão',
        'Michele Aragão', 'Ricardo Sanches', 'Tatiane Borges', 'Wesley Camargo',
    ];

    /** Horários de início candidatos, na ordem em que a sala abre. */
    private const START_HOURS = [13, 15, 17, 19, 21];

    /** Programação da rede: quais filmes rodam em qual sala. */
    private const ROOM_PROGRAM = [
        1 => [3, 7, 1],
        2 => [2, 5, 6],
        3 => [5, 9, 2],
        4 => [4, 3, 8],
        5 => [1, 6, 7],
        6 => [5, 1],
        7 => [4, 7, 3],
        8 => [2, 6, 5],
    ];

    /** @var array<string,array{full:int,half:int}> */
    private const PRICE_TABLE = [
        '2D' => ['full' => 34, 'half' => 17],
        '3D' => ['full' => 44, 'half' => 22],
        'IMAX' => ['full' => 58, 'half' => 29],
        'VIP' => ['full' => 72, 'half' => 36],
    ];

    // =====================================================================
    // Coleções derivadas
    // =====================================================================

    /** @return array<int,array<string,mixed>> */
    public static function movies(): array
    {
        return self::$cache['movies'] ??= array_map(static function (array $seed): array {
            $movie = $seed;
            unset($movie['rel']);
            $movie['releaseAt'] = self::iso(self::nowMs() + $seed['rel'] * 86400000);

            return $movie;
        }, self::MOVIE_SEEDS);
    }

    /** @return array<int,array<string,mixed>> */
    public static function customers(): array
    {
        return self::$cache['customers'] ??= array_map(
            static function (string $name, int $i): array {
                $r = self::rng(self::seedHash('cust-'.$name));
                $parts = explode(' ', $name);
                $first = mb_strtolower($parts[0]);
                $last = mb_strtolower($parts[count($parts) - 1]);
                // A ordem das chamadas do PRNG é a mesma do template literal do
                // React: dois números do documento, depois a data, depois os pontos.
                $docA = 100 + (int) floor($r() * 800);
                $docB = 100 + (int) floor($r() * 800);
                $joined = 30 + (int) floor($r() * 700);

                return [
                    'id' => $i + 1,
                    'name' => $name,
                    'email' => $first.'.'.$last.'@exemplo.com.br',
                    'avatar' => self::avatar($name),
                    'document' => '***.'.$docA.'.'.$docB.'-**',
                    'joinedAt' => self::iso(self::nowMs() - $joined * 86400000),
                    'points' => (int) floor($r() * 1800),
                ];
            },
            self::CUSTOMER_NAMES,
            array_keys(self::CUSTOMER_NAMES)
        );
    }

    /**
     * Grade de sessões, de ontem (-1) a +6 dias.
     *
     * Cada sala recebe de 3 a 5 sessões por dia, em horários que já respeitam
     * duração do filme + limpeza — a mesma regra que o editor cobra do gerente.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function sessions(): array
    {
        if (isset(self::$cache['sessions'])) {
            return self::$cache['sessions'];
        }

        $movies = self::movies();
        $rooms = self::rooms();
        $out = [];
        $id = 1;

        for ($d = -1; $d <= 6; $d++) {
            $dayStartMs = self::dayStartMs($d);
            $weekday = (int) self::localDate($dayStartMs)->format('w');
            $isWeekend = $weekday === 0 || $weekday === 6;

            foreach ($rooms as $room) {
                $program = self::ROOM_PROGRAM[$room['id']];
                $r = self::rng(self::seedHash('sess-'.$room['id'].'-'.$d));
                // Fim de semana ganha uma sessão a mais; a sala VIP roda menos.
                $count = $room['kind'] === 'VIP' ? ($isWeekend ? 4 : 3) : ($isWeekend ? 5 : 4);

                $cursorMs = 0;
                for ($i = 0; $i < $count; $i++) {
                    $movieId = $program[$i % count($program)];
                    $movie = null;
                    foreach ($movies as $candidate) {
                        if ($candidate['id'] === $movieId) {
                            $movie = $candidate;
                            break;
                        }
                    }
                    if ($movie === null) {
                        continue;
                    }
                    // Filme "em breve" só entra na grade a partir da estreia.
                    if (self::msFromIso($movie['releaseAt']) > $dayStartMs + 86400000) {
                        continue;
                    }

                    $hour = self::START_HOURS[$i % count(self::START_HOURS)];
                    $minute = $i % 2 === 0 ? 0 : 30;
                    $startsAt = self::slotMs($d, $hour, $minute);
                    // Empurra para depois do fim da sessão anterior desta sala.
                    if ($startsAt < $cursorMs) {
                        $startsAt = $cursorMs;
                    }
                    $cursorMs = $startsAt + ($movie['durationMin'] + $room['cleanupMin']) * 60000;

                    $price = self::PRICE_TABLE[$room['kind']];
                    // Animação e livre saem dubladas; o resto alterna — e o PRNG
                    // só é consultado quando a primeira condição falha.
                    $audio = ($movie['rating'] === 'L' || in_array(2, $movie['genreIds'], true))
                        ? 'dublado'
                        : ($r() < 0.45 ? 'dublado' : 'legendado');

                    $out[] = [
                        'id' => $id++,
                        'movieId' => $movieId,
                        'roomId' => $room['id'],
                        'startsAt' => self::iso($startsAt),
                        'format' => $room['kind'],
                        'audio' => $audio,
                        'priceFull' => $price['full'],
                        'priceHalf' => $price['half'],
                    ];
                }
            }
        }

        return self::$cache['sessions'] = $out;
    }

    // =====================================================================
    // Buscas usadas pelo servidor (título da página, 404)
    // =====================================================================

    /** @return array<string,mixed>|null */
    public static function movieBySlug(string $slug): ?array
    {
        foreach (self::movies() as $movie) {
            if ($movie['slug'] === $slug) {
                return $movie;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    public static function movieById(int $id): ?array
    {
        foreach (self::movies() as $movie) {
            if ($movie['id'] === $id) {
                return $movie;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    public static function sessionById(int $id): ?array
    {
        foreach (self::sessions() as $session) {
            if ($session['id'] === $id) {
                return $session;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    public static function roomById(int $id): ?array
    {
        foreach (self::rooms() as $room) {
            if ($room['id'] === $id) {
                return $room;
            }
        }

        return null;
    }

    // =====================================================================
    // Utilitários
    // =====================================================================

    /**
     * Mesmo hash do React (`h = (h * 31 + charCodeAt(i)) >>> 0`), lendo
     * unidades UTF-16 para bater com `String.prototype.charCodeAt`.
     */
    public static function seedHash(string $s): int
    {
        $u = mb_convert_encoding($s, 'UTF-16LE', 'UTF-8');
        $h = 0;
        $len = strlen($u);
        for ($i = 0; $i < $len; $i += 2) {
            $code = ord($u[$i]) | (ord($u[$i + 1]) << 8);
            $h = ($h * 31 + $code) % 4294967296;
        }

        return $h;
    }

    private static function imgCategory(string $seed): string
    {
        $s = mb_strtolower($seed);
        if (preg_match('/avatar|cliente|people|person|profile|user/u', $s)) {
            return 'people';
        }
        if (preg_match('/combo|pipoca|snack|bomboniere|refri|doce/u', $s)) {
            return 'snack';
        }
        if (preg_match('/sala|room|projec|tela|hall|foyer/u', $s)) {
            return 'room';
        }

        return 'poster';
    }

    private static function unsplash(string $id, int $w, int $h): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}&h={$h}&fit=crop&q=70&auto=format";
    }

    /** URL determinística por semente — cartazes, cenas, combos e avatares. */
    public static function image(string $seed, int $w = 960, int $h = 640): string
    {
        $ids = self::IMG[self::imgCategory($seed)];

        return self::unsplash($ids[self::seedHash('cn-'.$seed) % count($ids)], $w, $h);
    }

    /** Avatar quadrado (conjunto `people`) — clientes da rede. */
    public static function avatar(string $seed): string
    {
        $ids = self::IMG['people'];

        return self::unsplash($ids[self::seedHash('cn-av-'.$seed) % count($ids)], 120, 120);
    }

    /** Instante da requisição em milissegundos (o `BASE` do mock). */
    public static function nowMs(): int
    {
        return self::$now ??= (int) floor(microtime(true) * 1000);
    }

    /** ISO 8601 em UTC com milissegundos, igual ao `Date#toISOString()`. */
    private static function iso(int $ms): string
    {
        $seconds = intdiv($ms, 1000);
        $millis = $ms - $seconds * 1000;
        if ($millis < 0) {
            $seconds -= 1;
            $millis += 1000;
        }

        return gmdate('Y-m-d\TH:i:s', $seconds).'.'.str_pad((string) $millis, 3, '0', STR_PAD_LEFT).'Z';
    }

    private static function msFromIso(string $iso): int
    {
        $d = new \DateTimeImmutable($iso);

        return ((int) $d->format('U')) * 1000 + (int) $d->format('v');
    }

    private static function localDate(int $ms): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.intdiv($ms, 1000)))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /** Meia-noite local do dia com deslocamento em dias a partir de hoje. */
    private static function dayStartMs(int $offsetDays): int
    {
        $d = self::localDate(self::nowMs() + $offsetDays * 86400000)->setTime(0, 0, 0, 0);

        return ((int) $d->format('U')) * 1000;
    }

    /** Horário de uma sessão: dia +offset, às HH:MM (fuso local), em ms. */
    private static function slotMs(int $offsetDays, int $hour, int $minute = 0): int
    {
        $d = self::localDate(self::nowMs() + $offsetDays * 86400000)->setTime($hour, $minute, 0, 0);

        return ((int) $d->format('U')) * 1000;
    }

    /**
     * `s = (s * 1664525 + 1013904223) >>> 0` — o produto cabe em 2^53, então o
     * float do JS e o inteiro de 64 bits do PHP dão exatamente o mesmo valor.
     *
     * @return \Closure(): float
     */
    private static function rng(int $seed): \Closure
    {
        $s = $seed % 4294967296;

        return static function () use (&$s): float {
            $s = ($s * 1664525 + 1013904223) % 4294967296;

            return $s / 4294967296;
        };
    }
}
