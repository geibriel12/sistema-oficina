<?php
include 'conexao.php';

// Garante que todas as colunas existam no banco online antes de importar
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS custo_emplacamento DECIMAL(10,2) DEFAULT 0");
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS custo_capacete DECIMAL(10,2) DEFAULT 0");
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS cor_linha VARCHAR(30) DEFAULT 'branco'");
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS mes_referencia VARCHAR(7)");
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS comprovante LONGTEXT");

$vendas = [
    // AGOSTO 2026
    ['2026-08-08', 'Breno', 'Presencial', '99HSHF175TS024130', 'SHI 175 EFI', 'AGDA MARIANE MELO DE MOURA', '', 19990, 19990, 'Santander', 'Financiamento + Entrada', '', 'EMPLACAMENTO (NÃO PAGO) PRIMEIRA PARCELA (NÃO PAGO)', 19990, '2026-08'],
    ['2026-08-19', 'Daniel', 'Presencial', '99HST1250TS000474', 'SBM 250T', 'MAIRA CRISTINA DE ANDRADE', '', 27000, 27000, 'Santander', 'Financiamento + Entrada', '', 'EMPLACAMENTO (NÃO PAGO)', 27000, '2026-08'],
    ['2026-08-21', 'Daniel', 'Presencial', '99HNS1175VS000567', 'NEW SHI 175', 'ANTONIO CARLOS SOARES', '', 18000, 15500, 'Santander', 'Financiamento + Entrada', '', 'Cartão: 2496.53', 18000, '2026-08'],
    ['2026-08-22', 'Lilian', 'Presencial', '99HNS1175VS000572', 'NEW SHI 175', 'CARLOS EDUARDO PEREIRA', '', 18444, 12944, 'Santander', 'Financiamento + Entrada', '', 'EMPLACAMENTO (NÃO PAGO)', 18444, '2026-08'],
    ['2026-08-24', 'Lilian', 'Presencial', '', 'NEW SHI 175', 'GABRIEL ANTONIO RAMOS', '', 18990, 18878.34, 'À Vista / Sem Banco', 'Pix', '', 'EMPLACAMENTO (NÃO PAGO) | FORAM PAGOS EM 2 PIXs', 18990, '2026-08'],

    // SETEMBRO 2026
    ['2026-09-01', 'Daniel', 'Presencial', '99HNJ1125VS001928', 'NEW JET 125', 'IRINEIA APARECIDA DA SILVA (FULL)', 'Campos Altos', 13064, 7046, 'Fontecred', 'Financiamento + Entrada', '', 'ENTREGA | FALTA 1K', 13064, '2026-09'],
    ['2026-09-02', 'Lilian', 'Presencial', '99HST1250TS000645', 'SBM 250T', 'JULIO CESAR CRISOSTOMO DA SILVA (FULL)', 'Divinopolis', 24190, 24190, 'Santander', 'Financiamento + Entrada', '', '', 24190, '2026-09'],
    ['2026-09-10', 'Lilian', 'Presencial', '99HR1C125TS005572', 'RIO 125', 'UANDERSON RONEY DE CASTRO (FULL)', 'Abaeté', 13990, 13990, 'C6', 'Financiamento + Entrada', '', '', 13990, '2026-09'],
    ['2026-09-14', 'Daniel', 'Presencial', '99HSTF200VS000117', 'STORM 200', 'ALAN RICHARD GONTIJO (FULL)', 'Divinopolis', 23990, 23990, 'Santander', 'Financiamento + Entrada', '', '', 23990, '2026-09'],
    ['2026-09-15', 'Geibriel', 'Presencial', '99HPHS050TS005118', 'PHOENIX 50', 'JANAIDE GOMES FERREIRA (FULL)', 'CARMO DO CAJURU', 10000, 10000, 'Pan', 'Financiamento + Entrada', '', 'ENTREGA', 10000, '2026-09'],
    ['2026-09-15', 'Lilian', 'Presencial', '99HSHF250VS000187', 'SHI 250', 'EDNA OLIVEIRA DA SILVA (FULL)', 'Belo Horizonte', 23490, 16793, 'Santander', 'Financiamento + Entrada', '', 'ENTREGA | Pix: 6697', 16793, '2026-09'],
    ['2026-09-16', 'Geibriel', 'Presencial', '99HNS1175VS001942', 'SHI 175', 'LEONILDO KENEDY MAXIMO (FULL)', 'DIVINOPOLIS', 19000, 13000, 'Pan', 'Financiamento + Entrada', 'MOTO 6K - FAZER 2011', 'MOTO RECEBIDA COMO ENTRADA (LOJA) R$ 6.000 FAZER 2011', 13000, '2026-09'],
    ['2026-09-19', 'Geibriel', 'Presencial', '99HR1C125TS006244', 'RIO 125', 'MÁRCIO ALLVES DE SOUSA (FULL)', 'SANTA HELENA DE MINAS', 14500, 14500, 'Pan', 'Financiamento + Entrada', '', 'PAGO LOGIN MOC', 14500, '2026-09'],
    ['2026-09-21', 'Daniel', 'Presencial', '99HNJ1125VS001263', 'NEW JET 125', 'FERNANDA APARECIDA RIBEIRO LEAL (FULL)', 'Formiga', 13884, 0, 'À Vista / Sem Banco', 'Carta de Crédito', '', 'ENTREGA | Carta: 13884', 14500, '2026-09'],
    ['2026-09-21', 'Geibriel', 'Presencial', '99HNS1175VS002573', 'SHI ESTRELA', 'MARIA JOSÉ AUXILIADORA REZENDE (FULL)', 'IGUATAMA', 20000, 18000, 'Pan', 'Financiamento + Entrada', '', 'ENTREGA | PAGA NO LOGIN DE PATOS DE MINAS 2 PIX DE R$ 1.000', 18990, '2026-09'],
    ['2026-09-22', 'Lilian', 'Presencial', '99HNJ1125VS001931', 'NEW JET 125', 'CARLA DA SILVA SOUSA (FULL)', 'Divinopolis', 13994, 8394, 'Altis', 'Financiamento + Entrada', '', 'R$5.600 SERÁ PAGO NO DIA 12/10', 13994, '2026-09'],
    ['2026-09-23', 'Daniel', 'Presencial', '99HSTF200TS004557', 'STORM 200', 'SHIRLEY FARIA DE CASTRO (FULL)', 'Divinopolis', 23990, 23900, 'Pan', 'Financiamento + Entrada', '', '', 23990, '2026-09'],
    ['2026-09-23', 'Daniel', 'Presencial', '99HNS1175VS002571', 'NEW SHI 175', 'NILDA VALADARES GOMES (VL)', 'Divinopolis', 18000, 16800, 'Pan', 'Financiamento + Entrada', '', 'VALOR CORRIGIDO E OS 200 ESTÃO EM DINHEIRO', 17800, '2026-09'],
    ['2026-09-24', 'Geibriel', 'Presencial', '99HSHF175VS002317', 'SHI 175 EFI', 'FÁBIO JÚNIOR MENDES (FULL)', 'REDUTO', 19500, 18500, 'Pan', 'Financiamento + Entrada', '', 'PAGA NO LOGIN DE PATOS DE MINAS', 20000, '2026-09'],
    ['2026-09-25', 'Geibriel', 'Presencial', '99HNJ1050VS001689', 'JET 50', 'DENER MARCOS ALVES (FULL)', 'POCO DE CALDAS', 12500, 12500, 'Pan', 'Financiamento + Entrada', '', 'ENTREGA | PAGA NO LOGIN DE PATOS DE MINAS', 12500, '2026-09'],
    ['2026-09-26', 'Geibriel', 'Presencial', '99HSHF175VS002449', 'SHI 175 EFI', 'MATHEUS RIBEIRO SILVA (FULL)', 'PERDOES', 19032, 12187.5, 'Altis', 'Financiamento + Entrada', '', 'Dinheiro: 1900 | Cartão: 4945', 19187.5, '2026-09'],
    ['2026-09-27', 'Geibriel', 'Presencial', '99HSHF175VS003895', 'SHI 175 EFI', 'KENIO DANIEL LEMOS ALVES (FULL)', 'RIBEIRÃO DAS NEVES', 19000, 19000, 'Pan', 'Financiamento + Entrada', '', 'ENTREGA | PAGA NO LOGIN DE PATOS DE MINAS - LOCALIZADO DIA 28', 19000, '2026-09'],
    ['2026-09-27', 'Geibriel', 'Presencial', '99HR1F125VS000396', 'RIO 125 EFI', 'FERNADA REIS CARDOSO DOS SANTOS', 'PARAOPEBA', 13579, 8579, 'Altis', 'Financiamento + Entrada', '', 'MOTO AINDA NAO ENTREGUE, CLIENTE MANDOU SINAL DE 500, COMBINADO PAGAR RESTANTE NA ENTREGA', 13579, '2026-09'],
    ['2026-09-28', 'Geibriel', 'Presencial', '99HCS2170TS000796', 'SHI 170', 'GENILSON RODRIGUES FRANCO', 'SANTO ANTONIO DO JACINTO', 15939.2, 13939.2, 'Pan', 'Financiamento + Entrada', '', 'PIX SERÁ FEITO NO ATO DA ENTREGA, LOGIN PATOS - DIA 28/09', 15939.2, '2026-09'],
    ['2026-09-28', 'Geibriel', 'Presencial', '99HSHF175VS002444', 'SHI 175 EFI', 'ROMILSON PACHECO SOARES (FULL)', 'ITUMBIARA', 19000, 19000, 'Pan', 'Financiamento + Entrada', '', 'ENTREGA | LOGIN PATOS - NÃO LOCALIZADO', 19000, '2026-09'],
    ['2026-09-29', 'Geibriel', 'Presencial', '99HSHF250VS001158', 'SHI 250', 'RICARDO HENRIQUE CORDEIRO', 'DIVINOPOLIS', 23900, 15398, 'Altis', 'Financiamento + Entrada', 'MOTO 7.5K', 'FALTA 1K E A MOTO 7500', 23900, '2026-09'],
    ['2026-09-29', 'Lilian', 'Presencial', '99HSTF200VS000844', 'STORM 200', 'MARCOS HENRIQUE DA SILVA', 'Divinopolis', 23350, 0, 'À Vista / Sem Banco', 'Pix', '', 'OUTRA METADE PAGA NA RETIRADA', 22800, '2026-09'],
    ['2026-09-29', 'Daniel', 'Presencial', '99HR1C125VS000415', 'RIO 125 EFI', 'MARIA LUISA GARCIA MORAIS (FULL)', 'Campos Altos', 14297.8, 6297.8, 'Fontecred', 'Financiamento + Entrada', '', 'Pix: 8000', 14297.8, '2026-09'],
    ['2026-09-30', 'Lilian', 'Presencial', '99HSHF175TS024619', 'SHI 175 EFI', 'LOURIVAL MESSIAS DE SOUSA (FULL)', 'Divinopolis', 19990, 11994, 'Altis', 'Financiamento + Entrada', '', 'Pix: 7996', 19990, '2026-09'],
    ['2026-09-30', 'Lilian', 'Presencial', '99HSTF200TS004675', 'STORM 200', 'LUCIENE APARECIDA DE MENDONCA (FULL)', 'Divinopolis', 22800, 0, 'À Vista / Sem Banco', 'Pix', '', 'Pix Já foi enviado', 22800, '2026-09'],
    ['2026-09-30', 'Geibriel', 'Presencial', '99HSTF200VS000889', 'STORM 200', 'REGINA CELIA DE OLIVEIRA (FULL)', 'DIVINOPOLIS', 22799.9, 22977.9, 'Pan', 'Financiamento + Entrada', '', 'LOGIN PATOS - LOCALIZADO LOGIN PAN', 22799.9, '2026-09'],

    // OUTUBRO 2026
    ['2026-10-01', 'Lilian', 'Presencial', '99HSHF250VS001222', 'SHI 250', 'RODRIGO VICTOR DE MOURA', 'BELO HORIZONTE', 23330, 13998, 'Altis', 'Financiamento + Entrada', '', 'Pix: 9996', 23330, '2026-10'],
    ['2026-10-01', 'Geibriel', 'Presencial', '99HR1F125VS000402', 'RIO 125', 'LORENA PAULA DE OLIVEIRA', 'NOVA SERRANA', 13900, 13900, 'Motrix', 'Financiamento + Entrada', '', '', 13900, '2026-10'],
    ['2026-10-02', 'Geibriel', 'Presencial', '99HNS1175VS002628', 'SHI 175 CARBURADA', 'SAULO ALMEIDA OLIVEIRA', 'SÃO SEBASTIÃO DO PARAÍSO', 18000, 10574, 'Altis', 'Financiamento + Entrada', '', 'Pix: 7500', 18000, '2026-10'],
    ['2026-10-03', 'Geibriel', 'Presencial', '99HNJ1125VS000939', 'NEW JET 125', 'EMANUELLE GOMES DE OLIVEIRA', 'ITABUNA', 14000, 14000, 'Pan', 'Financiamento + Entrada', '', 'PAN (PATOS)', 14000, '2026-10'],
    ['2026-10-04', 'Geibriel', 'Presencial', '99HPHS050VS001704', 'PHOENIX', 'DAIANE ALVES', 'JEQUIÉ', 10000, 10000, 'Pan', 'Financiamento + Entrada', '', 'PAGOU 500 REAIS NO ATO DA ENTREGA', 10000, '2026-10'],
    ['2026-10-06', 'Daniel', 'Presencial', '99HDVF250VS000185', 'DENVER 250', 'GABRIEL DE CASTRO RIBEIRO', 'DIVINOPOLIS', 28990, 25990, 'Bradesco', 'Financiamento + Entrada', '', 'Pix: 3000', 28990, '2026-10'],
    ['2026-10-07', 'Daniel', 'Presencial', '99HSTF200VS000961', 'STORM 200', 'JOSE CELIO NUNES', 'DIVINOPOLIS', 23990, 23490, 'Santander', 'Financiamento + Entrada', '', '', 23990, '2026-10'],
    ['2026-10-13', 'Geibriel', 'Presencial', '99HNJ1125VS008964', 'NEW JET 125', 'MARCELO FERREIRA PACHECO JUNIOR', 'DIVINOPOLIS', 14000, 11000, 'Pan', 'Financiamento + Entrada', '', '3K SERÃO PAGOS NA ENTREGA', 14000, '2026-10'],
    ['2026-10-14', 'Lilian', 'Presencial', '99HCS2170TS000794', 'SHI 170', 'EDMAR RODRIGUES DE OLIVEIRA', 'DIVINOPOLIS', 15000, 9000, 'Altis', 'Financiamento + Entrada', '', 'FINALIZANDO PAGAMENTO DO ALTIS | Cartão: 6000', 15000, '2026-10'],
    ['2026-10-17', 'Geibriel', 'Presencial', '99HNJ1125VS001080', 'NEW JET 125', 'ANGELICA DE LIRIO ALVES', 'DIVINOPOLIS', 13900, 13900, 'Pan', 'Financiamento + Entrada', '', 'PAN (PATOS)', 13900, '2026-10'],
    ['2026-10-17', 'Lilian', 'Presencial', '99HSHF175VS002315', 'SHI 175 EFI', 'GUT LOC LOCADORA DE VEICULOS E MOTOS', '', 18500, 0, 'À Vista / Sem Banco', 'Pix', '', 'Pix: 18500', 18500, '2026-10'],
    ['2026-10-19', 'Geibriel', 'Presencial', '99HSHF250VS000969', 'SHI 250', 'OVISMAR ROSA DA SILVA', 'DIVINOPOLIS', 23000, 23000, 'Santander', 'Financiamento + Entrada', '', '', 23000, '2026-10'],
    ['2026-10-22', 'Geibriel', 'Presencial', '99HNS1175VS002630', 'SHI 175 CARBURADA', 'MARIA DAS GRAÇAS CARDOSO SANTOS', 'PARA DE MINAS', 18500, 18500, 'Pan', 'Financiamento + Entrada', '', 'precisa retornar para o gg 150 reais de combustivel', 18500, '2026-10'],
    ['2026-10-23', 'Breno', 'Presencial', '99HDVF250VS000373', 'DENVER 250', 'WEBERSON APARECIDO ESTEVAO SILVA', '', 28990, 17134, 'Altis', 'Financiamento + Entrada', '', 'Dinheiro: 431 | Pix: 11253.6', 28990, '2026-10'],
    ['2026-10-23', 'Geibriel', 'Presencial', '99HNS1175VS002089', 'SHI 175 CARBURADA', 'PAULO ROBERTO VERISSIMO', 'SETE LAGOAS', 18500, 17000, 'Motrix', 'Financiamento + Entrada', '', 'FARÁ O PIX NO ATO DA ENTREGA (1500)', 18500, '2026-10'],
    ['2026-10-25', 'Lilian', 'Presencial', '99HST1250TS000471', 'SBM 250 T', 'RYAN RAMOS MESQUITA SANTOS', '', 27000, 16000, 'Altis', 'Financiamento + Entrada', 'R$ 11.000 TITAN', '', 27000, '2026-10'],
    ['2026-10-26', 'Lilian', 'Presencial', '99HSTF200VS000946', 'STORM 200', 'MARCELO LUCAS DOS SANTOS SIMAO', '', 23990, 23990, 'Santander', 'Financiamento + Entrada', '', 'EMPLACADA', 23990, '2026-10'],
    ['2026-10-26', 'Geibriel', 'Presencial', '99HNS1175VS002098', 'SHI 175 CARBURADA', 'BRUNO AUGUSTO DA SILVA', 'DIVINOPOLIS', 18500, 18500, 'Pan', 'Financiamento + Entrada', '', 'PAN (PATOS)', 18500, '2026-10'],
    ['2026-10-27', 'Geibriel', 'Presencial', '99HSHF175VS003560', 'SHI 175 EFI', 'WESLEY CESAR SILVA ADAO', 'PIMENTA', 19000, 19000, 'Pan', 'Financiamento + Entrada', '', 'MOTO PRECISOU DAR GARANTIA, PRECISA PASSAR PARA O GG 110,00', 19000, '2026-10'],
    ['2026-10-30', 'Geibriel', 'Presencial', '99HSHF250VS000445', 'SHI 250', 'MARIA DE FATIMA RIBEIRO DE OLIVEIRA', 'CURVELO', 23000, 18800, 'Santander', 'Financiamento + Entrada', '', 'PROPOSTA SERÁ FINALIZADA ATÉ O FINAL DO DIA | Pix: 4200', 23000, '2026-10'],
    ['2026-10-30', 'Lilian', 'Presencial', '99HJF1170VS002011', 'JEF 170', 'CHRISTIANO XAVIER DE SOUZA', '', 17000, 10200, 'Altis', 'Financiamento + Entrada', '', 'O VALOR DE ENTRADA FOI MAIS BAIXO PORQUE AINDA NÃO FOI FINANCIADO | Pix: 950', 17000, '2026-10'],
    ['2026-10-30', 'Geibriel', 'Presencial', '99HR1F125VS000399', 'RIO 125', 'SARA GLENY ALVES', 'DIVINOPOLIS', 13500, 13500, 'Pan', 'Financiamento + Entrada', '', '', 13500, '2026-10'],

    // NOVEMBRO 2026
    ['2026-11-05', 'GG', 'Presencial', '99HSTF200VS001005', 'STORM', 'SERGIO GLEIDSON', 'DIVINOPOLIS', 23000, 23000, 'Santander', 'Financiamento + Entrada', '', 'CAPACETE BRINDE | MOTO DO ESTOQUE DE PATOS', 23000, '2026-11'],
    ['2026-11-05', 'GG', 'Presencial', '99HPHS050VS001548', 'PHOENIX', 'LUCIANO LUIZ', 'ARCOS', 10600, 10600, 'Pan', 'Financiamento + Entrada', '', 'CAPACETE BRINDE | PAN PT', 10600, '2026-11'],
    ['2026-11-06', 'LILIAN', 'Presencial', '99HPHS050VS001839', 'PHOENIX', 'EDINEIA', 'DIVINOPOLIS', 10990, 9990, 'Motrix', 'Financiamento + Entrada', '', 'MOTO DO ESTOQUE DE PATOS | Pix: 1000', 10990, '2026-11'],
    ['2026-11-07', 'LILIAN', 'Presencial', '99HNJ1125VS010500', 'NEW JET', 'EUSTANIA MONIQUE', 'Claudio', 14990, 14990, 'Pan', 'Financiamento + Entrada', '', 'EMPLACAMENTO | PAN PT', 14420, '2026-11'],
    ['2026-11-09', 'GG', 'Presencial', '99HNJ1125VS010506', 'NEW JET', 'LEA LIBNA MONTEIRO', 'VESPASIANO', 15000, 15000, 'Pan', 'Financiamento + Entrada', '', 'CAPACETE E TANQUE CHEIO | PAN PT', 14851, '2026-11'],
    ['2026-11-09', 'GG', 'Presencial', '99HR1F125VS000412', 'RIO 125', 'KELLY CHRISTINE', 'OURO BRANCO', 13000, 13000, 'Motrix', 'Financiamento + Entrada', '', '', 13000, '2026-11'],
    ['2026-11-11', 'GG', 'Presencial', 'MOTO ELETRICA', 'PASSION', 'CLEYTON HELENO', 'DIVINOPOLIS', 7990, 7990, 'Cheque', 'Financiamento + Entrada', '', '', 7990, '2026-11'],
    ['2026-11-12', 'LILIAN', 'Presencial', '99HSHF175VS002444', 'SHI 175 CARBURADA', 'JOSE GERALDO DA SILVA', 'DIVINOPOLIS', 19990, 19990, 'Pan', 'Financiamento + Entrada', '', 'EMPLACAMENTO | PRECISA PASSAR VALOR PARA O DESPACHANTE', 14420, '2026-11'],
    ['2026-11-16', 'GG', 'Presencial', '99HSHF250VS001567', 'SHI 250', 'TIAGO RODRIGUES SANTIAGO', 'BELO HORIZONTE', 24000, 24000, 'Santander', 'Financiamento + Entrada', '', 'ENTREGA, CAPACETE', 24000, '2026-11'],
    ['2026-11-16', 'LILIAN', 'Presencial', '99HJTS125V5001010', 'JET 125', 'JULIANA DOS SANTOS', 'DIVINOPOLIS', 12800, 0, 'À Vista / Sem Banco', 'Pix', '', '', 12800, '2026-11'],
    ['2026-11-16', 'GG', 'Presencial', '99HULF150TS000553', 'URBAN LITE', 'BIG JHON', 'DIVINOPOLIS', 16000, 0, 'À Vista / Sem Banco', 'Cartão', '', 'TEMOS 1 MES DISPONIVEL DE ALUGUEL', 16000, '2026-11'],
    ['2026-11-17', 'GG', 'Presencial', '99HPHS050VS002439', 'PHOENIX', 'IVANI GOMES DA SILVA', 'IPATINGA', 10900, 10900, 'Pan', 'Financiamento + Entrada', '', '', 10900, '2026-11'],
    ['2026-11-17', 'GG', 'Presencial', '99HPHS050VS002441', 'PHOENIX', 'FERNANDO DA SILVA', 'CAMPOS GERAIS', 9909, 9909, 'Motrix', 'Financiamento + Entrada', '', '', 9909, '2026-11'],
    ['2026-11-17', 'LILIAN', 'Presencial', '99HNJ1125VS001926', 'NEW JET 125', 'DENISE REIS DA SILVA', 'DIVINOPOLIS', 14060, 8460, 'Altis', 'Financiamento + Entrada', '', 'EMPLACAMENTO | LILIAN SE ATRAPALHOU NA VENDA, POR ISSO A MARGEM SAIU BAIXA | Pix: 5600', 13490, '2026-11'],
    ['2026-11-18', 'LILIAN', 'Presencial', '99HNJ1125VS008964', 'NEW JET 125', 'LIVIA RODRIGUES', 'SANTO ANTONIO DO CAMPOS', 13400, 8400, 'Altis', 'Financiamento + Entrada', '', 'LILIAN SE ATRAPALHOU NA VENDA, POR ISSO A MARGEM SAIU BAIXA | Pix: 5000', 13400, '2026-11'],
    ['2026-11-18', 'LILIAN', 'Presencial', '99HPHS050VS002316', 'PHOENIX 50', 'ANA CLARA GAMAIR FERREIRA', 'DIVINOPOLIS', 9990, 0, 'À Vista / Sem Banco', 'Pix', '', '2 NOTAS DE 50 RETORNARAM DA MAQUINA, 100 REAIS FORAM USADO PARA COMPRA DE MANTIMENTOS DA LOJA', 9990, '2026-11'],
    ['2026-11-19', 'GG', 'Presencial', '99HSHF250VS001565', 'SHI 250', 'EDUARDA FERREIRA FONSECA', 'FORMIGA', 23000, 14870.81, 'Pan', 'Financiamento + Entrada', '', 'Pix: 8200', 23070, '2026-11'],
    ['2026-11-19', 'GG', 'Presencial', '99HCS2170VS000493', 'SHI 170', 'KERSON JUNIO GOMES', 'SÃO GONÇALO DO PARÁ', 16152.08, 16152.08, 'Pan', 'Financiamento + Entrada', '', '', 16152.08, '2026-11'],
    ['2026-11-19', 'LILIAN', 'Presencial', '99HPHS050VS002365', 'PHOENIX 50', 'REGIANE MARCELINO', 'DIVINOPOLIS', 10620, 6120, 'Altis', 'Financiamento + Entrada', '', 'EMPLACAMENTO | PAGO APENAS 1.500 NO PIX, CLIENTE INFORMOU QUE PAGARÁ O RESTANTE NA SEXTA 04/12', 10620, '2026-11'],
    ['2026-11-23', 'GG', 'Presencial', '99HJF1150TS008638', 'JEF 150S', 'DILERMANDO APARECIDO ROSA', 'DIVINOPOLIS', 14500, 8500, 'Altis', 'Financiamento + Entrada', '', 'PAGAR COMISSÃO DE 500,00 DO GG | Dinheiro: 6000', 14500, '2026-11'],
    ['2026-11-27', 'GG', 'Presencial', '99HNS1175VS004305', 'SHI 175 CARBURADA', 'SARAH ELNATHAN FERREIRA', 'DIVINOPOLIS', 19900, 19900, 'Motrix', 'Financiamento + Entrada', '', 'LOJA PRECISA PAGAR A PRIMEIRA PARCELA PARA O CLIENTE', 19900, '2026-11'],
    ['2026-11-29', 'GG', 'Presencial', '99HSHF175VS006674', 'SHI 175 EFI', 'ANDRE LOPES RODRIGUES', 'BETIM', 19000, 14910, 'Santander', 'Financiamento + Entrada', '', 'SO VAI DAR A ENTRADA NO FINAL DE DEZEMBRO, SO VAMOS LIBERAR A MOTO APOS RECEBIMENTO DA ENTRADA', 19000, '2026-11'],
    ['2026-11-30', 'GG', 'Presencial', '99HSTF200VS001020', 'STORM 200', 'VERA DOS SANTOS DE MELO', 'DIVINOPOLIS', 23900, 23900, 'Pan', 'Financiamento + Entrada', '', 'EMPLACAMENTO | 2 CAPACETES DE BRINDE', 23900, '2026-11'],

    // DEZEMBRO 2026
    ['2026-12-01', 'GG', 'On-line', '99HNJ1125VS008964', 'NEW JET 125', 'LIVIA RODRIGUES DA SILVA', 'DIVINOPOLIS', 13900, 13900, 'Pan', 'Financiamento + Entrada', '', '', 13900, '2026-12'],
    ['2026-12-01', 'LILIAN', 'On-line', '99HSTF200VS001306', 'STORM 200', 'WILSON FERREIRA', 'NOVA SERRANA', 23990, 0, 'À Vista / Sem Banco', 'Pix', '', 'EMPLACAMENTO', 23990, '2026-12'],
    ['2026-12-01', 'GG', 'On-line', '99HCS2170VS000495', 'SHI 170', 'GABRIELA LUCIA LIMA', 'BELO HORIZONTE', 16000, 16000, 'Pan', 'Financiamento + Entrada', '', 'Moto estoque MOC', 16000, '2026-12'],
    ['2026-12-02', 'GG', 'On-line', 'LHJYJLLA1TB475073', 'BMT 180', 'JOAO VICTOR', 'LUIS EDUARDO (BA)', 18900, 16400, 'Pan', 'Financiamento + Entrada', '', 'Moto estoque LEM', 18900, '2026-12'],
    ['2026-12-03', 'LILIAN', 'Presencial', '99HR1F125VS000333', 'RIO 125', 'FLÁVIA APARECIDA GOMES', 'DIVINOPOLIS', 13000, 0, 'À Vista / Sem Banco', 'Cartão', '', 'CAPACETE | Pix: 4000 | Cartão: 10415', 10415, '2026-12'],
    ['2026-12-08', 'GG', 'Presencial', '99HR1F125VS000331', 'RIO 125', 'VIVIANE ALCANTARA', 'DIVINOPOLIS', 13000, 0, 'À Vista / Sem Banco', 'Cartão', '', 'CAPACETE | CLIENTE QUERIA CANCELAR COMPRA, CONSEGUI TROCAR A URBAN PELA RIO', 13000, '2026-12'],
    ['2026-12-10', 'GG', 'On-line', '99HSHF250VS001861', 'SHI 250', 'NADSON RAFAEL SANTOS', 'MONTES CLAROS', 22900, 19400, 'Motrix', 'Financiamento + Entrada', '', 'MOTO ESTOQUE MOC | Pix: 3500', 22900, '2026-12'],
];

$stmtCheck = $conn->prepare("SELECT id FROM vendas_motos WHERE data_venda = ? AND cliente = ? LIMIT 1");
$stmt = $conn->prepare("INSERT INTO vendas_motos 
    (data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, comprovante, mes_referencia) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'branco', '', ?)");

if (!$stmt) {
    die("Erro SQL ao preparar inserção: " . $conn->error);
}

$inseridos = 0;
$erros = [];

foreach ($vendas as $v) {
    $stmtCheck->bind_param("ss", $v[0], $v[5]);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows > 0) {
        continue; // Já foi importado anteriormente
    }

    $stmt->bind_param(
        "sssssssddsssdss",
        $v[0], $v[1], $v[2], $v[3], $v[4], $v[5], $v[6],
        $v[7], $v[8], $v[9], $v[10], $v[11], $v[12], $v[13], $v[14]
    );
    if ($stmt->execute()) {
        $inseridos++;
    } else {
        $erros[] = $v[5] . ": " . $stmt->error;
    }
}

echo "<div style='font-family:sans-serif; padding:30px; background:#dcfce7; color:#166534; border-radius:8px; max-width:540px; margin:50px auto; text-align:center;'>";
echo "<h2>Importação Concluída!</h2>";
echo "<p><strong>$inseridos novas vendas</strong> de Agosto a Dezembro de 2026 foram lançadas no sistema.</p>";
if (!empty($erros)) {
    echo "<div style='background:#fee2e2; color:#991b1b; padding:10px; margin:15px 0; text-align:left; font-size:0.85em;'><strong>Avisos:</strong><br>" . implode("<br>", $erros) . "</div>";
}
echo "<a href='loja.php' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#166534; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>Ir para a Planilha de Vendas</a>";
echo "</div>";
?>
