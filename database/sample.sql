-- =====================================================================
--  TË DHËNA SHEMBULL (5 kategori, 25 artikuj)
--  install.php i shton vetëm nëse zgjedh "Shto të dhëna shembull".
--  Fshiji nga paneli i adminit kur të vendosësh menunë tënde.
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO categories (id, name, sort_order) VALUES
(1, 'Për të filluar',  1),
(2, 'Pjata kryesore',  2),
(3, 'Pica & Pasta',    3),
(4, 'Ëmbëlsira',       4),
(5, 'Pijet',           5);

INSERT INTO menu_items (category_id, name, description, price, is_available) VALUES
-- Për të filluar
(1, 'Sallatë Greke',   'Domate, kastravec, qepë, ullinj, djathë feta dhe vaj ulliri.', 4.50, 1),
(1, 'Supë pule',       'Supë e nxehtë shtëpie me pulë, karrota dhe fide.', 3.00, 1),
(1, 'Byrek me spinaq', 'Byrek i pjekur në furrë me spinaq dhe djathë të bardhë.', 2.50, 1),
(1, 'Pjatë djathërash','Përzgjedhje djathërash të vendit me ullinj dhe arra.', 6.50, 1),

-- Pjata kryesore
(2, 'Tavë Kosi',            'Mish qengji me oriz, i pjekur në furrë nën një shtresë kosi e vezësh. Gjellë tradicionale shqiptare.', 9.50, 1),
(2, 'Qebapa',               'Dhjetë copë qebapa në skarë, të shërbyera me qepë, kos dhe bukë të ngrohtë.', 6.00, 1),
(2, 'Fileto pule në skarë', 'Fileto pule e marinuar, e pjekur në skarë, me perime të avulluara dhe patate të skuqura.', 8.00, 1),
(2, 'Biftek viçi',          'Biftek viçi 250 g në skarë, me salcë piperi dhe patate të pjekura.', 16.00, 1),
(2, 'Flija (me porosi)',    'Gjellë tradicionale me shtresa të holla brumi, e pjekur ngadalë. Porositet një orë më parë.', 12.00, 1),

-- Pica & Pasta
(3, 'Pica Margherita',   'Salcë domate, mozzarella dhe borzilok i freskët.', 6.00, 1),
(3, 'Pica Capricciosa',  'Mozzarella, proshutë, kërpudha, ullinj dhe angjinare.', 7.50, 1),
(3, 'Spageti Carbonara', 'Spageti me pancetta, vezë dhe parmixhano.', 7.00, 1),
(3, 'Penne Arrabbiata',  'Penne me salcë domate pikante, hudhër dhe majdanoz.', 6.50, 1),
(3, 'Lazanja',           'Lazanja e pjekur në furrë me mish të grirë dhe salcë bechamel.', 7.50, 0),

-- Ëmbëlsira
(4, 'Tiramisu',   'Ëmbëlsirë italiane me kafe, mascarpone dhe kakao.', 3.50, 1),
(4, 'Baklava',    'Shtresa të holla brumi me arra, të njomura në shurup.', 2.50, 1),
(4, 'Trilece',    'Biskotë e njomur në tre lloje qumështi, me karamel sipër.', 3.00, 1),
(4, 'Pallaçinka', 'Petulla të holla me çokollatë, banane dhe krem.', 3.50, 1),

-- Pijet
(5, 'Espresso',        'Kafe e fortë italiane.', 1.00, 1),
(5, 'Makiato',         'Espresso me pak qumësht të shkumëzuar.', 1.20, 1),
(5, 'Çaj mali',        'Çaj nga bimë mali, me mjaltë.', 1.50, 1),
(5, 'Limonadë shtëpie','Limon i freskët, nenexhik dhe akull.', 2.50, 1),
(5, 'Lëng portokalli', 'I shtrydhur në çast.', 2.50, 1),
(5, 'Ujë mineral',     'Shishe 0.5 L.', 1.00, 1),
(5, 'Birrë',           'Birrë e ftohtë, 0.5 L.', 2.00, 1);
