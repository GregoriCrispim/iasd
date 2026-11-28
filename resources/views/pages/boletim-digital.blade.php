@extends('layouts.app')

@section('title', 'Boletim Digital - IASD Central de Brasília')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/boletim-digital.css') }}">
@endpush

@php
    $boletimBase = 'img/boletim/boletim_28_11_2026';
    $oracaoMinBase = $boletimBase . '/M. Oração';

    $linkify = static function (?string $text): ?string {
        if ($text === null || $text === '') {
            return $text;
        }

        return preg_replace(
            '~(https?://[^\s<]+)~',
            '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
            $text
        );
    };

    $boletins = [
        // Com descrição (script DOCX) — ordem do script
        [
            'type' => 'image',
            'src' => $boletimBase . '/One Voice.jpg',
            'alt' => 'One Voice 27 — mobilização missionária global',
            'title' => 'One Voice',
            'text' => 'O OneVoice27 é o projeto global de mobilização missionária da Igreja Adventista do Sétimo Dia, que conduzirá toda a igreja mundial a um mesmo esforço evangelístico. O lançamento oficial aconteceu no dia 5 de setembro deste ano. Lançada no segundo semestre de 2025 e planejada para ser uma grande celebração em setembro de 2027, marcando os 2.000 anos do batismo de Jesus Cristo. A Divisão Sul-Americana lidera a mobilização de todas as suas Uniões, Associações, Missões e igrejas locais para que participem em uma estratégia digital unificada. Participe conosco deste projeto.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/CAMISETAS ONVOICE27.png',
            'alt' => 'Camisetas One Voice 27',
            'title' => 'Camisetas One Voice 27',
            'text' => 'One Voice27 nos une em uma grande missão global: apresentar Jesus Cristo ao mundo com uma mensagem bíblica unificada. Faça parte deste movimento e leve essa identidade no peito! Adquira sua camiseta OneVoice27. Vamos juntos falar em uma só voz, afinal, Jesus faz tudo novo. Acesse o link https://forms.gle/4W8Q2e8YoeGQ8nKJA e encomende a sua!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Entre Elas.jpg',
            'alt' => 'Entre Elas — encontro remarcado',
            'title' => 'Entre Elas',
            'text' => 'Queridas mulheres, o encontro Entre Elas: Imagem com propósito, previsto para o dia 29 de novembro, será remarcado. Assim que a nova data for confirmada, vamos divulgá-la por aqui. Agradecemos a compreensão e esperamos vocês para esse momento especial! Ministério da Mulher | Igreja Adventista Central de Brasília.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Oi Amiga!.jpg',
            'alt' => 'Oi Amiga — capacitação para estudos bíblicos',
            'title' => 'Oi Amiga',
            'text' => 'Se você tem o desejo de compartilhar a Palavra de Deus, mas nunca deu um estudo bíblico e não sabe por onde começar, este convite é para você. As reuniões serão on-line. Nosso objetivo é apresentar um material exclusivo e compartilhar dicas práticas e simples para capacitar você a iniciar estudos bíblicos com as amigas que têm participado dos eventos da nossa igreja. Não se preocupe com a falta de experiência: este será um espaço de apoio, aprendizado e encorajamento mútuo. Queremos caminhar de mãos dadas com você nessa missão. Reserve a sua agenda. Acesse o link e inscreva-se: https://docs.google.com/forms/d/e/1FAIpQLSfyTOpyHObLtKZi4doWD-2094Yoy5GAEN9cm0oSxQZK-isRZQ/viewform',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Ceia.jpg',
            'alt' => 'Ceia do Senhor — 12/12',
            'title' => 'Ceia',
            'text' => 'No sábado, dia 12/12, a partir das 8h30, celebraremos a última Ceia do Senhor do ano de 2026. Nossa programação começará com a cerimônia do lava-pés. Venha participar desse momento especial conosco!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Culto da virada (Apresentação).jpg',
            'alt' => 'Culto Pôr do Sol Virada — 31/12',
            'title' => 'Pôr do Sol',
            'text' => 'Na quinta-feira, 31/12, ao pôr do sol, a partir das 18h30, celebraremos o nosso tradicional Culto de Ação de Graças. Venha agradecer conosco pelo ano que se encerra!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Oficina de Costura Criativa.jpg',
            'alt' => 'Oficina de Costura Criativa — cronograma',
            'title' => 'Oficina Criativa',
            'text' => 'Use sua criatividade para criar! Faça um curso da Oficina de Costura Criativa e aprenda a confeccionar lindas peças, com duração de apenas dois meses (outubro e novembro). Não perca essa chance, acesse o link: https://wa.me/qr/ZME25VEMZLTBI1 e faça já a sua inscrição! Para iniciantes e aprendizes. Dias e horário: terças e quintas-feiras, pela manhã. Outubro (Módulo 1) — Peças: estojo, ecobag, scrunchie, mochila, viseira e chapéu para praia de tecido. Datas: 06/10 e 08/10, 13/10 e 15/10, 20/10 e 22/10, 27/10 e 29/10. Novembro (Módulo 2) — Peças: mesa posta para o Natal. Datas: 03/11 e 05/11, 10/11 e 12/11, 17/11 e 19/11, 24/11 e 26/11. Materiais necessários: tecido, manta R1 colante, tesoura, linha, agulha, viés, zíper de metro, cursor, elástico médio, fita para alças da ecobag e mochila, metal para regular alça. Investimento: R$ 120,00 por mês. Pagamento: pix.centralbsb.aplac@adventistas.org Atenção! Após o pagamento, por favor envie o comprovante no WhatsApp da Professora Annelise Tisi.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Costura.jpg',
            'alt' => 'Oficinas de Costura Criativa, Modelagem e Bordado',
            'title' => 'Oficina de Costura Criativa',
            'text' => 'Você tem vontade de aprender, desenvolver um talento ou, simplesmente, reservar um tempinho para criar e conviver? A Igreja Adventista Central de Brasília está oferecendo novos cursos de artesanato, com opções para diferentes interesses e habilidades! Costura Criativa — terças e quintas-feiras, das 9h às 12h, professora Anellise, R$ 120,00 mensais. Modelagem — domingos, das 9h às 12h, professora Sheila, R$ 50,00 mensais. Bordado e crochê à mão livre — domingos, das 9h às 12h, professora Maricélia, R$ 50,00 mensais. Pagamento: pix.centralbsb.aplac@adventistas.org Atenção! Após o pagamento, por favor envie o comprovante no WhatsApp da Professora Sheila. Mais do que aprender uma técnica, queremos proporcionar um espaço de criatividade, aprendizado, convivência e troca de experiências. Inscrições e informações: Sheila – Coordenadora dos cursos – (61) 98361-9519. Venha aprender, criar e descobrir novos talentos!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Meu Talento.jpeg',
            'alt' => 'Meu Talento Meu Ministério',
            'title' => 'Meu Talento Meu Ministério',
            'text' => 'Sirva com propósito em um de nossos ministérios! Todos nós fomos presenteados com dons únicos para edificar a comunidade e glorificar a Deus. Convidamos você a dedicar seus talentos e fazer a diferença em nossa igreja. Acesse o link https://adventistascentralbrasilia.org/talento e inscreva-se para servir. “Cada um exerça o dom que recebeu para servir aos outros, administrando fielmente a graça de Deus nas suas múltiplas formas.” 1 Pedro 4:10',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Voluntariado.jpeg',
            'alt' => 'Voluntariado',
            'title' => 'Voluntariado',
            'text' => 'Seja voluntário em um de nossos ministérios! Acesse o link e escolha o departamento da igreja que mais combina com você. https://forms.gle/yBKYhMg3V7Rcd8uY6',
        ],
        [
            'type' => 'image',
            'src' => $oracaoMinBase . '/Oração 21-11.jpg',
            'alt' => 'Reunião de Oração — férias até março de 2027',
            'title' => 'Reunião de Oração',
            'text' => 'Estamos de férias e retornaremos em Março de 2027. Até lá!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Entrega de livros.jpg',
            'alt' => 'Entrega de livros — Impacto Esperança',
            'title' => 'Entrega de Livros',
            'text' => 'A marcha do ano não diminui o passo e o nosso propósito segue firme! Novembro se apresenta renovando as nossas energias e abrindo espaço para multiplicarmos ainda mais a mensagem do Impacto Esperança. Cada livro espalhado funciona como uma semente de mudança, o atendimento a um clamor em oração e um ponto de luz no caminho de quem busca respostas. A hora do engajamento chegou, e o seu apoio é fundamental para fazermos essa rede de fé tocar um número ainda maior de vidas. Organize o seu tempo, una forças conosco nessa verdadeira força-tarefa e deixe a sua marca neste mês de novembro! Faça uma visita ao Centro White, garanta os materiais da sua semana e seja um verdadeiro agente de transformação. Vamos juntos vestir essa camisa e encarar esse desafio em novembro?',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Doutores.jpeg',
            'alt' => 'Doutores de Esperança',
            'title' => 'Doutores de Esperança',
            'text' => 'Junte-se aos Doutores de Esperança! Você já sentiu o desejo de levar um abraço, um sorriso e uma palavra de conforto para quem mais precisa? Nossos plantões estão de volta, e queremos convidar você para fazer parte dessa missão transformadora! Quer participar, mas ainda não faz parte do grupo? Esta é a sua oportunidade! Você pode começar acompanhando a nossa equipe como observador, conhecendo de perto a dinâmica do projeto antes de dar o próximo passo. Venha vivenciar essa experiência cheia de amor, empatia e alegria com a gente. Como posso me inscrever? Entre em contato agora mesmo com a Lu Mesquita pelo link https://wa.me/message/7M6UOXXMBRWRI1 e garanta as informações para participar. Venha fazer a diferença na vida de alguém e descubra a alegria de servir!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Rádio NT.jpeg',
            'alt' => 'Rádio Novo Tempo 92.9 FM em Brasília',
            'title' => 'Rádio Novo Tempo',
            'text' => 'É com muita alegria que anunciamos a chegada da Rádio Novo Tempo à capital federal, levando fé, música e mensagens que renovam as forças a cada dia. O lançamento oficial ocorreu no dia 24 de julho. Prepare o seu rádio, sintonize a 92.9 FM e compartilhe essa novidade com quem você ama.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/SGI.jpg',
            'alt' => 'SGI — Sistema de Gerenciamento de Interessados',
            'title' => 'SGI',
            'text' => 'Está no ar o SGI - Sistema de Gerenciamento de Interessados. Querido membro, se você está estudando a Bíblia com alguém, a Igreja Central conta agora com um sistema de cadastro de interessados, o SGI, onde você poderá se cadastrar como Instrutor bíblico e cadastrar seus alunos. Nele você contará com o apoio do Ministério Pessoal e com estudos bíblicos especialmente preparados. Aponte seu celular para o QR CODE que está na tela e faça hoje mesmo o seu cadastro. E se você é visitante: Que bom que você veio! É uma alegria tê-lo conosco. Se você está nos visitando pela primeira vez e gostaria que orássemos por você ou tem interesse em estudar a Bíblia, acesse o nosso site https://aplac.sgi7.com.br/ ou procure nossa equipe de recepção, preencha o cartão de visitas que teremos o maior prazer em atendê-lo.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Cópia de Projeto Maná 2027  - TelãoYoutube.jpg',
            'alt' => 'Projeto Maná — Lição da Escola Sabatina',
            'title' => 'Maná',
            'text' => 'A vida é feita de escolhas. E uma delas é decidir o que vai ocupar um espaço na nossa rotina. Assinar a Lição da Escola Sabatina é mais do que receber um material em casa. É escolher alimentar a fé, aprofundar o conhecimento da Palavra e reservar, todos os dias, um momento para estar com Deus. No Projeto Maná, queremos incentivar uma igreja que não apenas ouve sobre a Bíblia, mas que a estuda, vive e compartilha. Faça parte desse movimento. Assine a Lição da Escola Sabatina e transforme seu estudo em um compromisso diário com Deus. Acesse: https://projetomana.cpb.com.br/ ou pelo WhatsApp: (61) 98235-0008 ou ligue: (61) 3321-2021 ou 0800 979 0666.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Tersouros do Céu.jpeg',
            'alt' => 'App Tesouros do Céu',
            'title' => 'App de Adoração para Crianças',
            'text' => 'A APLaC lança APP gratuito para ensinar educação financeira para as novas gerações. "Tesouros do Céu" é uma ferramenta didática e divertida que reúne tarefas, pontos, avatares bíblicos e devocional diário para ajudar os pais a ensinar mordomia cristã desde a infância. https://noticias.adventistas.org/pt/tesouros-do-ceu/',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Saúde.jpeg',
            'alt' => 'Classe de Saúde — câncer de próstata',
            'title' => 'Classe de Saúde',
            'text' => 'Câncer de próstata — da base patológica ao diagnóstico precoce. O câncer de próstata é uma das neoplasias malignas mais relevantes na saúde masculina. Caracteriza-se, predominantemente, pelo desenvolvimento de adenocarcinomas, decorrentes de alterações celulares, moleculares e genéticas que favorecem a proliferação desordenada das células glandulares. Seu desenvolvimento está associado a fatores como envelhecimento, predisposição genética e histórico familiar. Um dos principais desafios é que a doença pode permanecer assintomática em suas fases iniciais. Compreender sua anatomia, histologia e evolução patológica é essencial para aprimorar a investigação clínica e o diagnóstico precoce, que envolve avaliação médica, PSA, exames de imagem e, quando indicada, biópsia. Ciência, informação qualificada e acompanhamento médico são fundamentais para a prevenção, a detecção oportuna e o cuidado integral com a saúde do homem.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Classe pós-batismo.jpg',
            'alt' => 'Classe Pós-Batismo',
            'title' => 'Classe Pós-Batismo',
            'text' => 'Queridos membros, aos sábados, às 10h45, na Sala do Ministério de Oração, acontece o Programa de Discipulado da Classe Pós-Batismal de 2026. Este projeto é voltado para quem se batizou entre 2023 e 2026 ou para membros que ainda não participaram desse programa e desejam fortalecer a fé, conhecendo a fundo a história, a organização, a missão global e o estilo de vida da Igreja Adventista. Para garantir sua vaga, você deverá acessar o link https://wa.me/qr/WFZC7FAE4POAK1 para se inscrever ou falar diretamente com o líder do Ministério Pessoal, irmão Alexandre Tinoco. Participe!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Francês.jpeg',
            'alt' => 'Classe de Escola Sabatina em Francês',
            'title' => 'Classe de Francês',
            'text' => 'Temos uma excelente notícia para os amantes de idiomas e do estudo da Palavra: a Classe de Escola Sabatina em Francês está de volta! Todo sábado, às 10h, na Igreja Adventista Internacional “BIC”, espaço dedicado a adultos que desejam aprofundar seu conhecimento no idioma francês enquanto estudamos a Bíblia juntos. É uma oportunidade maravilhosa para aprender e compartilhar em comunidade. Entre no nosso grupo de WhatsApp para receber todos os detalhes e materiais. https://chat.whatsapp.com/KcWLeUItuvWEnZ27s6Xs67?mode=gi_t À bientôt!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/DBV.jpg',
            'alt' => 'Apoie um Desbravador — Campori DSA 2027',
            'title' => 'Apoie um Desbravador',
            'text' => 'O Clube de Desbravadores Cruzeiro do Sul convida nossa amada igreja a investir no futuro espiritual de nossas crianças no Campori da DSA 2027, em Barretos/SP. Adote um desbravador com sua oferta generosa e ajude a fortalecer a fé, moldar o caráter cristão e proporcionar uma experiência transformadora. Unam-se a nós nesta linda missão e façam a diferença nessa jornada inesquecível. Doe pelo aplicativo 7me no campo ofertas Desbravadores. Sua contribuição fará toda a diferença!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Quartas de Poder 2026.jpg',
            'alt' => 'Quartas de Poder',
            'title' => 'Quartas de Poder',
            'text' => 'Convidamos toda a comunidade para os cultos especiais do projeto Quartas de Poder, que serão realizados nas últimas quartas-feiras de cada mês, sempre às 19h30, com o tema "O Poder do Espírito". A programação das últimas quartas-feiras do mês é dedicada ao fortalecimento da vida de oração da igreja local, integrando momentos de louvor, orações de agradecimento e testemunhos de respostas de oração alcançadas pela nossa comunidade. Contamos com a sua presença para juntos buscarmos ao Senhor em oração.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Sementes Musicais.jpg',
            'alt' => 'Sementes Musicais — flautas doces',
            'title' => 'Sementes Musicais',
            'text' => 'O projeto de musicalização através das flautas doces denominado Sementes Musicais está de volta, oferecendo aulas totalmente gratuitas e abertas ao público. Voltada para quem deseja aprender a tocar um instrumento ou aperfeiçoar sua técnica, a iniciativa ocorre semanalmente, todos os sábados, às 15h30, sendo necessário apenas levar a própria flauta para participar. Os encontros acontecem na sala da Saúde, as inscrições são feitas presencialmente. Venha tocar conosco!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Aulas CEMAB.jpg',
            'alt' => 'CEMAB — matrículas abertas',
            'title' => 'CEMAB',
            'text' => 'O Centro Musical Adventista de Brasília está com matrículas abertas. O futuro musical do seu filho começa aqui! Queridos pais e responsáveis, as matrículas para o 2º módulo de 2026 do CEMAB já estão abertas! Sabemos como a música é fundamental para o desenvolvimento do foco, da criatividade e da disciplina das crianças e jovens. Por isso, preparamos um semestre com muita prática e aprendizado! Vagas limitadas: garanta o melhor horário para a rotina do seu filho. Clique no link e garanta agora mesmo sua vaga: https://forms.cloud.microsoft/Pages/ResponsePage.aspx?id=DQSIkWdsW0yxEjajBLZtrQAAAAAAAAAAAAMAAbJLm9tUNzdTWjRUSzZPNzFUUVlOODRYOFdGRVRRNC4u',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Orquestra CEMAB.jpg',
            'alt' => 'Orquestra CEMAB',
            'title' => 'Orquestra CEMAB',
            'text' => 'A Orquestra CEMAB retoma suas atividades. Os ensaios acontecem semanalmente e são totalmente gratuitos; nossos encontros acontecem na Sala da Orquestra do CEMAB. Voltada para instrumentistas de todos os níveis que desejam integrar o grupo musical, a iniciativa ocorre todos os sábados, às 15h30, com inscrições realizadas presencialmente no próprio local, sendo necessário apenas levar o instrumento para participar.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Clube do Livro.jpg',
            'alt' => 'Clube do Livro Cristão',
            'title' => 'Clube do Livro',
            'text' => 'Descubra novas perspectivas e aprofunde sua fé em nossa comunidade literária. O Clube do Livro Cristão é um espaço dedicado à leitura reflexiva, à comunhão e ao debate de obras que edificam a mente e o espírito. Nossos encontros ocorrem quinzenalmente às terças-feiras, às 19h30, em formato online, permitindo a participação de qualquer lugar, complementados por uma reunião presencial mensal para estreitar os laços de fraternidade. Venha caminhar conosco nessa jornada de aprendizado e crescimento espiritual; faça parte do nosso grupo e acompanhe as próximas leituras através do link: https://chat.whatsapp.com/JISpyFzQWaz5FflxofhNfs',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/PG Jovem.jpg',
            'alt' => 'Pequeno Grupo Jovem',
            'title' => 'Pequeno Grupo Jovem',
            'text' => 'Um espaço de comunhão, amizade e fé feito sob medida para você. O Pequeno Grupo Jovem é o lugar ideal para jovens de 15 a 25 anos compartilharem experiências, fortalecerem os laços e aprofundarem o conhecimento espiritual de forma leve e relevante. Nossos encontros acontecem quinzenalmente às quintas-feiras, às 19h30, em formato online, contando também com um encontro presencial especial por mês para estarmos juntos. Venha fazer parte desta jornada e caminhar conosco; saiba mais e integre-se ao grupo através do link: https://chat.whatsapp.com/JWDD88eG3rOBXUG7iqvfv1?s=sw&p=a&ilr=0',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Liberdade Religiosa capa divulgação.jpeg',
            'alt' => 'Liberdade Religiosa e o Tempo do Fim',
            'title' => 'Liberdade Religiosa e o Tempo do Fim',
            'text' => 'Convidamos você para participar do Pequeno Grupo de Oração: Liberdade Religiosa no Tempo do Fim, um espaço semanal dedicado à comunhão e ao estudo da Palavra de Deus à luz das profecias bíblicas e dos acontecimentos contemporâneos. Nossos encontros ocorrem quinzenalmente às terças-feiras, às 20h, sempre em formato online. Participe, divulgue e ore por este projeto! “Orai sem cessar.” — 1 Tessalonicenses 5:17 Participe da reunião: https://teams.live.com/meet/9355849010881?p=1yeodiUPQHVWDUdvu3',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Mutirão de Natal 2026.jpg',
            'alt' => 'Mutirão de Natal 2026',
            'title' => 'Mutirão de Natal',
            'text' => 'Participe do Mutirão de Natal 2026! Período: 31/10 a 19/12 de 2026. Tema: “Amarás o teu próximo como a ti mesmo.” Mateus 22:39. Objetivos: ajudar nas despesas das instituições CEPAI, Instituto Crescer, Creche Semeando Esperança, ASA da Igreja Adventista do Sétimo Dia Central de Brasília e outras; levar o amor de Cristo por meio de ações solidárias. Meta: arrecadar R$ 450.000,00. Como participar: faça um PIX programado (12 parcelas) para a conta da Igreja no valor sugerido de R$ 190,00 por mês (pode ser mais ou menos). É possível doar via cartão de crédito em até 12 vezes sem juros. As doações serão distribuídas entre as instituições. Outras formas de ajudar: doe roupas, calçados, brinquedos, móveis e utensílios em bom estado. Esses itens serão vendidos em bazar solidário, com valores simbólicos, para ajudar as famílias carentes e arrecadar fundos para cestas básicas. Dados para doação — PIX: 61 99612-5450 (PIX exclusivo para o Mutirão de Natal). Enviar comprovante para o WhatsApp: (61) 99612-5450 Igreja Adventista Central de Brasília - Administração. Cartão de crédito: disponível no hall da Igreja, aos sábados, pela manhã. Contatos: Márcio Amorim (61) 98116-9297; Cezar Degraf (61) 99983-9658; Karin Gorski (ASA) (61) 98158-4700.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/ADIADO SPJ.jpg',
            'alt' => 'Só Para Jovens — adiado',
            'title' => 'Só Para Jovens',
            'text' => 'ADIADO.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Super Sexta.jpeg',
            'alt' => 'Super Sexta — 3ª edição',
            'title' => 'Sexta Jovem',
            'text' => 'A SUPER SEXTA ESTÁ DE VOLTA! Vem aí a 3ª edição! Uma noite especial de louvor, adoração e reflexão, com Daniel Lüdtke e Pastor Matheus Tavares. Convide seus amigos e venha viver essa experiência com a gente! Próxima sexta, dia 27 de novembro às 19h30 aqui na Igreja Adventista Central de Brasília. SUPER SEXTA, você não vai querer ficar de fora!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/JA musical capa.jpg',
            'alt' => 'Culto Jovem Musical — 28/11',
            'title' => 'Musical Jovem',
            'text' => 'Sábado, 28/11/26, às 17h, teremos um Culto Jovem Musical Especial! Será uma tarde inesquecível com a participação especial dos cantores Denis Monteiro e Daniel Lüdtke, trazendo louvores e mensagens que vão encher os corações das nossas crianças e jovens de alegria e esperança. TRAGA 1KG DE ALIMENTO NÃO PERECÍVEL, ROUPAS, SAPATOS ENTRE OUTRAS DOAÇÕES E CONTRIBUA COM O MUTIRÃO DE NATAL 2026 — Sua doação ajudará a transformar o Natal e o Ano Novo de muitas famílias. Colabore! Esperamos por vocês!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/28-11-ASA Aberta.jpg',
            'alt' => 'ASA Aberta — 28/11',
            'title' => 'ASA Aberta',
            'text' => 'No sábado, 28/11/26, após o pôr do sol, a ASA estará aberta para receber você com pizzas e lanches deliciosos a preços acessíveis, em um ambiente acolhedor e descontraído, perfeito para reencontrar amigos e fazer novas conexões. Aproveite!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Capa com taças.jpg',
            'alt' => '2º Final de Semana da Família',
            'title' => 'Final de Semana da Família',
            'text' => 'Participe do 2º Final de Semana da Família dia 28/11, às 9h, com o sermão especial do Pastor Alacy Barbosa, "A Importância dos Jovens no Relacionamento Familiar"; fortaleça os laços do seu lar e seja uma bênção convidando uma família amiga, que será presenteada com um livro de meditações.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Capa com taças.jpg',
            'alt' => 'Palestra para Casais — Saúde Emocional do Casal',
            'title' => 'Palestra para Casais',
            'text' => 'Invista na harmonia do seu casamento participando da Palestra para Casais – Saúde Emocional do Casal com RENOVAÇÃO DOS VOTOS MATRIMONIAIS, dia 28/11, às 17h, e aproveite a oportunidade para convidar uma família não adventista para receber um presente especial de fé e esperança.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Capa 29-11.jpg',
            'alt' => 'Culto Renovando os Votos da Família — 29/11',
            'title' => 'Culto de Renovação de Votos',
            'text' => 'Celebre o amor e o compromisso eterno com seu cônjuge no Culto: Renovando os Votos da Família perante Deus, dia 29/11, às 19h, na Igreja Central de Brasília; traga uma família convidada para vivenciar essa noite emocionante e ser presenteada com uma meditação especial.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Coral Juvenil.jpg',
            'alt' => 'Clip Coral Juvenil',
            'title' => 'Clipe Coral Juvenil',
            'text' => 'No dia 4 de dezembro, o Coral Juvenil de Brasília realizará o lançamento oficial de seu primeiro videoclipe. Convidamos a todos a reservarem esta data na agenda para prestigiar esse momento especial. Em breve, divulgaremos mais informações sobre a estreia.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/30 anos CJB.jpeg',
            'alt' => 'Coral Jovem de Brasília — 30 anos',
            'title' => 'CJB 30 Anos',
            'text' => 'O Coral Jovem de Brasília tem a honra de convidar você e sua família para o musical inesquecível: NOSSA HERANÇA. Foram 30 ANOS DE VOZES, HISTÓRIAS E FÉ! Cada nota cantada deixou uma marca. Cada geração guardou a promessa. Uma retrospectiva musical dos nossos 30 anos. Venha reviver momentos marcantes, reencontrar vozes que fizeram história e celebrar o legado que nos trouxe até aqui. No próximo sábado, dia 05/12, às 19 horas. Venha!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Messiah.jpg',
            'alt' => 'Concerto Messiah de Händel',
            'title' => 'Messiah',
            'text' => 'No dia 06/12/26, viveremos um momento muito especial e você é o nosso convidado de honra! Venha se emocionar com uma seleção de trechos da obra-prima de G. F. Händel, interpretada pelo Coral Adventista de Brasília, Orquestra Adventista de Brasília e Convidados. Teremos uma programação intensa com: Oficina de Biscoitos Natalinos às 17h (somente para os inscritos previamente) — inscrições: https://forms.gle/p2DpvMwahiwSDpT87; Presépio Vivo durante a programação; Concerto Messiah de Händel às 19h. Presépio Vivo — um espaço preparado com todo carinho, perfeito para registrar lindas fotos em família, guardar boas memórias e garantir aquele clique super instagramável! Retire seu ingresso gratuito: https://www.sympla.com.br/evento/concerto-de-natal-messiah-de-hndel-excertos/3667683',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Cantata de Natal Igreja.jpeg',
            'alt' => 'Cantata de Natal — O Nome que Mudou a História',
            'title' => 'Cantata de Natal',
            'text' => 'Uma história de amor que transformou o mundo e mudou para sempre a história da humanidade! No dia 12 de dezembro, às 18h30, convidamos você e sua família para uma noite muito especial! Com a participação de diversos músicos da nossa igreja, apresentaremos a Cantata de Natal “O Nome que Mudou a História”, uma linda celebração que nos fará recordar o verdadeiro significado do Natal. Venha viver conosco essa história de amor, esperança e salvação. Esperamos por você!',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/O Semeador.jpg',
            'alt' => 'Bíblias para Semeadores',
            'title' => 'Bíblias',
            'text' => 'Queridos professores da Escola Sabatina e amigos semeadores da Palavra de Deus: aqueles que precisarem de Bíblias para seus trabalhos podem procurar o líder dos Semeadores irmão Josias Gonsioroski para obter o material.',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Canal APLAC.jpeg',
            'alt' => 'Canal Adventistas Central Brasília no WhatsApp',
            'title' => 'Canal',
            'text' => 'Perdeu algum detalhe dos nossos anúncios? Não se preocupe. O Central Informa está disponível no nosso canal oficial no WhatsApp para manter você atualizado. Siga o canal: Adventistas Central Brasília! Acesse o link https://whatsapp.com/channel/0029VaY6Z5UJJhzdkYF51D1T e faça parte desta comunidade.',
        ],

        // Sem descrição no script
        [
            'type' => 'image',
            'src' => $boletimBase . '/Bordado.jpg',
            'alt' => 'Bordado',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Oficina do Bem.jpg',
            'alt' => 'Oficina do Bem',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/Capas  Série Permanecer em Jesus_20261030_205426_0000.jpg',
            'alt' => 'Série Permanecer em Jesus',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/BISCOITOS NATALINOS.jpg',
            'alt' => 'Biscoitos natalinos',
        ],
        [
            'type' => 'image',
            'src' => $boletimBase . '/ZAP.jpg',
            'alt' => 'WhatsApp',
        ],
    ];

    foreach ($boletins as &$boletim) {
        if (!empty($boletim['text'])) {
            $boletim['text'] = $linkify($boletim['text']);
        }
    }
    unset($boletim);

    $boletimColumns = [[], []];
    foreach ($boletins as $index => $boletim) {
        $boletimColumns[$index % 2][] = $boletim;
    }
@endphp

@section('content')
<section class="boletim-page">
    <div class="boletim-page__header">
        <span class="boletim-page__eyebrow">Central Informa</span>
        <h1 class="acb-title-serif">Boletim Digital</h1>
        <p>Acompanhe as programações e eventos da IASD Central de Brasília.</p>
    </div>

    <div class="boletim-feed" aria-label="Conteúdos do boletim digital">
        @foreach ($boletimColumns as $columnIndex => $column)
            <div class="boletim-feed__column">
                @foreach ($column as $rowIndex => $boletim)
                    @php($hasCaption = !empty($boletim['title']) || !empty($boletim['text']))
                    <article class="boletim-feed__item{{ $hasCaption ? '' : ' boletim-feed__item--media-only' }}" style="--boletim-order: {{ $rowIndex * 2 + $columnIndex }}">
                        <div class="boletim-feed__media-wrap">
                            @if ($boletim['type'] === 'video')
                                <video class="boletim-feed__media" controls muted playsinline preload="metadata" aria-label="{{ $boletim['alt'] }}">
                                    <source src="{{ asset($boletim['src']) }}" type="video/mp4">
                                    Seu navegador não suporta a reprodução deste vídeo.
                                </video>
                            @else
                                <button type="button" class="boletim-feed__image-button boletim-lightbox-trigger" data-full="{{ asset($boletim['src']) }}" aria-label="Ampliar {{ $boletim['alt'] }}">
                                    <img class="boletim-feed__media" src="{{ asset($boletim['src']) }}" alt="{{ $boletim['alt'] }}" loading="lazy" decoding="async">
                                </button>
                            @endif
                        </div>

                        @if (!empty($boletim['title']) || !empty($boletim['text']))
                            <div class="boletim-feed__caption">
                                @if (!empty($boletim['title']))
                                    <h2>{{ $boletim['title'] }}</h2>
                                @endif
                                @if (!empty($boletim['text']))
                                    <div class="boletim-feed__text-wrap">
                                        <div class="boletim-feed__text">
                                            <p>{!! $boletim['text'] !!}</p>
                                        </div>
                                        <button type="button" class="boletim-feed__toggle" hidden aria-expanded="false">
                                            <span class="boletim-feed__toggle-label">Mostrar mais</span>
                                            <span class="boletim-feed__toggle-icon" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="boletim-lightbox" id="boletim-lightbox" aria-hidden="true">
        <button type="button" class="boletim-lightbox__close" aria-label="Fechar">&times;</button>
        <img class="boletim-lightbox__content" id="boletim-lightbox-img" src="" alt="" loading="lazy" decoding="async">
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/boletim-digital.js') }}" defer></script>
@endpush
